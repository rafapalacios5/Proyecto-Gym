<?php

declare(strict_types=1);

/**
 * Modelo de Ejercicios de Rutina (routine_exercises — Módulo 3).
 */
class RoutineExercise
{
    /** @var array<int, string> */
    private const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene los ejercicios de una rutina ordenados por día y display_order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByRoutine(int $routineId): array
    {
        $sql = 'SELECT *
                FROM routine_exercises
                WHERE routine_id = :routine_id
                ORDER BY day_of_week ASC, display_order ASC, id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['routine_id' => $routineId]);

        return $stmt->fetchAll();
    }

    /**
     * Agrupa los ejercicios de una rutina por día de la semana (1 = Lunes .. 7 = Domingo).
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getGroupedByDay(int $routineId): array
    {
        $grouped = [];
        foreach (array_keys(self::DAYS) as $day) {
            $grouped[$day] = [];
        }

        foreach ($this->getByRoutine($routineId) as $exercise) {
            $day = (int) $exercise['day_of_week'];
            if (isset($grouped[$day])) {
                $grouped[$day][] = $exercise;
            }
        }

        return $grouped;
    }

    /**
     * Obtiene un ejercicio puntual por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM routine_exercises WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Registra un ejercicio dentro de una rutina.
     *
     * @param array{
     *     routine_id: int,
     *     day_of_week: int,
     *     exercise_name: string,
     *     sets: int,
     *     reps: string,
     *     rest_seconds: int,
     *     display_order: int,
     *     notes: ?string
     * } $data
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO routine_exercises (
                    routine_id, day_of_week, exercise_name, sets, reps, rest_seconds, display_order, notes
                ) VALUES (
                    :routine_id, :day_of_week, :exercise_name, :sets, :reps, :rest_seconds, :display_order, :notes
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'routine_id' => $data['routine_id'],
            'day_of_week' => $data['day_of_week'],
            'exercise_name' => $data['exercise_name'],
            'sets' => $data['sets'],
            'reps' => $data['reps'],
            'rest_seconds' => $data['rest_seconds'],
            'display_order' => $data['display_order'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza un ejercicio existente de una rutina.
     *
     * @param array{
     *     day_of_week: int,
     *     exercise_name: string,
     *     sets: int,
     *     reps: string,
     *     rest_seconds: int,
     *     display_order: int,
     *     notes: ?string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE routine_exercises
                SET day_of_week = :day_of_week,
                    exercise_name = :exercise_name,
                    sets = :sets,
                    reps = :reps,
                    rest_seconds = :rest_seconds,
                    display_order = :display_order,
                    notes = :notes
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'day_of_week' => $data['day_of_week'],
            'exercise_name' => $data['exercise_name'],
            'sets' => $data['sets'],
            'reps' => $data['reps'],
            'rest_seconds' => $data['rest_seconds'],
            'display_order' => $data['display_order'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);
    }

    /**
     * Elimina un ejercicio específico de la rutina.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM routine_exercises WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    /**
     * Devuelve el mapa completo de días de la semana (1..7).
     *
     * @return array<int, string>
     */
    public static function allDays(): array
    {
        return self::DAYS;
    }

    /**
     * Etiqueta legible en español para un día de la semana (1..7).
     */
    public static function dayLabel(int $day): string
    {
        return self::DAYS[$day] ?? 'Día inválido';
    }
}
