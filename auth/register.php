<?php
// auth/register.php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth_middleware.php';

redirect_if_authenticated();

$errors = [];
$old = ['nama_lengkap' => '', 'username' => '', 'email' => '', 'jabatan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid (CSRF). Silakan muat ulang halaman.';
    } else {
        $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
        $old['username']     = trim($_POST['username'] ?? '');
        $old['email']        = trim($_POST['email'] ?? '');
        $old['jabatan']      = trim($_POST['jabatan'] ?? '');
        $password            = $_POST['password'] ?? '';
        $passwordConfirm     = $_POST['password_confirm'] ?? '';

        if ($old['nama_lengkap'] === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $old['username'])) {
            $errors[] = 'Username harus 4-30 karakter (hanya huruf, angka, dan underscore).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $old['username'], ':e' => $old['email']]);

            if ($check->fetch()) {
                $errors[] = 'Username atau Email sudah terdaftar.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                $insert = $pdo->prepare(
                    'INSERT INTO users (nama_lengkap, username, email, password, role, jabatan)
                     VALUES (:nama, :username, :email, :password, :role, :jabatan)'
                );
                $insert->execute([
                    ':nama'     => $old['nama_lengkap'],
                    ':username' => $old['username'],
                    ':email'    => $old['email'],
                    ':password' => $hashedPassword,
                    ':role'     => 'user', // Default role User (Teknisi/Staf/Dosen)
                    ':jabatan'  => $old['jabatan'] !== '' ? $old['jabatan'] : 'Staf / Teknisi',
                ]);

                set_flash('success', 'Registrasi berhasil! Silakan login menggunakan akun Anda.');
                redirect('auth/login.php');
            }
        }
    }
}

$csrfToken = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); min-height: 100vh; }
    </style>
</head>
<body class="d-flex align-items-center py-4">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h4 class="fw-bold text-center mb-1">Registrasi Akun User</h4>
                    <p class="text-muted small text-center mb-4">Teknisi / Staf Lab / Dosen</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" value="<?= e($old['nama_lengkap']) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Username</label>
                                <input type="text" name="username" class="form-control" value="<?= e($old['username']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Jabatan / Unit</label>
                                <input type="text" name="jabatan" class="form-control" placeholder="Teknisi Lab" value="<?= e($old['jabatan']) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email Kampus</label>
                            <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label small fw-semibold">Konfirmasi Password</label>
                                <input type="password" name="password_confirm" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Daftar Sekarang</button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="<?= e(base_url('auth/login.php')) ?>" class="small text-decoration-none">Sudah punya akun? Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>