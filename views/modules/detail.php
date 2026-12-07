<?php
$module = $module ?? [];
$row = $row ?? [];
$extra = $extra ?? [];
$fields = $module['fields'] ?? [];
$moduleKey = $moduleKey ?? '';
$routeBase = $moduleKey === 'mcp' ? 'mcp' : $moduleKey;
$name = (string) ($row['name'] ?? $row['full_name'] ?? 'Detalle');
?>
<div class="section-grid grid-2-1">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Detalle</h2>
                <p>Información registrada en la base de datos.</p>
            </div>
            <a class="btn btn-secondary btn-sm" href="<?= url($routeBase) ?>">Volver</a>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <?php foreach ($fields as $field): ?>
                    <?php
                    $value = $row[$field['key']] ?? null;
                    $format = $field['format'] ?? 'text';
                    if ($value === null || $value === '' || $value === '[]' || $value === '{}') {
                        $display = '—';
                    } elseif ($format === 'badge') {
                        $display = badge((string) $value);
                    } elseif ($format === 'date') {
                        $display = e(format_datetime((string) $value));
                    } elseif ($format === 'link') {
                        $url = (string) $value;
                        $display = '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . e(str_limit($url, 60)) . ' ' . icon('external', 'icon icon-sm') . '</a>';
                    } elseif ($format === 'json') {
                        $decoded = json_decode((string) $value, true);
                        $display = '<pre class="code-block">' . e(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: (string) $value) . '</pre>';
                    } elseif ($format === 'pre') {
                        $display = '<pre class="code-block">' . e((string) $value) . '</pre>';
                    } else {
                        $display = e((string) $value);
                    }
                    $full = in_array($format, ['pre', 'json'], true) || strlen((string) $value) > 120;
                    ?>
                    <div class="detail-item" style="<?= $full ? 'grid-column:1/-1' : '' ?>">
                        <div class="label"><?= e($field['label']) ?></div>
                        <div class="value"><?= $display ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </article>

    <article class="card">
        <div class="card-head">
            <div>
                <h2>Acciones</h2>
                <p>Gestión disponible por fase.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-info" style="margin-bottom:14px">
                <?= icon('activity') ?>
                <div>Este módulo está en modo de consulta en la Fase 1. La creación y edición completas se habilitarán en <?= e($module['phase'] ?? 'fases siguientes') ?>.</div>
            </div>
            <dl class="kv">
                <dt>ID</dt><dd class="mono">#<?= e((string) ($row['id'] ?? '')) ?></dd>
                <dt>Creado</dt><dd><?= e(format_datetime($row['created_at'] ?? null)) ?></dd>
                <dt>Actualizado</dt><dd><?= e(format_datetime($row['updated_at'] ?? null)) ?></dd>
            </dl>
            <?php if ($moduleKey === 'teams' && !empty($extra['members'])): ?>
                <div class="divider"></div>
                <h3 style="font-size:13px;margin-bottom:10px">Miembros del equipo</h3>
                <div class="activity-list">
                    <?php foreach ($extra['members'] as $member): ?>
                        <div class="activity-item">
                            <span class="avatar avatar-sm"><?= e(initials((string) $member['name'])) ?></span>
                            <div class="activity-text">
                                <div><strong><a href="<?= url('agents/' . (int) $member['id']) ?>"><?= e($member['name']) ?></a></strong></div>
                                <div class="meta"><?= e($member['role_in_team'] ?: ($member['specialty'] ?? 'Miembro')) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
</div>
