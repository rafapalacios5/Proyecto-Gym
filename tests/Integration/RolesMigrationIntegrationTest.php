<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para los dos roles definitivos (admin, employee)
 * y la desvinculación de cuentas de acceso en instructors (ADR-005 actualizado).
 */
final class RolesMigrationIntegrationTest extends TestCase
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

    public function testUsersRoleConstraintRejectsInstructorRole(): void
    {
        $pdo = $this->requirePdo();
        $userModel = new User($pdo);

        try {
            $userModel->create([
                'full_name' => 'Cuenta Rechazada',
                'email' => 'rechazado.instructor@gimnasio.local',
                'password' => 'ClaveSegura2026',
                'role' => 'instructor',
                'status' => 'active',
            ]);
            self::fail('Se esperaba PDOException al intentar insertar un usuario con rol instructor.');
        } catch (PDOException $e) {
            self::assertSame('23514', $e->getCode());
        }
    }

    public function testInstructorsHasNoUserIdColumnAndArchiveTableHasNoPasswordColumn(): void
    {
        $pdo = $this->requirePdo();

        $instColStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = 'instructors'
               AND column_name = 'user_id'"
        );
        $instColStmt->execute();
        self::assertSame(0, (int) $instColStmt->fetchColumn());

        $archiveStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = 'public'
               AND table_name = 'retired_instructor_users'"
        );
        $archiveStmt->execute();
        self::assertSame(1, (int) $archiveStmt->fetchColumn());

        $pwdColStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = 'public'
               AND table_name = 'retired_instructor_users'
               AND column_name ILIKE '%password%'"
        );
        $pwdColStmt->execute();
        self::assertSame(0, (int) $pwdColStmt->fetchColumn());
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
