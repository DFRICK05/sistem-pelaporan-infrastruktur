-- Database: db_lapor_infrastruktur
CREATE DATABASE IF NOT EXISTS db_lapor_infrastruktur CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_lapor_infrastruktur;

-- Tabel pengguna (Masyarakat, Admin Dinas/Kelurahan, Petugas Lapangan)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    role ENUM('pelapor', 'admin', 'petugas') NOT NULL DEFAULT 'pelapor',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel laporan kerusakan infrastruktur
CREATE TABLE laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    petugas_id INT NULL,
    judul VARCHAR(150) NOT NULL,
    kategori ENUM('jalan_berlubang', 'pju_mati', 'saluran_air', 'fasilitas_umum', 'lainnya') NOT NULL,
    deskripsi TEXT NOT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    foto_laporan VARCHAR(255) NOT NULL,
    foto_perbaikan VARCHAR(255) NULL,
    status ENUM('diterima', 'disurvei', 'dikerjakan', 'selesai') NOT NULL DEFAULT 'diterima',
    catatan_petugas TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL
);
