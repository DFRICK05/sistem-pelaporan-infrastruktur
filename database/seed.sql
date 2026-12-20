-- =============================================================================
-- SEED DATA: db_lapor_infrastruktur
-- Semua akun demo menggunakan password: password123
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

-- 1. Roles
INSERT INTO `roles` (`id`, `kode`, `nama_peran`, `deskripsi`) VALUES
(1, 'pelapor', 'Warga (Pelapor)', 'Melaporkan kerusakan infrastruktur, mengunggah foto & koordinat, dan memantau progres tiket.'),
(2, 'rt_rw', 'Ketua RT/RW (Verifikator)', 'Memverifikasi kebenaran laporan di wilayahnya, menentukan prioritas, dan menyetujui atau menolak laporan.'),
(3, 'admin', 'Admin Kelurahan / Dinas', 'Mengelola disposisi, menerbitkan surat tugas, mengelola master data, dan mencetak rekapitulasi Musrenbang.'),
(4, 'petugas', 'Petugas Teknis Lapangan', 'Menindaklanjuti surat tugas, memperbarui progres lapangan, dan wajib mengunggah foto bukti setelah perbaikan.');

-- 2. Wilayah (Kecamatan Kiaracondong, Kota Bandung — 6 Kelurahan)
INSERT INTO `wilayah` (`id`, `kode_wilayah`, `kelurahan`, `kecamatan`, `rw`, `rt`, `nama_ketua`, `kontak_ketua`, `latitude`, `longitude`) VALUES
(1, 'KC-BBS-01', 'Babakansari', 'Kiaracondong', '01', '01', 'H. Asep Sunandar', '081220110101', -6.92250000, 107.64680000),
(2, 'KC-BBY-02', 'Babakansurabaya', 'Kiaracondong', '02', '01', 'Deden Suryana', '081220110102', -6.92540000, 107.64420000),
(3, 'KC-CCH-03', 'Cicaheum', 'Kiaracondong', '03', '04', 'Ir. Bambang Wijaya', '081220110201', -6.90290000, 107.65480000),
(4, 'KC-KKG-04', 'Kebonkangkung', 'Kiaracondong', '04', '02', 'Siti Aminah', '081220110304', -6.93180000, 107.64760000),
(5, 'KC-KJY-05', 'Kebunjayanti', 'Kiaracondong', '05', '03', 'Agus Priatna', '081220110402', -6.92060000, 107.64990000),
(6, 'KC-SKP-06', 'Sukapura', 'Kiaracondong', '06', '02', 'Yayan Mulyana', '081220110503', -6.93470000, 107.65050000);

-- 3. Dinas / Instansi Teknis
INSERT INTO `dinas_instansi` (`id`, `kode_dinas`, `nama_dinas`, `singkatan`, `alamat`, `telepon`, `email`) VALUES
(1, 'DSDABM', 'Dinas Sumber Daya Air dan Bina Marga', 'DSDABM', 'Jl. Cianjur No. 34, Bandung', '022-7278853', 'layanan@dsdabm.bandung.go.id'),
(2, 'DISHUB', 'Dinas Perhubungan (Bidang PJU)', 'Dishub PJU', 'Jl. Soekarno Hatta No. 205, Bandung', '022-5220769', 'pju@dishub.bandung.go.id'),
(3, 'DLHK', 'Dinas Lingkungan Hidup dan Kebersihan', 'DLHK', 'Jl. Sadang Tengah No. 4, Bandung', '022-2514327', 'info@dlhk.bandung.go.id'),
(4, 'DPKP', 'Dinas Perumahan dan Kawasan Permukiman', 'DPKP', 'Jl. Caringin No. 103, Bandung', '022-6014211', 'fasum@dpkp.bandung.go.id');

-- 4. Kategori Kerusakan
INSERT INTO `kategori_kerusakan` (`id`, `kode`, `nama`, `deskripsi`, `default_dinas_id`, `sla_jam_default`, `ikon`, `warna_hex`) VALUES
(1, 'jalan_berlubang', 'Jalan & Jembatan', 'Jalan berlubang, aspal retak/amblas, bahu jalan rusak, atau kerusakan jembatan lingkungan.', 1, 72, 'road', '#C9362E'),
(2, 'pju_mati', 'Penerangan Jalan (PJU)', 'Lampu PJU padam, tiang miring, kabel menjuntai, atau panel PJU bermasalah.', 2, 48, 'lightbulb', '#D98218'),
(3, 'saluran_air', 'Drainase & Saluran Air', 'Saluran tersumbat sampah/sedimen, gorong-gorong ambruk, atau genangan banjir.', 1, 48, 'droplet', '#0369A1'),
(4, 'fasilitas_umum', 'Fasilitas Umum & Taman', 'Bangku taman, pos kamling, pagar umum, WC umum, atau lapangan warga rusak.', 4, 96, 'park', '#0D7A6D'),
(5, 'trotoar', 'Trotoar & Pejalan Kaki', 'Paving block trotoar rusak, tactile paving lepas, atau kerb jalan pecah.', 1, 72, 'walk', '#4338CA'),
(6, 'sampah_liar', 'Kebersihan & TPS', 'Tumpukan sampah liar atau bak penampungan sampah lingkungan rusak.', 3, 24, 'trash', '#0F766E'),
(7, 'lainnya', 'Infrastruktur Lainnya', 'Kerusakan fasilitas lingkungan lain yang belum tercakup kategori utama.', 4, 96, 'tool', '#4F6276');

-- 5. Users (Password semua akun demo: password123)
INSERT INTO `users` (`id`, `role_id`, `role`, `wilayah_id`, `dinas_id`, `nik`, `nip`, `nama`, `email`, `password`, `no_hp`, `alamat`, `jabatan`) VALUES
(1, 3, 'admin', NULL, NULL, NULL, '198804152015021001', 'Rizky Pratama, S.STP', 'admin@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081122000001', 'Kantor Kec. Kiaracondong, Jl. Ibrahim Adjie No. 329', 'Admin Disposisi Kiaracondong'),
(2, 2, 'rt_rw', 1, NULL, '3273021001750001', NULL, 'H. Asep Sunandar', 'rw01@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081220110101', 'Jl. Babakansari I No. 12, Kiaracondong', 'Ketua RW 01 Babakansari'),
(3, 2, 'rt_rw', 2, NULL, '3273021403800002', NULL, 'Deden Suryana', 'rw02@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081220110102', 'Jl. Babakansurabaya No. 7, Kiaracondong', 'Ketua RW 02 Babakansurabaya'),
(4, 2, 'rt_rw', 4, NULL, '3273025207830003', NULL, 'Siti Aminah', 'rw04@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081220110304', 'Jl. Kebonkangkung No. 25, Kiaracondong', 'Ketua RW 04 Kebonkangkung'),
(5, 4, 'petugas', NULL, 1, NULL, '199203122019031004', 'Dadan Hermawan', 'petugas.bina@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081320220001', 'Unit Reaksi Cepat DSDABM Bandung Timur', 'Teknisi Jalan & Drainase'),
(6, 4, 'petugas', NULL, 2, NULL, '199407212020121007', 'Fajar Nugroho', 'petugas.pju@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081320220002', 'Posko PJU Dishub Kiaracondong', 'Teknisi Kelistrikan PJU'),
(7, 4, 'petugas', NULL, 4, NULL, '199111082018011002', 'Rendra Saputra', 'petugas.fasum@kcd.go.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '081320220003', 'Tim Pemeliharaan Fasum DPKP', 'Teknisi Sarana & Taman'),
(8, 1, 'pelapor', 1, NULL, '3273022205040008', NULL, 'Nanda Cahya Kusuma', 'nanda@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '085722334455', 'Jl. Ibrahim Adjie No. 14, Babakansari', 'Warga RT 01/RW 01'),
(9, 1, 'pelapor', 2, NULL, '3273021809030009', NULL, 'Muhamad Dhaffa Ardisa', 'dhaffa@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '085822334466', 'Jl. Jakarta No. 32, Babakansurabaya', 'Warga RT 01/RW 02'),
(10, 1, 'pelapor', 4, NULL, '3273026101980010', NULL, 'Rina Marlina', 'rina@warga.id', '$2y$10$Xg1..muDrRPtrSLFwdFHEucK7yxGT4mb13X.8oIRPKrsUF20RW0xe', '087822334477', 'Jl. Kebonkangkung Raya No. 9', 'Warga RT 02/RW 04');

-- 6. Pengaturan Sistem
INSERT INTO `pengaturan_sistem` (`kunci`, `nilai`, `keterangan`) VALUES
('nama_instansi', 'Kecamatan Kiaracondong, Kota Bandung', 'Nama wilayah layanan utama'),
('peta_lat', '-6.9236', 'Latitude pusat peta default (Kiaracondong)'),
('peta_lng', '107.6462', 'Longitude pusat peta default (Kiaracondong)'),
('peta_zoom', '14', 'Zoom default peta Leaflet'),
('telepon_darurat', '(022) 731-4412', 'Kontak darurat posko kecamatan'),
('email_resmi', 'pelayanan@kiaracondong.bandung.go.id', 'Email resmi pengaduan');

-- 7. Laporan Kerusakan (10 laporan realistis mencakup semua status Tahap 1-5 + Ditolak)
INSERT INTO `laporan`
  (`id`, `kode_tiket`, `user_id`, `kategori_id`, `wilayah_id`, `dinas_id`, `verifikator_id`, `admin_id`, `petugas_id`,
   `judul`, `deskripsi`, `alamat`, `patokan`, `latitude`, `longitude`, `prioritas`, `status`,
   `foto_laporan`, `foto_perbaikan`, `catatan_verifikasi`, `alasan_tolak`, `catatan_petugas`, `kendala_teknis`,
   `estimasi_biaya`, `estimasi_selesai`, `tgl_verifikasi`, `tgl_dijadwalkan`, `tgl_mulai_kerja`, `tgl_selesai`, `views_count`, `created_at`)
VALUES
-- 1. SELESAI (Before-After Jalan Berlubang)
(1, 'INF-20261202-0001', 8, 1, 1, 1, 2, 1, 5,
 'Lubang Aspal Sedalam 15 cm di Jl. Tubagus Ismail Raya',
 'Terdapat lubang cukup lebar dan dalam di jalur kiri arah simpang Dago. Saat hujan tergenang air sehingga membahayakan pengendara motor yang melintas malam hari.',
 'Jl. Tubagus Ismail Raya No. 28, Kel. Dago', 'Depan minimarket pertigaan gang', -6.88610000, 107.61380000, 'darurat', 'selesai',
 'assets/seed/pothole_before.jpg', 'assets/seed/pothole_after.jpg',
 'Sudah dicek langsung bersama pengurus RT 01. Kondisi sangat membahayakan, mohon diprioritaskan.', NULL,
 'Penambalan aspal hotmix selesai dilakukan beserta pemadatan permukaan jalan.', NULL,
 2450000.00, '2026-12-05 17:00:00', '2026-12-02 10:15:00', '2026-12-02 13:30:00', '2026-12-03 08:45:00', '2026-12-03 16:20:00', 142, '2026-12-02 07:40:00'),

-- 2. SELESAI (Before-After Drainase)
(2, 'INF-20261205-0002', 9, 3, 3, 1, 3, 1, 5,
 'Saluran Drainase Tersumbat Sampah di Jl. Cisitu Indah',
 'Selokan tepi jalan dipenuhi daun kering, ranting, dan limbah plastik. Ketika hujan deras air meluap ke badan jalan hingga semata kaki.',
 'Jl. Cisitu Indah No. 19, Kel. Dago', 'Sebelah timur jembatan kecil RW 02', -6.88940000, 107.61140000, 'tinggi', 'selesai',
 'assets/seed/drain_before.jpg', 'assets/seed/drain_after.jpg',
 'Valid, genangan sudah dilaporkan tiga warga sekitar. Perlu pengerukan dan pembersihan sedimen.', NULL,
 'Saluran sudah dikeruk sepanjang 40 meter, sampah dan sedimen diangkut ke TPS.', NULL,
 1200000.00, '2026-12-08 17:00:00', '2026-12-05 11:00:00', '2026-12-05 15:00:00', '2026-12-06 09:00:00', '2026-12-06 15:10:00', 98, '2026-12-05 08:10:00'),

-- 3. SELESAI (Before-After PJU)
(3, 'INF-20261208-0003', 10, 2, 4, 2, 4, 1, 6,
 'Lampu PJU Padam di Tikungan Jl. Sangkuriang',
 'Dua titik lampu penerangan jalan umum mati sejak empat hari lalu. Area tikungan sangat gelap di malam hari dan rawan kecelakaan.',
 'Jl. Sangkuriang No. 41, Kel. Dago', 'Dekat gerbang masuk kompleks RT 04', -6.89210000, 107.61430000, 'tinggi', 'selesai',
 'assets/seed/pju_before.jpg', 'assets/seed/pju_after.jpg',
 'Benar padam setelah saya cek pukul 20.00 WIB. Mohon tindak lanjut Dishub PJU.', NULL,
 'Penggantian driver dan modul lampu LED 60W selesai, sudah diuji nyala normal.', NULL,
 1850000.00, '2026-12-10 17:00:00', '2026-12-08 20:30:00', '2026-12-09 09:00:00', '2026-12-09 13:15:00', '2026-12-09 18:45:00', 76, '2026-12-08 18:55:00'),

-- 4. DIKERJAKAN (Sedang Dikerjakan)
(4, 'INF-20261216-0004', 8, 1, 1, 1, 2, 1, 5,
 'Aspal Retak & Amblas di Simpang Tubagus Ismail Dalam',
 'Permukaan aspal mulai terkelupas seluas 2x1,5 meter akibat dilalui truk proyek. Mulai muncul kerikil lepas yang licin.',
 'Jl. Tubagus Ismail Dalam No. 5, Kel. Dago', 'Samping warung kopi pojok', -6.88510000, 107.61290000, 'tinggi', 'dikerjakan',
 'assets/seed/pothole_before.jpg', NULL,
 'Disetujui untuk segera diperbaiki sebelum musim hujan puncak.', NULL,
 'Tim sedang melakukan pembongkaran lapisan aspal rusak dan penyiapan agregat dasar.', 'Hujan ringan sempat menunda proses pengeringan tack coat selama 2 jam.',
 3100000.00, '2026-12-22 17:00:00', '2026-12-16 13:20:00', '2026-12-17 08:40:00', '2026-12-19 09:30:00', NULL, 61, '2026-12-16 09:15:00'),

-- 5. DIKERJAKAN (PJU Sedang Diperbaiki)
(5, 'INF-20261217-0005', 9, 2, 3, 2, 3, 1, 6,
 'PJU Padam Berkedip di Sepanjang Jl. Dago Asri Barat',
 'Tiga tiang lampu penerangan jalan berkedip lalu mati total menjelang tengah malam. Jalur ini ramai dilalui mahasiswa pulang malam.',
 'Jl. Dago Asri Barat No. 11, Kel. Dago', 'Depan deretan rumah kos hijau', -6.89070000, 107.61050000, 'normal', 'dikerjakan',
 'assets/seed/pju_before.jpg', NULL,
 'Laporan valid. Kemungkinan kerusakan berada di kotak MCB panel RW 02.', NULL,
 'Sedang penelusuran jalur kabel tanah dan penggantian kontaktor panel.', 'Menunggu stok timer otomatis dari gudang Dishub.',
 1650000.00, '2026-12-23 17:00:00', '2026-12-17 16:00:00', '2026-12-18 09:15:00', '2026-12-20 08:30:00', NULL, 44, '2026-12-17 07:50:00'),

-- 6. DIJADWALKAN (Surat Tugas Terbit)
(6, 'INF-20261218-0006', 10, 5, 4, 1, 4, 1, 5,
 'Paving Block Trotoar Pecah & Amblas Dekat Taman',
 'Paving trotoar terangkat akar pohon dan sebagian pecah sehingga membahayakan pejalan kaki, lansia, dan pengguna kursi roda.',
 'Jl. Sangkuriang Timur No. 16, Kel. Dago', 'Trotoar sisi utara Taman Sangkuriang', -6.89330000, 107.61510000, 'normal', 'dijadwalkan',
 'assets/seed/sidewalk_before.jpg', NULL,
 'Kondisi sesuai foto lapangan. Direkomendasikan penataan ulang paving sepanjang 8 meter.', NULL,
 NULL, NULL,
 2750000.00, '2026-12-24 17:00:00', '2026-12-18 14:10:00', '2026-12-19 10:00:00', NULL, NULL, 33, '2026-12-18 08:30:00'),

-- 7. TERVERIFIKASI (Siap Disposisi Admin Kelurahan)
(7, 'INF-20261219-0007', 8, 3, 1, NULL, 2, NULL, NULL,
 'Gorong-gorong Tersumbat dan Berbau di Gg. Tubagus Ismail III',
 'Aliran air limbah rumah tangga macet akibat tumpukan lumpur di mulut gorong-gorong. Muncul genangan keruh saat pagi dan sore.',
 'Gg. Tubagus Ismail III No. 4, Kel. Dago', 'Samping mushola Al-Ikhlas', -6.88690000, 107.61480000, 'darurat', 'terverifikasi',
 'assets/seed/drain_before.jpg', NULL,
 'Sudah saya tinjau pagi ini, saluran benar-benar buntu dan mulai meluber ke jalan gang.', NULL,
 NULL, NULL,
 NULL, NULL, '2026-12-19 11:30:00', NULL, NULL, NULL, 28, '2026-12-19 08:15:00'),

-- 8. MENUNGGU VERIFIKASI (Antrean Ketua RW 01)
(8, 'INF-20261220-0008', 8, 1, 1, NULL, NULL, NULL, NULL,
 'Tepi Jalan Beton Retak di Tikungan RT 02',
 'Ujung cor beton jalan lingkungan pecah selebar 40 cm sehingga ban sepeda motor sering selip saat berbelok.',
 'Jl. Tubagus Ismail Bawah No. 17, Kel. Dago', 'Sebelah pos kamling RT 02', -6.88750000, 107.61560000, 'normal', 'menunggu_verifikasi',
 'assets/seed/pothole_before.jpg', NULL,
 NULL, NULL, NULL, NULL,
 NULL, NULL, NULL, NULL, NULL, NULL, 12, '2026-12-20 07:20:00'),

-- 9. MENUNGGU VERIFIKASI (Antrean Ketua RW 02)
(9, 'INF-20261220-0009', 9, 2, 3, NULL, NULL, NULL, NULL,
 'Tiang PJU Dekat Lapangan RW 02 Lampunya Mati Total',
 'Lampu sorot jalan di akses menuju lapangan olahraga RW 02 tidak menyala sejak dua malam terakhir.',
 'Jl. Dago Asri III No. 8, Kel. Dago', 'Sisi barat lapangan voli warga', -6.89020000, 107.61240000, 'normal', 'menunggu_verifikasi',
 'assets/seed/pju_before.jpg', NULL,
 NULL, NULL, NULL, NULL,
 NULL, NULL, NULL, NULL, NULL, NULL, 7, '2026-12-20 09:05:00'),

-- 10. DITOLAK (Duplikat / Di Luar Kewenangan)
(10, 'INF-20261214-0010', 10, 4, 4, NULL, 4, NULL, NULL,
 'Laporan Lubang di Jalan Dalam Kompleks Swasta',
 'Aspal halaman parkir dalam ruko komersial berlubang dan perlu diaspal ulang.',
 'Area Parkir Ruko Sangkuriang Kav. 12, Kel. Dago', 'Dalam gerbang parkir berbayar', -6.89380000, 107.61310000, 'rendah', 'ditolak',
 'assets/seed/sidewalk_before.jpg', NULL,
 'Lokasi berada di area privat / lahan komersial milik pengelola ruko.',
 'Lokasi bukan fasilitas umum pemerintah/kelurahan melainkan area parkir privat ruko. Silakan sampaikan ke pengelola gedung setempat.',
 NULL, NULL, NULL, NULL, '2026-12-14 15:40:00', NULL, NULL, NULL, 19, '2026-12-14 12:00:00');

-- 8. Lampiran Foto (Before, Survei, Progress, After)
INSERT INTO `lampiran_foto` (`laporan_id`, `uploaded_by`, `jenis`, `file_path`, `caption`, `mime_type`, `file_size`) VALUES
(1, 8, 'before', 'assets/seed/pothole_before.jpg', 'Kondisi awal lubang aspal Jl. Tubagus Ismail Raya', 'image/jpeg', 245000),
(1, 5, 'after', 'assets/seed/pothole_after.jpg', 'Bukti selesai penambalan aspal hotmix', 'image/jpeg', 238000),
(2, 9, 'before', 'assets/seed/drain_before.jpg', 'Saluran tersumbat daun dan plastik sebelum pengerukan', 'image/jpeg', 260000),
(2, 5, 'after', 'assets/seed/drain_after.jpg', 'Saluran air bersih mengalir lancar pasca pembersihan', 'image/jpeg', 252000),
(3, 10, 'before', 'assets/seed/pju_before.jpg', 'Lampu PJU padam pada waktu maghrib', 'image/jpeg', 210000),
(3, 6, 'after', 'assets/seed/pju_after.jpg', 'PJU menyala terang setelah penggantian modul LED', 'image/jpeg', 219000),
(4, 8, 'before', 'assets/seed/pothole_before.jpg', 'Foto awal aspal retak simpang Tubagus Ismail Dalam', 'image/jpeg', 240000),
(5, 9, 'before', 'assets/seed/pju_before.jpg', 'Titik PJU padam Jl. Dago Asri Barat', 'image/jpeg', 205000),
(6, 10, 'before', 'assets/seed/sidewalk_before.jpg', 'Paving block trotoar rusak dekat Taman Sangkuriang', 'image/jpeg', 270000),
(7, 8, 'before', 'assets/seed/drain_before.jpg', 'Gorong-gorong tersumbat di Gg. Tubagus Ismail III', 'image/jpeg', 248000),
(8, 8, 'before', 'assets/seed/pothole_before.jpg', 'Keretakan tepi jalan beton RT 02', 'image/jpeg', 230000),
(9, 9, 'before', 'assets/seed/pju_before.jpg', 'Tiang PJU lapangan RW 02 padam', 'image/jpeg', 212000),
(10, 10, 'before', 'assets/seed/sidewalk_before.jpg', 'Area parkir ruko privat', 'image/jpeg', 225000);

-- 9. Surat Tugas (Tahap 3 Disposisi)
INSERT INTO `surat_tugas` (`id`, `nomor_surat`, `laporan_id`, `dinas_id`, `petugas_id`, `diterbitkan_oleh`, `instruksi_kerja`, `tanggal_tugas`, `target_selesai`, `prioritas_tugas`, `status_tugas`, `catatan_lapangan`, `created_at`) VALUES
(1, 'ST-001/KEL-DAGO/12/2026', 1, 1, 5, 1, 'Lakukan penambalan lubang dengan aspal hotmix minimal ketebalan 5 cm dan pasang rambu kerja selama pengerjaan.', '2026-12-02', '2026-12-05', 'darurat', 'selesai', 'Pekerjaan rampung tepat waktu dan diuji lintas.', '2026-12-02 13:30:00'),
(2, 'ST-002/KEL-DAGO/12/2026', 2, 1, 5, 1, 'Bersihkan sedimen, daun kering, dan sampah plastik pada saluran drainase sepanjang 40 m serta angkut residu ke TPS.', '2026-12-05', '2026-12-08', 'tinggi', 'selesai', 'Residu diangkut 2 gerobak penuh.', '2026-12-05 15:00:00'),
(3, 'ST-003/KEL-DAGO/12/2026', 3, 2, 6, 1, 'Periksa tegangan tiang, driver LED, dan photocell pada 2 titik lampu PJU Jl. Sangkuriang.', '2026-12-09', '2026-12-10', 'tinggi', 'selesai', 'Modul LED diganti baru, arus stabil.', '2026-12-09 09:00:00'),
(4, 'ST-004/KEL-DAGO/12/2026', 4, 1, 5, 1, 'Bongkar aspal retak seluas 3 m2, lapisi agregat dasar dan hotmix, dokumentasikan foto progres & selesai.', '2026-12-17', '2026-12-22', 'tinggi', 'dikerjakan', 'Tahap pembongkaran & agregat sedang berlangsung.', '2026-12-17 08:40:00'),
(5, 'ST-005/KEL-DAGO/12/2026', 5, 2, 6, 1, 'Telusuri panel MCB RW 02 dan perbaiki jaringan PJU yang berkedip di sepanjang Jl. Dago Asri Barat.', '2026-12-18', '2026-12-23', 'normal', 'dikerjakan', 'Menunggu penggantian timer otomatis.', '2026-12-18 09:15:00'),
(6, 'ST-006/KEL-DAGO/12/2026', 6, 1, 5, 1, 'Bongkar dan rapikan ulang paving block trotoar sepanjang 8 m beserta penyesuaian kerb beton.', '2026-12-19', '2026-12-24', 'normal', 'aktif', NULL, '2026-12-19 10:00:00');

-- 10. Riwayat Status (Audit Trail Lengkap Tahap 1-5)
INSERT INTO `riwayat_status` (`laporan_id`, `user_id`, `status_lama`, `status_baru`, `catatan`, `ip_address`, `created_at`) VALUES
(1, 8, NULL, 'menunggu_verifikasi', 'Laporan dibuat oleh warga dengan bukti foto dan koordinat lokasi.', '127.0.0.1', '2026-12-02 07:40:00'),
(1, 2, 'menunggu_verifikasi', 'terverifikasi', 'Diverifikasi Ketua RW 01 dengan prioritas Darurat. Kondisi membahayakan pengendara.', '127.0.0.1', '2026-12-02 10:15:00'),
(1, 1, 'terverifikasi', 'dijadwalkan', 'Diterbitkan Surat Tugas ST-001/KEL-DAGO/12/2026 kepada Dadan Hermawan (DSDABM).', '127.0.0.1', '2026-12-02 13:30:00'),
(1, 5, 'dijadwalkan', 'dikerjakan', 'Tim DSDABM tiba di lokasi dan memulai perbaikan jalan berlubang.', '127.0.0.1', '2026-12-03 08:45:00'),
(1, 5, 'dikerjakan', 'selesai', 'Penambalan aspal hotmix rampung beserta unggahan foto bukti perbaikan.', '127.0.0.1', '2026-12-03 16:20:00'),

(2, 9, NULL, 'menunggu_verifikasi', 'Laporan saluran drainase tersumbat dibuat oleh warga.', '127.0.0.1', '2026-12-05 08:10:00'),
(2, 3, 'menunggu_verifikasi', 'terverifikasi', 'Diverifikasi Ketua RW 02 dengan prioritas Tinggi.', '127.0.0.1', '2026-12-05 11:00:00'),
(2, 1, 'terverifikasi', 'dijadwalkan', 'Diterbitkan Surat Tugas ST-002/KEL-DAGO/12/2026 kepada Dadan Hermawan (DSDABM).', '127.0.0.1', '2026-12-05 15:00:00'),
(2, 5, 'dijadwalkan', 'dikerjakan', 'Pengerukan sedimen dan sampah dimulai.', '127.0.0.1', '2026-12-06 09:00:00'),
(2, 5, 'dikerjakan', 'selesai', 'Drainase bersih, aliran kembali normal dengan bukti foto sesudah perbaikan.', '127.0.0.1', '2026-12-06 15:10:00'),

(3, 10, NULL, 'menunggu_verifikasi', 'Laporan PJU padam dikirim warga.', '127.0.0.1', '2026-12-08 18:55:00'),
(3, 4, 'menunggu_verifikasi', 'terverifikasi', 'Diverifikasi Ketua RW 03 setelah pengecekan malam.', '127.0.0.1', '2026-12-08 20:30:00'),
(3, 1, 'terverifikasi', 'dijadwalkan', 'Diterbitkan Surat Tugas ST-003/KEL-DAGO/12/2026 kepada Fajar Nugroho (Dishub PJU).', '127.0.0.1', '2026-12-09 09:00:00'),
(3, 6, 'dijadwalkan', 'dikerjakan', 'Pemeriksaan instalasi lampu dan penggantian driver LED.', '127.0.0.1', '2026-12-09 13:15:00'),
(3, 6, 'dikerjakan', 'selesai', 'Lampu menyala normal, dokumentasi foto after terlampir.', '127.0.0.1', '2026-12-09 18:45:00'),

(4, 8, NULL, 'menunggu_verifikasi', 'Laporan aspal retak dikirim warga.', '127.0.0.1', '2026-12-16 09:15:00'),
(4, 2, 'menunggu_verifikasi', 'terverifikasi', 'Disetujui Ketua RW 01, prioritas Tinggi.', '127.0.0.1', '2026-12-16 13:20:00'),
(4, 1, 'terverifikasi', 'dijadwalkan', 'Disposisi ST-004/KEL-DAGO/12/2026 ke Dadan Hermawan.', '127.0.0.1', '2026-12-17 08:40:00'),
(4, 5, 'dijadwalkan', 'dikerjakan', 'Pembongkaran lapisan aspal rusak sedang dikerjakan.', '127.0.0.1', '2026-12-19 09:30:00'),

(5, 9, NULL, 'menunggu_verifikasi', 'Laporan PJU berkedip dikirim warga.', '127.0.0.1', '2026-12-17 07:50:00'),
(5, 3, 'menunggu_verifikasi', 'terverifikasi', 'Disetujui Ketua RW 02, prioritas Normal.', '127.0.0.1', '2026-12-17 16:00:00'),
(5, 1, 'terverifikasi', 'dijadwalkan', 'Disposisi ST-005/KEL-DAGO/12/2026 ke Fajar Nugroho.', '127.0.0.1', '2026-12-18 09:15:00'),
(5, 6, 'dijadwalkan', 'dikerjakan', 'Penelusuran jaringan panel MCB sedang berlangsung.', '127.0.0.1', '2026-12-20 08:30:00'),

(6, 10, NULL, 'menunggu_verifikasi', 'Laporan paving trotoar pecah dikirim warga.', '127.0.0.1', '2026-12-18 08:30:00'),
(6, 4, 'menunggu_verifikasi', 'terverifikasi', 'Diverifikasi Ketua RW 03.', '127.0.0.1', '2026-12-18 14:10:00'),
(6, 1, 'terverifikasi', 'dijadwalkan', 'Disposisi ST-006/KEL-DAGO/12/2026 ke Dadan Hermawan.', '127.0.0.1', '2026-12-19 10:00:00'),

(7, 8, NULL, 'menunggu_verifikasi', 'Laporan gorong-gorong tersumbat dikirim warga.', '127.0.0.1', '2026-12-19 08:15:00'),
(7, 2, 'menunggu_verifikasi', 'terverifikasi', 'Diverifikasi Ketua RW 01, prioritas Darurat.', '127.0.0.1', '2026-12-19 11:30:00'),

(8, 8, NULL, 'menunggu_verifikasi', 'Menunggu pengecekan lapangan Ketua RW 01.', '127.0.0.1', '2026-12-20 07:20:00'),
(9, 9, NULL, 'menunggu_verifikasi', 'Menunggu pengecekan lapangan Ketua RW 02.', '127.0.0.1', '2026-12-20 09:05:00'),
(10, 10, NULL, 'menunggu_verifikasi', 'Laporan dibuat oleh warga.', '127.0.0.1', '2026-12-14 12:00:00'),
(10, 4, 'menunggu_verifikasi', 'ditolak', 'Ditolak karena lokasi berada di lahan parkir privat komersial.', '127.0.0.1', '2026-12-14 15:40:00');

-- 11. Komentar Laporan (Publik & Internal)
INSERT INTO `komentar_laporan` (`laporan_id`, `user_id`, `pesan`, `is_internal`, `created_at`) VALUES
(1, 9, 'Terima kasih cepat sekali ditangani, semalam lewat sudah mulus!', 0, '2026-12-03 19:20:00'),
(4, 2, 'Mohon tim membawa tambahan rambu kerucut karena lalu lintas sore cukup padat.', 1, '2026-12-17 10:05:00'),
(4, 10, 'Pagi ini lewat memang sudah diberi tanda pembatas, semoga cepat selesai sebelum hujan deras.', 0, '2026-12-19 11:15:00'),
(7, 2, 'Catatan untuk Kelurahan: sebaiknya sekaligus koordinasi pengangkutan lumpur dengan DLHK.', 1, '2026-12-19 11:35:00');

-- 12. Dukungan Laporan (akan otomatis menaikkan dukungan_count lewat trigger!)
INSERT INTO `dukungan_laporan` (`laporan_id`, `user_id`) VALUES
(1, 9), (1, 10),
(2, 8), (2, 10),
(3, 8), (3, 9),
(4, 9), (4, 10),
(5, 8), (5, 10),
(7, 9), (7, 10),
(8, 9);

-- 13. Rating Kepuasan Warga
INSERT INTO `rating_penanganan` (`laporan_id`, `user_id`, `skor`, `ulasan`, `created_at`) VALUES
(1, 8, 5, 'Respons luar biasa cepat! Foto before-after transparan dan hasil tambalan sangat rata.', '2026-12-04 08:00:00'),
(2, 9, 5, 'Sekarang hujan deras air tidak meluap lagi ke depan rumah. Terima kasih Pak Dadan dan tim.', '2026-12-07 09:30:00'),
(3, 10, 4, 'Lampu PJU sudah terang kembali. Pengiriman informasi progres juga sangat membantu.', '2026-12-10 10:15:00');

-- 14. Notifikasi
INSERT INTO `notifikasi` (`user_id`, `laporan_id`, `judul`, `pesan`, `tipe`, `is_read`, `created_at`) VALUES
(2, 8, 'Laporan Baru Menunggu Verifikasi', 'Tiket INF-20261220-0008 (Tepi Jalan Beton Retak) membutuhkan pengecekan Anda.', 'warning', 0, '2026-12-20 07:20:00'),
(3, 9, 'Laporan Baru Menunggu Verifikasi', 'Tiket INF-20261220-0009 (Tiang PJU Lapangan RW 02) membutuhkan pengecekan Anda.', 'warning', 0, '2026-12-20 09:05:00'),
(1, 7, 'Laporan Terverifikasi Siap Disposisi', 'Ketua RW 01 telah menyetujui tiket darurat INF-20261219-0007. Mohon terbitkan surat tugas.', 'warning', 0, '2026-12-19 11:30:00'),
(5, 6, 'Surat Tugas Baru Diterbitkan', 'Anda ditugaskan pada ST-006/KEL-DAGO/12/2026 untuk perbaikan trotoar Taman Sangkuriang.', 'info', 0, '2026-12-19 10:00:00'),
(8, 1, 'Laporan Selesai Diperbaiki', 'Tiket INF-20261202-0001 telah selesai dengan bukti foto before-after. Berikan ulasan Anda!', 'success', 1, '2026-12-03 16:20:00'),
(8, 4, 'Laporan Sedang Dikerjakan', 'Petugas Dadan Hermawan sedang menangani INF-20261216-0004 di lapangan.', 'info', 0, '2026-12-19 09:30:00');

-- 15. Log Aktivitas Awal
INSERT INTO `log_aktivitas` (`user_id`, `aksi`, `entitas`, `entitas_id`, `detail`, `ip_address`, `created_at`) VALUES
(1, 'seed_init', 'system', NULL, 'Inisialisasi data demo Sistem Pelaporan Kerusakan Infrastruktur Kelurahan Dago.', '127.0.0.1', '2026-12-20 07:00:00'),
(2, 'verifikasi_setujui', 'laporan', 7, 'Verifikasi laporan INF-20261219-0007 dengan prioritas darurat.', '127.0.0.1', '2026-12-19 11:30:00'),
(1, 'terbit_surat_tugas', 'surat_tugas', 6, 'Menerbitkan ST-006/KEL-DAGO/12/2026 untuk laporan INF-20261218-0006.', '127.0.0.1', '2026-12-19 10:00:00'),
(5, 'mulai_kerja', 'laporan', 4, 'Status laporan INF-20261216-0004 diubah menjadi dikerjakan.', '127.0.0.1', '2026-12-19 09:30:00');
