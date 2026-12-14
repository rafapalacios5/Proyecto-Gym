<?php
require __DIR__ . '/../layouts/header.php';
$canAssign = Auth::can('locker', 'assignForm');
$canRelease = Auth::can('locker', 'release');
?>

<h2>Historial de Asignaciones de Casilleros</h2>

<div class="actions actions-between">
    <div class="actions">
        <a href="/index.php?controller=locker&amp;action=index" class="btn btn-secondary">&larr; Volver a Casilleros</a>
        <?php if ($canAssign): ?>
            <a href="/index.php?controller=locker&amp;action=assignForm" class="btn btn-primary">+ Asignar Casillero</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="locker">
            <input type="hidden" name="action" value="history">

            <label for="locker_filter">Casillero:</label>
            <select id="locker_filter" name="locker_id">
                <option value="">Todos</option>
                <?php foreach ($lockers as $locker): ?>
                    <option value="<?php echo Security::e($locker['id']); ?>"
                            <?php echo ($selectedLockerId ?? null) === (int) $locker['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($locker['code'] . ' (' . $locker['location'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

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
                    Activa
                </option>
                <option value="released" <?php echo ($selectedStatus ?? null) === 'released' ? 'selected' : ''; ?>>
                    Liberada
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
                <th>ID</th>
                <th>Casillero</th>
                <th>Miembro</th>
                <th>Asignado el</th>
                <th>Entrega Estimada</th>
                <th>Liberado el</th>
                <th>Estado</th>
                <th>Notas</th>
                <?php if ($canRelease): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($assignments)): ?>
                <tr>
                    <td colspan="<?php echo $canRelease ? '9' : '8'; ?>" class="text-center">
                        No existen asignaciones registradas para los filtros seleccionados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): ?>
                    <?php
                    $isActive = ((string) $assignment['status'] === 'active');
                    $badgeClass = $isActive ? 'badge-info' : 'badge-success';
                    ?>
                    <tr>
                        <td><?php echo Security::e($assignment['id']); ?></td>
                        <td>
                            <strong><?php echo Security::e($assignment['locker_code']); ?></strong>
                            <br>
                            <small><?php echo Security::e($assignment['locker_location']); ?></small>
                        </td>
                        <td>
                            <?php echo Security::e($assignment['member_name']); ?>
                            <br>
                            <small><?php echo Security::e($assignment['member_email']); ?></small>
                        </td>
                        <td><?php echo Security::e($assignment['assigned_at']); ?></td>
                        <td><?php echo Security::e($assignment['expected_end_date'] ?? '-'); ?></td>
                        <td><?php echo Security::e($assignment['released_at'] ?? '-'); ?></td>
                        <td>
                            <span class="badge <?php echo Security::e($badgeClass); ?>">
                                <?php echo Security::e(LockerAssignment::statusLabel((string) $assignment['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($assignment['notes'] ?? '-'); ?></td>
                        <?php if ($canRelease): ?>
                            <td class="actions-cell">
                                <?php if ($isActive): ?>
                                    <form method="POST"
                                          action="/index.php?controller=locker&amp;action=release"
                                          class="inline-form"
                                          data-confirm="¿Liberar este casillero y registrar la hora de devolución?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="assignment_id" value="<?php echo Security::e($assignment['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Liberar</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
