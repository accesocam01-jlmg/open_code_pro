<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class ProfileController extends BaseController
{
    public function show(): void
    {
        $this->render('profile/show', [
            'title' => 'Mi perfil · ' . config('app.name'),
            'pageTitle' => 'Mi perfil',
            'pageSubtitle' => 'Datos de tu cuenta y seguridad de acceso.',
        ]);
    }

    public function update(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        $data = $this->validateOrRedirect(
            $_POST,
            [
                'name' => 'required|max:120',
                'email' => 'required|email|max:190|unique:users,email,' . (int) $user['id'],
            ],
            ['name' => 'Nombre', 'email' => 'Correo'],
            'profile',
            ['name', 'email']
        );

        Database::update('users', [
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $user['id']]);

        audit('profile_updated', 'user', (int) $user['id'], 'Perfil actualizado');
        flash('success', 'Tus datos se actualizaron correctamente.');
        redirect('profile');
    }

    public function passwordForm(): void
    {
        $this->render('profile/password', [
            'title' => 'Cambiar contraseña · ' . config('app.name'),
            'pageTitle' => 'Cambiar contraseña',
            'pageSubtitle' => 'Actualiza tu contraseña de acceso.',
        ]);
    }

    public function passwordUpdate(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        $data = $this->validateOrRedirect(
            $_POST,
            [
                'current_password' => 'required',
                'password' => 'required|min:10|confirmed',
            ],
            [
                'current_password' => 'Contraseña actual',
                'password' => 'Nueva contraseña',
            ],
            'profile/password',
            ['current_password', 'password']
        );

        if (!password_verify((string) $data['current_password'], (string) $user['password_hash'])) {
            flash('danger', 'La contraseña actual no es correcta.');
            flash_input(['_keep' => true]);
            redirect('profile/password');
        }

        Database::update('users', [
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'must_change_password' => 0,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $user['id']]);

        audit('password_changed', 'user', (int) $user['id'], 'Contraseña actualizada por el usuario');
        flash('success', 'Contraseña actualizada. Ya puedes usar la plataforma.');
        redirect('');
    }
}
