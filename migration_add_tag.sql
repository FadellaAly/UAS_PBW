-- Migrasi database untuk tabel article yang sudah ada sebelumnya
-- Jalankan di phpMyAdmin -> pilih database webdailyjournal -> tab SQL

ALTER TABLE `article`
  ADD COLUMN `tag` VARCHAR(255) DEFAULT NULL AFTER `gambar`;

-- Contoh opsional untuk mengisi label tag pada data artikel yang sudah ada:
-- UPDATE `article` SET `tag` = 'kuliah, teknologi' WHERE `id` = 1;
-- UPDATE `article` SET `tag` = 'keluarga, kucing' WHERE `id` = 2;
-- UPDATE `article` SET `tag` = 'hobi, olahraga' WHERE `id` = 3;
