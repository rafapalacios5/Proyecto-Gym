<?php

declare(strict_types=1);

/**
 * Modelo del Catálogo de Servicios del Gimnasio (Módulo 1).
 */
class Service
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene el catálogo de servicios con conteo de contrataciones activas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $statusFilter = null): array
    {
        $sql = "SELECT s.*,
                       COUNT(ms.id) FILTER (WHERE ms.status = 'active') AS active_assignments_count,
                       COUNT(ms.id) AS total_assignments_count
                FROM services s
                LEFT JOIN member_services ms ON ms.service_id = s.id";
        $params = [];

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, ['active', 'inactive'])) {
            $sql .= ' WHERE s.status = :status';
            $params['status'] = $statusFilter;
        }

        $sql .= ' GROUP BY s.id ORDER BY s.status ASC, s.name ASC, s.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene únicamente los servicios activos (disponibles para contratación).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $sql = "SELECT id, name, price, duration_minutes, description
                FROM services
                WHERE status = 'active'
                ORDER BY name ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un servicio por ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe un servicio con el mismo nombre (sin distinguir mayúsculas).
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM services WHERE LOWER(TRIM(name)) = LOWER(TRIM(:name))';
        $params = ['name' => $name];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea un nuevo servicio en el catálogo.
     *
     * @param array{
     *     name: string,
     *     description: ?string,
     *     price: float,
     *     duration_minutes: int,
     *     status?: string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO services (name, description, price, duration_minutes, status)
                VALUES (:name, :description, :price, :duration_minutes, :status)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'description' => ($data['description'] !== null && $data['description'] !== '')
                ? $data['description']
                : null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'status' => $data['status'] ?? 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un servicio del catálogo sin alterar el precio congelado de contrataciones previas.
     *
     * @param array{
     *     name: string,
     *     description: ?string,
     *     price: float,
     *     duration_minutes: int,
     *     status: string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE services
                SET name = :name,
                    description = :description,
                    price = :price,
                    duration_minutes = :duration_minutes,
                    status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'description' => ($data['description'] !== null && $data['description'] !== '')
                ? $data['description']
                : null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Activa o desactiva lógicamente un servicio preservando su historial.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE services
                SET status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }
}
