<?php
// modules/maintenance/create.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

$pageTitle  = 'Ajukan Peminjaman / Maintenance';
$activeMenu = 'maintenance';
$errors     = [];

$assets    = $pdo->query('SELECT id, kode_aset, nama_aset, status_ketersediaan FROM assets ORDER BY nama_aset ASC')->fetchAll();
$jenisList = ['Peminjaman', 'Pemeliharaan', 'Laporan Kerusakan'];

$old = [
    'asset_id'                => (string) ((int) ($_GET['asset_id'] ?? 0) ?: ''),
    'jenis_aktivitas'         => 'Peminjaman',
    'tanggal_mulai'           => date('Y-m-d'),
    'tanggal_selesai_rencana' => date('Y-m-d', strtotime('+3 days')),
    'keperluan_atau_keluhan'  => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        foreach ($old as $k => $v) {
            $old[$k] = trim($_POST[$k] ?? '');
        }

        if ($old['asset_id'] === '' || $old['tanggal_mulai'] === '' || $old['keperluan_atau_keluhan'] === '') {
            $errors[] = 'Perangkat, tanggal mulai, dan keperluan/keluhan wajib diisi.';
        }
        if (!in_array($old['jenis_aktivitas'], $jenisList, true)) {
            $errors[] = 'Jenis aktivitas tidak valid.';
        }

        if (empty($errors)) {
            $kodeTrx = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            $stmt = $pdo->prepare(
                'INSERT INTO asset_logs (kode_transaksi, asset_id, user_id, jenis_aktivitas, tanggal_mulai, tanggal_selesai_rencana, keperluan_atau_keluhan, status_transaksi)
                 VALUES (:kode, :asset, :uid, :jenis, :mulai, :rencana, :ket, :status)'
            );
            $stmt->execute([
                ':kode'    => $kodeTrx,
                ':asset'   => (int) $old['asset_id'],
                ':uid'     => (int) current_user()['id'],
                ':jenis'   => $old['jenis_aktivitas'],
                ':mulai'   => $old['tanggal_mulai'],
                ':rencana' => $old['tanggal_selesai_rencana'] !== '' ? $old['tanggal_selesai_rencana'] : null,
                ':ket'     => $old['keperluan_atau_keluhan'],
                ':status'  => 'Menunggu',
            ]);

            set_flash('success', "Pengajuan {$kodeTrx} berhasil dikirim dan menunggu verifikasi Admin.");
            redirect('modules/maintenance/index.php');
        }
    }
}

$csrfToken = generate_csrf_token();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card rounded-3 p-4">
            <h5 class="fw-bold mb-3">Form Peminjaman / Pemeliharaan / Laporan Kerusakan</h5>
            <?php if ($errors): ?>
                <div class="alert alert-danger small"><ul class="mb-0 ps-3"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Perangkat / Aset TI *</label>
                    <select name="asset_id" class="form-select" required>
                        <option value="">-- Pilih Aset --</option>
                        <?php foreach ($assets as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= (string) $a['id'] === $old['asset_id'] ? 'selected' : '' ?>>
                                <?= e($a['kode_aset'] . ' - ' . $a['nama_aset'] . ' (' . $a['status_ketersediaan'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Jenis Aktivitas *</label>
                        <select name="jenis_aktivitas" class="form-select">
                            <?php foreach ($jenisList as $j): ?>
                                <option value="<?= e($j) ?>" <?= $old['jenis_aktivitas'] === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Tanggal Mulai *</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= e($old['tanggal_mulai']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Target Selesai</label>
                        <input type="date" name="tanggal_selesai_rencana" class="form-control" value="<?= e($old['tanggal_selesai_rencana']) ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Keperluan Peminjaman / Keluhan Kerusakan *</label>
                    <textarea name="keperluan_atau_keluhan" class="form-control" rows="3" required><?= e($old['keperluan_atau_keluhan']) ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= e(base_url('modules/maintenance/index.php')) ?>" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>