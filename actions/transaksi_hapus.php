<?php
// actions/transaksi_hapus.php — FR-05 Hapus transaksi (POST + CSRF + PRG)
require_once __DIR__ . '/../includes/helpers.php';

// Tolak semua method selain POST (hapus tidak boleh lewat GET)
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

    $id_transaksi = filter_var(input_str($_POST, 'id_transaksi'), FILTER_VALIDATE_INT);
    if ($id_transaksi === false || $id_transaksi <= 0) {
        set_flash('error', 'Transaksi tidak ditemukan.');
        header('Location: ' . $tujuan, true, 303);
        exit;
    }

    $stmt = $conn->prepare('DELETE FROM transaksi WHERE id_transaksi = ?');
    $stmt->bind_param('i', $id_transaksi);
    $stmt->execute();
    $terhapus = $stmt->affected_rows;
    $stmt->close();

    if ($terhapus < 1) {
        set_flash('error', 'Transaksi tidak ditemukan.');
    } else {
        set_flash('success', 'Transaksi berhasil dihapus.');
    }
} catch (Throwable $e) {
    set_flash('error', 'Terjadi kesalahan saat menghapus transaksi. Silakan coba lagi.');
}

header('Location: ' . $tujuan, true, 303);
exit;
