<?php
/**
 * Pemanggil AI Google Gemini untuk membuat tag otomatis pada jurnal harian.
 *
 * Dapat digunakan dengan dua cara:
 * 1. Di-include oleh `article.php` saat menyimpan jurnal:
 *      require_once 'ai_tag_generator.php';
 *      $hasil = generate_journal_tags($judul, $isi);
 * 2. Dipanggil langsung melalui AJAX (method POST) oleh tombol "Generate Tag AI"
 *    pada modal tambah/edit jurnal di halaman admin.
 */

require_once __DIR__ . '/tag_helper.php';

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
} elseif (file_exists(__DIR__ . '/config.example.php')) {
    require_once __DIR__ . '/config.example.php';
}

/**
 * Membersihkan respons teks dari AI agar sesuai format "tag1, tag2, tag3".
 */
function sanitize_ai_tags(?string $rawText, int $maxTags = 4): ?string
{
    if ($rawText === null || trim($rawText) === '') {
        return null;
    }

    // Hilangkan markup umum seperti backtick, hashtag, baris baru, atau awalan label
    $cleaned = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($rawText));
    $cleaned = preg_replace('/^(tags?|label|hasil)\s*:\s*/i', '', trim((string) $cleaned));
    $cleaned = str_replace(["\r", "\n", '#', '"', "'", '.', ';', '|'], [',', ',', '', '', '', ',', ',', ','], (string) $cleaned);

    $parts = explode(',', $cleaned);
    $tags = [];

    foreach ($parts as $part) {
        // Sisakan huruf, angka, spasi, dan tanda hubung
        $tag = preg_replace('/[^a-z0-9\s\-]/i', '', strtolower(trim($part)));
        $tag = preg_replace('/\s+/', ' ', trim((string) $tag));

        // Batasi panjang tiap tag dan buang nilai kosong
        if ($tag === '' || mb_strlen($tag) > 30) {
            continue;
        }
        // Hindari kata pengantar/kalimat panjang
        if (substr_count($tag, ' ') > 2) {
            continue;
        }

        if (!in_array($tag, $tags, true)) {
            $tags[] = $tag;
        }

        if (count($tags) >= $maxTags) {
            break;
        }
    }

    if (empty($tags)) {
        return null;
    }

    return normalize_tags(implode(', ', $tags));
}

/**
 * Memanggil Google Gemini API (`generateContent`) menggunakan cURL
 * untuk menghasilkan tag otomatis dari judul dan isi jurnal.
 *
 * @return array{status: bool, tags: ?string, raw: ?string, error: ?string}
 */
function generate_journal_tags(string $judul, string $isi): array
{
    $judul = trim($judul);
    $isi = trim($isi);

    if ($judul === '' && $isi === '') {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'Judul atau isi jurnal masih kosong.',
        ];
    }

    if (!function_exists('is_gemini_configured') || !is_gemini_configured()) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'API key Gemini belum dikonfigurasi di config.php.',
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'Ekstensi PHP cURL belum aktif di server (aktifkan extension=curl di php.ini).',
        ];
    }

    $model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-3.5-flash-lite';
    $timeout = defined('GEMINI_TIMEOUT') ? (int) GEMINI_TIMEOUT : 15;
    $maxTags = defined('AI_MAX_TAGS') ? max(1, (int) AI_MAX_TAGS) : 4;
    $suggested = defined('AI_SUGGESTED_TAGS') ? AI_SUGGESTED_TAGS : 'kuliah, keluarga, hobi, olahraga, kucing, teknologi';

    // Batasi teks yang dikirim agar hemat token dan tetap cepat
    $isiRingkas = mb_substr($isi, 0, 2000);

    $prompt = "Kamu adalah asisten pemberi label (tag) untuk aplikasi jurnal harian berbahasa Indonesia.\n"
        . "Tugasmu: baca judul dan isi jurnal berikut, lalu tentukan 1 sampai {$maxTags} tag paling relevan.\n"
        . "Prioritaskan tag yang konsisten dari daftar ini jika sesuai: {$suggested}.\n"
        . "Aturan output WAJIB:\n"
        . "- Hanya tulis tag dalam huruf kecil, dipisahkan dengan koma dan satu spasi (contoh: kuliah, tugas).\n"
        . "- Setiap tag maksimal 1 sampai 2 kata.\n"
        . "- Jangan gunakan tanda pagar (#), bullet, penomoran, tanda kutip, atau kalimat penjelasan tambahan.\n\n"
        . "Judul: {$judul}\n"
        . "Isi: {$isiRingkas}";

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model) . ':generateContent';

    $generationConfig = [
        'temperature' => 0.2,
        'maxOutputTokens' => 128,
    ];

    // Matikan thinking budget pada model gemini-2.5-* agar output tag cepat & tidak terpotong
    if (strpos($model, '2.5') !== false) {
        $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
    }

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt],
                ],
            ],
        ],
        'generationConfig' => $generationConfig,
    ];

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'Gagal menginisialisasi koneksi cURL.',
        ];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . GEMINI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);

    $responseBody = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErrNo !== 0 || $responseBody === false) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'Gagal menghubungi API Gemini: ' . ($curlErr !== '' ? $curlErr : 'timeout/jaringan bermasalah.'),
        ];
    }

    $data = json_decode((string) $responseBody, true);
    if (!is_array($data)) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'Respons API Gemini bukan JSON yang valid (HTTP ' . $httpCode . ').',
        ];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $apiMsg = $data['error']['message'] ?? ('HTTP error ' . $httpCode);
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => 'API Gemini mengembalikan error (' . $httpCode . '): ' . $apiMsg,
        ];
    }

    $rawText = '';
    if (isset($data['candidates'][0]['content']['parts']) && is_array($data['candidates'][0]['content']['parts'])) {
        foreach ($data['candidates'][0]['content']['parts'] as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $rawText .= $part['text'];
            }
        }
    }

    $tags = sanitize_ai_tags($rawText, $maxTags);
    if ($tags === null) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => $rawText,
            'error' => 'AI tidak mengembalikan tag yang valid.',
        ];
    }

    return [
        'status' => true,
        'tags' => $tags,
        'raw' => trim($rawText),
        'error' => null,
    ];
}

// Jalankan sebagai endpoint AJAX hanya jika file ini diakses langsung lewat browser/fetch
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    session_start();
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['username'])) {
        http_response_code(401);
        echo json_encode([
            'status' => false,
            'tags' => null,
            'message' => 'Sesi login berakhir. Silakan login kembali.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'status' => false,
            'tags' => null,
            'message' => 'Gunakan method POST.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $judul = (string) ($_POST['judul'] ?? '');
    $isi = (string) ($_POST['isi'] ?? '');

    $hasil = generate_journal_tags($judul, $isi);

    if (!$hasil['status']) {
        echo json_encode([
            'status' => false,
            'tags' => null,
            'message' => $hasil['error'] ?? 'Gagal membuat tag otomatis.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'status' => true,
        'tags' => $hasil['tags'],
        'message' => 'Tag otomatis berhasil dibuat oleh Gemini AI.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
