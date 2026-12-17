<?php
// actions/transaksi_simpan.php — FR-01 Tambah transaksi (POST + CSRF + PRG)
require_once __DIR__ . '/../includes/helpers.php';

// Tolak semua method selain POST
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    set_flash('error', 'Permintaan tidak valid.');
    header('Location: ../index.php', true, 303);
    exit;
}

// Tujuan redirect aman (whitelist index.php / riwayat.php)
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
        'INSERT INTO transaksi (id_kategori, jenis, nominal, tanggal, catatan) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('isiss', $id_kategori, $jenis, $nominal, $tanggal, $catatan);
    $stmt->execute();
    $stmt->close();

    set_flash('success', 'Transaksi berhasil disimpan.');
} catch (Throwable $e) {
    set_flash('error', 'Terjadi kesalahan saat menyimpan transaksi. Silakan coba lagi.');
}

header('Location: ' . $tujuan, true, 303);
exit;
