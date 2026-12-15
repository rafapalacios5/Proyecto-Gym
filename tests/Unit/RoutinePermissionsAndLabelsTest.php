<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class RoutinePermissionsAndLabelsTest extends TestCase
{
    public function testRoutinePermissionsFollowApprovedRbacMatrix(): void
    {
        $allActions = [
            'index',
            'show',
            'create',
            'store',
            'edit',
            'update',
            'toggleStatus',
            'addExercise',
            'editExercise',
            'updateExercise',
            'deleteExercise',
        ];

        // Solo Admin tiene CRUD completo de rutinas y ejercicios; rol instructor eliminado
        foreach ($allActions as $action) {
            self::assertTrue(Permissions::can('admin', 'routine', $action), "admin::$action");
            self::assertFalse(Permissions::can('instructor', 'routine', $action), "instructor::$action");
        }

        // Employee tiene únicamente acceso de lectura (CP-RUT-05)
        self::assertTrue(Permissions::can('employee', 'routine', 'index'));
        self::assertTrue(Permissions::can('employee', 'routine', 'show'));
        foreach (array_diff($allActions, ['index', 'show']) as $writeAction) {
            self::assertFalse(Permissions::can('employee', 'routine', $writeAction), "employee::$writeAction");
        }
    }

    public function testRoutineLabelsAndNonNegativeIntValidator(): void
    {
        self::assertSame('Principiante', WorkoutRoutine::levelLabel('beginner'));
        self::assertSame('Intermedio', WorkoutRoutine::levelLabel('intermediate'));
        self::assertSame('Avanzado', WorkoutRoutine::levelLabel('advanced'));
        self::assertSame('Desconocido', WorkoutRoutine::levelLabel('expert'));

        self::assertSame('Activa', WorkoutRoutine::statusLabel('active'));
        self::assertSame('Finalizada', WorkoutRoutine::statusLabel('finished'));
        self::assertSame('Desconocido', WorkoutRoutine::statusLabel('other'));

        self::assertCount(7, RoutineExercise::allDays());
        self::assertSame('Lunes', RoutineExercise::dayLabel(1));
        self::assertSame('Domingo', RoutineExercise::dayLabel(7));
        self::assertSame('Día inválido', RoutineExercise::dayLabel(8));

        self::assertSame(0, Validator::nonNegativeInt('0'));
        self::assertSame(60, Validator::nonNegativeInt('60'));
        self::assertNull(Validator::nonNegativeInt('-10'));
        self::assertNull(Validator::nonNegativeInt('abc'));
    }
}
