<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LockerPermissionsAndLabelsTest extends TestCase
{
    public function testLockerPermissionsFollowApprovedRbacMatrix(): void
    {
        // Admin gestiona catálogo, mantenimiento, asignaciones, liberaciones e historial
        self::assertTrue(Permissions::can('admin', 'locker', 'index'));
        self::assertTrue(Permissions::can('admin', 'locker', 'create'));
        self::assertTrue(Permissions::can('admin', 'locker', 'store'));
        self::assertTrue(Permissions::can('admin', 'locker', 'edit'));
        self::assertTrue(Permissions::can('admin', 'locker', 'update'));
        self::assertTrue(Permissions::can('admin', 'locker', 'toggleMaintenance'));
        self::assertTrue(Permissions::can('admin', 'locker', 'assignForm'));
        self::assertTrue(Permissions::can('admin', 'locker', 'assignStore'));
        self::assertTrue(Permissions::can('admin', 'locker', 'release'));
        self::assertTrue(Permissions::can('admin', 'locker', 'history'));

        // Employee gestiona mantenimiento, asignaciones, liberaciones e historial, pero NO crea/edita catálogo
        self::assertTrue(Permissions::can('employee', 'locker', 'index'));
        self::assertTrue(Permissions::can('employee', 'locker', 'toggleMaintenance'));
        self::assertTrue(Permissions::can('employee', 'locker', 'assignForm'));
        self::assertTrue(Permissions::can('employee', 'locker', 'assignStore'));
        self::assertTrue(Permissions::can('employee', 'locker', 'release'));
        self::assertTrue(Permissions::can('employee', 'locker', 'history'));
        self::assertFalse(Permissions::can('employee', 'locker', 'create'));
        self::assertFalse(Permissions::can('employee', 'locker', 'store'));
        self::assertFalse(Permissions::can('employee', 'locker', 'edit'));
        self::assertFalse(Permissions::can('employee', 'locker', 'update'));

        // Rol instructor ya no existe ni tiene acceso al módulo
        self::assertFalse(Permissions::can('instructor', 'locker', 'index'));
        self::assertFalse(Permissions::can('instructor', 'locker', 'history'));
        self::assertFalse(Permissions::can('instructor', 'locker', 'create'));
        self::assertFalse(Permissions::can('instructor', 'locker', 'toggleMaintenance'));
        self::assertFalse(Permissions::can('instructor', 'locker', 'assignStore'));
        self::assertFalse(Permissions::can('instructor', 'locker', 'release'));
    }

    public function testLockerAndAssignmentLabels(): void
    {
        self::assertSame('Pequeño', Locker::sizeLabel('small'));
        self::assertSame('Mediano', Locker::sizeLabel('medium'));
        self::assertSame('Grande', Locker::sizeLabel('large'));
        self::assertSame('Desconocido', Locker::sizeLabel('xl'));

        self::assertSame('Disponible', Locker::statusLabel('available'));
        self::assertSame('Ocupado', Locker::statusLabel('occupied'));
        self::assertSame('Mantenimiento', Locker::statusLabel('maintenance'));
        self::assertSame('Desconocido', Locker::statusLabel('other'));

        self::assertSame('Activa', LockerAssignment::statusLabel('active'));
        self::assertSame('Liberada', LockerAssignment::statusLabel('released'));
        self::assertSame('Desconocido', LockerAssignment::statusLabel('other'));
    }
}
