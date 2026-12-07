<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class SystemController extends BaseController
{
    public function index(): void
    {
        $requiredExtensions = ['pdo_mysql', 'curl', 'openssl', 'mbstring', 'json', 'zip', 'intl', 'gd'];
        $extensions = [];
        foreach ($requiredExtensions as $extension) {
            $extensions[$extension] = extension_loaded($extension);
        }

        $opencode = config('opencode');
        $opencodeChecks = [
            'Directorio base' => is_dir((string) $opencode['config_dir']),
            'Directorio de agentes' => is_dir((string) $opencode['agents_dir']),
            'Directorio de comandos' => is_dir((string) $opencode['commands_dir']),
            'Directorio de skills' => is_dir((string) $opencode['skills_dir']),
            'Archivo opencode.json' => is_file((string) $opencode['config_file']),
        ];

        $configValid = null;
        if (is_file((string) $opencode['config_file'])) {
            $raw = @file_get_contents((string) $opencode['config_file']);
            $configValid = $raw !== false && json_decode($raw, true) !== null;
        }

        $tables = [];
        foreach (['users', 'projects', 'agents', 'agent_teams', 'repositories', 'skills', 'commands', 'mcp_servers', 'tasks', 'executions', 'audit_logs'] as $table) {
            try {
                $tables[$table] = (int) Database::value('SELECT COUNT(*) FROM `' . $table . '`');
            } catch (\Throwable) {
                $tables[$table] = null;
            }
        }

        $migrations = [];
        try {
            $migrations = Database::fetchAll('SELECT * FROM schema_migrations ORDER BY id DESC LIMIT 10');
        } catch (\Throwable) {
        }

        $this->render('system/index', [
            'title' => 'Sistema · ' . config('app.name'),
            'pageTitle' => 'Estado del sistema',
            'pageSubtitle' => 'Verificación real de la plataforma, dependencias e integración con OpenCode.',
            'extensions' => $extensions,
            'opencodeChecks' => $opencodeChecks,
            'opencodeConfigValid' => $configValid,
            'tables' => $tables,
            'migrations' => $migrations,
            'diskFree' => @disk_free_space((string) config('storage')),
            'diskTotal' => @disk_total_space((string) config('storage')),
        ]);
    }

    public function health(): void
    {
        $db = false;
        try {
            $db = (bool) Database::value('SELECT 1');
        } catch (\Throwable) {
        }
        $storage = is_dir((string) config('storage')) && is_writable((string) config('storage'));

        json_response([
            'status' => $db && $storage ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'version' => config('app.version'),
            'time' => gmdate('c'),
            'checks' => [
                'database' => $db,
                'storage' => $storage,
            ],
        ], $db && $storage ? 200 : 503);
    }
}
