<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Settings
{
    private static array $config = [];
    private static ?array $cache = null;

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            $rows = Database::fetchAll('SELECT `key`, `value` FROM settings');
            self::$cache = [];
            foreach ($rows as $row) {
                self::$cache[$row['key']] = $row['value'];
            }
        } catch (Throwable) {
            self::$cache = [];
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $string = is_array($value) || is_object($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : (string) $value;
        Database::query(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $string]
        );
        if (self::$cache !== null) {
            self::$cache[$key] = $string;
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
