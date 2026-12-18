<?php
// modules/locations/index.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

$pageTitle  = 'Lokasi & Ruangan Kampus';
$activeMenu = 'locations';

$locations = $pdo->query(
    'SELECT l.*, COUNT(a.id) AS total_aset
     FROM locations l
     LEFT JOIN assets a ON a.location_id = l.id
     GROUP BY l.id
     ORDER BY l.kode_ruangan ASC'
)->fetchAll();

$csrfToken = generate_csrf_token();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Lokasi & Ruangan Kampus</h4>
        <small class="text-muted">Daftar ruangan penempatan infrastruktur TI beserta penanggung jawab.</small>
    </div>
    <?php if (is_admin()): ?>
        <a href="<?= e(base_url('modules/locations/create.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Lokasi
        </a>
    <?php endif; ?>
</div>

<div class="card rounded-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Kode</th>
                    <th>Nama Ruangan</th>
                    <th>Gedung</th>
                    <th>Penanggung Jawab</th>
                    <th class="text-center">Jumlah Aset</th>
                    <?php if (is_admin()): ?><th class="text-end">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($locations)): ?>
                    <tr><td colspan="<?= is_admin() ? 6 : 5 ?>" class="text-center text-muted py-4">Belum ada data lokasi ruangan.</td></tr>
                <?php else: ?>
                    <?php foreach ($locations as $loc): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($loc['kode_ruangan']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($loc['nama_ruangan']) ?></div>
                                <?php if (!empty($loc['keterangan'])): ?>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($loc['keterangan']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($loc['gedung']) ?></td>
                            <td>
                                <div><?= e($loc['penanggung_jawab']) ?></div>
                                <?php if (!empty($loc['kontak_pj'])): ?>
                                    <div class="text-muted" style="font-size:0.75rem;"><i class="bi bi-telephone me-1"></i><?= e($loc['kontak_pj']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="badge bg-info text-dark"><?= (int) $loc['total_aset'] ?> unit</span></td>
                            <?php if (is_admin()): ?>
                                <td class="text-end">
                                    <a href="<?= e(base_url('modules/locations/edit.php?id=' . (int) $loc['id'])) ?>" class="btn btn-outline-warning btn-sm">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="<?= e(base_url('modules/locations/delete.php')) ?>" class="d-inline"
                                        class="d-inline form-confirm"data-confirm="Hapus lokasi <?= e($loc['nama_ruangan']) ?>?">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $loc['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>