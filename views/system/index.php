<?php
$extensions = $extensions ?? [];
$opencodeChecks = $opencodeChecks ?? [];
$tables = $tables ?? [];
$migrations = $migrations ?? [];
$diskFree = $diskFree ?? null;
$diskTotal = $diskTotal ?? null;
$diskPct = ($diskFree && $diskTotal) ? round((1 - ($diskFree / $diskTotal)) * 100, 1) : null;
$fmtBytes = static function ($bytes): string {
    if (!is_numeric($bytes) || $bytes <= 0) return '—';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    $v = (float) $bytes;
    while ($v >= 1024 && $i < count($units) - 1) { $v /= 1024; $i++; }
    return number_format($v, $i === 0 ? 0 : 1) . ' ' . $units[$i];
};
?>
<div class="section-grid grid-2">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Entorno PHP</h2>
                <p>Versión y extensiones requeridas.</p>
            </div>
            <span class="chip">PHP <?= e(PHP_VERSION) ?></span>
        </div>
        <div class="card-body">
            <div class="health-list">
                <?php foreach ($extensions as $name => $ok): ?>
                    <div class="health-item <?= $ok ? 'ok' : 'bad' ?>">
                        <?= icon($ok ? 'check-circle' : 'x-circle') ?>
                        <span class="mono"><?= e($name) ?></span>
                        <span class="detail"><?= $ok ? 'Cargada' : 'No disponible' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="divider"></div>
            <dl class="kv">
                <dt>SAPI</dt><dd class="mono"><?= e(PHP_SAPI) ?></dd>
                <dt>Servidor</dt><dd class="mono"><?= e(PHP_OS_FAMILY) ?></dd>
                <dt>Memoria límite</dt><dd class="mono"><?= e((string) ini_get('memory_limit')) ?></dd>
                <dt>Disco (almacenamiento)</dt>
                <dd><?= $diskPct !== null ? e($fmtBytes($diskFree) . ' libres de ' . $fmtBytes($diskTotal) . ' (' . $diskPct . '% usado)') : '—' ?></dd>
            </dl>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Integración OpenCode</h2>
                <p>Rutas y configuración detectadas.</p>
            </div>
            <?php if ($opencodeConfigValid === true): ?>
                <span class="badge badge-success">JSON válido</span>
            <?php elseif ($opencodeConfigValid === false): ?>
                <span class="badge badge-danger">JSON inválido</span>
            <?php else: ?>
                <span class="badge badge-muted">Sin config</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="health-list">
                <?php foreach ($opencodeChecks as $label => $ok): ?>
                    <div class="health-item <?= $ok ? 'ok' : 'bad' ?>">
                        <?= icon($ok ? 'check-circle' : 'alert') ?>
                        <span><?= e($label) ?></span>
                        <span class="detail"><?= $ok ? 'OK' : 'No encontrado' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="divider"></div>
            <dl class="kv">
                <dt>Config dir</dt><dd class="mono tiny"><?= e((string) config('opencode.config_dir')) ?></dd>
                <dt>Agents dir</dt><dd class="mono tiny"><?= e((string) config('opencode.agents_dir')) ?></dd>
                <dt>Commands dir</dt><dd class="mono tiny"><?= e((string) config('opencode.commands_dir')) ?></dd>
                <dt>Skills dir</dt><dd class="mono tiny"><?= e((string) config('opencode.skills_dir')) ?></dd>
            </dl>
        </div>
    </article>
</div>

<div class="section-grid grid-2" style="margin-top:18px;">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Base de datos</h2>
                <p>Tablas principales y conteos reales.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Tabla</th><th>Registros</th></tr></thead>
                    <tbody>
                        <?php foreach ($tables as $table => $count): ?>
                            <tr>
                                <td class="mono"><?= e($table) ?></td>
                                <td><?= $count === null ? '<span class="badge badge-danger">No existe</span>' : e((string) $count) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Migraciones aplicadas</h2>
                <p>Historial de esquema.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if ($migrations === []): ?>
                <p class="muted">No hay migraciones registradas o la tabla aún no existe.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Migración</th><th>Aplicada</th></tr></thead>
                        <tbody>
                            <?php foreach ($migrations as $migration): ?>
                                <tr>
                                    <td class="mono tiny"><?= e($migration['migration']) ?></td>
                                    <td class="muted nowrap"><?= e(format_datetime($migration['applied_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
