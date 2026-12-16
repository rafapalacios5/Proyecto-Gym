<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Registrar Nuevo Producto</h2>

<form method="POST" action="/index.php?controller=product&amp;action=store" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="sku">SKU Único <span aria-hidden="true">*</span></label>
        <input type="text"
               id="sku"
               name="sku"
               required
               minlength="2"
               maxlength="40"
               pattern="[A-Za-z0-9-]+"
               placeholder="Ej. SUP-002"
               value="<?php echo Security::e($formData['sku'] ?? ''); ?>"
               class="<?php echo isset($errors['sku']) ? 'error' : ''; ?>">
        <?php if (isset($errors['sku'])): ?>
            <span class="error-message"><?php echo Security::e($errors['sku']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="name">Nombre del Producto <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               minlength="2"
               maxlength="120"
               placeholder="Ej. Creatina Monohidratada 300g"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="category">Categoría <span aria-hidden="true">*</span></label>
        <input type="text"
               id="category"
               name="category"
               required
               minlength="2"
               maxlength="60"
               placeholder="Ej. Suplementos, Bebidas, Accesorios, Indumentaria"
               value="<?php echo Security::e($formData['category'] ?? ''); ?>"
               class="<?php echo isset($errors['category']) ? 'error' : ''; ?>">
        <?php if (isset($errors['category'])): ?>
            <span class="error-message"><?php echo Security::e($errors['category']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="price">Precio Unitario ($) <span aria-hidden="true">*</span></label>
        <input type="number"
               id="price"
               name="price"
               required
               min="0"
               step="0.01"
               inputmode="decimal"
               value="<?php echo Security::e($formData['price'] ?? ''); ?>"
               class="<?php echo isset($errors['price']) ? 'error' : ''; ?>">
        <?php if (isset($errors['price'])): ?>
            <span class="error-message"><?php echo Security::e($errors['price']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="stock">Stock Inicial <span aria-hidden="true">*</span></label>
        <input type="number"
               id="stock"
               name="stock"
               required
               min="0"
               max="100000"
               value="<?php echo Security::e($formData['stock'] ?? '0'); ?>"
               class="<?php echo isset($errors['stock']) ? 'error' : ''; ?>">
        <?php if (isset($errors['stock'])): ?>
            <span class="error-message"><?php echo Security::e($errors['stock']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="min_stock">Stock Mínimo de Alerta <span aria-hidden="true">*</span></label>
        <input type="number"
               id="min_stock"
               name="min_stock"
               required
               min="0"
               max="100000"
               value="<?php echo Security::e($formData['min_stock'] ?? '5'); ?>"
               class="<?php echo isset($errors['min_stock']) ? 'error' : ''; ?>">
        <?php if (isset($errors['min_stock'])): ?>
            <span class="error-message"><?php echo Security::e($errors['min_stock']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <select id="status"
                name="status"
                required
                class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
            <?php $selectedStatus = (string) ($formData['status'] ?? 'active'); ?>
            <option value="active" <?php echo $selectedStatus === 'active' ? 'selected' : ''; ?>>Activo</option>
            <option value="inactive" <?php echo $selectedStatus === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo Security::e($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="image_url">Imagen de Galería (opcional)</label>
        <select id="image_url"
                name="image_url"
                class="<?php echo isset($errors['image_url']) ? 'error' : ''; ?>">
            <?php $selectedImage = (string) ($formData['image_url'] ?? ''); ?>
            <option value="">Sin imagen</option>
            <?php foreach (Product::availableImages() as $imgPath => $imgLabel): ?>
                <option value="<?php echo Security::e($imgPath); ?>"
                        <?php echo $selectedImage === $imgPath ? 'selected' : ''; ?>>
                    <?php echo Security::e($imgLabel); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['image_url'])): ?>
            <span class="error-message"><?php echo Security::e($errors['image_url']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="description">Descripción</label>
        <textarea id="description"
                  name="description"
                  rows="3"
                  maxlength="1000"
                  class="<?php echo isset($errors['description']) ? 'error' : ''; ?>"><?php echo Security::e($formData['description'] ?? ''); ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <span class="error-message"><?php echo Security::e($errors['description']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar producto</button>
        <a href="/index.php?controller=product&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
