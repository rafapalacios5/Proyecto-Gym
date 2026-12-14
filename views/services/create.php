<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Servicio del Catálogo</h2>

<form method="POST" action="/index.php?controller=service&amp;action=store" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="name">Nombre del Servicio <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               maxlength="100"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>"
               <?php echo isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : ''; ?>>
        <?php if (isset($errors['name'])): ?>
            <span id="name-error" class="error-message"><?php echo Security::e($errors['name']); ?></span>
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

    <div class="form-group">
        <label for="price">Precio ($) <span aria-hidden="true">*</span></label>
        <input type="number"
               id="price"
               name="price"
               step="0.01"
               min="0"
               required
               value="<?php echo Security::e($formData['price'] ?? ''); ?>"
               class="<?php echo isset($errors['price']) ? 'error' : ''; ?>">
        <?php if (isset($errors['price'])): ?>
            <span class="error-message"><?php echo Security::e($errors['price']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="duration_minutes">Duración (minutos) <span aria-hidden="true">*</span></label>
        <input type="number"
               id="duration_minutes"
               name="duration_minutes"
               min="1"
               max="1440"
               required
               value="<?php echo Security::e($formData['duration_minutes'] ?? '60'); ?>"
               class="<?php echo isset($errors['duration_minutes']) ? 'error' : ''; ?>">
        <?php if (isset($errors['duration_minutes'])): ?>
            <span class="error-message"><?php echo Security::e($errors['duration_minutes']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <select id="status" name="status" required class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
            <option value="active" <?php echo ($formData['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Activo</option>
            <option value="inactive" <?php echo ($formData['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo Security::e($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar servicio</button>
        <a href="/index.php?controller=service&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
