<?php
require __DIR__ . '/../layouts/header.php';
$canAssign = Auth::can('service', 'assignForm');
$canChangeStatus = Auth::can('service', 'updateAssignmentStatus');
?>

<h2>Servicios Contratados por Miembros</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canAssign): ?>
            <a href="/index.php?controller=service&amp;action=assignForm" class="btn btn-primary">+ Contratar Servicio</a>
        <?php endif; ?>
        <a href="/index.php?controller=service&amp;action=index" class="btn btn-secondary">Volver al Catálogo</a>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="service">
            <input type="hidden" name="action" value="assignments">

            <label for="member_filter">Miembro:</label>
            <select id="member_filter" name="member_id">
                <option value="">Todos</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?php echo Security::e($m['id']); ?>"
                            <?php echo ($selectedMemberId ?? null) === (int) $m['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($m['name'] . ' (' . $m['email'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="active" <?php echo ($selectedStatus ?? null) === 'active' ? 'selected' : ''; ?>>Activo</option>
                <option value="completed" <?php echo ($selectedStatus ?? null) === 'completed' ? 'selected' : ''; ?>>Completado</option>
                <option value="cancelled" <?php echo ($selectedStatus ?? null) === 'cancelled' ? 'selected' : ''; ?>>Cancelado</option>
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
                <th>Miembro</th>
                <th>Servicio</th>
                <th>Inicio</th>
                <th>Fin</th>
                <th>Precio Aplicado</th>
                <th>Estado</th>
                <th>Notas</th>
                <?php if ($canChangeStatus): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($assignments)): ?>
                <tr>
                    <td colspan="<?php echo $canChangeStatus ? '9' : '8'; ?>" class="text-center">
                        No hay servicios contratados registrados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($assignments as $item): ?>
                    <?php
                    $status = (string) $item['status'];
                    $badgeClass = 'badge-warning';
                    if ($status === 'active') {
                        $badgeClass = 'badge-success';
                    } elseif ($status === 'completed') {
                        $badgeClass = 'badge-info';
                    } elseif ($status === 'cancelled') {
                        $badgeClass = 'badge-danger';
                    }
                    ?>
                    <tr>
                        <td><?php echo Security::e($item['id']); ?></td>
                        <td><?php echo Security::e($item['member_name']); ?></td>
                        <td><?php echo Security::e($item['service_name']); ?></td>
                        <td><?php echo Security::e($item['start_date']); ?></td>
                        <td><?php echo Security::e($item['end_date'] ?? '-'); ?></td>
                        <td>$<?php echo Security::e(number_format((float) $item['price_applied'], 2)); ?></td>
                        <td>
                            <span class="badge <?php echo Security::e($badgeClass); ?>">
                                <?php echo Security::e(MemberService::statusLabel($status)); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($item['notes'] ?? '-'); ?></td>
                        <?php if ($canChangeStatus): ?>
                            <td class="actions-cell">
                                <?php if ($status === 'active'): ?>
                                    <form method="POST"
                                          action="/index.php?controller=service&amp;action=updateAssignmentStatus"
                                          class="inline-form"
                                          data-confirm="¿Marcar esta contratación como completada?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($item['id']); ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn btn-sm btn-primary">Completar</button>
                                    </form>
                                    <form method="POST"
                                          action="/index.php?controller=service&amp;action=updateAssignmentStatus"
                                          class="inline-form"
                                          data-confirm="¿Cancelar esta contratación de servicio?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($item['id']); ?>">
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="btn btn-sm btn-danger">Cancelar</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST"
                                          action="/index.php?controller=service&amp;action=updateAssignmentStatus"
                                          class="inline-form"
                                          data-confirm="¿Reactivar esta contratación?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($item['id']); ?>">
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="btn btn-sm btn-secondary">Reactivar</button>
                                    </form>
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
