<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('diet', 'create');
$canEdit = Auth::can('diet', 'edit');
$canToggle = Auth::can('diet', 'toggleStatus');
?>

<h2>Gestión de Alimentación y Dietas Semanales</h2>

<div class="alert alert-info" role="note">
    <strong>Aviso informativo:</strong> Este módulo es estrictamente administrativo y organizativo para registrar
    horarios y comidas semanales. No emite recomendaciones médicas, prescripciones clínicas ni diagnósticos nutricionales.
</div>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCreate): ?>
            <a href="/index.php?controller=diet&amp;action=create" class="btn btn-primary">+ Nuevo Plan Alimenticio</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="diet">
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

            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="active" <?php echo ($selectedStatus ?? null) === 'active' ? 'selected' : ''; ?>>
                    Activo
                </option>
                <option value="finished" <?php echo ($selectedStatus ?? null) === 'finished' ? 'selected' : ''; ?>>
                    Finalizado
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
                <th>Plan Alimenticio</th>
                <th>Miembro</th>
                <th>Meta Calórica Ref.</th>
                <th>Vigencia</th>
                <th>Comidas Reg.</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($plans)): ?>
                <tr>
                    <td colspan="7" class="text-center">
                        No hay planes alimenticios registrados para los filtros seleccionados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($plans as $plan): ?>
                    <?php $isActive = ((string) $plan['status'] === 'active'); ?>
                    <tr>
                        <td>
                            <div class="media-cell">
                                <?php $imgUrl = (string) ($plan['image_url'] ?? ''); ?>
                                <?php if ($imgUrl !== '' && Validator::isValidLocalImagePath($imgUrl)): ?>
                                    <img src="<?php echo Security::e($imgUrl); ?>?v=2"
                                         alt="<?php echo Security::e($plan['name']); ?>"
                                         width="72"
                                         height="48"
                                         loading="lazy"
                                         decoding="async"
                                         class="media-thumb">
                                <?php endif; ?>
                                <div class="media-meta">
                                    <strong><?php echo Security::e($plan['name']); ?></strong>
                                    <?php if (!empty($plan['goal'])): ?>
                                        <br>
                                        <small><?php echo Security::e($plan['goal']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php echo Security::e($plan['member_name']); ?>
                            <br>
                            <small><?php echo Security::e($plan['member_email']); ?></small>
                        </td>
                        <td>
                            <?php if ($plan['daily_calories_target'] !== null): ?>
                                <?php echo Security::e($plan['daily_calories_target']); ?> kcal
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo Security::e($plan['start_date']); ?>
                            <?php if (!empty($plan['end_date'])): ?>
                                &rarr; <?php echo Security::e($plan['end_date']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e($plan['meals_count'] ?? 0); ?> / 35</td>
                        <td>
                            <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e(DietPlan::statusLabel((string) $plan['status'])); ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <a href="/index.php?controller=diet&amp;action=show&amp;id=<?php echo Security::e($plan['id']); ?>"
                               class="btn btn-sm btn-primary">Ver Semana</a>
                            <?php if ($canEdit): ?>
                                <a href="/index.php?controller=diet&amp;action=edit&amp;id=<?php echo Security::e($plan['id']); ?>"
                                   class="btn btn-sm btn-secondary">Editar</a>
                            <?php endif; ?>
                            <?php if ($canToggle): ?>
                                <form method="POST"
                                      action="/index.php?controller=diet&amp;action=toggleStatus"
                                      class="inline-form"
                                      data-confirm="<?php echo Security::e($isActive ? '¿Finalizar este plan alimenticio? Se conservará en historial.' : '¿Reactivar este plan alimenticio?'); ?>">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo Security::e($plan['id']); ?>">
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
