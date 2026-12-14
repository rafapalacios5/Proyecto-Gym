<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('service', 'create');
$canEdit = Auth::can('service', 'edit');
$canToggle = Auth::can('service', 'toggleStatus');
$canAssign = Auth::can('service', 'assignForm');
?>

<h2>Gestión de Servicios — Catálogo</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCreate): ?>
            <a href="/index.php?controller=service&amp;action=create" class="btn btn-primary">+ Nuevo Servicio</a>
        <?php endif; ?>
        <?php if ($canAssign): ?>
            <a href="/index.php?controller=service&amp;action=assignForm" class="btn btn-secondary">+ Contratar Servicio</a>
        <?php endif; ?>
        <a href="/index.php?controller=service&amp;action=assignments" class="btn btn-secondary">Ver Servicios Contratados</a>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="service">
            <input type="hidden" name="action" value="index">
            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="active" <?php echo ($statusFilter ?? null) === 'active' ? 'selected' : ''; ?>>Activos</option>
                <option value="inactive" <?php echo ($statusFilter ?? null) === 'inactive' ? 'selected' : ''; ?>>Inactivos</option>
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
                <th>Servicio</th>
                <th>Descripción</th>
                <th>Precio</th>
                <th>Duración</th>
                <th>Contrataciones Activas</th>
                <th>Estado</th>
                <?php if ($canEdit || $canToggle): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($services)): ?>
                <tr>
                    <td colspan="<?php echo ($canEdit || $canToggle) ? '8' : '7'; ?>" class="text-center">
                        No hay servicios registrados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <?php $isActive = ($service['status'] === 'active'); ?>
                    <tr>
                        <td><?php echo Security::e($service['id']); ?></td>
                        <td><?php echo Security::e($service['name']); ?></td>
                        <td><?php echo Security::e($service['description'] ?? '-'); ?></td>
                        <td>$<?php echo Security::e(number_format((float) $service['price'], 2)); ?></td>
                        <td><?php echo Security::e($service['duration_minutes']); ?> min</td>
                        <td><?php echo Security::e($service['active_assignments_count'] ?? 0); ?></td>
                        <td>
                            <span class="badge <?php echo $isActive ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e($isActive ? 'Activo' : 'Inactivo'); ?>
                            </span>
                        </td>
                        <?php if ($canEdit || $canToggle): ?>
                            <td class="actions-cell">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=service&amp;action=edit&amp;id=<?php echo Security::e($service['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canToggle): ?>
                                    <form method="POST"
                                          action="/index.php?controller=service&amp;action=toggleStatus"
                                          class="inline-form"
                                          data-confirm="<?php echo Security::e($isActive ? '¿Desactivar este servicio del catálogo?' : '¿Reactivar este servicio en el catálogo?'); ?>">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($service['id']); ?>">
                                        <button type="submit" class="btn btn-sm <?php echo $isActive ? 'btn-danger' : 'btn-primary'; ?>">
                                            <?php echo Security::e($isActive ? 'Desactivar' : 'Activar'); ?>
                                        </button>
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
