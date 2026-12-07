<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// Load .env (KEY=VALUE) if present; does not override existing env.
$__envFile = BASE_PATH . '/.env';
if (is_file($__envFile) && is_readable($__envFile)) {
    foreach (file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $__line) {
        $__line = trim((string)$__line);
        if ($__line === '' || str_starts_with($__line, '#') || !str_contains($__line, '=')) continue;
        [$__k, $__v] = explode('=', $__line, 2);
        $__k = trim($__k); $__v = trim($__v);
        if ($__k === '') continue;
        if ((str_starts_with($__v, '"') && str_ends_with($__v, '"')) || (str_starts_with($__v, "'") && str_ends_with($__v, "'"))) $__v = substr($__v, 1, -1);
        if (getenv($__k) === false) { putenv($__k . '=' . $__v); $_ENV[$__k] = $__v; $_SERVER[$__k] = $__v; }
    }
}

$GLOBALS['__config'] = require BASE_PATH . '/config/config.php';
$__config = $GLOBALS['__config'];

date_default_timezone_set($__config['app']['timezone']);
mb_internal_encoding('UTF-8');

if ($__config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

ini_set('log_errors', '1');
@ini_set('error_log', $__config['storage'] . '/logs/php-error.log');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

// Convenience alias for views (views are included in global scope).
if (!class_exists('View', false)) {
    class_alias(\App\Core\View::class, 'View');
}

// Base URL (works when deployed in a subdirectory such as /opencode-enterprise/).
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($base === '.' || $base === '/') {
    $base = '';
}
define('BASE_URL', $base);

// Storage directories (idempotent).
foreach (['', '/logs', '/cache', '/generated', '/uploads'] as $sub) {
    $dir = $__config['storage'] . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
}

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name($__config['security']['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

App\Core\Database::init($__config['db']);
App\Core\Settings::init($__config);
App\Core\Auth::init($__config);

// Friendly fatal handler (details only in debug mode).
set_exception_handler(static function (Throwable $e) use ($__config): void {
    $log = '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
        . $e->getTraceAsString() . PHP_EOL;
    @file_put_contents($__config['storage'] . '/logs/app.log', $log, FILE_APPEND | LOCK_EX);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $log);
        exit(1);
    }

    http_response_code(500);
    if ($__config['app']['debug']) {
        echo '<pre style="padding:24px;font:14px/1.5 monospace;white-space:pre-wrap">' . htmlspecialchars($log, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }

    $isDb = $e instanceof \PDOException;
    $publicMessage = $isDb
        ? 'No se pudo conectar a la base de datos. Ejecuta setup/install.sh como root y verifica .env.'
        : 'Ocurrió un problema inesperado. El evento fue registrado en los logs.';

    try {
        $layout = (class_exists(\App\Core\Auth::class) && \App\Core\Auth::check()) ? 'app' : 'auth';
        \App\Core\View::render('errors/500', [
            'title' => 'Error interno',
            'pageTitle' => $isDb ? 'Configuración requerida' : 'Error interno',
            'pageSubtitle' => '',
            'message' => $publicMessage,
        ], $layout);
    } catch (\Throwable) {
        echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Error</title><body style="font-family:system-ui;background:#0a0f1e;color:#e8edf9;display:grid;place-items:center;min-height:100vh;margin:0">'
            . '<div style="max-width:560px;padding:32px;text-align:center"><h1 style="margin:0 0 8px">' . ($isDb ? 'Configuración requerida' : 'Error interno') . '</h1>'
            . '<p style="color:#93a0bd">' . htmlspecialchars($publicMessage, ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';
    }
});
