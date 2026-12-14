<?php

declare(strict_types=1);

/**
 * Modelo de Comidas Semanales de un Plan Alimenticio (diet_meals — Módulo 4).
 */
class DietMeal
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

    /** @var array<string, string> */
    private const MEAL_TYPES = [
        'breakfast' => 'Desayuno',
        'mid_morning' => 'Media mañana',
        'lunch' => 'Almuerzo',
        'afternoon_snack' => 'Merienda',
        'dinner' => 'Cena',
    ];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene todas las comidas registradas para un plan ordenadas por día.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getByPlan(int $planId): array
    {
        $sql = 'SELECT *
                FROM diet_meals
                WHERE diet_plan_id = :diet_plan_id
                ORDER BY day_of_week ASC, id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['diet_plan_id' => $planId]);

        return $stmt->fetchAll();
    }

    /**
     * Construye la matriz semanal (Lunes–Domingo x 5 tiempos de comida) y la suma informativa diaria de calorías.
     *
     * @return array{
     *     grid: array<int, array<string, ?array<string, mixed>>>,
     *     daily_totals: array<int, int>
     * }
     */
    public function getWeeklyMatrix(int $planId): array
    {
        $grid = [];
        $dailyTotals = [];

        foreach (array_keys(self::DAYS) as $day) {
            $grid[$day] = [];
            foreach (array_keys(self::MEAL_TYPES) as $mealType) {
                $grid[$day][$mealType] = null;
            }
            $dailyTotals[$day] = 0;
        }

        foreach ($this->getByPlan($planId) as $meal) {
            $day = (int) $meal['day_of_week'];
            $type = (string) $meal['meal_type'];
            if (isset($grid[$day]) && array_key_exists($type, $grid[$day])) {
                $grid[$day][$type] = $meal;
                if ($meal['calories'] !== null) {
                    $dailyTotals[$day] += (int) $meal['calories'];
                }
            }
        }

        return [
            'grid' => $grid,
            'daily_totals' => $dailyTotals,
        ];
    }

    /**
     * Obtiene una comida específica por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM diet_meals WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Inserta o actualiza atómicamente la comida de una celda (diet_plan_id, day_of_week, meal_type).
     *
     * @param array{
     *     diet_plan_id: int,
     *     day_of_week: int,
     *     meal_type: string,
     *     description: string,
     *     calories: ?int,
     *     notes: ?string
     * } $data
     */
    public function saveMeal(array $data): int
    {
        $sql = 'INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories, notes)
                VALUES (:diet_plan_id, :day_of_week, :meal_type, :description, :calories, :notes)
                ON CONFLICT (diet_plan_id, day_of_week, meal_type)
                DO UPDATE SET
                    description = EXCLUDED.description,
                    calories = EXCLUDED.calories,
                    notes = EXCLUDED.notes
                RETURNING id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'diet_plan_id' => $data['diet_plan_id'],
            'day_of_week' => $data['day_of_week'],
            'meal_type' => $data['meal_type'],
            'description' => $data['description'],
            'calories' => $data['calories'],
            'notes' => ($data['notes'] !== null && $data['notes'] !== '') ? $data['notes'] : null,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Elimina una comida registrada por ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM diet_meals WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    /**
     * Devuelve los 7 días de la semana.
     *
     * @return array<int, string>
     */
    public static function allDays(): array
    {
        return self::DAYS;
    }

    /**
     * Etiqueta en español para un día de la semana (1..7).
     */
    public static function dayLabel(int $day): string
    {
        return self::DAYS[$day] ?? 'Día inválido';
    }

    /**
     * Devuelve los 5 tiempos de comida permitidos con etiqueta en español.
     *
     * @return array<string, string>
     */
    public static function allMealTypes(): array
    {
        return self::MEAL_TYPES;
    }

    /**
     * Devuelve la lista blanca de claves de tipo de comida.
     *
     * @return array<int, string>
     */
    public static function mealTypeKeys(): array
    {
        return array_keys(self::MEAL_TYPES);
    }

    /**
     * Etiqueta legible en español para un tipo de comida.
     */
    public static function mealTypeLabel(string $mealType): string
    {
        return self::MEAL_TYPES[$mealType] ?? 'Desconocido';
    }
}
