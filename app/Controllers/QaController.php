<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class QaController extends BaseController
{
    public function index(): void
    {
        $requiredTables = [
            'roles', 'permissions', 'role_permissions', 'users', 'login_attempts',
            'models', 'projects', 'project_agents', 'project_skills', 'project_tasks', 'agents', 'agent_teams', 'agent_team_members',
            'repositories', 'repository_analyses', 'skills', 'commands', 'mcp_servers',
            'executions', 'audit_logs', 'integrations', 'notifications', 'settings',
            'schema_migrations', 'agent_mcp_servers', 'automations',
        ];

        $existing = [];
        foreach (Database::fetchAll('SHOW TABLES') as $row) {
            $existing[] = (string) array_values($row)[0];
        }
        $missing = array_values(array_diff($requiredTables, $existing));

        $foreignKeys = (int) Database::value(
            'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = "FOREIGN KEY"'
        );

        $extensions = ['pdo_mysql', 'curl', 'openssl', 'mbstring', 'json', 'zip', 'intl', 'gd'];
        $missingExtensions = array_values(array_filter($extensions, static fn (string $e): bool => !extension_loaded($e)));

        $storage = (string) config('storage');
        $opencodeDir = (string) config('opencode.config_dir');
        $testFiles = glob(BASE_PATH . '/tests/*') ?: [];

        $opencodeJson = (string) config('opencode.config_file');
        $opencodeJsonOk = true;
        $opencodeJsonDetail = 'No existe todavía.';
        if (is_file($opencodeJson)) {
            $decoded = json_decode((string) file_get_contents($opencodeJson), true);
            $opencodeJsonOk = is_array($decoded);
            $opencodeJsonDetail = $opencodeJsonOk ? 'JSON válido.' : 'JSON inválido.';
        }

        $overdue = 0; $failedExec24h = 0; $unreadNotifs = 0;
        try { $overdue = (int) Database::value("SELECT COUNT(*) FROM project_tasks WHERE status IN ('pending','in_progress','blocked') AND due_date IS NOT NULL AND due_date < CURDATE()"); } catch (\Throwable $e) {}
        try { $failedExec24h = (int) Database::value("SELECT COUNT(*) FROM executions WHERE status='failed' AND created_at >= ?", [gmdate('Y-m-d H:i:s', time()-86400)]); } catch (\Throwable $e) {}
        try { $unreadNotifs = (int) Database::value("SELECT COUNT(*) FROM notifications WHERE read_at IS NULL"); } catch (\Throwable $e) {}

        $checks = [
            [
                'label' => 'Esquema de base de datos completo',
                'ok' => $missing === [],
                'detail' => $missing === [] ? count($existing) . ' tablas presentes.' : 'Faltan: ' . implode(', ', $missing),
            ],
            [
                'label' => 'Restricciones de integridad',
                'ok' => $foreignKeys >= 20,
                'detail' => $foreignKeys . ' llaves foráneas detectadas.',
            ],
            [
                'label' => 'Extensiones PHP',
                'ok' => $missingExtensions === [],
                'detail' => $missingExtensions === [] ? 'Todas las extensiones requeridas están cargadas.' : 'Faltan: ' . implode(', ', $missingExtensions),
            ],
            [
                'label' => 'Almacenamiento escribible',
                'ok' => is_dir($storage) && is_writable($storage),
                'detail' => $storage,
            ],
            [
                'label' => 'Directorio OpenCode accesible',
                'ok' => is_dir($opencodeDir),
                'detail' => $opencodeDir,
            ],
            [
                'label' => 'Suite de pruebas presente',
                'ok' => $testFiles !== [],
                'detail' => count($testFiles) . ' archivo(s) en tests/.',
            ],
            [
                'label' => 'opencode.json válido',
                'ok' => $opencodeJsonOk,
                'detail' => $opencodeJsonDetail,
            ],
        ];

        $migrations = [];
        try {
            $migrations = Database::fetchAll('SELECT * FROM schema_migrations ORDER BY id ASC');
        } catch (\Throwable) {
        }

        $this->render('qa/index', [
            'title' => 'Pruebas y QA · ' . config('app.name'),
            'pageTitle' => 'Pruebas y QA',
            'pageSubtitle' => 'Verificaciones reales de esquema, dependencias y entorno.',
            'checks' => $checks,
            'migrations' => $migrations,
            'tableCount' => count($existing),
            'foreignKeys' => $foreignKeys,
            'alerts' => ['overdue_tasks'=>$overdue,'failed_executions_24h'=>$failedExec24h,'unread_notifications'=>$unreadNotifs],
        ]);
    }
}
