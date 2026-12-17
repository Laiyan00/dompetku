<?php
// includes/modal_transaksi.php — bottom sheet Tambah & Edit Transaksi
$kategori = $kategori ?? [];
$redirect_page = $redirect_page ?? 'index.php';
$redirect_periode = $redirect_periode ?? date('Y-m');
$redirect_jenis = $redirect_jenis ?? '';
$redirect_kategori = $redirect_kategori ?? 0;
$redirect_q = $redirect_q ?? '';
$hari_ini = date('Y-m-d');
?>
<div class="overlay" id="modal-transaksi" aria-hidden="true">
    <div class="overlay-backdrop" data-close-modal></div>
    <section class="bottom-sheet" role="dialog" aria-modal="true" aria-labelledby="modal-transaksi-title" tabindex="-1">
        <div class="sheet-handle" aria-hidden="true"></div>
        <header class="sheet-header">
            <div>
                <p class="sheet-eyebrow">Catat keuangan</p>
                <h2 class="sheet-title" id="modal-transaksi-title">Tambah Transaksi</h2>
            </div>
            <button type="button" class="icon-btn tap-scale" data-close-modal aria-label="Tutup form">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </header>

        <form id="form-transaksi" class="form-transaksi" action="actions/transaksi_simpan.php" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id_transaksi" id="input-id-transaksi" value="">
            <input type="hidden" name="redirect_page" value="<?= e((string) $redirect_page) ?>">
            <input type="hidden" name="redirect_periode" value="<?= e((string) $redirect_periode) ?>">
            <input type="hidden" name="redirect_jenis" value="<?= e((string) $redirect_jenis) ?>">
            <input type="hidden" name="redirect_kategori" value="<?= e((string) $redirect_kategori) ?>">
            <input type="hidden" name="redirect_q" value="<?= e((string) $redirect_q) ?>">

            <fieldset class="field">
                <legend class="field-label">Jenis Transaksi</legend>
                <div class="segmented">
                    <label class="segmented-item segmented-in">
                        <input type="radio" name="jenis" value="pemasukan">
                        <span><span class="segmented-sign" aria-hidden="true">+</span> Pemasukan</span>
                    </label>
                    <label class="segmented-item segmented-out">
                        <input type="radio" name="jenis" value="pengeluaran" checked>
                        <span><span class="segmented-sign" aria-hidden="true">−</span> Pengeluaran</span>
                    </label>
                </div>
            </fieldset>

            <div class="field">
                <label class="field-label" for="input-kategori">Kategori</label>
                <select class="input select" id="input-kategori" name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($kategori as $k): ?>
                        <option value="<?= (int) $k['id_kategori'] ?>" data-jenis="<?= e((string) $k['jenis']) ?>">
                            <?= e((string) $k['ikon'] . ' ' . (string) $k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label class="field-label" for="input-nominal">Nominal</label>
                <div class="input-addon">
                    <span class="input-addon-prefix" aria-hidden="true">Rp</span>
                    <input class="input input-nominal" type="text" id="input-nominal" name="nominal"
                           inputmode="numeric" autocomplete="off" placeholder="0" maxlength="19" required>
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="input-tanggal">Tanggal</label>
                <input class="input" type="date" id="input-tanggal" name="tanggal" value="<?= e($hari_ini) ?>" required>
            </div>

            <div class="field">
                <label class="field-label" for="input-catatan">Catatan <span class="field-optional">(opsional)</span></label>
                <textarea class="input textarea" id="input-catatan" name="catatan" rows="2" maxlength="255"
                          placeholder="Contoh: Kopi pagi di kafe"></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block tap-scale" id="btn-submit-transaksi">
                Simpan Transaksi
            </button>
        </form>
    </section>
</div>
