-- =============================================================================
-- MASTER DATA ONLY: Kecamatan Kiaracondong, Kota Bandung (0 Laporan)
-- Gunakan setelah mengimpor database/schema.sql untuk mulai dari 0 laporan.
-- Password semua akun: password123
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
TRUNCATE TABLE `pengaturan_sistem`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `kategori_kerusakan`;
TRUNCATE TABLE `dinas_instansi`;
TRUNCATE TABLE `wilayah`;
TRUNCATE TABLE `roles`;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `roles` (`id`, `kode`, `nama_peran`, `deskripsi`) VALUES
(1, 'pelapor', 'Warga / User', 'Membuat laporan kerusakan, mengunggah foto & koordinat, mendukung laporan, dan memantau progres tiket.'),
(3, 'admin', 'Administrator', 'Memegang kendali penuh: cek & approve/tolak laporan, jadwal & surat tugas, update penanganan, upload bukti selesai, master data, rekapitulasi, dan log aktivitas.');

-- 6 Kelurahan di Kecamatan Kiaracondong, Kota Bandung
INSERT INTO `wilayah` (`id`, `kode_wilayah`, `kelurahan`, `kecamatan`, `rw`, `rt`, `nama_ketua`, `kontak_ketua`, `latitude`, `longitude`) VALUES
(1, 'KC-BBS-01', 'Babakansari', 'Kiaracondong', '01', '01', 'H. Asep Sunandar', '081220110101', -6.92250000, 107.64680000),
(2, 'KC-BBY-02', 'Babakansurabaya', 'Kiaracondong', '02', '01', 'Deden Suryana', '081220110102', -6.92540000, 107.64420000),
(3, 'KC-CCH-03', 'Cicaheum', 'Kiaracondong', '03', '04', 'Ir. Bambang Wijaya', '081220110201', -6.90290000, 107.65480000),
(4, 'KC-KKG-04', 'Kebonkangkung', 'Kiaracondong', '04', '02', 'Siti Aminah', '081220110304', -6.93180000, 107.64760000),
(5, 'KC-KJY-05', 'Kebunjayanti', 'Kiaracondong', '05', '03', 'Agus Priatna', '081220110402', -6.92060000, 107.64990000),
(6, 'KC-SKP-06', 'Sukapura', 'Kiaracondong', '06', '02', 'Yayan Mulyana', '081220110503', -6.93470000, 107.65050000);

INSERT INTO `dinas_instansi` (`id`, `kode_dinas`, `nama_dinas`, `singkatan`, `alamat`, `telepon`, `email`) VALUES
(1, 'DSDABM', 'Dinas Sumber Daya Air dan Bina Marga', 'DSDABM', 'Jl. Cianjur No. 34, Bandung', '022-7278853', 'layanan@dsdabm.bandung.go.id'),
(2, 'DISHUB', 'Dinas Perhubungan (Bidang PJU)', 'Dishub PJU', 'Jl. Soekarno Hatta No. 205, Bandung', '022-5220769', 'pju@dishub.bandung.go.id'),
(3, 'DLHK', 'Dinas Lingkungan Hidup dan Kebersihan', 'DLHK', 'Jl. Sadang Tengah No. 4, Bandung', '022-2514327', 'info@dlhk.bandung.go.id'),
(4, 'DPKP', 'Dinas Perumahan dan Kawasan Permukiman', 'DPKP', 'Jl. Caringin No. 103, Bandung', '022-6014211', 'fasum@dpkp.bandung.go.id');

INSERT INTO `kategori_kerusakan` (`id`, `kode`, `nama`, `deskripsi`, `default_dinas_id`, `sla_jam_default`, `ikon`, `warna_hex`) VALUES
(1, 'jalan_berlubang', 'Jalan & Jembatan', 'Jalan berlubang, aspal retak/amblas, bahu jalan rusak, atau kerusakan jembatan lingkungan.', 1, 72, 'road', '#C9362E'),
(2, 'pju_mati', 'Penerangan Jalan (PJU)', 'Lampu PJU padam, tiang miring, kabel menjuntai, atau panel PJU bermasalah.', 2, 48, 'lightbulb', '#D98218'),
(3, 'saluran_air', 'Drainase & Saluran Air', 'Saluran tersumbat sampah/sedimen, gorong-gorong ambruk, atau genangan banjir.', 1, 48, 'droplet', '#0369A1'),
(4, 'fasilitas_umum', 'Fasilitas Umum & Taman', 'Bangku taman, pos kamling, pagar umum, WC umum, atau lapangan warga rusak.', 4, 96, 'park', '#0D7A6D'),
(5, 'trotoar', 'Trotoar & Pejalan Kaki', 'Paving block trotoar rusak, tactile paving lepas, atau kerb jalan pecah.', 1, 72, 'walk', '#4338CA'),
(6, 'sampah_liar', 'Kebersihan & TPS', 'Tumpukan sampah liar atau bak penampungan sampah lingkungan rusak.', 3, 24, 'trash', '#0F766E'),
(7, 'lainnya', 'Infrastruktur Lainnya', 'Kerusakan fasilitas lingkungan lain yang belum tercakup kategori utama.', 4, 96, 'tool', '#4F6276');

INSERT INTO `users` (`id`, `role_id`, `role`, `wilayah_id`, `dinas_id`, `nik`, `nip`, `nama`, `email`, `password`, `no_hp`, `alamat`, `jabatan`) VALUES
(1, 3, 'admin', NULL, NULL, NULL, '198804152015021001', 'Rizky Pratama, S.STP', 'admin@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081122000001', 'Kantor Kec. Kiaracondong, Jl. Ibrahim Adjie No. 329', 'Administrator Utama'),
(8, 1, 'pelapor', 1, NULL, '3273022205040008', NULL, 'Nanda Cahya Kusuma', 'nanda@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '085722334455', 'Jl. Ibrahim Adjie No. 14, Babakansari', 'Warga / User'),
(9, 1, 'pelapor', 2, NULL, '3273021809030009', NULL, 'Muhamad Dhaffa Ardisa', 'dhaffa@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '085822334466', 'Jl. Jakarta No. 32, Babakansurabaya', 'Warga / User'),
(10, 1, 'pelapor', 4, NULL, '3273026101980010', NULL, 'Rina Marlina', 'rina@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '087822334477', 'Jl. Kebonkangkung Raya No. 9', 'Warga / User');

INSERT INTO `pengaturan_sistem` (`kunci`, `nilai`, `keterangan`) VALUES
('nama_instansi', 'Kecamatan Kiaracondong, Kota Bandung', 'Nama wilayah layanan utama'),
('peta_lat', '-6.9236', 'Latitude pusat peta default (Kiaracondong)'),
('peta_lng', '107.6462', 'Longitude pusat peta default (Kiaracondong)'),
('peta_zoom', '14', 'Zoom default peta Leaflet'),
('telepon_darurat', '(022) 731-4412', 'Kontak darurat posko kecamatan'),
('email_resmi', 'pelayanan@kiaracondong.bandung.go.id', 'Email resmi pengaduan');
