<?php
// dashboard.php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_middleware.php';

require_login();

$pageTitle  = is_admin() ? 'Dashboard Administrator' : 'Beranda Pengguna';
$activeMenu = 'dashboard';
$myId       = (int) current_user()['id'];

if (is_admin()) {
    // === DATA KHUSUS ADMIN ===
    $totalAset      = (int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn();
    $asetBaik       = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE kondisi = 'Baik'")->fetchColumn();
    $asetRusak      = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE kondisi IN ('Rusak Ringan', 'Rusak Berat', 'Dalam Perbaikan')")->fetchColumn();
    $menungguProses = (int) $pdo->query("SELECT COUNT(*) FROM asset_logs WHERE status_transaksi = 'Menunggu'")->fetchColumn();
    $totalLokasi    = (int) $pdo->query('SELECT COUNT(*) FROM locations')->fetchColumn();
    $totalUsers     = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();

    $kondisiRows    = $pdo->query('SELECT kondisi, COUNT(*) AS total FROM assets GROUP BY kondisi')->fetchAll();
    $kondisiLabels  = array_column($kondisiRows, 'kondisi');
    $kondisiTotals  = array_map('intval', array_column($kondisiRows, 'total'));

    $kategoriRows   = $pdo->query('SELECT kategori, COUNT(*) AS total FROM assets GROUP BY kategori ORDER BY total DESC')->fetchAll();
    $kategoriLabels = array_column($kategoriRows, 'kategori');
    $kategoriTotals = array_map('intval', array_column($kategoriRows, 'total'));

    // Antrean pengajuan yang butuh persetujuan Admin
    $pendingLogs = $pdo->query(
        "SELECT l.id, l.kode_transaksi, l.jenis_aktivitas, l.tanggal_mulai, l.keperluan_atau_keluhan,
                a.kode_aset, a.nama_aset, u.nama_lengkap
         FROM asset_logs l
         JOIN assets a ON l.asset_id = a.id
         JOIN users u ON l.user_id = u.id
         WHERE l.status_transaksi = 'Menunggu'
         ORDER BY l.created_at ASC
         LIMIT 6"
    )->fetchAll();
} else {
    // === DATA KHUSUS USER (TEKNISI / STAF / DOSEN) ===
    $asetTersedia = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status_ketersediaan = 'Tersedia'")->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM asset_logs WHERE user_id = :id AND status_transaksi = 'Menunggu'");
    $stmt->execute([':id' => $myId]);
    $ajuanMenunggu = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM asset_logs WHERE user_id = :id AND status_transaksi IN ('Disetujui', 'Berlangsung')");
    $stmt->execute([':id' => $myId]);
    $ajuanAktif = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM asset_logs WHERE user_id = :id AND status_transaksi = 'Selesai'");
    $stmt->execute([':id' => $myId]);
    $ajuanSelesai = (int) $stmt->fetchColumn();

    // Grafik ketersediaan aset untuk User
    $statusRows   = $pdo->query('SELECT status_ketersediaan, COUNT(*) AS total FROM assets GROUP BY status_ketersediaan')->fetchAll();
    $statusLabels = array_column($statusRows, 'status_ketersediaan');
    $statusTotals = array_map('intval', array_column($statusRows, 'total'));

    // Pengajuan terbaru milik User sendiri
    $stmtLogs = $pdo->prepare(
        'SELECT l.id, l.kode_transaksi, l.jenis_aktivitas, l.tanggal_mulai, l.status_transaksi,
                a.kode_aset, a.nama_aset
         FROM asset_logs l
         JOIN assets a ON l.asset_id = a.id
         WHERE l.user_id = :uid
         ORDER BY l.created_at DESC
         LIMIT 6'
    );
    $stmtLogs->execute([':uid' => $myId]);
    $myLogs = $stmtLogs->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if (is_admin()): ?>
    <!-- ========================================================= -->
    <!-- TAMPILAN KHUSUS ADMINISTRATOR                             -->
    <!-- ========================================================= -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 animate-enter">
        <div>
            <span class="badge bg-dark text-warning mb-1"><i class="bi bi-shield-check me-1"></i> Mode Administrator</span>
            <h3 class="fw-bold mb-1">Dashboard Tata Kelola & Audit Aset</h3>
            <p class="text-muted mb-0">Kontrol penuh inventaris, ruangan, verifikasi pengajuan, dan manajemen pengguna.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('modules/assets/create.php')) ?>" class="btn btn-dark btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Tambah Aset
            </a>
            <a href="<?= e(base_url('modules/locations/create.php')) ?>" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-building-add me-1"></i> Tambah Lokasi
            </a>
            <a href="<?= e(base_url('modules/users/index.php')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people me-1"></i> Kelola User (<?= $totalUsers ?>)
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3 animate-enter animate-delay-1">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-primary card-interactive">
                <div class="text-muted small fw-semibold">Total Aset Terdaftar</div>
                <div class="fs-2 fw-bold text-primary count-up" data-target="<?= $totalAset ?>"><?= $totalAset ?></div>
                <div class="small text-muted">Tersebar di <?= $totalLokasi ?> ruangan</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-2">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-success card-interactive">
                <div class="text-muted small fw-semibold">Aset Kondisi Baik</div>
                <div class="fs-2 fw-bold text-success count-up" data-target="<?= $asetBaik ?>"><?= $asetBaik ?></div>
                <div class="small text-muted">Layak operasional</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-3">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-danger card-interactive">
                <div class="text-muted small fw-semibold">Rusak / Maintenance</div>
                <div class="fs-2 fw-bold text-danger count-up" data-target="<?= $asetRusak ?>"><?= $asetRusak ?></div>
                <div class="small text-muted">Perlu tindak lanjut</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-4">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-warning card-interactive">
                <div class="text-muted small fw-semibold">Menunggu Persetujuan</div>
                <div class="fs-2 fw-bold text-warning count-up" data-target="<?= $menungguProses ?>"><?= $menungguProses ?></div>
                <div class="small text-muted">Antrean verifikasi Admin</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-5 animate-enter animate-delay-1">
            <div class="card rounded-3 p-3 h-100 card-interactive">
                <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-1 text-primary"></i> Kondisi Perangkat</h6>
                <?php if (empty($kondisiLabels)): ?>
                    <p class="text-muted small my-auto text-center py-5">Belum ada data aset.</p>
                <?php else: ?>
                    <div style="max-height: 240px;" class="d-flex justify-content-center">
                        <canvas id="chartKondisi"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-7 animate-enter animate-delay-2">
            <div class="card rounded-3 p-3 h-100 card-interactive">
                <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart me-1 text-primary"></i> Distribusi Aset per Kategori</h6>
                <?php if (empty($kategoriLabels)): ?>
                    <p class="text-muted small my-auto text-center py-5">Belum ada data aset.</p>
                <?php else: ?>
                    <div style="max-height: 240px;">
                        <canvas id="chartKategori"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Antrean Verifikasi Khusus Admin -->
    <div class="card rounded-3 animate-enter animate-delay-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-inbox-fill me-1 text-danger"></i> Antrean Pengajuan Menunggu Verifikasi
            </h6>
            <a href="<?= e(base_url('modules/maintenance/index.php')) ?>" class="btn btn-sm btn-link text-decoration-none">Kelola Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Kode</th>
                        <th>Perangkat</th>
                        <th>Jenis & Keluhan</th>
                        <th>Pemohon</th>
                        <th>Tgl Mulai</th>
                        <th class="text-end">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($pendingLogs)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingLogs as $p): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($p['kode_transaksi']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($p['nama_aset']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($p['kode_aset']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark mb-1"><?= e($p['jenis_aktivitas']) ?></span>
                                    <div class="text-muted"><?= e($p['keperluan_atau_keluhan']) ?></div>
                                </td>
                                <td><?= e($p['nama_lengkap']) ?></td>
                                <td><?= e($p['tanggal_mulai']) ?></td>
                                <td class="text-end">
                                    <a href="<?= e(base_url('modules/maintenance/edit.php?id=' . (int) $p['id'])) ?>" class="btn btn-primary btn-sm">
                                        <i class="bi bi-check2-square me-1"></i> Proses
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- ========================================================= -->
    <!-- TAMPILAN KHUSUS USER (TEKNISI / STAF / DOSEN)             -->
    <!-- ========================================================= -->
    <div class="p-4 rounded-4 text-white mb-4 shadow-sm animate-enter"
         style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white text-dark mb-2">Portal Layanan Lab TKITI</span>
                <h3 class="fw-bold mb-1">Halo, <?= e(current_user()['nama_lengkap']) ?>!</h3>
                <p class="mb-0 opacity-75">Cek ketersediaan perangkat lab, ajukan peminjaman, atau laporkan kerusakan perangkat.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(base_url('modules/maintenance/create.php')) ?>" class="btn btn-light fw-semibold text-dark">
                    <i class="bi bi-plus-circle me-1"></i> Ajukan Pinjam / Lapor
                </a>
                <a href="<?= e(base_url('modules/assets/index.php')) ?>" class="btn btn-outline-light">
                    <i class="bi bi-search me-1"></i> Cari Perangkat
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3 animate-enter animate-delay-1">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-success card-interactive">
                <div class="text-muted small fw-semibold">Aset Siap Dipinjam</div>
                <div class="fs-2 fw-bold text-success count-up" data-target="<?= $asetTersedia ?>"><?= $asetTersedia ?></div>
                <div class="small text-muted">Status tersedia di lab</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-2">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-warning card-interactive">
                <div class="text-muted small fw-semibold">Pengajuan Menunggu</div>
                <div class="fs-2 fw-bold text-warning count-up" data-target="<?= $ajuanMenunggu ?>"><?= $ajuanMenunggu ?></div>
                <div class="small text-muted">Menunggu verifikasi Admin</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-3">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-primary card-interactive">
                <div class="text-muted small fw-semibold">Sedang Berlangsung</div>
                <div class="fs-2 fw-bold text-primary count-up" data-target="<?= $ajuanAktif ?>"><?= $ajuanAktif ?></div>
                <div class="small text-muted">Dipinjam / dalam perbaikan</div>
            </div>
        </div>
        <div class="col-6 col-lg-3 animate-enter animate-delay-4">
            <div class="card rounded-3 p-3 h-100 border-start border-4 border-secondary card-interactive">
                <div class="text-muted small fw-semibold">Riwayat Selesai</div>
                <div class="fs-2 fw-bold text-secondary count-up" data-target="<?= $ajuanSelesai ?>"><?= $ajuanSelesai ?></div>
                <div class="small text-muted">Total transaksi Anda</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5 animate-enter animate-delay-1">
            <div class="card rounded-3 p-3 h-100 card-interactive">
                <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-1 text-success"></i> Ketersediaan Aset Kampus</h6>
                <?php if (empty($statusLabels)): ?>
                    <p class="text-muted small my-auto text-center py-5">Belum ada data aset.</p>
                <?php else: ?>
                    <div style="max-height: 240px;" class="d-flex justify-content-center">
                        <canvas id="chartKetersediaan"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7 animate-enter animate-delay-2">
            <div class="card rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-journal-text me-1 text-success"></i> Pengajuan Terbaru Saya</h6>
                    <a href="<?= e(base_url('modules/maintenance/index.php')) ?>" class="btn btn-sm btn-link text-decoration-none">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Kode</th>
                                <th>Perangkat</th>
                                <th>Jenis</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (empty($myLogs)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">Anda belum pernah membuat pengajuan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($myLogs as $row): ?>
                                    <?php
                                    $badge = match ($row['status_transaksi']) {
                                        'Selesai'                    => 'bg-success',
                                        'Disetujui', 'Berlangsung'   => 'bg-primary',
                                        'Ditolak'                    => 'bg-danger',
                                        default                      => 'bg-warning text-dark',
                                    };
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($row['kode_transaksi']) ?></td>
                                        <td><?= e($row['nama_aset']) ?></td>
                                        <td><?= e($row['jenis_aktivitas']) ?></td>
                                        <td><span class="badge <?= $badge ?>"><?= e($row['status_transaksi']) ?></span></td>
                                        <td class="text-end">
                                            <?php if ($row['status_transaksi'] === 'Menunggu'): ?>
                                                <a href="<?= e(base_url('modules/maintenance/edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-outline-warning btn-sm">Ubah</a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const elKondisi = document.getElementById('chartKondisi');
if (elKondisi) {
    new Chart(elKondisi, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($kondisiLabels ?? []) ?>,
            datasets: [{
                data: <?= json_encode($kondisiTotals ?? []) ?>,
                backgroundColor: ['#198754', '#ffc107', '#dc3545', '#0dcaf0'],
                borderWidth: 2,
                hoverOffset: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            animation: { animateRotate: true, animateScale: true, duration: 1300, easing: 'easeOutQuart' }
        }
    });
}

const elKategori = document.getElementById('chartKategori');
if (elKategori) {
    new Chart(elKategori, {
        type: 'bar',
        data: {
            labels: <?= json_encode($kategoriLabels ?? []) ?>,
            datasets: [{
                label: 'Unit',
                data: <?= json_encode($kategoriTotals ?? []) ?>,
                backgroundColor: '#0f172a',
                hoverBackgroundColor: '#334155',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            animation: {
                duration: 1100,
                easing: 'easeOutQuart',
                delay: (ctx) => ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 110 : 0
            },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}

const elStatus = document.getElementById('chartKetersediaan');
if (elStatus) {
    new Chart(elStatus, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($statusLabels ?? []) ?>,
            datasets: [{
                data: <?= json_encode($statusTotals ?? []) ?>,
                backgroundColor: ['#0d9488', '#0d6efd', '#ffc107', '#6c757d'],
                borderWidth: 2,
                hoverOffset: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            animation: { animateRotate: true, animateScale: true, duration: 1300, easing: 'easeOutQuart' }
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>