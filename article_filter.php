<?php
/**
 * Endpoint AJAX halaman publik (index.php) untuk memfilter artikel berdasarkan tag dan kata kunci.
 */

header('Content-Type: application/json; charset=utf-8');

require_once 'koneksi.php';
require_once 'tag_helper.php';

$filterTag = trim((string) ($_GET['tag'] ?? $_POST['tag'] ?? ''));
$keyword = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
$tagColExists = has_tag_column($conn);

$rows = [];
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    if ($tagColExists) {
        $stmt = $conn->prepare(
            "SELECT * FROM `article`
             WHERE `judul` LIKE ? OR `isi` LIKE ? OR `tag` LIKE ?
             ORDER BY `tanggal` DESC, `id` DESC"
        );
        $stmt->bind_param('sss', $like, $like, $like);
    } else {
        $stmt = $conn->prepare(
            "SELECT * FROM `article`
             WHERE `judul` LIKE ? OR `isi` LIKE ?
             ORDER BY `tanggal` DESC, `id` DESC"
        );
        $stmt->bind_param('ss', $like, $like);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM `article` ORDER BY `tanggal` DESC, `id` DESC");
    $stmt = null;
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        if ($filterTag !== '' && $tagColExists) {
            if (!article_has_tag($row['tag'] ?? null, $filterTag)) {
                continue;
            }
        }
        $rows[] = $row;
    }
}

if ($stmt instanceof mysqli_stmt) {
    $stmt->close();
}

$html = '';
if (empty($rows)) {
    $html = '<div class="col-12">'
        . '<div class="alert alert-light border text-center py-5 mb-0">'
        . '<i class="bi bi-journal-x fs-1 text-body-secondary d-block mb-2"></i>'
        . '<div class="fw-semibold">Belum ada jurnal yang cocok.</div>'
        . '<div class="small text-body-secondary mt-1">Coba pilih tag lain atau hapus filter pencarian.</div>'
        . '</div>'
        . '</div>';
} else {
    foreach ($rows as $row) {
        $html .= render_public_article_card($row);
    }
}

echo json_encode([
    'status' => true,
    'tag' => $filterTag,
    'q' => $keyword,
    'count' => count($rows),
    'html' => $html,
], JSON_UNESCAPED_UNICODE);
