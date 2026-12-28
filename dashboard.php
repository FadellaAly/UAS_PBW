<?php
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once 'tag_helper.php';
if (file_exists('config.php')) {
    require_once 'config.php';
} elseif (file_exists('config.example.php')) {
    require_once 'config.example.php';
}

// Hitung jumlah artikel
$jumlahArticle = 0;
$resArticle = $conn->query("SELECT COUNT(*) AS total FROM `article`");
if ($resArticle && ($row = $resArticle->fetch_assoc())) {
    $jumlahArticle = (int) $row['total'];
}

// Hitung jumlah galeri (aman jika tabel belum dibuat)
$jumlahGallery = 0;
$resCheckGallery = $conn->query("SHOW TABLES LIKE 'gallery'");
if ($resCheckGallery && $resCheckGallery->num_rows > 0) {
    $resGallery = $conn->query("SELECT COUNT(*) AS total FROM `gallery`");
    if ($resGallery && ($row = $resGallery->fetch_assoc())) {
        $jumlahGallery = (int) $row['total'];
    }
}

$allTags = get_all_tags($conn);
$jumlahTag = count($allTags);
$aiReady = function_exists('is_gemini_configured') && is_gemini_configured();
?>
<div class="row g-4 pt-2 justify-content-center">
  <div class="col-12 col-sm-6 col-lg-4">
    <a href="admin.php?page=article" class="text-decoration-none">
      <div class="card border-0 shadow-sm h-100 bg-primary-subtle">
        <div class="card-body d-flex justify-content-between align-items-center p-4">
          <div>
            <h5 class="card-title text-primary-emphasis mb-1">
              <i class="bi bi-newspaper me-2"></i>Article
            </h5>
            <p class="small text-body-secondary mb-0">Kelola jurnal &amp; tag otomatis</p>
          </div>
          <span class="badge rounded-pill text-bg-primary fs-3 px-3 py-2"><?= $jumlahArticle ?></span>
        </div>
      </div>
    </a>
  </div>

  <div class="col-12 col-sm-6 col-lg-4">
    <div class="card border-0 shadow-sm h-100 bg-success-subtle">
      <div class="card-body d-flex justify-content-between align-items-center p-4">
        <div>
          <h5 class="card-title text-success-emphasis mb-1">
            <i class="bi bi-tags-fill me-2"></i>Tag Unik
          </h5>
          <p class="small text-body-secondary mb-0">Label aktif di semua jurnal</p>
        </div>
        <span class="badge rounded-pill text-bg-success fs-3 px-3 py-2"><?= $jumlahTag ?></span>
      </div>
    </div>
  </div>

  <div class="col-12 col-sm-6 col-lg-4">
    <a href="admin.php?page=gallery" class="text-decoration-none">
      <div class="card border-0 shadow-sm h-100 bg-info-subtle">
        <div class="card-body d-flex justify-content-between align-items-center p-4">
          <div>
            <h5 class="card-title text-info-emphasis mb-1">
              <i class="bi bi-images me-2"></i>Gallery
            </h5>
            <p class="small text-body-secondary mb-0">Kelola &amp; upload foto galeri</p>
          </div>
          <span class="badge rounded-pill text-bg-info fs-3 px-3 py-2"><?= $jumlahGallery ?></span>
        </div>
      </div>
    </a>
  </div>
</div>

<div class="card border-0 shadow-sm mt-4">
  <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <h6 class="fw-bold mb-1">
        <i class="bi bi-stars text-primary me-1"></i>Status Auto-Tagging Gemini AI
      </h6>
      <?php if ($aiReady): ?>
        <p class="mb-0 small text-success">
          <i class="bi bi-check-circle-fill me-1"></i>API key Gemini sudah dikonfigurasi di <code>config.php</code> (model: <code><?= htmlspecialchars(defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-3.5-flash-lite', ENT_QUOTES, 'UTF-8') ?></code>).
        </p>
      <?php else: ?>
        <p class="mb-0 small text-warning-emphasis">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>API key Gemini belum diisi di <code>config.php</code>. Jurnal tetap bisa disimpan dengan input tag manual.
        </p>
      <?php endif; ?>
    </div>
    <a href="admin.php?page=article" class="btn btn-primary rounded-pill px-4">
      <i class="bi bi-plus-circle me-1"></i>Kelola Jurnal
    </a>
  </div>
</div>
