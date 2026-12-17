# DompetKu — Personal Finance Tracker (v1.0 MVP)

Aplikasi web pencatatan keuangan pribadi yang ringan dan *mobile-first*. Pengguna dapat mencatat pemasukan dan pengeluaran dalam hitungan detik, melihat ringkasan saldo bulanan, serta memfilter riwayat transaksi.

## Fitur

- **Tambah transaksi** lewat *bottom sheet*: jenis, kategori (menyesuaikan jenis), nominal, tanggal, catatan opsional.
- **Dashboard ringkasan** bulanan: Total Pemasukan, Total Pengeluaran, dan Sisa Saldo.
- **Riwayat lengkap** dengan urutan tanggal terbaru, filter periode (bulan/tahun), jenis, kategori, dan pencarian catatan.
- **Edit & hapus transaksi** dengan validasi server yang ketat dan konfirmasi sebelum menghapus.
- **Toast notification** untuk setiap aksi simpan, edit, hapus, dan error validasi (hilang otomatis dalam 3 detik).

## Tech Stack

- PHP Native (mysqli + prepared statements)
- MySQL / MariaDB (database `dompetku`, 2 tabel: `kategori`, `transaksi`)
- HTML5, CSS3 murni (tanpa framework), Vanilla JavaScript
- Google Fonts: Plus Jakarta Sans

## Struktur Folder

```text
dompetku/
├── actions/
│   ├── transaksi_simpan.php
│   ├── transaksi_update.php
│   └── transaksi_hapus.php
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   └── animations.css
│   ├── img/                  # ikon PWA (siap dipakai nanti)
│   └── js/
│       └── app.js
├── config/
│   ├── koneksi.example.php   # aman di-commit
│   └── koneksi.php           # lokal saja, diabaikan .gitignore
├── database/
│   └── dompetku.sql
├── docs/
│   └── PRD.md
├── includes/
│   ├── helpers.php
│   ├── header.php
│   ├── item_transaksi.php
│   ├── modal_transaksi.php
│   ├── bottom_nav.php
│   └── footer.php
├── index.php                 # dashboard ringkasan + 10 transaksi terbaru
├── riwayat.php               # daftar lengkap + filter & pencarian
├── .gitignore
└── README.md
```

## Cara Setup Lokal (FlyEnv + DBX)

1. **Jalankan layanan** di FlyEnv: aktifkan **PHP** (disarankan 8.1+) dan **MySQL/MariaDB**.
2. **Buat database & impor skema**
   - Buka **DBX** (atau phpMyAdmin / HeidiSQL), buat koneksi ke `127.0.0.1:3306` dengan user `root`.
   - Jalankan isi file `database/dompetku.sql`. File ini membuat database `dompetku`, tabel `kategori` + `transaksi`, dan kategori bawaan.
3. **Buat konfigurasi koneksi lokal**
   - Salin `config/koneksi.example.php` menjadi `config/koneksi.php`.
   - Sesuaikan `$host`, `$user`, `$pass`, `$db`, dan `$port` dengan pengaturan MySQL di FlyEnv.
   - File `config/koneksi.php` sudah masuk `.gitignore`; jangan pernah di-commit.
4. **Arahkan web server ke folder proyek**
   - Di FlyEnv, buat site baru yang mengarah ke folder `dompetku` dan gunakan domain lokal (misalnya `http://dompetku.test`).
   - Alternatif cepat dari terminal di folder proyek: `php -S 127.0.0.1:8000`, lalu buka `http://127.0.0.1:8000`.
5. **Buka aplikasi** di browser dan mulai mencatat transaksi.

## Keamanan

- Semua query berparameter memakai **prepared statements mysqli**.
- Semua output dari database dan input pengguna dibungkus `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- Semua aksi di `actions/` hanya menerima **POST**, memvalidasi **token CSRF** (`verify_csrf()`), dan memakai pola **PRG** (Post-Redirect-Get) dengan whitelist halaman tujuan (`index.php`, `riwayat.php`) untuk mencegah open redirect.
- Validasi server: `jenis` hanya `pemasukan`/`pengeluaran`, `nominal` wajib bilangan bulat positif, `tanggal` valid format `Y-m-d`, `catatan` maksimal 255 karakter, serta `id_kategori` harus ada dan jenisnya cocok.
- Hapus transaksi tidak pernah lewat GET dan selalu memerlukan konfirmasi.
- `config/koneksi.php` diabaikan Git.
