<?php
$repo = $repo ?? [];
$analyses = $analyses ?? [];
$meta = $meta ?? [];
$languages = json_decode((string)($repo['languages'] ?? ''), true);
$topics = json_decode((string)($repo['topics'] ?? ''), true);
$readme = (string)($meta['readme_excerpt'] ?? '');
?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Ficha del repositorio</h2>
                <p>Datos sincronizados desde GitHub API (cuando se ejecuta sync).</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?= badge($repo['status'] ?? '') ?>
                <?= badge($repo['compatibility'] ?? 'unassessed') ?>
            </div>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div class="detail-item"><div class="label">Repositorio</div><div class="value"><a href="<?= e($repo['html_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($repo['full_name']) ?> <?= icon('external','icon icon-sm') ?></a></div></div>
                <div class="detail-item"><div class="label">Licencia</div><div class="value"><?= e($repo['license'] ?: 'No detectada / revisar') ?></div></div>
                <div class="detail-item"><div class="label">Lenguaje principal</div><div class="value"><?= e($repo['language'] ?: '—') ?></div></div>
                <div class="detail-item"><div class="label">Rama por defecto</div><div class="value mono tiny"><?= e($repo['default_branch'] ?: '—') ?></div></div>
                <div class="detail-item"><div class="label">Estrellas / Forks / Issues</div><div class="value"><?= e((string)$repo['stars']) ?> / <?= e((string)$repo['forks']) ?> / <?= e((string)$repo['open_issues']) ?></div></div>
                <div class="detail-item"><div class="label">Última sincronización</div><div class="value"><?= e($repo['last_synced_at'] ? format_datetime($repo['last_synced_at']) : 'Nunca') ?></div></div>
                <div class="detail-item" style="grid-column:1/-1"><div class="label">Descripción</div><div class="value"><?= e($repo['description'] ?: '—') ?></div></div>
            </div>

            <div class="divider"></div>
            <div class="detail-item" style="padding:0;border:0;background:transparent">
                <div class="label">Lenguajes</div>
                <div class="chip-row" style="margin-top:8px">
                    <?php if (is_array($languages) && $languages !== []): foreach ($languages as $lang=>$bytes): ?>
                        <span class="chip"><?= e((string)$lang) ?> (<?= e(number_format((int)$bytes)) ?> bytes)</span>
                    <?php endforeach; else: ?><span class="muted">Sin datos. Ejecuta sincronización.</span><?php endif; ?>
                </div>
            </div>
            <div class="divider"></div>
            <div class="detail-item" style="padding:0;border:0;background:transparent">
                <div class="label">Topics</div>
                <div class="chip-row" style="margin-top:8px">
                    <?php if (is_array($topics) && $topics !== []): foreach ($topics as $t): ?>
                        <span class="chip"><?= e((string)$t) ?></span>
                    <?php endforeach; else: ?><span class="muted">Sin topics.</span><?php endif; ?>
                </div>
            </div>

            <?php if ($readme !== ''): ?>
                <div class="divider"></div>
                <div class="label">README (extracto)</div>
                <pre class="code-block" style="margin-top:10px;max-height:340px"><?= e($readme) ?></pre>
            <?php endif; ?>

            <?php if (can('repositories.manage')): ?>
                <div class="divider"></div>
                <form action="<?= url('repositories/' . (int)$repo['id'] . '/sync') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm"><?= icon('refresh','icon icon-sm') ?> Sincronizar con GitHub</button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <article class="card">
        <div class="card-head"><div><h2>Análisis de compatibilidad</h2><p>Clasificación manual asistida por datos reales.</p></div></div>
        <div class="card-body">
            <?php if (can('repositories.manage')): ?>
            <form action="<?= url('repositories/' . (int)$repo['id'] . '/analysis') ?>" method="post" data-loading>
                <?= csrf_field() ?>
                <div class="field"><label>Categoría</label><input class="input" name="category" value="<?= e((string)($repo['category'] ?? '')) ?>"></div>
                <div class="field"><label>Compatibilidad</label>
                    <select class="select" name="compatibility">
                        <?php foreach (['unassessed'=>'Sin evaluar','direct'=>'Compatible directo','easy'=>'Adaptación sencilla','intermediate'=>'Adaptación intermedia','complex'=>'Adaptación compleja','not_recommended'=>'No recomendable'] as $v=>$l): ?>
                            <option value="<?= $v ?>" <?= ($repo['compatibility']??'')===$v?'selected':'' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label>Puntuación (0-100)</label><input class="input" type="number" min="0" max="100" name="compatibility_score" value="<?= e((string)($repo['compatibility_score'] ?? '')) ?>"></div>
                <div class="field"><label>Riesgo</label>
                    <select class="select" name="risk_level"><?php foreach (['unknown'=>'Desconocido','low'=>'Bajo','medium'=>'Medio','high'=>'Alto'] as $v=>$l): ?><option value="<?= $v ?>" <?= ($repo['risk_level']??'')===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select>
                </div>
                <div class="field"><label>Estado</label>
                    <select class="select" name="status"><?php foreach (['registered'=>'Registrado','analyzed'=>'Analizado','imported'=>'Importado','rejected'=>'Rechazado'] as $v=>$l): ?><option value="<?= $v ?>" <?= ($repo['status']??'')===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select>
                </div>
                <div class="field"><label>Funcionalidades reutilizables</label><textarea class="textarea" name="reusable_features" rows="4"><?= e((string)($repo['reusable_features'] ?? '')) ?></textarea></div>
                <div class="field"><label>Pasos de adaptación</label><textarea class="textarea" name="adaptation_steps" rows="4"><?= e((string)($repo['adaptation_steps'] ?? '')) ?></textarea></div>
                <div class="field"><label>Resumen de análisis</label><textarea class="textarea" name="analysis_summary" rows="3" placeholder="Evidencia y conclusión..."></textarea></div>
                <button type="submit" class="btn btn-primary">Guardar análisis</button>
            </form>
            <?php else: ?>
                <p class="muted">No tienes permiso para editar el análisis.</p>
            <?php endif; ?>
        </div>
    </article>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-head"><div><h2>Historial de análisis/sync</h2><p>Registros reales.</p></div></div>
    <div class="card-body" style="padding-top:12px;">
        <?php if ($analyses === []): ?><p class="muted">Sin análisis registrados.</p>
        <?php else: ?>
            <div class="table-wrap"><table class="data">
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Estado</th><th>Resumen</th><th>Por</th></tr></thead>
                <tbody>
                <?php foreach ($analyses as $a): ?>
                    <tr>
                        <td class="muted nowrap"><?= e(format_datetime($a['created_at'])) ?></td>
                        <td class="mono tiny"><?= e($a['analysis_type']) ?></td>
                        <td><?= badge($a['status']) ?></td>
                        <td><?= e(str_limit((string)($a['summary'] ?? ''), 160)) ?></td>
                        <td class="muted"><?= e($a['user_name'] ?? 'Sistema') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>
