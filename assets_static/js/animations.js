// assets_static/js/animations.js
document.addEventListener('DOMContentLoaded', () => {
    // 1. Animasi Angka Berjalan (Count-Up)
    document.querySelectorAll('.count-up').forEach((el) => {
        const target = parseInt(el.getAttribute('data-target') || el.textContent || '0', 10);
        if (isNaN(target) || target <= 0) {
            el.textContent = '0';
            return;
        }
        const duration = 900;
        const startTime = performance.now();

        const step = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(eased * target).toString();
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = target.toString();
            }
        };
        el.textContent = '0';
        requestAnimationFrame(step);
    });

    // 2. Animasi Progress Bar Live Monitor
    setTimeout(() => {
        document.querySelectorAll('.progress-bar-animated-width[data-width]').forEach((bar) => {
            bar.style.width = bar.getAttribute('data-width') || '0%';
        });
    }, 120);

    // 3. Animasi 3D Tilt Hover + Glossy Glare
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia('(hover: hover)').matches;

    if (!prefersReduced && canHover) {
        const maxTilt = 10;
        document.querySelectorAll('.card-interactive').forEach((card) => {
            let glare = card.querySelector('.tilt-glare');
            if (!glare) {
                glare = document.createElement('div');
                glare.className = 'tilt-glare';
                card.appendChild(glare);
            }

            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const rotateX = ((rect.height / 2 - y) / (rect.height / 2)) * maxTilt;
                const rotateY = ((x - rect.width / 2) / (rect.width / 2)) * maxTilt;

                card.classList.add('is-tilting');
                card.style.transform =
                    `perspective(900px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) scale3d(1.02, 1.02, 1.02)`;

                const pctX = (x / rect.width) * 100;
                const pctY = (y / rect.height) * 100;
                glare.style.background =
                    `radial-gradient(circle at ${pctX.toFixed(1)}% ${pctY.toFixed(1)}%, rgba(255,255,255,0.35), transparent 60%)`;
                glare.style.opacity = '1';
            });

            card.addEventListener('mouseleave', () => {
                card.classList.remove('is-tilting');
                card.style.transform = 'perspective(900px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
                glare.style.opacity = '0';
            });
        });
    }

    // 4. Tampilkan Toast Notifikasi CRUD Otomatis
    const toastEl = document.getElementById('liveCrudToast');
    if (toastEl && typeof bootstrap !== 'undefined') {
        const toast = new bootstrap.Toast(toastEl, { delay: 4500 });
        toast.show();
    }

    // 5. Modal Konfirmasi Hapus Animasi (menggantikan alert/confirm bawaan browser)
    const confirmModalEl = document.getElementById('confirmDeleteModal');
    if (confirmModalEl && typeof bootstrap !== 'undefined') {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const msgEl = document.getElementById('confirmDeleteMessage');
        const submitBtn = document.getElementById('confirmDeleteBtn');
        let activeForm = null;

        document.querySelectorAll('form.form-confirm').forEach((form) => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                activeForm = form;
                msgEl.textContent = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
                confirmModal.show();
            });
        });

        submitBtn.addEventListener('click', () => {
            if (activeForm) {
                confirmModal.hide();
                activeForm.submit();
            }
        });
    }
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}