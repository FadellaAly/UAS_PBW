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
 * Membersihkan respons judul dari AI menjadi 1 baris judul yang rapi.
 */
function sanitize_ai_title(?string $rawText): ?string
{
    if ($rawText === null || trim($rawText) === '') {
        return null;
    }

    $cleaned = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($rawText));
    $cleaned = preg_replace('/^(judul|title)\s*:\s*/i', '', trim((string) $cleaned));
    $cleaned = preg_replace('/[\r\n]+/', ' ', (string) $cleaned);
    $cleaned = trim((string) $cleaned, " \t\"'`#*");
    $cleaned = rtrim($cleaned, '.');
    $cleaned = preg_replace('/\s+/', ' ', $cleaned);

    if ($cleaned === '') {
        return null;
    }

    if (mb_strlen($cleaned) > 120) {
        $cleaned = rtrim(mb_substr($cleaned, 0, 120));
    }

    return $cleaned;
}

/**
 * Membersihkan teks lanjutan isi jurnal dari AI agar siap digabungkan ke teks pengguna.
 */
function sanitize_ai_continuation(?string $rawText, string $existingText): ?string
{
    if ($rawText === null || trim($rawText) === '') {
        return null;
    }

    $cleaned = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($rawText));
    $cleaned = preg_replace('/^(lanjutan|isi|tambahan)\s*:\s*/i', '', trim((string) $cleaned));
    $cleaned = trim((string) $cleaned, " \t\"'`");

    // Jika AI ikut mengulang teks awal pengguna, buang bagian yang sama di depan
    $existingTrimmed = trim($existingText);
    if ($existingTrimmed !== '' && mb_stripos($cleaned, $existingTrimmed) === 0) {
        $cleaned = trim(mb_substr($cleaned, mb_strlen($existingTrimmed)));
        $cleaned = ltrim($cleaned, " \t\r\n");
    }

    if ($cleaned === '') {
        return null;
    }

    return $cleaned;
}

/**
 * Mencatat kegagalan pemanggilan AI ke error log PHP/Apache tanpa pernah menyertakan API key.
 */
function log_ai_error(string $message): void
{
    $safeMessage = str_replace(["\r", "\n"], ' ', $message);
    if (defined('GEMINI_API_KEY')) {
        $apiKey = trim((string) GEMINI_API_KEY);
        if ($apiKey !== '') {
            $safeMessage = str_replace($apiKey, '[REDACTED]', $safeMessage);
        }
    }

    error_log('[WebDailyJournal AI] ' . $safeMessage);
}

/**
 * Fungsi dasar untuk memanggil Google Gemini API (`generateContent`) menggunakan cURL.
 *
 * @return array{status: bool, text: ?string, error: ?string}
 */
function call_gemini_text(string $prompt, float $temperature = 0.2, int $maxOutputTokens = 128): array
{
    if (!function_exists('is_gemini_configured') || !is_gemini_configured()) {
        $err = 'API key Gemini belum dikonfigurasi di config.php.';
        log_ai_error($err);
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
        ];
    }

    if (!function_exists('curl_init')) {
        $err = 'Ekstensi PHP cURL belum aktif di server (aktifkan extension=curl di php.ini).';
        log_ai_error($err);
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
        ];
    }

    $model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-3.5-flash-lite';
    $timeout = defined('GEMINI_TIMEOUT') ? (int) GEMINI_TIMEOUT : 15;

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model) . ':generateContent';

    $generationConfig = [
        'temperature' => $temperature,
        'maxOutputTokens' => $maxOutputTokens,
    ];

    // Matikan thinking budget pada model gemini-2.5-* agar output cepat & tidak terpotong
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
        $err = 'Gagal menginisialisasi koneksi cURL.';
        log_ai_error($err);
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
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
        $err = 'Gagal menghubungi API Gemini: ' . ($curlErr !== '' ? $curlErr : 'timeout/jaringan bermasalah.');
        log_ai_error("cURL errno={$curlErrNo} model={$model}: {$err}");
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
        ];
    }

    $data = json_decode((string) $responseBody, true);
    if (!is_array($data)) {
        $err = 'Respons API Gemini bukan JSON yang valid (HTTP ' . $httpCode . ').';
        log_ai_error("model={$model}: {$err}");
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
        ];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $apiMsg = $data['error']['message'] ?? ('HTTP error ' . $httpCode);
        $err = 'API Gemini mengembalikan error (' . $httpCode . '): ' . $apiMsg;
        log_ai_error("model={$model}: {$err}");
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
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

    if (trim($rawText) === '') {
        $err = 'AI mengembalikan respons kosong.';
        log_ai_error("model={$model} HTTP {$httpCode}: {$err}");
        return [
            'status' => false,
            'text' => null,
            'error' => $err,
        ];
    }

    return [
        'status' => true,
        'text' => $rawText,
        'error' => null,
    ];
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

    $response = call_gemini_text($prompt, 0.2, 128);
    if (!$response['status']) {
        return [
            'status' => false,
            'tags' => null,
            'raw' => null,
            'error' => $response['error'],
        ];
    }

    $rawText = (string) $response['text'];
    $tags = sanitize_ai_tags($rawText, $maxTags);
    if ($tags === null) {
        log_ai_error('Sanitasi tag gagal dari respons: ' . mb_substr($rawText, 0, 200));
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

/**
 * Menghasilkan 1 judul jurnal singkat dari isi artikel menggunakan Gemini AI.
 *
 * @return array{status: bool, title: ?string, raw: ?string, error: ?string}
 */
function generate_journal_title(string $isi): array
{
    $isi = trim($isi);

    if ($isi === '') {
        return [
            'status' => false,
            'title' => null,
            'raw' => null,
            'error' => 'Isi jurnal masih kosong. Tulis isi artikel terlebih dahulu untuk membuat judul AI.',
        ];
    }

    $isiRingkas = mb_substr($isi, 0, 2000);

    $prompt = "Kamu adalah asisten penulis untuk aplikasi jurnal harian berbahasa Indonesia.\n"
        . "Tugasmu: buat 1 judul jurnal yang singkat, jelas, dan menarik berdasarkan isi berikut.\n"
        . "Aturan output WAJIB:\n"
        . "- Panjang judul antara 3 sampai 7 kata.\n"
        . "- Gunakan bahasa Indonesia yang natural (kecuali isi jelas berbahasa lain).\n"
        . "- Hanya tulis judulnya saja dalam 1 baris.\n"
        . "- Jangan gunakan tanda kutip, tanda pagar (#), titik di akhir, emoji, label 'Judul:', atau penjelasan tambahan.\n\n"
        . "Isi jurnal:\n{$isiRingkas}";

    $response = call_gemini_text($prompt, 0.4, 64);
    if (!$response['status']) {
        return [
            'status' => false,
            'title' => null,
            'raw' => null,
            'error' => $response['error'],
        ];
    }

    $rawText = (string) $response['text'];
    $title = sanitize_ai_title($rawText);
    if ($title === null) {
        log_ai_error('Sanitasi judul gagal dari respons: ' . mb_substr($rawText, 0, 200));
        return [
            'status' => false,
            'title' => null,
            'raw' => $rawText,
            'error' => 'AI tidak mengembalikan judul yang valid.',
        ];
    }

    return [
        'status' => true,
        'title' => $title,
        'raw' => trim($rawText),
        'error' => null,
    ];
}

/**
 * Melanjutkan isi jurnal yang sudah ditulis beberapa kalimat menggunakan Gemini AI.
 *
 * @return array{status: bool, continuation: ?string, raw: ?string, error: ?string}
 */
function generate_journal_continuation(string $judul, string $isi): array
{
    $judul = trim($judul);
    $isi = trim($isi);

    if ($isi === '') {
        return [
            'status' => false,
            'continuation' => null,
            'raw' => null,
            'error' => 'Isi jurnal masih kosong. Tulis beberapa kalimat awal terlebih dahulu.',
        ];
    }

    $isiRingkas = mb_substr($isi, 0, 2000);
    $konteksJudul = $judul !== '' ? "Judul: {$judul}\n" : '';

    $prompt = "Kamu adalah asisten penulis untuk aplikasi jurnal harian.\n"
        . "Tugasmu: lanjutkan tulisan jurnal pengguna berikut dengan menambahkan 2 sampai 4 kalimat tambahan yang mengalir alami.\n"
        . "Aturan output WAJIB:\n"
        . "- Jangan mengulang kalimat yang sudah ditulis pengguna.\n"
        . "- Jika kalimat terakhir pengguna belum selesai, langsung lanjutkan dari kata terakhir tersebut.\n"
        . "- Pertahankan bahasa, sudut pandang, dan gaya tulisan yang sama dengan teks pengguna.\n"
        . "- Jangan menambahkan judul, sapaan, markdown, bullet, tanda kutip, atau penjelasan tambahan.\n"
        . "- Hanya tulis teks lanjutannya saja.\n\n"
        . $konteksJudul
        . "Tulisan pengguna saat ini:\n{$isiRingkas}";

    $response = call_gemini_text($prompt, 0.6, 320);
    if (!$response['status']) {
        return [
            'status' => false,
            'continuation' => null,
            'raw' => null,
            'error' => $response['error'],
        ];
    }

    $rawText = (string) $response['text'];
    $continuation = sanitize_ai_continuation($rawText, $isi);
    if ($continuation === null) {
        log_ai_error('Sanitasi lanjutan isi gagal dari respons: ' . mb_substr($rawText, 0, 200));
        return [
            'status' => false,
            'continuation' => null,
            'raw' => $rawText,
            'error' => 'AI tidak mengembalikan lanjutan teks yang valid.',
        ];
    }

    return [
        'status' => true,
        'continuation' => $continuation,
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

    $mode = strtolower(trim((string) ($_POST['mode'] ?? 'tag')));
    $judul = (string) ($_POST['judul'] ?? '');
    $isi = (string) ($_POST['isi'] ?? '');

    if ($mode === 'title') {
        $hasil = generate_journal_title($isi);

        if (!$hasil['status']) {
            echo json_encode([
                'status' => false,
                'title' => null,
                'message' => $hasil['error'] ?? 'Gagal membuat judul otomatis.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'status' => true,
            'title' => $hasil['title'],
            'message' => 'Judul otomatis berhasil dibuat oleh Gemini AI.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($mode === 'continue') {
        $hasil = generate_journal_continuation($judul, $isi);

        if (!$hasil['status']) {
            echo json_encode([
                'status' => false,
                'continuation' => null,
                'message' => $hasil['error'] ?? 'Gagal melanjutkan isi artikel.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'status' => true,
            'continuation' => $hasil['continuation'],
            'message' => 'Kalimat tambahan berhasil dibuat oleh Gemini AI.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($mode !== 'tag') {
        http_response_code(400);
        echo json_encode([
            'status' => false,
            'message' => 'Mode AI tidak dikenali.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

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
