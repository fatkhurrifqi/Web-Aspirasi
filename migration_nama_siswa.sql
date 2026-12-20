USE `aspirasi_sekolah`;

-- Tambah kolom nama pada tabel siswa (jalankan SEKALI saja)
ALTER TABLE `siswa` ADD COLUMN `nama` VARCHAR(100) DEFAULT NULL AFTER `nis`;
