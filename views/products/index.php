<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('product', 'create');
$canEdit = Auth::can('product', 'edit');
$canToggle = Auth::can('product', 'toggleStatus');
$canRestock = Auth::can('product', 'restockForm');
$canSale = Auth::can('product', 'saleForm');
$canViewSales = Auth::can('product', 'sales');
$canViewMovements = Auth::can('product', 'movements');
$hasActions = $canEdit || $canToggle || $canRestock || $canSale || $canViewMovements;
?>

<h2>Gestión de Productos e Inventario</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCreate): ?>
            <a href="/index.php?controller=product&amp;action=create" class="btn btn-primary">+ Nuevo Producto</a>
        <?php endif; ?>
        <?php if ($canSale): ?>
            <a href="/index.php?controller=product&amp;action=saleForm" class="btn btn-primary">+ Registrar Venta</a>
        <?php endif; ?>
        <?php if ($canRestock): ?>
            <a href="/index.php?controller=product&amp;action=restockForm" class="btn btn-secondary">Reposición / Ajuste</a>
        <?php endif; ?>
        <?php if ($canViewSales): ?>
            <a href="/index.php?controller=product&amp;action=sales" class="btn btn-secondary">Historial de Ventas</a>
        <?php endif; ?>
        <?php if ($canViewMovements): ?>
            <a href="/index.php?controller=product&amp;action=movements" class="btn btn-secondary">Kardex</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="index">

            <label for="category_filter">Categoría:</label>
            <select id="category_filter" name="category">
                <option value="">Todas</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo Security::e($cat); ?>"
                            <?php echo ($categoryFilter ?? null) === $cat ? 'selected' : ''; ?>>
                        <?php echo Security::e($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="active" <?php echo ($statusFilter ?? null) === 'active' ? 'selected' : ''; ?>>Activos</option>
                <option value="inactive" <?php echo ($statusFilter ?? null) === 'inactive' ? 'selected' : ''; ?>>Inactivos</option>
            </select>

            <label for="low_stock_filter">Stock:</label>
            <select id="low_stock_filter" name="low_stock">
                <option value="">Todos</option>
                <option value="1" <?php echo !empty($lowStockOnly) ? 'selected' : ''; ?>>Solo stock bajo</option>
            </select>

            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Precio</th>
                <th>Existencias</th>
                <th>Estado</th>
                <?php if ($hasActions): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="<?php echo $hasActions ? '7' : '6'; ?>" class="text-center">
                        No hay productos registrados para los filtros seleccionados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php
                    $isActive = ((string) $product['status'] === 'active');
                    $stock = (int) $product['stock'];
                    $minStock = (int) $product['min_stock'];
                    $isLowStock = ($stock <= $minStock);
                    ?>
                    <tr>
                        <td><strong><?php echo Security::e($product['sku']); ?></strong></td>
                        <td>
                            <div class="media-cell">
                                <?php $imgUrl = (string) ($product['image_url'] ?? ''); ?>
                                <?php if ($imgUrl !== '' && Validator::isValidLocalImagePath($imgUrl)): ?>
                                    <img src="<?php echo Security::e($imgUrl); ?>?v=2"
                                         alt="<?php echo Security::e($product['name']); ?>"
                                         width="72"
                                         height="48"
                                         loading="lazy"
                                         decoding="async"
                                         class="media-thumb">
                                <?php endif; ?>
                                <div class="media-meta">
                                    <strong><?php echo Security::e($product['name']); ?></strong>
                                    <?php if (!empty($product['description'])): ?>
                                        <br>
                                        <small><?php echo Security::e($product['description']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo Security::e($product['category']); ?></td>
                        <td>$<?php echo Security::e(number_format((float) $product['price'], 2)); ?></td>
                        <td>
                            <strong><?php echo Security::e($stock); ?></strong>
                            <small>(mín. <?php echo Security::e($minStock); ?>)</small>
                            <?php if ($stock === 0): ?>
                                <span class="badge badge-danger">Agotado</span>
                            <?php elseif ($isLowStock): ?>
                                <span class="badge badge-warning">Stock bajo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e(Product::statusLabel((string) $product['status'])); ?>
                            </span>
                        </td>
                        <?php if ($hasActions): ?>
                            <td class="actions-cell">
                                <?php if ($canSale && $isActive && $stock > 0): ?>
                                    <a href="/index.php?controller=product&amp;action=saleForm&amp;product_id=<?php echo Security::e($product['id']); ?>"
                                       class="btn btn-sm btn-primary">Vender</a>
                                <?php endif; ?>
                                <?php if ($canRestock): ?>
                                    <a href="/index.php?controller=product&amp;action=restockForm&amp;product_id=<?php echo Security::e($product['id']); ?>"
                                       class="btn btn-sm btn-secondary">Stock</a>
                                <?php endif; ?>
                                <?php if ($canViewMovements): ?>
                                    <a href="/index.php?controller=product&amp;action=movements&amp;product_id=<?php echo Security::e($product['id']); ?>"
                                       class="btn btn-sm btn-secondary">Kardex</a>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=product&amp;action=edit&amp;id=<?php echo Security::e($product['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canToggle): ?>
                                    <form method="POST"
                                          action="/index.php?controller=product&amp;action=toggleStatus"
                                          class="inline-form"
                                          data-confirm="<?php echo Security::e($isActive ? '¿Desactivar este producto? No podrá venderse pero se conserva su historial.' : '¿Activar este producto nuevamente?'); ?>">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($product['id']); ?>">
                                        <button type="submit" class="btn btn-sm <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                                            <?php echo Security::e($isActive ? 'Desactivar' : 'Activar'); ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
