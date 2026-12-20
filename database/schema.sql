-- =============================================================================
-- SISTEM PELAPORAN KERUSAKAN INFRASTRUKTUR & FASILITAS UMUM
-- Database: db_lapor_infrastruktur
-- Tugas Besar Pemrograman Web II (UAS) - Universitas Informatika dan Bisnis Indonesia
-- Kelompok: Muhamad Dhaffa Ardisa Pratama (124111022) & Nanda Cahya Kusuma (124111029)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `db_lapor_infrastruktur`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_lapor_infrastruktur`;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_kinerja_petugas`;
DROP VIEW IF EXISTS `v_statistik_kategori`;
DROP VIEW IF EXISTS `v_statistik_wilayah`;
DROP VIEW IF EXISTS `v_laporan_lengkap`;

DROP TABLE IF EXISTS `log_aktivitas`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `rating_penanganan`;
DROP TABLE IF EXISTS `dukungan_laporan`;
DROP TABLE IF EXISTS `komentar_laporan`;
DROP TABLE IF EXISTS `riwayat_status`;
DROP TABLE IF EXISTS `surat_tugas`;
DROP TABLE IF EXISTS `lampiran_foto`;
DROP TABLE IF EXISTS `laporan`;
DROP TABLE IF EXISTS `pengaturan_sistem`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `kategori_kerusakan`;
DROP TABLE IF EXISTS `dinas_instansi`;
DROP TABLE IF EXISTS `wilayah`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabel roles (Master Peran / RBAC)
-- -----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(30) NOT NULL UNIQUE,
  `nama_peran` VARCHAR(60) NOT NULL,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 2. Tabel wilayah (Master Kelurahan / RW / RT)
-- -----------------------------------------------------------------------------
CREATE TABLE `wilayah` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode_wilayah` VARCHAR(20) NOT NULL UNIQUE,
  `kelurahan` VARCHAR(80) NOT NULL,
  `kecamatan` VARCHAR(80) NOT NULL DEFAULT 'Kiaracondong',
  `rw` VARCHAR(5) NOT NULL,
  `rt` VARCHAR(5) NOT NULL,
  `nama_ketua` VARCHAR(100) NULL,
  `kontak_ketua` VARCHAR(25) NULL,
  `latitude` DECIMAL(10, 8) NOT NULL,
  `longitude` DECIMAL(11, 8) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_kel_rw_rt` (`kelurahan`, `rw`, `rt`)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 3. Tabel dinas_instansi (Instansi / Unit Teknis Terkait)
-- -----------------------------------------------------------------------------
CREATE TABLE `dinas_instansi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode_dinas` VARCHAR(20) NOT NULL UNIQUE,
  `nama_dinas` VARCHAR(120) NOT NULL,
  `singkatan` VARCHAR(25) NOT NULL,
  `alamat` TEXT NULL,
  `telepon` VARCHAR(25) NULL,
  `email` VARCHAR(100) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 4. Tabel kategori_kerusakan (Master Kategori Infrastruktur + SLA Default)
-- -----------------------------------------------------------------------------
CREATE TABLE `kategori_kerusakan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(40) NOT NULL UNIQUE,
  `nama` VARCHAR(80) NOT NULL,
  `deskripsi` TEXT NULL,
  `default_dinas_id` INT UNSIGNED NULL,
  `sla_jam_default` INT UNSIGNED NOT NULL DEFAULT 72,
  `ikon` VARCHAR(40) NOT NULL DEFAULT 'alert-triangle',
  `warna_hex` VARCHAR(10) NOT NULL DEFAULT '#0D7A6D',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_kategori_dinas` FOREIGN KEY (`default_dinas_id`)
    REFERENCES `dinas_instansi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 5. Tabel users (Multi-Peran: Warga, Ketua RT/RW, Admin Kelurahan, Petugas Teknis)
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL,
  `role` ENUM('pelapor', 'rt_rw', 'admin', 'petugas') NOT NULL DEFAULT 'pelapor',
  `wilayah_id` INT UNSIGNED NULL,
  `dinas_id` INT UNSIGNED NULL,
  `nik` VARCHAR(16) NULL UNIQUE,
  `nip` VARCHAR(25) NULL UNIQUE,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(25) NULL,
  `alamat` TEXT NULL,
  `jabatan` VARCHAR(80) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_wilayah` (`wilayah_id`),
  INDEX `idx_users_dinas` (`dinas_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_users_wilayah` FOREIGN KEY (`wilayah_id`) REFERENCES `wilayah` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_dinas` FOREIGN KEY (`dinas_id`) REFERENCES `dinas_instansi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 6. Tabel pengaturan_sistem (Konfigurasi Portal & Peta)
-- -----------------------------------------------------------------------------
CREATE TABLE `pengaturan_sistem` (
  `kunci` VARCHAR(60) PRIMARY KEY,
  `nilai` TEXT NOT NULL,
  `keterangan` VARCHAR(255) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 7. Tabel laporan (Tabel Inti Tiket Kerusakan Infrastruktur)
-- -----------------------------------------------------------------------------
CREATE TABLE `laporan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `kode_tiket` VARCHAR(30) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `kategori_id` INT UNSIGNED NOT NULL,
  `wilayah_id` INT UNSIGNED NOT NULL,
  `dinas_id` INT UNSIGNED NULL,
  `verifikator_id` INT UNSIGNED NULL,
  `admin_id` INT UNSIGNED NULL,
  `petugas_id` INT UNSIGNED NULL,
  `judul` VARCHAR(160) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `alamat` TEXT NOT NULL,
  `patokan` VARCHAR(150) NULL,
  `latitude` DECIMAL(10, 8) NOT NULL,
  `longitude` DECIMAL(11, 8) NOT NULL,
  `prioritas` ENUM('rendah', 'normal', 'tinggi', 'darurat') NOT NULL DEFAULT 'normal',
  `status` ENUM(
    'menunggu_verifikasi',
    'terverifikasi',
    'dijadwalkan',
    'dikerjakan',
    'selesai',
    'ditolak'
  ) NOT NULL DEFAULT 'menunggu_verifikasi',
  `foto_laporan` VARCHAR(255) NOT NULL,
  `foto_perbaikan` VARCHAR(255) NULL,
  `catatan_verifikasi` TEXT NULL,
  `alasan_tolak` TEXT NULL,
  `catatan_petugas` TEXT NULL,
  `kendala_teknis` TEXT NULL,
  `estimasi_biaya` DECIMAL(14, 2) NULL,
  `estimasi_selesai` DATETIME NULL,
  `tgl_verifikasi` DATETIME NULL,
  `tgl_dijadwalkan` DATETIME NULL,
  `tgl_mulai_kerja` DATETIME NULL,
  `tgl_selesai` DATETIME NULL,
  `dukungan_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_publik` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_laporan_status` (`status`),
  INDEX `idx_laporan_prioritas` (`prioritas`),
  INDEX `idx_laporan_kategori` (`kategori_id`),
  INDEX `idx_laporan_wilayah` (`wilayah_id`),
  INDEX `idx_laporan_petugas` (`petugas_id`),
  INDEX `idx_laporan_created` (`created_at`),
  INDEX `idx_laporan_geo` (`latitude`, `longitude`),
  FULLTEXT INDEX `ft_laporan_search` (`judul`, `deskripsi`, `alamat`),
  CONSTRAINT `fk_laporan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_laporan_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_kerusakan` (`id`),
  CONSTRAINT `fk_laporan_wilayah` FOREIGN KEY (`wilayah_id`) REFERENCES `wilayah` (`id`),
  CONSTRAINT `fk_laporan_dinas` FOREIGN KEY (`dinas_id`) REFERENCES `dinas_instansi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_laporan_verifikator` FOREIGN KEY (`verifikator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_laporan_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_laporan_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 8. Tabel lampiran_foto (Multi-Foto Dokumentasi: Before, Survei, Progres, After)
-- -----------------------------------------------------------------------------
CREATE TABLE `lampiran_foto` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `laporan_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `jenis` ENUM('before', 'survei', 'progress', 'after') NOT NULL DEFAULT 'before',
  `file_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(200) NULL,
  `mime_type` VARCHAR(60) NULL,
  `file_size` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_lampiran_laporan` (`laporan_id`, `jenis`),
  CONSTRAINT `fk_lampiran_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lampiran_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 9. Tabel surat_tugas (Modul Disposisi & Penerbitan Surat Tugas Resmi)
-- -----------------------------------------------------------------------------
CREATE TABLE `surat_tugas` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nomor_surat` VARCHAR(50) NOT NULL UNIQUE,
  `laporan_id` INT UNSIGNED NOT NULL,
  `dinas_id` INT UNSIGNED NOT NULL,
  `petugas_id` INT UNSIGNED NOT NULL,
  `diterbitkan_oleh` INT UNSIGNED NOT NULL,
  `instruksi_kerja` TEXT NOT NULL,
  `tanggal_tugas` DATE NOT NULL,
  `target_selesai` DATE NOT NULL,
  `prioritas_tugas` ENUM('rendah', 'normal', 'tinggi', 'darurat') NOT NULL DEFAULT 'normal',
  `status_tugas` ENUM('aktif', 'dikerjakan', 'selesai', 'batal') NOT NULL DEFAULT 'aktif',
  `catatan_lapangan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_st_laporan` (`laporan_id`),
  INDEX `idx_st_petugas` (`petugas_id`),
  CONSTRAINT `fk_st_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_st_dinas` FOREIGN KEY (`dinas_id`) REFERENCES `dinas_instansi` (`id`),
  CONSTRAINT `fk_st_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_st_admin` FOREIGN KEY (`diterbitkan_oleh`) REFERENCES `users` (`id`)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 10. Tabel riwayat_status (Audit Trail Immutable Perubahan Status Tahap 1-5)
-- -----------------------------------------------------------------------------
CREATE TABLE `riwayat_status` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `laporan_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `status_lama` VARCHAR(30) NULL,
  `status_baru` VARCHAR(30) NOT NULL,
  `catatan` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_riwayat_laporan` (`laporan_id`, `created_at`),
  CONSTRAINT `fk_riwayat_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 11. Tabel komentar_laporan (Diskusi Publik & Catatan Internal Aparatur)
-- -----------------------------------------------------------------------------
CREATE TABLE `komentar_laporan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `laporan_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `pesan` TEXT NOT NULL,
  `is_internal` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_komentar_laporan` (`laporan_id`, `created_at`),
  CONSTRAINT `fk_komentar_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_komentar_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 12. Tabel dukungan_laporan (Upvote Warga "Saya Juga Terdampak")
-- -----------------------------------------------------------------------------
CREATE TABLE `dukungan_laporan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `laporan_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_dukungan_user_laporan` (`laporan_id`, `user_id`),
  CONSTRAINT `fk_dukungan_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dukungan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 13. Tabel rating_penanganan (Survei Kepuasan Warga Setelah Selesai)
-- -----------------------------------------------------------------------------
CREATE TABLE `rating_penanganan` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `laporan_id` INT UNSIGNED NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `skor` TINYINT UNSIGNED NOT NULL,
  `ulasan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `chk_rating_skor` CHECK (`skor` BETWEEN 1 AND 5),
  CONSTRAINT `fk_rating_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rating_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 14. Tabel notifikasi (Notifikasi Real-time Dalam Aplikasi)
-- -----------------------------------------------------------------------------
CREATE TABLE `notifikasi` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `laporan_id` INT UNSIGNED NULL,
  `judul` VARCHAR(120) NOT NULL,
  `pesan` TEXT NOT NULL,
  `tipe` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 15. Tabel log_aktivitas (Audit Trail Keamanan & Aktivitas Sistem)
-- -----------------------------------------------------------------------------
CREATE TABLE `log_aktivitas` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `aksi` VARCHAR(60) NOT NULL,
  `entitas` VARCHAR(50) NULL,
  `entitas_id` INT UNSIGNED NULL,
  `detail` TEXT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_log_aksi` (`aksi`, `created_at`),
  INDEX `idx_log_user` (`user_id`, `created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================================
-- TRIGGERS (Validasi Aturan Bisnis & Integritas Data di Level Database)
-- =============================================================================
DELIMITER $$

-- Sinkronisasi counter dukungan_count saat dukungan ditambahkan
CREATE TRIGGER `trg_dukungan_after_insert`
AFTER INSERT ON `dukungan_laporan`
FOR EACH ROW
BEGIN
  UPDATE `laporan`
  SET `dukungan_count` = `dukungan_count` + 1
  WHERE `id` = NEW.`laporan_id`;
END$$

-- Sinkronisasi counter dukungan_count saat dukungan dibatalkan
CREATE TRIGGER `trg_dukungan_after_delete`
AFTER DELETE ON `dukungan_laporan`
FOR EACH ROW
BEGIN
  UPDATE `laporan`
  SET `dukungan_count` = IF(`dukungan_count` > 0, `dukungan_count` - 1, 0)
  WHERE `id` = OLD.`laporan_id`;
END$$

-- Penguncian status sekuensial & kewajiban foto bukti perbaikan (Tahap 1 -> 5)
CREATE TRIGGER `trg_laporan_before_update_validate`
BEFORE UPDATE ON `laporan`
FOR EACH ROW
BEGIN
  IF NEW.`status` <> OLD.`status` THEN
    -- Dilarang melompat dari menunggu_verifikasi langsung ke dijadwalkan/dikerjakan/selesai
    IF OLD.`status` = 'menunggu_verifikasi'
       AND NEW.`status` NOT IN ('terverifikasi', 'ditolak') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Laporan harus diverifikasi Ketua RT/RW terlebih dahulu sebelum ditindaklanjuti.';
    END IF;

    -- Dilarang mengubah ke dikerjakan/selesai jika belum dijadwalkan (kecuali alur normal dari terverifikasi -> dijadwalkan)
    IF OLD.`status` = 'terverifikasi'
       AND NEW.`status` NOT IN ('dijadwalkan', 'ditolak') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Laporan terverifikasi harus didisposisikan (Dijadwalkan) oleh Admin Kelurahan terlebih dahulu.';
    END IF;

    IF OLD.`status` = 'dijadwalkan'
       AND NEW.`status` NOT IN ('dikerjakan', 'ditolak') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Laporan terjadwal harus melalui tahap Dalam Penanganan (Dikerjakan) terlebih dahulu.';
    END IF;

    IF OLD.`status` = 'dikerjakan'
       AND NEW.`status` NOT IN ('selesai') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Laporan yang sedang dikerjakan hanya dapat ditutup menjadi Selesai.';
    END IF;

    -- Wajib lampirkan foto bukti perbaikan (after) sebelum status menjadi selesai
    IF NEW.`status` = 'selesai'
       AND (NEW.`foto_perbaikan` IS NULL OR TRIM(NEW.`foto_perbaikan`) = '') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tiket tidak dapat ditutup sebagai Selesai tanpa foto bukti perbaikan (after).';
    END IF;

    -- Wajib sertakan alasan jika laporan ditolak
    IF NEW.`status` = 'ditolak'
       AND (NEW.`alasan_tolak` IS NULL OR TRIM(NEW.`alasan_tolak`) = '') THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Penolakan laporan wajib disertai alasan yang jelas.';
    END IF;
  END IF;
END$$

DELIMITER ;

-- =============================================================================
-- VIEWS (Query Agregasi Kompleks untuk Peta, Dashboard & Musrenbang)
-- =============================================================================

CREATE VIEW `v_laporan_lengkap` AS
SELECT
  l.*,
  k.`kode` AS `kategori_kode`,
  k.`nama` AS `kategori_nama`,
  k.`ikon` AS `kategori_ikon`,
  k.`warna_hex` AS `kategori_warna`,
  k.`sla_jam_default`,
  w.`kode_wilayah`,
  w.`kelurahan`,
  w.`kecamatan`,
  w.`rw`,
  w.`rt`,
  d.`nama_dinas`,
  d.`singkatan` AS `dinas_singkatan`,
  u_pelapor.`nama` AS `pelapor_nama`,
  u_pelapor.`email` AS `pelapor_email`,
  u_pelapor.`no_hp` AS `pelapor_hp`,
  u_verif.`nama` AS `verifikator_nama`,
  u_admin.`nama` AS `admin_nama`,
  u_petugas.`nama` AS `petugas_nama`,
  u_petugas.`no_hp` AS `petugas_hp`,
  (SELECT st.`nomor_surat` FROM `surat_tugas` st WHERE st.`laporan_id` = l.`id` ORDER BY st.`id` DESC LIMIT 1) AS `nomor_surat_tugas`,
  (SELECT r.`skor` FROM `rating_penanganan` r WHERE r.`laporan_id` = l.`id` LIMIT 1) AS `rating_skor`,
  (SELECT r.`ulasan` FROM `rating_penanganan` r WHERE r.`laporan_id` = l.`id` LIMIT 1) AS `rating_ulasan`,
  (SELECT COUNT(*) FROM `lampiran_foto` lf WHERE lf.`laporan_id` = l.`id`) AS `jumlah_foto`,
  (SELECT COUNT(*) FROM `komentar_laporan` kl WHERE kl.`laporan_id` = l.`id` AND kl.`is_internal` = 0) AS `jumlah_komentar_publik`,
  TIMESTAMPDIFF(HOUR, l.`created_at`, COALESCE(l.`tgl_selesai`, NOW())) AS `umur_jam`,
  CASE
    WHEN l.`status` = 'selesai' THEN 'tuntas'
    WHEN l.`status` = 'ditolak' THEN 'ditutup'
    WHEN l.`estimasi_selesai` IS NOT NULL AND NOW() > l.`estimasi_selesai` THEN 'terlambat'
    WHEN TIMESTAMPDIFF(HOUR, l.`created_at`, NOW()) > k.`sla_jam_default` THEN 'melewati_sla'
    ELSE 'sesuai_sla'
  END AS `status_sla`
FROM `laporan` l
JOIN `kategori_kerusakan` k ON k.`id` = l.`kategori_id`
JOIN `wilayah` w ON w.`id` = l.`wilayah_id`
JOIN `users` u_pelapor ON u_pelapor.`id` = l.`user_id`
LEFT JOIN `dinas_instansi` d ON d.`id` = l.`dinas_id`
LEFT JOIN `users` u_verif ON u_verif.`id` = l.`verifikator_id`
LEFT JOIN `users` u_admin ON u_admin.`id` = l.`admin_id`
LEFT JOIN `users` u_petugas ON u_petugas.`id` = l.`petugas_id`;

CREATE VIEW `v_statistik_wilayah` AS
SELECT
  w.`id` AS `wilayah_id`,
  w.`kode_wilayah`,
  w.`kelurahan`,
  w.`rw`,
  w.`rt`,
  w.`nama_ketua`,
  COUNT(l.`id`) AS `total_laporan`,
  SUM(CASE WHEN l.`status` = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS `menunggu`,
  SUM(CASE WHEN l.`status` = 'terverifikasi' THEN 1 ELSE 0 END) AS `terverifikasi`,
  SUM(CASE WHEN l.`status` = 'dijadwalkan' THEN 1 ELSE 0 END) AS `dijadwalkan`,
  SUM(CASE WHEN l.`status` = 'dikerjakan' THEN 1 ELSE 0 END) AS `dikerjakan`,
  SUM(CASE WHEN l.`status` = 'selesai' THEN 1 ELSE 0 END) AS `selesai`,
  SUM(CASE WHEN l.`status` = 'ditolak' THEN 1 ELSE 0 END) AS `ditolak`,
  ROUND(AVG(CASE WHEN l.`tgl_selesai` IS NOT NULL THEN TIMESTAMPDIFF(HOUR, l.`created_at`, l.`tgl_selesai`) END), 1) AS `rata_jam_selesai`,
  ROUND(AVG(r.`skor`), 2) AS `rata_rating`
FROM `wilayah` w
LEFT JOIN `laporan` l ON l.`wilayah_id` = w.`id`
LEFT JOIN `rating_penanganan` r ON r.`laporan_id` = l.`id`
GROUP BY w.`id`, w.`kode_wilayah`, w.`kelurahan`, w.`rw`, w.`rt`, w.`nama_ketua`;

CREATE VIEW `v_statistik_kategori` AS
SELECT
  k.`id` AS `kategori_id`,
  k.`kode`,
  k.`nama`,
  k.`warna_hex`,
  k.`sla_jam_default`,
  d.`singkatan` AS `dinas_singkatan`,
  COUNT(l.`id`) AS `total_laporan`,
  SUM(CASE WHEN l.`status` = 'selesai' THEN 1 ELSE 0 END) AS `selesai`,
  SUM(CASE WHEN l.`status` IN ('menunggu_verifikasi', 'terverifikasi', 'dijadwalkan', 'dikerjakan') THEN 1 ELSE 0 END) AS `aktif`,
  SUM(CASE WHEN l.`status` = 'ditolak' THEN 1 ELSE 0 END) AS `ditolak`,
  SUM(COALESCE(l.`dukungan_count`, 0)) AS `total_dukungan`,
  ROUND(
    IF(COUNT(l.`id`) = 0, 0, (SUM(CASE WHEN l.`status` = 'selesai' THEN 1 ELSE 0 END) / COUNT(l.`id`)) * 100),
    1
  ) AS `persen_tuntas`
FROM `kategori_kerusakan` k
LEFT JOIN `dinas_instansi` d ON d.`id` = k.`default_dinas_id`
LEFT JOIN `laporan` l ON l.`kategori_id` = k.`id`
GROUP BY k.`id`, k.`kode`, k.`nama`, k.`warna_hex`, k.`sla_jam_default`, d.`singkatan`;

CREATE VIEW `v_kinerja_petugas` AS
SELECT
  u.`id` AS `petugas_id`,
  u.`nama` AS `petugas_nama`,
  u.`jabatan`,
  d.`singkatan` AS `dinas_singkatan`,
  COUNT(l.`id`) AS `total_ditugaskan`,
  SUM(CASE WHEN l.`status` = 'selesai' THEN 1 ELSE 0 END) AS `total_selesai`,
  SUM(CASE WHEN l.`status` IN ('dijadwalkan', 'dikerjakan') THEN 1 ELSE 0 END) AS `sedang_aktif`,
  ROUND(AVG(CASE WHEN l.`tgl_selesai` IS NOT NULL AND l.`tgl_mulai_kerja` IS NOT NULL
    THEN TIMESTAMPDIFF(HOUR, l.`tgl_mulai_kerja`, l.`tgl_selesai`) END), 1) AS `rata_jam_kerja`,
  ROUND(AVG(r.`skor`), 2) AS `rata_rating`
FROM `users` u
LEFT JOIN `dinas_instansi` d ON d.`id` = u.`dinas_id`
LEFT JOIN `laporan` l ON l.`petugas_id` = u.`id`
LEFT JOIN `rating_penanganan` r ON r.`laporan_id` = l.`id`
WHERE u.`role` = 'petugas'
GROUP BY u.`id`, u.`nama`, u.`jabatan`, d.`singkatan`;
