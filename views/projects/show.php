<?php
$project = $project ?? [];
$agents = $agents ?? [];
$tasks = $tasks ?? [];
$taskCounts = $taskCounts ?? [];
$activity = $activity ?? [];
$types = $types ?? [];
$statuses = $statuses ?? [];
$countsMap = [];
foreach ($taskCounts as $row) {
    $countsMap[$row['status']] = (int) $row['total'];
}
?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Información del proyecto</h2>
                <p>Contexto técnico y operativo.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?= badge($project['status'] ?? '') ?>
                <?php if (can('projects.edit')): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= url('projects/' . (int) $project['id'] . '/edit') ?>"><?= icon('edit', 'icon icon-sm') ?> Editar</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="label">Tipo</div>
                    <div class="value"><?= e($types[$project['project_type']] ?? $project['project_type']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Propietario</div>
                    <div class="value"><?= e($project['owner_name'] ?? '—') ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Framework</div>
                    <div class="value"><?= e($project['framework'] ?: '—') ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Base de datos</div>
                    <div class="value"><?= e($project['database_engine'] ?: '—') ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Repositorio</div>
                    <div class="value">
                        <?php if (!empty($project['git_repository'])): ?>
                            <a href="<?= e($project['git_repository']) ?>" target="_blank" rel="noopener noreferrer"><?= e(str_limit((string) $project['git_repository'], 56)) ?> <?= icon('external', 'icon icon-sm') ?></a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="label">Ruta local</div>
                    <div class="value mono" style="font-size:12px"><?= e($project['local_path'] ?: '—') ?></div>
                </div>
            </div>

            <?php if (!empty($project['description'])): ?>
                <div class="divider"></div>
                <div class="detail-item" style="background:transparent;border:0;padding:0">
                    <div class="label">Descripción</div>
                    <div class="value" style="white-space:pre-wrap"><?= e($project['description']) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($project['technologies'])): ?>
                <div class="divider"></div>
                <div class="detail-item" style="background:transparent;border:0;padding:0">
                    <div class="label">Tecnologías</div>
                    <div class="chip-row" style="margin-top:8px">
                        <?php foreach (array_filter(array_map('trim', explode(',', (string) $project['technologies']))) as $tech): ?>
                            <span class="chip"><?= e($tech) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($project['documentation'])): ?>
                <div class="divider"></div>
                <div class="detail-item" style="background:transparent;border:0;padding:0">
                    <div class="label">Documentación / notas</div>
                    <pre class="code-block" style="margin-top:10px"><?= e($project['documentation']) ?></pre>
                </div>
            <?php endif; ?>

            <?php if (can('projects.delete')): ?>
                <div class="divider"></div>
                <form action="<?= url('projects/' . (int) $project['id'] . '/delete') ?>" method="post" data-confirm="¿Eliminar este proyecto? Esta acción no se puede deshacer.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 'icon icon-sm') ?> Eliminar proyecto</button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <div class="section-grid" style="gap:18px;">
        <article class="card">
            <div class="card-head">
                <div>
                    <h2>Tareas</h2>
                    <p>Resumen por estado.</p>
                </div>
            </div>
            <div class="card-body">
                <?php if ($countsMap === []): ?>
                    <p class="muted">No hay tareas asociadas a este proyecto.</p>
                <?php else: ?>
                    <div class="bar-list">
                        <?php
                        $labels = ['pending' => 'Pendientes', 'in_progress' => 'En progreso', 'review' => 'En revisión', 'blocked' => 'Bloqueadas', 'completed' => 'Completadas', 'cancelled' => 'Canceladas'];
                        $total = max(1, array_sum($countsMap));
                        foreach ($labels as $key => $label):
                            $value = (int) ($countsMap[$key] ?? 0);
                        ?>
                            <div class="bar-row">
                                <div class="bar-row-head"><span><?= e($label) ?></span><span class="muted"><?= $value ?></span></div>
                                <div class="bar-track"><div class="bar-fill <?= $key === 'completed' ? 'green' : ($key === 'blocked' ? 'red' : '') ?>" style="width:<?= max($value > 0 ? 3 : 0, ($value / $total) * 100) ?>%"></div></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <div class="card-head">
                <div>
                    <h2>Actividad</h2>
                    <p>Eventos de auditoría del proyecto.</p>
                </div>
            </div>
            <div class="card-body">
                <?php if ($activity === []): ?>
                    <p class="muted">Sin actividad registrada.</p>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($activity as $item): ?>
                            <div class="activity-item">
                                <span class="activity-dot"></span>
                                <div class="activity-text">
                                    <div><strong><?= e($item['user_name'] ?? 'Sistema') ?></strong> · <?= e($item['description'] ?: $item['action']) ?></div>
                                    <div class="meta"><?= e(time_ago($item['created_at'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>

<div class="section-grid grid-2" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Agentes asignados</h2>
                <p>Agentes vinculados a este proyecto.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if ($agents === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>No hay agentes asignados todavía. La asignación se gestionará desde el módulo de agentes.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Agente</th><th>Especialidad</th><th>Rol en proyecto</th><th>Estado</th></tr></thead>
                        <tbody>
                            <?php foreach ($agents as $agent): ?>
                                <tr>
                                    <td><a href="<?= url('agents/' . (int) $agent['id']) ?>"><?= e($agent['name']) ?></a></td>
                                    <td class="muted"><?= e($agent['specialty'] ?? '—') ?></td>
                                    <td class="muted"><?= e($agent['role_in_project'] ?? '—') ?></td>
                                    <td><?= badge($agent['status']) ?></td>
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
                <h2>Tareas recientes</h2>
                <p>Últimas tareas del proyecto.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if ($tasks === []): ?>
                <div class="empty" style="padding:18px 0">
                    <p>No hay tareas registradas para este proyecto.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Tarea</th><th>Responsable</th><th>Prioridad</th><th>Estado</th></tr></thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <tr>
                                    <td>
                                        <div class="table-title"><?= e($task['title']) ?></div>
                                        <?php if (!empty($task['description'])): ?><div class="table-sub"><?= e(str_limit((string) $task['description'], 70)) ?></div><?php endif; ?>
                                    </td>
                                    <td class="muted"><?= e($task['assignee_name'] ?? 'Sin asignar') ?></td>
                                    <td><?= badge($task['priority']) ?></td>
                                    <td><?= badge($task['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
