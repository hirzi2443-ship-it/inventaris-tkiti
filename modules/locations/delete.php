<?php
// modules/locations/delete.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Permintaan hapus tidak valid.');
    redirect('modules/locations/index.php');
}

$id = (int) ($_POST['id'] ?? 0);

$cek = $pdo->prepare('SELECT COUNT(*) FROM assets WHERE location_id = :id');
$cek->execute([':id' => $id]);
$jumlahAset = (int) $cek->fetchColumn();

if ($jumlahAset > 0) {
    set_flash('warning', "Lokasi gagal dihapus karena masih menampung {$jumlahAset} perangkat/aset. Pindahkan aset terlebih dahulu.");
    redirect('modules/locations/index.php');
}

$del = $pdo->prepare('DELETE FROM locations WHERE id = :id');
$del->execute([':id' => $id]);
set_flash('success', 'Data lokasi berhasil dihapus.');
redirect('modules/locations/index.php');