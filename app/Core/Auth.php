<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Auth
{
    private static array $config = [];
    private static ?array $user = null;
    private static bool $resolved = false;
    private static ?array $permissions = null;

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function attempt(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Ingresa tu correo y contraseña.'];
        }

        $max = max(1, (int) (self::$config['security']['login_max_attempts'] ?? 5));
        $window = max(60, (int) (self::$config['security']['login_window'] ?? 900));
        $threshold = date('Y-m-d H:i:s', time() - $window);

        try {
            $failures = (int) Database::value(
                'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND successful = 0 AND created_at >= ?',
                [$email, $threshold]
            );
        } catch (Throwable) {
            $failures = 0;
        }

        if ($failures >= $max) {
            audit('login_throttled', 'user', null, 'Demasiados intentos fallidos para ' . $email);
            return ['ok' => false, 'error' => 'Demasiados intentos. Espera unos minutos antes de volver a intentar.'];
        }

        try {
            $user = Database::fetch(
                'SELECT u.*, r.slug AS role_slug, r.name AS role_name
                 FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.email = ? LIMIT 1',
                [$email]
            );
        } catch (Throwable) {
            $user = null;
        }

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            self::recordAttempt($email, false);
            audit('login_failed', 'user', null, 'Intento de acceso fallido para ' . $email);
            return ['ok' => false, 'error' => 'Credenciales incorrectas.'];
        }

        if (($user['status'] ?? '') !== 'active') {
            self::recordAttempt($email, false);
            audit('login_blocked', 'user', (int) $user['id'], 'Cuenta inactiva: ' . $email);
            return ['ok' => false, 'error' => 'Tu cuenta está suspendida. Contacta al administrador.'];
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_activity'] = time();
        self::$user = $user;
        self::$resolved = true;
        self::$permissions = null;

        Database::update('users', ['last_login_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [(int) $user['id']]);
        self::recordAttempt($email, true);
        audit('login', 'user', (int) $user['id'], 'Inicio de sesión correcto');

        return ['ok' => true];
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) && !ctype_digit((string) $id)) {
            return null;
        }
        try {
            $user = Database::fetch(
                'SELECT u.*, r.slug AS role_slug, r.name AS role_name
                 FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id = ? LIMIT 1',
                [(int) $id]
            );
        } catch (Throwable) {
            return null;
        }
        if ($user === null || ($user['status'] ?? '') !== 'active') {
            unset($_SESSION['user_id']);
            return null;
        }
        self::$user = $user;
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function roleSlug(): string
    {
        return (string) (self::user()['role_slug'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::roleSlug() === 'admin';
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isAdmin()) {
            return true;
        }
        $permissions = self::permissions();
        return in_array($permission, $permissions, true);
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        $user = self::user();
        if ($user === null) {
            return self::$permissions = [];
        }
        try {
            $rows = Database::fetchAll(
                'SELECT p.slug FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 WHERE rp.role_id = ?',
                [(int) $user['role_id']]
            );
        } catch (Throwable) {
            $rows = [];
        }
        return self::$permissions = array_map(static fn (array $r): string => (string) $r['slug'], $rows);
    }

    public static function logout(): void
    {
        if (self::check()) {
            audit('logout', 'user', self::id(), 'Cierre de sesión');
        }
        unset($_SESSION['user_id'], $_SESSION['last_activity']);
        self::$user = null;
        self::$resolved = true;
        self::$permissions = null;
        session_regenerate_id(true);
    }

    private static function recordAttempt(string $email, bool $successful): void
    {
        try {
            Database::insert('login_attempts', [
                'email' => $email,
                'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                'successful' => $successful ? 1 : 0,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (Throwable) {
            // Login throttling is best-effort; never block authentication on logging failure.
        }
    }
}
