<?php
// modules/maintenance/edit.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM asset_logs WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$log = $stmt->fetch();

if (!$log) {
    set_flash('danger', 'Data transaksi tidak ditemukan.');
    redirect('modules/maintenance/index.php');
}

$myId = (int) current_user()['id'];
if (!is_admin() && ((int) $log['user_id'] !== $myId || $log['status_transaksi'] !== 'Menunggu')) {
    set_flash('danger', 'Anda tidak memiliki izin mengubah transaksi ini.');
    redirect('modules/maintenance/index.php');
}

$pageTitle  = 'Edit / Proses Transaksi';
$activeMenu = 'maintenance';
$errors     = [];
$old        = $log;

$assets      = $pdo->query('SELECT id, kode_aset, nama_aset FROM assets ORDER BY nama_aset ASC')->fetchAll();
$jenisList   = ['Peminjaman', 'Pemeliharaan', 'Laporan Kerusakan'];
$statusList  = ['Menunggu', 'Disetujui', 'Ditolak', 'Berlangsung', 'Selesai'];
$kondisiList = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Dalam Perbaikan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        $old['asset_id']                = trim($_POST['asset_id'] ?? (string) $log['asset_id']);
        $old['jenis_aktivitas']         = trim($_POST['jenis_aktivitas'] ?? $log['jenis_aktivitas']);
        $old['tanggal_mulai']           = trim($_POST['tanggal_mulai'] ?? '');
        $old['tanggal_selesai_rencana'] = trim($_POST['tanggal_selesai_rencana'] ?? '');
        $old['keperluan_atau_keluhan']  = trim($_POST['keperluan_atau_keluhan'] ?? '');

        if (is_admin()) {
            $old['status_transaksi']       = trim($_POST['status_transaksi'] ?? $log['status_transaksi']);
            $old['tindakan_perbaikan']     = trim($_POST['tindakan_perbaikan'] ?? '');
            $old['tanggal_selesai_aktual'] = trim($_POST['tanggal_selesai_aktual'] ?? '');
            $kondisiAsetBaru               = trim($_POST['kondisi_aset_baru'] ?? '');
        }

        if ($old['tanggal_mulai'] === '' || $old['keperluan_atau_keluhan'] === '' || !in_array($old['jenis_aktivitas'], $jenisList, true)) {
            $errors[] = 'Lengkapi data transaksi dengan benar.';
        }
        if (is_admin() && !in_array($old['status_transaksi'], $statusList, true)) {
            $errors[] = 'Status transaksi tidak valid.';
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                if (is_admin()) {
                    $upd = $pdo->prepare(
                        'UPDATE asset_logs
                         SET asset_id = :asset, jenis_aktivitas = :jenis, tanggal_mulai = :mulai,
                             tanggal_selesai_rencana = :rencana, tanggal_selesai_aktual = :aktual,
                             keperluan_atau_keluhan = :ket, tindakan_perbaikan = :tindakan,
                             status_transaksi = :status, diproses_oleh = :admin_id
                         WHERE id = :id'
                    );
                    $upd->execute([
                        ':asset'    => (int) $old['asset_id'],
                        ':jenis'    => $old['jenis_aktivitas'],
                        ':mulai'    => $old['tanggal_mulai'],
                        ':rencana'  => $old['tanggal_selesai_rencana'] !== '' ? $old['tanggal_selesai_rencana'] : null,
                        ':aktual'   => $old['tanggal_selesai_aktual'] !== '' ? $old['tanggal_selesai_aktual'] : null,
                        ':ket'      => $old['keperluan_atau_keluhan'],
                        ':tindakan' => $old['tindakan_perbaikan'] !== '' ? $old['tindakan_perbaikan'] : null,
                        ':status'   => $old['status_transaksi'],
                        ':admin_id' => $myId,
                        ':id'       => $id,
                    ]);

                    // Sinkronisasi otomatis status aset
                    $newStatusAset = null;
                    if (in_array($old['status_transaksi'], ['Disetujui', 'Berlangsung'], true)) {
                        $newStatusAset = ($old['jenis_aktivitas'] === 'Peminjaman') ? 'Dipinjam' : 'Maintenance';
                    } elseif (in_array($old['status_transaksi'], ['Selesai', 'Ditolak'], true)) {
                        $newStatusAset = 'Tersedia';
                    }

                    if ($newStatusAset !== null) {
                        $pdo->prepare('UPDATE assets SET status_ketersediaan = :st WHERE id = :aid')
                            ->execute([':st' => $newStatusAset, ':aid' => (int) $old['asset_id']]);
                    }
                    if ($kondisiAsetBaru !== '' && in_array($kondisiAsetBaru, $kondisiList, true)) {
                        $pdo->prepare('UPDATE assets SET kondisi = :kon WHERE id = :aid')
                            ->execute([':kon' => $kondisiAsetBaru, ':aid' => (int) $old['asset_id']]);
                    }
                } else {
                    $upd = $pdo->prepare(
                        'UPDATE asset_logs
                         SET asset_id = :asset, jenis_aktivitas = :jenis, tanggal_mulai = :mulai,
                             tanggal_selesai_rencana = :rencana, keperluan_atau_keluhan = :ket
                         WHERE id = :id AND user_id = :uid'
                    );
                    $upd->execute([
                        ':asset'   => (int) $old['asset_id'],
                        ':jenis'   => $old['jenis_aktivitas'],
                        ':mulai'   => $old['tanggal_mulai'],
                        ':rencana' => $old['tanggal_selesai_rencana'] !== '' ? $old['tanggal_selesai_rencana'] : null,
                        ':ket'     => $old['keperluan_atau_keluhan'],
                        ':id'      => $id,
                        ':uid'     => $myId,
                    ]);
                }

                $pdo->commit();
                set_flash('success', 'Data transaksi berhasil diperbarui.');
                redirect('modules/maintenance/index.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Gagal memperbarui transaksi.';
            }
        }
    }
}

$csrfToken = generate_csrf_token();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card rounded-3 p-4">
            <h5 class="fw-bold mb-3">Edit / Proses Transaksi: <?= e($log['kode_transaksi']) ?></h5>
            <?php if ($errors): ?>
                <div class="alert alert-danger small"><ul class="mb-0 ps-3"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Perangkat *</label>
                    <select name="asset_id" class="form-select" required>
                        <?php foreach ($assets as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === (int) $old['asset_id'] ? 'selected' : '' ?>>
                                <?= e($a['kode_aset'] . ' - ' . $a['nama_aset']) ?>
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
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= e((string) $old['tanggal_mulai']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Target Selesai</label>
                        <input type="date" name="tanggal_selesai_rencana" class="form-control" value="<?= e((string) ($old['tanggal_selesai_rencana'] ?? '')) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keperluan / Keluhan *</label>
                    <textarea name="keperluan_atau_keluhan" class="form-control" rows="2" required><?= e((string) $old['keperluan_atau_keluhan']) ?></textarea>
                </div>

                <?php if (is_admin()): ?>
                    <hr>
                    <h6 class="fw-bold text-primary mb-3">Panel Verifikasi Admin</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Status Transaksi</label>
                            <select name="status_transaksi" class="form-select">
                                <?php foreach ($statusList as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $old['status_transaksi'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Tanggal Selesai Aktual</label>
                            <input type="date" name="tanggal_selesai_aktual" class="form-control" value="<?= e((string) ($old['tanggal_selesai_aktual'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Update Kondisi Aset (Opsional)</label>
                            <select name="kondisi_aset_baru" class="form-select">
                                <option value="">-- Tidak Diubah --</option>
                                <?php foreach ($kondisiList as $kon): ?>
                                    <option value="<?= e($kon) ?>"><?= e($kon) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan / Tindakan Perbaikan</label>
                        <textarea name="tindakan_perbaikan" class="form-control" rows="2" placeholder="Misal: Penggantian RAM, reset konfigurasi router, atau catatan pengembalian"><?= e((string) ($old['tindakan_perbaikan'] ?? '')) ?></textarea>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-end gap-2 mt-2">
                    <a href="<?= e(base_url('modules/maintenance/index.php')) ?>" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>