<?php
// auth/login.php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth_middleware.php';

redirect_if_authenticated();

$error = '';
$identifierInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid (CSRF). Silakan muat ulang halaman.';
    } else {
        $identifierInput = trim($_POST['identifier'] ?? '');
        $password        = $_POST['password'] ?? '';

        if ($identifierInput === '' || $password === '') {
            $error = 'Username/Email dan Password wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, nama_lengkap, username, email, password, role, jabatan, is_active
                 FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );
            $stmt->execute([
                ':username' => $identifierInput,
                ':email'    => $identifierInput,
            ]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $error = 'Username/Email atau Password salah.';
            } elseif ((int) $user['is_active'] !== 1) {
                $error = 'Akun Anda nonaktif. Hubungi Admin Lab TKITI.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);

                $_SESSION['user'] = [
                    'id'           => (int) $user['id'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'username'     => $user['username'],
                    'email'        => $user['email'],
                    'role'         => $user['role'],
                    'jabatan'      => $user['jabatan'],
                ];

                set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
                redirect('dashboard.php');
            }
        }
    }
}

$flash     = get_flash();
$csrfToken = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at top left, #0f766e 0%, #0f172a 60%, #020617 100%);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            animation: cardEntrance 0.6s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardEntrance {
            from { opacity: 0; transform: translateY(24px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Panggung 3D untuk Logo */
        .logo-3d-wrapper {
            perspective: 900px;
            display: inline-block;
            margin-bottom: 10px;
        }

        .logo-3d-emblem {
            width: 112px;
            height: 112px;
            border-radius: 28px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #ffffff 0%, #e6f7f7 100%);
            border: 2px solid rgba(13, 148, 136, 0.25);
            transform-style: preserve-3d;
            /* Ketebalan 3D bertumpuk (extrusion) */
            box-shadow:
                0 2px 0 #b2dfdb,
                0 4px 0 #80cbc4,
                0 6px 0 #4db6ac,
                0 8px 0 #26a69a,
                0 18px 30px rgba(15, 118, 110, 0.28);
            animation: float3D 4.5s ease-in-out infinite;
            transition: transform 0.12s ease-out, box-shadow 0.2s ease;
            overflow: hidden;
            cursor: pointer;
        }

        .logo-3d-emblem.is-hovered {
            animation: none;
            box-shadow:
                0 3px 0 #b2dfdb,
                0 6px 0 #80cbc4,
                0 9px 0 #4db6ac,
                0 12px 0 #0f766e,
                0 24px 38px rgba(15, 118, 110, 0.38);
        }

        .logo-3d-emblem img {
            width: 80%;
            height: 80%;
            object-fit: contain;
            /* Menghilangkan latar putih gambar agar menyatu dengan emblem 3D */
            mix-blend-mode: multiply;
            transform: translateZ(22px);
            pointer-events: none;
            user-select: none;
        }

        /* Kilau Cahaya Menyapu di Permukaan Emblem */
        .logo-3d-shine {
            position: absolute;
            inset: -40%;
            background: linear-gradient(
                115deg,
                transparent 35%,
                rgba(255, 255, 255, 0.65) 50%,
                transparent 65%
            );
            transform: translateX(-100%) rotate(15deg);
            animation: shineSweep 4.5s ease-in-out infinite;
            pointer-events: none;
        }

        /* Bayangan Lantai yang Mengikuti Gerakan Melayang */
        .logo-3d-shadow {
            width: 78px;
            height: 12px;
            margin: 14px auto 0;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(15, 118, 110, 0.35), transparent 72%);
            animation: shadowPulse 4.5s ease-in-out infinite;
        }

        @keyframes float3D {
            0%, 100% {
                transform: rotateX(6deg) rotateY(-8deg) translateY(0px);
            }
            50% {
                transform: rotateX(-5deg) rotateY(8deg) translateY(-8px);
            }
        }

        @keyframes shadowPulse {
            0%, 100% { transform: scale(1); opacity: 0.9; }
            50%      { transform: scale(0.84); opacity: 0.5; }
        }

        @keyframes shineSweep {
            0%, 55% { transform: translateX(-120%) rotate(15deg); }
            85%, 100% { transform: translateX(120%) rotate(15deg); }
        }

        .btn-teal {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            color: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-teal:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(13, 148, 136, 0.35);
        }
    </style>
</head>
<body class="d-flex align-items-center py-4">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card shadow-lg border-0 rounded-4" id="loginCard">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <!-- Logo 3D Interaktif -->
                        <div class="logo-3d-wrapper">
                            <div class="logo-3d-emblem mx-auto" id="logo3d">
                                <img src="<?= e(base_url('assets_static/img/logo-tkiti.png')) ?>" alt="Logo Lab TKITI">
                                <div class="logo-3d-shine"></div>
                            </div>
                            <div class="logo-3d-shadow"></div>
                        </div>

                        <h4 class="fw-bold mb-1 mt-2"><?= e(APP_NAME) ?></h4>
                        <p class="text-muted small mb-0">Inventaris Infrastruktur TI Kampus</p>
                    </div>

                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?> py-2 small"><?= e($flash['message']) ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username atau Email</label>
                            <input type="text" name="identifier" class="form-control" value="<?= e($identifierInput) ?>" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-teal w-100 fw-semibold py-2 rounded-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <span class="small text-muted">Belum punya akun?</span>
                        <a href="<?= e(base_url('auth/register.php')) ?>" class="small fw-semibold text-decoration-none text-success">Daftar Akun</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Interaksi 3D Logo mengikuti kursor mouse di area kartu login
const loginCard = document.getElementById('loginCard');
const logo3d    = document.getElementById('logo3d');

if (loginCard && logo3d && window.matchMedia('(hover: hover)').matches) {
    loginCard.addEventListener('mousemove', (e) => {
        const rect = logo3d.getBoundingClientRect();
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height / 2;
        const deltaX = Math.max(-1, Math.min(1, (e.clientX - centerX) / 180));
        const deltaY = Math.max(-1, Math.min(1, (e.clientY - centerY) / 180));

        const rotateX = -deltaY * 22;
        const rotateY = deltaX * 22;

        logo3d.classList.add('is-hovered');
        logo3d.style.transform = `rotateX(${rotateX.toFixed(1)}deg) rotateY(${rotateY.toFixed(1)}deg) scale(1.06)`;
    });

    loginCard.addEventListener('mouseleave', () => {
        logo3d.classList.remove('is-hovered');
        logo3d.style.transform = '';
    });
}
</script>
</body>
</html>