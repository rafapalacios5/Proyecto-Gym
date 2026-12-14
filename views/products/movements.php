<?php
require __DIR__ . '/../layouts/header.php';
$canRestock = Auth::can('product', 'restockForm');
?>

<h2>Kardex — Movimientos de Inventario</h2>

<div class="actions actions-between">
    <div class="actions">
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">&larr; Volver a Productos</a>
        <?php if ($canRestock): ?>
            <a href="/index.php?controller=product&amp;action=restockForm" class="btn btn-primary">+ Reposición / Ajuste</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="movements">

            <label for="product_filter">Producto:</label>
            <select id="product_filter" name="product_id">
                <option value="">Todos</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?php echo Security::e($product['id']); ?>"
                            <?php echo ($selectedProductId ?? null) === (int) $product['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($product['sku'] . ' — ' . $product['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="type_filter">Tipo:</label>
            <select id="type_filter" name="type">
                <option value="">Todos</option>
                <option value="restock" <?php echo ($selectedType ?? null) === 'restock' ? 'selected' : ''; ?>>Reposición</option>
                <option value="sale" <?php echo ($selectedType ?? null) === 'sale' ? 'selected' : ''; ?>>Venta</option>
                <option value="adjustment" <?php echo ($selectedType ?? null) === 'adjustment' ? 'selected' : ''; ?>>Ajuste</option>
            </select>

            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Tipo</th>
                <th>Cambio</th>
                <th>Stock Anterior</th>
                <th>Stock Posterior</th>
                <th>Motivo</th>
                <th>Usuario</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($movements)): ?>
                <tr>
                    <td colspan="9" class="text-center">No hay movimientos registrados para los filtros seleccionados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($movements as $mov): ?>
                    <?php
                    $change = (int) $mov['quantity_change'];
                    $type = (string) $mov['movement_type'];
                    $badgeClass = 'badge-info';
                    if ($type === 'restock') {
                        $badgeClass = 'badge-success';
                    } elseif ($type === 'sale') {
                        $badgeClass = 'badge-warning';
                    }
                    ?>
                    <tr>
                        <td><?php echo Security::e($mov['id']); ?></td>
                        <td><?php echo Security::e($mov['created_at']); ?></td>
                        <td>
                            <strong><?php echo Security::e($mov['product_sku']); ?></strong> —
                            <?php echo Security::e($mov['product_name']); ?>
                        </td>
                        <td>
                            <span class="badge <?php echo Security::e($badgeClass); ?>">
                                <?php echo Security::e(ProductStockMovement::typeLabel($type)); ?>
                            </span>
                        </td>
                        <td>
                            <strong><?php echo Security::e(($change > 0 ? '+' : '') . (string) $change); ?></strong>
                        </td>
                        <td><?php echo Security::e($mov['stock_before']); ?></td>
                        <td><strong><?php echo Security::e($mov['stock_after']); ?></strong></td>
                        <td><?php echo Security::e($mov['reason'] ?? '-'); ?></td>
                        <td><?php echo Security::e($mov['user_name'] ?? 'Sistema'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
