-- Database: `webdailyjournal`
-- Skema lengkap untuk Web Daily Journal (Proyek Akhir PBW 2026)

CREATE DATABASE IF NOT EXISTS `webdailyjournal`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `webdailyjournal`;

-- --------------------------------------------------------
-- Struktur tabel `article`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `judul` TEXT DEFAULT NULL,
  `isi` TEXT DEFAULT NULL,
  `gambar` TEXT DEFAULT NULL,
  `tag` VARCHAR(255) DEFAULT NULL,
  `tanggal` DATETIME DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data contoh tabel `article`
INSERT INTO `article` (`id`, `judul`, `isi`, `gambar`, `tag`, `tanggal`, `username`) VALUES
(1, 'Belajar Pemrograman Berbasis Web di Kampus', 'Hari ini praktikum Pemrograman Berbasis Web membahas integrasi PHP, MySQL, dan AJAX untuk membuat aplikasi jurnal harian yang interaktif dan responsif.', '', 'kuliah, teknologi', '2026-12-20 14:30:00', 'admin'),
(2, 'Momen Santai Bersama Kimo di Rumah', 'Akhir pekan kali ini diisi dengan istirahat di rumah bersama keluarga dan bermain dengan Kimo si kucing kesayangan yang selalu aktif mengejar bola.', '', 'keluarga, kucing', '2026-12-21 19:15:00', 'admin'),
(3, 'Jogging Pagi untuk Menjaga Kebugaran', 'Menyempatkan olahraga lari pagi selama 30 menit di taman kota agar tubuh tetap bugar sebelum mulai mengerjakan tugas kuliah semester ini.', '', 'hobi, olahraga, kesehatan', '2026-12-22 07:00:00', 'admin'),
(4, 'Menyelesaikan Tugas Akhir Basis Data', 'Malam ini akhirnya berhasil merapikan relasi tabel, normalisasi, dan query SQL untuk tugas kelompok mata kuliah Basis Data tepat sebelum tenggat.', '', 'kuliah, tugas, teknologi', '2026-12-23 21:45:00', 'admin');

-- --------------------------------------------------------
-- Struktur tabel `gallery`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `gambar` TEXT DEFAULT NULL,
  `tanggal` DATETIME DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur tabel `user`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `foto` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun demo default (kompatibel dengan MD5 di login.php saat ini):
-- Username: admin
-- Password: 123456
-- CATATAN: Sebelum pengumpulan akhir UAS, migrasi ke password_hash() / password_verify()
INSERT INTO `user` (`id`, `username`, `password`, `foto`) VALUES
(1, 'admin', MD5('123456'), '');
