<?php

declare(strict_types=1);

/**
 * Modelo de Rutinas de Ejercicios (workout_routines — Módulo 3, ADR-003).
 */
class WorkoutRoutine
{
    public const LEVELS = ['beginner', 'intermediate', 'advanced'];
    public const STATUSES = ['active', 'finished'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Lista rutinas con filtros opcionales por miembro, estado e instructor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
        ?int $memberId = null,
        ?string $statusFilter = null,
        ?int $instructorId = null
    ): array {
        $sql = 'SELECT wr.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       i.name AS instructor_name,
                       COUNT(re.id) AS exercises_count
                FROM workout_routines wr
                INNER JOIN members m ON m.id = wr.member_id
                LEFT JOIN instructors i ON i.id = wr.instructor_id
                LEFT JOIN routine_exercises re ON re.routine_id = wr.id';

        $conditions = [];
        $params = [];

        if ($memberId !== null) {
            $conditions[] = 'wr.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, self::STATUSES)) {
            $conditions[] = 'wr.status = :status';
            $params['status'] = $statusFilter;
        }

        if ($instructorId !== null) {
            $conditions[] = 'wr.instructor_id = :instructor_id';
            $params['instructor_id'] = $instructorId;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY wr.id, m.name, m.email, i.name
                  ORDER BY wr.status ASC, wr.start_date DESC, wr.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una rutina por su ID con datos de miembro e instructor.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT wr.*,
                       m.name AS member_name,
                       m.email AS member_email,
                       m.status AS member_status,
                       i.name AS instructor_name,
                       i.specialization AS instructor_specialization
                FROM workout_routines wr
                INNER JOIN members m ON m.id = wr.member_id
                LEFT JOIN instructors i ON i.id = wr.instructor_id
                WHERE wr.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Crea una nueva cabecera de rutina.
     *
     * @param array{
     *     member_id: int,
     *     instructor_id: ?int,
     *     name: string,
     *     goal: ?string,
     *     level: string,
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
        $sql = 'INSERT INTO workout_routines (
                    member_id, instructor_id, name, goal, level, start_date, end_date, status, notes, image_url
                ) VALUES (
                    :member_id, :instructor_id, :name, :goal, :level,
                    :start_date, :end_date, :status, :notes, :image_url
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'member_id' => $data['member_id'],
            'instructor_id' => $data['instructor_id'],
            'name' => $data['name'],
            'goal' => ($data['goal'] !== null && $data['goal'] !== '') ? $data['goal'] : null,
            'level' => $data['level'],
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] !== null && $data['end_date'] !== '') ? $data['end_date'] : null,
            'status' => $data['status'] ?? 'active',
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
            'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza la cabecera de una rutina existente.
     *
     * @param array{
     *     member_id: int,
     *     instructor_id: ?int,
     *     name: string,
     *     goal: ?string,
     *     level: string,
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
        $sql = 'UPDATE workout_routines
                SET member_id = :member_id,
                    instructor_id = :instructor_id,
                    name = :name,
                    goal = :goal,
                    level = :level,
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
            'instructor_id' => $data['instructor_id'],
            'name' => $data['name'],
            'goal' => ($data['goal'] !== null && $data['goal'] !== '') ? $data['goal'] : null,
            'level' => $data['level'],
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] !== null && $data['end_date'] !== '') ? $data['end_date'] : null,
            'status' => $data['status'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
            'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
        ]);
    }

    /**
     * Cambia el estado de una rutina (active o finished) preservando sus ejercicios.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE workout_routines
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
     * Etiqueta en español para el nivel de dificultad.
     */
    public static function levelLabel(string $level): string
    {
        $labels = [
            'beginner' => 'Principiante',
            'intermediate' => 'Intermedio',
            'advanced' => 'Avanzado',
        ];

        return $labels[$level] ?? 'Desconocido';
    }

    /**
     * Etiqueta en español para el estado de la rutina.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'active' => 'Activa',
            'finished' => 'Finalizada',
        ];

        return $labels[$status] ?? 'Desconocido';
    }

    /**
     * Galería local curada de portadas disponibles para rutinas (CSP 'self').
     *
     * @return array<string, string>
     */
    public static function availableImages(): array
    {
        return [
            '/assets/img/routines/hipertrofia.jpg' => 'Hipertrofia y Pesas',
            '/assets/img/routines/fuerza.jpg' => 'Fuerza y Potencia',
            '/assets/img/routines/cardio.jpg' => 'Cardio y Resistencia',
            '/assets/img/routines/funcional.jpg' => 'Entrenamiento Funcional',
            '/assets/img/routines/calistenia.jpg' => 'Calistenia y Peso Corporal',
            '/assets/img/routines/movilidad.jpg' => 'Movilidad, Yoga y Estiramiento',
        ];
    }
}
