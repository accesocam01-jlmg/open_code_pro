<?php
$phase = $phase ?? 'Próxima fase';
$iconName = $iconName ?? 'circle';
$description = $description ?? '';
$count = $count ?? null;
$countLabel = $countLabel ?? 'registros';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2><?= e($pageTitle ?? 'Módulo') ?></h2>
            <p><?= e($pageSubtitle ?? '') ?></p>
        </div>
        <span class="chip"><?= icon($iconName, 'icon icon-sm') ?> <?= e($phase) ?></span>
    </div>
    <div class="card-body">
        <div class="empty">
            <div class="empty-icon"><?= icon($iconName) ?></div>
            <h3>Módulo planificado</h3>
            <p><?= e($description) ?></p>
            <?php if ($count !== null): ?>
                <div style="margin-top:14px"><span class="badge badge-info"><?= e((string) $count) ?> <?= e($countLabel) ?></span></div>
            <?php endif; ?>
        </div>
    </div>
</div>
