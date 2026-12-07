<?php
$items = flashes();
if ($items === []) {
    return;
}
$icons = [
    'success' => 'check-circle',
    'danger' => 'x-circle',
    'warning' => 'alert',
    'info' => 'activity',
];
?>
<div class="alerts" aria-live="polite">
    <?php foreach ($items as $item): ?>
        <?php $type = in_array($item['type'], ['success', 'danger', 'warning', 'info'], true) ? $item['type'] : 'info'; ?>
        <div class="alert alert-<?= e($type) ?>" data-autohide>
            <?= icon($icons[$type] ?? 'circle') ?>
            <div><?= e($item['message']) ?></div>
            <button type="button" class="alert-close" data-dismiss aria-label="Cerrar"><?= icon('x', 'icon icon-sm') ?></button>
        </div>
    <?php endforeach; ?>
</div>
