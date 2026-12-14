<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ProductPermissionsAndLabelsTest extends TestCase
{
    public function testProductPermissionsFollowApprovedRbacMatrix(): void
    {
        $allActions = [
            'index',
            'create',
            'store',
            'edit',
            'update',
            'toggleStatus',
            'restockForm',
            'restockStore',
            'saleForm',
            'saleStore',
            'sales',
            'movements',
        ];

        // Admin tiene control completo de catálogo, stock y ventas
        foreach ($allActions as $action) {
            self::assertTrue(Permissions::can('admin', 'product', $action), "admin::$action");
        }

        // Employee consulta inventario/kardex y gestiona ventas; no edita catálogo ni ajusta stock (CP-PRO-07)
        $employeeAllowed = ['index', 'saleForm', 'saleStore', 'sales', 'movements'];
        foreach ($employeeAllowed as $action) {
            self::assertTrue(Permissions::can('employee', 'product', $action), "employee::$action");
        }
        foreach (array_diff($allActions, $employeeAllowed) as $deniedAction) {
            self::assertFalse(Permissions::can('employee', 'product', $deniedAction), "employee::$deniedAction");
        }

        // Instructor solo lectura sobre catálogo
        self::assertTrue(Permissions::can('instructor', 'product', 'index'));
        foreach (array_diff($allActions, ['index']) as $deniedAction) {
            self::assertFalse(Permissions::can('instructor', 'product', $deniedAction), "instructor::$deniedAction");
        }
    }

    public function testProductSaleAndMovementLabels(): void
    {
        self::assertSame('Activo', Product::statusLabel('active'));
        self::assertSame('Inactivo', Product::statusLabel('inactive'));
        self::assertSame('Desconocido', Product::statusLabel('other'));

        self::assertSame('Efectivo', ProductSale::paymentMethodLabel('cash'));
        self::assertSame('Tarjeta', ProductSale::paymentMethodLabel('card'));
        self::assertSame('Transferencia', ProductSale::paymentMethodLabel('transfer'));
        self::assertSame('Desconocido', ProductSale::paymentMethodLabel('crypto'));

        self::assertSame('Reposición', ProductStockMovement::typeLabel('restock'));
        self::assertSame('Venta', ProductStockMovement::typeLabel('sale'));
        self::assertSame('Ajuste', ProductStockMovement::typeLabel('adjustment'));
        self::assertSame('Desconocido', ProductStockMovement::typeLabel('other'));
    }
}
