<?php
ob_start();
session_start();

require_once 'koneksi.php';

// Wajib login untuk mengakses panel admin
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

// Daftar halaman yang diizinkan (whitelist untuk mencegah LFI)
$allowedPages = ['dashboard', 'article', 'gallery'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

$pageTitles = [
    'dashboard' => 'Dashboard',
    'article' => 'Manajemen Article / Jurnal',
    'gallery' => 'Manajemen Gallery',
];

$activeUsername = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin | My Daily Journal</title>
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
      body {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
      }
      main {
        flex: 1 0 auto;
      }
    </style>
  </head>
  <body>
    <nav class="navbar navbar-expand-md bg-body-tertiary border-bottom sticky-top shadow-sm">
      <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="admin.php">
          <i class="bi bi-journal-bookmark-fill me-1"></i>My Daily Journal
        </a>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#adminNavbar"
          aria-controls="adminNavbar"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNavbar">
          <ul class="navbar-nav ms-auto align-items-md-center gap-md-1">
            <li class="nav-item">
              <a class="nav-link <?= $page === 'dashboard' ? 'active fw-semibold text-primary' : '' ?>" href="admin.php?page=dashboard">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $page === 'article' ? 'active fw-semibold text-primary' : '' ?>" href="admin.php?page=article">
                <i class="bi bi-file-earmark-text me-1"></i>Article
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $page === 'gallery' ? 'active fw-semibold text-primary' : '' ?>" href="admin.php?page=gallery">
                <i class="bi bi-images me-1"></i>Gallery
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="index.php">
                <i class="bi bi-globe me-1"></i>Lihat Web
              </a>
            </li>
            <li class="nav-item ms-md-2">
              <button type="button" id="themeToggle" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Ganti Tema Gelap/Terang" aria-label="Ganti Tema Gelap/Terang">
                <i id="themeIcon" class="bi bi-moon-stars-fill"></i>
              </button>
            </li>
            <li class="nav-item dropdown ms-md-2">
              <a class="nav-link dropdown-toggle fw-semibold" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle me-1"></i><?= $activeUsername ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li>
                  <a class="dropdown-item text-danger" href="logout.php">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                  </a>
                </li>
              </ul>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <main class="container py-4">
      <h2 class="fw-bold mb-3 border-bottom border-primary-subtle pb-2">
        <?= htmlspecialchars($pageTitles[$page] ?? 'Dashboard', ENT_QUOTES, 'UTF-8') ?>
      </h2>
      <?php include $page . '.php'; ?>
    </main>

    <footer class="bg-body-tertiary border-top text-center py-3 mt-4">
      <div class="container small text-body-secondary">
        My Daily Journal &copy; <?= date('Y') ?> &mdash; Panel Admin
      </div>
    </footer>

    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
      crossorigin="anonymous"
    ></script>
    <script>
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
    </script>
  </body>
</html>
<?php ob_end_flush(); ?>
