<?php
/**
 * Template konfigurasi API AI untuk fitur Auto-Tagging Web Daily Journal.
 *
 * Cara pakai:
 * 1. Salin file ini menjadi `config.php` (sudah diabaikan oleh `.gitignore`).
 * 2. Isi `GEMINI_API_KEY` dengan API key dari Google AI Studio:
 *    https://aistudio.google.com/app/apikey
 */

// Aktifkan / nonaktifkan fitur pemanggilan AI otomatis
if (!defined('AI_ENABLED')) {
    define('AI_ENABLED', true);
}

// API Key Google Gemini (bisa juga diset lewat environment variable GEMINI_API_KEY)
if (!defined('GEMINI_API_KEY')) {
    $envKey = getenv('GEMINI_API_KEY');
    define('GEMINI_API_KEY', ($envKey !== false && trim($envKey) !== '') ? trim($envKey) : 'GANTI_DENGAN_API_KEY_GEMINI_ANDA');
}

// Model Gemini yang digunakan
if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', 'gemini-3.5-flash-lite');
}

// Batas waktu request cURL dalam detik
if (!defined('GEMINI_TIMEOUT')) {
    define('GEMINI_TIMEOUT', 15);
}

// Jumlah maksimum tag yang diambil dari hasil AI
if (!defined('AI_MAX_TAGS')) {
    define('AI_MAX_TAGS', 4);
}

// Referensi tag agar hasil AI konsisten dan rapi (AI tetap boleh memilih tag lain yang relevan)
if (!defined('AI_SUGGESTED_TAGS')) {
    define('AI_SUGGESTED_TAGS', 'kuliah, tugas, kampus, teknologi, keluarga, teman, kucing, hobi, olahraga, kesehatan, liburan, makanan');
}

/**
 * Mengecek apakah API key Gemini sudah diisi dengan benar (bukan placeholder).
 */
function is_gemini_configured(): bool
{
    if (!AI_ENABLED || !defined('GEMINI_API_KEY')) {
        return false;
    }

    $key = trim((string) GEMINI_API_KEY);
    $placeholders = [
        '',
        'GANTI_DENGAN_API_KEY_GEMINI_ANDA',
        'YOUR_GEMINI_API_KEY',
        'ISI_API_KEY_DISINI',
    ];

    return !in_array($key, $placeholders, true);
}
