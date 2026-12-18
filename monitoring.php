<?php
// monitoring.php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_middleware.php';

require_login();

$pageTitle  = 'Live Infrastructure Monitor';
$activeMenu = 'monitoring';

// Ambil ringkasan kesehatan per ruangan
$rooms = $pdo->query(
    "SELECT l.*,
            COUNT(a.id) AS total_aset,
            SUM(CASE WHEN a.kondisi = 'Baik' THEN 1 ELSE 0 END) AS total_baik,
            SUM(CASE WHEN a.kondisi IN ('Rusak Ringan', 'Rusak Berat', 'Dalam Perbaikan') THEN 1 ELSE 0 END) AS total_bermasalah,
            SUM(CASE WHEN a.status_ketersediaan IN ('Dipinjam', 'Maintenance') THEN 1 ELSE 0 END) AS total_sibuk
     FROM locations l
     LEFT JOIN assets a ON a.location_id = l.id
     GROUP BY l.id
     ORDER BY l.kode_ruangan ASC"
)->fetchAll();

// Ambil daftar aset dikelompokkan berdasarkan location_id untuk Modal Inspect
$allAssets = $pdo->query(
    'SELECT id, location_id, kode_aset, nama_aset, kategori, merek, kondisi, status_ketersediaan
     FROM assets
     ORDER BY kode_aset ASC'
)->fetchAll();

$assetsByRoom = [];
foreach ($allAssets as $a) {
    $assetsByRoom[(int) $a['location_id']][] = $a;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 animate-enter">
    <div>
        <h3 class="fw-bold mb-1 d-flex align-items-center gap-2">
            <span class="live-dot live-dot-success"></span>
            Live Infrastructure Health Monitor
        </h3>
        <p class="text-muted mb-0">Pemantauan visual kesiapan perangkat TI di setiap ruangan kampus secara real-time.</p>
    </div>
    <div class="d-flex gap-2 small">
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
            <span class="live-dot live-dot-success me-1"></span> Normal (&ge; 80%)
        </span>
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
            <span class="live-dot live-dot-warning me-1"></span> Perlu Cek (50-79%)
        </span>
        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
            <span class="live-dot live-dot-danger me-1"></span> Kritis (&lt; 50%)
        </span>
    </div>
</div>

<?php if (empty($rooms)): ?>
    <div class="alert alert-info">Belum ada data lokasi/ruangan untuk dipantau.</div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($rooms as $idx => $room): ?>
            <?php
            $total      = (int) $room['total_aset'];
            $baik       = (int) $room['total_baik'];
            $bermasalah = (int) $room['total_bermasalah'];
            $sibuk      = (int) $room['total_sibuk'];

            $healthPct = $total > 0 ? (int) round(($baik / $total) * 100) : 100;

            if ($total === 0) {
                $dotClass = 'live-dot-success';
                $barClass = 'bg-secondary';
                $statusLabel = 'Belum Ada Aset';
            } elseif ($healthPct >= 80 && $bermasalah === 0) {
                $dotClass = 'live-dot-success';
                $barClass = 'bg-success';
                $statusLabel = 'Optimal';
            } elseif ($healthPct >= 50) {
                $dotClass = 'live-dot-warning';
                $barClass = 'bg-warning';
                $statusLabel = 'Perlu Perhatian';
            } else {
                $dotClass = 'live-dot-danger';
                $barClass = 'bg-danger';
                $statusLabel = 'Kritis';
            }

            $delayClass = 'animate-delay-' . (($idx % 4) + 1);
            ?>
            <div class="col-md-6 col-lg-4 animate-enter <?= $delayClass ?>">
                <div class="card rounded-4 p-4 h-100 card-interactive">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-primary-subtle text-primary mb-1"><?= e($room['kode_ruangan']) ?></span>
                            <h5 class="fw-bold mb-0"><?= e($room['nama_ruangan']) ?></h5>
                            <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($room['gedung']) ?></small>
                        </div>
                        <div class="d-flex align-items-center gap-2" title="Status: <?= e($statusLabel) ?>">
                            <span class="live-dot <?= $dotClass ?>"></span>
                        </div>
                    </div>

                    <div class="my-3">
                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                            <span>Kesehatan Infrastruktur</span>
                            <span><?= $total > 0 ? $healthPct . '%' : 'N/A' ?> (<?= e($statusLabel) ?>)</span>
                        </div>
                        <div class="progress rounded-pill" style="height: 10px;">
                            <div class="progress-bar <?= $barClass ?> progress-bar-animated-width"
                                 role="progressbar"
                                 data-width="<?= $total > 0 ? $healthPct : 0 ?>%"></div>
                        </div>
                    </div>

                    <div class="row text-center g-2 bg-light rounded-3 p-2 mb-3 small">
                        <div class="col-4 border-end">
                            <div class="fw-bold fs-6 text-primary count-up" data-target="<?= $total ?>"><?= $total ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;">Total Unit</div>
                        </div>
                        <div class="col-4 border-end">
                            <div class="fw-bold fs-6 text-success count-up" data-target="<?= $baik ?>"><?= $baik ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;">Baik</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-6 text-danger count-up" data-target="<?= $bermasalah ?>"><?= $bermasalah ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;">Bermasalah</div>
                        </div>
                    </div>

                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top small">
                        <span class="text-muted">PJ: <strong><?= e($room['penanggung_jawab']) ?></strong></span>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary rounded-pill px-3 btn-inspect-room"
                                data-room-id="<?= (int) $room['id'] ?>"
                                data-room-name="<?= e($room['nama_ruangan']) ?>"
                                data-room-gedung="<?= e($room['gedung']) ?>">
                            <i class="bi bi-search me-1"></i> Inspect (<?= $total ?>)
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Interaktif Detail Perangkat per Ruangan -->
<div class="modal fade" id="inspectRoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header bg-primary text-white rounded-top-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalRoomTitle">Daftar Perangkat</h5>
                    <small class="opacity-75" id="modalRoomSubtitle"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3" id="modalRoomBody"></div>
            <div class="modal-footer bg-light rounded-bottom-4">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
const assetsByRoom = <?= json_encode($assetsByRoom, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const createMaintenanceUrl = <?= json_encode(base_url('modules/maintenance/create.php')) ?>;

document.querySelectorAll('.btn-inspect-room').forEach((btn) => {
    btn.addEventListener('click', () => {
        const roomId     = btn.getAttribute('data-room-id');
        const roomName   = btn.getAttribute('data-room-name');
        const roomGedung = btn.getAttribute('data-room-gedung');
        const list       = assetsByRoom[roomId] || [];

        document.getElementById('modalRoomTitle').textContent = roomName;
        document.getElementById('modalRoomSubtitle').textContent = roomGedung + ' — ' + list.length + ' perangkat terdaftar';

        const body = document.getElementById('modalRoomBody');
        if (list.length === 0) {
            body.innerHTML = '<div class="text-center text-muted py-4">Belum ada perangkat yang ditempatkan di ruangan ini.</div>';
        } else {
            let rows = list.map((item) => {
                const badgeClass = item.kondisi === 'Baik' ? 'bg-success'
                    : (item.kondisi === 'Dalam Perbaikan' ? 'bg-info text-dark'
                    : (item.kondisi === 'Rusak Ringan' ? 'bg-warning text-dark' : 'bg-danger'));

                return `
                    <tr>
                        <td class="fw-semibold text-nowrap">${escapeHtml(item.kode_aset)}</td>
                        <td>
                            <div class="fw-semibold">${escapeHtml(item.nama_aset)}</div>
                            <div class="text-muted small">${escapeHtml(item.kategori)} &bull; ${escapeHtml(item.merek)}</div>
                        </td>
                        <td><span class="badge ${badgeClass}">${escapeHtml(item.kondisi)}</span></td>
                        <td><span class="badge bg-light text-dark border">${escapeHtml(item.status_ketersediaan)}</span></td>
                        <td class="text-end">
                            <a href="${createMaintenanceUrl}?asset_id=${Number(item.id)}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-wrench-adjustable"></i> Pinjam / Lapor
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');

            body.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Perangkat</th>
                                <th>Kondisi</th>
                                <th>Status</th>
                                <th class="text-end">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            `;
        }

        const modal = new bootstrap.Modal(document.getElementById('inspectRoomModal'));
        modal.show();
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>