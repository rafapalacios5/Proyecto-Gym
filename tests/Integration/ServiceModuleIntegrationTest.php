<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 1 — Gestión de Servicios.
 */
final class ServiceModuleIntegrationTest extends TestCase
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

    public function testCatalogUpdateDoesNotAlterHistoricalPriceApplied(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        $memberModel = new Member($pdo);
        $serviceModel = new Service($pdo);
        $memberServiceModel = new MemberService($pdo);

        $memberId = $memberModel->create([
            'name' => 'Cliente Servicios Test',
            'email' => 'cliente.servicios@gimnasio.local',
            'phone' => '0990001111',
            'registration_date' => '2026-01-10',
        ]);

        $serviceId = $serviceModel->create([
            'name' => 'Masaje Deportivo Test',
            'description' => 'Sesión de descarga muscular',
            'price' => 35.00,
            'duration_minutes' => 60,
            'status' => 'active',
        ]);

        $assignmentId = $memberServiceModel->create([
            'member_id' => $memberId,
            'service_id' => $serviceId,
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
            'price_applied' => 35.00,
            'notes' => 'Sesión inicial',
        ]);

        // Actualizar precio del catálogo a 45.00
        self::assertTrue($serviceModel->update($serviceId, [
            'name' => 'Masaje Deportivo Test',
            'description' => 'Sesión actualizada',
            'price' => 45.00,
            'duration_minutes' => 60,
            'status' => 'active',
        ]));

        // El registro histórico en member_services conserva 35.00
        $stored = $memberServiceModel->getById($assignmentId);
        self::assertIsArray($stored);
        self::assertSame('35.00', number_format((float) $stored['price_applied'], 2, '.', ''));

        // Desactivar servicio y verificar que no aparezca en getActive()
        self::assertTrue($serviceModel->updateStatus($serviceId, 'inactive'));
        $activeIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $serviceModel->getActive()
        );
        self::assertNotContains($serviceId, $activeIds);

        // Cambiar estado de contratación a completed
        self::assertTrue($memberServiceModel->updateStatus($assignmentId, 'completed'));
        $completed = $memberServiceModel->getById($assignmentId);
        self::assertIsArray($completed);
        self::assertSame('completed', $completed['status']);
    }

    public function testServiceCheckConstraintRejectsInvalidDurationOrNegativePrice(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        $serviceModel = new Service($pdo);

        $this->expectException(PDOException::class);
        $serviceModel->create([
            'name' => 'Servicio Inválido Test',
            'description' => null,
            'price' => -5.00,
            'duration_minutes' => 30,
            'status' => 'active',
        ]);
    }

    public function testMemberServiceRestrictsDeletingMemberWithContractedService(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        $memberModel = new Member($pdo);
        $serviceModel = new Service($pdo);
        $memberServiceModel = new MemberService($pdo);

        $memberId = $memberModel->create([
            'name' => 'Miembro Restrict Test',
            'email' => 'restrict.servicios@gimnasio.local',
            'phone' => null,
            'registration_date' => '2026-02-01',
        ]);

        $serviceId = $serviceModel->create([
            'name' => 'Evaluación Restrict Test',
            'description' => null,
            'price' => 20.00,
            'duration_minutes' => 45,
            'status' => 'active',
        ]);

        $memberServiceModel->create([
            'member_id' => $memberId,
            'service_id' => $serviceId,
            'start_date' => '2026-03-01',
            'end_date' => null,
            'price_applied' => 20.00,
            'notes' => null,
        ]);

        $this->expectException(PDOException::class);
        $memberModel->delete($memberId);
    }
}
