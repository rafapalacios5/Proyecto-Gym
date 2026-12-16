<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 6 — Gestión de Productos, Inventario y Ventas Transaccionales.
 */
class ProductController
{
    private Product $productModel;
    private ProductSale $saleModel;
    private ProductStockMovement $movementModel;
    private Member $memberModel;

    public function __construct(
        ?Product $productModel = null,
        ?ProductSale $saleModel = null,
        ?ProductStockMovement $movementModel = null,
        ?Member $memberModel = null
    ) {
        $this->productModel = $productModel ?? new Product();
        $this->saleModel = $saleModel ?? new ProductSale();
        $this->movementModel = $movementModel ?? new ProductStockMovement();
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Catálogo e inventario filtrable por categoría, estado y stock bajo.
     */
    public function index(): void
    {
        Auth::requirePermission('product', 'index');

        $categories = $this->productModel->getCategories();
        $rawCategory = Validator::trimmedString($_GET['category'] ?? '');
        $categoryFilter = ($rawCategory !== '' && in_array($rawCategory, $categories, true))
            ? $rawCategory
            : null;

        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $statusFilter = Validator::inWhitelist($rawStatus, Product::STATUSES) ? $rawStatus : null;

        $lowStockOnly = (Validator::trimmedString($_GET['low_stock'] ?? '') === '1');
        $products = $this->productModel->getAll($categoryFilter, $statusFilter, $lowStockOnly);

        require __DIR__ . '/../views/products/index.php';
    }

    /**
     * Muestra el formulario para registrar un nuevo producto.
     */
    public function create(): void
    {
        Auth::requirePermission('product', 'create');

        $errors = [];
        $formData = [
            'sku' => '',
            'name' => '',
            'category' => '',
            'description' => '',
            'price' => '',
            'stock' => '0',
            'min_stock' => '5',
            'status' => 'active',
            'image_url' => '',
        ];

        require __DIR__ . '/../views/products/create.php';
    }

    /**
     * Guarda un nuevo producto (POST + CSRF) registrando su movimiento inicial si stock > 0.
     */
    public function store(): void
    {
        Auth::requirePermission('product', 'store');
        Security::requirePostAndCsrf();

        $rawInput = [
            'sku' => strtoupper(Validator::trimmedString($_POST['sku'] ?? '')),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'category' => Validator::trimmedString($_POST['category'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
            'price' => Validator::trimmedString($_POST['price'] ?? ''),
            'stock' => Validator::trimmedString($_POST['stock'] ?? '0'),
            'min_stock' => Validator::trimmedString($_POST['min_stock'] ?? '5'),
            'status' => Validator::trimmedString($_POST['status'] ?? 'active'),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateCreateProduct($rawInput);

        if (empty($errors) && $sanitized !== null) {
            $currentUser = Auth::user();
            $userId = is_array($currentUser) ? (int) $currentUser['id'] : null;
            $this->productModel->create($sanitized, $userId);
            Security::setFlash('success', 'Producto registrado exitosamente en el inventario.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/products/create.php';
    }

    /**
     * Muestra el formulario para editar un producto del catálogo (sin modificar stock).
     */
    public function edit(): void
    {
        Auth::requirePermission('product', 'edit');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de producto inválido.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $product = $this->productModel->getById($id);
        if (!is_array($product)) {
            Security::setFlash('error', 'Producto no encontrado.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $errors = [];
        $currentStock = (int) $product['stock'];
        $formData = [
            'id' => (int) $product['id'],
            'sku' => (string) $product['sku'],
            'name' => (string) $product['name'],
            'category' => (string) $product['category'],
            'description' => (string) ($product['description'] ?? ''),
            'price' => number_format((float) $product['price'], 2, '.', ''),
            'min_stock' => (string) $product['min_stock'],
            'status' => (string) $product['status'],
            'image_url' => (string) ($product['image_url'] ?? ''),
        ];

        require __DIR__ . '/../views/products/edit.php';
    }

    /**
     * Actualiza los datos de catálogo de un producto (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('product', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de producto inválido.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $existing = $this->productModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Producto no encontrado.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $rawInput = [
            'id' => $id,
            'sku' => strtoupper(Validator::trimmedString($_POST['sku'] ?? '')),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'category' => Validator::trimmedString($_POST['category'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
            'price' => Validator::trimmedString($_POST['price'] ?? ''),
            'min_stock' => Validator::trimmedString($_POST['min_stock'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateUpdateProduct($rawInput, $id);

        if (empty($errors) && $sanitized !== null) {
            $this->productModel->update($id, $sanitized);
            Security::setFlash('success', 'Producto actualizado correctamente.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $currentStock = (int) $existing['stock'];
        $formData = $rawInput;
        require __DIR__ . '/../views/products/edit.php';
    }

    /**
     * Activa o desactiva lógicamente un producto (POST + CSRF).
     */
    public function toggleStatus(): void
    {
        Auth::requirePermission('product', 'toggleStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de producto inválido.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $existing = $this->productModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Producto no encontrado.');
            Security::redirect('/index.php?controller=product&action=index');
        }

        $newStatus = ((string) $existing['status'] === 'active') ? 'inactive' : 'active';
        $this->productModel->updateStatus($id, $newStatus);

        Security::setFlash(
            'success',
            $newStatus === 'active'
                ? 'Producto activado nuevamente para la venta.'
                : 'Producto desactivado (su historial de ventas e inventario se conserva).'
        );
        Security::redirect('/index.php?controller=product&action=index');
    }

    /**
     * Muestra el formulario para reposición o ajuste controlado de inventario.
     */
    public function restockForm(): void
    {
        Auth::requirePermission('product', 'restockForm');

        $products = $this->productModel->getAll();
        $errors = [];
        $formData = [
            'product_id' => Validator::trimmedString($_GET['product_id'] ?? ''),
            'movement_type' => 'restock',
            'quantity_change' => '',
            'reason' => '',
        ];

        require __DIR__ . '/../views/products/restock.php';
    }

    /**
     * Procesa una reposición o ajuste de stock en transacción (POST + CSRF).
     */
    public function restockStore(): void
    {
        Auth::requirePermission('product', 'restockStore');
        Security::requirePostAndCsrf();

        $rawInput = [
            'product_id' => Validator::trimmedString($_POST['product_id'] ?? ''),
            'movement_type' => Validator::trimmedString($_POST['movement_type'] ?? 'restock'),
            'quantity_change' => Validator::trimmedString($_POST['quantity_change'] ?? ''),
            'reason' => Validator::trimmedString($_POST['reason'] ?? ''),
        ];

        $errors = [];
        $productId = Validator::positiveInt($rawInput['product_id']);
        if ($productId === null) {
            $errors['product_id'] = 'Debe seleccionar un producto válido.';
        }

        $movementType = $rawInput['movement_type'];
        if (!Validator::inWhitelist($movementType, ProductStockMovement::MANUAL_TYPES)) {
            $errors['movement_type'] = 'El tipo de movimiento debe ser Reposición o Ajuste.';
        }

        $quantityChange = $this->parseSignedNonZeroInt($rawInput['quantity_change']);
        if ($quantityChange === null) {
            $errors['quantity_change'] = 'Ingrese un número entero distinto de 0 (positivo o negativo para ajuste).';
        } elseif ($movementType === 'restock' && $quantityChange < 0) {
            $errors['quantity_change'] = 'Para una reposición ingrese una cantidad positiva.';
        }

        if (strlen($rawInput['reason']) > 255) {
            $errors['reason'] = 'El motivo no puede superar los 255 caracteres.';
        }

        if (empty($errors) && $productId !== null && $quantityChange !== null) {
            $currentUser = Auth::user();
            $userId = is_array($currentUser) ? (int) $currentUser['id'] : null;

            try {
                $this->movementModel->adjustStock(
                    $productId,
                    $movementType,
                    $quantityChange,
                    $userId,
                    $rawInput['reason'] !== '' ? $rawInput['reason'] : null
                );
                Security::setFlash('success', 'Movimiento de inventario registrado correctamente.');
                Security::redirect('/index.php?controller=product&action=movements&product_id=' . $productId);
            } catch (DomainException $e) {
                $errors['quantity_change'] = $e->getMessage();
            }
        }

        $products = $this->productModel->getAll();
        $formData = $rawInput;

        require __DIR__ . '/../views/products/restock.php';
    }

    /**
     * Muestra el formulario para registrar una venta de producto.
     */
    public function saleForm(): void
    {
        Auth::requirePermission('product', 'saleForm');

        $activeProducts = $this->productModel->getActive();
        $members = $this->memberModel->getAll();
        $errors = [];
        $formData = [
            'product_id' => Validator::trimmedString($_GET['product_id'] ?? ''),
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'quantity' => '1',
            'payment_method' => 'cash',
            'notes' => '',
        ];

        require __DIR__ . '/../views/products/sale.php';
    }

    /**
     * Registra una venta con descuento transaccional de stock (POST + CSRF).
     */
    public function saleStore(): void
    {
        Auth::requirePermission('product', 'saleStore');
        Security::requirePostAndCsrf();

        $rawInput = [
            'product_id' => Validator::trimmedString($_POST['product_id'] ?? ''),
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'quantity' => Validator::trimmedString($_POST['quantity'] ?? ''),
            'payment_method' => Validator::trimmedString($_POST['payment_method'] ?? 'cash'),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        $errors = [];
        $productId = Validator::positiveInt($rawInput['product_id']);
        if ($productId === null) {
            $errors['product_id'] = 'Debe seleccionar un producto activo.';
        }

        $memberId = null;
        if ($rawInput['member_id'] !== '') {
            $memberId = Validator::positiveInt($rawInput['member_id']);
            if ($memberId === null) {
                $errors['member_id'] = 'El miembro seleccionado no es válido.';
            }
        }

        $quantity = Validator::positiveInt($rawInput['quantity']);
        if ($quantity === null || $quantity > 10000) {
            $errors['quantity'] = 'La cantidad debe ser un número entero mayor a 0.';
        }

        $paymentMethod = $rawInput['payment_method'];
        if (!Validator::inWhitelist($paymentMethod, ProductSale::PAYMENT_METHODS)) {
            $errors['payment_method'] = 'El método de pago seleccionado no es válido.';
        }

        if (strlen($rawInput['notes']) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres.';
        }

        if (empty($errors) && $productId !== null && $quantity !== null) {
            $currentUser = Auth::user();
            $soldByUserId = is_array($currentUser) ? (int) $currentUser['id'] : null;

            try {
                $saleResult = $this->saleModel->recordSale(
                    $productId,
                    $quantity,
                    $paymentMethod,
                    $memberId,
                    $soldByUserId,
                    $rawInput['notes'] !== '' ? $rawInput['notes'] : null
                );

                Security::setFlash(
                    'success',
                    sprintf(
                        'Venta #%d registrada (total: $%s, stock restante: %d).',
                        $saleResult['sale_id'],
                        number_format($saleResult['total_amount'], 2),
                        $saleResult['stock_after']
                    )
                );
                Security::redirect('/index.php?controller=product&action=sales');
            } catch (DomainException $e) {
                $errors['quantity'] = $e->getMessage();
            }
        }

        $activeProducts = $this->productModel->getActive();
        $members = $this->memberModel->getAll();
        $formData = $rawInput;

        require __DIR__ . '/../views/products/sale.php';
    }

    /**
     * Lista el historial de ventas filtrable por producto, miembro y rango de fechas.
     */
    public function sales(): void
    {
        Auth::requirePermission('product', 'sales');

        $selectedProductId = Validator::positiveInt($_GET['product_id'] ?? null);
        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $rawDateFrom = Validator::trimmedString($_GET['date_from'] ?? '');
        $dateFrom = Validator::isValidDate($rawDateFrom) ? $rawDateFrom : null;
        $rawDateTo = Validator::trimmedString($_GET['date_to'] ?? '');
        $dateTo = Validator::isValidDate($rawDateTo) ? $rawDateTo : null;

        $products = $this->productModel->getAll();
        $members = $this->memberModel->getAll();
        $sales = $this->saleModel->getAll($selectedProductId, $selectedMemberId, $dateFrom, $dateTo);

        require __DIR__ . '/../views/products/sales.php';
    }

    /**
     * Muestra el kardex / historial de movimientos de inventario.
     */
    public function movements(): void
    {
        Auth::requirePermission('product', 'movements');

        $selectedProductId = Validator::positiveInt($_GET['product_id'] ?? null);
        $rawType = Validator::trimmedString($_GET['type'] ?? '');
        $selectedType = Validator::inWhitelist($rawType, ProductStockMovement::TYPES) ? $rawType : null;

        $products = $this->productModel->getAll();
        $movements = $this->movementModel->getAll($selectedProductId, $selectedType);

        require __DIR__ . '/../views/products/movements.php';
    }

    /**
     * Valida en servidor los datos para crear un producto.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     sku: string,
     *     name: string,
     *     category: string,
     *     description: ?string,
     *     price: float,
     *     stock: int,
     *     min_stock: int,
     *     status: string,
     *     image_url: ?string
     * }}
     */
    private function validateCreateProduct(array $data): array
    {
        [$errors, $base] = $this->validateBaseProductFields($data, null);

        $stock = Validator::nonNegativeInt($data['stock'] ?? null);
        if ($stock === null || $stock > 100000) {
            $errors['stock'] = 'El stock inicial debe ser un entero mayor o igual a 0.';
        }

        if (!empty($errors) || $base === null || $stock === null) {
            return [$errors, null];
        }

        $base['stock'] = $stock;

        return [[], $base];
    }

    /**
     * Valida en servidor los datos para actualizar un producto existente.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     sku: string,
     *     name: string,
     *     category: string,
     *     description: ?string,
     *     price: float,
     *     min_stock: int,
     *     status: string,
     *     image_url: ?string
     * }}
     */
    private function validateUpdateProduct(array $data, int $excludeId): array
    {
        return $this->validateBaseProductFields($data, $excludeId);
    }

    /**
     * Valida los campos comunes de un producto del catálogo.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     sku: string,
     *     name: string,
     *     category: string,
     *     description: ?string,
     *     price: float,
     *     min_stock: int,
     *     status: string,
     *     image_url: ?string
     * }}
     */
    private function validateBaseProductFields(array $data, ?int $excludeId): array
    {
        $errors = [];

        $sku = (string) ($data['sku'] ?? '');
        if (!Validator::lengthBetween($sku, 2, 40) || preg_match('/^[A-Z0-9-]+$/', $sku) !== 1) {
            $errors['sku'] = 'El SKU es obligatorio (2 a 40 caracteres alfanuméricos o guion, ej. SUP-002).';
        } elseif ($this->productModel->skuExists($sku, $excludeId)) {
            $errors['sku'] = 'Ya existe un producto registrado con ese SKU.';
        }

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 120)) {
            $errors['name'] = 'El nombre del producto es obligatorio (2 a 120 caracteres).';
        }

        $category = (string) ($data['category'] ?? '');
        if (!Validator::lengthBetween($category, 2, 60)) {
            $errors['category'] = 'La categoría es obligatoria (2 a 60 caracteres).';
        }

        $price = Validator::nonNegativeDecimal($data['price'] ?? null);
        if ($price === null) {
            $errors['price'] = 'El precio debe ser un número mayor o igual a 0 (máximo 2 decimales).';
        }

        $minStock = Validator::nonNegativeInt($data['min_stock'] ?? null);
        if ($minStock === null || $minStock > 100000) {
            $errors['min_stock'] = 'El stock mínimo de alerta debe ser un entero mayor o igual a 0.';
        }

        $status = (string) ($data['status'] ?? '');
        if (!Validator::inWhitelist($status, Product::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido.';
        }

        $description = (string) ($data['description'] ?? '');
        if (strlen($description) > 1000) {
            $errors['description'] = 'La descripción no puede superar los 1000 caracteres.';
        }

        $imageUrl = (string) ($data['image_url'] ?? '');
        if ($imageUrl !== '' && !Validator::isValidLocalImagePath($imageUrl)) {
            $errors['image_url'] = 'La imagen seleccionada no pertenece a la galería local permitida.';
        }

        if (!empty($errors) || $price === null || $minStock === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'sku' => $sku,
                'name' => $name,
                'category' => $category,
                'description' => $description !== '' ? $description : null,
                'price' => $price,
                'min_stock' => $minStock,
                'status' => $status,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
            ],
        ];
    }

    /**
     * Valida un entero con signo distinto de cero (para reposiciones/ajustes de stock).
     */
    private function parseSignedNonZeroInt(string $value): ?int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^-?[1-9][0-9]*$/', $trimmed) !== 1) {
            return null;
        }

        $parsed = filter_var($trimmed, FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed === 0) {
            return null;
        }

        return (int) $parsed;
    }
}
