<?php
require __DIR__ . '/../layouts/header.php';
$isActive = ((string) $plan['status'] === 'active');
$canEdit = Auth::can('diet', 'edit');
$canToggle = Auth::can('diet', 'toggleStatus');
$canManageMeals = Auth::can('diet', 'saveMeal') && $isActive;
$allDays = DietMeal::allDays();
$allMealTypes = DietMeal::allMealTypes();
?>

<h2>Plan Alimenticio: <?php echo Security::e($plan['name']); ?></h2>

<div class="alert alert-info" role="note">
    <strong>Aviso:</strong> Este plan semanal es un registro orientativo de organización alimentaria. No constituye
    diagnóstico médico, asesoramiento clínico ni prescripción nutricional. Los totales de calorías son sumas
    aritméticas informativas de los valores registrados.
</div>

<div class="actions">
    <a href="/index.php?controller=diet&amp;action=index" class="btn btn-secondary">&larr; Volver a Planes</a>
    <?php if ($canEdit): ?>
        <a href="/index.php?controller=diet&amp;action=edit&amp;id=<?php echo Security::e($plan['id']); ?>"
           class="btn btn-secondary">Editar Cabecera</a>
    <?php endif; ?>
    <?php if ($canToggle): ?>
        <form method="POST"
              action="/index.php?controller=diet&amp;action=toggleStatus"
              class="inline-form"
              data-confirm="<?php echo Security::e($isActive ? '¿Finalizar este plan alimenticio? Se conservará en historial.' : '¿Reactivar este plan alimenticio para permitir ediciones?'); ?>">
            <?php echo Security::csrfField(); ?>
            <input type="hidden" name="id" value="<?php echo Security::e($plan['id']); ?>">
            <input type="hidden" name="redirect" value="show">
            <button type="submit" class="btn <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                <?php echo Security::e($isActive ? 'Finalizar Plan' : 'Reactivar Plan'); ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<section class="detail-card" aria-label="Resumen del plan alimenticio">
    <?php
    $planImage = (string) ($plan['image_url'] ?? '');
    $hasCover = $planImage !== '' && Validator::isValidLocalImagePath($planImage);
    ?>
    <div class="<?php echo $hasCover ? 'detail-with-media' : ''; ?>">
        <?php if ($hasCover): ?>
            <img src="<?php echo Security::e($planImage); ?>?v=2"
                 alt="<?php echo Security::e($plan['name']); ?>"
                 width="280"
                 height="210"
                 decoding="async"
                 class="detail-media-cover">
        <?php endif; ?>
        <dl class="detail-grid">
            <dt>Miembro</dt>
            <dd><?php echo Security::e($plan['member_name'] . ' (' . $plan['member_email'] . ')'); ?></dd>

            <dt>Objetivo general</dt>
            <dd><?php echo Security::e($plan['goal'] ?? '-'); ?></dd>

            <dt>Meta calórica referencial</dt>
            <dd>
                <?php if ($plan['daily_calories_target'] !== null): ?>
                    <?php echo Security::e($plan['daily_calories_target']); ?> kcal / día
                <?php else: ?>
                    No definida
                <?php endif; ?>
            </dd>

            <dt>Vigencia</dt>
            <dd>
                <?php echo Security::e($plan['start_date']); ?>
                <?php if (!empty($plan['end_date'])): ?>
                    hasta <?php echo Security::e($plan['end_date']); ?>
                <?php else: ?>
                    (sin fecha de fin)
                <?php endif; ?>
            </dd>

            <dt>Estado</dt>
            <dd>
                <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                    <?php echo Security::e(DietPlan::statusLabel((string) $plan['status'])); ?>
                </span>
            </dd>

            <dt>Notas</dt>
            <dd><?php echo Security::e($plan['notes'] ?? '-'); ?></dd>
        </dl>
    </div>
</section>

<h3>Programación Semanal (Lunes a Domingo)</h3>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Día</th>
                <?php foreach ($allMealTypes as $mealLabel): ?>
                    <th><?php echo Security::e($mealLabel); ?></th>
                <?php endforeach; ?>
                <th>Total Diario</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allDays as $dayNum => $dayName): ?>
                <tr>
                    <td><strong><?php echo Security::e($dayName); ?></strong></td>
                    <?php foreach ($allMealTypes as $mealKey => $mealLabel): ?>
                        <?php $cell = $mealGrid[$dayNum][$mealKey] ?? null; ?>
                        <td>
                            <?php if (is_array($cell)): ?>
                                <div><?php echo Security::e($cell['description']); ?></div>
                                <?php if ($cell['calories'] !== null): ?>
                                    <div><small><strong><?php echo Security::e($cell['calories']); ?> kcal</strong></small></div>
                                <?php endif; ?>
                                <?php if (!empty($cell['notes'])): ?>
                                    <div><small><?php echo Security::e($cell['notes']); ?></small></div>
                                <?php endif; ?>
                                <?php if ($canManageMeals): ?>
                                    <div class="actions-cell">
                                        <a href="/index.php?controller=diet&amp;action=show&amp;id=<?php echo Security::e($plan['id']); ?>&amp;edit_day=<?php echo Security::e($dayNum); ?>&amp;edit_meal=<?php echo Security::e($mealKey); ?>#meal-form"
                                           class="btn btn-sm btn-secondary">Editar</a>
                                        <form method="POST"
                                              action="/index.php?controller=diet&amp;action=deleteMeal"
                                              class="inline-form"
                                              data-confirm="¿Eliminar esta comida del plan semanal?">
                                            <?php echo Security::csrfField(); ?>
                                            <input type="hidden" name="id" value="<?php echo Security::e($cell['id']); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Quitar</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <strong><?php echo Security::e($dailyTotals[$dayNum] ?? 0); ?> kcal</strong>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($canManageMeals): ?>
    <h3 id="meal-form">Registrar o Actualizar Comida Semanal</h3>
    <form method="POST" action="/index.php?controller=diet&amp;action=saveMeal" class="form">
        <?php echo Security::csrfField(); ?>
        <input type="hidden" name="diet_plan_id" value="<?php echo Security::e($plan['id']); ?>">

        <div class="form-group">
            <label for="day_of_week">Día de la Semana <span aria-hidden="true">*</span></label>
            <select id="day_of_week"
                    name="day_of_week"
                    required
                    class="<?php echo isset($mealErrors['day_of_week']) ? 'error' : ''; ?>">
                <?php $selectedDay = (string) ($mealFormData['day_of_week'] ?? '1'); ?>
                <?php foreach ($allDays as $dayNum => $dayName): ?>
                    <option value="<?php echo Security::e($dayNum); ?>"
                            <?php echo $selectedDay === (string) $dayNum ? 'selected' : ''; ?>>
                        <?php echo Security::e($dayName); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($mealErrors['day_of_week'])): ?>
                <span class="error-message"><?php echo Security::e($mealErrors['day_of_week']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="meal_type">Tiempo de Comida <span aria-hidden="true">*</span></label>
            <select id="meal_type"
                    name="meal_type"
                    required
                    aria-describedby="meal-upsert-hint"
                    class="<?php echo isset($mealErrors['meal_type']) ? 'error' : ''; ?>">
                <?php $selectedMealType = (string) ($mealFormData['meal_type'] ?? 'breakfast'); ?>
                <?php foreach ($allMealTypes as $mealKey => $mealLabel): ?>
                    <option value="<?php echo Security::e($mealKey); ?>"
                            <?php echo $selectedMealType === $mealKey ? 'selected' : ''; ?>>
                        <?php echo Security::e($mealLabel); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span id="meal-upsert-hint" class="form-hint">
                Si ya existe una comida para ese día y tiempo de comida, se actualizará automáticamente sin duplicarla.
            </span>
            <?php if (isset($mealErrors['meal_type'])): ?>
                <span class="error-message"><?php echo Security::e($mealErrors['meal_type']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Descripción de la Comida <span aria-hidden="true">*</span></label>
            <textarea id="description"
                      name="description"
                      rows="3"
                      required
                      minlength="2"
                      maxlength="1000"
                      placeholder="Ej. Avena con fruta y claras de huevo"
                      class="<?php echo isset($mealErrors['description']) ? 'error' : ''; ?>"><?php echo Security::e($mealFormData['description'] ?? ''); ?></textarea>
            <?php if (isset($mealErrors['description'])): ?>
                <span class="error-message"><?php echo Security::e($mealErrors['description']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="calories">Calorías Estimadas (kcal, opcional)</label>
            <input type="number"
                   id="calories"
                   name="calories"
                   min="0"
                   max="5000"
                   placeholder="Ej. 450"
                   value="<?php echo Security::e($mealFormData['calories'] ?? ''); ?>"
                   class="<?php echo isset($mealErrors['calories']) ? 'error' : ''; ?>">
            <?php if (isset($mealErrors['calories'])): ?>
                <span class="error-message"><?php echo Security::e($mealErrors['calories']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="notes">Observaciones (opcional)</label>
            <textarea id="notes"
                      name="notes"
                      rows="2"
                      maxlength="1000"
                      class="<?php echo isset($mealErrors['notes']) ? 'error' : ''; ?>"><?php echo Security::e($mealFormData['notes'] ?? ''); ?></textarea>
            <?php if (isset($mealErrors['notes'])): ?>
                <span class="error-message"><?php echo Security::e($mealErrors['notes']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Guardar comida</button>
        </div>
    </form>
<?php elseif (!$isActive): ?>
    <div class="alert alert-info" role="status">
        Este plan está finalizado y se muestra en modo solo lectura. Reactívalo si necesitas modificar sus comidas.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
