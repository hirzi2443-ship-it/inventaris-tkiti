<?php
// modules/assets/index.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

$pageTitle  = 'Manajemen Perangkat & Aset TI';
$activeMenu = 'assets';

$q        = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$kondisi  = trim($_GET['kondisi'] ?? '');

$sql = 'SELECT a.*, l.nama_ruangan, l.kode_ruangan
        FROM assets a
        JOIN locations l ON a.location_id = l.id
        WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (a.kode_aset LIKE :q1 OR a.nama_aset LIKE :q2 OR a.merek LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($kategori !== '') {
    $sql .= ' AND a.kategori = :kategori';
    $params[':kategori'] = $kategori;
}
if ($kondisi !== '') {
    $sql .= ' AND a.kondisi = :kondisi';
    $params[':kondisi'] = $kondisi;
}

$sql .= ' ORDER BY a.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

$kategoriList = ['Server', 'Router', 'Switch', 'PC Lab', 'Proyektor', 'Access Point', 'UPS', 'Lainnya'];
$kondisiList  = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Dalam Perbaikan'];
$csrfToken    = generate_csrf_token();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Perangkat & Aset TI</h4>
        <small class="text-muted">Inventaris perangkat keras jaringan, server, dan laboratorium.</small>
    </div>
    <?php if (is_admin()): ?>
        <a href="<?= e(base_url('modules/assets/create.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Aset TI
        </a>
    <?php endif; ?>
</div>

<!-- Filter & Pencarian -->
<div class="card rounded-3 p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Cari Kode / Nama / Merek</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Misal: MikroTik, Server, AST...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Kategori</label>
            <select name="kategori" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Kondisi</label>
            <select name="kondisi" class="form-select form-select-sm">
                <option value="">Semua Kondisi</option>
                <?php foreach ($kondisiList as $kon): ?>
                    <option value="<?= e($kon) ?>" <?= $kondisi === $kon ? 'selected' : '' ?>><?= e($kon) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= e(base_url('modules/assets/index.php')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card rounded-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Kode Aset</th>
                    <th>Perangkat & Spesifikasi</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($assets)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Data aset tidak ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($assets as $asset): ?>
                        <?php
                        $badgeKondisi = match ($asset['kondisi']) {
                            'Baik'            => 'bg-success',
                            'Rusak Ringan'    => 'bg-warning text-dark',
                            'Dalam Perbaikan' => 'bg-info text-dark',
                            default           => 'bg-danger',
                        };
                        $badgeStatus = match ($asset['status_ketersediaan']) {
                            'Tersedia'    => 'bg-success-subtle text-success border border-success-subtle',
                            'Dipinjam'    => 'bg-primary-subtle text-primary border border-primary-subtle',
                            'Maintenance' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            default       => 'bg-secondary-subtle text-secondary',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= e($asset['kode_aset']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($asset['nama_aset']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= e($asset['merek']) ?> <?= $asset['model_seri'] ? '- ' . e($asset['model_seri']) : '' ?>
                                    <?= $asset['spesifikasi'] ? ' | ' . e($asset['spesifikasi']) : '' ?>
                                </div>
                            </td>
                            <td><?= e($asset['kategori']) ?></td>
                            <td><?= e($asset['nama_ruangan']) ?></td>
                            <td><span class="badge <?= $badgeKondisi ?>"><?= e($asset['kondisi']) ?></span></td>
                            <td><span class="badge <?= $badgeStatus ?>"><?= e($asset['status_ketersediaan']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(base_url('modules/maintenance/create.php?asset_id=' . (int) $asset['id'])) ?>"
                                   class="btn btn-outline-primary btn-sm" title="Ajukan Peminjaman / Laporan">
                                    <i class="bi bi-wrench-adjustable"></i>
                                </a>
                                <?php if (is_admin()): ?>
                                    <a href="<?= e(base_url('modules/assets/edit.php?id=' . (int) $asset['id'])) ?>" class="btn btn-outline-warning btn-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="<?= e(base_url('modules/assets/delete.php')) ?>" class="d-inline"
                                         class="d-inline form-confirm"data-confirm="Hapus aset <?= e($asset['nama_aset']) ?> beserta riwayatnya?">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                                    </form>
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