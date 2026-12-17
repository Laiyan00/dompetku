# PRD — DompetKu (Personal Finance Tracker)

- **Versi:** v1.0 (MVP)
- **Platform:** Web Mobile-First (siap ditingkatkan ke PWA)
- **Tech Stack:** PHP Native, MySQL, HTML5, CSS3, Vanilla JavaScript
- **Target Pengguna:** Pengguna tunggal (mahasiswa / pribadi)

## 1. Masalah & Tujuan
- **Masalah:** Uang saku atau pemasukan harian sering cepat habis tanpa disadari karena pengeluaran kecil (kopi, makan, transport) tidak tercatat rapi.
- **Tujuan:** Menyediakan aplikasi pencatat keuangan pribadi yang ringan, nyaman dibuka di HP, cepat untuk mencatat transaksi dalam hitungan detik, dan langsung menampilkan ringkasan saldo bulanan secara otomatis.

## 2. Ruang Lingkup (Scope)
### In-Scope (Wajib Selesai di v1.0)
- CRUD transaksi lengkap (Tambah, Lihat, Edit, Hapus) untuk Pemasukan dan Pengeluaran.
- Kategori bawaan lengkap dengan ikon dan warna pembeda.
- Dashboard ringkasan otomatis per bulan: Total Pemasukan, Total Pengeluaran, dan Sisa Saldo.
- Filter riwayat transaksi berdasarkan Bulan/Tahun, Jenis (Semua/Pemasukan/Pengeluaran), Kategori, dan pencarian catatan.
- Desain antarmuka modern *mobile-first* dengan animasi transisi yang halus (*bottom sheet*, *toast*, *micro-interactions*).

### Out-of-Scope (Ditunda ke Versi Berikutnya)
- Koneksi otomatis ke rekening bank / e-wallet.
- Login multi-pengguna & manajemen hak akses.
- Fitur *budgeting* (batas pengeluaran) dan grafik Chart.js (v1.1).
- Ekspor laporan CSV/PDF dan instalasi penuh PWA offline (v1.1).
- Scan foto struk otomatis (OCR).

## 3. Alur Pengguna Utama (User Flow)
1. Pengguna membuka `index.php` dan melihat ringkasan saldo bulan berjalan + daftar transaksi terbaru.
2. Pengguna menekan tombol **+ Tambah** di navigasi bawah, lalu panel form (*bottom sheet*) meluncur halus dari bawah layar.
3. Pengguna memilih jenis (Pemasukan / Pengeluaran), kategori (menyesuaikan jenis), nominal, tanggal (default hari ini), dan catatan opsional, lalu menekan **Simpan**.
4. Sistem memvalidasi data di server, menyimpannya ke database, mengarahkan kembali ke halaman sebelumnya, lalu menampilkan notifikasi singkat (*toast*) "Transaksi berhasil disimpan".
5. Untuk mengoreksi atau menghapus transaksi, pengguna mengetuk item di daftar riwayat lalu memilih **Edit** atau **Hapus** (disertai konfirmasi).

## 4. Kebutuhan Fungsional (Functional Requirements)

| Kode | Fitur | Kriteria Diterima (Acceptance Criteria) |
| :--- | :--- | :--- |
| FR-01 | Tambah Transaksi | Form menerima jenis, kategori sesuai jenis, nominal (> 0, bilangan bulat), tanggal, dan catatan opsional. Menolak input kosong, nol, negatif, atau huruf di nominal. |
| FR-02 | Dashboard Ringkasan | Menampilkan Total Pemasukan, Total Pengeluaran, dan Sisa Saldo bulan terpilih. Saat belum ada data, menampilkan `Rp 0` tanpa error PHP. |
| FR-03 | Daftar & Riwayat | Transaksi terurut dari tanggal terbaru lalu waktu input terbaru. Format mata uang `Rp 15.000` dengan warna hijau (pemasukan) dan merah-rose (pengeluaran). |
| FR-04 | Edit Transaksi | Semua kolom transaksi dapat diubah. Validasi sama ketat dengan FR-01 dan ringkasan saldo otomatis ikut berubah. |
| FR-05 | Hapus Transaksi | Menggunakan method POST dengan konfirmasi sebelum data dihapus agar aman dari salah pencet atau akses URL langsung. |
| FR-06 | Filter & Cari | Filter Bulan/Tahun memengaruhi kartu ringkasan dan daftar; filter Jenis, Kategori, dan pencarian teks catatan menyaring daftar transaksi. |
| FR-07 | Umpan Balik UI | Setiap aksi (simpan, edit, hapus, error validasi) menampilkan *toast notification* yang hilang otomatis dalam beberapa detik. |

## 5. Rancangan Database (MySQL — `dompetku`)

### Tabel `kategori`
- `id_kategori` — `INT UNSIGNED`, Primary Key, Auto Increment
- `nama_kategori` — `VARCHAR(50)`, Not Null
- `jenis` — `ENUM('pemasukan', 'pengeluaran')`, Not Null
- `ikon` — `VARCHAR(16)`, Not Null (contoh: emoji atau nama ikon SVG)
- `warna` — `CHAR(7)`, Not Null (kode hex, contoh: `#059669`)

### Tabel `transaksi`
- `id_transaksi` — `INT UNSIGNED`, Primary Key, Auto Increment
- `id_kategori` — `INT UNSIGNED`, Not Null, Foreign Key ke `kategori(id_kategori)`
- `jenis` — `ENUM('pemasukan', 'pengeluaran')`, Not Null
- `nominal` — `BIGINT UNSIGNED`, Not Null
- `tanggal` — `DATE`, Not Null
- `catatan` — `VARCHAR(255)`, Nullable
- `created_at` — `TIMESTAMP`, Default `CURRENT_TIMESTAMP`
- `updated_at` — `TIMESTAMP`, Default `CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`

*Catatan aturan data:* Nominal selalu disimpan sebagai bilangan bulat positif. Server wajib memastikan `kategori.jenis` cocok dengan `transaksi.jenis`.

## 6. Tema Visual & Prinsip Animasi
- **Gaya Desain:** Modern Fintech Minimalis — latar bersih abu-hangat (`#F6F7F9`), kartu putih (`#FFFFFF`) dengan border halus (`#E5E7EB`), aksen utama Teal/Emerald Gelap (`#0F766E`).
- **Tipografi:** `Plus Jakarta Sans` (dengan angka `tabular-nums` agar nominal Rupiah selalu sejajar rapi).
- **Tata Letak:** Mobile-first (lebar nyaman 360px–430px, di tengah saat dibuka di laptop) dengan navigasi bawah (*bottom navigation*) dan tombol `+` menonjol.
- **Standar Animasi:** Halus, cepat (150ms–320ms), tidak berlebihan, hanya menganimasikan `transform` dan `opacity`, serta mendukung pengaturan aksesibilitas `prefers-reduced-motion`.

## 7. Kebutuhan Non-Fungsional (Keamanan & Kualitas)
- Seluruh query berparameter wajib menggunakan *prepared statements* (mysqli/PDO) untuk mencegah SQL Injection.
- Seluruh teks dari database wajib dibungkus `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` saat ditampilkan untuk mencegah XSS.
- Form POST (simpan, edit, hapus) dilindungi token CSRF sederhana via PHP Session.
- File kredensial `config/koneksi.php` tidak boleh ikut di-push ke GitHub (dimasukkan ke `.gitignore`).
- Responsif dan rapi tanpa *horizontal scroll* pada layar 360px maupun desktop 1280px.

## 8. Kriteria Selesai (Definition of Done)
- FR-01 hingga FR-07 lulus uji manual dengan minimal 10 transaksi di 2 bulan berbeda.
- Tidak ada warning/error PHP saat database kosong maupun hasil filter kosong.
- Pengujian keamanan dasar lulus: input tag `<script>` di catatan tidak tereksekusi, dan input nominal `-5000` atau huruf ditolak server.
- Repository GitHub rapi dengan `README.md` cara menjalankan proyek dan tanpa file kredensial lokal.
