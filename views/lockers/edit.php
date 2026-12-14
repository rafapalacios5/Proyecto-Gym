<?php
require __DIR__ . '/../layouts/header.php';
$isOccupied = (($formData['status'] ?? '') === 'occupied');
?>

<h2>Editar Casillero</h2>

<form method="POST" action="/index.php?controller=locker&amp;action=update" class="form">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo Security::e($formData['id'] ?? ''); ?>">

    <div class="form-group">
        <label for="code">Código Único <span aria-hidden="true">*</span></label>
        <input type="text"
               id="code"
               name="code"
               required
               minlength="2"
               maxlength="20"
               pattern="[A-Za-z0-9-]+"
               value="<?php echo Security::e($formData['code'] ?? ''); ?>"
               class="<?php echo isset($errors['code']) ? 'error' : ''; ?>">
        <?php if (isset($errors['code'])): ?>
            <span class="error-message"><?php echo Security::e($errors['code']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="location">Ubicación / Zona <span aria-hidden="true">*</span></label>
        <input type="text"
               id="location"
               name="location"
               required
               minlength="2"
               maxlength="100"
               value="<?php echo Security::e($formData['location'] ?? ''); ?>"
               class="<?php echo isset($errors['location']) ? 'error' : ''; ?>">
        <?php if (isset($errors['location'])): ?>
            <span class="error-message"><?php echo Security::e($errors['location']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="size">Tamaño <span aria-hidden="true">*</span></label>
        <select id="size"
                name="size"
                required
                class="<?php echo isset($errors['size']) ? 'error' : ''; ?>">
            <?php $selectedSize = (string) ($formData['size'] ?? 'medium'); ?>
            <option value="small" <?php echo $selectedSize === 'small' ? 'selected' : ''; ?>>Pequeño</option>
            <option value="medium" <?php echo $selectedSize === 'medium' ? 'selected' : ''; ?>>Mediano</option>
            <option value="large" <?php echo $selectedSize === 'large' ? 'selected' : ''; ?>>Grande</option>
        </select>
        <?php if (isset($errors['size'])): ?>
            <span class="error-message"><?php echo Security::e($errors['size']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <?php if ($isOccupied): ?>
            <input type="hidden" name="status" value="occupied">
            <input type="text" id="status" value="Ocupado (libere el casillero para cambiar de estado)" disabled>
            <span class="form-hint">
                Un casillero ocupado no puede pasar a mantenimiento ni a disponible sin liberar primero su asignación activa.
            </span>
        <?php else: ?>
            <select id="status"
                    name="status"
                    required
                    class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
                <?php $selectedStatus = (string) ($formData['status'] ?? 'available'); ?>
                <option value="available" <?php echo $selectedStatus === 'available' ? 'selected' : ''; ?>>Disponible</option>
                <option value="maintenance" <?php echo $selectedStatus === 'maintenance' ? 'selected' : ''; ?>>Mantenimiento</option>
            </select>
        <?php endif; ?>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo Security::e($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Observaciones</label>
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
        <button type="submit" class="btn btn-primary">Actualizar casillero</button>
        <a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
