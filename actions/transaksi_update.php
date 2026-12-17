<?php
// actions/transaksi_update.php — FR-04 Edit transaksi (POST + CSRF + PRG)
require_once __DIR__ . '/../includes/helpers.php';

// Tolak semua method selain POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    set_flash('error', 'Permintaan tidak valid.');
    header('Location: ../index.php', true, 303);
    exit;
}

$tujuan = '../' . redirect_tujuan($_POST);

// Validasi CSRF
if (!verify_csrf(input_str($_POST, 'csrf_token'))) {
    set_flash('error', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    header('Location: ' . $tujuan, true, 303);
    exit;
}

$koneksi_file = __DIR__ . '/../config/koneksi.php';
if (!is_file($koneksi_file)) {
    set_flash('error', 'Konfigurasi database belum tersedia.');
    header('Location: ' . $tujuan, true, 303);
    exit;
}

try {
    require $koneksi_file;
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Koneksi database tidak tersedia.');
    }

    // Validasi id transaksi
    $id_transaksi = filter_var(input_str($_POST, 'id_transaksi'), FILTER_VALIDATE_INT);
    if ($id_transaksi === false || $id_transaksi <= 0) {
        set_flash('error', 'Transaksi tidak ditemukan.');
        header('Location: ' . $tujuan, true, 303);
        exit;
    }

    // Pastikan transaksi ada
    $stmt = $conn->prepare('SELECT id_transaksi FROM transaksi WHERE id_transaksi = ? LIMIT 1');
    $stmt->bind_param('i', $id_transaksi);
    $stmt->execute();
    $stmt->store_result();
    $ada_transaksi = $stmt->num_rows > 0;
    $stmt->close();

    if (!$ada_transaksi) {
        set_flash('error', 'Transaksi tidak ditemukan.');
        header('Location: ' . $tujuan, true, 303);
        exit;
    }

    // Validasi field sama ketat dengan tambah transaksi
    $hasil = validasi_transaksi($conn, $_POST);
    if (!empty($hasil['errors'])) {
        set_flash('error', $hasil['errors'][0]);
        header('Location: ' . $tujuan, true, 303);
        exit;
    }

    $data = $hasil['data'];
    $id_kategori = $data['id_kategori'];
    $jenis = $data['jenis'];
    $nominal = $data['nominal'];
    $tanggal = $data['tanggal'];
    $catatan = $data['catatan'] === '' ? null : $data['catatan'];

    $stmt = $conn->prepare(
        'UPDATE transaksi
         SET id_kategori = ?, jenis = ?, nominal = ?, tanggal = ?, catatan = ?
         WHERE id_transaksi = ?'
    );
    $stmt->bind_param('isissi', $id_kategori, $jenis, $nominal, $tanggal, $catatan, $id_transaksi);
    $stmt->execute();
    $stmt->close();

    set_flash('success', 'Transaksi berhasil diperbarui.');
} catch (Throwable $e) {
    set_flash('error', 'Terjadi kesalahan saat memperbarui transaksi. Silakan coba lagi.');
}

header('Location: ' . $tujuan, true, 303);
exit;
