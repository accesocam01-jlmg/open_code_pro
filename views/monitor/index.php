<?php
$logs = $logs ?? [];
$actions = $actions ?? [];
$users = $users ?? [];
$stats = $stats ?? [];
$executions = $executions ?? [];
$pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0];
$filters = $filters ?? ['action'=>'','user'=>'','from'=>'','to'=>''];
?>
<section class="kpi-grid" style="margin-bottom:18px;">
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon"><?= icon('activity') ?></div></div><div class="kpi-label">Eventos de auditoría</div><div class="kpi-value"><?= e((string) ($stats['audit_total'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon green"><?= icon('user') ?></div></div><div class="kpi-label">Logins hoy</div><div class="kpi-value"><?= e((string) ($stats['logins_today'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon amber"><?= icon('alert') ?></div></div><div class="kpi-label">Fallos 24 h</div><div class="kpi-value"><?= e((string) ($stats['failed_24h'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon cyan"><?= icon('terminal') ?></div></div><div class="kpi-label">Ejecuciones</div><div class="kpi-value"><?= e((string) ($stats['executions'] ?? 0)) ?></div><div class="kpi-foot"><strong><?= e((string) ($stats['executions_completed'] ?? 0)) ?></strong> ok · <strong><?= e((string) ($stats['executions_failed'] ?? 0)) ?></strong> fallidas</div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon red"><?= icon('clock') ?></div></div><div class="kpi-label">Tareas vencidas</div><div class="kpi-value"><?= e((string) ($stats['overdue_tasks'] ?? 0)) ?></div></article>
    <article class="kpi"><div class="kpi-top"><div class="kpi-icon amber"><?= icon('bell') ?></div></div><div class="kpi-label">Notif. sin leer</div><div class="kpi-value"><?= e((string) ($stats['unread_notifications'] ?? 0)) ?></div></article>
</section>

<div class="card">
    <div class="card-head">
        <div>
            <h2>Registro de actividad</h2>
            <p>Eventos reales registrados en auditoría.</p>
        </div>
    </div>
    <div class="card-body">
        <form class="filters" method="get" action="<?= url('monitor') ?>">
            <div class="field">
                <label for="action">Acción</label>
                <select class="select" id="action" name="action">
                    <option value="">Todas</option>
                    <?php foreach ($actions as $row): ?>
                        <option value="<?= e($row['action']) ?>" <?= $filters['action'] === $row['action'] ? 'selected' : '' ?>><?= e($row['action']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="user">Usuario</label>
                <select class="select" id="user" name="user">
                    <option value="">Todos</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= e((string) $u['id']) ?>" <?= $filters['user'] === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="from">Desde</label>
                <input class="input" type="date" id="from" name="from" value="<?= e($filters['from']) ?>">
            </div>
            <div class="field">
                <label for="to">Hasta</label>
                <input class="input" type="date" id="to" name="to" value="<?= e($filters['to']) ?>">
            </div>
            <button class="btn btn-secondary" type="submit">Filtrar</button>
            <a class="btn btn-ghost" href="<?= url('monitor') ?>">Limpiar</a>
        </form>

        <?php if ($logs === []): ?>
            <div class="empty"><div class="empty-icon"><?= icon('activity') ?></div><h3>Sin actividad</h3><p>No hay eventos para los filtros seleccionados.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>Descripción</th><th>IP</th></tr></thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="muted nowrap"><?= e(format_datetime($log['created_at'])) ?></td>
                                <td><?= e($log['user_name'] ?? 'Sistema') ?></td>
                                <td><span class="chip mono"><?= e($log['action']) ?></span></td>
                                <td class="muted"><?= e(($log['entity_type'] ?? '—') . ($log['entity_id'] ? ' #' . $log['entity_id'] : '')) ?></td>
                                <td><?= e(str_limit((string) ($log['description'] ?? ''), 120)) ?></td>
                                <td class="muted mono tiny"><?= e($log['ip_address'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php \App\Core\View::partial('partials/pagination', ['pager' => $pager]); ?>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-top:18px;">
    <div class="card-head">
        <div>
            <h2>Ejecuciones recientes</h2>
            <p>Registro real de ejecuciones de agentes.</p>
        </div>
    </div>
    <div class="card-body" style="padding-top:12px;">
        <?php if ($executions === []): ?>
            <div class="empty" style="padding:18px 0"><p>No hay ejecuciones registradas. No se muestran datos simulados.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>ID</th><th>Agente</th><th>Proyecto</th><th>Estado</th><th>Inicio</th><th>Duración</th></tr></thead>
                    <tbody>
                        <?php foreach ($executions as $e): ?>
                            <tr>
                                <td class="muted mono">#<?= e((string) $e['id']) ?></td>
                                <td><?= e($e['agent_name'] ?? '—') ?></td>
                                <td><?= e($e['project_name'] ?? '—') ?></td>
                                <td><?= badge($e['status']) ?></td>
                                <td class="muted nowrap"><?= e(format_datetime($e['started_at'] ?? $e['created_at'])) ?></td>
                                <td class="muted"><?= $e['duration_ms'] !== null ? e(number_format(((int) $e['duration_ms']) / 1000, 2)) . ' s' : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
