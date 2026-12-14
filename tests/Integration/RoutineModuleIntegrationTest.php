<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 3 — Rutinas de Ejercicios (ADR-003).
 */
final class RoutineModuleIntegrationTest extends TestCase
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

    public function testRoutineLifecycleWeeklyGroupingAndInstructorLink(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $instructorModel = new Instructor($pdo);
        $routineModel = new WorkoutRoutine($pdo);
        $exerciseModel = new RoutineExercise($pdo);

        $memberId = $memberModel->create([
            'name' => 'Cliente Rutina Test',
            'email' => 'cliente.rutina@gimnasio.local',
            'phone' => '0993334444',
            'registration_date' => '2026-02-01',
        ]);

        $instructorId = $instructorModel->create([
            'user_id' => null,
            'name' => 'Entrenador Rutina Test',
            'email' => 'entrenador.rutina@gimnasio.local',
            'phone' => '0995556666',
            'specialization' => 'Hipertrofia',
            'hire_date' => '2025-05-01',
        ]);

        // CP-RUT-01: Crear rutina con instructor vinculado (ADR-003)
        $routineId = $routineModel->create([
            'member_id' => $memberId,
            'instructor_id' => $instructorId,
            'name' => 'Hipertrofia 4 días',
            'goal' => 'Ganancia muscular',
            'level' => 'intermediate',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => 'active',
            'notes' => 'Progresión semanal',
        ]);

        $storedRoutine = $routineModel->getById($routineId);
        self::assertIsArray($storedRoutine);
        self::assertSame('active', $storedRoutine['status']);
        self::assertSame('Entrenador Rutina Test', $storedRoutine['instructor_name']);

        // CP-RUT-03: Agregar ejercicios desordenados y verificar agrupación 1..7 ordenada por display_order
        $ex2 = $exerciseModel->create([
            'routine_id' => $routineId,
            'day_of_week' => 1,
            'exercise_name' => 'Aperturas con mancuerna',
            'sets' => 3,
            'reps' => '12-15',
            'rest_seconds' => 60,
            'display_order' => 2,
            'notes' => null,
        ]);
        $ex1 = $exerciseModel->create([
            'routine_id' => $routineId,
            'day_of_week' => 1,
            'exercise_name' => 'Press de banca',
            'sets' => 4,
            'reps' => '8-10',
            'rest_seconds' => 90,
            'display_order' => 1,
            'notes' => 'Controlar bajada',
        ]);
        $exerciseModel->create([
            'routine_id' => $routineId,
            'day_of_week' => 3,
            'exercise_name' => 'Sentadilla libre',
            'sets' => 4,
            'reps' => '10',
            'rest_seconds' => 120,
            'display_order' => 1,
            'notes' => null,
        ]);

        $grouped = $exerciseModel->getGroupedByDay($routineId);
        self::assertCount(7, $grouped);
        self::assertCount(2, $grouped[1]);
        self::assertSame($ex1, (int) $grouped[1][0]['id']);
        self::assertSame($ex2, (int) $grouped[1][1]['id']);
        self::assertCount(1, $grouped[3]);
        self::assertCount(0, $grouped[7]);

        // Editar y eliminar ejercicio puntual
        self::assertTrue($exerciseModel->update($ex2, [
            'day_of_week' => 1,
            'exercise_name' => 'Cruces en polea',
            'sets' => 3,
            'reps' => '15',
            'rest_seconds' => 45,
            'display_order' => 2,
            'notes' => 'Tensión constante',
        ]));
        self::assertTrue($exerciseModel->delete($ex2));

        // CP-RUT-04: Finalizar rutina conserva los ejercicios restantes en historial
        self::assertTrue($routineModel->updateStatus($routineId, 'finished'));
        $finished = $routineModel->getById($routineId);
        self::assertIsArray($finished);
        self::assertSame('finished', $finished['status']);
        self::assertCount(2, $exerciseModel->getByRoutine($routineId));
    }

    public function testCheckConstraintsRejectInvalidDaySetsAndMemberDeleteRestrict(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $routineModel = new WorkoutRoutine($pdo);
        $exerciseModel = new RoutineExercise($pdo);

        $memberId = $memberModel->create([
            'name' => 'Miembro Check Rutina',
            'email' => 'check.rutina@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-03-01',
        ]);

        $routineId = $routineModel->create([
            'member_id' => $memberId,
            'instructor_id' => null,
            'name' => 'Rutina Validación DB',
            'goal' => null,
            'level' => 'beginner',
            'start_date' => '2026-04-01',
            'end_date' => null,
            'status' => 'active',
            'notes' => null,
        ]);

        // CP-RUT-02: CHECK (day_of_week BETWEEN 1 AND 7)
        try {
            $exerciseModel->create([
                'routine_id' => $routineId,
                'day_of_week' => 8,
                'exercise_name' => 'Ejercicio inválido',
                'sets' => 3,
                'reps' => '10',
                'rest_seconds' => 60,
                'display_order' => 1,
                'notes' => null,
            ]);
            self::fail('Se esperaba PDOException por day_of_week fuera de 1..7.');
        } catch (PDOException $e) {
            self::assertSame('23514', $e->getCode());
        }
    }

    public function testRoutineRestrictsDeletingMemberWithAssignedRoutine(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $routineModel = new WorkoutRoutine($pdo);

        $memberId = $memberModel->create([
            'name' => 'Miembro Restrict Rutina',
            'email' => 'restrict.rutina@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-03-01',
        ]);

        $routineModel->create([
            'member_id' => $memberId,
            'instructor_id' => null,
            'name' => 'Rutina Restrict',
            'goal' => null,
            'level' => 'beginner',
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
