<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id_user'], $_SESSION['user']['role']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id_user' => (int)$user['id_user'],
        'nama'    => $user['nama'],
        'email'   => $user['email'],
        'role'    => $user['role'],
    ];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== $role) {
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        if ($_SESSION['user']['role'] === 'admin') {
            redirect('admin/dashboard.php');
        }
        redirect('siswa/dashboard.php');
    }
}

function redirect_if_authenticated(): void
{
    if (is_logged_in()) {
        if ($_SESSION['user']['role'] === 'admin') {
            redirect('admin/dashboard.php');
        }
        redirect('siswa/dashboard.php');
    }
}
