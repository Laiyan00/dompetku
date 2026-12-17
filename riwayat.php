<?php
// riwayat.php — Daftar lengkap transaksi + filter periode/jenis/kategori/pencarian
require_once __DIR__ . '/includes/helpers.php';

$galat_db = false;
$conn = null;
$koneksi_file = __DIR__ . '/config/koneksi.php';

$periode = periode_dari_get(isset($_GET['periode']) && is_string($_GET['periode']) ? $_GET['periode'] : null);
$awal = $periode . '-01';
$akhir = date('Y-m-01', strtotime($awal . ' +1 month'));

$jenis_filter = isset($_GET['jenis']) && is_string($_GET['jenis']) ? $_GET['jenis'] : 'semua';
if (!in_array($jenis_filter, ['semua', 'pemasukan', 'pengeluaran'], true)) {
    $jenis_filter = 'semua';
}

$kategori_filter = 0;
if (isset($_GET['id_kategori']) && is_string($_GET['id_kategori'])) {
    $cek_kategori = filter_var($_GET['id_kategori'], FILTER_VALIDATE_INT);
    if ($cek_kategori !== false && $cek_kategori > 0) {
        $kategori_filter = $cek_kategori;
    }
}

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if ($q !== '') {
    $panjang_q = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);
    if ($panjang_q > 100) {
        $q = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
    }
}

$total_pemasukan = 0;
$total_pengeluaran = 0;
$transaksi_list = [];
$kategori = [];

if (!is_file($koneksi_file)) {
    $galat_db = true;
} else {
    try {
        require $koneksi_file;
        if (!isset($conn) || !($conn instanceof mysqli)) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
    } catch (Throwable $e) {
        $galat_db = true;
    }
}

if (!$galat_db) {
    try {
        // Ringkasan kecil: hanya dipengaruhi filter periode
        $stmt = $conn->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS total_pemasukan,
                COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS total_pengeluaran
             FROM transaksi
             WHERE tanggal >= ? AND tanggal < ?"
        );
        $stmt->bind_param('ss', $awal, $akhir);
        $stmt->execute();
        $ringkasan = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($ringkasan) {
            $total_pemasukan = (int) $ringkasan['total_pemasukan'];
            $total_pengeluaran = (int) $ringkasan['total_pengeluaran'];
        }

        // Daftar transaksi dengan filter
        $sql = "SELECT t.id_transaksi, t.id_kategori, t.jenis, t.nominal, t.tanggal, t.catatan,
                       k.nama_kategori, k.ikon, k.warna
                FROM transaksi t
                INNER JOIN kategori k ON k.id_kategori = t.id_kategori
                WHERE t.tanggal >= ? AND t.tanggal < ?
                  AND (? = 'semua' OR t.jenis = ?)
                  AND (? = 0 OR t.id_kategori = ?)
                  AND (? = '' OR t.catatan LIKE ? ESCAPE '\\\\')
                ORDER BY t.tanggal DESC, t.id_transaksi DESC";
        $stmt = $conn->prepare($sql);
        $pola = '%' . addcslashes($q, '%_\\') . '%';
        $stmt->bind_param(
            'ssssiiss',
            $awal,
            $akhir,
            $jenis_filter,
            $jenis_filter,
            $kategori_filter,
            $kategori_filter,
            $q,
            $pola
        );
        $stmt->execute();
        $hasil = $stmt->get_result();
        while ($baris = $hasil->fetch_assoc()) {
            $transaksi_list[] = $baris;
        }
        $stmt->close();

        // Daftar kategori untuk filter & form
        $stmt = $conn->prepare(
            'SELECT id_kategori, nama_kategori, jenis, ikon, warna
             FROM kategori
             ORDER BY jenis ASC, nama_kategori ASC'
        );
        $stmt->execute();
        $hasil = $stmt->get_result();
        while ($baris = $hasil->fetch_assoc()) {
            $kategori[] = $baris;
        }
        $stmt->close();
    } catch (Throwable $e) {
        $galat_db = true;
        $total_pemasukan = 0;
        $total_pengeluaran = 0;
        $transaksi_list = [];
        $kategori = [];
    }
}

$sisa = $total_pemasukan - $total_pengeluaran;
$filter_aktif = ($jenis_filter !== 'semua') || ($kategori_filter > 0) || ($q !== '');

// Konteks untuk modal & item transaksi
$page_title = 'Riwayat';
$active_page = 'riwayat';
$redirect_page = 'riwayat.php';
$redirect_periode = $periode;
$redirect_jenis = $jenis_filter;
$redirect_kategori = $kategori_filter;
$redirect_q = $q;

require __DIR__ . '/includes/header.php';
?>

<div class="page-head fade-slide-up" style="--stagger: 0">
    <div>
        <p class="eyebrow">Semua catatan</p>
        <h1 class="page-title">Riwayat</h1>
    </div>
    <span class="period-chip"><?= e(label_periode($periode)) ?></span>
</div>

<?php if ($galat_db): ?>
    <div class="notice notice-error fade-slide-up" style="--stagger: 0" role="alert">
        Data belum bisa dimuat. Periksa koneksi database di <code>config/koneksi.php</code>.
    </div>
<?php endif; ?>

<div class="summary-grid fade-slide-up" style="--stagger: 1">
    <div class="summary-card summary-in">
        <span class="summary-label">Pemasukan</span>
        <strong class="summary-value"><?= e(format_rupiah($total_pemasukan)) ?></strong>
    </div>
    <div class="summary-card summary-out">
        <span class="summary-label">Pengeluaran</span>
        <strong class="summary-value"><?= e(format_rupiah($total_pengeluaran)) ?></strong>
    </div>
    <div class="summary-card summary-total">
        <span class="summary-label">Sisa Saldo</span>
        <strong class="summary-value"><?= e(format_rupiah($sisa)) ?></strong>
    </div>
</div>

<form class="filter-card fade-slide-up" style="--stagger: 2" method="get" action="riwayat.php" id="form-filter">
    <div class="filter-row">
        <div class="field">
            <label class="field-label" for="filter-periode">Periode</label>
            <input type="month" class="input" id="filter-periode" name="periode" value="<?= e($periode) ?>">
        </div>
        <div class="field">
            <label class="field-label" for="filter-jenis">Jenis</label>
            <select class="input select" id="filter-jenis" name="jenis">
                <option value="semua"<?= $jenis_filter === 'semua' ? ' selected' : '' ?>>Semua</option>
                <option value="pemasukan"<?= $jenis_filter === 'pemasukan' ? ' selected' : '' ?>>Pemasukan</option>
                <option value="pengeluaran"<?= $jenis_filter === 'pengeluaran' ? ' selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>
    </div>
    <div class="filter-row">
        <div class="field">
            <label class="field-label" for="filter-kategori">Kategori</label>
            <select class="input select" id="filter-kategori" name="id_kategori">
                <option value="0">Semua kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id_kategori'] ?>" data-jenis="<?= e((string) $k['jenis']) ?>"<?= $kategori_filter === (int) $k['id_kategori'] ? ' selected' : '' ?>>
                        <?= e((string) $k['ikon'] . ' ' . (string) $k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="field-label" for="filter-q">Cari catatan</label>
            <input type="search" class="input" id="filter-q" name="q" value="<?= e($q) ?>"
                   placeholder="Kata kunci..." maxlength="100" autocomplete="off">
        </div>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm tap-scale">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="M20 20l-3.5-3.5"/>
            </svg>
            Terapkan
        </button>
        <a href="riwayat.php" class="btn btn-ghost btn-sm tap-scale">Reset</a>
    </div>
</form>

<section class="section fade-slide-up" style="--stagger: 3">
    <div class="section-head">
        <h2 class="section-title">Daftar Transaksi</h2>
        <span class="section-count"><?= count($transaksi_list) ?> transaksi</span>
    </div>

    <?php if (empty($transaksi_list)): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="M20 20l-3.5-3.5"/>
                    <path d="M8.5 11h5"/>
                </svg>
            </span>
            <?php if ($filter_aktif): ?>
                <h3 class="empty-title">Tidak ada transaksi yang cocok</h3>
                <p class="empty-text">Coba ubah filter jenis, kategori, atau kata kunci pencarianmu.</p>
                <a href="riwayat.php?periode=<?= e(rawurlencode($periode)) ?>" class="btn btn-ghost btn-sm tap-scale">Hapus Filter</a>
            <?php else: ?>
                <h3 class="empty-title">Belum ada transaksi</h3>
                <p class="empty-text">Belum ada catatan di <?= e(label_periode($periode)) ?>. Tekan tombol + untuk mulai mencatat.</p>
                <button type="button" class="btn btn-primary btn-sm tap-scale" data-open-modal="tambah">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    Tambah Transaksi
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="txn-list">
            <?php $item_index = 0; ?>
            <?php foreach ($transaksi_list as $item): ?>
                <?php include __DIR__ . '/includes/item_transaksi.php'; ?>
                <?php $item_index++; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/modal_transaksi.php'; ?>
<?php require __DIR__ . '/includes/bottom_nav.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
