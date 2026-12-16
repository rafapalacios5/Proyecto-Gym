<?php

declare(strict_types=1);

/**
 * Modelo de Planes Alimenticios Semanales (diet_plans — Módulo 4).
 *
 * Alcance estrictamente administrativo/organizativo (sin diagnósticos ni
 * prescripciones médicas). Sin relación con instructors según ADR-003.
 */
class DietPlan
{
    public const STATUSES = ['active', 'finished'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Lista los planes alimenticios con filtros opcionales por miembro y estado.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?int $memberId = null, ?string $statusFilter = null): array
    {
        $sql = 'SELECT dp.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       COUNT(dm.id) AS meals_count
                FROM diet_plans dp
                INNER JOIN members m ON m.id = dp.member_id
                LEFT JOIN diet_meals dm ON dm.diet_plan_id = dp.id';

        $conditions = [];
        $params = [];

        if ($memberId !== null) {
            $conditions[] = 'dp.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, self::STATUSES)) {
            $conditions[] = 'dp.status = :status';
            $params['status'] = $statusFilter;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY dp.id, m.name, m.email
                  ORDER BY dp.status ASC, dp.start_date DESC, dp.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un plan alimenticio por su ID con datos del miembro.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT dp.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       m.status AS member_status
                FROM diet_plans dp
                INNER JOIN members m ON m.id = dp.member_id
                WHERE dp.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Registra un nuevo plan alimenticio.
     *
     * @param array{
     *     member_id: int,
     *     name: string,
     *     goal: ?string,
     *     daily_calories_target: ?int,
     *     start_date: string,
     *     end_date: ?string,
     *     status?: string,
     *     notes: ?string,
     *     image_url?: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $imageUrl = $data['image_url'] ?? null;
        $sql = 'INSERT INTO diet_plans (
                    member_id, name, goal, daily_calories_target, start_date, end_date, status, notes, image_url
                ) VALUES (
                    :member_id, :name, :goal, :daily_calories_target,
                    :start_date, :end_date, :status, :notes, :image_url
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => ($data['goal'] !== null && $data['goal'] !== '') ? $data['goal'] : null,
            'daily_calories_target' => $data['daily_calories_target'],
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] !== null && $data['end_date'] !== '') ? $data['end_date'] : null,
            'status' => $data['status'] ?? 'active',
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
            'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza la cabecera de un plan alimenticio existente.
     *
     * @param array{
     *     member_id: int,
     *     name: string,
     *     goal: ?string,
     *     daily_calories_target: ?int,
     *     start_date: string,
     *     end_date: ?string,
     *     status: string,
     *     notes: ?string,
     *     image_url?: ?string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $imageUrl = $data['image_url'] ?? null;
        $sql = 'UPDATE diet_plans
                SET member_id = :member_id,
                    name = :name,
                    goal = :goal,
                    daily_calories_target = :daily_calories_target,
                    start_date = :start_date,
                    end_date = :end_date,
                    status = :status,
                    notes = :notes,
                    image_url = :image_url,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'member_id' => $data['member_id'],
            'name' => $data['name'],
            'goal' => ($data['goal'] !== null && $data['goal'] !== '') ? $data['goal'] : null,
            'daily_calories_target' => $data['daily_calories_target'],
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] !== null && $data['end_date'] !== '') ? $data['end_date'] : null,
            'status' => $data['status'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
            'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
        ]);
    }

    /**
     * Cambia el estado de un plan alimenticio (active o finished) preservando su historial.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE diet_plans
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
     * Etiqueta legible en español para el estado del plan.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'active' => 'Activo',
            'finished' => 'Finalizado',
        ];

        return $labels[$status] ?? 'Desconocido';
    }

    /**
     * Galería local curada de portadas disponibles para planes alimenticios (CSP 'self').
     *
     * @return array<string, string>
     */
    public static function availableImages(): array
    {
        return [
            '/assets/img/diets/balanceado.jpg' => 'Menú Balanceado Diario',
            '/assets/img/diets/proteico.jpg' => 'Enfoque Alto en Proteína',
            '/assets/img/diets/definicion.jpg' => 'Menú Ligero / Ensaladas',
            '/assets/img/diets/volumen.jpg' => 'Menú Energético / Avena y Bowls',
            '/assets/img/diets/vegetariano.jpg' => 'Menú Vegetariano y Granos',
            '/assets/img/diets/recuperacion.jpg' => 'Hidratación y Batidos Naturales',
        ];
    }
}
