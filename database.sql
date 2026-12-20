-- ============================================================
-- SQL DDL & DML: Sistem Pengaduan & Aspirasi Siswa
-- Sesuai Diagram ERD "Gambar Kerja"
-- ============================================================

CREATE DATABASE IF NOT EXISTS `aspirasi_sekolah` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `aspirasi_sekolah`;

-- 1. Tabel Siswa
CREATE TABLE IF NOT EXISTS `siswa` (
  `nis` INT(10) NOT NULL,
  `nama` VARCHAR(100) DEFAULT NULL,
  `kelas` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`nis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `id_kategori` INT(5) NOT NULL AUTO_INCREMENT,
  `ket_kategori` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Admin
CREATE TABLE IF NOT EXISTS `admin` (
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Input Aspirasi
CREATE TABLE IF NOT EXISTS `input_aspirasi` (
  `id_pelaporan` INT(5) NOT NULL AUTO_INCREMENT,
  `nis` INT(10) NOT NULL,
  `id_kategori` INT(5) NOT NULL,
  `lokasi` VARCHAR(50) NOT NULL,
  `ket` VARCHAR(50) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `video` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelaporan`),
  KEY `fk_input_nis` (`nis`),
  KEY `fk_input_kategori` (`id_kategori`),
  CONSTRAINT `fk_input_nis` FOREIGN KEY (`nis`) REFERENCES `siswa` (`nis`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_input_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Aspirasi
CREATE TABLE IF NOT EXISTS `aspirasi` (
  `id_aspirasi` INT(5) NOT NULL,
  `status` ENUM('Menunggu', 'Proses', 'Selesai') NOT NULL DEFAULT 'Menunggu',
  `id_kategori` INT(5) NOT NULL,
  `feedback` INT(5) NOT NULL DEFAULT 0,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_aspirasi`),
  KEY `fk_aspirasi_kategori` (`id_kategori`),
  CONSTRAINT `fk_aspirasi_input` FOREIGN KEY (`id_aspirasi`) REFERENCES `input_aspirasi` (`id_pelaporan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_aspirasi_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Komentar Feedback (komentar admin pada aspirasi)
CREATE TABLE IF NOT EXISTS `komentar_feedback` (
  `id_komentar` INT(10) NOT NULL AUTO_INCREMENT,
  `id_aspirasi` INT(5) NOT NULL,
  `admin_username` VARCHAR(50) NOT NULL,
  `komentar` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_komentar`),
  KEY `fk_komentar_aspirasi` (`id_aspirasi`),
  CONSTRAINT `fk_komentar_aspirasi` FOREIGN KEY (`id_aspirasi`) REFERENCES `aspirasi` (`id_aspirasi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Data Awal / Seeders
-- ============================================================

-- Data Siswa
INSERT INTO `siswa` (`nis`, `nama`, `kelas`) VALUES
(1001, 'Andi Pratama', 'XII RPL 1'),
(1002, 'Siti Nurhaliza', 'XI TKJ 2'),
(1003, 'Budi Santoso', 'X DKV 1'),
(1004, 'Dewi Lestari', 'XII TBSM 2')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`), `kelas` = VALUES(`kelas`);

-- Data Kategori
INSERT INTO `kategori` (`id_kategori`, `ket_kategori`) VALUES
(1, 'Sarana'),
(2, 'Prasarana'),
(3, 'Kebersihan'),
(4, 'Keamanan'),
(5, 'Fasilitas Kelas')
ON DUPLICATE KEY UPDATE `ket_kategori` = VALUES(`ket_kategori`);

-- Data Admin (password default: admin123 & rifqi123)
-- Hash bcrypt standar PHP
INSERT INTO `admin` (`username`, `password`) VALUES
('admin', '$2y$10$wT0Xk7qgYqgqQp1uQv1lveF4Yn1W3s8G1Y7T2K9X0M1a5P3k7dZ6e'),
('rifqi', '$2y$10$lU7A2M7uXq7uQp1uQv1lveF4Yn1W3s8G1Y7T2K9X0M1a5P3k7dZ6e')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);
