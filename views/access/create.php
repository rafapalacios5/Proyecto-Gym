<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Registrar Intento de Ingreso</h2>

<div class="alert alert-info" role="note">
    El servidor validará automáticamente el estado del miembro y la vigencia real de su membresía en <code>payments</code>
    (ADR-004). Tanto los accesos <strong>autorizados</strong> como los <strong>denegados</strong> quedarán registrados en
    la bitácora de auditoría.
</div>

<form method="POST" action="/index.php?controller=access&amp;action=checkIn" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="member_id">Miembro <span aria-hidden="true">*</span></label>
        <select id="member_id"
                name="member_id"
                required
                class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un miembro</option>
            <?php foreach ($members as $member): ?>
                <option value="<?php echo Security::e($member['id']); ?>"
                        <?php echo (string) ($formData['member_id'] ?? '') === (string) $member['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $member['name'] . ' — ' . (string) $member['email']
                        . ' [' . (string) $member['status'] . ']'
                    );
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['member_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['member_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Observaciones (opcional)</label>
        <textarea id="notes"
                  name="notes"
                  rows="3"
                  maxlength="1000"
                  placeholder="Ej. Ingreso por recepción principal"
                  class="<?php echo isset($errors['notes']) ? 'error' : ''; ?>"><?php echo Security::e($formData['notes'] ?? ''); ?></textarea>
        <?php if (isset($errors['notes'])): ?>
            <span class="error-message"><?php echo Security::e($errors['notes']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Evaluar y registrar ingreso</button>
        <a href="/index.php?controller=access&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
