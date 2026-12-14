<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 2 — Gestión de Casilleros (ADR-006).
 *
 * Ejercita las transacciones reales (BEGIN / SELECT ... FOR UPDATE / COMMIT / ROLLBACK)
 * y el índice único parcial uq_locker_active_assignment.
 */
final class LockerModuleIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    /** @var array<int, int> */
    private array $createdLockerIds = [];

    /** @var array<int, int> */
    private array $createdMemberIds = [];

    protected function setUp(): void
    {
        if (Env::get('DB_TEST_ENABLED', 'false') !== 'true') {
            self::markTestSkipped('Definir DB_TEST_ENABLED=true con PostgreSQL activo para ejecutar pruebas de BD.');
        }

        $this->pdo = Database::getInstance()->getConnection();
        $this->createdLockerIds = [];
        $this->createdMemberIds = [];
    }

    protected function tearDown(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            return;
        }

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        foreach ($this->createdLockerIds as $lockerId) {
            $stmt = $pdo->prepare('DELETE FROM locker_assignments WHERE locker_id = :id');
            $stmt->execute(['id' => $lockerId]);
        }

        foreach ($this->createdLockerIds as $lockerId) {
            $stmt = $pdo->prepare('DELETE FROM lockers WHERE id = :id');
            $stmt->execute(['id' => $lockerId]);
        }

        foreach ($this->createdMemberIds as $memberId) {
            $stmt = $pdo->prepare('DELETE FROM members WHERE id = :id');
            $stmt->execute(['id' => $memberId]);
        }
    }

    public function testAssignReleaseAndReassignLifecycleMaintainsExclusivityAndHistory(): void
    {
        $pdo = $this->requirePdo();
        $lockerModel = new Locker($pdo);
        $assignmentModel = new LockerAssignment($pdo);
        $memberModel = new Member($pdo);

        $memberA = $this->createTestMember($memberModel, 'casillero.a@gimnasio.local', 'Miembro Casillero A');
        $memberB = $this->createTestMember($memberModel, 'casillero.b@gimnasio.local', 'Miembro Casillero B');
        $lockerId = $this->createTestLocker($lockerModel, 'T-101', 'available');

        // CP-CAS-03: Asignar casillero disponible a miembro activo
        $assignmentId = $assignmentModel->assignLocker($lockerId, $memberA, '2026-12-31', 'Asignación inicial');
        self::assertGreaterThan(0, $assignmentId);

        $occupiedLocker = $lockerModel->getById($lockerId);
        self::assertIsArray($occupiedLocker);
        self::assertSame('occupied', $occupiedLocker['status']);

        // CP-CAS-04: Bloqueo de doble asignación mediante modelo transaccional
        try {
            $assignmentModel->assignLocker($lockerId, $memberB, null, 'Intento concurrente');
            self::fail('Se esperaba DomainException al intentar asignar un casillero ocupado.');
        } catch (DomainException $e) {
            self::assertStringContainsString('ocupado', strtolower($e->getMessage()));
        }

        // CP-CAS-06: Impedir pasar a mantenimiento mientras está ocupado
        try {
            $lockerModel->setMaintenanceStatus($lockerId, 'maintenance');
            self::fail('Se esperaba DomainException al pasar a mantenimiento un casillero ocupado.');
        } catch (DomainException $e) {
            self::assertStringContainsString('ocupado', strtolower($e->getMessage()));
        }

        // CP-CAS-07: Liberar casillero ocupado
        self::assertTrue($assignmentModel->releaseLocker($assignmentId));

        $releasedAssignment = $assignmentModel->getById($assignmentId);
        self::assertIsArray($releasedAssignment);
        self::assertSame('released', $releasedAssignment['status']);
        self::assertNotEmpty($releasedAssignment['released_at']);

        $freedLocker = $lockerModel->getById($lockerId);
        self::assertIsArray($freedLocker);
        self::assertSame('available', $freedLocker['status']);

        // Reasignar el mismo casillero a un segundo miembro y verificar historial completo (CP-CAS-08)
        $secondAssignmentId = $assignmentModel->assignLocker($lockerId, $memberB, null, 'Segunda asignación');
        self::assertGreaterThan($assignmentId, $secondAssignmentId);

        $history = $assignmentModel->getAll($lockerId, null, null);
        self::assertCount(2, $history);
    }

    public function testPartialUniqueIndexBlocksDirectDuplicateActiveAssignment(): void
    {
        $pdo = $this->requirePdo();
        $lockerModel = new Locker($pdo);
        $assignmentModel = new LockerAssignment($pdo);
        $memberModel = new Member($pdo);

        $memberA = $this->createTestMember($memberModel, 'idx.a@gimnasio.local', 'Miembro Indice A');
        $memberB = $this->createTestMember($memberModel, 'idx.b@gimnasio.local', 'Miembro Indice B');
        $lockerId = $this->createTestLocker($lockerModel, 'T-102', 'available');

        $assignmentModel->assignLocker($lockerId, $memberA);

        // Inserción SQL directa intentando violar uq_locker_active_assignment
        $stmt = $pdo->prepare(
            "INSERT INTO locker_assignments (locker_id, member_id, status)
             VALUES (:locker_id, :member_id, 'active')"
        );

        try {
            $stmt->execute([
                'locker_id' => $lockerId,
                'member_id' => $memberB,
            ]);
            self::fail('El índice único parcial uq_locker_active_assignment debía rechazar el duplicado.');
        } catch (PDOException $e) {
            self::assertSame('23505', $e->getCode());
        }
    }

    public function testMaintenanceLockerCannotBeAssignedAndMemberDeleteIsRestricted(): void
    {
        $pdo = $this->requirePdo();
        $lockerModel = new Locker($pdo);
        $assignmentModel = new LockerAssignment($pdo);
        $memberModel = new Member($pdo);

        $memberId = $this->createTestMember($memberModel, 'maint.test@gimnasio.local', 'Miembro Mantenimiento');
        $lockerId = $this->createTestLocker($lockerModel, 'T-103', 'maintenance');

        // CP-CAS-05: Rechazar asignación en mantenimiento
        try {
            $assignmentModel->assignLocker($lockerId, $memberId);
            self::fail('Se esperaba DomainException al asignar un casillero en mantenimiento.');
        } catch (DomainException $e) {
            self::assertStringContainsString('mantenimiento', strtolower($e->getMessage()));
        }

        // Habilitar casillero, asignar y comprobar ON DELETE RESTRICT en members
        self::assertTrue($lockerModel->setMaintenanceStatus($lockerId, 'available'));
        $assignmentModel->assignLocker($lockerId, $memberId);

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

    private function createTestMember(Member $memberModel, string $email, string $name): int
    {
        $id = $memberModel->create([
            'name' => $name,
            'email' => $email,
            'phone' => '0991112222',
            'registration_date' => '2026-03-01',
        ]);
        $this->createdMemberIds[] = $id;

        return $id;
    }

    private function createTestLocker(Locker $lockerModel, string $code, string $status): int
    {
        $id = $lockerModel->create([
            'code' => $code,
            'location' => 'Zona Pruebas',
            'size' => 'medium',
            'status' => $status,
            'notes' => 'Casillero de prueba automatizada',
        ]);
        $this->createdLockerIds[] = $id;

        return $id;
    }
}
