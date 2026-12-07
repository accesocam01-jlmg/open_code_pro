<?php
declare(strict_types=1);

namespace App\Services;

final class ProjectScaffolder
{
    /** @return array{path:string,created:array<string>} */
    public static function generate(array $project): array
    {
        $path = trim((string) ($project['local_path'] ?? ''));
        if ($path === '') {
            throw new \RuntimeException('El proyecto no tiene ruta local definida.');
        }
        if (!str_starts_with($path, '/')) {
            throw new \RuntimeException('La ruta local debe ser absoluta.');
        }
        $path = rtrim($path, '/');
        if (is_dir($path)) {
            $items = array_values(array_diff(scandir($path) ?: [], ['.', '..']));
            if ($items !== []) {
                throw new \RuntimeException('La ruta ya existe y no está vacía. Por seguridad no se sobrescribe.');
            }
        } else {
            if (!@mkdir($path, 0775, true) && !is_dir($path)) {
                throw new \RuntimeException('No se pudo crear el directorio: ' . $path);
            }
        }

        $type = (string) ($project['project_type'] ?? 'other');
        $name = (string) ($project['name'] ?? 'Proyecto');
        $created = [];
        $write = static function (string $file, string $content) use (&$created): void {
            $dir = dirname($file);
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            if (file_exists($file)) return;
            file_put_contents($file, $content);
            $created[] = $file;
        };

        $readme = "# {$name}\n\n" . (trim((string)($project['description'] ?? '')) ?: 'Proyecto generado por OpenCode Enterprise.') . "\n\n## Tipo\n{$type}\n";
        $write($path . '/README.md', $readme);
        $write($path . '/.gitignore', ".env\nvendor/\nnode_modules/\n__pycache__/\n*.log\n.DS_Store\nstorage/\n");

        switch ($type) {
            case 'php':
            case 'erp':
            case 'crm':
            case 'ecommerce':
                $write($path . '/public/index.php', "<?php\ndeclare(strict_types=1);\nrequire __DIR__ . '/../app/bootstrap.php';\necho 'OK';\n");
                $write($path . '/app/bootstrap.php', "<?php\ndeclare(strict_types=1);\n// Bootstrap del proyecto {$name}\n");
                $write($path . '/config/.gitkeep', "");
                $write($path . '/database/migrations/.gitkeep', "");
                $write($path . '/tests/.gitkeep', "");
                $write($path . '/docs/architecture.md', "# Arquitectura\n\nPendiente.\n");
                break;
            case 'laravel':
                $write($path . '/docs/setup.md', "# Setup Laravel\n\nEjecutar en este directorio (cuando se apruebe):\n\ncomposer create-project laravel/laravel .\n\nConfigurar .env y DB.\n");
                $write($path . '/database/.gitkeep', "");
                break;
            case 'python':
            case 'fastapi':
            case 'django':
                $write($path . '/app/__init__.py', "");
                $write($path . '/app/main.py', "def main():\n    print('OK')\n\nif __name__ == '__main__':\n    main()\n");
                $write($path . '/requirements.txt', $type === 'fastapi' ? "fastapi\nuvicorn\n" : ($type === 'django' ? "django\n" : ""));
                $write($path . '/tests/test_smoke.py', "def test_smoke():\n    assert True\n");
                $write($path . '/docs/setup.md', "# Setup Python\n\npython3 -m venv .venv\nsource .venv/bin/activate\npip install -r requirements.txt\n");
                break;
            case 'html':
            case 'javascript':
                $write($path . '/index.html', "<!doctype html>\n<html lang=\"es\">\n<head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><title>{$name}</title><link rel=\"stylesheet\" href=\"assets/css/app.css\"></head>\n<body><main class=\"container\"><h1>{$name}</h1><p>Proyecto generado.</p></main><script src=\"assets/js/app.js\"></script></body></html>\n");
                $write($path . '/assets/css/app.css', "body{font-family:system-ui;margin:0;padding:2rem;line-height:1.5}.container{max-width:960px;margin:0 auto}\n");
                $write($path . '/assets/js/app.js', "console.log('{$name}');\n");
                break;
            case 'api':
                $write($path . '/public/index.php', "<?php\ndeclare(strict_types=1);\nheader('Content-Type: application/json; charset=utf-8');\necho json_encode(['status'=>'ok','service'=>'{$name}']);\n");
                $write($path . '/openapi.yaml', "openapi: 3.0.3\ninfo:\n  title: {$name}\n  version: 0.1.0\npaths:\n  /health:\n    get:\n      responses:\n        '200':\n          description: OK\n");
                $write($path . '/docs/api.md', "# API\n\nDocumentar endpoints aquí.\n");
                break;
            default:
                $write($path . '/docs/notes.md', "# Notas\n\n");
                break;
        }

        return ['path' => $path, 'created' => $created];
    }
}
