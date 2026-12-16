<?php
require __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Cabecera de Rutina</h2>

<form method="POST" action="/index.php?controller=routine&amp;action=update" class="form">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo Security::e($formData['id'] ?? ''); ?>">

    <div class="form-group">
        <label for="member_id">Miembro <span aria-hidden="true">*</span></label>
        <select id="member_id"
                name="member_id"
                required
                class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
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
        <label for="instructor_id">Instructor Responsable (opcional)</label>
        <select id="instructor_id"
                name="instructor_id"
                class="<?php echo isset($errors['instructor_id']) ? 'error' : ''; ?>">
            <option value="">Sin instructor asignado</option>
            <?php foreach ($instructors as $instructor): ?>
                <option value="<?php echo Security::e($instructor['id']); ?>"
                        <?php echo (string) ($formData['instructor_id'] ?? '') === (string) $instructor['id'] ? 'selected' : ''; ?>>
                    <?php echo Security::e($instructor['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['instructor_id'])): ?>
            <span class="error-message"><?php echo Security::e($errors['instructor_id']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="name">Nombre de la Rutina <span aria-hidden="true">*</span></label>
        <input type="text"
               id="name"
               name="name"
               required
               minlength="2"
               maxlength="120"
               value="<?php echo Security::e($formData['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="goal">Objetivo</label>
        <input type="text"
               id="goal"
               name="goal"
               maxlength="100"
               value="<?php echo Security::e($formData['goal'] ?? ''); ?>"
               class="<?php echo isset($errors['goal']) ? 'error' : ''; ?>">
        <?php if (isset($errors['goal'])): ?>
            <span class="error-message"><?php echo Security::e($errors['goal']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="level">Nivel <span aria-hidden="true">*</span></label>
        <select id="level"
                name="level"
                required
                class="<?php echo isset($errors['level']) ? 'error' : ''; ?>">
            <?php $selectedLevel = (string) ($formData['level'] ?? 'beginner'); ?>
            <option value="beginner" <?php echo $selectedLevel === 'beginner' ? 'selected' : ''; ?>>Principiante</option>
            <option value="intermediate" <?php echo $selectedLevel === 'intermediate' ? 'selected' : ''; ?>>Intermedio</option>
            <option value="advanced" <?php echo $selectedLevel === 'advanced' ? 'selected' : ''; ?>>Avanzado</option>
        </select>
        <?php if (isset($errors['level'])): ?>
            <span class="error-message"><?php echo Security::e($errors['level']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="start_date">Fecha de Inicio <span aria-hidden="true">*</span></label>
        <input type="date"
               id="start_date"
               name="start_date"
               required
               value="<?php echo Security::e($formData['start_date'] ?? ''); ?>"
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
        <label for="status">Estado <span aria-hidden="true">*</span></label>
        <select id="status"
                name="status"
                required
                class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
            <?php $selectedStatus = (string) ($formData['status'] ?? 'active'); ?>
            <option value="active" <?php echo $selectedStatus === 'active' ? 'selected' : ''; ?>>Activa</option>
            <option value="finished" <?php echo $selectedStatus === 'finished' ? 'selected' : ''; ?>>Finalizada</option>
        </select>
        <?php if (isset($errors['status'])): ?>
            <span class="error-message"><?php echo Security::e($errors['status']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="image_url">Imagen de Portada (opcional)</label>
        <select id="image_url"
                name="image_url"
                class="<?php echo isset($errors['image_url']) ? 'error' : ''; ?>">
            <?php $selectedImage = (string) ($formData['image_url'] ?? ''); ?>
            <option value="">Sin portada</option>
            <?php foreach (WorkoutRoutine::availableImages() as $imgPath => $imgLabel): ?>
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
        <button type="submit" class="btn btn-primary">Actualizar rutina</button>
        <a href="/index.php?controller=routine&amp;action=show&amp;id=<?php echo Security::e($formData['id'] ?? ''); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
