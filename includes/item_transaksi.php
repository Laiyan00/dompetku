<?php
// includes/item_transaksi.php — satu kartu transaksi (dipakai index.php & riwayat.php)
$redirect_page = $redirect_page ?? 'index.php';
$redirect_periode = $redirect_periode ?? date('Y-m');
$redirect_jenis = $redirect_jenis ?? '';
$redirect_kategori = $redirect_kategori ?? 0;
$redirect_q = $redirect_q ?? '';
$item_index = $item_index ?? 0;

$item = $item ?? [];
$warna = warna_aman(isset($item['warna']) ? (string) $item['warna'] : null);
$is_masuk = ($item['jenis'] ?? '') === 'pemasukan';
$nominal_angka = (int) ($item['nominal'] ?? 0);
$nominal_teks = format_rupiah($nominal_angka);
$tanda_nominal = $is_masuk ? '+' : '-';
$catatan = trim((string) ($item['catatan'] ?? ''));
$nama_kategori = (string) ($item['nama_kategori'] ?? '');
$ikon = (string) ($item['ikon'] ?? '');
$tanggal = (string) ($item['tanggal'] ?? '');
$id_transaksi_item = (int) ($item['id_transaksi'] ?? 0);
$id_kategori_item = (int) ($item['id_kategori'] ?? 0);
$jenis_item = (string) ($item['jenis'] ?? '');
?>
<article class="txn-item tap-scale fade-slide-up" style="--stagger: <?= 3 + (int) $item_index ?>"
         tabindex="0" role="button"
         aria-label="Edit transaksi <?= e($nama_kategori) ?>, <?= e($tanda_nominal . $nominal_teks) ?>"
         data-id="<?= $id_transaksi_item ?>"
         data-jenis="<?= e($jenis_item) ?>"
         data-id-kategori="<?= $id_kategori_item ?>"
         data-nominal="<?= $nominal_angka ?>"
         data-tanggal="<?= e($tanggal) ?>"
         data-catatan="<?= e($catatan) ?>">
    <span class="txn-icon" style="background-color: <?= e($warna) ?>1A; color: <?= e($warna) ?>;" aria-hidden="true"><?= e($ikon) ?></span>

    <div class="txn-body">
        <p class="txn-title"><?= e($nama_kategori) ?></p>
        <p class="txn-meta">
            <span><?= e(format_tanggal_indo($tanggal)) ?></span>
            <?php if ($catatan !== ''): ?>
                <span class="txn-dot" aria-hidden="true">•</span>
                <span class="txn-note"><?= e($catatan) ?></span>
            <?php endif; ?>
        </p>
    </div>

    <div class="txn-side">
        <span class="txn-amount <?= $is_masuk ? 'is-income' : 'is-expense' ?>"><?= e($tanda_nominal . $nominal_teks) ?></span>
        <div class="txn-actions">
            <button type="button" class="icon-btn icon-btn-sm js-edit-trx tap-scale" aria-label="Edit transaksi <?= e($nama_kategori) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17z"/>
                    <path d="M13.5 6.5l3 3"/>
                </svg>
            </button>
            <form action="actions/transaksi_hapus.php" method="post" class="js-delete-form"
                  data-info="<?= e($nama_kategori . ' • ' . $tanda_nominal . $nominal_teks) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id_transaksi" value="<?= $id_transaksi_item ?>">
                <input type="hidden" name="redirect_page" value="<?= e((string) $redirect_page) ?>">
                <input type="hidden" name="redirect_periode" value="<?= e((string) $redirect_periode) ?>">
                <input type="hidden" name="redirect_jenis" value="<?= e((string) $redirect_jenis) ?>">
                <input type="hidden" name="redirect_kategori" value="<?= e((string) $redirect_kategori) ?>">
                <input type="hidden" name="redirect_q" value="<?= e((string) $redirect_q) ?>">
                <button type="submit" class="icon-btn icon-btn-sm icon-btn-danger tap-scale" aria-label="Hapus transaksi <?= e($nama_kategori) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16"/>
                        <path d="M9 7V4h6v3"/>
                        <path d="M6.5 7l1 13h9l1-13"/>
                        <path d="M10 11v5M14 11v5"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</article>
