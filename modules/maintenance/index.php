<?php
// modules/maintenance/index.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

$pageTitle  = is_admin() ? 'Persetujuan & Maintenance' : 'Daftar Pengajuan Saya';
$activeMenu = 'maintenance';

$jenis  = trim($_GET['jenis'] ?? '');
$status = trim($_GET['status'] ?? '');
$myId   = (int) current_user()['id'];

$sql = 'SELECT l.*, a.kode_aset, a.nama_aset, u.nama_lengkap, p.nama_lengkap AS nama_pemroses
        FROM asset_logs l
        JOIN assets a ON l.asset_id = a.id
        JOIN users u ON l.user_id = u.id
        LEFT JOIN users p ON l.diproses_oleh = p.id
        WHERE 1=1';
$params = [];

// User hanya melihat pengajuan miliknya sendiri; Admin melihat semua
if (!is_admin()) {
    $sql .= ' AND l.user_id = :my_id';
    $params[':my_id'] = $myId;
}

if ($jenis !== '') {
    $sql .= ' AND l.jenis_aktivitas = :jenis';
    $params[':jenis'] = $jenis;
}
if ($status !== '') {
    $sql .= ' AND l.status_transaksi = :status';
    $params[':status'] = $status;
}

$sql .= ' ORDER BY l.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$jenisList  = ['Peminjaman', 'Pemeliharaan', 'Laporan Kerusakan'];
$statusList = ['Menunggu', 'Disetujui', 'Ditolak', 'Berlangsung', 'Selesai'];
$csrfToken  = generate_csrf_token();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 animate-enter">
    <div>
        <h4 class="fw-bold mb-0"><?= is_admin() ? 'Persetujuan Peminjaman & Maintenance' : 'Daftar Pengajuan Saya' ?></h4>
        <small class="text-muted">
            <?= is_admin()
                ? 'Kelola seluruh riwayat peminjaman, laporan kerusakan, dan verifikasi pengajuan teknisi/staf.'
                : 'Pantau status peminjaman perangkat dan laporan kerusakan yang Anda ajukan.' ?>
        </small>
    </div>
    <a href="<?= e(base_url('modules/maintenance/create.php')) ?>" class="btn <?= is_admin() ? 'btn-dark' : 'btn-primary' ?> btn-sm">
        <i class="bi bi-plus-lg me-1"></i> <?= is_admin() ? 'Catat / Ajukan Baru' : 'Ajukan Pinjam / Lapor' ?>
    </a>
</div>

<!-- Filter Aktivitas & Status -->
<div class="card rounded-3 p-3 mb-3 animate-enter animate-delay-1">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Jenis Aktivitas</label>
            <select name="jenis" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                <?php foreach ($jenisList as $j): ?>
                    <option value="<?= e($j) ?>" <?= $jenis === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">Status Transaksi</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach ($statusList as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= e(base_url('modules/maintenance/index.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Data -->
<div class="card rounded-3 animate-enter animate-delay-2">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Kode</th>
                    <th>Perangkat</th>
                    <th>Aktivitas & Keterangan</th>
                    <?php if (is_admin()): ?><th>Pemohon</th><?php endif; ?>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 7 : 6 ?>" class="text-center text-muted py-4">
                            <?= is_admin() ? 'Belum ada data transaksi peminjaman atau maintenance.' : 'Anda belum memiliki pengajuan peminjaman atau laporan kerusakan.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $badgeStatus = match ($log['status_transaksi']) {
                            'Selesai'                  => 'bg-success',
                            'Disetujui', 'Berlangsung' => 'bg-primary',
                            'Ditolak'                  => 'bg-danger',
                            default                    => 'bg-warning text-dark',
                        };
                        $bisaEditUser = (!is_admin() && (int) $log['user_id'] === $myId && $log['status_transaksi'] === 'Menunggu');
                        ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= e($log['kode_transaksi']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($log['nama_aset']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= e($log['kode_aset']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border mb-1"><?= e($log['jenis_aktivitas']) ?></span>
                                <div><?= e($log['keperluan_atau_keluhan']) ?></div>
                                <?php if (!empty($log['tindakan_perbaikan'])): ?>
                                    <div class="text-success mt-1" style="font-size:0.75rem;">
                                        <strong>Tindakan:</strong> <?= e($log['tindakan_perbaikan']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <?php if (is_admin()): ?>
                                <td><?= e($log['nama_lengkap']) ?></td>
                            <?php endif; ?>
                            <td class="text-nowrap">
                                <div>Mulai: <?= e($log['tanggal_mulai']) ?></div>
                                <?php if ($log['tanggal_selesai_aktual']): ?>
                                    <div class="text-success" style="font-size:0.75rem;">Selesai: <?= e($log['tanggal_selesai_aktual']) ?></div>
                                <?php elseif ($log['tanggal_selesai_rencana']): ?>
                                    <div class="text-muted" style="font-size:0.75rem;">Target: <?= e($log['tanggal_selesai_rencana']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $badgeStatus ?>"><?= e($log['status_transaksi']) ?></span>
                                <?php if ($log['nama_pemroses']): ?>
                                    <div class="text-muted mt-1" style="font-size:0.7rem;">Oleh: <?= e($log['nama_pemroses']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (is_admin() || $bisaEditUser): ?>
                                    <a href="<?= e(base_url('modules/maintenance/edit.php?id=' . (int) $log['id'])) ?>"
                                       class="btn btn-outline-warning btn-sm" title="<?= is_admin() ? 'Proses / Edit' : 'Ubah Pengajuan' ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="<?= e(base_url('modules/maintenance/delete.php')) ?>"
                                          class="d-inline form-confirm"
                                          data-confirm="Hapus / batalkan transaksi <?= e($log['kode_transaksi']) ?>?">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $log['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus / Batalkan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Terkunci</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>