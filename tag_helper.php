<?php
/**
 * Helper untuk pengelolaan label/tag jurnal pada tabel `article`.
 * Format penyimpanan di kolom `tag`: string dipisah koma, mis. "kuliah, keluarga, hobi".
 */

/**
 * Mengecek apakah kolom `tag` sudah ada pada tabel `article`.
 * Hasil di-cache selama satu request agar tidak mengulang query.
 */
function has_tag_column(mysqli $conn): bool
{
    static $exists = null;
    if ($exists !== null) {
        return $exists;
    }

    $result = $conn->query("SHOW COLUMNS FROM `article` LIKE 'tag'");
    $exists = ($result instanceof mysqli_result) && ($result->num_rows > 0);
    return $exists;
}

/**
 * Memecah string tag dipisah koma menjadi array unik huruf kecil.
 *
 * @return string[]
 */
function parse_tags(?string $tagString): array
{
    if ($tagString === null || trim($tagString) === '') {
        return [];
    }

    $parts = explode(',', $tagString);
    $tags = [];

    foreach ($parts as $part) {
        $clean = strtolower(trim($part));
        if ($clean !== '' && !in_array($clean, $tags, true)) {
            $tags[] = $clean;
        }
    }

    return $tags;
}

/**
 * Menormalkan input tag dari form/AI sebelum disimpan ke database.
 * Mengembalikan null jika kosong.
 */
function normalize_tags(?string $tagString): ?string
{
    $tags = parse_tags($tagString);
    if (empty($tags)) {
        return null;
    }

    return implode(', ', $tags);
}

/**
 * Mengecek apakah string tag sebuah artikel cocok dengan filter tag tertentu.
 */
function article_has_tag(?string $tagString, string $filterTag): bool
{
    $target = strtolower(trim($filterTag));
    if ($target === '') {
        return true;
    }

    return in_array($target, parse_tags($tagString), true);
}

/**
 * Mengambil seluruh daftar tag unik yang ada di tabel `article`, diurutkan alfabetis.
 *
 * @return string[]
 */
function get_all_tags(mysqli $conn): array
{
    if (!has_tag_column($conn)) {
        return [];
    }

    $sql = "SELECT `tag` FROM `article` WHERE `tag` IS NOT NULL AND TRIM(`tag`) != ''";
    $result = $conn->query($sql);
    if (!$result) {
        return [];
    }

    $allTags = [];
    while ($row = $result->fetch_assoc()) {
        foreach (parse_tags($row['tag']) as $tag) {
            if (!in_array($tag, $allTags, true)) {
                $allTags[] = $tag;
            }
        }
    }

    sort($allTags);
    return $allTags;
}

/**
 * Menentukan kelas warna badge Bootstrap berdasarkan nama tag.
 */
function tag_badge_class(string $tag): string
{
    $map = [
        'kuliah' => 'text-bg-primary',
        'keluarga' => 'text-bg-success',
        'hobi' => 'text-bg-warning',
        'olahraga' => 'text-bg-info',
        'kucing' => 'text-bg-secondary',
        'teknologi' => 'text-bg-dark',
        'kesehatan' => 'text-bg-danger',
        'kampus' => 'text-bg-primary',
    ];

    return $map[strtolower(trim($tag))] ?? 'bg-primary-subtle text-primary-emphasis border border-primary-subtle';
}

/**
 * Merender HTML badge/label untuk tag sebuah artikel.
 * Jika $clickable = true, badge menjadi tombol untuk memfilter artikel berdasarkan tag.
 */
function render_tag_badges(?string $tagString, bool $clickable = false, bool $showEmptyPlaceholder = false): string
{
    $tags = parse_tags($tagString);
    if (empty($tags)) {
        return $showEmptyPlaceholder ? '<span class="text-body-secondary small">-</span>' : '';
    }

    $html = '<div class="d-flex flex-wrap gap-1">';
    foreach ($tags as $tag) {
        $safeTag = htmlspecialchars($tag, ENT_QUOTES, 'UTF-8');
        $badgeClass = tag_badge_class($tag);

        if ($clickable) {
            $html .= '<button type="button" class="badge rounded-pill border-0 ' . $badgeClass . ' tag-badge-btn" '
                . 'data-tag="' . $safeTag . '" title="Filter tag ' . $safeTag . '">'
                . '<i class="bi bi-tag-fill me-1"></i>' . $safeTag
                . '</button>';
        } else {
            $html .= '<span class="badge rounded-pill ' . $badgeClass . '">'
                . '<i class="bi bi-tag-fill me-1"></i>' . $safeTag
                . '</span>';
        }
    }
    $html .= '</div>';

    return $html;
}

/**
 * Merender satu kartu artikel untuk halaman publik (index.php & article_filter.php).
 */
function render_public_article_card(array $row): string
{
    $judul = htmlspecialchars($row['judul'] ?? '', ENT_QUOTES, 'UTF-8');
    $isi = nl2br(htmlspecialchars($row['isi'] ?? '', ENT_QUOTES, 'UTF-8'));
    $tanggal = htmlspecialchars($row['tanggal'] ?? '', ENT_QUOTES, 'UTF-8');
    $gambar = $row['gambar'] ?? '';
    $tagBadges = render_tag_badges($row['tag'] ?? null, true, false);

    $imgHtml = '';
    if ($gambar !== '' && file_exists('img/' . basename($gambar))) {
        $safeImg = htmlspecialchars(basename($gambar), ENT_QUOTES, 'UTF-8');
        $imgHtml = '<img src="img/' . $safeImg . '" class="card-img-top" alt="' . $judul . '" />';
    }

    $tagsBlock = $tagBadges !== ''
        ? '<div class="mb-2 d-flex justify-content-center">' . $tagBadges . '</div>'
        : '';

    return '<div class="col">'
        . '<div class="card h-100 shadow-sm">'
        . $imgHtml
        . '<div class="card-body">'
        . $tagsBlock
        . '<h5 class="card-title">' . $judul . '</h5>'
        . '<p class="card-text">' . $isi . '</p>'
        . '</div>'
        . '<div class="card-footer">'
        . '<small class="text-body-secondary">' . $tanggal . '</small>'
        . '</div>'
        . '</div>'
        . '</div>';
}
