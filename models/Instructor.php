<?php

declare(strict_types=1);

/**
 * Modelo de Instructor (ADR-003 — entidad de negocio sin cuenta de acceso al sistema).
 *
 * Se relaciona con classes y workout_routines (miembros asignados).
 * No se relaciona con dietas ni con cuentas de usuarios según decisiones aprobadas.
 */
class Instructor
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todos los instructores con conteo de clases y rutinas asignadas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $sql = 'SELECT i.*,
                       COUNT(DISTINCT c.id) AS classes_count,
                       COUNT(DISTINCT wr.id) AS routines_count
                FROM instructors i
                LEFT JOIN classes c ON c.instructor_id = i.id
                LEFT JOIN workout_routines wr ON wr.instructor_id = i.id
                GROUP BY i.id
                ORDER BY i.status ASC, i.name ASC, i.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene únicamente los instructores activos (para asignación en clases y rutinas).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $sql = "SELECT id, name, email, specialization
                FROM instructors
                WHERE status = 'active'
                ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un instructor por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT * FROM instructors WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea un nuevo instructor en PostgreSQL.
     *
     * @param array{
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     specialization: ?string,
     *     hire_date: string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO instructors (name, email, phone, specialization, hire_date)
                VALUES (:name, :email, :phone, :specialization, :hire_date)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => ($data['phone'] !== null && $data['phone'] !== '') ? $data['phone'] : null,
            'specialization' => ($data['specialization'] !== null && $data['specialization'] !== '')
                ? $data['specialization']
                : null,
            'hire_date' => $data['hire_date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un instructor existente.
     *
     * @param array{
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     specialization: ?string,
     *     hire_date: string,
     *     status: string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE instructors
                SET name = :name,
                    email = :email,
                    phone = :phone,
                    specialization = :specialization,
                    hire_date = :hire_date,
                    status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => ($data['phone'] !== null && $data['phone'] !== '') ? $data['phone'] : null,
            'specialization' => ($data['specialization'] !== null && $data['specialization'] !== '')
                ? $data['specialization']
                : null,
            'hire_date' => $data['hire_date'],
            'status' => $data['status'],
        ]);
    }

    /**
     * Cambia el estado del instructor (desactivación/activación lógica sin perder historial).
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE instructors
                SET status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    /**
     * Verifica si un correo ya existe en la tabla instructors.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM instructors WHERE LOWER(email) = LOWER(:email)';
        $params = ['email' => $email];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
