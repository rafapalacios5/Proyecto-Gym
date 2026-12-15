<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AccessPermissionsAndLabelsTest extends TestCase
{
    public function testAccessPermissionsFollowApprovedRbacMatrix(): void
    {
        $allActions = ['index', 'create', 'checkIn', 'checkOut', 'byMember'];

        // Admin y Employee registran entradas/salidas y consultan historial
        foreach ($allActions as $action) {
            self::assertTrue(Permissions::can('admin', 'access', $action), "admin::$action");
            self::assertTrue(Permissions::can('employee', 'access', $action), "employee::$action");
        }

        // Rol instructor eliminado: sin ningún permiso
        foreach ($allActions as $action) {
            self::assertFalse(Permissions::can('instructor', 'access', $action), "instructor::$action");
        }
    }

    public function testAccessLogStatusLabels(): void
    {
        self::assertSame('Autorizado', AccessLog::statusLabel('allowed'));
        self::assertSame('Denegado', AccessLog::statusLabel('denied'));
        self::assertSame('Desconocido', AccessLog::statusLabel('other'));
    }
}
