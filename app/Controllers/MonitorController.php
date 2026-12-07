<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class MonitorController extends BaseController
{
    public function index(): void
    {
        $action = query_str('action');
        $userId = query_str('user');
        $from = query_str('from');
        $to = query_str('to');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($action !== '') {
            $where[] = 'a.action = ?';
            $params[] = $action;
        }
        if ($userId !== '' && ctype_digit($userId)) {
            $where[] = 'a.user_id = ?';
            $params[] = (int) $userId;
        }
        if ($from !== '' && strtotime($from) !== false) {
            $where[] = 'a.created_at >= ?';
            $params[] = date('Y-m-d 00:00:00', strtotime($from));
        }
        if ($to !== '' && strtotime($to) !== false) {
            $where[] = 'a.created_at <= ?';
            $params[] = date('Y-m-d 23:59:59', strtotime($to));
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value('SELECT COUNT(*) FROM audit_logs a WHERE ' . $whereSql, $params);
        $pager = paginate_data($total, $page, 25);
        $logs = Database::fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE {$whereSql}
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $actions = Database::fetchAll('SELECT DISTINCT action FROM audit_logs ORDER BY action');
        $users = Database::fetchAll('SELECT id, name FROM users ORDER BY name');

        $overdue = 0; $unread = 0;
        try { $overdue = (int) Database::value("SELECT COUNT(*) FROM project_tasks WHERE status IN ('pending','in_progress','blocked') AND due_date IS NOT NULL AND due_date < CURDATE()"); } catch (\Throwable $e) {}
        try { $unread = (int) Database::value('SELECT COUNT(*) FROM notifications WHERE read_at IS NULL'); } catch (\Throwable $e) {}
        $stats = [
            'audit_total' => (int) Database::value('SELECT COUNT(*) FROM audit_logs'),
            'logins_today' => (int) Database::value(
                "SELECT COUNT(*) FROM audit_logs WHERE action = 'login' AND created_at >= ?",
                [gmdate('Y-m-d 00:00:00')]
            ),
            'failed_24h' => (int) Database::value(
                "SELECT COUNT(*) FROM login_attempts WHERE successful = 0 AND created_at >= ?",
                [gmdate('Y-m-d H:i:s', time() - 86400)]
            ),
            'executions' => (int) Database::value('SELECT COUNT(*) FROM executions'),
            'executions_failed' => (int) Database::value("SELECT COUNT(*) FROM executions WHERE status = 'failed'"),
            'executions_completed' => (int) Database::value("SELECT COUNT(*) FROM executions WHERE status = 'completed'"),
            'overdue_tasks' => $overdue,
            'unread_notifications' => $unread,
        ];

        $executions = Database::fetchAll(
            'SELECT e.*, ag.name AS agent_name, p.name AS project_name
             FROM executions e LEFT JOIN agents ag ON ag.id = e.agent_id
             LEFT JOIN projects p ON p.id = e.project_id
             ORDER BY e.created_at DESC, e.id DESC LIMIT 10'
        );

        $this->render('monitor/index', [
            'title' => 'Monitor de actividad · ' . config('app.name'),
            'pageTitle' => 'Monitor de actividad',
            'pageSubtitle' => 'Registro real de operaciones, accesos y ejecuciones.',
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
            'stats' => $stats,
            'executions' => $executions,
            'pager' => $pager,
            'filters' => ['action' => $action, 'user' => $userId, 'from' => $from, 'to' => $to],
        ]);
    }
}
