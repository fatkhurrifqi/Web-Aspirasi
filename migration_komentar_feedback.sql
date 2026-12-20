USE `aspirasi_sekolah`;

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
