-- Schema Modul Pencak Silat: Master Data, Lotting & Generate Jadwal
-- Database: pencaksilat_db

CREATE TABLE IF NOT EXISTS `ps_kontingen` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `turnamen_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `singkatan` VARCHAR(40) DEFAULT NULL,
  `pelatih` VARCHAR(120) DEFAULT NULL,
  `kota` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnamen` (`turnamen_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ps_kategori` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `turnamen_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `kategori_lomba` VARCHAR(100) NOT NULL DEFAULT 'TANDING',
  `jenis` ENUM('TANDING_PRESTASI','TANDING_PEMASALAN','SENI') NOT NULL DEFAULT 'TANDING_PRESTASI',
  `jenjang` VARCHAR(60) NOT NULL DEFAULT 'Remaja',
  `gender` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
  `sub_kategori` VARCHAR(80) DEFAULT NULL,
  `model_bagan` VARCHAR(20) NOT NULL DEFAULT 'POOL',
  `pool_size` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `durasi_menit` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnamen` (`turnamen_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ps_peserta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `turnamen_id` INT UNSIGNED NOT NULL,
  `kontingen_id` INT UNSIGNED NOT NULL,
  `kategori_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `gender` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
  `berat_badan` VARCHAR(20) DEFAULT NULL,
  `catatan` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnamen` (`turnamen_id`),
  KEY `idx_kontingen` (`kontingen_id`),
  KEY `idx_kategori` (`kategori_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ps_gelanggang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `turnamen_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `kode` VARCHAR(20) NOT NULL,
  `jenis_izinkan` VARCHAR(100) NOT NULL DEFAULT 'ALL',
  `jenjang_izinkan` VARCHAR(100) NOT NULL DEFAULT 'ALL',
  `jam_mulai` TIME NOT NULL DEFAULT '08:00:00',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnamen` (`turnamen_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ps_partai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `turnamen_id` INT UNSIGNED NOT NULL,
  `kategori_id` INT UNSIGNED NOT NULL,
  `pool_no` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `babak` VARCHAR(60) NOT NULL DEFAULT 'Penyisihan',
  `babak_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sudut_biru_id` INT UNSIGNED DEFAULT NULL,
  `sudut_merah_id` INT UNSIGNED DEFAULT NULL,
  `sudut_biru_label` VARCHAR(160) DEFAULT NULL,
  `sudut_merah_label` VARCHAR(160) DEFAULT NULL,
  `gelanggang_id` INT UNSIGNED DEFAULT NULL,
  `hari` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `sesi` VARCHAR(30) NOT NULL DEFAULT 'Pagi',
  `no_partai` INT UNSIGNED DEFAULT NULL,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 0,
  `estimasi_jam` VARCHAR(20) DEFAULT NULL,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(30) NOT NULL DEFAULT 'terundi',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_turnamen` (`turnamen_id`),
  KEY `idx_kategori` (`kategori_id`),
  KEY `idx_gelanggang` (`gelanggang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
