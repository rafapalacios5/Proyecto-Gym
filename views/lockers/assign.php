<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Asignar Casillero a un Miembro</h2>

<form method="POST" action="/index.php?controller=locker&amp;action=assignStore" class="form">
    <?php echo Security::csrfField(); ?>

    <div class="form-group">
        <label for="locker_id">Casillero Disponible <span aria-hidden="true">*</span></label>
        <select id="locker_id"
                name="locker_id"
                required
                aria-describedby="locker-exclusivity-note"
                class="<?php echo isset($errors['locker_id']) ? 'error' : ''; ?>">
            <option value="">Seleccione un casillero disponible</option>
            <?php foreach ($availableLockers as $locker): ?>
                <option value="<?php echo Security::e($locker['id']); ?>"
                        <?php echo (string) ($formData['locker_id'] ?? '') === (string) $locker['id'] ? 'selected' : ''; ?>>
                    <?php
                    echo Security::e(
                        (string) $locker['code'] . ' — ' . (string) $locker['location']
                        . ' (' . Locker::sizeLabel((string) $locker['size']) . ')'
                    );
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span id="locker-exclusivity-note" class="form-hint">
            La asignación se ejecuta mediante transacción con bloqueo de fila y garantía de exclusividad en PostgreSQL.
        </span>
        <?php if (isset($errors['locker_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['locker_id']); ?></span>
        <?php endif; ?>
    </div>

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
        <label for="expected_end_date">Fecha Estimada de Liberación (opcional)</label>
        <input type="date"
               id="expected_end_date"
               name="expected_end_date"
               min="<?php echo Security::e(date('Y-m-d')); ?>"
               value="<?php echo Security::e($formData['expected_end_date'] ?? ''); ?>"
               class="<?php echo isset($errors['expected_end_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['expected_end_date'])): ?>
            <span class="error-message"><?php echo Security::e($errors['expected_end_date']); ?></span>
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
        <button type="submit" class="btn btn-primary">Confirmar asignación</button>
        <a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
