<?php
/** @var array $pager */
$pager = $pager ?? ['page' => 1, 'pages' => 1, 'total' => 0, 'from' => 0, 'to' => 0];
if (($pager['pages'] ?? 1) <= 1) {
    return;
}
$query = $_GET ?? [];
unset($query['r']);
$build = static function (int $page) use ($query): string {
    $query['page'] = $page;
    return '?' . http_build_query($query);
};
$current = (int) $pager['page'];
$pages = (int) $pager['pages'];
$start = max(1, $current - 2);
$end = min($pages, $current + 2);
?>
<nav class="pagination" aria-label="Paginación">
    <div class="pagination-info">Mostrando <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> de <?= (int) $pager['total'] ?></div>
    <div class="pagination-links">
        <a class="page-link <?= $current <= 1 ? 'is-disabled' : '' ?>" href="<?= e($build(max(1, $current - 1))) ?>" aria-label="Página anterior"><?= icon('chevron-left', 'icon icon-sm') ?></a>
        <?php if ($start > 1): ?>
            <a class="page-link" href="<?= e($build(1)) ?>">1</a>
            <?php if ($start > 2): ?><span class="muted tiny" style="padding:0 4px">…</span><?php endif; ?>
        <?php endif; ?>
        <?php for ($p = $start; $p <= $end; $p++): ?>
            <a class="page-link <?= $p === $current ? 'is-current' : '' ?>" href="<?= e($build($p)) ?>" <?= $p === $current ? 'aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($end < $pages): ?>
            <?php if ($end < $pages - 1): ?><span class="muted tiny" style="padding:0 4px">…</span><?php endif; ?>
            <a class="page-link" href="<?= e($build($pages)) ?>"><?= $pages ?></a>
        <?php endif; ?>
        <a class="page-link <?= $current >= $pages ? 'is-disabled' : '' ?>" href="<?= e($build(min($pages, $current + 1))) ?>" aria-label="Página siguiente"><?= icon('chevron-right', 'icon icon-sm') ?></a>
    </div>
</nav>
