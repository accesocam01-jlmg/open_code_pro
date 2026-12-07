<?php
$user = $user ?? auth_user();
$platformName = (string) ($platformName ?? setting('platform_name', config('app.name')));

$nav = [
    [
        'label' => 'Principal',
        'items' => [
            ['route' => '', 'label' => 'Dashboard', 'icon' => 'dashboard', 'permission' => 'dashboard.view', 'match' => ''],
            ['route' => 'projects', 'label' => 'Proyectos', 'icon' => 'folder', 'permission' => 'projects.view', 'match' => 'projects'],
            ['route' => 'chat', 'label' => 'Chatbot', 'icon' => 'terminal', 'permission' => 'chat.view', 'match' => 'chat'],
        ],
    ],
    [
        'label' => 'Agentes IA',
        'items' => [
            ['route' => 'agents', 'label' => 'Agentes', 'icon' => 'sparkles', 'permission' => 'agents.view', 'match' => 'agents'],
            ['route' => 'teams', 'label' => 'Equipos', 'icon' => 'network', 'permission' => 'teams.view', 'match' => 'teams'],
            ['route' => 'models', 'label' => 'Modelos IA', 'icon' => 'cpu', 'permission' => 'models.view', 'match' => 'models'],
        ],
    ],
    [
        'label' => 'Catálogo',
        'items' => [
            ['route' => 'repositories', 'label' => 'Repositorios', 'icon' => 'github', 'permission' => 'repositories.view', 'match' => 'repositories'],
            ['route' => 'skills', 'label' => 'Skills', 'icon' => 'layers', 'permission' => 'skills.view', 'match' => 'skills'],
            ['route' => 'commands', 'label' => 'Comandos', 'icon' => 'terminal', 'permission' => 'commands.view', 'match' => 'commands'],
            ['route' => 'tools', 'label' => 'Herramientas', 'icon' => 'wrench', 'permission' => 'agents.view', 'match' => 'tools'],
            ['route' => 'mcp', 'label' => 'Servidores MCP', 'icon' => 'server', 'permission' => 'mcp.view', 'match' => 'mcp'],
        ],
    ],
    [
        'label' => 'Operaciones',
        'items' => [
            ['route' => 'automations', 'label' => 'Automatizaciones', 'icon' => 'zap', 'permission' => 'automations.view', 'match' => 'automations'],
            ['route' => 'security', 'label' => 'Seguridad', 'icon' => 'shield', 'permission' => 'security.view', 'match' => 'security'],
            ['route' => 'qa', 'label' => 'Pruebas y QA', 'icon' => 'check', 'permission' => 'qa.view', 'match' => 'qa'],
            ['route' => 'monitor', 'label' => 'Monitor', 'icon' => 'activity', 'permission' => 'monitor.view', 'match' => 'monitor'],
        ],
    ],
    [
        'label' => 'Administración',
        'items' => [
            ['route' => 'users', 'label' => 'Usuarios', 'icon' => 'users', 'permission' => 'users.view', 'match' => 'users'],
            ['route' => 'settings', 'label' => 'Configuración', 'icon' => 'settings', 'permission' => 'settings.manage', 'match' => 'settings'],
            ['route' => 'system', 'label' => 'Sistema', 'icon' => 'database', 'permission' => 'settings.manage', 'match' => 'system'],
        ],
    ],
];

$route = current_route();
?>
<aside id="sidebar" class="sidebar" aria-label="Navegación principal">
    <div class="sidebar-brand">
        <a href="<?= url('') ?>" class="brand-mark" aria-label="Ir al dashboard"><?= icon('code') ?></a>
        <div class="brand-text">
            <strong><?= e($platformName) ?></strong>
            <span>Enterprise</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($nav as $section): ?>
            <?php
            $visible = [];
            foreach ($section['items'] as $item) {
                if (can($item['permission'])) {
                    $visible[] = $item;
                }
            }
            if ($visible === []) {
                continue;
            }
            ?>
            <div class="nav-section">
                <p class="nav-section-title"><?= e($section['label']) ?></p>
                <?php foreach ($visible as $item): ?>
                    <?php
                    $active = $item['match'] === ''
                        ? ($route === '' || $route === 'index.php')
                        : is_route($item['match']);
                    ?>
                    <a class="nav-link <?= $active ? 'is-active' : '' ?>" href="<?= url($item['route']) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                        <?= icon($item['icon']) ?>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <div class="user-mini">
            <span class="avatar"><?= e(initials((string) ($user['name'] ?? '?'))) ?></span>
            <div class="user-mini-text">
                <strong><?= e(str_limit((string) ($user['name'] ?? ''), 24)) ?></strong>
                <span><?= e(str_limit((string) ($user['role_name'] ?? ''), 24)) ?></span>
            </div>
            <a class="icon-btn" href="<?= url('profile') ?>" aria-label="Mi perfil"><?= icon('user', 'icon icon-sm') ?></a>
        </div>
    </div>
</aside>
