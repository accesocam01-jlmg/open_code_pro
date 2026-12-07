<?php
$user = $user ?? auth_user();
$platformName = (string) setting('platform_name', config('app.name'));
$tagline = (string) setting('platform_tagline', 'Plataforma de desarrollo asistido por IA');
$theme = (string) setting('theme_default', 'dark');
$theme = in_array($theme, ['dark', 'light'], true) ? $theme : 'dark';
$route = current_route();
?>
<!doctype html>
<html lang="es" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#0a0f1e">
    <meta name="description" content="<?= e($tagline) ?>">
    <title><?= e($title ?? $platformName) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="app-body">
<a class="skip-link" href="#main">Saltar al contenido</a>

<div class="app-shell">
    <?php View::partial('partials/sidebar', ['user' => $user, 'platformName' => $platformName]); ?>

    <div class="app-main">
        <?php View::partial('partials/topbar', ['user' => $user, 'platformName' => $platformName]); ?>

        <main id="main" class="page">
            <header class="page-head">
                <?php if (!empty($breadcrumbs)): ?>
                    <nav class="breadcrumbs" aria-label="Ruta de navegación">
                        <?php foreach ($breadcrumbs as $index => $crumb): ?>
                            <?php if ($index > 0): ?><span class="sep">/</span><?php endif; ?>
                            <?php if (!empty($crumb['url'])): ?>
                                <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                            <?php else: ?>
                                <span><?= e($crumb['label']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>

                <div class="page-head-row">
                    <div>
                        <h1><?= e($pageTitle ?? '') ?></h1>
                        <?php if (!empty($pageSubtitle)): ?>
                            <p><?= e($pageSubtitle) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($pageActions)): ?>
                        <div class="page-actions"><?= $pageActions ?></div>
                    <?php endif; ?>
                </div>
            </header>

            <?php View::partial('partials/flash'); ?>

            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span><?= e($platformName) ?> · v<?= e(config('app.version', '0.1.0')) ?></span>
            <span>Compatible con OpenCode V2 · <?= e(date('Y')) ?></span>
        </footer>
    </div>
</div>

<div class="sidebar-overlay" data-sidebar-close></div>

<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
<?php clear_form_state(); ?>
