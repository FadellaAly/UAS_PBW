# Web Daily Journal (Proyek Akhir PBW 2026)

Aplikasi **Web Daily Journal** berbasis PHP Native, MySQL, HTML, CSS, JavaScript, AJAX, dan Bootstrap 5. Proyek ini dilengkapi integrasi **Google Gemini AI** (`gemini-3.5-flash-lite`) untuk **Auto-Tagging**, **Generate Judul AI**, dan **Lanjutkan Isi AI**, serta pencarian & filter jurnal per tag secara real-time tanpa reload halaman.

## Fitur Utama

- **Halaman Publik (`index.php`)**
  - Menampilkan daftar artikel/jurnal harian beserta **label (badge) tag**.
  - **Dropdown Filter Tag & Pencarian** berbasis AJAX (`article_filter.php`) tanpa reload halaman.
  - Badge tag pada setiap kartu artikel dapat langsung diklik untuk memfilter.
  - Gallery carousel (tampil otomatis jika tabel `gallery` dan file gambar tersedia), tombol **Upload Foto** khusus admin yang mengarah ke `admin.php?page=gallery`, jadwal kuliah, profil mahasiswa, dan mode gelap/terang.
- **Halaman Admin (`admin.php`)**
  - Dashboard ringkasan jumlah artikel, tag unik, galeri, serta status konfigurasi API key Gemini.
  - CRUD artikel/jurnal dengan **kolom Tag**, **dropdown filter tag**, dan pencarian + pagination real-time AJAX (`article_search.php`).
  - **Fitur Asisten AI (Google Gemini)** pada modal Tambah & Edit jurnal:
    - **Generate Tag AI** (`mode=tag`) — mengisi tag otomatis saat tombol diklik atau saat jurnal disimpan dengan kolom tag kosong (tetap tersedia input tag manual sebagai fallback).
    - **Generate Judul AI** (`mode=title`) — membuat 1 judul jurnal singkat (3–7 kata) dari isi artikel.
    - **Lanjutkan Isi AI** (`mode=continue`) — menambahkan 2–4 kalimat lanjutan yang menyambung alami dari tulisan pengguna (termasuk kalimat yang belum selesai).
  - Upload foto artikel (`upload_foto.php`) dengan validasi ekstensi (`jpg`, `jpeg`, `png`, `gif`) dan ukuran maks. 500KB.
  - Autentikasi session (`login.php`, `logout.php`).
- **Ketahanan & Keamanan Dasar**
  - Seluruh query dengan input pengguna memakai **prepared statement** (`mysqli`) dan output HTML di-escape dengan `htmlspecialchars()`.
  - Jika API AI dimatikan, gagal, atau mengembalikan respons tidak valid, fungsi utama (login, CRUD artikel, upload foto, baca jurnal, filter AJAX) **tetap berjalan normal** dan teks pengguna tidak hilang.
  - Kegagalan pemanggilan AI dicatat ke error log PHP/Apache (`[WebDailyJournal AI]`) melalui `error_log()` dengan penyensoran otomatis API key (`[REDACTED]`).

## Struktur File Utama

- `config.example.php` — Template konfigurasi API key Gemini (default model `gemini-3.5-flash-lite`, mendukung env var `GEMINI_API_KEY`). Salin menjadi `config.php` (diabaikan oleh `.gitignore`).
- `ai_tag_generator.php` — Pemanggil API Google Gemini (`cURL`) untuk mode `tag`, `title`, dan `continue`, sanitasi respons AI, serta pencatatan error (`error_log`).
- `index.php` — Halaman publik jurnal, filter tag dropdown (AJAX), galeri, jadwal, dan profil.
- `article_filter.php` — Endpoint AJAX publik untuk memfilter artikel berdasarkan tag dan kata kunci.
- `admin.php` — Layout dan navigasi panel admin (wajib login; halaman: `dashboard`, `article`, `gallery`).
- `dashboard.php` — Ringkasan data admin (kartu `Article` & `Gallery` dapat diklik) & status konfigurasi API key Gemini.
- `gallery.php` — Manajemen galeri (modal upload + pratinjau foto, ganti foto, dan hapus foto beserta file di `img/`).
- `article.php` — Manajemen artikel (CRUD + auto-tagging AI saat simpan + tombol Generate Judul AI, Lanjutkan Isi AI, dan Generate Tag AI + dropdown filter tag).
- `article_search.php` — Endpoint AJAX admin untuk pencarian, filter tag, dan pagination artikel.
- `tag_helper.php` — Fungsi helper untuk parsing, normalisasi, pencocokan presisi, query, dan render badge tag.
- `koneksi.php` — Koneksi MySQL (`mysqli`, default database `uas_pbw`, charset `utf8mb4`).
- `upload_foto.php` — Helper upload gambar ke folder `img/`.
- `database.sql` — Skema database lengkap (`article` dengan `AUTO_INCREMENT` & kolom `tag`, `gallery`, `user`) beserta data contoh dan akun demo.
- `migration_add_tag.sql` — Skrip migrasi `ALTER TABLE` untuk menambahkan kolom `tag` pada database yang sudah ada.
- `INSTALL.md` — Panduan instalasi lokal (XAMPP) dan konfigurasi API key Gemini.

## Menjalankan Aplikasi Secara Lokal

1. Pastikan **Apache** dan **MySQL** di XAMPP sudah berjalan, serta ekstensi PHP **cURL** aktif.
2. Import `database.sql` ke phpMyAdmin (atau jalankan `migration_add_tag.sql` jika database `uas_pbw` sudah ada).
3. Salin `config.example.php` menjadi `config.php` lalu isi `GEMINI_API_KEY` (atau atur environment variable `GEMINI_API_KEY`).
4. Buka browser dan akses `http://localhost/UAS_PBW/`.
5. Untuk panduan lebih lengkap, lihat [INSTALL.md](INSTALL.md).

## Catatan Deployment & Tahap Selanjutnya

- **API Key Gemini:** `config.php` tidak ikut di-commit ke Git (`.gitignore`). Saat deploy ke hosting, sesuaikan kredensial database di `koneksi.php`, upload `config.php` secara terpisah atau atur environment variable `GEMINI_API_KEY` di server.
- **Migrasi Password Hash:** `login.php` dan tabel `user` saat ini masih memakai `MD5`; sebelum pengumpulan akhir UAS, perbarui ke `password_hash()` / `password_verify()` sesuai ketentuan rubrik.
- **Galeri:** Sudah dilengkapi halaman kelola galeri (`admin.php?page=gallery`) untuk upload dengan pratinjau, ganti foto, dan hapus foto beserta file di `img/`.
