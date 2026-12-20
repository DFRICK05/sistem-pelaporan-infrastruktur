-- =============================================================================
-- RESET DATA TRANSAKSI (Mulai dari 0 Laporan)
-- Tetap mempertahankan master data: roles, wilayah, dinas_instansi,
-- kategori_kerusakan, pengaturan_sistem, dan akun login (users).
-- =============================================================================

USE `db_lapor_infrastruktur`;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `log_aktivitas`;
TRUNCATE TABLE `notifikasi`;
TRUNCATE TABLE `rating_penanganan`;
TRUNCATE TABLE `dukungan_laporan`;
TRUNCATE TABLE `komentar_laporan`;
TRUNCATE TABLE `riwayat_status`;
TRUNCATE TABLE `surat_tugas`;
TRUNCATE TABLE `lampiran_foto`;
TRUNCATE TABLE `laporan`;

-- Reset last_login_at akun agar bersih
UPDATE `users` SET `last_login_at` = NULL;

SET FOREIGN_KEY_CHECKS = 1;
