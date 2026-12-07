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
            'models', 'projects', 'project_agents', 'agents', 'agent_teams', 'agent_team_members',
            'repositories', 'repository_analyses', 'skills', 'commands', 'mcp_servers',
            'tasks', 'executions', 'audit_logs', 'integrations', 'notifications', 'settings',
            'schema_migrations',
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
        ]);
    }
}
