<?php
require __DIR__ . '/../layouts/header.php';
$isActive = ((string) $routine['status'] === 'active');
$canEdit = Auth::can('routine', 'edit');
$canToggle = Auth::can('routine', 'toggleStatus');
$canManageExercises = Auth::can('routine', 'addExercise') && $isActive;
$allDays = RoutineExercise::allDays();
?>

<h2>Rutina: <?php echo Security::e($routine['name']); ?></h2>

<div class="actions">
    <a href="/index.php?controller=routine&amp;action=index" class="btn btn-secondary">&larr; Volver a Rutinas</a>
    <?php if ($canEdit): ?>
        <a href="/index.php?controller=routine&amp;action=edit&amp;id=<?php echo Security::e($routine['id']); ?>"
           class="btn btn-secondary">Editar Cabecera</a>
    <?php endif; ?>
    <?php if ($canToggle): ?>
        <form method="POST"
              action="/index.php?controller=routine&amp;action=toggleStatus"
              class="inline-form"
              data-confirm="<?php echo Security::e($isActive ? '¿Finalizar esta rutina? Los ejercicios se conservarán en historial.' : '¿Reactivar esta rutina para permitir modificaciones?'); ?>">
            <?php echo Security::csrfField(); ?>
            <input type="hidden" name="id" value="<?php echo Security::e($routine['id']); ?>">
            <input type="hidden" name="redirect" value="show">
            <button type="submit" class="btn <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                <?php echo Security::e($isActive ? 'Finalizar Rutina' : 'Reactivar Rutina'); ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<section class="detail-card" aria-label="Resumen de la rutina">
    <?php
    $routineImage = (string) ($routine['image_url'] ?? '');
    $hasCover = $routineImage !== '' && Validator::isValidLocalImagePath($routineImage);
    ?>
    <div class="<?php echo $hasCover ? 'detail-with-media' : ''; ?>">
        <?php if ($hasCover): ?>
            <img src="<?php echo Security::e($routineImage); ?>?v=2"
                 alt="<?php echo Security::e($routine['name']); ?>"
                 width="280"
                 height="210"
                 decoding="async"
                 class="detail-media-cover">
        <?php endif; ?>
        <dl class="detail-grid">
            <dt>Miembro</dt>
            <dd><?php echo Security::e($routine['member_name'] . ' (' . $routine['member_email'] . ')'); ?></dd>

            <dt>Instructor responsable</dt>
            <dd><?php echo Security::e($routine['instructor_name'] ?? 'Sin asignar'); ?></dd>

            <dt>Objetivo</dt>
            <dd><?php echo Security::e($routine['goal'] ?? '-'); ?></dd>

            <dt>Nivel</dt>
            <dd><?php echo Security::e(WorkoutRoutine::levelLabel((string) $routine['level'])); ?></dd>

            <dt>Vigencia</dt>
            <dd>
                <?php echo Security::e($routine['start_date']); ?>
                <?php if (!empty($routine['end_date'])): ?>
                    hasta <?php echo Security::e($routine['end_date']); ?>
                <?php else: ?>
                    (sin fecha de fin)
                <?php endif; ?>
            </dd>

            <dt>Estado</dt>
            <dd>
                <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                    <?php echo Security::e(WorkoutRoutine::statusLabel((string) $routine['status'])); ?>
                </span>
            </dd>

            <dt>Observaciones</dt>
            <dd><?php echo Security::e($routine['notes'] ?? '-'); ?></dd>
        </dl>
    </div>
</section>

<h3>Planificación Semanal (Lunes a Domingo)</h3>

<?php foreach ($allDays as $dayNum => $dayName): ?>
    <?php $dayExercises = $exercisesByDay[$dayNum] ?? []; ?>
    <section aria-label="<?php echo Security::e($dayName); ?>">
        <h3><?php echo Security::e($dayName); ?></h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Ejercicio</th>
                        <th>Series</th>
                        <th>Repeticiones</th>
                        <th>Descanso</th>
                        <th>Observaciones</th>
                        <?php if ($canManageExercises): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dayExercises)): ?>
                        <tr>
                            <td colspan="<?php echo $canManageExercises ? '7' : '6'; ?>" class="text-center">
                                Día de descanso / sin ejercicios asignados
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dayExercises as $exercise): ?>
                            <tr>
                                <td><?php echo Security::e($exercise['display_order']); ?></td>
                                <td><strong><?php echo Security::e($exercise['exercise_name']); ?></strong></td>
                                <td><?php echo Security::e($exercise['sets']); ?></td>
                                <td><?php echo Security::e($exercise['reps']); ?></td>
                                <td><?php echo Security::e($exercise['rest_seconds']); ?> s</td>
                                <td><?php echo Security::e($exercise['notes'] ?? '-'); ?></td>
                                <?php if ($canManageExercises): ?>
                                    <td class="actions-cell">
                                        <a href="/index.php?controller=routine&amp;action=editExercise&amp;id=<?php echo Security::e($exercise['id']); ?>"
                                           class="btn btn-sm btn-secondary">Editar</a>
                                        <form method="POST"
                                              action="/index.php?controller=routine&amp;action=deleteExercise"
                                              class="inline-form"
                                              data-confirm="¿Eliminar este ejercicio de la rutina?">
                                            <?php echo Security::csrfField(); ?>
                                            <input type="hidden" name="id" value="<?php echo Security::e($exercise['id']); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<?php if ($canManageExercises): ?>
    <h3>Agregar Ejercicio a la Rutina</h3>
    <form method="POST" action="/index.php?controller=routine&amp;action=addExercise" class="form">
        <?php echo Security::csrfField(); ?>
        <input type="hidden" name="routine_id" value="<?php echo Security::e($routine['id']); ?>">

        <div class="form-group">
            <label for="day_of_week">Día de la Semana <span aria-hidden="true">*</span></label>
            <select id="day_of_week"
                    name="day_of_week"
                    required
                    class="<?php echo isset($exerciseErrors['day_of_week']) ? 'error' : ''; ?>">
                <?php $selectedDay = (string) ($exerciseFormData['day_of_week'] ?? '1'); ?>
                <?php foreach ($allDays as $dayNum => $dayName): ?>
                    <option value="<?php echo Security::e($dayNum); ?>"
                            <?php echo $selectedDay === (string) $dayNum ? 'selected' : ''; ?>>
                        <?php echo Security::e($dayName); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($exerciseErrors['day_of_week'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['day_of_week']); ?></span>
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
                   placeholder="Ej. Press de banca plano"
                   value="<?php echo Security::e($exerciseFormData['exercise_name'] ?? ''); ?>"
                   class="<?php echo isset($exerciseErrors['exercise_name']) ? 'error' : ''; ?>">
            <?php if (isset($exerciseErrors['exercise_name'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['exercise_name']); ?></span>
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
                   value="<?php echo Security::e($exerciseFormData['sets'] ?? '3'); ?>"
                   class="<?php echo isset($exerciseErrors['sets']) ? 'error' : ''; ?>">
            <?php if (isset($exerciseErrors['sets'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['sets']); ?></span>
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
                   placeholder="Ej. 10-12 o 45 seg"
                   value="<?php echo Security::e($exerciseFormData['reps'] ?? '10-12'); ?>"
                   class="<?php echo isset($exerciseErrors['reps']) ? 'error' : ''; ?>">
            <?php if (isset($exerciseErrors['reps'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['reps']); ?></span>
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
                   value="<?php echo Security::e($exerciseFormData['rest_seconds'] ?? '60'); ?>"
                   class="<?php echo isset($exerciseErrors['rest_seconds']) ? 'error' : ''; ?>">
            <?php if (isset($exerciseErrors['rest_seconds'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['rest_seconds']); ?></span>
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
                   value="<?php echo Security::e($exerciseFormData['display_order'] ?? '1'); ?>"
                   class="<?php echo isset($exerciseErrors['display_order']) ? 'error' : ''; ?>">
            <?php if (isset($exerciseErrors['display_order'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['display_order']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="notes">Observaciones Técnicas</label>
            <textarea id="notes"
                      name="notes"
                      rows="2"
                      maxlength="1000"
                      class="<?php echo isset($exerciseErrors['notes']) ? 'error' : ''; ?>"><?php echo Security::e($exerciseFormData['notes'] ?? ''); ?></textarea>
            <?php if (isset($exerciseErrors['notes'])): ?>
                <span class="error-message"><?php echo Security::e($exerciseErrors['notes']); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Agregar ejercicio</button>
        </div>
    </form>
<?php elseif (!$isActive): ?>
    <div class="alert alert-info" role="status">
        Esta rutina está finalizada y se muestra en modo solo lectura. Reactívala si necesitas modificar sus ejercicios.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
