<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class UserController extends BaseController
{
    public function index(): void
    {
        $q = query_str('q');
        $role = query_str('role');
        $status = query_str('status');
        $page = max(1, query_int('page', 1));

        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($role !== '') {
            $where[] = 'r.slug = ?';
            $params[] = $role;
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE {$whereSql}",
            $params
        );
        $pager = paginate_data($total, $page, 15);

        $users = Database::fetchAll(
            "SELECT u.*, r.name AS role_name, r.slug AS role_slug
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE {$whereSql}
             ORDER BY u.name ASC
             LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $roles = Database::fetchAll('SELECT * FROM roles ORDER BY name');

        $this->render('users/index', [
            'title' => 'Usuarios · ' . config('app.name'),
            'pageTitle' => 'Usuarios',
            'pageSubtitle' => 'Cuentas, roles y estado de acceso.',
            'users' => $users,
            'roles' => $roles,
            'pager' => $pager,
            'filters' => ['q' => $q, 'role' => $role, 'status' => $status],
        ]);
    }

    public function create(): void
    {
        $this->render('users/form', [
            'title' => 'Nuevo usuario · ' . config('app.name'),
            'pageTitle' => 'Nuevo usuario',
            'pageSubtitle' => 'Crea una cuenta y asigna su rol.',
            'mode' => 'create',
            'userRow' => null,
            'roles' => Database::fetchAll('SELECT * FROM roles ORDER BY name'),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:120',
                'email' => 'required|email|max:190|unique:users,email',
                'role_id' => 'required|integer|exists:roles,id',
                'status' => 'required|in:active,suspended',
                'password' => 'required|min:10|confirmed',
            ],
            [
                'name' => 'Nombre',
                'email' => 'Correo',
                'role_id' => 'Rol',
                'status' => 'Estado',
                'password' => 'Contraseña',
            ],
            'users/create',
            ['name', 'email', 'role_id', 'status', 'password']
        );

        $id = Database::insert('users', [
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role_id' => (int) $data['role_id'],
            'status' => $data['status'],
            'must_change_password' => 1,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $this->notify($id, 'Bienvenido a OpenCode Enterprise', 'Un administrador creó tu cuenta. Al iniciar sesión deberás cambiar tu contraseña.', 'profile/password');
        audit('user_created', 'user', $id, 'Usuario creado: ' . $data['email']);
        flash('success', 'Usuario creado. Se le pedirá cambiar la contraseña en su primer acceso.');
        redirect('users');
    }

    public function edit(array $params): void
    {
        $userRow = $this->findOrFail($this->id($params));
        $this->render('users/form', [
            'title' => 'Editar usuario · ' . config('app.name'),
            'pageTitle' => 'Editar usuario',
            'pageSubtitle' => $userRow['email'],
            'mode' => 'edit',
            'userRow' => $userRow,
            'roles' => Database::fetchAll('SELECT * FROM roles ORDER BY name'),
        ]);
    }

    public function update(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $userRow = $this->findOrFail($id);
        $rules = [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190|unique:users,email,' . $id,
            'role_id' => 'required|integer|exists:roles,id',
            'status' => 'required|in:active,suspended',
            'password' => 'min:10|confirmed',
        ];
        $data = $this->validateOrRedirect(
            $_POST,
            $rules,
            [
                'name' => 'Nombre',
                'email' => 'Correo',
                'role_id' => 'Rol',
                'status' => 'Estado',
                'password' => 'Contraseña',
            ],
            'users/' . $id . '/edit',
            ['name', 'email', 'role_id', 'status', 'password']
        );

        $newRole = Database::fetch('SELECT * FROM roles WHERE id = ?', [(int) $data['role_id']]);
        $wasAdmin = ($userRow['role_slug'] ?? '') === 'admin';
        $willBeAdmin = ($newRole['slug'] ?? '') === 'admin';
        if ($wasAdmin && !$willBeAdmin && $this->adminCount() <= 1) {
            flash('danger', 'No puedes quitar el rol de administrador al último administrador activo.');
            redirect('users/' . $id . '/edit');
        }
        if ($id === $this->currentUserId() && $data['status'] !== 'active') {
            flash('danger', 'No puedes suspender tu propia cuenta.');
            redirect('users/' . $id . '/edit');
        }

        $update = [
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'role_id' => (int) $data['role_id'],
            'status' => $data['status'],
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if (($data['password'] ?? '') !== '') {
            $update['password_hash'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
            $update['must_change_password'] = 1;
        }

        Database::update('users', $update, 'id = ?', [$id]);
        audit('user_updated', 'user', $id, 'Usuario actualizado: ' . $data['email']);
        flash('success', 'Usuario actualizado.');
        redirect('users');
    }

    public function destroy(array $params): void
    {
        verify_csrf();
        $id = $this->id($params);
        $userRow = $this->findOrFail($id);

        if ($id === $this->currentUserId()) {
            flash('danger', 'No puedes eliminar tu propia cuenta.');
            redirect('users');
        }
        if (($userRow['role_slug'] ?? '') === 'admin' && $this->adminCount() <= 1) {
            flash('danger', 'No puedes eliminar al último administrador.');
            redirect('users');
        }

        Database::delete('users', 'id = ?', [$id]);
        audit('user_deleted', 'user', $id, 'Usuario eliminado: ' . $userRow['email']);
        flash('success', 'Usuario eliminado.');
        redirect('users');
    }

    private function findOrFail(int $id): array
    {
        $row = Database::fetch(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
            [$id]
        );
        if ($row === null) {
            abort(404, 'El usuario solicitado no existe.');
        }
        return $row;
    }

    private function adminCount(): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.slug = 'admin' AND u.status = 'active'"
        );
    }
}
