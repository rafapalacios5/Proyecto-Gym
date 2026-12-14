<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Reposición o Ajuste Controlado de Inventario</h2>

<form method="POST" action="/index.php?controller=product&amp;action=restockStore" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="product_id">Producto <span aria-hidden="true">*</span></label>
        <select id="product_id"
                name="product_id"
                required
                class="<?php echo isset($errors['product_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un producto</option>
            <?php foreach ($products as $product): ?>
                <option value="<?php echo Security::e($product['id']); ?>"
                        <?php echo (string) ($formData['product_id'] ?? '') === (string) $product['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $product['sku'] . ' — ' . (string) $product['name']
                        . ' (Stock actual: ' . (string) $product['stock'] . ')'
                    );
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['product_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['product_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="movement_type">Tipo de Movimiento <span aria-hidden="true">*</span></label>
        <select id="movement_type"
                name="movement_type"
                required
                class="<?php echo isset($errors['movement_type']) ? 'error' : ''; ?>">
            <?php $selectedType = (string) ($formData['movement_type'] ?? 'restock'); ?>
            <option value="restock" <?php echo $selectedType === 'restock' ? 'selected' : ''; ?>>Reposición (+)</option>
            <option value="adjustment" <?php echo $selectedType === 'adjustment' ? 'selected' : ''; ?>>Ajuste (+ / -)</option>
        </select>
        <?php if (isset($errors['movement_type'])): ?>
            <span class="error-message"><?php echo Security::e($errors['movement_type']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="quantity_change">Cantidad de Movimiento <span aria-hidden="true">*</span></label>
        <input type="number"
               id="quantity_change"
               name="quantity_change"
               required
               aria-describedby="qty-hint"
               placeholder="Ej. 15 (o -2 para ajuste negativo)"
               value="<?php echo Security::e($formData['quantity_change'] ?? ''); ?>"
               class="<?php echo isset($errors['quantity_change']) ? 'error' : ''; ?>">
        <span id="qty-hint" class="form-hint">
            La operación se ejecuta en transacción con bloqueo FOR UPDATE y nunca permite stock negativo.
        </span>
        <?php if (isset($errors['quantity_change'])): ?>
            <span class="error-message"><?php echo Security::e($errors['quantity_change']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reason">Motivo / Referencia</label>
        <input type="text"
               id="reason"
               name="reason"
               maxlength="255"
               placeholder="Ej. Compra a proveedor #124 / Conteo físico"
               value="<?php echo Security::e($formData['reason'] ?? ''); ?>"
               class="<?php echo isset($errors['reason']) ? 'error' : ''; ?>">
        <?php if (isset($errors['reason'])): ?>
            <span class="error-message"><?php echo Security::e($errors['reason']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Registrar movimiento</button>
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
