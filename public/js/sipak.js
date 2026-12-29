/**
 * SIPAK Cloud - Interaksi Navigasi, Aksesibilitas Keyboard, Pencegahan Kirim Ganda, dan Pemilihan Alat
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Navigasi Mobile + Tutup dengan Escape (R-26, R-32)
    const mobileBtn = document.getElementById('mobile-menu-toggle');
    const navCollapse = document.getElementById('nav-collapse');
    if (mobileBtn && navCollapse) {
        mobileBtn.addEventListener('click', function () {
            const isOpen = navCollapse.classList.toggle('open');
            mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && navCollapse.classList.contains('open')) {
                navCollapse.classList.remove('open');
                mobileBtn.setAttribute('aria-expanded', 'false');
                mobileBtn.focus();
            }
        });
    }

    // 2. Pencegahan Kirim Ganda & Indikator Proses (Loading State - R-27)
    document.querySelectorAll('form[data-prevent-double-submit]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitted === 'true') {
                e.preventDefault();
                return false;
            }

            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                e.preventDefault();
                return false;
            }

            form.dataset.submitted = 'true';
            form.setAttribute('aria-busy', 'true');
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach(function (btn) {
                const loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
                btn.disabled = true;
                btn.dataset.originalHtml = btn.innerHTML;
                btn.innerHTML = '<span>' + escapeHtml(loadingText) + '</span>';
            });
        });
    });

    // 3. Indikator Memuat pada Form Pencarian / Filter GET (Loading State - R-27)
    document.querySelectorAll('form.filter-bar').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.setAttribute('aria-busy', 'true');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memuat...';
            }
        });
    });

    // 4. Konfirmasi pada form biasa dengan data-confirm
    document.querySelectorAll('form[data-confirm]:not([data-prevent-double-submit])').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // 5. Ringkasan Alat Terpilih pada Formulir Peminjaman Mahasiswa
    const unitCheckboxes = document.querySelectorAll('.js-unit-checkbox');
    const summaryContainer = document.getElementById('selected-units-summary');
    const summaryCountBadge = document.getElementById('selected-units-count');
    const unitSearchInput = document.getElementById('unit-live-search');
    const unitCategoryFilter = document.getElementById('unit-category-filter');

    function updateLoanSelectionSummary() {
        if (!summaryContainer) return;

        const checked = Array.from(unitCheckboxes).filter(cb => cb.checked);
        if (summaryCountBadge) {
            summaryCountBadge.textContent = checked.length + ' alat dipilih';
        }

        unitCheckboxes.forEach(cb => {
            const card = cb.closest('.unit-selector-item');
            if (card) {
                card.classList.toggle('selected', cb.checked);
            }
        });

        if (checked.length === 0) {
            summaryContainer.innerHTML = '<div style="color: var(--text-muted); font-size: 0.9rem; padding: 0.4rem 0;">Belum ada alat yang dipilih. Centang alat pada daftar untuk memasukkannya ke pengajuan ini.</div>';
            return;
        }

        let html = '<div style="display: flex; flex-direction: column; gap: 0.55rem;">';
        checked.forEach(function (cb) {
            const code = cb.getAttribute('data-code') || '';
            const name = cb.getAttribute('data-name') || '';
            const category = cb.getAttribute('data-category') || '';

            html += '<div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; padding: 0.65rem 0.8rem; background: var(--bg-subtle); border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.88rem;">'
                + '<div style="min-width: 0;">'
                + '<strong style="color: var(--text-primary); display: block;">' + escapeHtml(name) + '</strong>'
                + '<div style="color: var(--text-muted); font-size: 0.8rem; margin-top: 0.15rem;"><span class="code-badge" style="margin-right: 0.4rem;">' + escapeHtml(code) + '</span>' + escapeHtml(category) + '</div>'
                + '</div>'
                + '<button type="button" class="btn btn-sm btn-secondary js-remove-selected-unit" data-target-id="' + escapeHtml(cb.value) + '" aria-label="Batal pilih ' + escapeHtml(name) + '">Hapus</button>'
                + '</div>';
        });
        html += '</div>';
        summaryContainer.innerHTML = html;

        summaryContainer.querySelectorAll('.js-remove-selected-unit').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-target-id');
                const targetCb = document.querySelector('.js-unit-checkbox[value="' + id + '"]');
                if (targetCb) {
                    targetCb.checked = false;
                    updateLoanSelectionSummary();
                }
            });
        });
    }

    if (unitCheckboxes.length > 0) {
        unitCheckboxes.forEach(cb => cb.addEventListener('change', updateLoanSelectionSummary));
        updateLoanSelectionSummary();
    }

    function filterUnitsInForm() {
        const keyword = (unitSearchInput ? unitSearchInput.value : '').toLowerCase().trim();
        const catId = unitCategoryFilter ? unitCategoryFilter.value : '';
        let visibleCount = 0;

        document.querySelectorAll('.unit-selector-item').forEach(function (item) {
            const text = (item.getAttribute('data-search') || '').toLowerCase();
            const itemCat = item.getAttribute('data-category-id') || '';
            const matchText = !keyword || text.includes(keyword);
            const matchCat = !catId || itemCat === catId;
            const show = matchText && matchCat;
            item.style.display = show ? 'flex' : 'none';
            if (show) visibleCount++;
        });

        const emptyFilterNotice = document.getElementById('unit-filter-empty');
        if (emptyFilterNotice) {
            emptyFilterNotice.style.display = visibleCount === 0 ? 'block' : 'none';
        }
    }

    if (unitSearchInput) {
        unitSearchInput.addEventListener('input', filterUnitsInForm);
    }
    if (unitCategoryFilter) {
        unitCategoryFilter.addEventListener('change', filterUnitsInForm);
    }

    // 6. Bar Pilihan Cepat di Halaman Katalog Mahasiswa
    const catalogCheckboxes = document.querySelectorAll('.js-catalog-select');
    const catalogTray = document.getElementById('catalog-selection-tray');
    const catalogTrayCount = document.getElementById('catalog-tray-count');
    const catalogTrayLink = document.getElementById('catalog-tray-link');

    function updateCatalogTray() {
        if (!catalogTray || !catalogTrayLink) return;
        const selectedIds = Array.from(catalogCheckboxes).filter(cb => cb.checked).map(cb => cb.value);
        if (selectedIds.length === 0) {
            catalogTray.style.display = 'none';
            return;
        }
        catalogTray.style.display = 'flex';
        if (catalogTrayCount) {
            catalogTrayCount.textContent = selectedIds.length + ' alat dipilih';
        }
        const baseUrl = catalogTrayLink.getAttribute('data-base-url');
        const params = selectedIds.map(id => 'units[]=' + encodeURIComponent(id)).join('&');
        catalogTrayLink.href = baseUrl + '?' + params;
    }

    if (catalogCheckboxes.length > 0) {
        catalogCheckboxes.forEach(cb => cb.addEventListener('change', updateCatalogTray));
        updateCatalogTray();
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
});
