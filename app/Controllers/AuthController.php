<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

final class AuthController extends BaseController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('');
        }
        $this->render('auth/login', [
            'title' => 'Iniciar sesión · ' . config('app.name'),
            'pageTitle' => 'Iniciar sesión',
        ], 'auth');
    }

    public function login(): void
    {
        verify_csrf();
        $email = post_str('email');
        $password = (string) ($_POST['password'] ?? '');

        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            flash('danger', $result['error'] ?? 'No fue posible iniciar sesión.');
            flash_input(['email' => $email]);
            redirect('login');
        }

        flash('success', 'Bienvenido a ' . setting('platform_name', config('app.name')) . '.');
        redirect('');
    }

    public function logout(): void
    {
        verify_csrf();
        Auth::logout();
        flash('success', 'Tu sesión se cerró correctamente.');
        redirect('login');
    }
}
