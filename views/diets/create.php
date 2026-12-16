<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Crear Plan Alimenticio Semanal</h2>

<div class="alert alert-info" role="note">
    Este plan registra únicamente la organización orientativa de comidas semanales; no sustituye la evaluación de un
    profesional de la salud ni constituye un diagnóstico nutricional.
</div>

<form method="POST" action="/index.php?controller=diet&amp;action=store" class="form">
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
        <label for="name">Nombre del Plan <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               minlength="2"
               maxlength="120"
               placeholder="Ej. Plan Semanal Balanceado"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="goal">Objetivo General (opcional)</label>
        <input type="text"
               id="goal"
               name="goal"
               maxlength="100"
               placeholder="Ej. Organización de 5 comidas diarias"
               value="<?php echo Security::e($formData['goal'] ?? ''); ?>"
               class="<?php echo isset($errors['goal']) ? 'error' : ''; ?>">
        <?php if (isset($errors['goal'])): ?>
            <span class="error-message"><?php echo Security::e($errors['goal']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="daily_calories_target">Meta Calórica Diaria Referencial (kcal, opcional)</label>
        <input type="number"
               id="daily_calories_target"
               name="daily_calories_target"
               min="800"
               max="10000"
               placeholder="Ej. 2200"
               value="<?php echo Security::e($formData['daily_calories_target'] ?? ''); ?>"
               class="<?php echo isset($errors['daily_calories_target']) ? 'error' : ''; ?>">
        <?php if (isset($errors['daily_calories_target'])): ?>
            <span class="error-message"><?php echo Security::e($errors['daily_calories_target']); ?></span>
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
        <label for="end_date">Fecha de Fin (opcional)</label>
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
        <label for="image_url">Imagen de Portada (opcional)</label>
        <select id="image_url"
                name="image_url"
                class="<?php echo isset($errors['image_url']) ? 'error' : ''; ?>">
            <?php $selectedImage = (string) ($formData['image_url'] ?? ''); ?>
            <option value="">Sin portada</option>
            <?php foreach (DietPlan::availableImages() as $imgPath => $imgLabel): ?>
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
        <label for="notes">Notas Administrativas</label>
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
        <button type="submit" class="btn btn-primary">Guardar plan</button>
        <a href="/index.php?controller=diet&amp;action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
