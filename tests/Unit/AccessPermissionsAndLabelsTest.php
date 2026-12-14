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

        // Instructor solo lectura (CP-ACC-07)
        self::assertTrue(Permissions::can('instructor', 'access', 'index'));
        self::assertTrue(Permissions::can('instructor', 'access', 'byMember'));
        self::assertFalse(Permissions::can('instructor', 'access', 'create'));
        self::assertFalse(Permissions::can('instructor', 'access', 'checkIn'));
        self::assertFalse(Permissions::can('instructor', 'access', 'checkOut'));
    }

    public function testAccessLogStatusLabels(): void
    {
        self::assertSame('Autorizado', AccessLog::statusLabel('allowed'));
        self::assertSame('Denegado', AccessLog::statusLabel('denied'));
        self::assertSame('Desconocido', AccessLog::statusLabel('other'));
    }
}
