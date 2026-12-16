<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('routine', 'create');
$canEdit = Auth::can('routine', 'edit');
$canToggle = Auth::can('routine', 'toggleStatus');
?>

<h2>Gestión de Rutinas de Ejercicios</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCreate): ?>
            <a href="/index.php?controller=routine&amp;action=create" class="btn btn-primary">+ Nueva Rutina</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="routine">
            <input type="hidden" name="action" value="index">

            <label for="member_filter">Miembro:</label>
            <select id="member_filter" name="member_id">
                <option value="">Todos</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?php echo Security::e($member['id']); ?>"
                            <?php echo ($selectedMemberId ?? null) === (int) $member['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($member['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="instructor_filter">Instructor:</label>
            <select id="instructor_filter" name="instructor_id">
                <option value="">Todos</option>
                <?php foreach ($instructors as $instructor): ?>
                    <option value="<?php echo Security::e($instructor['id']); ?>"
                            <?php echo ($selectedInstructorId ?? null) === (int) $instructor['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($instructor['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="active" <?php echo ($selectedStatus ?? null) === 'active' ? 'selected' : ''; ?>>
                    Activa
                </option>
                <option value="finished" <?php echo ($selectedStatus ?? null) === 'finished' ? 'selected' : ''; ?>>
                    Finalizada
                </option>
            </select>

            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Rutina</th>
                <th>Miembro</th>
                <th>Instructor</th>
                <th>Nivel</th>
                <th>Vigencia</th>
                <th>Ejercicios</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($routines)): ?>
                <tr>
                    <td colspan="8" class="text-center">
                        No hay rutinas registradas para los filtros seleccionados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($routines as $routine): ?>
                    <?php $isActive = ((string) $routine['status'] === 'active'); ?>
                    <tr>
                        <td>
                            <div class="media-cell">
                                <?php $imgUrl = (string) ($routine['image_url'] ?? ''); ?>
                                <?php if ($imgUrl !== '' && Validator::isValidLocalImagePath($imgUrl)): ?>
                                    <img src="<?php echo Security::e($imgUrl); ?>?v=2"
                                         alt="<?php echo Security::e($routine['name']); ?>"
                                         width="72"
                                         height="48"
                                         loading="lazy"
                                         decoding="async"
                                         class="media-thumb">
                                <?php endif; ?>
                                <div class="media-meta">
                                    <strong><?php echo Security::e($routine['name']); ?></strong>
                                    <?php if (!empty($routine['goal'])): ?>
                                        <br>
                                        <small><?php echo Security::e($routine['goal']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php echo Security::e($routine['member_name']); ?>
                            <br>
                            <small><?php echo Security::e($routine['member_email']); ?></small>
                        </td>
                        <td><?php echo Security::e($routine['instructor_name'] ?? 'Sin asignar'); ?></td>
                        <td><?php echo Security::e(WorkoutRoutine::levelLabel((string) $routine['level'])); ?></td>
                        <td>
                            <?php echo Security::e($routine['start_date']); ?>
                            <?php if (!empty($routine['end_date'])): ?>
                                &rarr; <?php echo Security::e($routine['end_date']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e($routine['exercises_count'] ?? 0); ?></td>
                        <td>
                            <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e(WorkoutRoutine::statusLabel((string) $routine['status'])); ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a href="/index.php?controller=routine&amp;action=show&amp;id=<?php echo Security::e($routine['id']); ?>"
                               class="btn btn-sm btn-primary">Ver Plan</a>
                            <?php if ($canEdit): ?>
                                <a href="/index.php?controller=routine&amp;action=edit&amp;id=<?php echo Security::e($routine['id']); ?>"
                                   class="btn btn-sm btn-secondary">Editar</a>
                            <?php endif; ?>
                            <?php if ($canToggle): ?>
                                <form method="POST"
                                      action="/index.php?controller=routine&amp;action=toggleStatus"
                                      class="inline-form"
                                      data-confirm="<?php echo Security::e($isActive ? '¿Finalizar esta rutina? Sus ejercicios se conservarán en historial.' : '¿Reactivar esta rutina?'); ?>">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo Security::e($routine['id']); ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $isActive ? 'btn-danger' : 'btn-secondary'; ?>">
                                        <?php echo Security::e($isActive ? 'Finalizar' : 'Reactivar'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
