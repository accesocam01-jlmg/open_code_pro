<?php
$agent = $agent ?? [];
$skills = $skills ?? [];
$teams = $teams ?? [];
$projects = $projects ?? [];
$history = $history ?? [];
$tools = json_decode((string) ($agent['tools'] ?? ''), true);
$permissions = json_decode((string) ($agent['permissions'] ?? ''), true);
?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Perfil del agente</h2>
                <p>Configuración registrada y exportable a OpenCode.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?= badge($agent['status'] ?? '') ?>
                <?php if (can('agents.manage')): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= url('agents/' . (int) $agent['id'] . '/edit') ?>"><?= icon('edit', 'icon icon-sm') ?> Editar</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item"><div class="label">Especialidad</div><div class="value"><?= e($agent['specialty'] ?: '—') ?></div></div>
                <div class="detail-item"><div class="label">Modo</div><div class="value"><span class="chip mono"><?= e($agent['mode']) ?></span></div></div>
                <div class="detail-item"><div class="label">Modelo</div><div class="value"><?= e($agent['model_name'] ? ($agent['model_name'] . ' (' . $agent['model_provider'] . '/' . $agent['model_code'] . ')') : 'Sin asignar') ?></div></div>
                <div class="detail-item"><div class="label">Origen</div><div class="value"><?= e($agent['source'] ?? 'custom') ?></div></div>
                <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($agent['description'] ?: '—') ?></div></div>
                <div class="detail-item" style="grid-column:1/-1"><div class="label">Archivo OpenCode</div><div class="value mono tiny"><?= e($agent['config_path'] ?: 'No generado todavía') ?></div></div>
            </div>

            <div class="divider"></div>
            <div class="detail-item" style="padding:0;border:0;background:transparent">
                <div class="label">Instrucciones (system prompt)</div>
                <pre class="code-block" style="margin-top:10px;max-height:420px"><?= e((string) ($agent['system_prompt'] ?? '')) ?: '—' ?></pre>
            </div>

            <div class="divider"></div>
            <div class="section-grid grid-2">
                <div>
                    <div class="label" style="margin-bottom:8px">Herramientas (JSON)</div>
                    <pre class="code-block" style="max-height:220px"><?= e($tools ? (json_encode($tools, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') : '—') ?></pre>
                </div>
                <div>
                    <div class="label" style="margin-bottom:8px">Permisos (JSON)</div>
                    <pre class="code-block" style="max-height:220px"><?= e($permissions ? (json_encode($permissions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') : '—') ?></pre>
                </div>
            </div>

            <?php if (can('agents.manage')): ?>
                <div class="divider"></div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                    <form action="<?= url('agents/' . (int) $agent['id'] . '/generate') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-sm"><?= icon('download', 'icon icon-sm') ?> Generar archivo OpenCode</button>
                    </form>
                    <form action="<?= url('agents/' . (int) $agent['id'] . '/delete') ?>" method="post" data-confirm="¿Eliminar este agente? Esta acción no se puede deshacer.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 'icon icon-sm') ?> Eliminar</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </article>

    <div class="section-grid" style="gap:18px">
        <article class="card">
            <div class="card-head"><div><h2>Skills asociadas</h2><p>Capacidades vinculadas.</p></div></div>
            <div class="card-body">
                <?php if ($skills === []): ?><p class="muted">Sin skills asociadas.</p>
                <?php else: ?>
                    <div class="chip-row">
                        <?php foreach ($skills as $s): ?>
                            <a class="chip" href="<?= url('skills/' . (int) $s['id']) ?>"><?= e($s['name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <div class="card-head"><div><h2>Equipos</h2><p>Equipos donde participa.</p></div></div>
            <div class="card-body">
                <?php if ($teams === []): ?><p class="muted">No pertenece a ningún equipo.</p>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($teams as $t): ?>
                            <div class="activity-item">
                                <span class="activity-dot"></span>
                                <div class="activity-text">
                                    <div><strong><a href="<?= url('teams/' . (int) $t['id']) ?>"><?= e($t['name']) ?></a></strong></div>
                                    <div class="meta"><?= e($t['role_in_team'] ?: 'Miembro') ?> · <?= badge($t['status']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="card">
            <div class="card-head"><div><h2>Historial</h2><p>Cambios de auditoría.</p></div></div>
            <div class="card-body">
                <?php if ($history === []): ?><p class="muted">Sin eventos.</p>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($history as $h): ?>
                            <div class="activity-item">
                                <span class="activity-dot"></span>
                                <div class="activity-text">
                                    <div><strong><?= e($h['user_name'] ?? 'Sistema') ?></strong> · <?= e($h['description'] ?: $h['action']) ?></div>
                                    <div class="meta"><?= e(time_ago($h['created_at'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>
