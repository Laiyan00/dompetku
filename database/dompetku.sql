-- ============================================================
-- DompetKu v1.0 (MVP) — Skema Database
-- Database: dompetku (MySQL / MariaDB, utf8mb4)
-- Cara impor: DBX / phpMyAdmin / CLI:
--   mysql -u root -p < database/dompetku.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `dompetku`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dompetku`;

-- ------------------------------------------------------------
-- Tabel: kategori
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
  `id_kategori`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50)  NOT NULL,
  `jenis`         ENUM('pemasukan', 'pengeluaran') NOT NULL,
  `ikon`          VARCHAR(16)  NOT NULL,
  `warna`         CHAR(7)      NOT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uniq_nama_jenis` (`nama_kategori`, `jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel: transaksi
-- nominal selalu bilangan bulat positif (BIGINT UNSIGNED)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `id_kategori`  INT UNSIGNED     NOT NULL,
  `jenis`        ENUM('pemasukan', 'pengeluaran') NOT NULL,
  `nominal`      BIGINT UNSIGNED  NOT NULL,
  `tanggal`      DATE             NOT NULL,
  `catatan`      VARCHAR(255)     NULL DEFAULT NULL,
  `created_at`   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_kategori` (`id_kategori`),
  CONSTRAINT `fk_transaksi_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Data awal: kategori bawaan (aman dijalankan ulang)
-- ------------------------------------------------------------
INSERT IGNORE INTO `kategori` (`nama_kategori`, `jenis`, `ikon`, `warna`) VALUES
  ('Gaji',          'pemasukan',   '💼', '#059669'),
  ('Bonus',         'pemasukan',   '🎁', '#0D9488'),
  ('Investasi',     'pemasukan',   '📈', '#0284C7'),
  ('Pemberian',     'pemasukan',   '🤝', '#7C3AED'),
  ('Lainnya',       'pemasukan',   '💰', '#0F766E'),
  ('Makan & Minum', 'pengeluaran', '🍜', '#E11D48'),
  ('Transportasi',  'pengeluaran', '🚌', '#EA580C'),
  ('Belanja',       'pengeluaran', '🛍️', '#DB2777'),
  ('Tagihan',       'pengeluaran', '🧾', '#D97706'),
  ('Hiburan',       'pengeluaran', '🎮', '#7C3AED'),
  ('Kesehatan',     'pengeluaran', '💊', '#0EA5E9'),
  ('Pendidikan',    'pengeluaran', '📚', '#2563EB'),
  ('Lainnya',       'pengeluaran', '📦', '#64748B');
