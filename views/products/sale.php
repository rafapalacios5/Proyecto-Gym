<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Registrar Venta de Producto</h2>

<div class="alert alert-info" role="note">
    El precio unitario y el monto total se calculan estrictamente en el servidor a partir del catálogo, y el stock se
    descuenta dentro de una transacción atómica (<code>FOR UPDATE</code>) que impide sobreventa.
</div>

<form method="POST" action="/index.php?controller=product&amp;action=saleStore" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="product_id">Producto Activo <span aria-hidden="true">*</span></label>
        <select id="product_id"
                name="product_id"
                required
                class="<?php echo isset($errors['product_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un producto</option>
            <?php foreach ($activeProducts as $product): ?>
                <option value="<?php echo Security::e($product['id']); ?>"
                        <?php echo (string) ($formData['product_id'] ?? '') === (string) $product['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $product['sku'] . ' — ' . (string) $product['name']
                        . ' — $' . number_format((float) $product['price'], 2)
                        . ' (Stock: ' . (string) $product['stock'] . ')'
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
        <label for="quantity">Cantidad <span aria-hidden="true">*</span></label>
        <input type="number"
               id="quantity"
               name="quantity"
               required
               min="1"
               max="10000"
               value="<?php echo Security::e($formData['quantity'] ?? '1'); ?>"
               class="<?php echo isset($errors['quantity']) ? 'error' : ''; ?>">
        <?php if (isset($errors['quantity'])): ?>
            <span class="error-message"><?php echo Security::e($errors['quantity']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="member_id">Miembro (opcional — vacío para venta en mostrador)</label>
        <select id="member_id"
                name="member_id"
                class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
            <option value="">Venta directa en mostrador (sin miembro)</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo Security::e($member['id']); ?>"
                        <?php echo (string) ($formData['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''; ?>>
                    <?php echo Security::e($member['name'] . ' — ' . $member['email']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['member_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="payment_method">Método de Pago <span aria-hidden="true">*</span></label>
        <select id="payment_method"
                name="payment_method"
                required
                class="<?php echo isset($errors['payment_method']) ? 'error' : ''; ?>">
            <?php $selectedMethod = (string) ($formData['payment_method'] ?? 'cash'); ?>
            <option value="cash" <?php echo $selectedMethod === 'cash' ? 'selected' : ''; ?>>Efectivo</option>
            <option value="card" <?php echo $selectedMethod === 'card' ? 'selected' : ''; ?>>Tarjeta</option>
            <option value="transfer" <?php echo $selectedMethod === 'transfer' ? 'selected' : ''; ?>>Transferencia</option>
        </select>
        <?php if (isset($errors['payment_method'])): ?>
            <span class="error-message"><?php echo Security::e($errors['payment_method']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas (opcional)</label>
        <textarea id="notes"
                  name="notes"
                  rows="3"
                  maxlength="1000"
                  class="<?php echo isset($errors['notes']) ? 'error' : ''; ?>"><?php echo Security::e($formData['notes'] ?? ''); ?></textarea>
        <?php if (isset($errors['notes'])): ?>
            <span class="error-message"><?php echo Security::e($errors['notes']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Confirmar venta</button>
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
