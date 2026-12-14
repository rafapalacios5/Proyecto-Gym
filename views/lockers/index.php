<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('locker', 'create');
$canEdit = Auth::can('locker', 'edit');
$canToggleMaintenance = Auth::can('locker', 'toggleMaintenance');
$canAssign = Auth::can('locker', 'assignForm');
$canRelease = Auth::can('locker', 'release');
$hasActions = $canEdit || $canToggleMaintenance || $canAssign || $canRelease;
?>

<h2>Gestión de Casilleros</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCreate): ?>
            <a href="/index.php?controller=locker&amp;action=create" class="btn btn-primary">+ Nuevo Casillero</a>
        <?php endif; ?>
        <?php if ($canAssign): ?>
            <a href="/index.php?controller=locker&amp;action=assignForm" class="btn btn-secondary">+ Asignar Casillero</a>
        <?php endif; ?>
        <a href="/index.php?controller=locker&amp;action=history" class="btn btn-secondary">Ver Historial</a>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="locker">
            <input type="hidden" name="action" value="index">

            <label for="status_filter">Estado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="available" <?php echo ($statusFilter ?? null) === 'available' ? 'selected' : ''; ?>>
                    Disponible
                </option>
                <option value="occupied" <?php echo ($statusFilter ?? null) === 'occupied' ? 'selected' : ''; ?>>
                    Ocupado
                </option>
                <option value="maintenance" <?php echo ($statusFilter ?? null) === 'maintenance' ? 'selected' : ''; ?>>
                    Mantenimiento
                </option>
            </select>

            <label for="location_filter">Zona:</label>
            <select id="location_filter" name="location">
                <option value="">Todas las zonas</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?php echo Security::e($loc); ?>"
                            <?php echo ($locationFilter ?? null) === $loc ? 'selected' : ''; ?>>
                        <?php echo Security::e($loc); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Código</th>
                <th>Ubicación / Zona</th>
                <th>Tamaño</th>
                <th>Estado</th>
                <th>Ocupante Actual</th>
                <th>Entrega Estimada</th>
                <th>Observaciones</th>
                <?php if ($hasActions): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($lockers)): ?>
                <tr>
                    <td colspan="<?php echo $hasActions ? '8' : '7'; ?>" class="text-center">
                        No hay casilleros registrados para los filtros seleccionados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($lockers as $locker): ?>
                    <?php
                    $status = (string) $locker['status'];
                    $badgeClass = 'badge-warning';
                    if ($status === 'available') {
                        $badgeClass = 'badge-success';
                    } elseif ($status === 'occupied') {
                        $badgeClass = 'badge-info';
                    }
                    ?>
                    <tr>
                        <td><strong><?php echo Security::e($locker['code']); ?></strong></td>
                        <td><?php echo Security::e($locker['location']); ?></td>
                        <td><?php echo Security::e(Locker::sizeLabel((string) $locker['size'])); ?></td>
                        <td>
                            <span class="badge <?php echo Security::e($badgeClass); ?>">
                                <?php echo Security::e(Locker::statusLabel($status)); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($locker['assigned_member_name'])): ?>
                                <?php echo Security::e($locker['assigned_member_name']); ?>
                                <br>
                                <small><?php echo Security::e($locker['assigned_member_email'] ?? ''); ?></small>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e($locker['expected_end_date'] ?? '-'); ?></td>
                        <td><?php echo Security::e($locker['notes'] ?? '-'); ?></td>
                        <?php if ($hasActions): ?>
                            <td class="actions-cell">
                                <?php if ($status === 'available' && $canAssign): ?>
                                    <a href="/index.php?controller=locker&amp;action=assignForm&amp;locker_id=<?php echo Security::e($locker['id']); ?>"
                                       class="btn btn-sm btn-primary">Asignar</a>
                                <?php endif; ?>

                                <?php if ($status === 'occupied' && $canRelease && !empty($locker['active_assignment_id'])): ?>
                                    <form method="POST"
                                          action="/index.php?controller=locker&amp;action=release"
                                          class="inline-form"
                                          data-confirm="¿Liberar este casillero y marcarlo nuevamente como disponible?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="assignment_id" value="<?php echo Security::e($locker['active_assignment_id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Liberar</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($status !== 'occupied' && $canToggleMaintenance): ?>
                                    <form method="POST"
                                          action="/index.php?controller=locker&amp;action=toggleMaintenance"
                                          class="inline-form"
                                          data-confirm="<?php echo Security::e($status === 'maintenance' ? '¿Habilitar este casillero como disponible?' : '¿Marcar este casillero en mantenimiento?'); ?>">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($locker['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary">
                                            <?php echo Security::e($status === 'maintenance' ? 'Habilitar' : 'Mantenimiento'); ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=locker&amp;action=edit&amp;id=<?php echo Security::e($locker['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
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
