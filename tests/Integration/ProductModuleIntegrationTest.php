<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pruebas de integración PostgreSQL para el Módulo 6 — Gestión de Productos (ADR-006).
 *
 * Ejercita transacciones reales (BEGIN / SELECT ... FOR UPDATE / COMMIT / ROLLBACK),
 * recálculo de montos en servidor, kardex y prevención de sobreventa.
 */
final class ProductModuleIntegrationTest extends TestCase
{
    private ?PDO $pdo = null;

    /** @var array<int, int> */
    private array $createdProductIds = [];

    /** @var array<int, int> */
    private array $createdMemberIds = [];

    protected function setUp(): void
    {
        if (Env::get('DB_TEST_ENABLED', 'false') !== 'true') {
            self::markTestSkipped('Definir DB_TEST_ENABLED=true con PostgreSQL activo para ejecutar pruebas de BD.');
        }

        $this->pdo = Database::getInstance()->getConnection();
        $this->createdProductIds = [];
        $this->createdMemberIds = [];
    }

    protected function tearDown(): void
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            return;
        }

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        foreach ($this->createdProductIds as $productId) {
            $stmt = $pdo->prepare('DELETE FROM product_stock_movements WHERE product_id = :id');
            $stmt->execute(['id' => $productId]);

            $stmt = $pdo->prepare('DELETE FROM product_sales WHERE product_id = :id');
            $stmt->execute(['id' => $productId]);

            $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
            $stmt->execute(['id' => $productId]);
        }

        foreach ($this->createdMemberIds as $memberId) {
            $stmt = $pdo->prepare('DELETE FROM members WHERE id = :id');
            $stmt->execute(['id' => $memberId]);
        }
    }

    public function testTransactionalSaleOversellRollbackAndKardexTraceability(): void
    {
        $pdo = $this->requirePdo();
        $productModel = new Product($pdo);
        $saleModel = new ProductSale($pdo);
        $movementModel = new ProductStockMovement($pdo);
        $memberModel = new Member($pdo);

        $memberId = $this->createTestMember($memberModel, 'ventas.test@gimnasio.local', 'Cliente Compras');

        // CP-PRO-01: Crear producto con stock inicial 10 genera movimiento inicial
        $productId = $this->createTestProduct($productModel, 'TST-PRO-01', 25.50, 10, 'active');
        $initialMovements = $movementModel->getAll($productId, null);
        self::assertCount(1, $initialMovements);
        self::assertSame('restock', $initialMovements[0]['movement_type']);
        self::assertSame(10, (int) $initialMovements[0]['stock_after']);

        // CP-PRO-02 y CP-PRO-06: Venta válida de 3 unidades calcula total en servidor (76.50) y descuenta stock a 7
        $sale = $saleModel->recordSale($productId, 3, 'card', $memberId, null, 'Venta prueba');
        self::assertSame(25.50, $sale['unit_price']);
        self::assertSame(76.50, $sale['total_amount']);
        self::assertSame(7, $sale['stock_after']);

        $updatedProduct = $productModel->getById($productId);
        self::assertIsArray($updatedProduct);
        self::assertSame(7, (int) $updatedProduct['stock']);

        $storedSale = $saleModel->getById($sale['sale_id']);
        self::assertIsArray($storedSale);
        self::assertSame('76.50', number_format((float) $storedSale['total_amount'], 2, '.', ''));

        // CP-PRO-03: Intentar vender 8 cuando hay 7 -> DomainException + ROLLBACK (stock intacto en 7)
        try {
            $saleModel->recordSale($productId, 8, 'cash', $memberId, null, 'Intento sobreventa');
            self::fail('Se esperaba DomainException por stock insuficiente.');
        } catch (DomainException $e) {
            self::assertStringContainsString('insuficiente', strtolower($e->getMessage()));
        }

        $afterFailedSale = $productModel->getById($productId);
        self::assertIsArray($afterFailedSale);
        self::assertSame(7, (int) $afterFailedSale['stock']);
        self::assertCount(1, $saleModel->getAll($productId, null, null, null));

        // Reposición (+5 -> 12) y ajuste negativo (-2 -> 10)
        $movementModel->adjustStock($productId, 'restock', 5, null, 'Compra proveedor');
        $movementModel->adjustStock($productId, 'adjustment', -2, null, 'Merma inventario');

        $afterAdjustments = $productModel->getById($productId);
        self::assertIsArray($afterAdjustments);
        self::assertSame(10, (int) $afterAdjustments['stock']);
        self::assertCount(4, $movementModel->getAll($productId, null));

        // Ajuste que dejaría stock negativo debe revertirse
        try {
            $movementModel->adjustStock($productId, 'adjustment', -15, null, 'Ajuste inválido');
            self::fail('Se esperaba DomainException al intentar dejar stock negativo.');
        } catch (DomainException $e) {
            self::assertStringContainsString('negativo', strtolower($e->getMessage()));
        }
    }

    public function testInactiveProductCannotBeSold(): void
    {
        $pdo = $this->requirePdo();
        $productModel = new Product($pdo);
        $saleModel = new ProductSale($pdo);

        $productId = $this->createTestProduct($productModel, 'TST-PRO-02', 15.00, 5, 'inactive');

        // CP-PRO-05: Producto inactivo no puede venderse
        try {
            $saleModel->recordSale($productId, 1, 'cash', null, null, null);
            self::fail('Se esperaba DomainException al vender un producto inactivo.');
        } catch (DomainException $e) {
            self::assertStringContainsString('inactivo', strtolower($e->getMessage()));
        }

        $unchanged = $productModel->getById($productId);
        self::assertIsArray($unchanged);
        self::assertSame(5, (int) $unchanged['stock']);
    }

    private function requirePdo(): PDO
    {
        $pdo = $this->pdo;
        if (!$pdo instanceof PDO) {
            self::fail('Conexión PDO no inicializada.');
        }

        return $pdo;
    }

    private function createTestMember(Member $memberModel, string $email, string $name): int
    {
        $id = $memberModel->create([
            'name' => $name,
            'email' => $email,
            'phone' => '0998887777',
            'registration_date' => '2026-02-01',
        ]);
        $this->createdMemberIds[] = $id;

        return $id;
    }

    private function createTestProduct(
        Product $productModel,
        string $sku,
        float $price,
        int $stock,
        string $status
    ): int {
        $id = $productModel->create([
            'sku' => $sku,
            'name' => 'Producto Test ' . $sku,
            'category' => 'Pruebas',
            'description' => 'Producto de prueba automatizada',
            'price' => $price,
            'stock' => $stock,
            'min_stock' => 2,
            'status' => $status,
        ]);
        $this->createdProductIds[] = $id;

        return $id;
    }
}
