<?php
// modules/assets/delete.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Permintaan hapus tidak valid.');
    redirect('modules/assets/index.php');
}

$id  = (int) ($_POST['id'] ?? 0);
$del = $pdo->prepare('DELETE FROM assets WHERE id = :id');
$del->execute([':id' => $id]);

set_flash('success', 'Data aset berhasil dihapus.');
redirect('modules/assets/index.php');