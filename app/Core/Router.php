<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:array{0:class-string,1:string},permission:?string}> */
    private array $routes = [];

    public function get(string $pattern, array $handler, ?string $permission = null): void
    {
        $this->add('GET', $pattern, $handler, $permission);
    }

    public function post(string $pattern, array $handler, ?string $permission = null): void
    {
        $this->add('POST', $pattern, $handler, $permission);
    }

    public function add(string $method, string $pattern, array $handler, ?string $permission = null): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => '/' . trim($pattern, '/'),
            'handler' => $handler,
            'permission' => $permission,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        $path = '/' . trim($path, '/');
        if ($path === '//' || $path === '') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $regex = $this->compile($route['pattern']);
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            $this->authorize($route['permission']);

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            [$class, $action] = $route['handler'];
            if (!class_exists($class)) {
                throw new \RuntimeException('Controller not found: ' . $class);
            }
            $controller = new $class();
            if (!method_exists($controller, $action)) {
                throw new \RuntimeException('Action not found: ' . $class . '::' . $action);
            }
            $controller->{$action}($params);
            return;
        }

        abort(404, 'La ruta solicitada no existe.');
    }

    private function compile(string $pattern): string
    {
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $pattern
        );
        return '#^' . $regex . '$#';
    }

    private function authorize(?string $permission): void
    {
        if ($permission === 'public') {
            return;
        }

        if (!Auth::check()) {
            flash('warning', 'Inicia sesión para continuar.');
            redirect('login');
        }

        $user = Auth::user();
        if (!empty($user['must_change_password'])) {
            $allowed = ['profile/password', 'logout', 'api/health'];
            if (!in_array(current_route(), $allowed, true)) {
                flash('warning', 'Por seguridad, debes cambiar tu contraseña inicial antes de continuar.');
                redirect('profile/password');
            }
        }

        if ($permission !== null && !Auth::can($permission)) {
            abort(403, 'No tienes permisos para acceder a este módulo.');
        }
    }
}
