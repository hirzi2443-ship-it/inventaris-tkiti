<?php
// modules/users/action.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Permintaan tidak valid.');
    redirect('modules/users/index.php');
}

$action = $_POST['action'] ?? '';
$myId   = (int) current_user()['id'];

if ($action === 'create_user') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $jabatan  = trim($_POST['jabatan'] ?? '') ?: 'Staf / Teknisi';
    $role     = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';

    if ($nama === '' || !preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !in_array($role, ['admin', 'user'], true)) {
        set_flash('danger', 'Data akun tidak valid (username 4-30 huruf/angka, email valid, password min 6 karakter).');
        redirect('modules/users/index.php');
    }

    $dup = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
    $dup->execute([':u' => $username, ':e' => $email]);
    if ($dup->fetch()) {
        set_flash('warning', 'Username atau Email sudah terdaftar.');
        redirect('modules/users/index.php');
    }

    $stmt = $pdo->prepare('INSERT INTO users (nama_lengkap, username, email, password, role, jabatan) VALUES (:n, :u, :e, :p, :r, :j)');
    $stmt->execute([
        ':n' => $nama,
        ':u' => $username,
        ':e' => $email,
        ':p' => password_hash($password, PASSWORD_BCRYPT),
        ':r' => $role,
        ':j' => $jabatan,
    ]);
    set_flash('success', "Akun {$username} berhasil dibuat.");
    redirect('modules/users/index.php');
}

$targetId = (int) ($_POST['id'] ?? 0);
if ($targetId === $myId) {
    set_flash('warning', 'Anda tidak dapat mengubah role atau menonaktifkan akun Anda sendiri.');
    redirect('modules/users/index.php');
}

if ($action === 'toggle_role') {
    $pdo->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = :id")->execute([':id' => $targetId]);
    set_flash('success', 'Role pengguna berhasil diperbarui.');
} elseif ($action === 'toggle_active') {
    $pdo->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id')->execute([':id' => $targetId]);
    set_flash('success', 'Status aktif akun berhasil diperbarui.');
}

redirect('modules/users/index.php');