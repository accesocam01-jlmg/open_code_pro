<?php
$module = $module ?? [];
$rows = $rows ?? [];
$statuses = $statuses ?? [];
$pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0];
$filters = $filters ?? ['q'=>'','status'=>''];
$columns = $module['columns'] ?? [];
$moduleKey = $moduleKey ?? '';
$routeBase = $moduleKey === 'mcp' ? 'mcp' : $moduleKey;
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2><?= e($module['title'] ?? 'Módulo') ?></h2>
            <p><?= e((string) $pager['total']) ?> registro(s). <?= !empty($module['phase']) ? 'Gestión completa prevista en ' . e($module['phase']) . '.' : '' ?></p>
        </div>
        <span class="chip"><?= icon($module['icon'] ?? 'circle', 'icon icon-sm') ?> <?= e($module['phase'] ?? 'Fase 1') ?></span>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url($routeBase) ?>">
            <div class="field grow">
                <label for="q">Buscar</label>
                <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Buscar…">
            </div>
            <?php if ($statuses !== []): ?>
                <div class="field">
                    <label for="status">Estado</label>
                    <select class="select" id="status" name="status">
                        <option value="">Todos</option>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(status_meta($status)['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== ''): ?>
                <a class="btn btn-ghost" href="<?= url($routeBase) ?>">Limpiar</a>
            <?php endif; ?>
        </form>

        <?php if ($rows === []): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon($module['icon'] ?? 'circle') ?></div>
                <h3>No hay registros</h3>
                <p>No se encontraron elementos para mostrar.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <?php foreach ($columns as $col): ?><th><?= e($col['label']) ?></th><?php endforeach; ?>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($columns as $col): ?>
                                    <?php $value = $row[$col['key']] ?? null; $format = $col['format'] ?? 'text'; ?>
                                    <td>
                                        <?php if (!empty($col['link'])): ?>
                                            <div class="table-title"><a href="<?= url($routeBase . '/' . (int) $row['id']) ?>"><?= e((string) ($value ?? '—')) ?></a></div>
                                        <?php elseif ($format === 'badge'): ?>
                                            <?= badge((string) $value) ?>
                                        <?php elseif ($format === 'date'): ?>
                                            <span class="muted nowrap"><?= e(format_datetime($value ? (string) $value : null)) ?></span>
                                        <?php else: ?>
                                            <span class="<?= $format === 'text' && $col['key'] !== 'name' ? 'muted' : '' ?>"><?= e(str_limit((string) ($value ?? '—'), 60)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="table-actions">
                                    <a class="icon-btn" href="<?= url($routeBase . '/' . (int) $row['id']) ?>" aria-label="Ver detalle"><?= icon('eye', 'icon icon-sm') ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Core\View::partial('partials/pagination', ['pager' => $pager]); ?>
        <?php endif; ?>
    </div>
</div>
