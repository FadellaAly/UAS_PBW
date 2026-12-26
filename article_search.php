<?php
/**
 * Endpoint AJAX halaman admin untuk pencarian, filter tag, dan pagination tabel artikel.
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode([
        'status' => false,
        'total' => 0,
        'page' => 1,
        'html' => '<div class="alert alert-warning mb-0">Sesi login berakhir. Silakan login kembali.</div>',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once 'koneksi.php';
require_once 'tag_helper.php';

$keyword = trim((string) ($_POST['keyword'] ?? $_GET['keyword'] ?? ''));
$filterTag = trim((string) ($_POST['tag'] ?? $_GET['tag'] ?? ''));
$hlm = (int) ($_POST['hlm'] ?? $_GET['hlm'] ?? 1);
if ($hlm < 1) {
    $hlm = 1;
}
$limit = 5;
$tagColExists = has_tag_column($conn);

// Ambil artikel yang cocok dengan kata kunci (prepared statement)
$rows = [];
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    if ($tagColExists) {
        $stmt = $conn->prepare(
            "SELECT * FROM `article`
             WHERE `judul` LIKE ? OR `isi` LIKE ? OR `tanggal` LIKE ? OR `username` LIKE ? OR `tag` LIKE ?
             ORDER BY `tanggal` DESC, `id` DESC"
        );
        $stmt->bind_param('sssss', $like, $like, $like, $like, $like);
    } else {
        $stmt = $conn->prepare(
            "SELECT * FROM `article`
             WHERE `judul` LIKE ? OR `isi` LIKE ? OR `tanggal` LIKE ? OR `username` LIKE ?
             ORDER BY `tanggal` DESC, `id` DESC"
        );
        $stmt->bind_param('ssss', $like, $like, $like, $like);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM `article` ORDER BY `tanggal` DESC, `id` DESC");
    $stmt = null;
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Filter tag secara presisi per token koma (mis. "hobi" tidak cocok dengan "hobiku")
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

$totalRecords = count($rows);
$totalPages = max(1, (int) ceil($totalRecords / $limit));
if ($hlm > $totalPages) {
    $hlm = $totalPages;
}

$offset = ($hlm - 1) * $limit;
$pageRows = array_slice($rows, $offset, $limit);

ob_start();
?>
<table class="table table-hover align-middle mb-0">
  <thead class="table-primary">
    <tr>
      <th style="width: 45px;">No</th>
      <th style="width: 24%;">Judul</th>
      <th style="width: 30%;">Isi</th>
      <th style="width: 16%;">Tag</th>
      <th style="width: 12%;">Gambar</th>
      <th style="width: 110px;">Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($pageRows)): ?>
      <tr>
        <td colspan="6" class="text-center py-4 text-body-secondary">
          <i class="bi bi-inbox fs-4 d-block mb-1"></i>
          Tidak ada jurnal yang sesuai dengan pencarian / filter tag.
        </td>
      </tr>
    <?php else: ?>
      <?php $no = $offset + 1; ?>
      <?php foreach ($pageRows as $row): ?>
        <?php
        $id = (int) $row['id'];
        $judulRaw = (string) ($row['judul'] ?? '');
        $isiRaw = (string) ($row['isi'] ?? '');
        $tagRaw = (string) ($row['tag'] ?? '');
        $tanggalRaw = (string) ($row['tanggal'] ?? '');
        $usernameRaw = (string) ($row['username'] ?? '');
        $gambarRaw = basename((string) ($row['gambar'] ?? ''));

        $judulSafe = htmlspecialchars($judulRaw, ENT_QUOTES, 'UTF-8');
        $isiPreviewRaw = mb_strlen($isiRaw) > 140 ? mb_substr($isiRaw, 0, 140) . '...' : $isiRaw;
        $isiPreview = nl2br(htmlspecialchars($isiPreviewRaw, ENT_QUOTES, 'UTF-8'));
        $tanggalSafe = htmlspecialchars($tanggalRaw, ENT_QUOTES, 'UTF-8');
        $usernameSafe = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');
        $tagSafeAttr = htmlspecialchars($tagRaw, ENT_QUOTES, 'UTF-8');
        $isiSafeAttr = htmlspecialchars($isiRaw, ENT_QUOTES, 'UTF-8');
        $gambarSafe = htmlspecialchars($gambarRaw, ENT_QUOTES, 'UTF-8');
        ?>
        <tr>
          <td><?= $no++ ?></td>
          <td>
            <div class="fw-semibold"><?= $judulSafe ?></div>
            <div class="small text-body-secondary mt-1">
              <i class="bi bi-clock me-1"></i><?= $tanggalSafe ?><br />
              <i class="bi bi-person me-1"></i><?= $usernameSafe ?>
            </div>
          </td>
          <td class="small"><?= $isiPreview ?></td>
          <td><?= render_tag_badges($row['tag'] ?? null, true, true) ?></td>
          <td>
            <?php if ($gambarRaw !== '' && file_exists('img/' . $gambarRaw)): ?>
              <img
                src="img/<?= $gambarSafe ?>"
                class="img-thumbnail"
                alt="<?= $judulSafe ?>"
                style="max-width: 96px; max-height: 72px; object-fit: cover;"
              />
            <?php else: ?>
              <span class="text-body-secondary small">-</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="d-flex gap-1">
              <button
                type="button"
                class="btn btn-sm btn-success rounded-circle btn-edit-article"
                title="Edit"
                data-bs-toggle="modal"
                data-bs-target="#modalEdit"
                data-id="<?= $id ?>"
                data-judul="<?= $judulSafe ?>"
                data-isi="<?= $isiSafeAttr ?>"
                data-tag="<?= $tagSafeAttr ?>"
                data-gambar="<?= $gambarSafe ?>"
              >
                <i class="bi bi-pencil"></i>
              </button>
              <button
                type="button"
                class="btn btn-sm btn-danger rounded-circle btn-delete-article"
                title="Hapus"
                data-bs-toggle="modal"
                data-bs-target="#modalHapus"
                data-id="<?= $id ?>"
                data-judul="<?= $judulSafe ?>"
                data-gambar="<?= $gambarSafe ?>"
              >
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>

<?php if ($totalPages > 1): ?>
  <nav class="mt-3 d-flex justify-content-end" aria-label="Navigasi halaman artikel">
    <ul class="pagination pagination-sm mb-0">
      <li class="page-item <?= $hlm <= 1 ? 'disabled' : '' ?>">
        <a class="page-link halaman" href="#" data-page="1">First</a>
      </li>
      <li class="page-item <?= $hlm <= 1 ? 'disabled' : '' ?>">
        <a class="page-link halaman" href="#" data-page="<?= max(1, $hlm - 1) ?>">&laquo;</a>
      </li>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i === $hlm ? 'active' : '' ?>">
          <a class="page-link halaman" href="#" data-page="<?= $i ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $hlm >= $totalPages ? 'disabled' : '' ?>">
        <a class="page-link halaman" href="#" data-page="<?= min($totalPages, $hlm + 1) ?>">&raquo;</a>
      </li>
      <li class="page-item <?= $hlm >= $totalPages ? 'disabled' : '' ?>">
        <a class="page-link halaman" href="#" data-page="<?= $totalPages ?>">Last</a>
      </li>
    </ul>
  </nav>
<?php endif; ?>
<?php
$html = ob_get_clean();

echo json_encode([
    'status' => true,
    'total' => $totalRecords,
    'page' => $hlm,
    'html' => $html,
], JSON_UNESCAPED_UNICODE);
