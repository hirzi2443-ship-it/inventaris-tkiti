<?php
// includes/auth_middleware.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('403 Forbidden - Akses langsung ke file ini tidak diizinkan.');
}

require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/functions.php';

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        redirect('auth/login.php');
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    $userRole = $_SESSION['user']['role'] ?? '';

    if (!in_array($userRole, $allowedRoles, true)) {
        set_flash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk halaman atau aksi tersebut.');
        redirect('dashboard.php');
    }
}

function redirect_if_authenticated(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}