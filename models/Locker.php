<?php

declare(strict_types=1);

/**
 * Modelo del Catálogo de Casilleros del Gimnasio (Módulo 2).
 */
class Locker
{
    public const STATUSES = ['available', 'occupied', 'maintenance'];
    public const SIZES = ['small', 'medium', 'large'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los casilleros junto con su asignación activa (si existe).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $statusFilter = null, ?string $locationFilter = null): array
    {
        $sql = "SELECT l.*,
                       la.id AS active_assignment_id,
                       la.member_id AS assigned_member_id,
                       la.assigned_at,
                       la.expected_end_date,
                       m.name AS assigned_member_name,
                       m.email AS assigned_member_email
                FROM lockers l
                LEFT JOIN locker_assignments la
                    ON la.locker_id = l.id AND la.status = 'active'
                LEFT JOIN members m
                    ON m.id = la.member_id";

        $conditions = [];
        $params = [];

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, self::STATUSES)) {
            $conditions[] = 'l.status = :status';
            $params['status'] = $statusFilter;
        }

        if ($locationFilter !== null && $locationFilter !== '') {
            $conditions[] = 'l.location = :location';
            $params['location'] = $locationFilter;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY l.code ASC, l.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene la lista de ubicaciones/zonas distintas registradas.
     *
     * @return array<int, string>
     */
    public function getLocations(): array
    {
        $stmt = $this->db->prepare('SELECT DISTINCT location FROM lockers ORDER BY location ASC');
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $locations = [];
        foreach ($rows as $row) {
            if (is_string($row) && $row !== '') {
                $locations[] = $row;
            }
        }

        return $locations;
    }

    /**
     * Obtiene únicamente los casilleros disponibles para asignación.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailable(): array
    {
        $sql = "SELECT id, code, location, size, notes
                FROM lockers
                WHERE status = 'available'
                ORDER BY code ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un casillero por ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM lockers WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe un casillero con el mismo código (sin distinguir mayúsculas).
     */
    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM lockers WHERE UPPER(TRIM(code)) = UPPER(TRIM(:code))';
        $params = ['code' => $code];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea un nuevo casillero en el inventario.
     *
     * @param array{
     *     code: string,
     *     location: string,
     *     size: string,
     *     status?: string,
     *     notes: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO lockers (code, location, size, status, notes)
                VALUES (:code, :location, :size, :status, :notes)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'code' => strtoupper(trim($data['code'])),
            'location' => $data['location'],
            'size' => $data['size'],
            'status' => $data['status'] ?? 'available',
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza la información de un casillero existente.
     *
     * @param array{
     *     code: string,
     *     location: string,
     *     size: string,
     *     status: string,
     *     notes: ?string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE lockers
                SET code = :code,
                    location = :location,
                    size = :size,
                    status = :status,
                    notes = :notes,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'code' => strtoupper(trim($data['code'])),
            'location' => $data['location'],
            'size' => $data['size'],
            'status' => $data['status'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);
    }

    /**
     * Alterna el estado entre available y maintenance bloqueando la fila con FOR UPDATE.
     * Impide pasar a mantenimiento un casillero ocupado sin liberarlo primero.
     */
    public function setMaintenanceStatus(int $id, string $targetStatus): bool
    {
        if (!Validator::inWhitelist($targetStatus, ['available', 'maintenance'])) {
            throw new DomainException('El estado de mantenimiento solicitado no es válido.');
        }

        $this->db->beginTransaction();

        try {
            $lockStmt = $this->db->prepare('SELECT id, status FROM lockers WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $id]);
            $locker = $lockStmt->fetch();

            if (!is_array($locker)) {
                throw new DomainException('El casillero solicitado no existe.');
            }

            if ((string) $locker['status'] === 'occupied') {
                throw new DomainException(
                    'No se puede pasar a mantenimiento un casillero ocupado; debes liberarlo primero.'
                );
            }

            $updateStmt = $this->db->prepare(
                'UPDATE lockers SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $result = $updateStmt->execute([
                'id' => $id,
                'status' => $targetStatus,
            ]);

            $this->db->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Etiqueta legible en español para el tamaño del casillero.
     */
    public static function sizeLabel(string $size): string
    {
        $labels = [
            'small' => 'Pequeño',
            'medium' => 'Mediano',
            'large' => 'Grande',
        ];

        return $labels[$size] ?? 'Desconocido';
    }

    /**
     * Etiqueta legible en español para el estado del casillero.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'available' => 'Disponible',
            'occupied' => 'Ocupado',
            'maintenance' => 'Mantenimiento',
        ];

        return $labels[$status] ?? 'Desconocido';
    }
}
