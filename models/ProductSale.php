<?php

declare(strict_types=1);

/**
 * Modelo de Ventas de Productos del Gimnasio (product_sales — Módulo 6, ADR-006).
 *
 * Decisión financiera aprobada: las ventas de productos se registran en esta tabla
 * de forma independiente a payments (membresías) y member_services (servicios).
 * Toda venta se ejecuta en transacción PDO con bloqueo FOR UPDATE para impedir sobreventa.
 */
class ProductSale
{
    public const PAYMENT_METHODS = ['cash', 'card', 'transfer'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene el historial de ventas filtrable por producto, miembro y fechas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
        ?int $productId = null,
        ?int $memberId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $sql = 'SELECT ps.*,
                       p.sku AS product_sku,
                       p.name AS product_name,
                       p.category AS product_category,
                       m.name AS member_name,
                       m.email AS member_email,
                       u.full_name AS sold_by_name
                FROM product_sales ps
                INNER JOIN products p ON p.id = ps.product_id
                LEFT JOIN members m ON m.id = ps.member_id
                LEFT JOIN users u ON u.id = ps.sold_by_user_id';

        $conditions = [];
        $params = [];

        if ($productId !== null) {
            $conditions[] = 'ps.product_id = :product_id';
            $params['product_id'] = $productId;
        }

        if ($memberId !== null) {
            $conditions[] = 'ps.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($dateFrom !== null && Validator::isValidDate($dateFrom)) {
            $conditions[] = 'ps.sale_date::date >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== null && Validator::isValidDate($dateTo)) {
            $conditions[] = 'ps.sale_date::date <= :date_to';
            $params['date_to'] = $dateTo;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY ps.sale_date DESC, ps.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una venta puntual por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $sql = 'SELECT ps.*,
                       p.sku AS product_sku,
                       p.name AS product_name,
                       m.name AS member_name
                FROM product_sales ps
                INNER JOIN products p ON p.id = ps.product_id
                LEFT JOIN members m ON m.id = ps.member_id
                WHERE ps.id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Ejecuta una venta atómica bloqueando la fila del producto con FOR UPDATE,
     * recalculando unit_price y total_amount en servidor, descontando stock y registrando kardex.
     *
     * @return array{
     *     sale_id: int,
     *     unit_price: float,
     *     total_amount: float,
     *     stock_after: int
     * }
     * @throws DomainException Si el producto está inactivo, no existe o no hay stock suficiente.
     */
    public function recordSale(
        int $productId,
        int $quantity,
        string $paymentMethod,
        ?int $memberId = null,
        ?int $soldByUserId = null,
        ?string $notes = null
    ): array {
        if ($quantity <= 0) {
            throw new DomainException('La cantidad a vender debe ser mayor a 0.');
        }

        if (!Validator::inWhitelist($paymentMethod, self::PAYMENT_METHODS)) {
            throw new DomainException('Método de pago no válido.');
        }

        $this->db->beginTransaction();

        try {
            $lockStmt = $this->db->prepare(
                'SELECT id, name, price, stock, status FROM products WHERE id = :id FOR UPDATE'
            );
            $lockStmt->execute(['id' => $productId]);
            $product = $lockStmt->fetch();

            if (!is_array($product)) {
                throw new DomainException('El producto seleccionado no existe.');
            }

            if ((string) $product['status'] !== 'active') {
                throw new DomainException('No se puede registrar la venta de un producto inactivo.');
            }

            $stockBefore = (int) $product['stock'];
            if ($stockBefore < $quantity) {
                throw new DomainException(
                    'Stock insuficiente para "' . (string) $product['name']
                    . '". Disponible: ' . $stockBefore . ', solicitado: ' . $quantity . '.'
                );
            }

            if ($memberId !== null) {
                $memberStmt = $this->db->prepare('SELECT id FROM members WHERE id = :id');
                $memberStmt->execute(['id' => $memberId]);
                if ($memberStmt->fetch() === false) {
                    throw new DomainException('El miembro seleccionado no existe.');
                }
            }

            // Cálculo estricto en servidor (nunca se confía en montos del navegador)
            $unitPrice = round((float) $product['price'], 2);
            $totalAmount = round($unitPrice * $quantity, 2);
            $stockAfter = $stockBefore - $quantity;

            $deductStmt = $this->db->prepare(
                'UPDATE products
                 SET stock = stock - :quantity, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $deductStmt->execute([
                'id' => $productId,
                'quantity' => $quantity,
            ]);

            $saleStmt = $this->db->prepare(
                'INSERT INTO product_sales (
                    product_id, member_id, sold_by_user_id,
                    quantity, unit_price, total_amount, payment_method, notes
                ) VALUES (
                    :product_id, :member_id, :sold_by_user_id,
                    :quantity, :unit_price, :total_amount, :payment_method, :notes
                )'
            );
            $saleStmt->execute([
                'product_id' => $productId,
                'member_id' => $memberId,
                'sold_by_user_id' => $soldByUserId,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'notes' => ($notes !== null && $notes !== '') ? $notes : null,
            ]);
            $saleId = (int) $this->db->lastInsertId();

            $movStmt = $this->db->prepare(
                "INSERT INTO product_stock_movements (
                    product_id, sale_id, user_id, movement_type,
                    quantity_change, stock_before, stock_after, reason
                ) VALUES (
                    :product_id, :sale_id, :user_id, 'sale',
                    :quantity_change, :stock_before, :stock_after, :reason
                )"
            );
            $movStmt->execute([
                'product_id' => $productId,
                'sale_id' => $saleId,
                'user_id' => $soldByUserId,
                'quantity_change' => -$quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => 'Venta #' . $saleId,
            ]);

            $this->db->commit();

            return [
                'sale_id' => $saleId,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'stock_after' => $stockAfter,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Etiqueta legible en español para el método de pago.
     */
    public static function paymentMethodLabel(string $method): string
    {
        $labels = [
            'cash' => 'Efectivo',
            'card' => 'Tarjeta',
            'transfer' => 'Transferencia',
        ];

        return $labels[$method] ?? 'Desconocido';
    }
}
