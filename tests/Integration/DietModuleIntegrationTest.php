<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 4 — Alimentación y Dietas Semanales.
 */
final class DietModuleIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    protected function setUp(): void
    {
        if (Env::get('DB_TEST_ENABLED', 'false') !== 'true') {
            self::markTestSkipped('Definir DB_TEST_ENABLED=true con PostgreSQL activo para ejecutar pruebas de BD.');
        }

        $this->pdo = Database::getInstance()->getConnection();
        $this->pdo->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->pdo instanceof PDO && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function testWeeklyMatrixUpsertDailyTotalsAndFinishLifecycle(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $planModel = new DietPlan($pdo);
        $mealModel = new DietMeal($pdo);

        $memberId = $memberModel->create([
            'name' => 'Cliente Dieta Test',
            'email' => 'cliente.dieta@gimnasio.local',
            'phone' => '0997778888',
            'registration_date' => '2026-03-01',
        ]);

        // CP-DIE-01: Crear plan alimenticio válido
        $planId = $planModel->create([
            'member_id' => $memberId,
            'name' => 'Plan Semanal Balanceado',
            'goal' => 'Organización de 5 comidas diarias',
            'daily_calories_target' => 2100,
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'status' => 'active',
            'notes' => 'Registro administrativo semanal',
        ]);

        // Registrar comidas del Lunes
        $breakfastId = $mealModel->saveMeal([
            'diet_plan_id' => $planId,
            'day_of_week' => 1,
            'meal_type' => 'breakfast',
            'description' => 'Avena con fruta',
            'calories' => 420,
            'notes' => null,
        ]);
        $mealModel->saveMeal([
            'diet_plan_id' => $planId,
            'day_of_week' => 1,
            'meal_type' => 'lunch',
            'description' => 'Pollo a la plancha con arroz y ensalada',
            'calories' => 680,
            'notes' => 'Porción estándar',
        ]);

        // CP-DIE-04: Guardar nuevamente desayuno del Lunes actualiza la celda sin violar UNIQUE
        $updatedBreakfastId = $mealModel->saveMeal([
            'diet_plan_id' => $planId,
            'day_of_week' => 1,
            'meal_type' => 'breakfast',
            'description' => 'Avena con fruta y claras de huevo',
            'calories' => 480,
            'notes' => 'Actualizado',
        ]);
        self::assertSame($breakfastId, $updatedBreakfastId);

        // CP-DIE-05: Matriz semanal 7x5 y suma aritmética informativa de calorías
        $matrix = $mealModel->getWeeklyMatrix($planId);
        self::assertCount(7, $matrix['grid']);
        self::assertCount(5, $matrix['grid'][1]);
        self::assertIsArray($matrix['grid'][1]['breakfast']);
        self::assertSame('Avena con fruta y claras de huevo', $matrix['grid'][1]['breakfast']['description']);
        self::assertNull($matrix['grid'][1]['dinner']);
        self::assertSame(1160, $matrix['daily_totals'][1]);
        self::assertSame(0, $matrix['daily_totals'][7]);

        // CP-DIE-07: Finalizar plan mantiene historial de comidas
        self::assertTrue($planModel->updateStatus($planId, 'finished'));
        $finished = $planModel->getById($planId);
        self::assertIsArray($finished);
        self::assertSame('finished', $finished['status']);
        self::assertCount(2, $mealModel->getByPlan($planId));
    }

    public function testCheckConstraintRejectsNegativeCalories(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $planModel = new DietPlan($pdo);
        $mealModel = new DietMeal($pdo);

        $memberId = $memberModel->create([
            'name' => 'Cliente Calorías Test',
            'email' => 'calorias.dieta@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-03-01',
        ]);

        $planId = $planModel->create([
            'member_id' => $memberId,
            'name' => 'Plan Check Calorías',
            'goal' => null,
            'daily_calories_target' => null,
            'start_date' => '2026-04-01',
            'end_date' => null,
            'status' => 'active',
            'notes' => null,
        ]);

        // CP-DIE-03: CHECK (calories IS NULL OR calories >= 0)
        try {
            $mealModel->saveMeal([
                'diet_plan_id' => $planId,
                'day_of_week' => 2,
                'meal_type' => 'dinner',
                'description' => 'Cena inválida',
                'calories' => -100,
                'notes' => null,
            ]);
            self::fail('Se esperaba PDOException por calorías negativas.');
        } catch (PDOException $e) {
            self::assertSame('23514', $e->getCode());
        }
    }

    public function testDietPlanHasNoInstructorColumnPerAdr003AndRestrictsMemberDelete(): void
    {
        $pdo = $this->requirePdo();

        // Verificar cumplimiento ADR-003: diet_plans no tiene instructor_id
        $colStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_name = 'diet_plans' AND column_name = 'instructor_id'"
        );
        $colStmt->execute();
        self::assertSame(0, (int) $colStmt->fetchColumn());

        $memberModel = new Member($pdo);
        $planModel = new DietPlan($pdo);

        $memberId = $memberModel->create([
            'name' => 'Cliente Restrict Dieta',
            'email' => 'restrict.dieta@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-03-01',
        ]);

        $planModel->create([
            'member_id' => $memberId,
            'name' => 'Plan Restrict',
            'goal' => null,
            'daily_calories_target' => 2000,
            'start_date' => '2026-04-01',
            'end_date' => null,
            'status' => 'active',
            'notes' => null,
        ]);

        $this->expectException(PDOException::class);
        $memberModel->delete($memberId);
    }

    private function requirePdo(): PDO
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        return $pdo;
    }
}
