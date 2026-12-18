<?php
// includes/header.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('403 Forbidden - Akses langsung ke file ini tidak diizinkan.');
}

$user       = current_user();
$flash      = get_flash();
$pageTitle  = $pageTitle ?? APP_NAME;
$activeMenu = $activeMenu ?? '';

$pendingCount = 0;
if (is_admin() && isset($pdo)) {
    $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM asset_logs WHERE status_transaksi = 'Menunggu'")->fetchColumn();
}

$navbarStyle = is_admin()
    ? 'background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);'
    : 'background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { letter-spacing: 0.3px; }
        .nav-link.active { font-weight: 600; color: #fff !important; background: rgba(255,255,255,0.18); border-radius: 6px; }
        .card { border: 0; box-shadow: 0 0.125rem 0.5rem rgba(15, 23, 42, 0.06); }
    </style>
    <link rel="stylesheet" href="<?= e(base_url('assets_static/css/animations.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top" style="<?= $navbarStyle ?>">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(base_url('dashboard.php')) ?>">
            <i class="bi <?= is_admin() ? 'bi-shield-lock-fill text-warning' : 'bi-hdd-network' ?>"></i>
            <span><?= e(APP_NAME) ?></span>
            <span class="badge <?= is_admin() ? 'bg-warning text-dark' : 'bg-light text-teal' ?>" style="font-size: 0.65rem; color: #0f766e;">
                <?= is_admin() ? 'ADMIN PANEL' : 'USER PORTAL' ?>
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link px-3 <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= e(base_url('dashboard.php')) ?>">
                        <i class="bi bi-speedometer2 me-1"></i> <?= is_admin() ? 'Dashboard' : 'Beranda' ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= $activeMenu === 'assets' ? 'active' : '' ?>" href="<?= e(base_url('modules/assets/index.php')) ?>">
                        <i class="bi bi-pc-display me-1"></i> <?= is_admin() ? 'Kelola Aset' : 'Katalog Aset' ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= $activeMenu === 'locations' ? 'active' : '' ?>" href="<?= e(base_url('modules/locations/index.php')) ?>">
                        <i class="bi bi-building me-1"></i> <?= is_admin() ? 'Kelola Lokasi' : 'Lokasi Lab' ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= $activeMenu === 'maintenance' ? 'active' : '' ?>" href="<?= e(base_url('modules/maintenance/index.php')) ?>">
                        <i class="bi bi-tools me-1"></i> <?= is_admin() ? 'Persetujuan & Maintenance' : 'Pengajuan Saya' ?>
                        <?php if (is_admin() && $pendingCount > 0): ?>
                            <span class="badge rounded-pill bg-danger ms-1"><?= $pendingCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if (is_admin()): ?>
                    <li class="nav-item">
                        <a class="nav-link px-3 <?= $activeMenu === 'users' ? 'active' : '' ?>" href="<?= e(base_url('modules/users/index.php')) ?>">
                            <i class="bi bi-people me-1"></i> Kelola User
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= $activeMenu === 'monitoring' ? 'active' : '' ?>" href="<?= e(base_url('monitoring.php')) ?>">
                        <i class="bi bi-activity me-1"></i> Live Monitor
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3 text-white">
                <div class="text-end lh-sm">
                    <div class="small fw-semibold"><?= e($user['nama_lengkap'] ?? '') ?></div>
                    <div class="opacity-75" style="font-size: 0.72rem;"><?= e($user['jabatan'] ?? '') ?></div>
                </div>
                <a href="<?= e(base_url('auth/logout.php')) ?>" class="btn btn-outline-light btn-sm"
                   onclick="return confirm('Yakin ingin keluar dari sistem?')">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($flash): ?>
        <?php
        $toastBg = match ($flash['type']) {
            'success' => 'text-bg-success',
            'danger'  => 'text-bg-danger',
            'warning' => 'text-bg-warning',
            default   => 'text-bg-primary',
        };
        $toastIcon = match ($flash['type']) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default   => 'bi-info-circle-fill',
        };
        ?>
        <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1085;">
            <div id="liveCrudToast" class="toast align-items-center <?= e($toastBg) ?> border-0 shadow-lg rounded-3 toast-animated" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2 fw-semibold">
                        <i class="bi <?= e($toastIcon) ?> fs-5"></i>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                    <button type="button" class="btn-close <?= $flash['type'] === 'warning' ? '' : 'btn-close-white' ?> me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-progress"></div>
            </div>
        </div>
    <?php endif; ?>