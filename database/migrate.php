<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script solo puede ejecutarse por CLI.\n");
    exit(1);
}

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/SqlRunner.php';

use App\Core\Database;

$pdo = Database::pdo();
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        migration VARCHAR(190) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_schema_migrations_migration (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files);

$applied = 0;
foreach ($files as $file) {
    $name = basename($file);
    $exists = (int) Database::value('SELECT COUNT(*) FROM schema_migrations WHERE migration = ?', [$name]);
    if ($exists > 0) {
        echo "[skip] {$name}\n";
        continue;
    }

    echo "[run ] {$name}\n";
    $count = oce_run_sql_file($pdo, $file);
    Database::insert('schema_migrations', [
        'migration' => $name,
        'applied_at' => gmdate('Y-m-d H:i:s'),
    ]);
    echo "       {$count} statement(s) executed\n";
    $applied++;
}

echo $applied === 0 ? "Sin migraciones pendientes.\n" : "Migraciones aplicadas: {$applied}.\n";
