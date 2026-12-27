<?php
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once 'upload_foto.php';
require_once 'tag_helper.php';
require_once 'ai_tag_generator.php';

$tagColExists = has_tag_column($conn);
$aiConfigured = function_exists('is_gemini_configured') && is_gemini_configured();

// Proses SIMPAN (Tambah / Edit Jurnal)
if (isset($_POST['simpan'])) {
    $judul = trim((string) ($_POST['judul'] ?? ''));
    $isi = trim((string) ($_POST['isi'] ?? ''));
    $tagInput = trim((string) ($_POST['tag'] ?? ''));
    $autoTag = isset($_POST['auto_tag']) && $_POST['auto_tag'] === '1';
    $tanggal = date('Y-m-d H:i:s');
    $username = $_SESSION['username'];
    $gambar = '';
    $namaGambar = $_FILES['gambar']['name'] ?? '';
    $uploadError = null;

    if ($judul === '' || $isi === '') {
        $_SESSION['flash_article'] = [
            'type' => 'danger',
            'message' => 'Judul dan isi jurnal tidak boleh kosong.',
        ];
        header('Location: admin.php?page=article');
        exit;
    }

    // Upload gambar jika ada file baru yang dipilih
    if ($namaGambar !== '') {
        $cekUpload = upload_foto($_FILES['gambar']);
        if ($cekUpload['status']) {
            $gambar = $cekUpload['message'];
        } else {
            $uploadError = $cekUpload['message'];
            $_SESSION['flash_article'] = [
                'type' => 'danger',
                'message' => 'Upload gambar gagal: ' . $uploadError,
            ];
            header('Location: admin.php?page=article');
            exit;
        }
    }

    // Tentukan tag yang akan disimpan:
    // 1. Jika user mencentang buat ulang AI atau mengosongkan input tag -> panggil Gemini AI
    // 2. Jika user mengisi tag manual -> normalkan dan pakai tag manual (fallback)
    $finalTag = null;
    $tagInfoMsg = '';
    $flashType = 'success';

    if ($tagColExists) {
        if ($tagInput !== '' && !$autoTag) {
            $finalTag = normalize_tags($tagInput);
            if ($finalTag !== null) {
                $tagInfoMsg = ' Tag manual disimpan: ' . $finalTag . '.';
            }
        } else {
            $aiResult = generate_journal_tags($judul, $isi);
            if ($aiResult['status'] && $aiResult['tags'] !== null) {
                $finalTag = $aiResult['tags'];
                $tagInfoMsg = ' Tag otomatis AI disimpan: ' . $finalTag . '.';
            } else {
                // Jika AI gagal saat edit dan ada input tag manual sebelumnya, pertahankan
                if ($tagInput !== '') {
                    $finalTag = normalize_tags($tagInput);
                }
                $flashType = 'warning';
                $tagInfoMsg = ' Auto-tag AI belum berhasil (' . ($aiResult['error'] ?? 'gagal') . '). Anda dapat mengedit tag secara manual.';
            }
        }
    } else {
        $flashType = 'warning';
        $tagInfoMsg = ' Kolom tag belum ada di database. Jalankan migration_add_tag.sql terlebih dahulu.';
    }

    if (isset($_POST['id']) && trim((string) $_POST['id']) !== '') {
        // UPDATE data artikel
        $id = (int) $_POST['id'];
        $gambarLama = basename((string) ($_POST['gambar_lama'] ?? ''));

        if ($namaGambar === '') {
            $gambar = $gambarLama;
        } elseif ($gambarLama !== '' && file_exists('img/' . $gambarLama)) {
            @unlink('img/' . $gambarLama);
        }

        if ($tagColExists) {
            $stmt = $conn->prepare("UPDATE `article` SET `judul` = ?, `isi` = ?, `gambar` = ?, `tag` = ?, `tanggal` = ?, `username` = ? WHERE `id` = ?");
            $stmt->bind_param('ssssssi', $judul, $isi, $gambar, $finalTag, $tanggal, $username, $id);
        } else {
            $stmt = $conn->prepare("UPDATE `article` SET `judul` = ?, `isi` = ?, `gambar` = ?, `tanggal` = ?, `username` = ? WHERE `id` = ?");
            $stmt->bind_param('sssssi', $judul, $isi, $gambar, $tanggal, $username, $id);
        }

        $simpan = $stmt->execute();
        $stmt->close();

        $_SESSION['flash_article'] = [
            'type' => $simpan ? $flashType : 'danger',
            'message' => $simpan
                ? 'Perubahan jurnal berhasil disimpan.' . $tagInfoMsg
                : 'Gagal memperbarui jurnal.',
        ];
    } else {
        // INSERT artikel baru
        if ($tagColExists) {
            $stmt = $conn->prepare("INSERT INTO `article` (`judul`, `isi`, `gambar`, `tag`, `tanggal`, `username`) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssss', $judul, $isi, $gambar, $finalTag, $tanggal, $username);
        } else {
            $stmt = $conn->prepare("INSERT INTO `article` (`judul`, `isi`, `gambar`, `tanggal`, `username`) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', $judul, $isi, $gambar, $tanggal, $username);
        }

        $simpan = $stmt->execute();
        $stmt->close();

        $_SESSION['flash_article'] = [
            'type' => $simpan ? $flashType : 'danger',
            'message' => $simpan
                ? 'Jurnal baru berhasil disimpan.' . $tagInfoMsg
                : 'Gagal menyimpan jurnal baru.',
        ];
    }

    header('Location: admin.php?page=article');
    exit;
}

// Proses HAPUS artikel
if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $gambar = basename((string) ($_POST['gambar'] ?? ''));

    if ($id > 0) {
        if ($gambar !== '' && file_exists('img/' . $gambar)) {
            @unlink('img/' . $gambar);
        }

        $stmt = $conn->prepare("DELETE FROM `article` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        $hapus = $stmt->execute();
        $stmt->close();

        $_SESSION['flash_article'] = [
            'type' => $hapus ? 'success' : 'danger',
            'message' => $hapus ? 'Jurnal berhasil dihapus.' : 'Gagal menghapus jurnal.',
        ];
    }

    header('Location: admin.php?page=article');
    exit;
}

$flash = $_SESSION['flash_article'] ?? null;
unset($_SESSION['flash_article']);
$allTags = get_all_tags($conn);
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if (!$tagColExists): ?>
  <div class="alert alert-warning" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    Kolom <code>tag</code> belum ditemukan pada tabel <code>article</code>. Jalankan <code>migration_add_tag.sql</code> di phpMyAdmin agar fitur tag aktif.
  </div>
<?php endif; ?>

<?php if (!$aiConfigured): ?>
  <div class="alert alert-info py-2 small" role="alert">
    <i class="bi bi-info-circle-fill me-1"></i>
    API key Gemini belum diatur di <code>config.php</code>. Saat ini Anda tetap bisa mengisi tag secara manual; setelah API key diisi, tag otomatis AI akan berjalan saat jurnal disimpan atau melalui tombol <strong>Generate Tag AI</strong>.
  </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-center">
      <div class="col-12 col-md-auto">
        <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modalTambah">
          <i class="bi bi-plus-lg me-1"></i>Tambah Article
        </button>
      </div>
      <div class="col-12 col-md">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input
            type="text"
            id="search"
            class="form-control"
            placeholder="Cari judul, isi, penulis, atau tag..."
            autocomplete="off"
          />
        </div>
      </div>
      <div class="col-12 col-md-3">
        <select id="filterTagAdmin" class="form-select" aria-label="Filter tag artikel">
          <option value="">Semua Tag</option>
          <?php foreach ($allTags as $tagItem): ?>
            <option value="<?= htmlspecialchars($tagItem, ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars($tagItem, ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-auto">
        <button type="button" id="resetFilterAdmin" class="btn btn-outline-secondary w-100">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Kontainer hasil tabel AJAX -->
<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span id="adminResultInfo" class="small text-body-secondary">Memuat data jurnal...</span>
      <span id="adminLoading" class="spinner-border spinner-border-sm text-primary d-none" role="status" aria-hidden="true"></span>
    </div>
    <div class="table-responsive" id="article_data"></div>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" action="admin.php?page=article" enctype="multipart/form-data">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalTambahLabel">
            <i class="bi bi-journal-plus me-1"></i>Tambah Article
          </h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="tambah_judul" class="form-label mb-0">Judul</label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-title"
                data-judul="#tambah_judul"
                data-isi="#tambah_isi"
                data-status="#tambah_judul_status"
              >
                <i class="bi bi-stars me-1"></i>Generate Judul AI
              </button>
            </div>
            <input type="text" class="form-control" id="tambah_judul" name="judul" placeholder="Tuliskan judul jurnal atau gunakan Generate Judul AI" required />
            <div id="tambah_judul_status" class="form-text">
              Tulis isi jurnal terlebih dahulu untuk membuat judul otomatis dari AI.
            </div>
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="tambah_isi" class="form-label mb-0">Isi</label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-isi"
                data-judul="#tambah_judul"
                data-isi="#tambah_isi"
                data-status="#tambah_isi_status"
              >
                <i class="bi bi-magic me-1"></i>Lanjutkan Isi AI
              </button>
            </div>
            <textarea class="form-control" id="tambah_isi" name="isi" rows="5" placeholder="Tuliskan beberapa kalimat awal jurnal harian Anda..." required></textarea>
            <div id="tambah_isi_status" class="form-text">
              Tulis beberapa kalimat awal lalu klik <strong>Lanjutkan Isi AI</strong> untuk menambahkan kalimat secara otomatis.
            </div>
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="tambah_tag" class="form-label mb-0">Tag <span class="text-body-secondary small">(opsional / fallback)</span></label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-tag"
                data-judul="#tambah_judul"
                data-isi="#tambah_isi"
                data-tag="#tambah_tag"
                data-status="#tambah_tag_status"
              >
                <i class="bi bi-stars me-1"></i>Generate Tag AI
              </button>
            </div>
            <input
              type="text"
              class="form-control"
              id="tambah_tag"
              name="tag"
              placeholder="Contoh: kuliah, tugas (kosongkan untuk auto-tag AI)"
            />
            <div id="tambah_tag_status" class="form-text">
              Jika dikosongkan, sistem otomatis memanggil Gemini AI saat jurnal disimpan.
            </div>
          </div>
          <div class="mb-1">
            <label for="tambah_gambar" class="form-label">Gambar <span class="text-body-secondary small">(opsional, JPG/PNG/GIF maks. 500KB)</span></label>
            <input type="file" class="form-control" id="tambah_gambar" name="gambar" accept=".jpg,.jpeg,.png,.gif" />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan" class="btn btn-primary">
            <i class="bi bi-save me-1"></i>Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit (dipakai ulang oleh seluruh baris hasil AJAX) -->
<div class="modal fade" id="modalEdit" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" action="admin.php?page=article" enctype="multipart/form-data">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalEditLabel">
            <i class="bi bi-pencil-square me-1"></i>Edit Article
          </h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id" />
          <input type="hidden" name="gambar_lama" id="edit_gambar_lama" />
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="edit_judul" class="form-label mb-0">Judul</label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-title"
                data-judul="#edit_judul"
                data-isi="#edit_isi"
                data-status="#edit_judul_status"
              >
                <i class="bi bi-stars me-1"></i>Generate Judul AI
              </button>
            </div>
            <input type="text" class="form-control" id="edit_judul" name="judul" required />
            <div id="edit_judul_status" class="form-text">
              Buat ulang judul otomatis berdasarkan isi jurnal menggunakan AI.
            </div>
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="edit_isi" class="form-label mb-0">Isi</label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-isi"
                data-judul="#edit_judul"
                data-isi="#edit_isi"
                data-status="#edit_isi_status"
              >
                <i class="bi bi-magic me-1"></i>Lanjutkan Isi AI
              </button>
            </div>
            <textarea class="form-control" id="edit_isi" name="isi" rows="5" required></textarea>
            <div id="edit_isi_status" class="form-text">
              Klik <strong>Lanjutkan Isi AI</strong> untuk menambahkan beberapa kalimat dari tulisan Anda.
            </div>
          </div>
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label for="edit_tag" class="form-label mb-0">Tag</label>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary btn-generate-tag"
                data-judul="#edit_judul"
                data-isi="#edit_isi"
                data-tag="#edit_tag"
                data-status="#edit_tag_status"
              >
                <i class="bi bi-stars me-1"></i>Generate Ulang Tag AI
              </button>
            </div>
            <input type="text" class="form-control" id="edit_tag" name="tag" placeholder="Contoh: kuliah, teknologi" />
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" value="1" id="edit_auto_tag" name="auto_tag" />
              <label class="form-check-label small" for="edit_auto_tag">
                Buat ulang tag otomatis dengan AI saat menyimpan perubahan
              </label>
            </div>
            <div id="edit_tag_status" class="form-text">
              Pisahkan dengan koma. Kosongkan untuk membuat tag otomatis dengan AI.
            </div>
          </div>
          <div class="mb-2">
            <label for="edit_gambar" class="form-label">Ganti Gambar <span class="text-body-secondary small">(opsional)</span></label>
            <input type="file" class="form-control" id="edit_gambar" name="gambar" accept=".jpg,.jpeg,.png,.gif" />
          </div>
          <div id="edit_gambar_preview" class="mt-2"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan" class="btn btn-primary">
            <i class="bi bi-save me-1"></i>Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Hapus (dipakai ulang oleh seluruh baris hasil AJAX) -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-labelledby="modalHapusLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="admin.php?page=article">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalHapusLabel">Konfirmasi Hapus</h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="hapus_id" />
          <input type="hidden" name="gambar" id="hapus_gambar" />
          <p class="mb-0">
            Yakin akan menghapus jurnal <strong id="hapus_judul"></strong>?
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="hapus" class="btn btn-danger">
            <i class="bi bi-trash me-1"></i>Hapus
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  (function () {
    const searchInput = document.getElementById('search');
    const filterTag = document.getElementById('filterTagAdmin');
    const resetBtn = document.getElementById('resetFilterAdmin');
    const articleData = document.getElementById('article_data');
    const resultInfo = document.getElementById('adminResultInfo');
    const loading = document.getElementById('adminLoading');

    let debounceTimer = null;

    function loadArticles(hlm) {
      const page = hlm || 1;
      const keyword = searchInput.value.trim();
      const tag = filterTag.value.trim();

      loading.classList.remove('d-none');

      const body = new URLSearchParams();
      body.append('hlm', String(page));
      body.append('keyword', keyword);
      body.append('tag', tag);

      fetch('article_search.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        },
        body: body.toString(),
      })
        .then(function (res) {
          if (res.status === 401) {
            window.location.href = 'login.php';
            return null;
          }
          if (!res.ok) {
            throw new Error('HTTP ' + res.status);
          }
          return res.json();
        })
        .then(function (data) {
          if (!data) return;
          articleData.innerHTML = data.html || '';
          const total = typeof data.total === 'number' ? data.total : 0;
          let info = 'Menampilkan ' + total + ' jurnal';
          if (tag !== '') {
            info += ' dengan tag "' + tag + '"';
          }
          if (keyword !== '') {
            info += ' untuk kata kunci "' + keyword + '"';
          }
          resultInfo.textContent = info + '.';
        })
        .catch(function () {
          articleData.innerHTML = '<div class="alert alert-danger mb-0">Gagal memuat data artikel. Silakan coba lagi.</div>';
          resultInfo.textContent = 'Terjadi kesalahan.';
        })
        .finally(function () {
          loading.classList.add('d-none');
        });
    }

    // Event listener pencarian (debounce 250ms)
    searchInput.addEventListener('input', function () {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function () {
        loadArticles(1);
      }, 250);
    });

    // Event listener dropdown filter tag
    filterTag.addEventListener('change', function () {
      loadArticles(1);
    });

    // Tombol reset filter
    resetBtn.addEventListener('click', function () {
      searchInput.value = '';
      filterTag.value = '';
      loadArticles(1);
    });

    // Event delegation untuk pagination, klik badge tag, tombol edit, dan tombol hapus
    articleData.addEventListener('click', function (e) {
      const pageBtn = e.target.closest('.halaman');
      if (pageBtn) {
        e.preventDefault();
        const hlm = parseInt(pageBtn.getAttribute('data-page') || '1', 10);
        loadArticles(hlm);
        return;
      }

      const tagBtn = e.target.closest('.tag-badge-btn');
      if (tagBtn) {
        const tag = tagBtn.getAttribute('data-tag') || '';
        filterTag.value = tag;
        loadArticles(1);
        return;
      }

      const editBtn = e.target.closest('.btn-edit-article');
      if (editBtn) {
        document.getElementById('edit_id').value = editBtn.dataset.id || '';
        document.getElementById('edit_judul').value = editBtn.dataset.judul || '';
        document.getElementById('edit_isi').value = editBtn.dataset.isi || '';
        document.getElementById('edit_tag').value = editBtn.dataset.tag || '';
        document.getElementById('edit_gambar_lama').value = editBtn.dataset.gambar || '';
        document.getElementById('edit_auto_tag').checked = false;
        document.getElementById('edit_gambar').value = '';
        document.getElementById('edit_judul_status').textContent = 'Buat ulang judul otomatis berdasarkan isi jurnal menggunakan AI.';
        document.getElementById('edit_judul_status').className = 'form-text';
        document.getElementById('edit_isi_status').textContent = 'Klik Lanjutkan Isi AI untuk menambahkan beberapa kalimat dari tulisan Anda.';
        document.getElementById('edit_isi_status').className = 'form-text';
        document.getElementById('edit_tag_status').textContent = 'Pisahkan dengan koma. Kosongkan untuk membuat tag otomatis dengan AI.';
        document.getElementById('edit_tag_status').className = 'form-text';

        const preview = document.getElementById('edit_gambar_preview');
        if (editBtn.dataset.gambar) {
          preview.innerHTML = '';
          const label = document.createElement('div');
          label.className = 'small text-body-secondary mb-1';
          label.textContent = 'Gambar saat ini:';
          const img = document.createElement('img');
          img.src = 'img/' + editBtn.dataset.gambar;
          img.alt = 'Preview';
          img.className = 'img-thumbnail';
          img.style.maxHeight = '120px';
          preview.appendChild(label);
          preview.appendChild(img);
        } else {
          preview.innerHTML = '';
        }
        return;
      }

      const delBtn = e.target.closest('.btn-delete-article');
      if (delBtn) {
        document.getElementById('hapus_id').value = delBtn.dataset.id || '';
        document.getElementById('hapus_gambar').value = delBtn.dataset.gambar || '';
        document.getElementById('hapus_judul').textContent = delBtn.dataset.judul || '';
      }
    });

    // Tombol "Generate Judul AI" di dalam modal Tambah & Edit
    document.querySelectorAll('.btn-generate-title').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const judulEl = document.querySelector(btn.dataset.judul);
        const isiEl = document.querySelector(btn.dataset.isi);
        const statusEl = document.querySelector(btn.dataset.status);

        const isi = isiEl.value.trim();

        if (isi === '') {
          statusEl.textContent = 'Tulis isi jurnal terlebih dahulu sebelum membuat judul AI.';
          statusEl.className = 'form-text text-danger';
          isiEl.focus();
          return;
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
        statusEl.textContent = 'Meminta rekomendasi judul dari Gemini AI...';
        statusEl.className = 'form-text text-primary';

        const body = new URLSearchParams();
        body.append('mode', 'title');
        body.append('isi', isi);

        fetch('ai_tag_generator.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          },
          body: body.toString(),
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (data.status && data.title) {
              judulEl.value = data.title;
              statusEl.textContent = 'Berhasil: ' + data.message;
              statusEl.className = 'form-text text-success';
            } else {
              statusEl.textContent = data.message || 'Gagal menghasilkan judul otomatis.';
              statusEl.className = 'form-text text-danger';
            }
          })
          .catch(function () {
            statusEl.textContent = 'Terjadi kesalahan saat menghubungi server AI.';
            statusEl.className = 'form-text text-danger';
          })
          .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
          });
      });
    });

    // Tombol "Lanjutkan Isi AI" di dalam modal Tambah & Edit
    document.querySelectorAll('.btn-generate-isi').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const judulEl = document.querySelector(btn.dataset.judul);
        const isiEl = document.querySelector(btn.dataset.isi);
        const statusEl = document.querySelector(btn.dataset.status);

        const judul = judulEl.value.trim();
        const isi = isiEl.value.trim();

        if (isi === '') {
          statusEl.textContent = 'Tulis beberapa kalimat awal terlebih dahulu sebelum melanjutkan dengan AI.';
          statusEl.className = 'form-text text-danger';
          isiEl.focus();
          return;
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
        statusEl.textContent = 'Menyusun kalimat tambahan dengan Gemini AI...';
        statusEl.className = 'form-text text-primary';

        const body = new URLSearchParams();
        body.append('mode', 'continue');
        body.append('judul', judul);
        body.append('isi', isi);

        fetch('ai_tag_generator.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          },
          body: body.toString(),
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (data.status && data.continuation) {
              const currentRaw = isiEl.value;
              const addition = data.continuation.trim();
              const separator = /[\s\n]$/.test(currentRaw) ? '' : ' ';
              isiEl.value = currentRaw + separator + addition;
              isiEl.focus();
              isiEl.setSelectionRange(isiEl.value.length, isiEl.value.length);
              statusEl.textContent = 'Berhasil: ' + data.message;
              statusEl.className = 'form-text text-success';
            } else {
              statusEl.textContent = data.message || 'Gagal melanjutkan isi artikel.';
              statusEl.className = 'form-text text-danger';
            }
          })
          .catch(function () {
            statusEl.textContent = 'Terjadi kesalahan saat menghubungi server AI.';
            statusEl.className = 'form-text text-danger';
          })
          .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
          });
      });
    });

    // Tombol "Generate Tag AI" di dalam modal Tambah & Edit
    document.querySelectorAll('.btn-generate-tag').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const judulEl = document.querySelector(btn.dataset.judul);
        const isiEl = document.querySelector(btn.dataset.isi);
        const tagEl = document.querySelector(btn.dataset.tag);
        const statusEl = document.querySelector(btn.dataset.status);

        const judul = judulEl.value.trim();
        const isi = isiEl.value.trim();

        if (judul === '' && isi === '') {
          statusEl.textContent = 'Isi judul atau isi jurnal terlebih dahulu sebelum memanggil AI.';
          statusEl.className = 'form-text text-danger';
          return;
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';
        statusEl.textContent = 'Meminta rekomendasi tag dari Gemini AI...';
        statusEl.className = 'form-text text-primary';

        const body = new URLSearchParams();
        body.append('mode', 'tag');
        body.append('judul', judul);
        body.append('isi', isi);

        fetch('ai_tag_generator.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          },
          body: body.toString(),
        })
          .then(function (res) {
            return res.json();
          })
          .then(function (data) {
            if (data.status && data.tags) {
              tagEl.value = data.tags;
              if (tagEl.id === 'edit_tag') {
                document.getElementById('edit_auto_tag').checked = false;
              }
              statusEl.textContent = 'Berhasil: ' + data.message;
              statusEl.className = 'form-text text-success';
            } else {
              statusEl.textContent = data.message || 'Gagal menghasilkan tag otomatis.';
              statusEl.className = 'form-text text-danger';
            }
          })
          .catch(function () {
            statusEl.textContent = 'Terjadi kesalahan saat menghubungi server AI.';
            statusEl.className = 'form-text text-danger';
          })
          .finally(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
          });
      });
    });

    // Muat data awal saat halaman dibuka
    loadArticles(1);
  })();
</script>
