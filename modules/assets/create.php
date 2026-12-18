<?php
// modules/assets/create.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

$pageTitle  = 'Tambah Aset TI';
$activeMenu = 'assets';
$errors     = [];

$locations    = $pdo->query('SELECT id, kode_ruangan, nama_ruangan FROM locations ORDER BY nama_ruangan ASC')->fetchAll();
$kategoriList = ['Server', 'Router', 'Switch', 'PC Lab', 'Proyektor', 'Access Point', 'UPS', 'Lainnya'];
$kondisiList  = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Dalam Perbaikan'];
$statusList   = ['Tersedia', 'Dipinjam', 'Maintenance', 'Tidak Aktif'];

$old = [
    'kode_aset' => '', 'nama_aset' => '', 'kategori' => 'PC Lab', 'merek' => '',
    'model_seri' => '', 'spesifikasi' => '', 'tahun_perolehan' => date('Y'),
    'kondisi' => 'Baik', 'status_ketersediaan' => 'Tersedia', 'location_id' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        foreach ($old as $key => $v) {
            $old[$key] = trim($_POST[$key] ?? '');
        }

        if ($old['kode_aset'] === '' || $old['nama_aset'] === '' || $old['merek'] === '' || $old['location_id'] === '') {
            $errors[] = 'Kode aset, nama aset, merek, dan lokasi wajib diisi.';
        }
        if (!in_array($old['kategori'], $kategoriList, true) || !in_array($old['kondisi'], $kondisiList, true) || !in_array($old['status_ketersediaan'], $statusList, true)) {
            $errors[] = 'Pilihan kategori, kondisi, atau status tidak valid.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM assets WHERE kode_aset = :kode LIMIT 1');
            $dup->execute([':kode' => $old['kode_aset']]);
            if ($dup->fetch()) {
                $errors[] = 'Kode aset sudah terdaftar.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO assets (kode_aset, nama_aset, kategori, merek, model_seri, spesifikasi, tahun_perolehan, kondisi, status_ketersediaan, location_id, created_by)
                     VALUES (:kode, :nama, :kat, :merek, :model, :spek, :tahun, :kondisi, :status, :loc, :uid)'
                );
                $stmt->execute([
                    ':kode'    => $old['kode_aset'],
                    ':nama'    => $old['nama_aset'],
                    ':kat'     => $old['kategori'],
                    ':merek'   => $old['merek'],
                    ':model'   => $old['model_seri'] !== '' ? $old['model_seri'] : null,
                    ':spek'    => $old['spesifikasi'] !== '' ? $old['spesifikasi'] : null,
                    ':tahun'   => $old['tahun_perolehan'] !== '' ? (int) $old['tahun_perolehan'] : null,
                    ':kondisi' => $old['kondisi'],
                    ':status'  => $old['status_ketersediaan'],
                    ':loc'     => (int) $old['location_id'],
                    ':uid'     => current_user()['id'],
                ]);
                set_flash('success', 'Perangkat / Aset TI berhasil ditambahkan.');
                redirect('modules/assets/index.php');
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
            <h5 class="fw-bold mb-3">Tambah Perangkat / Aset TI</h5>

            <?php if (empty($locations)): ?>
                <div class="alert alert-warning small">
                    Belum ada data Lokasi Ruangan. <a href="<?= e(base_url('modules/locations/create.php')) ?>" class="fw-bold">Tambah Lokasi terlebih dahulu</a>.
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger small"><ul class="mb-0 ps-3"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Kode Aset *</label>
                        <input type="text" name="kode_aset" class="form-control" placeholder="AST-TI-001" value="<?= e($old['kode_aset']) ?>" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label small fw-semibold">Nama Perangkat *</label>
                        <input type="text" name="nama_aset" class="form-control" placeholder="Core Router MikroTik CCR2004" value="<?= e($old['nama_aset']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Kategori *</label>
                        <select name="kategori" class="form-select">
                            <?php foreach ($kategoriList as $kat): ?>
                                <option value="<?= e($kat) ?>" <?= $old['kategori'] === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Merek *</label>
                        <input type="text" name="merek" class="form-control" placeholder="MikroTik / Cisco / Dell" value="<?= e($old['merek']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Model / Seri</label>
                        <input type="text" name="model_seri" class="form-control" value="<?= e($old['model_seri']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Spesifikasi Singkat</label>
                    <textarea name="spesifikasi" class="form-control" rows="2" placeholder="CPU, RAM, Kapasitas Port, dll"><?= e($old['spesifikasi']) ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Lokasi Ruangan *</label>
                        <select name="location_id" class="form-select" required>
                            <option value="">-- Pilih Ruangan --</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= (int) $loc['id'] ?>" <?= (string) $loc['id'] === (string) $old['location_id'] ? 'selected' : '' ?>>
                                    <?= e($loc['kode_ruangan'] . ' - ' . $loc['nama_ruangan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label small fw-semibold">Tahun Perolehan</label>
                        <input type="number" name="tahun_perolehan" class="form-control" min="2000" max="2099" value="<?= e($old['tahun_perolehan']) ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label small fw-semibold">Kondisi *</label>
                        <select name="kondisi" class="form-select">
                            <?php foreach ($kondisiList as $kon): ?>
                                <option value="<?= e($kon) ?>" <?= $old['kondisi'] === $kon ? 'selected' : '' ?>><?= e($kon) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label small fw-semibold">Status *</label>
                        <select name="status_ketersediaan" class="form-select">
                            <?php foreach ($statusList as $st): ?>
                                <option value="<?= e($st) ?>" <?= $old['status_ketersediaan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-2">
                    <a href="<?= e(base_url('modules/assets/index.php')) ?>" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Aset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>