<?php $notifications = $notifications ?? []; $pager = $pager ?? ['page'=>1,'pages'=>1,'total'=>0,'from'=>0,'to'=>0]; ?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Notificaciones</h2>
            <p><?= e((string) $pager['total']) ?> notificación(es).</p>
        </div>
        <?php if ($notifications !== []): ?>
            <form action="<?= url('notifications/read-all') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary btn-sm">Marcar todas como leídas</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding-top:12px;">
        <?php if ($notifications === []): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('bell') ?></div>
                <h3>Sin notificaciones</h3>
                <p>Cuando haya eventos importantes aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Notificación</th><th>Fecha</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($notifications as $n): ?>
                            <tr style="<?= empty($n['read_at']) ? '' : 'opacity:.72' ?>">
                                <td>
                                    <div class="table-title">
                                        <?php if (empty($n['read_at'])): ?><span class="activity-dot" style="margin-top:0"></span><?php endif; ?>
                                        <span><?= e($n['title']) ?></span>
                                        <span class="badge badge-muted"><?= e($n['type'] ?? 'info') ?></span>
                                    </div>
                                    <?php if (!empty($n['message'])): ?><div class="table-sub"><?= e($n['message']) ?></div><?php endif; ?>
                                    <?php if (!empty($n['link'])): ?><div class="table-sub"><a href="<?= e(url((string)$n['link'])) ?>">Ver detalle</a></div><?php endif; ?>
                                </td>
                                <td class="muted nowrap"><?= e(time_ago($n['created_at'])) ?></td>
                                <td class="table-actions">
                                    <?php if (empty($n['read_at'])): ?>
                                        <form action="<?= url('notifications/' . (int) $n['id'] . '/read') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost btn-sm">Marcar leída</button>
                                        </form>
                                    <?php endif; ?>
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
