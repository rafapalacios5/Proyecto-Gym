<?php
require __DIR__ . '/../layouts/header.php';
$canCreate = Auth::can('member', 'create');
$canEdit = Auth::can('member', 'edit');
$canDelete = Auth::can('member', 'delete');
$canViewAccess = Auth::can('access', 'index');

$stats = $dashboardStats ?? [
    'monthly' => [],
    'weekly_access' => [],
    'summary' => [
        'total_members' => count($members),
        'active_members' => 0,
        'inactive_members' => 0,
        'active_coverage_members' => 0,
        'active_rate' => 0,
        'current_month_registrations' => 0,
        'last_12_months_registrations' => 0,
        'peak_month_label' => '-',
        'peak_month_count' => 0,
        'peak_month_index' => 0,
        'weekly_allowed_total' => 0,
        'weekly_denied_total' => 0,
    ],
];
$monthly = $stats['monthly'];
$weeklyAccess = $stats['weekly_access'];
$summary = $stats['summary'];

// Preparar geometría SVG para gráfico de barras mensual (12 meses)
$maxMonthly = max(1, (int) $summary['peak_month_count']);
$barBaseline = 176;
$barMaxHeight = 124;

// Preparar geometría SVG para curva de crecimiento acumulado (izquierda)
$cumPoints = [];
$cumAreaPath = '';
$cumLinePath = '';
$cumCount = count($monthly);
if ($cumCount > 0) {
    $cumValues = array_map(static fn (array $m): int => (int) $m['cumulative'], $monthly);
    $cumMin = min($cumValues);
    $cumMax = max($cumValues);
    $cumSpan = max(1, $cumMax - $cumMin);
    $lineCoords = [];
    foreach ($monthly as $idx => $m) {
        $x = $cumCount > 1 ? round(14 + ($idx * (292 / ($cumCount - 1))), 1) : 160.0;
        $ratio = ((int) $m['cumulative'] - $cumMin) / $cumSpan;
        $y = round(76 - ($ratio * 58), 1);
        $cumPoints[] = [
            'x' => $x,
            'y' => $y,
            'label' => (string) $m['label'],
            'value' => (int) $m['cumulative'],
        ];
        $lineCoords[] = $x . ',' . $y;
    }
    $cumLinePath = 'M ' . implode(' L ', $lineCoords);
    $firstPt = $cumPoints[0];
    $lastPt = $cumPoints[$cumCount - 1];
    $cumAreaPath = $cumLinePath . ' L ' . $lastPt['x'] . ',86 L ' . $firstPt['x'] . ',86 Z';
}

// Preparar geometría SVG para curva de accesos de los últimos 7 días (derecha)
$accPoints = [];
$accAreaPath = '';
$accLinePath = '';
$accCount = count($weeklyAccess);
if ($accCount > 0) {
    $accValues = array_map(static fn (array $d): int => (int) $d['allowed'], $weeklyAccess);
    $accMax = max(1, max($accValues));
    $accCoords = [];
    foreach ($weeklyAccess as $idx => $d) {
        $x = $accCount > 1 ? round(18 + ($idx * (284 / ($accCount - 1))), 1) : 160.0;
        $ratio = ((int) $d['allowed']) / $accMax;
        $y = round(72 - ($ratio * 54), 1);
        $accPoints[] = [
            'x' => $x,
            'y' => $y,
            'label' => (string) $d['label'],
            'allowed' => (int) $d['allowed'],
            'denied' => (int) $d['denied'],
        ];
        $accCoords[] = $x . ',' . $y;
    }
    $accLinePath = 'M ' . implode(' L ', $accCoords);
    $firstAcc = $accPoints[0];
    $lastAcc = $accPoints[$accCount - 1];
    $accAreaPath = $accLinePath . ' L ' . $lastAcc['x'] . ',78 L ' . $firstAcc['x'] . ',78 Z';
}
?>

<h2>Gestión de Miembros — G-Fit</h2>

<section class="stats-dashboard" aria-label="Resumen estadístico de miembros G-Fit">
    <article class="stats-card stats-card-wide">
        <div class="stats-card-header">
            <div>
                <span class="stats-eyebrow">Altas de Miembros por Mes &middot; Últimos 12 meses</span>
                <div class="stats-kpi-row">
                    <strong class="stats-kpi-value">
                        <?php echo Security::e($summary['last_12_months_registrations']); ?>
                    </strong>
                    <span class="stats-kpi-unit">nuevos miembros</span>
                </div>
            </div>
            <div class="stats-pill-group">
                <span class="stats-pill stats-pill-accent">
                    Este mes: +<?php echo Security::e($summary['current_month_registrations']); ?>
                </span>
                <?php if ((int) $summary['peak_month_count'] > 0): ?>
                    <span class="stats-pill">
                        Pico: <?php echo Security::e($summary['peak_month_label']); ?>
                        (<?php echo Security::e($summary['peak_month_count']); ?>)
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="stats-chart-frame">
            <svg class="stats-svg"
                 viewBox="0 0 720 212"
                 role="img"
                 aria-labelledby="members-monthly-title members-monthly-desc">
                <title id="members-monthly-title">Altas mensuales de miembros en G-Fit</title>
                <desc id="members-monthly-desc">
                    Gráfico de barras con las inscripciones de miembros de los últimos 12 meses.
                    Total en el periodo: <?php echo Security::e($summary['last_12_months_registrations']); ?>.
                </desc>
                <defs>
                    <linearGradient id="gfit-bar-grad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#fde047" />
                        <stop offset="100%" stop-color="#ca8a04" />
                    </linearGradient>
                    <linearGradient id="gfit-bar-peak" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#fef08a" />
                        <stop offset="55%" stop-color="#facc15" />
                        <stop offset="100%" stop-color="#eab308" />
                    </linearGradient>
                </defs>

                <line x1="12" y1="52" x2="708" y2="52" class="chart-grid-line" />
                <line x1="12" y1="93" x2="708" y2="93" class="chart-grid-line" />
                <line x1="12" y1="135" x2="708" y2="135" class="chart-grid-line" />
                <line x1="12" y1="176" x2="708" y2="176" class="chart-base-line" />

                <?php foreach ($monthly as $idx => $item): ?>
                    <?php
                    $count = (int) $item['count'];
                    $isPeak = ($idx === (int) $summary['peak_month_index']) && $count > 0;
                    $centerX = ($idx * 60) + 30;
                    $barWidth = 24;
                    $barX = $centerX - 12;
                    if ($count > 0) {
                        $barHeight = max(18, (int) round(($count / $maxMonthly) * $barMaxHeight));
                        $barY = $barBaseline - $barHeight;
                        $barFill = $isPeak ? 'url(#gfit-bar-peak)' : 'url(#gfit-bar-grad)';
                    } else {
                        $barHeight = 10;
                        $barY = $barBaseline - $barHeight;
                        $barFill = '#242c3a';
                    }
                    ?>
                    <g class="chart-bar-group">
                        <title><?php echo Security::e($item['label'] . ': ' . $count . ' miembro(s)'); ?></title>
                        <?php if ($isPeak): ?>
                            <rect x="<?php echo Security::e($centerX - 18); ?>"
                                  y="<?php echo Security::e(max(4, $barY - 34)); ?>"
                                  width="36"
                                  height="22"
                                  rx="7"
                                  class="chart-callout-box" />
                            <polygon points="<?php echo Security::e(($centerX - 5) . ',' . max(26, $barY - 12) . ' ' . ($centerX + 5) . ',' . max(26, $barY - 12) . ' ' . $centerX . ',' . max(31, $barY - 6)); ?>"
                                     class="chart-callout-box" />
                            <text x="<?php echo Security::e($centerX); ?>"
                                  y="<?php echo Security::e(max(19, $barY - 19)); ?>"
                                  text-anchor="middle"
                                  class="chart-callout-text">
                                <?php echo Security::e($count); ?>
                            </text>
                        <?php elseif ($count > 0): ?>
                            <text x="<?php echo Security::e($centerX); ?>"
                                  y="<?php echo Security::e($barY - 8); ?>"
                                  text-anchor="middle"
                                  class="chart-bar-value">
                                <?php echo Security::e($count); ?>
                            </text>
                        <?php endif; ?>

                        <rect x="<?php echo Security::e($barX); ?>"
                              y="<?php echo Security::e($barY); ?>"
                              width="<?php echo Security::e($barWidth); ?>"
                              height="<?php echo Security::e($barHeight); ?>"
                              rx="9"
                              fill="<?php echo Security::e($barFill); ?>" />

                        <text x="<?php echo Security::e($centerX); ?>"
                              y="198"
                              text-anchor="middle"
                              class="<?php echo $isPeak ? 'chart-axis-label chart-axis-label-peak' : 'chart-axis-label'; ?>">
                            <?php echo Security::e($item['label']); ?>
                        </text>
                    </g>
                <?php endforeach; ?>
            </svg>
        </div>
    </article>

    <div class="stats-mini-grid">
        <article class="stats-card">
            <div class="stats-card-header">
                <span class="stats-eyebrow">Miembros Activos</span>
                <span class="stats-pill stats-pill-accent">
                    <?php echo Security::e($summary['active_rate']); ?>% activos
                </span>
            </div>
            <div class="stats-kpi-row">
                <strong class="stats-kpi-value"><?php echo Security::e($summary['active_members']); ?></strong>
                <span class="stats-kpi-unit">
                    de <?php echo Security::e($summary['total_members']); ?> totales &middot;
                    <?php echo Security::e($summary['active_coverage_members']); ?> con membresía vigente
                </span>
            </div>

            <div class="stats-spark-frame">
                <svg class="stats-svg"
                     viewBox="0 0 320 96"
                     role="img"
                     aria-label="Curva de crecimiento acumulado de miembros">
                    <defs>
                        <linearGradient id="gfit-area-volt" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#facc15" stop-opacity="0.34" />
                            <stop offset="100%" stop-color="#facc15" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>
                    <?php if ($cumAreaPath !== ''): ?>
                        <path d="<?php echo Security::e($cumAreaPath); ?>" fill="url(#gfit-area-volt)" />
                        <path d="<?php echo Security::e($cumLinePath); ?>" class="chart-line-volt" />
                        <?php foreach ($cumPoints as $pt): ?>
                            <circle cx="<?php echo Security::e($pt['x']); ?>"
                                    cy="<?php echo Security::e($pt['y']); ?>"
                                    r="3.2"
                                    class="chart-dot-volt">
                                <title><?php echo Security::e($pt['label'] . ': ' . $pt['value'] . ' acumulados'); ?></title>
                            </circle>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </svg>
            </div>
        </article>

        <article class="stats-card">
            <div class="stats-card-header">
                <span class="stats-eyebrow">Ingresos al Gimnasio &middot; 7 días</span>
                <?php if ($canViewAccess): ?>
                    <a href="/index.php?controller=access&amp;action=index" class="stats-link">Ver accesos &rarr;</a>
                <?php endif; ?>
            </div>
            <div class="stats-kpi-row">
                <strong class="stats-kpi-value"><?php echo Security::e($summary['weekly_allowed_total']); ?></strong>
                <span class="stats-kpi-unit">
                    autorizados &middot; <?php echo Security::e($summary['weekly_denied_total']); ?> denegados
                </span>
            </div>

            <div class="stats-spark-frame">
                <svg class="stats-svg"
                     viewBox="0 0 320 96"
                     role="img"
                     aria-label="Tendencia diaria de accesos autorizados en los últimos 7 días">
                    <defs>
                        <linearGradient id="gfit-area-emerald" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4ade80" stop-opacity="0.32" />
                            <stop offset="100%" stop-color="#4ade80" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>
                    <?php if ($accAreaPath !== ''): ?>
                        <path d="<?php echo Security::e($accAreaPath); ?>" fill="url(#gfit-area-emerald)" />
                        <path d="<?php echo Security::e($accLinePath); ?>" class="chart-line-emerald" />
                        <?php foreach ($accPoints as $pt): ?>
                            <circle cx="<?php echo Security::e($pt['x']); ?>"
                                    cy="<?php echo Security::e($pt['y']); ?>"
                                    r="3.8"
                                    class="chart-dot-emerald">
                                <title><?php echo Security::e($pt['label'] . ': ' . $pt['allowed'] . ' autorizados, ' . $pt['denied'] . ' denegados'); ?></title>
                            </circle>
                            <text x="<?php echo Security::e($pt['x']); ?>"
                                  y="92"
                                  text-anchor="middle"
                                  class="chart-mini-label">
                                <?php echo Security::e($pt['label']); ?>
                            </text>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </svg>
            </div>
        </article>
    </div>
</section>

<?php if ($canCreate): ?>
    <div class="actions">
        <a href="/index.php?controller=member&amp;action=create" class="btn btn-primary">+ Nuevo Miembro</a>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Fecha Inscripción</th>
                <th>Estado</th>
                <th>Cobertura Hasta</th>
                <?php if ($canEdit || $canDelete): ?>
                    <th>Acciones</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($members)): ?>
                <tr>
                    <td colspan="<?php echo ($canEdit || $canDelete) ? '8' : '7'; ?>" class="text-center">
                        No hay miembros registrados
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?php echo Security::e($member['id']); ?></td>
                        <td><?php echo Security::e($member['name']); ?></td>
                        <td><?php echo Security::e($member['email']); ?></td>
                        <td><?php echo Security::e($member['phone'] ?? '-'); ?></td>
                        <td><?php echo Security::e($member['registration_date']); ?></td>
                        <td>
                            <span class="badge <?php echo $member['status'] === 'active' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo Security::e($member['status']); ?>
                            </span>
                        </td>
                        <td><?php echo Security::e($member['latest_coverage_end'] ?? 'Sin pagos'); ?></td>
                        <?php if ($canEdit || $canDelete): ?>
                            <td class="actions-cell">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=member&amp;action=edit&amp;id=<?php echo Security::e($member['id']); ?>"
                                       class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST"
                                          action="/index.php?controller=member&amp;action=delete"
                                          class="inline-form"
                                          data-confirm="¿Está seguro de eliminar este miembro?">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="id" value="<?php echo Security::e($member['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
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
