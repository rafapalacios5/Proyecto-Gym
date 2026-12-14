<?php

declare(strict_types=1);

/**
 * Matriz centralizada de autorización basada en roles (RBAC — ADR-005).
 *
 * Roles aprobados: admin, employee, instructor.
 * Toda autorización debe ejecutarse en el servidor antes de procesar operaciones.
 */
class Permissions
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_EMPLOYEE = 'employee';
    public const ROLE_INSTRUCTOR = 'instructor';

    /**
     * Matriz centralizada: controller => [action => roles permitidos].
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private const MATRIX = [
        'member' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'store' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'edit' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'update' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'delete' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
        ],
        'class' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'store' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'edit' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'update' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'delete' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
        ],
        'payment' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'create' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'store' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
        ],
        'instructor' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'show' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN],
            'store' => [self::ROLE_ADMIN],
            'edit' => [self::ROLE_ADMIN],
            'update' => [self::ROLE_ADMIN],
            'deactivate' => [self::ROLE_ADMIN],
            'activate' => [self::ROLE_ADMIN],
        ],
        'user' => [
            'index' => [self::ROLE_ADMIN],
            'create' => [self::ROLE_ADMIN],
            'store' => [self::ROLE_ADMIN],
            'edit' => [self::ROLE_ADMIN],
            'update' => [self::ROLE_ADMIN],
            'toggleStatus' => [self::ROLE_ADMIN],
        ],
        'service' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN],
            'store' => [self::ROLE_ADMIN],
            'edit' => [self::ROLE_ADMIN],
            'update' => [self::ROLE_ADMIN],
            'toggleStatus' => [self::ROLE_ADMIN],
            'assignments' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'assignForm' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'assignStore' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'updateAssignmentStatus' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
        ],
        'locker' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN],
            'store' => [self::ROLE_ADMIN],
            'edit' => [self::ROLE_ADMIN],
            'update' => [self::ROLE_ADMIN],
            'toggleMaintenance' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'assignForm' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'assignStore' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'release' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'history' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
        ],
        'routine' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'show' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'store' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'edit' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'update' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'toggleStatus' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'addExercise' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'editExercise' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'updateExercise' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'deleteExercise' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
        ],
        'diet' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'show' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'store' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'edit' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'update' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'toggleStatus' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'saveMeal' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
            'deleteMeal' => [self::ROLE_ADMIN, self::ROLE_INSTRUCTOR],
        ],
        'access' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'checkIn' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'checkOut' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'byMember' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
        ],
        'product' => [
            'index' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE, self::ROLE_INSTRUCTOR],
            'create' => [self::ROLE_ADMIN],
            'store' => [self::ROLE_ADMIN],
            'edit' => [self::ROLE_ADMIN],
            'update' => [self::ROLE_ADMIN],
            'toggleStatus' => [self::ROLE_ADMIN],
            'restockForm' => [self::ROLE_ADMIN],
            'restockStore' => [self::ROLE_ADMIN],
            'saleForm' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'saleStore' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'sales' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
            'movements' => [self::ROLE_ADMIN, self::ROLE_EMPLOYEE],
        ],
    ];

    /**
     * Retorna la lista de roles válidos en el sistema.
     *
     * @return array<int, string>
     */
    public static function allRoles(): array
    {
        return [
            self::ROLE_ADMIN,
            self::ROLE_EMPLOYEE,
            self::ROLE_INSTRUCTOR,
        ];
    }

    /**
     * Verifica si un rol es válido según ADR-005.
     */
    public static function isValidRole(string $role): bool
    {
        return in_array($role, self::allRoles(), true);
    }

    /**
     * Evalúa si un rol tiene permiso para ejecutar una acción en un controlador.
     */
    public static function can(string $role, string $controller, string $action): bool
    {
        if (!self::isValidRole($role)) {
            return false;
        }

        if (!isset(self::MATRIX[$controller][$action])) {
            return false;
        }

        return in_array($role, self::MATRIX[$controller][$action], true);
    }

    /**
     * Etiqueta legible en español para mostrar en la interfaz.
     */
    public static function roleLabel(string $role): string
    {
        $labels = [
            self::ROLE_ADMIN => 'Administrador',
            self::ROLE_EMPLOYEE => 'Empleado',
            self::ROLE_INSTRUCTOR => 'Instructor',
        ];

        return $labels[$role] ?? 'Desconocido';
    }
}
