<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Validator;
use App\Core\View;

abstract class BaseController
{
    protected function render(string $view, array $data = [], string $layout = 'app'): void
    {
        $user = Auth::user();
        $defaults = [
            'title' => config('app.name', 'OpenCode Enterprise'),
            'pageTitle' => '',
            'pageSubtitle' => '',
            'breadcrumbs' => [],
            'user' => $user,
            'currentRoute' => current_route(),
        ];
        View::render($view, array_merge($defaults, $data), $layout);
    }

    protected function validateOrRedirect(
        array $data,
        array $rules,
        array $labels,
        string $redirectTo,
        array $only = []
    ): array {
        $validator = (new Validator($data))->validate($rules, $labels);
        if ($validator->fails()) {
            flash_input($data, $validator->errors());
            flash('danger', 'Revisa los campos marcados e inténtalo de nuevo.');
            redirect($redirectTo);
        }
        return $validator->validated($only === [] ? array_keys($rules) : $only);
    }

    protected function id(array $params, string $key = 'id'): int
    {
        $value = $params[$key] ?? '0';
        return max(0, (int) $value);
    }

    protected function currentUserId(): ?int
    {
        return Auth::id();
    }

    protected function notify(?int $userId, string $title, string $message = '', ?string $link = null, string $type = 'info'): void
    {
        try {
            \App\Core\Database::insert('notifications', [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Notifications are non-critical.
        }
    }
}
