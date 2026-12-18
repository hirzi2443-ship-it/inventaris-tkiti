<?php
// modules/users/index.php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth_middleware.php';

require_role(['admin']);

$pageTitle  = 'Kelola Akun Pengguna';
$activeMenu = 'users';

$users     = $pdo->query('SELECT id, nama_lengkap, username, email, role, jabatan, is_active, created_at FROM users ORDER BY role ASC, nama_lengkap ASC')->fetchAll();
$csrfToken = generate_csrf_token();
$myId      = (int) current_user()['id'];

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Kelola Akun Pengguna</h4>
        <small class="text-muted">Atur role (Admin/User), status aktif akun, dan tambah akun baru.</small>
    </div>
    <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i> Tambah Akun
    </button>
</div>

<div class="card rounded-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Nama & Jabatan</th>
                    <th>Username / Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-end">Aksi Admin</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php foreach ($users as $u): ?>
                    <?php $isSelf = ((int) $u['id'] === $myId); ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($u['nama_lengkap']) ?> <?= $isSelf ? '<span class="badge bg-info text-dark">Anda</span>' : '' ?></div>
                            <div class="text-muted" style="font-size:0.75rem;"><?= e($u['jabatan']) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($u['username']) ?></div>
                            <div class="text-muted" style="font-size:0.75rem;"><?= e($u['email']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-dark text-warning' : 'bg-secondary' ?>">
                                <?= e(strtoupper($u['role'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= (int) $u['is_active'] === 1 ? 'bg-success' : 'bg-danger' ?>">
                                <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($isSelf): ?>
                                <span class="text-muted small">Akun sedang dipakai</span>
                            <?php else: ?>
                                <form method="POST" action="<?= e(base_url('modules/users/action.php')) ?>" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="toggle_role">
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Ubah Role">
                                        Jadikan <?= $u['role'] === 'admin' ? 'User' : 'Admin' ?>
                                    </button>
                                </form>
                                <form method="POST" action="<?= e(base_url('modules/users/action.php')) ?>" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="btn btn-outline-<?= (int) $u['is_active'] === 1 ? 'danger' : 'success' ?> btn-sm">
                                        <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?= e(base_url('modules/users/action.php')) ?>" class="modal-content border-0 shadow-lg rounded-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="create_user">
            <div class="modal-header bg-dark text-white rounded-top-4">
                <h6 class="modal-title fw-bold">Tambah Akun Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" class="form-control" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Role *</label>
                        <select name="role" class="form-select">
                            <option value="user">User (Teknisi/Staf/Dosen)</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jabatan</label>
                    <input type="text" name="jabatan" class="form-control" placeholder="Teknisi Lab / Dosen">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password (min 6 karakter) *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer bg-light rounded-bottom-4">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-dark btn-sm">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>