<?php
// modules/locations/create.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

$pageTitle  = 'Tambah Lokasi';
$activeMenu = 'locations';
$errors     = [];
$old = ['kode_ruangan' => '', 'nama_ruangan' => '', 'gedung' => '', 'penanggung_jawab' => '', 'kontak_pj' => '', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        foreach ($old as $key => $val) {
            $old[$key] = trim($_POST[$key] ?? '');
        }

        if ($old['kode_ruangan'] === '' || $old['nama_ruangan'] === '' || $old['gedung'] === '' || $old['penanggung_jawab'] === '') {
            $errors[] = 'Kode ruangan, nama ruangan, gedung, dan penanggung jawab wajib diisi.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM locations WHERE kode_ruangan = :kode LIMIT 1');
            $dup->execute([':kode' => $old['kode_ruangan']]);
            if ($dup->fetch()) {
                $errors[] = 'Kode ruangan sudah digunakan.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO locations (kode_ruangan, nama_ruangan, gedung, penanggung_jawab, kontak_pj, keterangan)
                     VALUES (:kode, :nama, :gedung, :pj, :kontak, :ket)'
                );
                $stmt->execute([
                    ':kode'   => $old['kode_ruangan'],
                    ':nama'   => $old['nama_ruangan'],
                    ':gedung' => $old['gedung'],
                    ':pj'     => $old['penanggung_jawab'],
                    ':kontak' => $old['kontak_pj'] !== '' ? $old['kontak_pj'] : null,
                    ':ket'    => $old['keterangan'] !== '' ? $old['keterangan'] : null,
                ]);
                set_flash('success', 'Data lokasi ruangan berhasil ditambahkan.');
                redirect('modules/locations/index.php');
            }
        }
    }
}

$csrfToken = generate_csrf_token();
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card rounded-3 p-4">
            <h5 class="fw-bold mb-3">Tambah Lokasi / Ruangan Kampus</h5>
            <?php if ($errors): ?>
                <div class="alert alert-danger small"><ul class="mb-0 ps-3"><?php foreach ($errors as $err) echo '<li>' . e($err) . '</li>'; ?></ul></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold">Kode Ruangan *</label>
                        <input type="text" name="kode_ruangan" class="form-control" placeholder="LAB-TKITI-01" value="<?= e($old['kode_ruangan']) ?>" required>
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label small fw-semibold">Nama Ruangan *</label>
                        <input type="text" name="nama_ruangan" class="form-control" placeholder="Laboratorium TKITI" value="<?= e($old['nama_ruangan']) ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Gedung / Lantai *</label>
                    <input type="text" name="gedung" class="form-control" placeholder="Gedung FTI Lantai 2" value="<?= e($old['gedung']) ?>" required>
                </div>
                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label small fw-semibold">Penanggung Jawab *</label>
                        <input type="text" name="penanggung_jawab" class="form-control" value="<?= e($old['penanggung_jawab']) ?>" required>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label small fw-semibold">Kontak PJ</label>
                        <input type="text" name="kontak_pj" class="form-control" placeholder="0812xxxx" value="<?= e($old['kontak_pj']) ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"><?= e($old['keterangan']) ?></textarea>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= e(base_url('modules/locations/index.php')) ?>" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>