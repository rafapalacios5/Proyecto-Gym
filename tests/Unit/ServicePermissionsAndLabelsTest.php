<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ServicePermissionsAndLabelsTest extends TestCase
{
    public function testServicePermissionsFollowApprovedRbacMatrix(): void
    {
        // Admin gestiona catálogo y contrataciones
        self::assertTrue(Permissions::can('admin', 'service', 'index'));
        self::assertTrue(Permissions::can('admin', 'service', 'create'));
        self::assertTrue(Permissions::can('admin', 'service', 'store'));
        self::assertTrue(Permissions::can('admin', 'service', 'edit'));
        self::assertTrue(Permissions::can('admin', 'service', 'update'));
        self::assertTrue(Permissions::can('admin', 'service', 'toggleStatus'));
        self::assertTrue(Permissions::can('admin', 'service', 'assignments'));
        self::assertTrue(Permissions::can('admin', 'service', 'assignForm'));
        self::assertTrue(Permissions::can('admin', 'service', 'assignStore'));
        self::assertTrue(Permissions::can('admin', 'service', 'updateAssignmentStatus'));

        // Employee consulta catálogo y gestiona contrataciones, pero NO edita catálogo
        self::assertTrue(Permissions::can('employee', 'service', 'index'));
        self::assertTrue(Permissions::can('employee', 'service', 'assignments'));
        self::assertTrue(Permissions::can('employee', 'service', 'assignForm'));
        self::assertTrue(Permissions::can('employee', 'service', 'assignStore'));
        self::assertTrue(Permissions::can('employee', 'service', 'updateAssignmentStatus'));
        self::assertFalse(Permissions::can('employee', 'service', 'create'));
        self::assertFalse(Permissions::can('employee', 'service', 'store'));
        self::assertFalse(Permissions::can('employee', 'service', 'edit'));
        self::assertFalse(Permissions::can('employee', 'service', 'update'));
        self::assertFalse(Permissions::can('employee', 'service', 'toggleStatus'));

        // Instructor solo lectura sobre catálogo y contrataciones
        self::assertTrue(Permissions::can('instructor', 'service', 'index'));
        self::assertTrue(Permissions::can('instructor', 'service', 'assignments'));
        self::assertFalse(Permissions::can('instructor', 'service', 'create'));
        self::assertFalse(Permissions::can('instructor', 'service', 'assignStore'));
        self::assertFalse(Permissions::can('instructor', 'service', 'updateAssignmentStatus'));
    }

    public function testMemberServiceStatusLabels(): void
    {
        self::assertSame('Activo', MemberService::statusLabel('active'));
        self::assertSame('Completado', MemberService::statusLabel('completed'));
        self::assertSame('Cancelado', MemberService::statusLabel('cancelled'));
        self::assertSame('Desconocido', MemberService::statusLabel('other'));
    }
}
