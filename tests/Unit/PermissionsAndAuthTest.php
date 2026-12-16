<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PermissionsAndAuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testOnlyTwoApprovedRolesAreValid(): void
    {
        self::assertSame(['admin', 'employee'], Permissions::allRoles());
        self::assertTrue(Permissions::isValidRole('admin'));
        self::assertTrue(Permissions::isValidRole('employee'));
        self::assertFalse(Permissions::isValidRole('instructor'));
        self::assertFalse(Permissions::isValidRole('member'));
        self::assertFalse(Permissions::isValidRole('superadmin'));
    }

    public function testRolePermissionMatrixEnforcesTwoRoleSeparation(): void
    {
        // Admin tiene control completo incluyendo usuarios, instructores, clases, rutinas y dietas
        self::assertTrue(Permissions::can('admin', 'user', 'index'));
        self::assertTrue(Permissions::can('admin', 'user', 'store'));
        self::assertTrue(Permissions::can('admin', 'instructor', 'create'));
        self::assertTrue(Permissions::can('admin', 'instructor', 'deactivate'));
        self::assertTrue(Permissions::can('admin', 'class', 'store'));
        self::assertTrue(Permissions::can('admin', 'payment', 'store'));

        // Employee gestiona únicamente sus módulos operativos; módulos exclusivos de admin bloqueados
        self::assertTrue(Permissions::can('employee', 'member', 'store'));
        self::assertTrue(Permissions::can('employee', 'payment', 'store'));
        self::assertFalse(Permissions::can('employee', 'user', 'index'));
        self::assertFalse(Permissions::can('employee', 'user', 'store'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'index'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'show'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'create'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'update'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'deactivate'));
        self::assertFalse(Permissions::can('employee', 'class', 'index'));
        self::assertFalse(Permissions::can('employee', 'class', 'create'));
        self::assertFalse(Permissions::can('employee', 'class', 'store'));
        self::assertFalse(Permissions::can('employee', 'class', 'delete'));
        self::assertFalse(Permissions::can('employee', 'routine', 'index'));
        self::assertFalse(Permissions::can('employee', 'diet', 'index'));

        // El rol instructor ya no existe ni posee permisos en ningún módulo
        $controllers = [
            'member',
            'class',
            'payment',
            'instructor',
            'user',
            'service',
            'locker',
            'routine',
            'diet',
            'access',
            'product',
        ];
        foreach ($controllers as $ctrl) {
            self::assertFalse(Permissions::can('instructor', $ctrl, 'index'), "instructor::$ctrl::index");
        }
    }

    public function testAuthSessionLoginLogoutAndRejectsInvalidRole(): void
    {
        self::assertFalse(Auth::check());

        Auth::loginUser([
            'id' => 7,
            'full_name' => 'Ana Admin',
            'email' => 'admin@gimnasio.local',
            'role' => Permissions::ROLE_ADMIN,
        ]);

        self::assertTrue(Auth::check());
        self::assertSame(7, Auth::id());
        self::assertSame('admin', Auth::role());
        self::assertTrue(Auth::can('user', 'index'));

        Auth::logout();
        self::assertFalse(Auth::check());
        self::assertNull(Auth::user());

        // Sesión residual con rol instructor debe ser ignorada por Auth::user()
        $_SESSION['auth_user'] = [
            'id' => 99,
            'full_name' => 'Legado',
            'email' => 'legacy@gimnasio.local',
            'role' => 'instructor',
        ];
        self::assertFalse(Auth::check());
        self::assertNull(Auth::user());

        // Auth::loginUser() debe rechazar roles no válidos
        $this->expectException(DomainException::class);
        Auth::loginUser([
            'id' => 99,
            'full_name' => 'Legado',
            'email' => 'legacy@gimnasio.local',
            'role' => 'instructor',
        ]);
    }
}
