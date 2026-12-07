<?php
declare(strict_types=1);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['HTTPS'] = $_SERVER['HTTPS'] ?? 'on';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/opencode-enterprise/';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/opencode-enterprise/index.php';
require __DIR__ . '/../app/bootstrap.php';

$failed = 0;
$lines = [];
$ok = function (string $name, bool $cond, string $detail = '') use (&$failed, &$lines): void {
    $lines[] = ($cond ? '[OK]  ' : '[ERR] ') . $name . ($detail ? ' ' . $detail : '');
    if (!$cond) $failed++;
};
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['user_id'] = 1; $_SESSION['_csrf'] = 'test';

$ok('DB connection', (bool) App\Core\Database::fetch('SELECT 1 AS ok'));
$ok('migrations table', (bool) App\Core\Database::fetch("SHOW TABLES LIKE 'schema_migrations'"));
foreach (['users','roles','agents','projects','project_tasks','repositories','skills','commands','mcp_servers','automations','audit_logs'] as $t) {
    $ok("table:$t", count(App\Core\Database::fetchAll("SHOW TABLES LIKE '$t'")) === 1);
}
$ok('admin user exists', (int) App\Core\Database::value("SELECT COUNT(*) FROM users WHERE email='admin@opencode.local'") >= 1);
$ok('agents seeded', (int) App\Core\Database::value('SELECT COUNT(*) FROM agents') >= 18);
$ok('commands seeded', (int) App\Core\Database::value('SELECT COUNT(*) FROM commands') >= 18);
$ok('repos seeded', (int) App\Core\Database::value('SELECT COUNT(*) FROM repositories') >= 9);
$ok('opencode.json valid', is_array(json_decode((string)@file_get_contents((string)config('opencode.config_file')), true)));

// Render smoke
$controllers = [
    [App\Controllers\DashboardController::class,'index'],
    [App\Controllers\ProjectController::class,'index'],
    [App\Controllers\AgentController::class,'index'],
    [App\Controllers\TeamController::class,'index'],
    [App\Controllers\RepositoryController::class,'index'],
    [App\Controllers\SkillController::class,'index'],
    [App\Controllers\CommandController::class,'index'],
    [App\Controllers\McpController::class,'index'],
    [App\Controllers\AutomationController::class,'index'],
    [App\Controllers\SecurityController::class,'index'],
    [App\Controllers\QaController::class,'index'],
    [App\Controllers\MonitorController::class,'index'],
];
foreach ($controllers as [$cls,$method]) {
    try {
        ob_start(); (new $cls())->$method(); $html = ob_get_clean();
        $ok("render:$cls::$method", strlen((string)$html) > 100, '(' . strlen((string)$html) . ' bytes)');
    } catch (Throwable $e) {
        ob_end_clean();
        $ok("render:$cls::$method", false, $e->getMessage());
    }
}

echo implode("\n", $lines) . "\n\n" . ($failed === 0 ? "ALL OK" : "FAILED: $failed") . "\n";
exit($failed === 0 ? 0 : 1);
