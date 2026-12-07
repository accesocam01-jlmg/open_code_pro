<?php
$project = $project ?? [];
$agents = $agents ?? [];
$tasks = $tasks ?? [];
$taskCounts = $taskCounts ?? [];
$activity = $activity ?? [];
$types = $types ?? [];
$statuses = $statuses ?? [];
$countsMap = ['pending'=>0,'in_progress'=>0,'done'=>0,'blocked'=>0,'cancelled'=>0];
if (isset($taskCounts['total']) || isset($taskCounts['pending'])) {
    foreach (['pending','in_progress','done','blocked','cancelled'] as $k) $countsMap[$k] = (int)($taskCounts[$k] ?? 0);
} else {
    foreach ($taskCounts as $row) {
        if (is_array($row) && isset($row['status'])) $countsMap[$row['status']] = (int) ($row['total'] ?? 0);
    }
}
$taskCounts = array_merge(['total'=>array_sum($countsMap)], $countsMap, is_array($taskCounts)?$taskCounts:[]);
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

            <?php if (can('projects.edit')): ?>
                <div class="divider"></div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
                    <form action="<?= url('projects/' . (int) $project['id'] . '/generate') ?>" method="post" data-confirm="Se creará la estructura base en la ruta local del proyecto (solo si la carpeta no existe o está vacía). ¿Continuar?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-sm"><?= icon('folder', 'icon icon-sm') ?> Generar estructura</button>
                    </form>
                    <span class="muted tiny">Usa la ruta local definida. No sobrescribe proyectos existentes no vacíos.</span>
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
                <h2>Agentes y skills asignados</h2>
                <p>Vinculación real proyecto ↔ agentes ↔ skills.</p>
            </div>
        </div>
        <div class="card-body">
            <h3 style="font-size:13px;margin-bottom:8px">Agentes</h3>
            <?php if ($agents === []): ?><p class="muted">No hay agentes asignados.</p>
            <?php else: ?><div class="chip-row" style="margin-bottom:14px"><?php foreach ($agents as $agent): ?><a class="chip" href="<?= url('agents/' . (int) $agent['id']) ?>"><?= e($agent['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
            <h3 style="font-size:13px;margin:10px 0 8px">Skills</h3>
            <?php $projectSkills = $projectSkills ?? []; if ($projectSkills === []): ?><p class="muted">No hay skills asignadas.</p>
            <?php else: ?><div class="chip-row"><?php foreach ($projectSkills as $s): ?><a class="chip" href="<?= url('skills/' . (int) $s['id']) ?>"><?= e($s['name']) ?></a><?php endforeach; ?></div><?php endif; ?>

            <?php if (can('projects.edit')): ?>
            <div class="divider"></div>
            <form action="<?= url('projects/' . (int)$project['id'] . '/assign') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field"><label>Agentes</label>
                        <div style="max-height:180px;overflow:auto;padding:10px;border:1px solid var(--border);border-radius:11px;background:var(--surface-2);">
                            <?php foreach (($allAgents ?? []) as $a): $aid=(int)$a['id']; ?>
                                <label class="checkbox"><input type="checkbox" name="agent_ids[]" value="<?= $aid ?>" <?= in_array($aid, $selectedAgents ?? [], true)?'checked':'' ?>><span><?= e($a['name']) ?> <span class="muted tiny">(<?= e($a['specialty']?:'') ?>)</span></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field"><label>Skills</label>
                        <div style="max-height:180px;overflow:auto;padding:10px;border:1px solid var(--border);border-radius:11px;background:var(--surface-2);">
                            <?php foreach (($allSkills ?? []) as $sk): $sid=(int)$sk['id']; ?>
                                <label class="checkbox"><input type="checkbox" name="skill_ids[]" value="<?= $sid ?>" <?= in_array($sid, $selectedSkills ?? [], true)?'checked':'' ?>><span><?= e($sk['name']) ?> <span class="muted tiny">(<?= e($sk['category']?:'') ?>)</span></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div style="margin-top:12px"><button class="btn btn-primary btn-sm" type="submit">Guardar asignaciones</button></div>
            </form>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Tareas del proyecto</h2>
                <p><?= e((string)($taskCounts['total'] ?? 0)) ?> total · <?= e((string)($taskCounts['pending'] ?? 0)) ?> pendientes · <?= e((string)($taskCounts['in_progress'] ?? 0)) ?> en curso · <?= e((string)($taskCounts['done'] ?? 0)) ?> completadas.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if ($tasks === []): ?>
                <p class="muted">No hay tareas registradas para este proyecto.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Tarea</th><th>Agente</th><th>Prioridad</th><th>Estado</th><?php if(can('projects.edit')): ?><th></th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <tr>
                                    <td>
                                        <div class="table-title"><?= e($task['title']) ?></div>
                                        <div class="table-sub"><?= e(str_limit((string) ($task['description'] ?? ''), 70)) ?><?= !empty($task['due_date']) ? ' · vence '.e($task['due_date']) : '' ?></div>
                                    </td>
                                    <td class="muted"><?= e($task['agent_name'] ?? 'Sin asignar') ?></td>
                                    <td><?= badge($task['priority']) ?></td>
                                    <td><?= badge($task['status']) ?></td>
                                    <?php if(can('projects.edit')): ?>
                                    <td class="table-actions">
                                        <form action="<?= url('projects/'.(int)$project['id'].'/tasks/'.(int)$task['id']) ?>" method="post" style="display:inline-flex;gap:6px;align-items:center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="title" value="<?= e($task['title']) ?>">
                                            <select class="select" name="status" style="width:auto;padding:4px 8px;font-size:12px">
                                                <?php foreach(['pending'=>'Pendiente','in_progress'=>'En curso','blocked'=>'Bloqueada','done'=>'Hecha','cancelled'=>'Cancelada'] as $v=>$l): ?>
                                                    <option value="<?= $v ?>" <?= $task['status']===$v?'selected':'' ?>><?= $l ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-secondary btn-sm" type="submit">Guardar</button>
                                        </form>
                                        <form action="<?= url('projects/'.(int)$project['id'].'/tasks/'.(int)$task['id'].'/delete') ?>" method="post" style="display:inline" data-confirm="¿Eliminar tarea?">
                                            <?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Eliminar"><?= icon('trash','icon icon-sm') ?></button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if(can('projects.edit')): ?>
            <div class="divider"></div>
            <h3 style="font-size:13px;margin-bottom:10px">Nueva tarea</h3>
            <form action="<?= url('projects/'.(int)$project['id'].'/tasks') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field"><label>Título <span class="req">*</span></label><input class="input" name="title" required maxlength="180"></div>
                    <div class="field"><label>Agente asignado</label><select class="select" name="assigned_agent_id"><option value="">Sin asignar</option><?php foreach(($allAgents??[]) as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label>Prioridad</label><select class="select" name="priority"><?php foreach(['low'=>'Baja','medium'=>'Media','high'=>'Alta','critical'=>'Crítica'] as $v=>$l): ?><option value="<?= $v ?>" <?= $v==='medium'?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label>Estado</label><select class="select" name="status"><?php foreach(['pending'=>'Pendiente','in_progress'=>'En curso','blocked'=>'Bloqueada','done'=>'Hecha'] as $v=>$l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label>Fecha límite</label><input class="input" type="date" name="due_date"></div>
                    <div class="field full"><label>Descripción</label><textarea class="textarea" name="description" rows="2"></textarea></div>
                </div>
                <div style="margin-top:10px"><button class="btn btn-primary btn-sm" type="submit">Agregar tarea</button></div>
            </form>
            <?php endif; ?>
        </div>
    </article>
</div>
