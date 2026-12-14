<?php
require __DIR__ . '/../layouts/header.php';
$canCheckIn = Auth::can('access', 'create');
$canCheckOut = Auth::can('access', 'checkOut');
?>

<h2>Historial de Accesos — <?php echo Security::e($member['name']); ?></h2>

<div class="actions">
    <a href="/index.php?controller=access&amp;action=index" class="btn btn-secondary">&larr; Volver a Accesos</a>
    <?php if ($canCheckIn): ?>
        <a href="/index.php?controller=access&amp;action=create&amp;member_id=<?php echo Security::e($member['id']); ?>"
           class="btn btn-primary">+ Registrar Entrada para este Miembro</a>
    <?php endif; ?>
</div>

<section class="detail-card" aria-label="Resumen de vigencia del miembro">
    <dl class="detail-grid">
        <dt>Miembro</dt>
        <dd><?php echo Security::e($member['name'] . ' (' . $member['email'] . ')'); ?></dd>

        <dt>Estado del miembro</dt>
        <dd>
            <span class="badge <?php echo ($member['status'] ?? '') === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                <?php echo Security::e($member['status'] ?? 'desconocido'); ?>
            </span>
        </dd>

        <dt>Membresía vigente hoy</dt>
        <dd>
            <?php if (is_array($activeCoverage)): ?>
                <span class="badge badge-success">Vigente</span>
                <?php echo Security::e($activeCoverage['membership_type_name'] ?? ''); ?>
                (<?php echo Security::e($activeCoverage['coverage_start_date']); ?>
                a <?php echo Security::e($activeCoverage['coverage_end_date']); ?>)
            <?php else: ?>
                <span class="badge badge-danger">Sin cobertura vigente hoy</span>
            <?php endif; ?>
        </dd>
    </dl>
</section>

<h3>Bitácora de Ingresos y Salidas</h3>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Entrada</th>
                <th>Salida</th>
                <th>Resultado</th>
                <th>Motivo / Cobertura</th>
                <th>Registrado por</th>
                <?php if ($canCheckOut): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="<?php echo $canCheckOut ? '7' : '6'; ?>" class="text-center">
                        Este miembro aún no registra eventos de acceso
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <?php
                    $isAllowed = ((string) $log['access_status'] === 'allowed');
                    $isOpen = $isAllowed && ($log['exit_at'] === null);
                    ?>
                    <tr>
                        <td><?php echo Security::e($log['id']); ?></td>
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
                                    Cobertura hasta <?php echo Security::e($log['coverage_end_date']); ?>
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
                        <?php if ($canCheckOut): ?>
                            <td class="actions-cell">
                                <?php if ($isOpen): ?>
                                    <form method="POST"
                                          action="/index.php?controller=access&amp;action=checkOut"
                                          class="inline-form"
                                          data-confirm="¿Registrar la salida de este miembro?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($log['id']); ?>">
                                        <input type="hidden" name="member_id" value="<?php echo Security::e($member['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Registrar Salida</button>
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
