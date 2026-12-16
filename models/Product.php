<?php

declare(strict_types=1);

/**
 * Modelo de Catálogo e Inventario de Productos del Gimnasio (products — Módulo 6).
 */
class Product
{
    public const STATUSES = ['active', 'inactive'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    /**
     * Lista productos filtrables por categoría, estado y alerta de stock bajo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(
        ?string $categoryFilter = null,
        ?string $statusFilter = null,
        bool $lowStockOnly = false
    ): array {
        $sql = 'SELECT * FROM products';
        $conditions = [];
        $params = [];

        if ($categoryFilter !== null && $categoryFilter !== '') {
            $conditions[] = 'category = :category';
            $params['category'] = $categoryFilter;
        }

        if ($statusFilter !== null && Validator::inWhitelist($statusFilter, self::STATUSES)) {
            $conditions[] = 'status = :status';
            $params['status'] = $statusFilter;
        }

        if ($lowStockOnly) {
            $conditions[] = 'stock <= min_stock';
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY status ASC, name ASC, id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene las categorías registradas ordenadas alfabéticamente.
     *
     * @return array<int, string>
     */
    public function getCategories(): array
    {
        $stmt = $this->db->prepare('SELECT DISTINCT category FROM products ORDER BY category ASC');
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $categories = [];
        foreach ($rows as $row) {
            if (is_string($row) && $row !== '') {
                $categories[] = $row;
            }
        }

        return $categories;
    }

    /**
     * Obtiene los productos activos disponibles para venta.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActive(): array
    {
        $sql = "SELECT id, sku, name, category, price, stock, min_stock
                FROM products
                WHERE status = 'active'
                ORDER BY name ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un producto por su ID.
     *
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Verifica si ya existe un producto con el mismo SKU (sin distinguir mayúsculas).
     */
    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM products WHERE UPPER(TRIM(sku)) = UPPER(TRIM(:sku))';
        $params = ['sku' => $sku];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea un producto y registra su movimiento inicial de inventario si stock > 0.
     *
     * @param array{
     *     sku: string,
     *     name: string,
     *     category: string,
     *     description: ?string,
     *     price: float,
     *     stock: int,
     *     min_stock: int,
     *     status?: string,
     *     image_url?: ?string
     * } $data
     */
    public function create(array $data, ?int $userId = null): int
    {
        $this->db->beginTransaction();

        try {
            $imageUrl = $data['image_url'] ?? null;
            $sql = 'INSERT INTO products (
                        sku, name, category, description, price, stock, min_stock, status, image_url
                    ) VALUES (
                        :sku, :name, :category, :description, :price, :stock, :min_stock, :status, :image_url
                    )';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'sku' => strtoupper(trim($data['sku'])),
                'name' => $data['name'],
                'category' => $data['category'],
                'description' => ($data['description'] !== null && $data['description'] !== '')
                    ? $data['description']
                    : null,
                'price' => $data['price'],
                'stock' => $data['stock'],
                'min_stock' => $data['min_stock'],
                'status' => $data['status'] ?? 'active',
                'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
            ]);
            $productId = (int) $this->db->lastInsertId();

            if ($data['stock'] > 0) {
                $movStmt = $this->db->prepare(
                    "INSERT INTO product_stock_movements (
                        product_id, sale_id, user_id, movement_type,
                        quantity_change, stock_before, stock_after, reason
                    ) VALUES (
                        :product_id, NULL, :user_id, 'restock',
                        :quantity_change, 0, :stock_after, :reason
                    )"
                );
                $movStmt->execute([
                    'product_id' => $productId,
                    'user_id' => $userId,
                    'quantity_change' => $data['stock'],
                    'stock_after' => $data['stock'],
                    'reason' => 'Stock inicial al registrar producto',
                ]);
            }

            $this->db->commit();

            return $productId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Actualiza datos de catálogo del producto sin modificar stock directamente.
     *
     * @param array{
     *     sku: string,
     *     name: string,
     *     category: string,
     *     description: ?string,
     *     price: float,
     *     min_stock: int,
     *     status: string,
     *     image_url?: ?string
     * } $data
     */
    public function update(int $id, array $data): bool
    {
        $imageUrl = $data['image_url'] ?? null;
        $sql = 'UPDATE products
                SET sku = :sku,
                    name = :name,
                    category = :category,
                    description = :description,
                    price = :price,
                    min_stock = :min_stock,
                    status = :status,
                    image_url = :image_url,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'sku' => strtoupper(trim($data['sku'])),
            'name' => $data['name'],
            'category' => $data['category'],
            'description' => ($data['description'] !== null && $data['description'] !== '')
                ? $data['description']
                : null,
            'price' => $data['price'],
            'min_stock' => $data['min_stock'],
            'status' => $data['status'],
            'image_url' => ($imageUrl !== null && $imageUrl !== '') ? $imageUrl : null,
        ]);
    }

    /**
     * Activa o desactiva lógicamente un producto preservando su historial.
     */
    public function updateStatus(int $id, string $status): bool
    {
        $sql = 'UPDATE products
                SET status = :status,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id' => $id,
            'status' => $status,
        ]);
    }

    /**
     * Etiqueta legible en español para el estado del producto.
     */
    public static function statusLabel(string $status): string
    {
        $labels = [
            'active' => 'Activo',
            'inactive' => 'Inactivo',
        ];

        return $labels[$status] ?? 'Desconocido';
    }

    /**
     * Galería local curada de imágenes disponibles para productos (CSP 'self').
     *
     * @return array<string, string>
     */
    public static function availableImages(): array
    {
        return [
            '/assets/img/products/proteina.jpg' => 'Suplementos / Proteína',
            '/assets/img/products/bebida.jpg' => 'Bebidas / Hidratación',
            '/assets/img/products/accesorios.jpg' => 'Accesorios de Entrenamiento',
            '/assets/img/products/indumentaria.jpg' => 'Indumentaria Deportiva',
            '/assets/img/products/equipamiento.jpg' => 'Equipamiento y Pesas',
            '/assets/img/products/snacks.jpg' => 'Snacks Fitness',
        ];
    }
}
