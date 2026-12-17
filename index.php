<?php
// index.php — Dashboard ringkasan bulanan + 10 transaksi terbaru
require_once __DIR__ . '/includes/helpers.php';

$galat_db = false;
$conn = null;
$koneksi_file = __DIR__ . '/config/koneksi.php';

$periode = periode_dari_get(isset($_GET['periode']) && is_string($_GET['periode']) ? $_GET['periode'] : null);
$awal = $periode . '-01';
$akhir = date('Y-m-01', strtotime($awal . ' +1 month'));

$total_pemasukan = 0;
$total_pengeluaran = 0;
$transaksi_terbaru = [];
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
        // Ringkasan periode terpilih (tetap 0 bila data kosong)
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

        // 10 transaksi terbaru pada periode terpilih
        $stmt = $conn->prepare(
            'SELECT t.id_transaksi, t.id_kategori, t.jenis, t.nominal, t.tanggal, t.catatan,
                    k.nama_kategori, k.ikon, k.warna
             FROM transaksi t
             INNER JOIN kategori k ON k.id_kategori = t.id_kategori
             WHERE t.tanggal >= ? AND t.tanggal < ?
             ORDER BY t.tanggal DESC, t.id_transaksi DESC
             LIMIT 10'
        );
        $stmt->bind_param('ss', $awal, $akhir);
        $stmt->execute();
        $hasil = $stmt->get_result();
        while ($baris = $hasil->fetch_assoc()) {
            $transaksi_terbaru[] = $baris;
        }
        $stmt->close();

        // Daftar kategori untuk form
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
        $transaksi_terbaru = [];
        $kategori = [];
    }
}

$sisa = $total_pemasukan - $total_pengeluaran;

// Konteks untuk modal & item transaksi
$page_title = 'Beranda';
$active_page = 'beranda';
$redirect_page = 'index.php';
$redirect_periode = $periode;
$redirect_jenis = '';
$redirect_kategori = 0;
$redirect_q = '';

require __DIR__ . '/includes/header.php';
?>

<div class="page-head fade-slide-up" style="--stagger: 0">
    <div>
        <p class="eyebrow">Ringkasan keuangan</p>
        <h1 class="page-title">Beranda</h1>
    </div>
    <form class="period-form" method="get" action="index.php">
        <label class="sr-only" for="periode-index">Pilih bulan dan tahun</label>
        <input type="month" class="input input-period js-auto-submit" id="periode-index" name="periode"
               value="<?= e($periode) ?>" required>
        <noscript><button type="submit" class="btn btn-ghost btn-sm">Tampilkan</button></noscript>
    </form>
</div>

<?php if ($galat_db): ?>
    <div class="notice notice-error fade-slide-up" style="--stagger: 0" role="alert">
        Data belum bisa dimuat. Periksa koneksi database di <code>config/koneksi.php</code>.
    </div>
<?php endif; ?>

<section class="balance-card fade-slide-up" style="--stagger: 1" aria-label="Ringkasan saldo <?= e(label_periode($periode)) ?>">
    <div class="balance-top">
        <span class="balance-label">Sisa Saldo</span>
        <span class="balance-period"><?= e(label_periode($periode)) ?></span>
    </div>
    <p class="balance-amount"><?= e(format_rupiah($sisa)) ?></p>
    <div class="balance-grid">
        <div class="balance-stat">
            <span class="stat-label">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M6 13l6 6 6-6"/>
                </svg>
                Pemasukan
            </span>
            <span class="stat-value"><?= e(format_rupiah($total_pemasukan)) ?></span>
        </div>
        <div class="balance-stat">
            <span class="stat-label">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 19V5M6 11l6-6 6 6"/>
                </svg>
                Pengeluaran
            </span>
            <span class="stat-value"><?= e(format_rupiah($total_pengeluaran)) ?></span>
        </div>
    </div>
</section>

<section class="section fade-slide-up" style="--stagger: 2">
    <div class="section-head">
        <h2 class="section-title">Transaksi Terbaru</h2>
        <a class="link-more" href="riwayat.php?periode=<?= e(rawurlencode($periode)) ?>">
            Lihat semua
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 6l6 6-6 6"/>
            </svg>
        </a>
    </div>

    <?php if (empty($transaksi_terbaru)): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5z"/>
                    <path d="M16 12h5"/>
                    <circle cx="16.5" cy="12" r="0.6" fill="currentColor"/>
                </svg>
            </span>
            <h3 class="empty-title">Belum ada transaksi</h3>
            <p class="empty-text">Tekan tombol + di bawah untuk mencatat pemasukan atau pengeluaran pertamamu di <?= e(label_periode($periode)) ?>.</p>
            <button type="button" class="btn btn-primary btn-sm tap-scale" data-open-modal="tambah">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Tambah Transaksi
            </button>
        </div>
    <?php else: ?>
        <div class="txn-list">
            <?php $item_index = 0; ?>
            <?php foreach ($transaksi_terbaru as $item): ?>
                <?php include __DIR__ . '/includes/item_transaksi.php'; ?>
                <?php $item_index++; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/modal_transaksi.php'; ?>
<?php require __DIR__ . '/includes/bottom_nav.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
