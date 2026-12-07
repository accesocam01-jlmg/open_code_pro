<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class DashboardController extends BaseController
{
    public function index(): void
    {
        $userId = Auth::id();

        $counts = [
            'projects' => (int) Database::value('SELECT COUNT(*) FROM projects'),
            'projects_active' => (int) Database::value("SELECT COUNT(*) FROM projects WHERE status = 'active'"),
            'agents' => (int) Database::value('SELECT COUNT(*) FROM agents'),
            'agents_active' => (int) Database::value("SELECT COUNT(*) FROM agents WHERE status = 'active'"),
            'teams' => (int) Database::value('SELECT COUNT(*) FROM agent_teams'),
            'repositories' => (int) Database::value('SELECT COUNT(*) FROM repositories'),
            'skills' => (int) Database::value('SELECT COUNT(*) FROM skills'),
            'commands' => (int) Database::value('SELECT COUNT(*) FROM commands'),
            'mcp_servers' => (int) Database::value('SELECT COUNT(*) FROM mcp_servers'),
            'tasks_pending' => (int) Database::value("SELECT COUNT(*) FROM tasks WHERE status IN ('pending','in_progress','blocked','review')"),
            'tasks_completed' => (int) Database::value("SELECT COUNT(*) FROM tasks WHERE status = 'completed'"),
            'errors' => (int) Database::value("SELECT COUNT(*) FROM executions WHERE status = 'failed'"),
            'unread' => (int) Database::value(
                'SELECT COUNT(*) FROM notifications WHERE read_at IS NULL AND (user_id = ? OR user_id IS NULL)',
                [$userId]
            ),
        ];

        $recentActivity = Database::fetchAll(
            'SELECT a.*, u.name AS user_name
             FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT 10'
        );

        $recentProjects = Database::fetchAll(
            'SELECT p.*, u.name AS owner_name
             FROM projects p LEFT JOIN users u ON u.id = p.owner_id
             ORDER BY p.updated_at DESC, p.id DESC LIMIT 5'
        );

        $recentExecutions = Database::fetchAll(
            'SELECT e.*, ag.name AS agent_name, p.name AS project_name
             FROM executions e
             LEFT JOIN agents ag ON ag.id = e.agent_id
             LEFT JOIN projects p ON p.id = e.project_id
             ORDER BY e.created_at DESC, e.id DESC LIMIT 5'
        );

        $executionSeries = $this->executionSeries(7);

        $taskRows = Database::fetchAll('SELECT status, COUNT(*) AS total FROM tasks GROUP BY status');
        $tasksByStatus = [];
        foreach ($taskRows as $row) {
            $tasksByStatus[(string) $row['status']] = (int) $row['total'];
        }

        $projectTypes = Database::fetchAll(
            'SELECT project_type, COUNT(*) AS total FROM projects GROUP BY project_type ORDER BY total DESC LIMIT 6'
        );

        $notifications = Database::fetchAll(
            'SELECT * FROM notifications WHERE read_at IS NULL AND (user_id = ? OR user_id IS NULL)
             ORDER BY created_at DESC, id DESC LIMIT 5',
            [$userId]
        );

        $health = $this->health();

        $this->render('dashboard/index', [
            'title' => 'Dashboard · ' . config('app.name'),
            'pageTitle' => 'Dashboard',
            'pageSubtitle' => 'Estado operativo del ecosistema de desarrollo asistido por IA.',
            'counts' => $counts,
            'recentActivity' => $recentActivity,
            'recentProjects' => $recentProjects,
            'recentExecutions' => $recentExecutions,
            'executionSeries' => $executionSeries,
            'tasksByStatus' => $tasksByStatus,
            'projectTypes' => $projectTypes,
            'notifications' => $notifications,
            'health' => $health,
        ]);
    }

    /** @return array<int, array{label:string,date:string,completed:int,failed:int,running:int,total:int}> */
    private function executionSeries(int $days): array
    {
        $start = gmdate('Y-m-d', time() - ($days - 1) * 86400) . ' 00:00:00';
        $rows = Database::fetchAll(
            "SELECT DATE(created_at) AS d, status, COUNT(*) AS total
             FROM executions WHERE created_at >= ?
             GROUP BY DATE(created_at), status",
            [$start]
        );

        $bucket = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = gmdate('Y-m-d', time() - $i * 86400);
            $bucket[$date] = [
                'label' => gmdate('d/m', strtotime($date)),
                'date' => $date,
                'completed' => 0,
                'failed' => 0,
                'running' => 0,
                'total' => 0,
            ];
        }

        foreach ($rows as $row) {
            $date = (string) $row['d'];
            if (!isset($bucket[$date])) {
                continue;
            }
            $status = (string) $row['status'];
            $total = (int) $row['total'];
            $bucket[$date]['total'] += $total;
            if ($status === 'completed') {
                $bucket[$date]['completed'] += $total;
            } elseif ($status === 'failed') {
                $bucket[$date]['failed'] += $total;
            } elseif ($status === 'running' || $status === 'queued') {
                $bucket[$date]['running'] += $total;
            }
        }

        return array_values($bucket);
    }

    /** @return array<int, array{label:string,ok:bool,detail:string}> */
    private function health(): array
    {
        $storage = (string) config('storage');
        $configDir = (string) config('opencode.config_dir');
        $tokenEnv = (string) config('github.token_env');
        $token = getenv($tokenEnv);

        return [
            [
                'label' => 'Base de datos',
                'ok' => (bool) Database::value('SELECT 1'),
                'detail' => 'MariaDB ' . (string) Database::value('SELECT VERSION()'),
            ],
            [
                'label' => 'Almacenamiento',
                'ok' => is_dir($storage) && is_writable($storage),
                'detail' => $storage,
            ],
            [
                'label' => 'Directorio OpenCode',
                'ok' => is_dir($configDir),
                'detail' => $configDir,
            ],
            [
                'label' => 'Token GitHub',
                'ok' => is_string($token) && $token !== '',
                'detail' => is_string($token) && $token !== ''
                    ? 'Variable ' . $tokenEnv . ' detectada'
                    : 'Configura ' . $tokenEnv . ' para sincronizar repositorios',
            ],
            [
                'label' => 'HTTPS',
                'ok' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'detail' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'Conexión cifrada' : 'Conexión HTTP',
            ],
        ];
    }
}
