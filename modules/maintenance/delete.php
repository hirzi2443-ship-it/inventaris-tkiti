<?php
// modules/maintenance/delete.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Permintaan hapus tidak valid.');
    redirect('modules/maintenance/index.php');
}

$id   = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT user_id, status_transaksi FROM asset_logs WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$log  = $stmt->fetch();

if (!$log) {
    set_flash('danger', 'Transaksi tidak ditemukan.');
    redirect('modules/maintenance/index.php');
}

$myId = (int) current_user()['id'];
if (!is_admin() && ((int) $log['user_id'] !== $myId || $log['status_transaksi'] !== 'Menunggu')) {
    set_flash('danger', 'Anda tidak diizinkan menghapus transaksi ini.');
    redirect('modules/maintenance/index.php');
}

$pdo->prepare('DELETE FROM asset_logs WHERE id = :id')->execute([':id' => $id]);
set_flash('success', 'Data transaksi berhasil dihapus.');
redirect('modules/maintenance/index.php');