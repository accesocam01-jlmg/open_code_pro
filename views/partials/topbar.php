<?php
$user = $user ?? auth_user();
$platformName = (string) ($platformName ?? setting('platform_name', config('app.name')));
$unread = 0;
$notifications = [];
try {
    $userId = $user['id'] ?? null;
    if ($userId !== null) {
        $unread = (int) \App\Core\Database::value(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL',
            [(int) $userId]
        );
        $notifications = \App\Core\Database::fetchAll(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5',
            [(int) $userId]
        );
    }
} catch (\Throwable) {
}
?>
<header class="topbar">
    <button type="button" class="icon-btn mobile-only" data-sidebar-toggle aria-label="Abrir menú" aria-controls="sidebar">
        <?= icon('menu') ?>
    </button>

    <form class="topbar-search" action="<?= url('search') ?>" method="get" role="search">
        <?= icon('search') ?>
        <label class="sr-only" for="global-search">Buscar en la plataforma</label>
        <input id="global-search" type="search" name="q" value="<?= e(query_str('q')) ?>" placeholder="Buscar proyectos, agentes, repositorios…" autocomplete="off" data-global-search>
        <kbd>/</kbd>
    </form>

    <div class="topbar-actions">
        <button type="button" class="icon-btn" data-theme-toggle aria-label="Cambiar tema">
            <?= icon('sun', 'icon theme-light-icon') ?>
            <?= icon('moon', 'icon theme-dark-icon') ?>
        </button>

        <details class="dropdown bell-wrap">
            <summary aria-label="Notificaciones">
                <?= icon('bell') ?>
                <?php if ($unread > 0): ?>
                    <span class="bell-count"><?= $unread > 99 ? '99+' : $unread ?></span>
                <?php endif; ?>
            </summary>
            <div class="dropdown-panel wide">
                <div class="dropdown-head">
                    <strong>Notificaciones</strong>
                    <?php if ($unread > 0): ?>
                        <form action="<?= url('notifications/read-all') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-ghost btn-sm">Marcar todas</button>
                        </form>
                    <?php endif; ?>
                </div>
                <div class="dropdown-list">
                    <?php if ($notifications === []): ?>
                        <div class="empty" style="padding:26px 16px">
                            <p>No tienes notificaciones.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <a class="dropdown-item" href="<?= url('notifications') ?>">
                                <span class="dot" style="<?= empty($notification['read_at']) ? '' : 'opacity:.25' ?>"></span>
                                <span>
                                    <span class="t"><?= e($notification['title']) ?></span>
                                    <span class="s"><?= e(str_limit((string) ($notification['message'] ?? ''), 90)) ?> · <?= e(time_ago($notification['created_at'])) ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="dropdown-foot">
                    <a href="<?= url('notifications') ?>">Ver todas las notificaciones</a>
                </div>
            </div>
        </details>

        <span class="topbar-divider" aria-hidden="true"></span>

        <details class="dropdown">
            <summary aria-label="Menú de usuario">
                <span class="avatar"><?= e(initials((string) ($user['name'] ?? '?'))) ?></span>
                <span class="nowrap tiny muted" style="font-weight:600"><?= e(str_limit((string) ($user['name'] ?? ''), 22)) ?></span>
            </summary>
            <div class="dropdown-panel">
                <div class="dropdown-head">
                    <div>
                        <strong><?= e($user['name'] ?? '') ?></strong>
                        <div class="tiny muted"><?= e($user['email'] ?? '') ?></div>
                    </div>
                    <?= badge('active') ?>
                </div>
                <a class="dropdown-item" href="<?= url('profile') ?>">
                    <?= icon('user', 'icon icon-sm') ?>
                    <span><span class="t">Mi perfil</span><span class="s">Datos de la cuenta</span></span>
                </a>
                <a class="dropdown-item" href="<?= url('profile/password') ?>">
                    <?= icon('lock', 'icon icon-sm') ?>
                    <span><span class="t">Cambiar contraseña</span><span class="s">Seguridad de acceso</span></span>
                </a>
                <?php if (can('settings.manage')): ?>
                    <a class="dropdown-item" href="<?= url('settings') ?>">
                        <?= icon('settings', 'icon icon-sm') ?>
                        <span><span class="t">Configuración</span><span class="s">Plataforma y OpenCode</span></span>
                    </a>
                <?php endif; ?>
                <div class="dropdown-foot">
                    <form action="<?= url('logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm"><?= icon('logout', 'icon icon-sm') ?> Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </details>
    </div>
</header>
