<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class SecurityController extends BaseController
{
    public function index(): void
    {
        $cookie = session_get_cookie_params();
        $admins = (int) Database::value(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = 'admin' AND u.status = 'active'"
        );
        $mustChange = (int) Database::value('SELECT COUNT(*) FROM users WHERE must_change_password = 1 AND status = \'active\'');
        $suspended = (int) Database::value("SELECT COUNT(*) FROM users WHERE status = 'suspended'");
        $failed24h = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE successful = 0 AND created_at >= ?',
            [gmdate('Y-m-d H:i:s', time() - 86400)]
        );

        $envFile = BASE_PATH . '/.env';
        $configFile = (string) config('opencode.config_file');

        $checks = [
            [
                'label' => 'HTTPS activo',
                'ok' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'detail' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'El tráfico viaja cifrado.' : 'Accede por HTTPS para proteger credenciales.',
            ],
            [
                'label' => 'Cookie HttpOnly',
                'ok' => (bool) $cookie['httponly'],
                'detail' => $cookie['httponly'] ? 'JavaScript no puede leer la cookie de sesión.' : 'Activa HttpOnly en la sesión.',
            ],
            [
                'label' => 'Cookie Secure',
                'ok' => (bool) $cookie['secure'],
                'detail' => $cookie['secure'] ? 'La cookie solo viaja por HTTPS.' : 'La cookie también viaja por HTTP.',
            ],
            [
                'label' => 'SameSite',
                'ok' => strtolower((string) $cookie['samesite']) === 'lax' || strtolower((string) $cookie['samesite']) === 'strict',
                'detail' => 'SameSite=' . ($cookie['samesite'] ?: 'no definido'),
            ],
            [
                'label' => 'Administradores activos',
                'ok' => $admins >= 1,
                'detail' => $admins . ' cuenta(s) con rol administrador.',
            ],
            [
                'label' => 'Contraseñas iniciales pendientes',
                'ok' => $mustChange === 0,
                'detail' => $mustChange . ' usuario(s) deben cambiar su contraseña.',
            ],
            [
                'label' => 'Archivo .env protegido',
                'ok' => !is_file($envFile) || (fileperms($envFile) & 0007) === 0,
                'detail' => is_file($envFile) ? 'Permisos ' . substr(sprintf('%o', fileperms($envFile)), -4) : 'No existe .env local.',
            ],
            [
                'label' => 'Configuración OpenCode',
                'ok' => !is_file($configFile) || (fileperms($configFile) & 0007) === 0,
                'detail' => is_file($configFile) ? 'Permisos ' . substr(sprintf('%o', fileperms($configFile)), -4) : 'Aún no generada.',
            ],
        ];

        $roleMatrix = Database::fetchAll(
            "SELECT r.name, r.slug, COUNT(rp.permission_id) AS permission_count
             FROM roles r LEFT JOIN role_permissions rp ON rp.role_id = r.id
             GROUP BY r.id ORDER BY r.name"
        );

        $securityEvents = Database::fetchAll(
            "SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
             WHERE a.action IN ('login_failed','login_throttled','login_blocked','user_created','user_deleted','password_changed','settings_updated','mcp_updated')
             ORDER BY a.created_at DESC, a.id DESC LIMIT 12"
        );

        $this->render('security/index', [
            'title' => 'Seguridad · ' . config('app.name'),
            'pageTitle' => 'Seguridad',
            'pageSubtitle' => 'Postura de seguridad, roles, permisos y eventos recientes.',
            'checks' => $checks,
            'roleMatrix' => $roleMatrix,
            'securityEvents' => $securityEvents,
            'counters' => [
                'admins' => $admins,
                'must_change' => $mustChange,
                'suspended' => $suspended,
                'failed_24h' => $failed24h,
            ],
        ]);
    }
}
