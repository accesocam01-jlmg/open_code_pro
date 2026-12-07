<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    public static function notifyAdmins(string $type, string $title, string $message, ?string $link = null): void
    {
        $admins = Database::fetchAll("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.slug='admin' AND u.status='active'");
        foreach ($admins as $a) {
            self::notify((int)$a['id'], $type, $title, $message, $link);
        }
    }

    public static function notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        // avoid duplicates for same unread event key in recent window
        $exists = Database::fetch(
            "SELECT id FROM notifications WHERE user_id=? AND type=? AND title=? AND read_at IS NULL AND created_at >= ? LIMIT 1",
            [$userId, $type, $title, gmdate('Y-m-d H:i:s', time() - 3600)]
        );
        if ($exists) return;
        Database::insert('notifications', [
            'user_id'=>$userId,'type'=>$type,'title'=>$title,'message'=>$message,'link'=>$link,'created_at'=>gmdate('Y-m-d H:i:s')
        ]);
    }

    public static function checkOverdueTasks(): int
    {
        $rows = Database::fetchAll(
            "SELECT t.id,t.title,t.project_id,p.name AS project_name,t.due_date
             FROM project_tasks t JOIN projects p ON p.id=t.project_id
             WHERE t.status IN ('pending','in_progress','blocked') AND t.due_date IS NOT NULL AND t.due_date < CURDATE()
             ORDER BY t.due_date ASC LIMIT 50"
        );
        $count = 0;
        foreach ($rows as $r) {
            self::notifyAdmins('task_overdue', 'Tarea vencida: '.$r['title'], 'Proyecto: '.$r['project_name'].' · venció '.$r['due_date'], 'projects/'.$r['project_id']);
            $count++;
        }
        return $count;
    }
}
