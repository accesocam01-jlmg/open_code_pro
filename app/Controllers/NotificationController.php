<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class NotificationController extends BaseController
{
    public function index(): void
    {
        $userId = Auth::id();
        $page = max(1, query_int('page', 1));
        $total = (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$userId]);
        $pager = paginate_data($total, $page, 20);
        $rows = Database::fetchAll(
            "SELECT * FROM notifications WHERE user_id = ?
             ORDER BY created_at DESC, id DESC LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            [$userId]
        );

        $this->render('notifications/index', [
            'title' => 'Notificaciones · ' . config('app.name'),
            'pageTitle' => 'Notificaciones',
            'pageSubtitle' => 'Avisos de la plataforma.',
            'notifications' => $rows,
            'pager' => $pager,
        ]);
    }

    public function read(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        Database::query(
            'UPDATE notifications SET read_at = ? WHERE id = ? AND user_id = ? AND read_at IS NULL',
            [gmdate('Y-m-d H:i:s'), $id, Auth::id()]
        );
        back('notifications');
    }

    public function readAll(): void
    {
        verify_csrf();
        Database::query(
            'UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL',
            [gmdate('Y-m-d H:i:s'), Auth::id()]
        );
        flash('success', 'Notificaciones marcadas como leídas.');
        back('notifications');
    }
}
