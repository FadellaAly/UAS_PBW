<?php
session_start();
require_once 'koneksi.php';
require_once 'tag_helper.php';

$allTags = get_all_tags($conn);

// Muat daftar artikel awal (untuk tampilan sebelum interaksi AJAX)
$articles = [];
$resArticles = $conn->query("SELECT * FROM `article` ORDER BY `tanggal` DESC, `id` DESC");
if ($resArticles) {
    while ($row = $resArticles->fetch_assoc()) {
        $articles[] = $row;
    }
}

// Muat daftar galeri jika tabel tersedia
$galleries = [];
$checkGallery = $conn->query("SHOW TABLES LIKE 'gallery'");
if ($checkGallery && $checkGallery->num_rows > 0) {
    $resGallery = $conn->query("SELECT * FROM `gallery` ORDER BY `tanggal` DESC, `id` DESC");
    if ($resGallery) {
        while ($row = $resGallery->fetch_assoc()) {
            $imgName = basename((string) ($row['gambar'] ?? ''));
            if ($imgName !== '' && file_exists('img/' . $imgName)) {
                $galleries[] = $row;
            }
        }
    }
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Daily Journal</title>
    <link rel="icon" href="aku dan kimo.jpeg" />
    <script>
      (function () {
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', savedTheme);
      })();
    </script>
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
    />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
      crossorigin="anonymous"
    />
    <style>
      html {
        scroll-behavior: smooth;
      }
      .profile-img {
        width: 120px;
        height: 120px;
        object-fit: cover;
      }
      .profile-avatar-placeholder {
        width: 120px;
        height: 120px;
      }
      .profile-name {
        min-height: 2.8rem;
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1.25;
      }
      .profile-info-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
      }
      .profile-info-item {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        text-align: left;
      }
      .profile-info-icon {
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        border-radius: 0.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
      }
      .profile-info-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        line-height: 1.2;
      }
      .profile-info-value {
        font-size: 0.875rem;
        line-height: 1.35;
      }
      .schedule-card {
        border: 2px solid transparent;
        border-radius: 1rem;
        overflow: hidden;
        cursor: pointer;
        transition:
          transform 0.22s ease,
          box-shadow 0.22s ease,
          border-color 0.22s ease;
      }
      .schedule-card:hover,
      .schedule-card:focus-within {
        transform: translateY(-6px) scale(1.02);
        border-color: var(--schedule-accent, var(--bs-primary));
        box-shadow: 0 0.8rem 1.6rem rgba(13, 110, 253, 0.18),
          0 0 0 0.2rem color-mix(in srgb, var(--schedule-accent, #0d6efd) 25%, transparent) !important;
      }
      .schedule-card:hover .card-header,
      .schedule-card:focus-within .card-header {
        filter: brightness(1.08);
      }
      .schedule-card:hover .list-group-item,
      .schedule-card:focus-within .list-group-item {
        background-color: color-mix(in srgb, var(--schedule-accent, #0d6efd) 8%, var(--bs-card-bg));
      }
      .schedule-card .list-group-item {
        transition: background-color 0.22s ease;
      }
      .schedule-card .card-header {
        transition: filter 0.22s ease;
      }
      .profile-card {
        border: 1px solid var(--bs-border-color-translucent);
        border-top: 4px solid var(--bs-primary);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
      }
      .profile-card:hover {
        transform: translateY(-6px);
        border-color: var(--bs-primary-border-subtle);
        border-top-color: var(--bs-primary);
        box-shadow: 0 0.85rem 1.6rem rgba(13, 110, 253, 0.16) !important;
      }
      .tag-badge-btn {
        cursor: pointer;
        transition: transform 0.15s ease, opacity 0.15s ease;
      }
      .tag-badge-btn:hover {
        transform: translateY(-1px);
        opacity: 0.9;
      }
      .carousel-item img {
        max-height: 460px;
        object-fit: cover;
      }
    </style>
  </head>
  <body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-body-tertiary sticky-top border-bottom shadow-sm">
      <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="#hero">
          <i class="bi bi-journal-bookmark-fill me-1"></i>My Daily Journal
        </a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#mainNavbar"
          aria-controls="mainNavbar"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
            <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="#article">Article</a></li>
            <li class="nav-item"><a class="nav-link" href="#gallery">Gallery</a></li>
            <li class="nav-item"><a class="nav-link" href="#schedule">Schedule</a></li>
            <li class="nav-item"><a class="nav-link" href="#profile">Profile</a></li>
            <li class="nav-item ms-lg-2">
              <?php if (isset($_SESSION['username'])): ?>
                <a class="btn btn-sm btn-primary rounded-pill px-3" href="admin.php">
                  <i class="bi bi-speedometer2 me-1"></i>Admin
                </a>
              <?php else: ?>
                <a class="btn btn-sm btn-primary rounded-pill px-3" href="login.php">
                  <i class="bi bi-box-arrow-in-right me-1"></i>Login
                </a>
              <?php endif; ?>
            </li>
            <li class="nav-item ms-lg-1">
              <button type="button" id="themeToggle" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Ganti Tema Gelap/Terang" aria-label="Ganti Tema Gelap/Terang">
                <i id="themeIcon" class="bi bi-moon-stars-fill"></i>
              </button>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Hero -->
    <section id="hero" class="py-5 bg-primary-subtle">
      <div class="container">
        <div class="row align-items-center g-4">
          <div class="col-md-7 text-center text-md-start">
            <span class="badge rounded-pill text-bg-primary mb-2">
              <i class="bi bi-stars me-1"></i>Dilengkapi Auto-Tagging AI
            </span>
            <h1 class="fw-bold display-5">Create Memories, Save Memories, Everyday</h1>
            <p class="lead text-body-secondary mb-3">
              Mencatat semua kegiatan sehari-hari yang ada tanpa terkecuali, lengkap dengan label tag otomatis agar mudah dicari dan difilter.
            </p>
            <div class="small fw-semibold text-primary">
              <span id="liveTanggal"></span> &bull; <span id="liveJam"></span>
            </div>
          </div>
          <div class="col-md-5 text-center">
            <div class="p-4 bg-body rounded-4 shadow-sm border">
              <i class="bi bi-journal-richtext display-1 text-primary"></i>
              <div class="mt-2 fw-semibold">Catatan Harian Terorganisir</div>
              <div class="small text-body-secondary">Filter jurnal instan per tag tanpa reload halaman.</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Article -->
    <section id="article" class="py-5">
      <div class="container">
        <h2 class="fw-bold text-center mb-4">Article</h2>

        <!-- Kontrol Filter Tag & Pencarian (AJAX) -->
        <div class="card border-0 shadow-sm mb-4 bg-body-tertiary">
          <div class="card-body">
            <div class="row g-2 align-items-center">
              <div class="col-12 col-md-4">
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-funnel-fill"></i></span>
                  <select id="filterTagPublic" class="form-select" aria-label="Filter artikel berdasarkan tag">
                    <option value="">Semua Tag</option>
                    <?php foreach ($allTags as $tagItem): ?>
                      <option value="<?= htmlspecialchars($tagItem, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($tagItem, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="col-12 col-md">
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-search"></i></span>
                  <input
                    type="text"
                    id="searchPublic"
                    class="form-control"
                    placeholder="Cari judul atau isi jurnal..."
                    autocomplete="off"
                  />
                </div>
              </div>
              <div class="col-12 col-md-auto">
                <button type="button" id="resetFilterPublic" class="btn btn-outline-secondary w-100">
                  <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </button>
              </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
              <small id="publicResultInfo" class="text-body-secondary">
                Menampilkan <?= count($articles) ?> artikel.
              </small>
              <span id="publicLoading" class="spinner-border spinner-border-sm text-primary d-none" role="status" aria-hidden="true"></span>
            </div>
          </div>
        </div>

        <!-- Grid Kartu Artikel -->
        <div id="publicArticleList" class="row row-cols-1 row-cols-md-3 g-4 justify-content-center">
          <?php if (empty($articles)): ?>
            <div class="col-12">
              <div class="alert alert-light border text-center py-5 mb-0">
                <i class="bi bi-journal-x fs-1 text-body-secondary d-block mb-2"></i>
                <div class="fw-semibold">Belum ada jurnal yang tersimpan.</div>
              </div>
            </div>
          <?php else: ?>
            <?php foreach ($articles as $row): ?>
              <?= render_public_article_card($row) ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Gallery -->
    <section id="gallery" class="py-5 bg-primary-subtle">
      <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mb-4">
          <h2 class="fw-bold mb-0 <?= isset($_SESSION['username']) ? '' : 'w-100 text-center' ?>">Gallery</h2>
          <?php if (isset($_SESSION['username'])): ?>
            <a href="admin.php?page=gallery" class="btn btn-primary rounded-pill px-4">
              <i class="bi bi-cloud-arrow-up-fill me-1"></i>Upload Foto
            </a>
          <?php endif; ?>
        </div>
        <?php if (!empty($galleries)): ?>
          <div id="galleryCarousel" class="carousel slide shadow rounded-4 overflow-hidden" data-bs-ride="carousel">
            <div class="carousel-inner">
              <?php foreach ($galleries as $idx => $gRow): ?>
                <?php $gImg = htmlspecialchars(basename((string) $gRow['gambar']), ENT_QUOTES, 'UTF-8'); ?>
                <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                  <img src="img/<?= $gImg ?>" class="d-block w-100" alt="Foto Galeri <?= $idx + 1 ?>" />
                </div>
              <?php endforeach; ?>
            </div>
            <?php if (count($galleries) > 1): ?>
              <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
              </button>
              <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
              </button>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body text-body-secondary">
              <i class="bi bi-images fs-1 d-block mb-2"></i>
              Belum ada foto pada galeri.
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Schedule -->
    <section id="schedule" class="py-5">
      <div class="container">
        <?php include 'schedule.php'; ?>
      </div>
    </section>

    <!-- Profile -->
    <section id="profile" class="py-5 bg-primary-subtle">
      <div class="container">
        <?php include 'profile.php'; ?>
      </div>
    </section>

    <!-- Footer -->
    <footer class="text-center py-4 border-top">
      <div class="container">
        <div class="mb-2">
          <a href="#" class="text-body-secondary mx-2 fs-5" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" class="text-body-secondary mx-2 fs-5" aria-label="GitHub"><i class="bi bi-github"></i></a>
          <a href="#" class="text-body-secondary mx-2 fs-5" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        </div>
        <div class="small text-body-secondary">
          My Daily Journal &copy; <?= date('Y') ?> &mdash; Proyek Akhir PBW
        </div>
      </div>
    </footer>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
      crossorigin="anonymous"
    ></script>
    <script>
      // Toggle Dark / Light Mode
      (function () {
        const html = document.documentElement;
        const btn = document.getElementById('themeToggle');
        const icon = document.getElementById('themeIcon');

        function applyThemeIcon(theme) {
          if (theme === 'dark') {
            icon.className = 'bi bi-sun-fill';
            btn.title = 'Mode Terang';
          } else {
            icon.className = 'bi bi-moon-stars-fill';
            btn.title = 'Mode Gelap';
          }
        }

        applyThemeIcon(html.getAttribute('data-bs-theme') || 'light');

        btn.addEventListener('click', function () {
          const nextTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
          html.setAttribute('data-bs-theme', nextTheme);
          localStorage.setItem('theme', nextTheme);
          applyThemeIcon(nextTheme);
        });
      })();

      // Jam real-time
      (function () {
        const elTgl = document.getElementById('liveTanggal');
        const elJam = document.getElementById('liveJam');
        function updateClock() {
          const now = new Date();
          elTgl.textContent = now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
          });
          elJam.textContent = now.toLocaleTimeString('id-ID');
        }
        updateClock();
        setInterval(updateClock, 1000);
      })();

      // Filter Artikel dengan AJAX
      (function () {
        const tagSelect = document.getElementById('filterTagPublic');
        const searchInput = document.getElementById('searchPublic');
        const resetBtn = document.getElementById('resetFilterPublic');
        const listContainer = document.getElementById('publicArticleList');
        const infoEl = document.getElementById('publicResultInfo');
        const loadingEl = document.getElementById('publicLoading');

        let debounceTimer = null;

        function fetchFilteredArticles() {
          const tag = tagSelect.value.trim();
          const q = searchInput.value.trim();
          const params = new URLSearchParams();
          if (tag !== '') params.append('tag', tag);
          if (q !== '') params.append('q', q);

          loadingEl.classList.remove('d-none');

          fetch('article_filter.php?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
          })
            .then(function (res) {
              if (!res.ok) throw new Error('HTTP ' + res.status);
              return res.json();
            })
            .then(function (data) {
              listContainer.innerHTML = data.html || '';
              const count = typeof data.count === 'number' ? data.count : 0;
              let text = 'Menampilkan ' + count + ' artikel';
              if (tag !== '') text += ' dengan tag "' + tag + '"';
              if (q !== '') text += ' untuk kata kunci "' + q + '"';
              infoEl.textContent = text + '.';
            })
            .catch(function () {
              listContainer.innerHTML =
                '<div class="col-12"><div class="alert alert-danger mb-0">Gagal memuat artikel. Silakan coba lagi.</div></div>';
              infoEl.textContent = 'Gagal memuat data.';
            })
            .finally(function () {
              loadingEl.classList.add('d-none');
            });
        }

        tagSelect.addEventListener('change', fetchFilteredArticles);

        searchInput.addEventListener('input', function () {
          clearTimeout(debounceTimer);
          debounceTimer = setTimeout(fetchFilteredArticles, 250);
        });

        resetBtn.addEventListener('click', function () {
          tagSelect.value = '';
          searchInput.value = '';
          fetchFilteredArticles();
        });

        // Klik langsung badge tag pada kartu artikel
        listContainer.addEventListener('click', function (e) {
          const badgeBtn = e.target.closest('.tag-badge-btn');
          if (!badgeBtn) return;
          const clickedTag = badgeBtn.getAttribute('data-tag') || '';
          tagSelect.value = clickedTag;
          fetchFilteredArticles();
        });
      })();
    </script>
  </body>
</html>
