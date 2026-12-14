<?php
require __DIR__ . '/../layouts/header.php';
$allDays = RoutineExercise::allDays();
?>

<h2>Editar Ejercicio — <?php echo Security::e($routine['name']); ?></h2>

<form method="POST" action="/index.php?controller=routine&amp;action=updateExercise" class="form">
    <?php echo Security::csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo Security::e($formData['id'] ?? ''); ?>">

    <div class="form-group">
        <label for="day_of_week">Día de la Semana <span aria-hidden="true">*</span></label>
        <select id="day_of_week"
                name="day_of_week"
                required
                class="<?php echo isset($errors['day_of_week']) ? 'error' : ''; ?>">
            <?php $selectedDay = (string) ($formData['day_of_week'] ?? '1'); ?>
            <?php foreach ($allDays as $dayNum => $dayName): ?>
                <option value="<?php echo Security::e($dayNum); ?>"
                        <?php echo $selectedDay === (string) $dayNum ? 'selected' : ''; ?>>
                    <?php echo Security::e($dayName); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['day_of_week'])): ?>
            <span class="error-message"><?php echo Security::e($errors['day_of_week']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="exercise_name">Nombre del Ejercicio <span aria-hidden="true">*</span></label>
        <input type="text"
               id="exercise_name"
               name="exercise_name"
               required
               minlength="2"
               maxlength="120"
               value="<?php echo Security::e($formData['exercise_name'] ?? ''); ?>"
               class="<?php echo isset($errors['exercise_name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['exercise_name'])): ?>
            <span class="error-message"><?php echo Security::e($errors['exercise_name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="sets">Series <span aria-hidden="true">*</span></label>
        <input type="number"
               id="sets"
               name="sets"
               required
               min="1"
               max="50"
               value="<?php echo Security::e($formData['sets'] ?? ''); ?>"
               class="<?php echo isset($errors['sets']) ? 'error' : ''; ?>">
        <?php if (isset($errors['sets'])): ?>
            <span class="error-message"><?php echo Security::e($errors['sets']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reps">Repeticiones o Tiempo <span aria-hidden="true">*</span></label>
        <input type="text"
               id="reps"
               name="reps"
               required
               minlength="1"
               maxlength="30"
               value="<?php echo Security::e($formData['reps'] ?? ''); ?>"
               class="<?php echo isset($errors['reps']) ? 'error' : ''; ?>">
        <?php if (isset($errors['reps'])): ?>
            <span class="error-message"><?php echo Security::e($errors['reps']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="rest_seconds">Descanso (segundos) <span aria-hidden="true">*</span></label>
        <input type="number"
               id="rest_seconds"
               name="rest_seconds"
               required
               min="0"
               max="600"
               value="<?php echo Security::e($formData['rest_seconds'] ?? '60'); ?>"
               class="<?php echo isset($errors['rest_seconds']) ? 'error' : ''; ?>">
        <?php if (isset($errors['rest_seconds'])): ?>
            <span class="error-message"><?php echo Security::e($errors['rest_seconds']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="display_order">Orden en el Día <span aria-hidden="true">*</span></label>
        <input type="number"
               id="display_order"
               name="display_order"
               required
               min="1"
               max="100"
               value="<?php echo Security::e($formData['display_order'] ?? '1'); ?>"
               class="<?php echo isset($errors['display_order']) ? 'error' : ''; ?>">
        <?php if (isset($errors['display_order'])): ?>
            <span class="error-message"><?php echo Security::e($errors['display_order']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="notes">Observaciones Técnicas</label>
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
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
        <a href="/index.php?controller=routine&amp;action=show&amp;id=<?php echo Security::e($formData['routine_id'] ?? ''); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
