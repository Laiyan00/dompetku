<?php
// includes/helpers.php

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape output HTML untuk mencegah XSS */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Format angka bulat ke format Rupiah (contoh: Rp 15.000) */
function format_rupiah(int|float|string $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

/** Ambil / buat token CSRF di session */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Validasi token CSRF dari form POST */
function verify_csrf(?string $token): bool
{
    return !empty($_SESSION['csrf_token'])
        && !empty($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Simpan pesan toast sementara (dipakai sebelum redirect) */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // 'success' atau 'error'
        'message' => $message,
    ];
}

/** Ambil lalu hapus pesan toast setelah ditampilkan */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Ambil nilai string dari array input dengan aman (array/objek dianggap kosong) */
function input_str(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : '';
}

/** Cek format periode YYYY-MM */
function periode_valid(?string $periode): bool
{
    return is_string($periode) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1;
}

/** Ambil periode dari GET; jika tidak valid pakai bulan berjalan */
function periode_dari_get(?string $periode): string
{
    return periode_valid($periode) ? $periode : date('Y-m');
}

/** Nama bulan Indonesia */
function bulan_indo(): array
{
    return [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
}

/** Label periode: "2026-12" menjadi "Desember 2026" */
function label_periode(string $periode): string
{
    if (!periode_valid($periode)) {
        return $periode;
    }
    $bulan = bulan_indo();
    $angka_bulan = (int) substr($periode, 5, 2);
    return $bulan[$angka_bulan] . ' ' . substr($periode, 0, 4);
}

/** Format tanggal Y-m-d menjadi "17 Des 2026" */
function format_tanggal_indo(string $tanggal): string
{
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $bulan_singkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return date('j', $ts) . ' ' . $bulan_singkat[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Pastikan warna berupa hex 6 digit (#RRGGBB) sebelum dipakai di atribut style */
function warna_aman(?string $warna, string $fallback = '#0F766E'): string
{
    return is_string($warna) && preg_match('/^#[0-9A-Fa-f]{6}$/', $warna) === 1 ? $warna : $fallback;
}

/**
 * Bangun URL redirect yang aman (whitelist halaman + parameter).
 * Hanya mengizinkan index.php atau riwayat.php dengan parameter yang sudah difilter.
 */
function redirect_tujuan(array $post): string
{
    $halaman = input_str($post, 'redirect_page');
    if (!in_array($halaman, ['index.php', 'riwayat.php'], true)) {
        $halaman = 'index.php';
    }

    $params = [];
    $periode = input_str($post, 'redirect_periode');
    if (periode_valid($periode)) {
        $params['periode'] = $periode;
    }

    if ($halaman === 'riwayat.php') {
        $jenis = input_str($post, 'redirect_jenis');
        if (in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
            $params['jenis'] = $jenis;
        }
        $kategori = filter_var(input_str($post, 'redirect_kategori'), FILTER_VALIDATE_INT);
        if ($kategori !== false && $kategori > 0) {
            $params['id_kategori'] = $kategori;
        }
        $q = trim(input_str($post, 'redirect_q'));
        if ($q !== '') {
            $params['q'] = $q;
        }
    }

    return $halaman . ($params ? '?' . http_build_query($params) : '');
}

/**
 * Validasi input transaksi di server.
 * Mengembalikan ['errors' => string[], 'data' => array].
 */
function validasi_transaksi(mysqli $conn, array $input): array
{
    $errors = [];
    $data = [
        'id_kategori' => 0,
        'jenis'       => '',
        'nominal'     => 0,
        'tanggal'     => '',
        'catatan'     => '',
    ];

    // Jenis: hanya 'pemasukan' atau 'pengeluaran'
    $jenis = input_str($input, 'jenis');
    $jenis_valid = in_array($jenis, ['pemasukan', 'pengeluaran'], true);
    if (!$jenis_valid) {
        $errors[] = 'Jenis transaksi tidak valid.';
    } else {
        $data['jenis'] = $jenis;
    }

    // Kategori: wajib bilangan bulat positif
    $id_kategori_raw = input_str($input, 'id_kategori');
    $id_kategori = filter_var($id_kategori_raw, FILTER_VALIDATE_INT);
    if ($id_kategori === false || $id_kategori <= 0) {
        $errors[] = 'Kategori wajib dipilih.';
        $id_kategori = 0;
    } else {
        $data['id_kategori'] = $id_kategori;
    }

    // Nominal: wajib digit saja (1-15 digit), positif, tanpa tanda minus/koma/huruf
    $nominal_raw = trim(input_str($input, 'nominal'));
    if (preg_match('/^[0-9]{1,15}$/', $nominal_raw) !== 1 || (int) $nominal_raw <= 0) {
        $errors[] = 'Nominal wajib berupa bilangan bulat lebih dari 0.';
    } else {
        $data['nominal'] = (int) $nominal_raw;
    }

    // Tanggal: wajib valid format Y-m-d (tanggal tidak di-roll seperti 2026-02-30)
    $tanggal = trim(input_str($input, 'tanggal'));
    $tgl = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$tgl || $tgl->format('Y-m-d') !== $tanggal) {
        $errors[] = 'Tanggal tidak valid.';
    } else {
        $data['tanggal'] = $tanggal;
    }

    // Catatan: opsional, maksimal 255 karakter
    $catatan = trim(input_str($input, 'catatan'));
    $panjang = function_exists('mb_strlen') ? mb_strlen($catatan, 'UTF-8') : strlen($catatan);
    if ($panjang > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    } else {
        $data['catatan'] = $catatan;
    }

    // Kategori harus ada di tabel kategori DAN jenisnya cocok
    if ($jenis_valid && $id_kategori > 0) {
        $stmt = $conn->prepare('SELECT jenis FROM kategori WHERE id_kategori = ? LIMIT 1');
        $stmt->bind_param('i', $id_kategori);
        $stmt->execute();
        $stmt->bind_result($jenis_kategori);
        $ada = $stmt->fetch();
        $stmt->close();

        if (!$ada) {
            $errors[] = 'Kategori tidak ditemukan.';
        } elseif ($jenis_kategori !== $jenis) {
            $errors[] = 'Kategori tidak sesuai dengan jenis transaksi.';
        }
    }

    return ['errors' => $errors, 'data' => $data];
}
