<?php
$counts = $counts ?? [];
$series = $executionSeries ?? [];
$maxTotal = 1;
foreach ($series as $point) {
    $maxTotal = max($maxTotal, (int) $point['total']);
}
$chartW = 620;
$chartH = 220;
$padL = 34;
$padR = 12;
$padT = 14;
$padB = 26;
$innerW = $chartW - $padL - $padR;
$innerH = $chartH - $padT - $padB;
$points = [];
$linePoints = [];
$n = count($series);
foreach ($series as $i => $point) {
    $x = $padL + ($n > 1 ? ($innerW * $i / ($n - 1)) : $innerW / 2);
    $y = $padT + $innerH - (($point['total'] / $maxTotal) * $innerH);
    $points[] = ['x' => $x, 'y' => $y, 'label' => $point['label'], 'total' => $point['total']];
    $linePoints[] = round($x, 1) . ',' . round($y, 1);
}
$line = implode(' ', $linePoints);
$area = $line;
if ($points !== []) {
    $last = end($points);
    $first = $points[0];
    $area = $line . ' ' . round($last['x'], 1) . ',' . ($padT + $innerH) . ' ' . round($first['x'], 1) . ',' . ($padT + $innerH);
}

$taskLabels = [
    'pending' => 'Pendientes',
    'in_progress' => 'En progreso',
    'review' => 'En revisión',
    'blocked' => 'Bloqueadas',
    'completed' => 'Completadas',
    'cancelled' => 'Canceladas',
];
$taskTotal = 0;
foreach ($tasksByStatus as $count) {
    $taskTotal += (int) $count;
}
$taskTotal = max(1, $taskTotal);

$typeLabels = $projectTypes ?? [];
?>
<section class="kpi-grid">
    <article class="kpi">
        <div class="kpi-top">
            <div class="kpi-icon"><?= icon('folder') ?></div>
            <span class="badge badge-info"><?= e((string) ($counts['projects_active'] ?? 0)) ?> activos</span>
        </div>
        <div class="kpi-label">Proyectos</div>
        <div class="kpi-value"><?= e((string) ($counts['projects'] ?? 0)) ?></div>
        <div class="kpi-foot"><strong><?= e((string) ($counts['tasks_pending'] ?? 0)) ?></strong> tareas abiertas</div>
    </article>

    <article class="kpi">
        <div class="kpi-top">
            <div class="kpi-icon cyan"><?= icon('sparkles') ?></div>
            <span class="badge badge-success"><?= e((string) ($counts['agents_active'] ?? 0)) ?> activos</span>
        </div>
        <div class="kpi-label">Agentes IA</div>
        <div class="kpi-value"><?= e((string) ($counts['agents'] ?? 0)) ?></div>
        <div class="kpi-foot"><strong><?= e((string) ($counts['teams'] ?? 0)) ?></strong> equipos configurados</div>
    </article>

    <article class="kpi">
        <div class="kpi-top">
            <div class="kpi-icon green"><?= icon('github') ?></div>
            <span class="badge badge-muted"><?= e((string) ($counts['commands'] ?? 0)) ?> comandos</span>
        </div>
        <div class="kpi-label">Recursos OpenCode</div>
        <div class="kpi-value"><?= e((string) (($counts['repositories'] ?? 0) + ($counts['skills'] ?? 0) + ($counts['commands'] ?? 0))) ?></div>
        <div class="kpi-foot"><strong><?= e((string) ($counts['repositories'] ?? 0)) ?></strong> repos · <strong><?= e((string) ($counts['skills'] ?? 0)) ?></strong> skills</div>
    </article>

    <article class="kpi">
        <div class="kpi-top">
            <div class="kpi-icon amber"><?= icon('activity') ?></div>
            <span class="badge <?= ((int) ($counts['errors'] ?? 0)) > 0 ? 'badge-danger' : 'badge-success' ?>">
                <?= ((int) ($counts['errors'] ?? 0)) > 0 ? e((string) $counts['errors']) . ' errores' : 'Sin errores' ?>
            </span>
        </div>
        <div class="kpi-label">Monitor</div>
        <div class="kpi-value"><?= e((string) ($counts['tasks_completed'] ?? 0)) ?></div>
        <div class="kpi-foot">tareas completadas · <strong><?= e((string) ($counts['mcp_servers'] ?? 0)) ?></strong> MCP</div>
    </article>
</section>

<div class="section-grid grid-2-1" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Actividad de ejecuciones</h2>
                <p>Últimos 7 días. Los datos provienen de la tabla <span class="mono">executions</span>.</p>
            </div>
            <span class="chip"><?= icon('activity', 'icon icon-sm') ?> <?= e((string) array_sum(array_column($series, 'total'))) ?> ejecuciones</span>
        </div>
        <div class="card-body">
            <?php if (array_sum(array_column($series, 'total')) === 0): ?>
                <div class="empty" style="padding:28px 10px 10px">
                    <div class="empty-icon"><?= icon('activity') ?></div>
                    <h3>Sin ejecuciones registradas</h3>
                    <p>Las ejecuciones aparecerán aquí cuando los agentes o automatizaciones registren actividad real.</p>
                </div>
            <?php endif; ?>
            <div class="chart-wrap" style="<?= array_sum(array_column($series, 'total')) === 0 ? 'opacity:.45' : '' ?>">
                <svg class="chart-svg" viewBox="0 0 <?= $chartW ?> <?= $chartH ?>" role="img" aria-label="Gráfica de ejecuciones de los últimos 7 días">
                    <defs>
                        <linearGradient id="chartArea" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#6d5efc" stop-opacity="0.38"/>
                            <stop offset="100%" stop-color="#6d5efc" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <?php for ($g = 0; $g <= 4; $g++): ?>
                        <?php $gy = $padT + ($innerH * $g / 4); ?>
                        <line class="grid-line" x1="<?= $padL ?>" y1="<?= round($gy, 1) ?>" x2="<?= $chartW - $padR ?>" y2="<?= round($gy, 1) ?>"></line>
                        <text x="4" y="<?= round($gy + 4, 1) ?>" fill="var(--muted)" font-size="10"><?= (int) round($maxTotal - ($maxTotal * $g / 4)) ?></text>
                    <?php endfor; ?>
                    <?php if ($area !== ''): ?><polygon class="area" points="<?= e($area) ?>"></polygon><?php endif; ?>
                    <?php if ($line !== ''): ?><polyline class="line" points="<?= e($line) ?>"></polyline><?php endif; ?>
                    <?php foreach ($points as $p): ?>
                        <circle class="dot" cx="<?= round($p['x'], 1) ?>" cy="<?= round($p['y'], 1) ?>" r="3.5">
                            <title><?= e($p['label']) ?>: <?= e((string) $p['total']) ?> ejecuciones</title>
                        </circle>
                    <?php endforeach; ?>
                </svg>
                <div class="chart-labels">
                    <?php foreach ($series as $point): ?>
                        <span><?= e($point['label']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Estado del sistema</h2>
                <p>Comprobaciones reales del entorno.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('system') ?>">Ver sistema</a>
        </div>
        <div class="card-body">
            <div class="health-list">
                <?php foreach (($health ?? []) as $item): ?>
                    <div class="health-item <?= $item['ok'] ? 'ok' : 'bad' ?>">
                        <?= icon($item['ok'] ? 'check-circle' : 'alert') ?>
                        <span><?= e($item['label']) ?></span>
                        <span class="detail" title="<?= e($item['detail']) ?>"><?= e($item['detail']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="divider"></div>
            <div class="kv">
                <dt>Notificaciones sin leer</dt>
                <dd><?= e((string) ($counts['unread'] ?? 0)) ?></dd>
                <dt>Servidores MCP</dt>
                <dd><?= e((string) ($counts['mcp_servers'] ?? 0)) ?></dd>
                <dt>Comandos</dt>
                <dd><?= e((string) ($counts['commands'] ?? 0)) ?></dd>
            </div>
        </div>
    </article>
</div>

<div class="section-grid grid-2" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Distribución de tareas</h2>
                <p>Conteo real por estado en la tabla <span class="mono">tasks</span>.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if (($tasksByStatus ?? []) === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>No hay tareas registradas todavía.</p>
                </div>
            <?php else: ?>
                <div class="bar-list">
                    <?php
                    $taskColors = ['pending' => '', 'in_progress' => 'violet', 'review' => 'amber', 'blocked' => 'red', 'completed' => 'green', 'cancelled' => ''];
                    foreach ($taskLabels as $key => $label):
                        $value = (int) ($tasksByStatus[$key] ?? 0);
                        $pct = $taskTotal > 0 ? ($value / $taskTotal) * 100 : 0;
                    ?>
                        <div class="bar-row">
                            <div class="bar-row-head">
                                <span><?= e($label) ?></span>
                                <span class="muted"><?= $value ?></span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill <?= e($taskColors[$key] ?? '') ?>" style="width:<?= max($value > 0 ? 3 : 0, $pct) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Proyectos por tipo</h2>
                <p>Tipos de proyecto más usados.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('projects') ?>">Ver proyectos</a>
        </div>
        <div class="card-body">
            <?php if (($projectTypes ?? []) === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>Aún no hay proyectos registrados.</p>
                    <?php if (can('projects.create')): ?>
                        <a class="btn btn-secondary btn-sm" href="<?= url('projects/create') ?>">Crear proyecto</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php $typeTotal = max(1, array_sum(array_column($projectTypes, 'total'))); ?>
                <div class="bar-list">
                    <?php foreach ($projectTypes as $row): ?>
                        <?php
                        $label = \App\Controllers\ProjectController::types()[$row['project_type']] ?? $row['project_type'];
                        $pct = ((int) $row['total'] / $typeTotal) * 100;
                        ?>
                        <div class="bar-row">
                            <div class="bar-row-head">
                                <span><?= e($label) ?></span>
                                <span class="muted"><?= e((string) $row['total']) ?></span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width:<?= max(3, $pct) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>

<div class="section-grid grid-2-1" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Proyectos recientes</h2>
                <p>Últimos proyectos actualizados.</p>
            </div>
            <?php if (can('projects.create')): ?>
                <a class="btn btn-primary btn-sm" href="<?= url('projects/create') ?>"><?= icon('plus', 'icon icon-sm') ?> Nuevo</a>
            <?php endif; ?>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if (($recentProjects ?? []) === []): ?>
                <div class="empty">
                    <div class="empty-icon"><?= icon('folder') ?></div>
                    <h3>No hay proyectos</h3>
                    <p>Crea el primer proyecto para comenzar a organizar agentes, tareas y documentación.</p>
                    <?php if (can('projects.create')): ?>
                        <a class="btn btn-primary" href="<?= url('projects/create') ?>">Crear proyecto</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Proyecto</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Actualizado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentProjects as $project): ?>
                                <tr>
                                    <td>
                                        <div class="table-title">
                                            <a href="<?= url('projects/' . (int) $project['id']) ?>"><?= e($project['name']) ?></a>
                                        </div>
                                        <div class="table-sub"><?= e(str_limit((string) ($project['description'] ?? 'Sin descripción'), 70)) ?></div>
                                    </td>
                                    <td><span class="muted"><?= e(\App\Controllers\ProjectController::types()[$project['project_type']] ?? $project['project_type']) ?></span></td>
                                    <td><?= badge($project['status']) ?></td>
                                    <td class="muted nowrap"><?= e(time_ago($project['updated_at'])) ?></td>
                                    <td class="table-actions">
                                        <a class="icon-btn" href="<?= url('projects/' . (int) $project['id']) ?>" aria-label="Ver proyecto"><?= icon('eye', 'icon icon-sm') ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Actividad reciente</h2>
                <p>Auditoría real de acciones en la plataforma.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('monitor') ?>">Ver monitor</a>
        </div>
        <div class="card-body">
            <?php if (($recentActivity ?? []) === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>Aún no hay actividad registrada.</p>
                </div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($recentActivity as $item): ?>
                        <div class="activity-item">
                            <span class="activity-dot"></span>
                            <div class="activity-text">
                                <div><strong><?= e($item['user_name'] ?? 'Sistema') ?></strong> · <?= e($item['description'] ?: $item['action']) ?></div>
                                <div class="meta"><?= e($item['action']) ?> · <?= e(time_ago($item['created_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>

<div class="section-grid grid-2" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Ejecuciones recientes</h2>
                <p>Últimas ejecuciones registradas por agentes.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if (($recentExecutions ?? []) === []): ?>
                <div class="empty" style="padding:18px 0">
                    <div class="empty-icon"><?= icon('terminal') ?></div>
                    <h3>Sin ejecuciones</h3>
                    <p>No hay ejecuciones reales registradas. Esta sección no muestra datos simulados.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Agente</th>
                                <th>Proyecto</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentExecutions as $execution): ?>
                                <tr>
                                    <td><?= e($execution['agent_name'] ?? '—') ?></td>
                                    <td><?= e($execution['project_name'] ?? '—') ?></td>
                                    <td><?= badge($execution['status']) ?></td>
                                    <td class="muted nowrap"><?= e(time_ago($execution['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Notificaciones</h2>
                <p>Pendientes para tu cuenta.</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= url('notifications') ?>">Abrir</a>
        </div>
        <div class="card-body">
            <?php if (($notifications ?? []) === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>No tienes notificaciones pendientes.</p>
                </div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="activity-item">
                            <span class="activity-dot" style="background:var(--primary-2); box-shadow:0 0 0 4px rgba(34,211,238,.12)"></span>
                            <div class="activity-text">
                                <div><strong><?= e($notification['title']) ?></strong></div>
                                <div class="meta"><?= e(str_limit((string) ($notification['message'] ?? ''), 110)) ?> · <?= e(time_ago($notification['created_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
