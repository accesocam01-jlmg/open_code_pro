<?php
$checks = $checks ?? [];
$migrations = $migrations ?? [];
$tableCount = $tableCount ?? 0;
$foreignKeys = $foreignKeys ?? 0;
$okCount = count(array_filter($checks, static fn ($c) => !empty($c['ok'])));
?>
<section class="kpi-grid" style="margin-bottom:18px;">
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon green"><?= icon('check') ?></div></div><div class="kpi-label">Checks aprobados</div><div class="kpi-value"><?= e((string) $okCount) ?>/<?= e((string) count($checks)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon"><?= icon('database') ?></div></div><div class="kpi-label">Tablas detectadas</div><div class="kpi-value"><?= e((string) $tableCount) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon cyan"><?= icon('network') ?></div></div><div class="kpi-label">Llaves foráneas</div><div class="kpi-value"><?= e((string) $foreignKeys) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon amber"><?= icon('clock') ?></div></div><div class="kpi-label">Migraciones</div><div class="kpi-value"><?= e((string) count($migrations)) ?></div></article>
</section>

<div class="section-grid grid-2">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Verificaciones</h2>
                <p>Resultado real de comprobaciones del entorno y del esquema.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="health-list">
                <?php foreach ($checks as $check): ?>
                    <div class="health-item <?= $check['ok'] ? 'ok' : 'bad' ?>">
                        <?= icon($check['ok'] ? 'check-circle' : 'alert') ?>
                        <span><?= e($check['label']) ?></span>
                        <span class="detail" title="<?= e($check['detail']) ?>"><?= e($check['detail']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Migraciones</h2>
                <p>Estado del esquema aplicado.</p>
            </div>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <?php if ($migrations === []): ?>
                <p class="muted">No se encontraron migraciones aplicadas.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Migración</th><th>Aplicada</th></tr></thead>
                        <tbody>
                            <?php foreach ($migrations as $m): ?>
                                <tr>
                                    <td class="mono tiny"><?= e($m['migration']) ?></td>
                                    <td class="muted nowrap"><?= e(format_datetime($m['applied_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
