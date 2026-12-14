<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Contratar Servicio para un Miembro</h2>

<form method="POST" action="/index.php?controller=service&amp;action=assignStore" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="member_id">Miembro Activo <span aria-hidden="true">*</span></label>
        <select id="member_id"
                name="member_id"
                required
                class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un miembro activo</option>
            <?php foreach ($activeMembers as $member): ?>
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
        <label for="service_id">Servicio Activo <span aria-hidden="true">*</span></label>
        <select id="service_id"
                name="service_id"
                required
                aria-describedby="service-price-note"
                class="<?php echo isset($errors['service_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un servicio disponible</option>
            <?php foreach ($activeServices as $service): ?>
                <option value="<?php echo Security::e($service['id']); ?>"
                        <?php echo (string) ($formData['service_id'] ?? '') === (string) $service['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $service['name'] . ' — $' . number_format((float) $service['price'], 2)
                        . ' (' . (string) $service['duration_minutes'] . ' min)'
                    );
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span id="service-price-note" class="form-hint">
            El servidor registrará y congelará automáticamente el precio vigente del catálogo en member_services.
        </span>
        <?php if (isset($errors['service_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['service_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="start_date">Fecha de Inicio <span aria-hidden="true">*</span></label>
        <input type="date"
               id="start_date"
               name="start_date"
               required
               value="<?php echo Security::e($formData['start_date'] ?? date('Y-m-d')); ?>"
               class="<?php echo isset($errors['start_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['start_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['start_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="end_date">Fecha de Finalización (opcional)</label>
        <input type="date"
               id="end_date"
               name="end_date"
               value="<?php echo Security::e($formData['end_date'] ?? ''); ?>"
               class="<?php echo isset($errors['end_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['end_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['end_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Notas</label>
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
        <button type="submit" class="btn btn-primary">Registrar contratación</button>
        <a href="/index.php?controller=service&amp;action=assignments" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
