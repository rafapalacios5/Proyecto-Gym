<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DietPermissionsAndLabelsTest extends TestCase
{
    public function testDietPermissionsFollowApprovedRbacMatrix(): void
    {
        $allActions = [
            'index',
            'show',
            'create',
            'store',
            'edit',
            'update',
            'toggleStatus',
            'saveMeal',
            'deleteMeal',
        ];

        // Solo Admin tiene CRUD completo de planes alimenticios y comidas; rol instructor eliminado
        foreach ($allActions as $action) {
            self::assertTrue(Permissions::can('admin', 'diet', $action), "admin::$action");
            self::assertFalse(Permissions::can('instructor', 'diet', $action), "instructor::$action");
        }

        // Employee no tiene acceso al módulo administrativo de dietas (CP-DIE-06)
        foreach ($allActions as $action) {
            self::assertFalse(Permissions::can('employee', 'diet', $action), "employee::$action");
        }
    }

    public function testDietPlanAndMealLabelsAndKeys(): void
    {
        self::assertSame('Activo', DietPlan::statusLabel('active'));
        self::assertSame('Finalizado', DietPlan::statusLabel('finished'));
        self::assertSame('Desconocido', DietPlan::statusLabel('other'));

        self::assertCount(7, DietMeal::allDays());
        self::assertSame('Lunes', DietMeal::dayLabel(1));
        self::assertSame('Domingo', DietMeal::dayLabel(7));

        self::assertSame(
            ['breakfast', 'mid_morning', 'lunch', 'afternoon_snack', 'dinner'],
            DietMeal::mealTypeKeys()
        );
        self::assertSame('Desayuno', DietMeal::mealTypeLabel('breakfast'));
        self::assertSame('Media mañana', DietMeal::mealTypeLabel('mid_morning'));
        self::assertSame('Almuerzo', DietMeal::mealTypeLabel('lunch'));
        self::assertSame('Merienda', DietMeal::mealTypeLabel('afternoon_snack'));
        self::assertSame('Cena', DietMeal::mealTypeLabel('dinner'));
        self::assertSame('Desconocido', DietMeal::mealTypeLabel('brunch'));
    }
}
