<?php
// includes/footer.php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('403 Forbidden - Akses langsung ke file ini tidak diizinkan.');
}
?>
</main>

<!-- Modal Konfirmasi Hapus (CRUD) -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-2">
                    <i class="bi bi-trash3-fill fs-1"></i>
                </div>
                <h6 class="fw-bold mb-2">Konfirmasi Hapus</h6>
                <p class="text-muted small mb-4" id="confirmDeleteMessage">Yakin ingin menghapus data ini?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteBtn">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="text-center text-muted small py-3 border-top bg-white mt-4">
    &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Sistem Informasi Inventaris Infrastruktur TI Kampus
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets_static/js/animations.js')) ?>"></script>
</body>
</html>