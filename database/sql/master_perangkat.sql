-- ============================================================
-- master_perangkat
-- ------------------------------------------------------------
-- Dropdown pemilih alat (Dashboard Public & Admin) + kolom "ID
-- Perangkat" sekarang ambil dari tabel ini, bukan hardcode PHP.
--
-- Jalankan SEKALI di database APLIKASI (BUKAN `raw_monitoring` —
-- tabel ini sejenis laporan_monitoring/master_baku_mutu, dibuat
-- manual, lihat app/Models/MasterPerangkat.php).
--
-- Alat ke-2 nanti: cukup INSERT 1 baris baru (aktif = 1), tidak
-- perlu ubah kode PHP.
-- ============================================================

CREATE TABLE IF NOT EXISTS `master_perangkat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_alat` VARCHAR(50) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `master_perangkat_kode_alat_unique` (`kode_alat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Isi baris alat yang sudah jalan (sama persis dengan literal hardcode
-- lama). INSERT IGNORE supaya aman dijalankan ulang.
INSERT IGNORE INTO `master_perangkat` (`kode_alat`, `aktif`, `created_at`, `updated_at`)
VALUES ('BBSPJIS-AQM-01', 1, NOW(), NOW());
