/**
 * SIPAK Cloud — Interaksi UI, Pencegahan Double-Submit, dan Ringkasan Unit Terpilih
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Navigasi Mobile
    const mobileBtn = document.getElementById('mobile-menu-toggle');
    const navCollapse = document.getElementById('nav-collapse');
    if (mobileBtn && navCollapse) {
        mobileBtn.addEventListener('click', function () {
            const isOpen = navCollapse.classList.toggle('open');
            mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Pencegahan Pengiriman Formulir Berulang (Double-Submit Protection) & Indikator Proses
    document.querySelectorAll('form[data-prevent-double-submit]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitted === 'true') {
                e.preventDefault();
                return false;
            }

            // Konfirmasi tindakan bila ada atribut data-confirm
            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                e.preventDefault();
                return false;
            }

            form.dataset.submitted = 'true';
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach(function (btn) {
                const loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
                btn.disabled = true;
                btn.dataset.originalHtml = btn.innerHTML;
                btn.innerHTML = '<span>' + loadingText + '</span>';
            });
        });
    });

    // 3. Konfirmasi pada form tanpa data-prevent-double-submit tetapi memiliki data-confirm
    document.querySelectorAll('form[data-confirm]:not([data-prevent-double-submit])').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // 4. Ringkasan Unit Terpilih pada Formulir Pengajuan Peminjaman
    const unitCheckboxes = document.querySelectorAll('.js-unit-checkbox');
    const summaryContainer = document.getElementById('selected-units-summary');
    const summaryCountBadge = document.getElementById('selected-units-count');
    const unitSearchInput = document.getElementById('unit-live-search');
    const unitCategoryFilter = document.getElementById('unit-category-filter');

    function updateLoanSelectionSummary() {
        if (!summaryContainer) return;

        const checked = Array.from(unitCheckboxes).filter(cb => cb.checked);
        if (summaryCountBadge) {
            summaryCountBadge.textContent = checked.length + ' Unit Dipilih';
        }

        unitCheckboxes.forEach(cb => {
            const card = cb.closest('.unit-selector-item');
            if (card) {
                card.classList.toggle('selected', cb.checked);
            }
        });

        if (checked.length === 0) {
            summaryContainer.innerHTML = '<div style="color: var(--text-muted); font-size: 0.85rem; padding: 0.65rem 0;">Belum ada unit alat yang dipilih. Centang satu atau beberapa unit pada daftar di samping untuk melihat ringkasan sebelum pengajuan dikirim.</div>';
            return;
        }

        let html = '<div style="display: flex; flex-direction: column; gap: 0.5rem;">';
        checked.forEach(function (cb) {
            const code = cb.getAttribute('data-code') || '';
            const name = cb.getAttribute('data-name') || '';
            const category = cb.getAttribute('data-category') || '';
            const condition = cb.getAttribute('data-condition') || 'Baik';

            html += '<div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.55rem 0.7rem; background: var(--bg-subtle); border: 1px solid var(--border-color); border-radius: 6px; font-size: 0.83rem;">'
                + '<div>'
                + '<span class="code-badge" style="margin-right: 0.45rem;">' + escapeHtml(code) + '</span>'
                + '<strong style="color: var(--text-primary);">' + escapeHtml(name) + '</strong>'
                + '<div style="color: var(--text-muted); font-size: 0.76rem; margin-top: 0.15rem;">Kategori: ' + escapeHtml(category) + ' &bull; Kondisi: ' + escapeHtml(condition) + '</div>'
                + '</div>'
                + '<button type="button" class="btn btn-sm btn-secondary js-remove-selected-unit" data-target-id="' + cb.value + '" title="Hapus dari pilihan">Hapus</button>'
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

        document.querySelectorAll('.unit-selector-item').forEach(function (item) {
            const text = (item.getAttribute('data-search') || '').toLowerCase();
            const itemCat = item.getAttribute('data-category-id') || '';
            const matchText = !keyword || text.includes(keyword);
            const matchCat = !catId || itemCat === catId;
            item.style.display = (matchText && matchCat) ? 'flex' : 'none';
        });
    }

    if (unitSearchInput) {
        unitSearchInput.addEventListener('input', filterUnitsInForm);
    }
    if (unitCategoryFilter) {
        unitCategoryFilter.addEventListener('change', filterUnitsInForm);
    }

    // 5. Keranjang Pilihan Cepat pada Halaman Katalog Mahasiswa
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
            catalogTrayCount.textContent = selectedIds.length + ' unit dipilih';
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

