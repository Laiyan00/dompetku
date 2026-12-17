/* ============================================================
   DompetKu v1.0 — app.js
   Toast, bottom sheet (Tambah/Edit/Hapus), format nominal,
   filter kategori dinamis, dan auto-submit periode.
   ============================================================ */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    var TOAST_DURATION = 3000;

    var ICON_SUCCESS =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
    var ICON_ERROR =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M12 7v6"/><path d="M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg>';

    /* ---------- Toast notification ---------- */
    var toastRegion = doc.getElementById('toast-region');

    function dismissToast(toast) {
        if (!toast || toast.classList.contains('is-leaving')) {
            return;
        }
        toast.classList.remove('is-visible');
        toast.classList.add('is-leaving');
        window.setTimeout(function () {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 340);
    }

    function tampilkanToast(el) {
        if (!el) {
            return;
        }
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                el.classList.add('is-visible');
            });
        });
        window.setTimeout(function () {
            dismissToast(el);
        }, TOAST_DURATION);
    }

    function showToast(type, message) {
        if (!toastRegion || !message) {
            return;
        }
        var tipe = type === 'success' ? 'success' : 'error';
        var toast = doc.createElement('div');
        toast.className = 'toast toast-' + tipe;
        toast.setAttribute('role', 'status');
        toast.setAttribute('data-toast', '');

        var icon = doc.createElement('span');
        icon.className = 'toast-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = tipe === 'success' ? ICON_SUCCESS : ICON_ERROR;

        var text = doc.createElement('span');
        text.className = 'toast-message';
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        toastRegion.appendChild(toast);
        tampilkanToast(toast);
    }

    /* ---------- Overlay / bottom sheet ---------- */
    var lastFocused = null;
    var pendingDeleteForm = null;

    var modalTransaksi = doc.getElementById('modal-transaksi');
    var formTransaksi = doc.getElementById('form-transaksi');
    var inputId = doc.getElementById('input-id-transaksi');
    var inputKategori = doc.getElementById('input-kategori');
    var inputNominal = doc.getElementById('input-nominal');
    var inputTanggal = doc.getElementById('input-tanggal');
    var inputCatatan = doc.getElementById('input-catatan');
    var judulModal = doc.getElementById('modal-transaksi-title');
    var btnSubmitTransaksi = doc.getElementById('btn-submit-transaksi');
    var jenisRadios = doc.querySelectorAll('#form-transaksi input[name="jenis"]');

    var modalHapus = doc.getElementById('modal-hapus');
    var hapusInfo = doc.getElementById('hapus-info');
    var btnKonfirmasiHapus = doc.getElementById('btn-konfirmasi-hapus');

    function overlayTerbuka() {
        return doc.querySelector('.overlay.is-open');
    }

    function openOverlay(overlay) {
        if (!overlay) {
            return;
        }
        lastFocused = doc.activeElement instanceof HTMLElement ? doc.activeElement : null;
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        root.classList.add('no-scroll');

        window.setTimeout(function () {
            var sheet = overlay.querySelector('.bottom-sheet');
            if (sheet) {
                sheet.focus({ preventScroll: true });
            }
        }, 80);
    }

    function closeOverlay(overlay) {
        if (!overlay) {
            return;
        }
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');

        if (overlay === modalHapus) {
            pendingDeleteForm = null;
            if (btnKonfirmasiHapus) {
                btnKonfirmasiHapus.disabled = false;
            }
        }

        if (!overlayTerbuka()) {
            root.classList.remove('no-scroll');
            if (lastFocused && doc.contains(lastFocused)) {
                lastFocused.focus({ preventScroll: true });
            }
        }
    }

    /* ---------- Format nominal Rupiah ---------- */
    function formatRibuan(digits) {
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function aturWarnaNominal(jenis) {
        if (!inputNominal) {
            return;
        }
        inputNominal.classList.toggle('is-income', jenis === 'pemasukan');
        inputNominal.classList.toggle('is-expense', jenis === 'pengeluaran');
    }

    if (inputNominal) {
        inputNominal.addEventListener('input', function () {
            var raw = inputNominal.value;
            // Biarkan karakter tidak valid (huruf / tanda minus) apa adanya
            // agar validasi server yang menolaknya.
            if (!/^[0-9.]+$/.test(raw)) {
                return;
            }
            var caret = inputNominal.selectionStart !== null ? inputNominal.selectionStart : raw.length;
            var digitSebelumCaret = raw.slice(0, caret).replace(/\D/g, '').length;
            var digits = raw.replace(/\D/g, '').slice(0, 15);
            var formatted = formatRibuan(digits);

            inputNominal.value = formatted;

            var pos = 0;
            var terlihat = 0;
            while (pos < formatted.length && terlihat < digitSebelumCaret) {
                if (/[0-9]/.test(formatted.charAt(pos))) {
                    terlihat++;
                }
                pos++;
            }
            if (doc.activeElement === inputNominal) {
                inputNominal.setSelectionRange(pos, pos);
            }
        });
    }

    /* ---------- Kategori menyesuaikan jenis (modal) ---------- */
    function sesuaikanKategoriModal(jenis, pilihan) {
        if (!inputKategori) {
            return;
        }
        Array.prototype.forEach.call(inputKategori.options, function (opt) {
            if (!opt.value) {
                return; // placeholder "Pilih kategori"
            }
            var cocok = opt.dataset.jenis === jenis;
            opt.disabled = !cocok;
            opt.hidden = !cocok;
        });

        inputKategori.value = pilihan ? String(pilihan) : '';
        var terpilih = inputKategori.options[inputKategori.selectedIndex];
        if (terpilih && terpilih.disabled) {
            inputKategori.value = '';
        }
    }

    Array.prototype.forEach.call(jenisRadios, function (radio) {
        radio.addEventListener('change', function () {
            if (!radio.checked) {
                return;
            }
            aturWarnaNominal(radio.value);
            sesuaikanKategoriModal(radio.value, inputKategori ? inputKategori.value : '');
        });
    });

    /* ---------- Buka modal Tambah / Edit ---------- */
    function openAddModal() {
        if (!formTransaksi || !modalTransaksi) {
            return;
        }
        formTransaksi.reset();
        formTransaksi.setAttribute('action', 'actions/transaksi_simpan.php');
        if (inputId) {
            inputId.value = '';
        }
        if (judulModal) {
            judulModal.textContent = 'Tambah Transaksi';
        }
        if (btnSubmitTransaksi) {
            btnSubmitTransaksi.textContent = 'Simpan Transaksi';
        }

        var jenis = 'pengeluaran';
        var radio = doc.querySelector('#form-transaksi input[name="jenis"][value="' + jenis + '"]');
        if (radio) {
            radio.checked = true;
        }
        aturWarnaNominal(jenis);
        sesuaikanKategoriModal(jenis, '');
        openOverlay(modalTransaksi);
    }

    function openEditModal(item) {
        if (!formTransaksi || !modalTransaksi || !item) {
            return;
        }
        var data = item.dataset;
        var jenis = data.jenis === 'pemasukan' ? 'pemasukan' : 'pengeluaran';

        formTransaksi.reset();
        formTransaksi.setAttribute('action', 'actions/transaksi_update.php');
        if (inputId) {
            inputId.value = data.id || '';
        }
        if (judulModal) {
            judulModal.textContent = 'Edit Transaksi';
        }
        if (btnSubmitTransaksi) {
            btnSubmitTransaksi.textContent = 'Simpan Perubahan';
        }

        var radio = doc.querySelector('#form-transaksi input[name="jenis"][value="' + jenis + '"]');
        if (radio) {
            radio.checked = true;
        }
        aturWarnaNominal(jenis);
        sesuaikanKategoriModal(jenis, data.idKategori || '');

        if (inputNominal) {
            inputNominal.value = formatRibuan(String(data.nominal || '').replace(/\D/g, '').slice(0, 15));
        }
        if (inputTanggal) {
            inputTanggal.value = data.tanggal || inputTanggal.defaultValue || '';
        }
        if (inputCatatan) {
            inputCatatan.value = data.catatan || '';
        }
        openOverlay(modalTransaksi);
    }

    /* ---------- Submit form transaksi ---------- */
    if (formTransaksi) {
        formTransaksi.addEventListener('submit', function () {
            if (!inputNominal) {
                return;
            }
            var raw = inputNominal.value.trim();
            if (/^\d+(\.\d{3})*$/.test(raw)) {
                // Kirim digit murni ke server (hapus pemisah ribuan)
                inputNominal.value = raw.replace(/\./g, '');
            }
            // Nilai berisi huruf atau minus dibiarkan apa adanya agar ditolak server
        });
    }

    /* ---------- Hapus transaksi: konfirmasi dulu ---------- */
    doc.addEventListener('submit', function (event) {
        var form = event.target instanceof Element ? event.target.closest('.js-delete-form') : null;
        if (!form) {
            return;
        }
        event.preventDefault();
        pendingDeleteForm = form;
        if (hapusInfo) {
            hapusInfo.textContent = form.dataset.info || 'ini';
        }
        if (btnKonfirmasiHapus) {
            btnKonfirmasiHapus.disabled = false;
        }
        openOverlay(modalHapus);
    });

    if (btnKonfirmasiHapus) {
        btnKonfirmasiHapus.addEventListener('click', function () {
            if (!pendingDeleteForm) {
                return;
            }
            btnKonfirmasiHapus.disabled = true;
            // form.submit() tidak memicu event submit lagi -> langsung kirim POST
            pendingDeleteForm.submit();
        });
    }

    /* ---------- Klik global: buka/tutup modal, edit dari kartu ---------- */
    doc.addEventListener('click', function (event) {
        var target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        var closer = target.closest('[data-close-modal]');
        if (closer) {
            event.preventDefault();
            var overlay = closer.closest('.overlay');
            if (overlay) {
                closeOverlay(overlay);
            }
            return;
        }

        if (target.closest('[data-open-modal="tambah"]')) {
            event.preventDefault();
            openAddModal();
            return;
        }

        var editBtn = target.closest('.js-edit-trx');
        if (editBtn) {
            event.preventDefault();
            var itemEdit = editBtn.closest('.txn-item');
            if (itemEdit) {
                openEditModal(itemEdit);
            }
            return;
        }

        if (target.closest('button, a, form, input, select, textarea, label')) {
            return;
        }

        var item = target.closest('.txn-item');
        if (item) {
            openEditModal(item);
        }
    });

    /* ---------- Keyboard: Esc, Enter/Space pada kartu, focus trap ---------- */
    doc.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var open = overlayTerbuka();
            if (open) {
                event.preventDefault();
                closeOverlay(open);
            }
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            var target = event.target;
            if (target instanceof Element && target.classList.contains('txn-item') && !target.closest('.overlay')) {
                event.preventDefault();
                openEditModal(target);
            }
            return;
        }

        if (event.key === 'Tab') {
            var overlayAktif = overlayTerbuka();
            if (!overlayAktif) {
                return;
            }
            var sheet = overlayAktif.querySelector('.bottom-sheet');
            if (!sheet) {
                return;
            }
            var focusables = sheet.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            );
            if (!focusables.length) {
                return;
            }
            var first = focusables[0];
            var last = focusables[focusables.length - 1];
            var active = doc.activeElement;

            if (event.shiftKey) {
                if (active === first || active === sheet || !sheet.contains(active)) {
                    event.preventDefault();
                    last.focus();
                }
            } else if (active === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    /* ---------- Filter kategori di riwayat ---------- */
    var filterJenis = doc.getElementById('filter-jenis');
    var filterKategori = doc.getElementById('filter-kategori');

    function sesuaikanKategoriFilter() {
        if (!filterJenis || !filterKategori) {
            return;
        }
        var jenis = filterJenis.value;
        Array.prototype.forEach.call(filterKategori.options, function (opt) {
            if (!opt.value || opt.value === '0') {
                return;
            }
            var cocok = jenis === 'semua' || opt.dataset.jenis === jenis;
            opt.disabled = !cocok;
            opt.hidden = !cocok;
        });
        var terpilih = filterKategori.options[filterKategori.selectedIndex];
        if (terpilih && terpilih.disabled) {
            filterKategori.value = '0';
        }
    }

    if (filterJenis && filterKategori) {
        sesuaikanKategoriFilter();
        filterJenis.addEventListener('change', sesuaikanKategoriFilter);
    }

    /* ---------- Auto-submit periode di beranda ---------- */
    Array.prototype.forEach.call(doc.querySelectorAll('.js-auto-submit'), function (el) {
        el.addEventListener('change', function () {
            if (el.form) {
                el.form.submit();
            }
        });
    });

    /* ---------- Init toast dari flash PHP ---------- */
    Array.prototype.forEach.call(doc.querySelectorAll('[data-toast]'), function (toast) {
        tampilkanToast(toast);
    });

    // Ekspos untuk debug manual di console
    window.DompetKu = { toast: showToast };
})();
