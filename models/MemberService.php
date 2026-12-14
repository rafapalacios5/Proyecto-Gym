<?php

declare(strict_types=1);

/**
 * Modelo de Servicios Contratados por Miembros (member_services — Módulo 1).
 *
 * Decisión financiera aprobada: los montos de servicios contratados se registran
 * en esta tabla (price_applied) de forma independiente a payments (membresías).
 */
class MemberService
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene contrataciones de servicios con filtros opcionales por miembro y estado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?int $memberId = null, ?string $statusFilter = null): array
    {
        $sql = 'SELECT ms.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       m.status AS member_status,
                       s.name AS service_name,
                       s.duration_minutes AS service_duration_minutes,
                       s.status AS service_status
                FROM member_services ms
                INNER JOIN members m ON m.id = ms.member_id
                INNER JOIN services s ON s.id = ms.service_id';

        $conditions = [];
        $params = [];

        if ($memberId !== null) {
            $conditions[] = 'ms.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, ['active', 'completed', 'cancelled'])) {
            $conditions[] = 'ms.status = :status';
            $params['status'] = $statusFilter;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY ms.start_date DESC, ms.created_at DESC, ms.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una contratación por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT ms.*,
                       m.name AS member_name,
                       s.name AS service_name
                FROM member_services ms
                INNER JOIN members m ON m.id = ms.member_id
                INNER JOIN services s ON s.id = ms.service_id
                WHERE ms.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Registra la contratación de un servicio para un miembro congelando price_applied.
     *
     * @param array{
     *     member_id: int,
     *     service_id: int,
     *     start_date: string,
     *     end_date: ?string,
     *     price_applied: float,
     *     notes: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO member_services (
                    member_id, service_id, start_date, end_date, price_applied, status, notes
                ) VALUES (
                    :member_id, :service_id, :start_date, :end_date, :price_applied, :status, :notes
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $data['member_id'],
            'service_id' => $data['service_id'],
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] !== null && $data['end_date'] !== '') ? $data['end_date'] : null,
            'price_applied' => $data['price_applied'],
            'status' => 'active',
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza el estado de una contratación (active, completed, cancelled).
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE member_services SET status = :status WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    /**
     * Etiqueta en español para el estado de una contratación.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'active' => 'Activo',
            'completed' => 'Completado',
            'cancelled' => 'Cancelado',
        ];

        return $labels[$status] ?? 'Desconocido';
    }
}
