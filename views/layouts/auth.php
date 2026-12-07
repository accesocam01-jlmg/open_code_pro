<?php
$platformName = (string) setting('platform_name', config('app.name'));
$tagline = (string) setting('platform_tagline', 'Plataforma de desarrollo asistido por IA');
?>
<!doctype html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#0b1121">
    <meta name="description" content="<?= e($tagline) ?>">
    <title><?= e($title ?? 'Iniciar sesión') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
<section class="auth-panel" aria-hidden="true">
    <div class="auth-brand">
        <span class="brand-mark"><?= icon('code') ?></span>
        <div class="brand-text">
            <strong><?= e($platformName) ?></strong>
            <span>Enterprise</span>
        </div>
    </div>

    <div class="auth-hero">
        <span class="eyebrow"><?= icon('sparkles', 'icon icon-sm') ?> Desarrollo asistido por IA</span>
        <h1>Un ecosistema para construir <span>sistemas empresariales</span> con agentes.</h1>
        <p>Administra proyectos, agentes especializados, equipos multiagente, repositorios, skills, comandos y servidores MCP desde una sola plataforma.</p>

        <div class="auth-features">
            <div class="auth-feature">
                <?= icon('network') ?>
                <strong>Equipos multiagente</strong>
                <span>Coordinación real por objetivos</span>
            </div>
            <div class="auth-feature">
                <?= icon('github') ?>
                <strong>Catálogo GitHub</strong>
                <span>Licencias y compatibilidad</span>
            </div>
            <div class="auth-feature">
                <?= icon('shield') ?>
                <strong>Seguridad primero</strong>
                <span>Permisos y auditoría</span>
            </div>
        </div>
    </div>

    <div class="auth-foot">
        <span><?= e($platformName) ?></span>
        <span>OpenCode V2</span>
        <span>Acceso restringido</span>
    </div>
</section>

<main class="auth-form-side">
    <div class="auth-card">
        <?php View::partial('partials/flash'); ?>
        <?= $content ?>
        <div class="auth-note">
            <strong>Acceso institucional.</strong> Las cuentas son creadas por un administrador. Si olvidaste tu contraseña, solicita un restablecimiento.
        </div>
    </div>
</main>

<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
<?php clear_form_state(); ?>
