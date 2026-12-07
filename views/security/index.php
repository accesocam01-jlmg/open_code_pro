<?php
$checks = $checks ?? [];
$roleMatrix = $roleMatrix ?? [];
$securityEvents = $securityEvents ?? [];
$counters = $counters ?? [];
?>
<section class="kpi-grid" style="margin-bottom:18px;">
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon green"><?= icon('shield') ?></div></div><div class="kpi-label">Admins activos</div><div class="kpi-value"><?= e((string) ($counters['admins'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon amber"><?= icon('key') ?></div></div><div class="kpi-label">Cambios de contraseña pendientes</div><div class="kpi-value"><?= e((string) ($counters['must_change'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon red"><?= icon('alert') ?></div></div><div class="kpi-label">Logins fallidos (24 h)</div><div class="kpi-value"><?= e((string) ($counters['failed_24h'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon cyan"><?= icon('users') ?></div></div><div class="kpi-label">Cuentas suspendidas</div><div class="kpi-value"><?= e((string) ($counters['suspended'] ?? 0)) ?></div></article>
</section>

<div class="section-grid grid-2">
    <article class="card">
        <div class="card-head">
            <div>
                <h2>Comprobaciones</h2>
                <p>Estado real de controles básicos.</p>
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
                <h2>Roles y permisos</h2>
                <p>Matriz resumida desde la base de datos.</p>
            </div>
            <?php if (can('users.view')): ?><a class="btn btn-ghost btn-sm" href="<?= url('users') ?>">Usuarios</a><?php endif; ?>
        </div>
        <div class="card-body" style="padding-top:12px;">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Rol</th><th>Slug</th><th>Permisos</th></tr></thead>
                    <tbody>
                        <?php foreach ($roleMatrix as $role): ?>
                            <tr>
                                <td><?= e($role['name']) ?></td>
                                <td class="mono tiny muted"><?= e($role['slug']) ?></td>
                                <td><?= e((string) $role['permission_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </article>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-head">
        <div>
            <h2>Eventos de seguridad recientes</h2>
            <p>Logins, cambios de contraseña y acciones sensibles.</p>
        </div>
        <a class="btn btn-ghost btn-sm" href="<?= url('monitor') ?>">Ver monitor</a>
    </div>
    <div class="card-body" style="padding-top:12px;">
        <?php if ($securityEvents === []): ?>
            <p class="muted">No hay eventos de seguridad registrados.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
                    <tbody>
                        <?php foreach ($securityEvents as $event): ?>
                            <tr>
                                <td class="muted nowrap"><?= e(format_datetime($event['created_at'])) ?></td>
                                <td><?= e($event['user_name'] ?? 'Sistema') ?></td>
                                <td><span class="chip mono"><?= e($event['action']) ?></span></td>
                                <td><?= e(str_limit((string) ($event['description'] ?? ''), 120)) ?></td>
                                <td class="muted mono tiny"><?= e($event['ip_address'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
