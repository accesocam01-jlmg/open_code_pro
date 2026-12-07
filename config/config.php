<?php
declare(strict_types=1);

/**
 * OpenCode Enterprise configuration.
 *
 * Values are read from a .env file at the project root (never committed),
 * then from the process environment, then from the defaults below.
 */

function oce_read_env_file(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        $values[$key] = $value;
    }

    return $values;
}

$envFile = oce_read_env_file(dirname(__DIR__) . '/.env');

$env = static function (string $key, string $default = '') use ($envFile): string {
    if (array_key_exists($key, $envFile)) {
        return (string) $envFile[$key];
    }
    $value = getenv($key);
    return $value === false || $value === '' ? $default : (string) $value;
};

$home = $env('HOME', getenv('HOME') ?: '/home/oxylab');
$opencodeDir = rtrim($env('OPENCODE_CONFIG_DIR', $home . '/.config/opencode'), '/');
$storageDir = rtrim($env('STORAGE_PATH', dirname(__DIR__) . '/storage'), '/');

return [
    'app' => [
        'name' => $env('APP_NAME', 'OpenCode Enterprise'),
        'env' => $env('APP_ENV', 'production'),
        'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
        'timezone' => $env('APP_TIMEZONE', 'America/Mexico_City'),
        'version' => '0.1.0',
        'url' => rtrim($env('APP_URL', ''), '/'),
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'opencode_enterprise'),
        'user' => $env('DB_USER', 'oce_app'),
        'pass' => $env('DB_PASS', ''),
    ],
    'storage' => $storageDir,
    'opencode' => [
        'config_dir' => $opencodeDir,
        'agents_dir' => rtrim($env('OPENCODE_AGENTS_DIR', $opencodeDir . '/agents'), '/'),
        'commands_dir' => rtrim($env('OPENCODE_COMMANDS_DIR', $opencodeDir . '/commands'), '/'),
        'skills_dir' => rtrim($env('OPENCODE_SKILLS_DIR', $opencodeDir . '/skills'), '/'),
        'config_file' => $env('OPENCODE_CONFIG_FILE', $opencodeDir . '/opencode.json'),
    ],
    'github' => [
        'token_env' => $env('GITHUB_TOKEN_ENV', 'GITHUB_TOKEN'),
        'api_url' => rtrim($env('GITHUB_API_URL', 'https://api.github.com'), '/'),
    ],
    'security' => [
        'session_name' => $env('SESSION_NAME', 'oce_session'),
        'login_max_attempts' => (int) $env('LOGIN_MAX_ATTEMPTS', '5'),
        'login_window' => (int) $env('LOGIN_WINDOW', '900'),
    ],
];
