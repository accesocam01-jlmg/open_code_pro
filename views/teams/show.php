<?php $team = $team ?? []; $members = $members ?? []; $tasks = $tasks ?? []; $history = $history ?? []; ?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Equipo</h2>
                <p>Configuración y objetivo del equipo.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?= badge($team['status'] ?? '') ?>
                <?php if (can('teams.manage')): ?><a class="btn btn-secondary btn-sm" href="<?= url('teams/' . (int) $team['id'] . '/edit') ?>"><?= icon('edit','icon icon-sm') ?> Editar</a><?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item"><div class="label">Líder</div><div class="value"><?= e($team['leader_name'] ?? '—') ?></div></div>
                <div class="detail-item"><div class="label">Miembros</div><div class="value"><?= e((string) count($members)) ?></div></div>
                <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($team['description'] ?: '—') ?></div></div>
                <div class="detail-item" style="grid-column:1/-1"><div class="label">Objetivo</div><div class="value" style="white-space:pre-wrap"><?= e($team['objective'] ?: '—') ?></div></div>
            </div>

            <div class="divider"></div>
            <h3 style="font-size:14px;margin-bottom:10px">Miembros</h3>
            <?php if ($members === []): ?><p class="muted">Sin miembros asignados.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Agente</th><th>Rol en equipo</th><th>Modo</th><th>Config</th></tr></thead>
                        <tbody>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td>
                                    <div class="table-title"><a href="<?= url('agents/' . (int) $m['id']) ?>"><?= e($m['name']) ?></a></div>
                                    <div class="table-sub"><?= e($m['specialty'] ?? '') ?></div>
                                </td>
                                <td class="muted"><?= e($m['role_in_team'] ?: '—') ?></td>
                                <td><span class="chip mono"><?= e($m['mode']) ?></span></td>
                                <td><?= !empty($m['config_path']) ? '<span class="badge badge-success">Generado</span>' : '<span class="badge badge-muted">Pendiente</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (can('teams.manage')): ?>
                <div class="divider"></div>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <form action="<?= url('teams/' . (int) $team['id'] . '/generate') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-sm"><?= icon('download','icon icon-sm') ?> Generar archivos OpenCode</button>
                    </form>
                    <form action="<?= url('teams/' . (int) $team['id'] . '/delete') ?>" method="post" data-confirm="¿Eliminar este equipo?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash','icon icon-sm') ?> Eliminar</button>
                    </form>
                </div>
                <p class="help" style="margin-top:10px">La generación crea/actualiza <span class="mono">team-&lt;slug&gt;.md</span> y los <span class="mono">.md</span> de cada miembro en el directorio de agentes OpenCode. La coordinación se realiza por delegación a subagentes reales de OpenCode.</p>
            <?php endif; ?>
        </div>
    </article>

    <div class="section-grid" style="gap:18px">
        <article class="card">
            <div class="card-head"><div><h2>Tareas</h2><p>Tareas asociadas al equipo.</p></div></div>
            <div class="card-body">
                <?php if ($tasks === []): ?><p class="muted">No hay tareas registradas para este equipo.</p>
                <?php else: ?>
                    <div class="table-wrap"><table class="data"><thead><tr><th>Tarea</th><th>Estado</th></tr></thead><tbody>
                        <?php foreach ($tasks as $task): ?>
                            <tr><td><?= e($task['title']) ?></td><td><?= badge($task['status']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </article>
        <article class="card">
            <div class="card-head"><div><h2>Historial</h2><p>Auditoría del equipo.</p></div></div>
            <div class="card-body">
                <?php if ($history === []): ?><p class="muted">Sin eventos.</p>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($history as $h): ?>
                            <div class="activity-item"><span class="activity-dot"></span><div class="activity-text"><div><strong><?= e($h['user_name'] ?? 'Sistema') ?></strong> · <?= e($h['description'] ?: $h['action']) ?></div><div class="meta"><?= e(time_ago($h['created_at'])) ?></div></div></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>
