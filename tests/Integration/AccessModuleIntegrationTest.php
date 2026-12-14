<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 5 — Gestión de Accesos (ADR-004).
 */
final class AccessModuleIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    /** @var array<int, int> */
    private array $createdMemberIds = [];

    protected function setUp(): void
    {
        if (Env::get('DB_TEST_ENABLED', 'false') !== 'true') {
            self::markTestSkipped('Definir DB_TEST_ENABLED=true con PostgreSQL activo para ejecutar pruebas de BD.');
        }

        $this->pdo = Database::getInstance()->getConnection();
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

        foreach ($this->createdMemberIds as $memberId) {
            $stmt = $pdo->prepare('DELETE FROM access_logs WHERE member_id = :id');
            $stmt->execute(['id' => $memberId]);

            $stmt = $pdo->prepare('DELETE FROM payments WHERE member_id = :id');
            $stmt->execute(['id' => $memberId]);

            $stmt = $pdo->prepare('DELETE FROM members WHERE id = :id');
            $stmt->execute(['id' => $memberId]);
        }
    }

    public function testAllowedCheckInCheckOutAndDuplicateOpenEntryBlock(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $paymentModel = new Payment($pdo);
        $accessModel = new AccessLog($pdo, $memberModel, $paymentModel);

        $memberId = $this->createTestMember($memberModel, 'acceso.vigente@gimnasio.local', 'Miembro Vigente');
        $membershipTypeId = $this->getFirstMembershipTypeId($paymentModel);

        $today = date('Y-m-d');
        $endDate = (new DateTimeImmutable($today))->add(new DateInterval('P29D'))->format('Y-m-d');

        $paymentId = $paymentModel->create([
            'member_id' => $memberId,
            'membership_type_id' => $membershipTypeId,
            'amount' => 30.00,
            'payment_date' => $today,
            'coverage_start_date' => $today,
            'coverage_end_date' => $endDate,
            'payment_method' => 'cash',
            'notes' => 'Pago vigente para prueba de acceso',
        ]);

        // CP-ACC-01: Miembro activo con cobertura vigente -> allowed
        $checkIn = $accessModel->evaluateAndRecordCheckIn($memberId, null, 'Entrada normal', $today);
        self::assertSame('allowed', $checkIn['access_status']);
        self::assertSame($paymentId, $checkIn['payment_id']);
        self::assertNull($checkIn['denial_reason']);

        // Intento duplicado mientras ya está dentro -> denied
        $duplicate = $accessModel->evaluateAndRecordCheckIn($memberId, null, null, $today);
        self::assertSame('denied', $duplicate['access_status']);
        self::assertNotNull($duplicate['denial_reason']);
        self::assertStringContainsString('entrada abierta', strtolower((string) $duplicate['denial_reason']));

        // CP-ACC-05: No se puede hacer check-out sobre un acceso denegado
        try {
            $accessModel->recordCheckOut($duplicate['id']);
            self::fail('Se esperaba DomainException al registrar salida sobre acceso denegado.');
        } catch (DomainException $e) {
            self::assertStringContainsString('denegado', strtolower($e->getMessage()));
        }

        // CP-ACC-04: Check-out sobre acceso permitido abierto
        self::assertTrue($accessModel->recordCheckOut($checkIn['id']));
        $closed = $accessModel->getById($checkIn['id']);
        self::assertIsArray($closed);
        self::assertNotEmpty($closed['exit_at']);

        // CP-ACC-05: No se puede cerrar dos veces el mismo acceso
        try {
            $accessModel->recordCheckOut($checkIn['id']);
            self::fail('Se esperaba DomainException al volver a registrar salida.');
        } catch (DomainException $e) {
            self::assertStringContainsString('salida', strtolower($e->getMessage()));
        }
    }

    public function testDeniedAccessReasonsForNoPaymentsExpiredAndSuspendedMembers(): void
    {
        $pdo = $this->requirePdo();
        $memberModel = new Member($pdo);
        $paymentModel = new Payment($pdo);
        $accessModel = new AccessLog($pdo, $memberModel, $paymentModel);
        $membershipTypeId = $this->getFirstMembershipTypeId($paymentModel);

        // CP-ACC-03 (sin pagos)
        $noPayMember = $this->createTestMember($memberModel, 'acceso.sinpago@gimnasio.local', 'Sin Pagos');
        $resNoPay = $accessModel->evaluateAndRecordCheckIn($noPayMember, null, null, '2026-04-15');
        self::assertSame('denied', $resNoPay['access_status']);
        self::assertSame('Sin pagos de membresía registrados', $resNoPay['denial_reason']);

        // CP-ACC-03 (membresía vencida)
        $expiredMember = $this->createTestMember($memberModel, 'acceso.vencido@gimnasio.local', 'Vencido');
        $paymentModel->create([
            'member_id' => $expiredMember,
            'membership_type_id' => $membershipTypeId,
            'amount' => 30.00,
            'payment_date' => '2026-01-01',
            'coverage_start_date' => '2026-01-01',
            'coverage_end_date' => '2026-01-30',
            'payment_method' => 'card',
            'notes' => null,
        ]);
        $resExpired = $accessModel->evaluateAndRecordCheckIn($expiredMember, null, null, '2026-04-15');
        self::assertSame('denied', $resExpired['access_status']);
        self::assertSame('Membresía vencida', $resExpired['denial_reason']);

        // CP-ACC-02 (miembro suspendido)
        $suspendedMember = $this->createTestMember($memberModel, 'acceso.suspendido@gimnasio.local', 'Suspendido');
        $memberModel->update($suspendedMember, [
            'name' => 'Suspendido',
            'email' => 'acceso.suspendido@gimnasio.local',
            'phone' => '0990009999',
            'registration_date' => '2026-01-01',
            'status' => 'suspended',
        ]);
        $resSuspended = $accessModel->evaluateAndRecordCheckIn($suspendedMember, null, null, '2026-04-15');
        self::assertSame('denied', $resSuspended['access_status']);
        self::assertSame('Miembro suspendido', $resSuspended['denial_reason']);

        // CP-ACC-06: Filtrado por miembro y estado denied
        $filtered = $accessModel->getAll($suspendedMember, 'denied', null, null);
        self::assertCount(1, $filtered);
        self::assertSame('Miembro suspendido', $filtered[0]['denial_reason']);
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
            'phone' => '0990009999',
            'registration_date' => '2026-01-01',
        ]);
        $this->createdMemberIds[] = $id;

        return $id;
    }

    private function getFirstMembershipTypeId(Payment $paymentModel): int
    {
        $types = $paymentModel->getMembershipTypes();
        self::assertNotEmpty($types, 'Se requiere al menos un tipo de membresía en la BD.');

        return (int) $types[0]['id'];
    }
}
