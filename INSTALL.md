# Panduan Instalasi & Konfigurasi API Key (Web Daily Journal)

## 1. Persiapan Lokal (XAMPP)

1. Pastikan **Apache** dan **MySQL** di XAMPP sudah berjalan.
2. Pastikan ekstensi PHP **cURL** aktif (di `C:\xampp\php\php.ini`, pastikan baris `extension=curl` tidak diawali tanda `;`). Restart Apache jika baru diubah.
3. Letakkan folder proyek di `C:\xampp\htdocs\UAS_PBW`.

## 2. Setup Database

1. Buka `http://localhost/phpmyadmin`.
2. Jika database `webdailyjournal` **belum ada**, import file `database.sql`.
3. Jika database `webdailyjournal` **sudah ada**, pilih database tersebut -> tab **SQL** -> jalankan isi `migration_add_tag.sql`.
4. Akun login admin demo dari `database.sql`:
   - **Username**: `admin`
   - **Password**: `123456`

## 3. Konfigurasi API Key Google Gemini

1. Buat API key gratis di **Google AI Studio**: `https://aistudio.google.com/app/apikey`.
2. Buka file `config.php` (jika belum ada, salin dari `config.example.php`).
3. Ganti nilai placeholder dengan API key Anda:
   ```php
   define('GEMINI_API_KEY', 'AIzaSy...API_KEY_ANDA...');
   ```
4. File `config.php` sudah terdaftar di `.gitignore`, sehingga **tidak akan ikut ter-commit ke GitHub**.
5. *(Opsional)* Anda juga dapat mengatur model lewat konstanta `GEMINI_MODEL` (default: `gemini-3.5-flash-lite`).

## 4. Menjalankan & Menguji Fitur

1. Buka `http://localhost/UAS_PBW/` untuk halaman publik:
   - Pilih tag pada dropdown filter atau klik langsung badge tag di kartu artikel (memanggil `article_filter.php` via AJAX tanpa reload halaman).
2. Buka `http://localhost/UAS_PBW/login.php` dan masuk ke panel admin (`article`):
   - Klik **Tambah Article**, isi judul dan isi jurnal.
   - Biarkan kolom **Tag** kosong lalu klik **Simpan** -> sistem memanggil `ai_tag_generator.php` (Gemini AI) dan menyimpan tag otomatis ke `article.tag`.
   - Atau klik tombol **Generate Tag AI** di dalam modal untuk melihat pratinjau tag sebelum menyimpan.
   - Jika API key belum diisi atau jaringan gagal, jurnal tetap tersimpan dan tag dapat diisi secara manual.
   - Gunakan kotak pencarian dan dropdown filter tag di halaman admin (memanggil `article_search.php` via AJAX).

## 5. Catatan Keamanan Sebelum Pengumpulan Akhir UAS

- Jangan pernah meng-upload atau mem-push file `config.php` berisi API key asli ke repositori publik.
- Sebelum pengumpulan akhir, perbarui mekanisme password di `login.php` dan tabel `user` dari `MD5` ke `password_hash()` / `password_verify()` sesuai ketentuan rubrik.
