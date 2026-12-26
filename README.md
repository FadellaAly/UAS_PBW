# Web Daily Journal (Proyek Akhir PBW 2026)

Aplikasi **Web Daily Journal** berbasis PHP Native, MySQL, HTML, CSS, JavaScript, AJAX, dan Bootstrap 5. Proyek ini disiapkan untuk pengembangan fitur **Tag Otomatis AI** sehingga jurnal harian dapat diberi label (misalnya `kuliah`, `keluarga`, `hobi`) dan dicari/difilter per tag.

## Fitur Saat Ini

- **Halaman Publik (`index.php`)**
  - Menampilkan daftar artikel/jurnal harian beserta **label (badge) tag**.
  - **Dropdown Filter Tag** berbasis AJAX (`article_filter.php`) untuk memfilter artikel per tag tanpa reload halaman.
  - Badge tag pada setiap kartu artikel dapat langsung diklik untuk memfilter.
  - Gallery carousel, jadwal kuliah, profil mahasiswa, dan mode gelap/terang.
- **Halaman Admin (`admin.php`)**
  - Dashboard ringkasan jumlah artikel dan galeri.
  - CRUD artikel/jurnal dengan **kolom Tag** pada tabel, input tag manual (opsional/fallback), **dropdown filter tag**, dan pencarian real-time AJAX (`article_search.php`).
  - Upload foto artikel (`upload_foto.php`) dengan validasi ekstensi dan ukuran file.
  - Autentikasi session (`login.php`, `logout.php`).

## Struktur File Utama

- `index.php` — Halaman publik jurnal, filter tag dropdown (AJAX), galeri, jadwal, profil.
- `article_filter.php` — Endpoint AJAX publik untuk memfilter artikel berdasarkan tag.
- `admin.php` — Layout dan navigasi panel admin (wajib login).
- `dashboard.php` — Ringkasan data admin.
- `article.php` — Manajemen artikel (CRUD + dropdown filter tag + input tag).
- `article_search.php` — Endpoint AJAX admin untuk pencarian dan filter tag artikel.
- `tag_helper.php` — Fungsi helper untuk parsing, normalisasi, query, dan render badge tag.
- `koneksi.php` — Koneksi MySQL (`mysqli`).
- `upload_foto.php` — Helper upload gambar ke folder `img/`.
- `database.sql` — Skema database lengkap beserta contoh data artikel ber-tag, galeri, dan user demo.
- `migration_add_tag.sql` — Skrip migrasi `ALTER TABLE` untuk menambahkan kolom `tag` pada database yang sudah ada.
- `INSTALL.md` — Panduan instalasi lokal (XAMPP) dan catatan deployment/API key.

## Menjalankan Aplikasi Secara Lokal

1. Pastikan **Apache** dan **MySQL** di XAMPP sudah berjalan.
2. Import `database.sql` ke phpMyAdmin (atau jalankan `migration_add_tag.sql` jika database `webdailyjournal` sudah ada).
3. Buka browser dan akses: `http://localhost/<nama-folder-proyek>/`.
4. Untuk panduan lengkap instalasi dan konfigurasi hosting/API key AI, lihat [INSTALL.md](INSTALL.md).

## Catatan untuk Tahap Selanjutnya (Tim)

- **Integrasi AI Auto-Tagging**: Endpoint PHP + cURL untuk memanggil API AI (Gemini/Groq/OpenRouter) dan menyimpan hasilnya ke kolom `article.tag` (format dipisah koma, mis. `kuliah, hobi`). Input manual pada modal tambah/edit sudah tersedia sebagai jalur fallback bila API gagal.
- **Keamanan API Key**: Simpan API key di file konfigurasi terpisah (mis. `config.php`) yang sudah diabaikan oleh `.gitignore`.
- **Migrasi Password Hash**: Sebelum pengumpulan akhir UAS, perbarui autentikasi di `login.php` dan hash di tabel `user` dari `MD5` ke `password_hash()` / `password_verify()` sesuai ketentuan rubrik.
