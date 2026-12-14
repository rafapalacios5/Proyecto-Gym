<?php
require __DIR__ . '/../layouts/header.php';
$canCheckIn = Auth::can('access', 'create');
$canCheckOut = Auth::can('access', 'checkOut');
?>

<h2>Gestión de Accesos</h2>

<div class="actions actions-between">
    <div class="actions">
        <?php if ($canCheckIn): ?>
            <a href="/index.php?controller=access&amp;action=create" class="btn btn-primary">+ Registrar Entrada</a>
        <?php endif; ?>
    </div>

    <search>
        <form method="GET" action="/index.php" class="filter-form">
            <input type="hidden" name="controller" value="access">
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

            <label for="status_filter">Resultado:</label>
            <select id="status_filter" name="status">
                <option value="">Todos</option>
                <option value="allowed" <?php echo ($selectedStatus ?? null) === 'allowed' ? 'selected' : ''; ?>>
                    Autorizado
                </option>
                <option value="denied" <?php echo ($selectedStatus ?? null) === 'denied' ? 'selected' : ''; ?>>
                    Denegado
                </option>
            </select>

            <label for="date_from">Desde:</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo Security::e($dateFrom ?? ''); ?>">

            <label for="date_to">Hasta:</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo Security::e($dateTo ?? ''); ?>">

            <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
        </form>
    </search>
</div>

<h3>Miembros Actualmente Dentro (<?php echo Security::e(count($currentlyInside)); ?>)</h3>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Miembro</th>
                <th>Entrada</th>
                <th>Membresía Vigente Hasta</th>
                <th>Observaciones</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($currentlyInside)): ?>
                <tr>
                    <td colspan="5" class="text-center">No hay miembros registrados dentro del gimnasio en este momento</td>
                </tr>
            <?php else: ?>
                <?php foreach ($currentlyInside as $inside): ?>
                    <tr>
                        <td>
                            <a href="/index.php?controller=access&amp;action=byMember&amp;member_id=<?php echo Security::e($inside['member_id']); ?>">
                                <?php echo Security::e($inside['member_name']); ?>
                            </a>
                            <br>
                            <small><?php echo Security::e($inside['member_email']); ?></small>
                        </td>
                        <td><?php echo Security::e($inside['entry_at']); ?></td>
                        <td>
                            <?php if (!empty($inside['coverage_end_date'])): ?>
                                <?php echo Security::e($inside['coverage_end_date']); ?>
                                <?php if (!empty($inside['membership_type_name'])): ?>
                                    (<?php echo Security::e($inside['membership_type_name']); ?>)
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e($inside['notes'] ?? '-'); ?></td>
                        <td class="actions-cell">
                            <?php if ($canCheckOut): ?>
                                <form method="POST"
                                      action="/index.php?controller=access&amp;action=checkOut"
                                      class="inline-form"
                                      data-confirm="¿Registrar la salida de este miembro?">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo Security::e($inside['id']); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Registrar Salida</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<h3>Historial de Accesos</h3>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Miembro</th>
                <th>Entrada</th>
                <th>Salida</th>
                <th>Resultado</th>
                <th>Motivo / Cobertura</th>
                <th>Registrado por</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="8" class="text-center">No existen registros de acceso para los filtros seleccionados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <?php
                    $isAllowed = ((string) $log['access_status'] === 'allowed');
                    $isOpen = $isAllowed && ($log['exit_at'] === null);
                    ?>
                    <tr>
                        <td><?php echo Security::e($log['id']); ?></td>
                        <td>
                            <a href="/index.php?controller=access&amp;action=byMember&amp;member_id=<?php echo Security::e($log['member_id']); ?>">
                                <?php echo Security::e($log['member_name']); ?>
                            </a>
                            <br>
                            <small><?php echo Security::e($log['member_email']); ?></small>
                        </td>
                        <td><?php echo Security::e($log['entry_at']); ?></td>
                        <td><?php echo Security::e($log['exit_at'] ?? ($isAllowed ? 'En curso' : '-')); ?></td>
                        <td>
                            <span class="badge <?php echo $isAllowed ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo Security::e(AccessLog::statusLabel((string) $log['access_status'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($isAllowed): ?>
                                <?php if (!empty($log['coverage_end_date'])): ?>
                                    Vigente hasta <?php echo Security::e($log['coverage_end_date']); ?>
                                <?php else: ?>
                                    Autorizado
                                <?php endif; ?>
                            <?php else: ?>
                                <strong><?php echo Security::e($log['denial_reason'] ?? '-'); ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($log['notes'])): ?>
                                <br>
                                <small><?php echo Security::e($log['notes']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo Security::e($log['registered_by_name'] ?? 'Sistema'); ?></td>
                        <td class="actions-cell">
                            <a href="/index.php?controller=access&amp;action=byMember&amp;member_id=<?php echo Security::e($log['member_id']); ?>"
                               class="btn btn-sm btn-secondary">Historial</a>
                            <?php if ($isOpen && $canCheckOut): ?>
                                <form method="POST"
                                      action="/index.php?controller=access&amp;action=checkOut"
                                      class="inline-form"
                                      data-confirm="¿Registrar la salida de este miembro?">
                                    <?php echo Security::csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo Security::e($log['id']); ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Salida</button>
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
