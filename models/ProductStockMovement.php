<?php

declare(strict_types=1);

/**
 * Modelo de Kardex y Ajustes Transaccionales de Stock (product_stock_movements — Módulo 6, ADR-006).
 */
class ProductStockMovement
{
    public const TYPES = ['restock', 'sale', 'adjustment'];
    public const MANUAL_TYPES = ['restock', 'adjustment'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Obtiene el historial de movimientos de stock filtrable por producto y tipo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?int $productId = null, ?string $typeFilter = null): array
    {
        $sql = 'SELECT psm.*,
                       p.sku AS product_sku,
                       p.name AS product_name,
                       u.full_name AS user_name
                FROM product_stock_movements psm
                INNER JOIN products p ON p.id = psm.product_id
                LEFT JOIN users u ON u.id = psm.user_id';

        $conditions = [];
        $params = [];

        if ($productId !== null) {
            $conditions[] = 'psm.product_id = :product_id';
            $params['product_id'] = $productId;
        }

        if ($typeFilter !== null && Validator::inWhitelist($typeFilter, self::TYPES)) {
            $conditions[] = 'psm.movement_type = :movement_type';
            $params['movement_type'] = $typeFilter;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY psm.created_at DESC, psm.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Registra una reposición o ajuste de stock dentro de una transacción con bloqueo FOR UPDATE.
     *
     * @throws DomainException Si el tipo es inválido, el cambio es 0 o el stock resultante sería negativo.
     */
    public function adjustStock(
        int $productId,
        string $movementType,
        int $quantityChange,
        ?int $userId = null,
        ?string $reason = null
    ): int {
        if (!Validator::inWhitelist($movementType, self::MANUAL_TYPES)) {
            throw new DomainException('Tipo de movimiento manual inválido (use restock o adjustment).');
        }

        if ($quantityChange === 0) {
            throw new DomainException('La cantidad de movimiento debe ser distinta de 0.');
        }

        if ($movementType === 'restock' && $quantityChange < 0) {
            throw new DomainException('Una reposición de stock debe tener una cantidad positiva.');
        }

        $this->db->beginTransaction();

        try {
            $lockStmt = $this->db->prepare('SELECT id, stock FROM products WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $productId]);
            $product = $lockStmt->fetch();

            if (!is_array($product)) {
                throw new DomainException('El producto seleccionado no existe.');
            }

            $stockBefore = (int) $product['stock'];
            $stockAfter = $stockBefore + $quantityChange;
            if ($stockAfter < 0) {
                throw new DomainException(
                    'El ajuste solicitado dejaría el stock en negativo (disponible actual: ' . $stockBefore . ').'
                );
            }

            $updateStmt = $this->db->prepare(
                'UPDATE products
                 SET stock = :stock_after, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $updateStmt->execute([
                'id' => $productId,
                'stock_after' => $stockAfter,
            ]);

            $insertStmt = $this->db->prepare(
                'INSERT INTO product_stock_movements (
                    product_id, sale_id, user_id, movement_type,
                    quantity_change, stock_before, stock_after, reason
                ) VALUES (
                    :product_id, NULL, :user_id, :movement_type,
                    :quantity_change, :stock_before, :stock_after, :reason
                )'
            );
            $insertStmt->execute([
                'product_id' => $productId,
                'user_id' => $userId,
                'movement_type' => $movementType,
                'quantity_change' => $quantityChange,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reason' => ($reason !== null && $reason !== '') ? $reason : null,
            ]);
            $movementId = (int) $this->db->lastInsertId();

            $this->db->commit();

            return $movementId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Etiqueta legible en español para el tipo de movimiento de inventario.
     */
    public static function typeLabel(string $type): string
    {
        $labels = [
            'restock' => 'Reposición',
            'sale' => 'Venta',
            'adjustment' => 'Ajuste',
        ];

        return $labels[$type] ?? 'Desconocido';
    }
}
