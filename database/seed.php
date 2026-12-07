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

$seedFiles = [
    __DIR__ . '/seeds/002_reference_data.sql',
];
foreach ($seedFiles as $file) {
    if (!is_file($file)) {
        continue;
    }
    echo '[seed] ' . basename($file) . "\n";
    oce_run_sql_file($pdo, $file);
}

$adminEmail = getenv('ADMIN_EMAIL') ?: 'admin@opencode.local';
$adminName = getenv('ADMIN_NAME') ?: 'Administrador';
$adminPassword = getenv('ADMIN_PASSWORD') ?: '';

$role = Database::fetch("SELECT id FROM roles WHERE slug = 'admin' LIMIT 1");
if ($role === null) {
    fwrite(STDERR, "No existe el rol admin. Ejecuta primero database/migrate.php y revisa el seed.\n");
    exit(1);
}

$existing = Database::fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$adminEmail]);
if ($existing !== null) {
    echo "[skip] El administrador {$adminEmail} ya existe.\n";
    exit(0);
}

if ($adminPassword === '') {
    $adminPassword = 'Oce-' . bin2hex(random_bytes(8)) . '!';
}
if (strlen($adminPassword) < 10) {
    fwrite(STDERR, "ADMIN_PASSWORD debe tener al menos 10 caracteres.\n");
    exit(1);
}

$id = Database::insert('users', [
    'name' => $adminName,
    'email' => mb_strtolower($adminEmail),
    'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
    'role_id' => (int) $role['id'],
    'status' => 'active',
    'must_change_password' => 1,
    'created_at' => gmdate('Y-m-d H:i:s'),
    'updated_at' => gmdate('Y-m-d H:i:s'),
]);

Database::insert('notifications', [
    'user_id' => $id,
    'type' => 'success',
    'title' => 'Bienvenido a OpenCode Enterprise',
    'message' => 'Tu cuenta de administrador esta lista. Cambia la contrasena inicial para continuar.',
    'link' => 'profile/password',
    'created_at' => gmdate('Y-m-d H:i:s'),
]);

$credentialsFile = getenv('CREDENTIALS_FILE') ?: '/root/.opencode-enterprise-credentials';
$credentials = "# OpenCode Enterprise - credenciales iniciales\n"
    . "# Generado: " . gmdate('c') . "\n"
    . "ADMIN_EMAIL={$adminEmail}\n"
    . "ADMIN_PASSWORD={$adminPassword}\n";
if (@file_put_contents($credentialsFile, $credentials, LOCK_EX) !== false) {
    @chmod($credentialsFile, 0600);
    echo "[cred] Credenciales guardadas en {$credentialsFile}\n";
}

echo "[ok  ] Administrador creado: {$adminEmail}\n";
echo "ADMIN_EMAIL={$adminEmail}\n";
echo "ADMIN_PASSWORD={$adminPassword}\n";
