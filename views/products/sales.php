<?php
require __DIR__ . '/../layouts/header.php';
$canSale = Auth::can('product', 'saleForm');
?>

<h2>Historial de Ventas de Productos</h2>

<div class="actions actions-between">
    <div class="actions">
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">&larr; Volver a Productos</a>
        <?php if ($canSale): ?>
            <a href="/index.php?controller=product&amp;action=saleForm" class="btn btn-primary">+ Registrar Venta</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="product">
            <input type="hidden" name="action" value="sales">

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

            <label for="member_filter">Miembro:</label>
            <select id="member_filter" name="member_id">
                <option value="">Todos</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?php echo Security::e($member['id']); ?>"
                            <?php echo ($selectedMemberId ?? null) === (int) $member['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($member['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="date_from">Desde:</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo Security::e($dateFrom ?? ''); ?>">

            <label for="date_to">Hasta:</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo Security::e($dateTo ?? ''); ?>">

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
                <th>Miembro</th>
                <th>Cant.</th>
                <th>Precio Unit.</th>
                <th>Total</th>
                <th>Método</th>
                <th>Vendedor</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sales)): ?>
                <tr>
                    <td colspan="9" class="text-center">No hay ventas registradas para los filtros seleccionados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td>#<?php echo Security::e($sale['id']); ?></td>
                        <td><?php echo Security::e($sale['sale_date']); ?></td>
                        <td>
                            <strong><?php echo Security::e($sale['product_sku']); ?></strong> —
                            <?php echo Security::e($sale['product_name']); ?>
                        </td>
                        <td><?php echo Security::e($sale['member_name'] ?? 'Mostrador'); ?></td>
                        <td><?php echo Security::e($sale['quantity']); ?></td>
                        <td>$<?php echo Security::e(number_format((float) $sale['unit_price'], 2)); ?></td>
                        <td><strong>$<?php echo Security::e(number_format((float) $sale['total_amount'], 2)); ?></strong></td>
                        <td><?php echo Security::e(ProductSale::paymentMethodLabel((string) $sale['payment_method'])); ?></td>
                        <td><?php echo Security::e($sale['sold_by_name'] ?? 'Sistema'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
