<?php
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once 'upload_foto.php';

// Cek ketersediaan tabel `gallery`
$galleryTableExists = false;
$resCheckGallery = $conn->query("SHOW TABLES LIKE 'gallery'");
if ($resCheckGallery && $resCheckGallery->num_rows > 0) {
    $galleryTableExists = true;
}

// Helper pesan error upload PHP
function gallery_upload_error_message(int $errorCode): string
{
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'Ukuran file melebihi batas upload server (maks. 500KB).';
        case UPLOAD_ERR_PARTIAL:
            return 'File hanya terupload sebagian. Silakan coba lagi.';
        case UPLOAD_ERR_NO_FILE:
            return 'Silakan pilih file foto terlebih dahulu.';
        default:
            return 'Terjadi kesalahan saat mengupload file (kode: ' . $errorCode . ').';
    }
}

// Proses SIMPAN (Upload Foto Baru / Ganti Foto)
if (isset($_POST['simpan_gallery'])) {
    if (!$galleryTableExists) {
        $_SESSION['flash_gallery'] = [
            'type' => 'danger',
            'message' => 'Tabel gallery belum ditemukan di database. Import database.sql terlebih dahulu.',
        ];
        header('Location: admin.php?page=gallery');
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $username = $_SESSION['username'];
    $tanggal = date('Y-m-d H:i:s');

    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $errCode = isset($_FILES['gambar']['error']) ? (int) $_FILES['gambar']['error'] : UPLOAD_ERR_NO_FILE;
        $_SESSION['flash_gallery'] = [
            'type' => 'danger',
            'message' => gallery_upload_error_message($errCode),
        ];
        header('Location: admin.php?page=gallery');
        exit;
    }

    $cekUpload = upload_foto($_FILES['gambar']);
    if (!$cekUpload['status']) {
        $_SESSION['flash_gallery'] = [
            'type' => 'danger',
            'message' => 'Upload foto gagal: ' . $cekUpload['message'],
        ];
        header('Location: admin.php?page=gallery');
        exit;
    }

    $gambarBaru = basename((string) $cekUpload['message']);

    if ($id > 0) {
        // GANTI FOTO: ambil nama file lama dari database agar aman
        $gambarLama = '';
        $stmtSelect = $conn->prepare("SELECT `gambar` FROM `gallery` WHERE `id` = ?");
        $stmtSelect->bind_param('i', $id);
        $stmtSelect->execute();
        $resSelect = $stmtSelect->get_result();
        $rowLama = $resSelect ? $resSelect->fetch_assoc() : null;
        $stmtSelect->close();

        if (!$rowLama) {
            if ($gambarBaru !== '' && is_file('img/' . $gambarBaru)) {
                @unlink('img/' . $gambarBaru);
            }
            $_SESSION['flash_gallery'] = [
                'type' => 'danger',
                'message' => 'Data foto galeri tidak ditemukan.',
            ];
            header('Location: admin.php?page=gallery');
            exit;
        }

        $gambarLama = basename((string) ($rowLama['gambar'] ?? ''));

        $stmtUpdate = $conn->prepare("UPDATE `gallery` SET `gambar` = ?, `tanggal` = ?, `username` = ? WHERE `id` = ?");
        $stmtUpdate->bind_param('sssi', $gambarBaru, $tanggal, $username, $id);
        $berhasil = $stmtUpdate->execute();
        $stmtUpdate->close();

        if ($berhasil) {
            if ($gambarLama !== '' && $gambarLama !== $gambarBaru && is_file('img/' . $gambarLama)) {
                @unlink('img/' . $gambarLama);
            }
            $_SESSION['flash_gallery'] = [
                'type' => 'success',
                'message' => 'Foto galeri berhasil diganti dan file lama telah dihapus.',
            ];
        } else {
            if ($gambarBaru !== '' && is_file('img/' . $gambarBaru)) {
                @unlink('img/' . $gambarBaru);
            }
            $_SESSION['flash_gallery'] = [
                'type' => 'danger',
                'message' => 'Gagal memperbarui foto galeri.',
            ];
        }
    } else {
        // UPLOAD FOTO BARU
        $stmtInsert = $conn->prepare("INSERT INTO `gallery` (`gambar`, `tanggal`, `username`) VALUES (?, ?, ?)");
        $stmtInsert->bind_param('sss', $gambarBaru, $tanggal, $username);
        $berhasil = $stmtInsert->execute();
        $stmtInsert->close();

        if ($berhasil) {
            $_SESSION['flash_gallery'] = [
                'type' => 'success',
                'message' => 'Foto baru berhasil diupload ke galeri.',
            ];
        } else {
            if ($gambarBaru !== '' && is_file('img/' . $gambarBaru)) {
                @unlink('img/' . $gambarBaru);
            }
            $_SESSION['flash_gallery'] = [
                'type' => 'danger',
                'message' => 'Gagal menyimpan data foto ke database.',
            ];
        }
    }

    header('Location: admin.php?page=gallery');
    exit;
}

// Proses HAPUS Foto Galeri (data DB + file di img/)
if (isset($_POST['hapus_gallery'])) {
    if (!$galleryTableExists) {
        $_SESSION['flash_gallery'] = [
            'type' => 'danger',
            'message' => 'Tabel gallery belum ditemukan di database.',
        ];
        header('Location: admin.php?page=gallery');
        exit;
    }

    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmtSelect = $conn->prepare("SELECT `gambar` FROM `gallery` WHERE `id` = ?");
        $stmtSelect->bind_param('i', $id);
        $stmtSelect->execute();
        $resSelect = $stmtSelect->get_result();
        $row = $resSelect ? $resSelect->fetch_assoc() : null;
        $stmtSelect->close();

        if (!$row) {
            $_SESSION['flash_gallery'] = [
                'type' => 'danger',
                'message' => 'Data foto galeri tidak ditemukan.',
            ];
            header('Location: admin.php?page=gallery');
            exit;
        }

        $gambar = basename((string) ($row['gambar'] ?? ''));

        $stmtDelete = $conn->prepare("DELETE FROM `gallery` WHERE `id` = ?");
        $stmtDelete->bind_param('i', $id);
        $hapus = $stmtDelete->execute();
        $stmtDelete->close();

        if ($hapus) {
            $fileTerhapus = false;
            if ($gambar !== '' && is_file('img/' . $gambar)) {
                $fileTerhapus = @unlink('img/' . $gambar);
            }
            $_SESSION['flash_gallery'] = [
                'type' => 'success',
                'message' => $fileTerhapus
                    ? 'Foto galeri dan file di folder img/ berhasil dihapus.'
                    : 'Data foto galeri berhasil dihapus.',
            ];
        } else {
            $_SESSION['flash_gallery'] = [
                'type' => 'danger',
                'message' => 'Gagal menghapus foto galeri.',
            ];
        }
    }

    header('Location: admin.php?page=gallery');
    exit;
}

// Ambil seluruh data galeri
$galleries = [];
if ($galleryTableExists) {
    $resGallery = $conn->query("SELECT * FROM `gallery` ORDER BY `tanggal` DESC, `id` DESC");
    if ($resGallery) {
        while ($row = $resGallery->fetch_assoc()) {
            $galleries[] = $row;
        }
    }
}

$flash = $_SESSION['flash_gallery'] ?? null;
unset($_SESSION['flash_gallery']);
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if (!$galleryTableExists): ?>
  <div class="alert alert-warning" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    Tabel <code>gallery</code> belum ditemukan pada database <code>uas_pbw</code>. Silakan import <code>database.sql</code> di phpMyAdmin terlebih dahulu.
  </div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
    <div>
      <button
        type="button"
        class="btn btn-primary"
        data-bs-toggle="modal"
        data-bs-target="#modalUploadGallery"
        <?= !$galleryTableExists ? 'disabled' : '' ?>
      >
        <i class="bi bi-cloud-arrow-up-fill me-1"></i>Upload Foto
      </button>
    </div>
    <div class="small text-body-secondary">
      Total foto tersimpan: <strong class="text-body"><?= count($galleries) ?></strong>
    </div>
  </div>
</div>

<?php if (empty($galleries)): ?>
  <div class="card border-0 shadow-sm text-center py-5">
    <div class="card-body text-body-secondary">
      <i class="bi bi-images display-4 d-block mb-2"></i>
      <div class="fw-semibold mb-1">Belum ada foto di galeri.</div>
      <div class="small mb-3">Klik tombol Upload Foto untuk menambahkan foto pertama ke halaman publik.</div>
      <?php if ($galleryTableExists): ?>
        <button type="button" class="btn btn-outline-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalUploadGallery">
          <i class="bi bi-plus-circle me-1"></i>Upload Foto Sekarang
        </button>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
    <?php foreach ($galleries as $row): ?>
      <?php
      $id = (int) $row['id'];
      $gambarRaw = basename((string) ($row['gambar'] ?? ''));
      $gambarSafe = htmlspecialchars($gambarRaw, ENT_QUOTES, 'UTF-8');
      $tanggalSafe = htmlspecialchars((string) ($row['tanggal'] ?? '-'), ENT_QUOTES, 'UTF-8');
      $usernameSafe = htmlspecialchars((string) ($row['username'] ?? '-'), ENT_QUOTES, 'UTF-8');
      $fileExists = $gambarRaw !== '' && is_file('img/' . $gambarRaw);
      ?>
      <div class="col">
        <div class="card h-100 border-0 shadow-sm overflow-hidden">
          <?php if ($fileExists): ?>
            <img
              src="img/<?= $gambarSafe ?>"
              class="card-img-top"
              alt="<?= $gambarSafe ?>"
              style="height: 190px; object-fit: cover;"
            />
          <?php else: ?>
            <div
              class="d-flex flex-column align-items-center justify-content-center bg-body-tertiary text-body-secondary"
              style="height: 190px;"
            >
              <i class="bi bi-image-alt fs-1 mb-1"></i>
              <span class="small">File tidak ditemukan di img/</span>
            </div>
          <?php endif; ?>
          <div class="card-body py-2 px-3">
            <div class="small fw-semibold text-truncate" title="<?= $gambarSafe ?>">
              <i class="bi bi-file-earmark-image me-1 text-primary"></i><?= $gambarSafe !== '' ? $gambarSafe : '-' ?>
            </div>
            <div class="small text-body-secondary mt-1">
              <div><i class="bi bi-clock me-1"></i><?= $tanggalSafe ?></div>
              <div><i class="bi bi-person me-1"></i><?= $usernameSafe ?></div>
            </div>
          </div>
          <div class="card-footer bg-transparent border-top d-flex gap-2 p-2">
            <button
              type="button"
              class="btn btn-sm btn-outline-success flex-fill btn-ganti-gallery"
              data-bs-toggle="modal"
              data-bs-target="#modalGantiGallery"
              data-id="<?= $id ?>"
              data-gambar="<?= $gambarSafe ?>"
              data-exists="<?= $fileExists ? '1' : '0' ?>"
            >
              <i class="bi bi-arrow-repeat me-1"></i>Ganti Foto
            </button>
            <button
              type="button"
              class="btn btn-sm btn-outline-danger flex-fill btn-hapus-gallery"
              data-bs-toggle="modal"
              data-bs-target="#modalHapusGallery"
              data-id="<?= $id ?>"
              data-gambar="<?= $gambarSafe ?>"
              data-exists="<?= $fileExists ? '1' : '0' ?>"
            >
              <i class="bi bi-trash me-1"></i>Hapus
            </button>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Modal Upload Foto Baru -->
<div class="modal fade" id="modalUploadGallery" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalUploadGalleryLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="admin.php?page=gallery" enctype="multipart/form-data">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalUploadGalleryLabel">
            <i class="bi bi-cloud-arrow-up-fill me-1 text-primary"></i>Upload Foto Galeri
          </h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="upload_gambar" class="form-label">Pilih Foto</label>
            <input
              type="file"
              class="form-control"
              id="upload_gambar"
              name="gambar"
              accept=".jpg,.jpeg,.png,.gif"
              required
            />
            <div class="form-text">Format yang didukung: JPG, JPEG, PNG, GIF (maks. 500KB).</div>
          </div>
          <div id="upload_feedback" class="alert alert-danger py-2 small d-none mb-2"></div>
          <div id="upload_preview_wrap" class="d-none">
            <div class="small text-body-secondary mb-1">Pratinjau foto:</div>
            <div class="border rounded-3 p-2 text-center bg-body-tertiary">
              <img id="upload_preview_img" src="" alt="Pratinjau Foto" class="img-fluid rounded" style="max-height: 260px; object-fit: contain;" />
              <div id="upload_preview_meta" class="small text-body-secondary mt-2"></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan_gallery" id="btnSubmitUpload" class="btn btn-primary">
            <i class="bi bi-upload me-1"></i>Upload
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ganti Foto -->
<div class="modal fade" id="modalGantiGallery" data-bs-backdrop="static" tabindex="-1" aria-labelledby="modalGantiGalleryLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="admin.php?page=gallery" enctype="multipart/form-data">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalGantiGalleryLabel">
            <i class="bi bi-arrow-repeat me-1 text-success"></i>Ganti Foto Galeri
          </h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="ganti_id" />
          <div id="ganti_current_wrap" class="mb-3">
            <div class="small text-body-secondary mb-1">Foto saat ini:</div>
            <div class="border rounded-3 p-2 text-center bg-body-tertiary">
              <img id="ganti_current_img" src="" alt="Foto Saat Ini" class="img-fluid rounded" style="max-height: 180px; object-fit: contain;" />
              <div id="ganti_current_missing" class="small text-body-secondary py-3 d-none">
                <i class="bi bi-image-alt fs-4 d-block mb-1"></i>File lama tidak ditemukan di folder <code>img/</code>.
              </div>
              <div id="ganti_current_name" class="small text-body-secondary mt-2 text-truncate"></div>
            </div>
          </div>
          <div class="mb-3">
            <label for="ganti_gambar" class="form-label">Pilih Foto Baru</label>
            <input
              type="file"
              class="form-control"
              id="ganti_gambar"
              name="gambar"
              accept=".jpg,.jpeg,.png,.gif"
              required
            />
            <div class="form-text">Format JPG, JPEG, PNG, GIF (maks. 500KB). File foto lama di folder <code>img/</code> akan otomatis dihapus.</div>
          </div>
          <div id="ganti_feedback" class="alert alert-danger py-2 small d-none mb-2"></div>
          <div id="ganti_preview_wrap" class="d-none">
            <div class="small text-body-secondary mb-1">Pratinjau foto baru:</div>
            <div class="border rounded-3 p-2 text-center bg-body-tertiary">
              <img id="ganti_preview_img" src="" alt="Pratinjau Foto Baru" class="img-fluid rounded" style="max-height: 220px; object-fit: contain;" />
              <div id="ganti_preview_meta" class="small text-body-secondary mt-2"></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="simpan_gallery" id="btnSubmitGanti" class="btn btn-success">
            <i class="bi bi-save me-1"></i>Simpan Foto Baru
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Hapus Foto -->
<div class="modal fade" id="modalHapusGallery" tabindex="-1" aria-labelledby="modalHapusGalleryLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="admin.php?page=gallery">
        <div class="modal-header">
          <h1 class="modal-title fs-5" id="modalHapusGalleryLabel">
            <i class="bi bi-trash me-1 text-danger"></i>Konfirmasi Hapus Foto
          </h1>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="hapus_gallery_id" />
          <div id="hapus_preview_wrap" class="border rounded-3 p-2 text-center bg-body-tertiary mb-3 d-none">
            <img id="hapus_preview_img" src="" alt="Foto yang akan dihapus" class="img-fluid rounded" style="max-height: 180px; object-fit: contain;" />
          </div>
          <p class="mb-1">
            Yakin akan menghapus foto <strong id="hapus_gallery_name"></strong>?
          </p>
          <div class="small text-danger">
            <i class="bi bi-exclamation-circle me-1"></i>Data galeri dan file foto di folder <code>img/</code> akan ikut terhapus.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" name="hapus_gallery" class="btn btn-danger">
            <i class="bi bi-trash me-1"></i>Hapus
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  (function () {
    const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif'];
    const MAX_SIZE_BYTES = 500000;

    function bindImagePreview(inputId, wrapId, imgId, metaId, feedbackId, submitBtnId) {
      const input = document.getElementById(inputId);
      const wrap = document.getElementById(wrapId);
      const img = document.getElementById(imgId);
      const meta = document.getElementById(metaId);
      const feedback = document.getElementById(feedbackId);
      const submitBtn = document.getElementById(submitBtnId);
      let objectUrl = null;

      function resetPreview() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }
        img.src = '';
        meta.textContent = '';
        wrap.classList.add('d-none');
        feedback.textContent = '';
        feedback.classList.add('d-none');
        submitBtn.disabled = false;
      }

      input.addEventListener('change', function () {
        resetPreview();
        const file = input.files && input.files[0];
        if (!file) return;

        const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
        const sizeKB = (file.size / 1024).toFixed(1);

        if (!ALLOWED_EXT.includes(ext)) {
          feedback.textContent = 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau GIF.';
          feedback.classList.remove('d-none');
          submitBtn.disabled = true;
          return;
        }

        if (file.size > MAX_SIZE_BYTES) {
          feedback.textContent = 'Ukuran file terlalu besar (' + sizeKB + ' KB). Maksimal 500 KB.';
          feedback.classList.remove('d-none');
          submitBtn.disabled = true;
          return;
        }

        objectUrl = URL.createObjectURL(file);
        img.src = objectUrl;
        meta.textContent = file.name + ' (' + sizeKB + ' KB)';
        wrap.classList.remove('d-none');
      });

      return function clearAll() {
        input.value = '';
        resetPreview();
      };
    }

    const clearUploadModal = bindImagePreview(
      'upload_gambar',
      'upload_preview_wrap',
      'upload_preview_img',
      'upload_preview_meta',
      'upload_feedback',
      'btnSubmitUpload'
    );

    const clearGantiModal = bindImagePreview(
      'ganti_gambar',
      'ganti_preview_wrap',
      'ganti_preview_img',
      'ganti_preview_meta',
      'ganti_feedback',
      'btnSubmitGanti'
    );

    document.getElementById('modalUploadGallery').addEventListener('hidden.bs.modal', clearUploadModal);
    document.getElementById('modalGantiGallery').addEventListener('hidden.bs.modal', clearGantiModal);

    // Isi data modal Ganti Foto
    document.querySelectorAll('.btn-ganti-gallery').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.dataset.id || '';
        const gambar = btn.dataset.gambar || '';
        const exists = btn.dataset.exists === '1';

        clearGantiModal();
        document.getElementById('ganti_id').value = id;
        document.getElementById('ganti_current_name').textContent = gambar;

        const imgEl = document.getElementById('ganti_current_img');
        const missingEl = document.getElementById('ganti_current_missing');
        if (exists && gambar !== '') {
          imgEl.src = 'img/' + gambar;
          imgEl.classList.remove('d-none');
          missingEl.classList.add('d-none');
        } else {
          imgEl.src = '';
          imgEl.classList.add('d-none');
          missingEl.classList.remove('d-none');
        }
      });
    });

    // Isi data modal Hapus Foto
    document.querySelectorAll('.btn-hapus-gallery').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.dataset.id || '';
        const gambar = btn.dataset.gambar || '';
        const exists = btn.dataset.exists === '1';

        document.getElementById('hapus_gallery_id').value = id;
        document.getElementById('hapus_gallery_name').textContent = gambar !== '' ? gambar : '#' + id;

        const wrap = document.getElementById('hapus_preview_wrap');
        const imgEl = document.getElementById('hapus_preview_img');
        if (exists && gambar !== '') {
          imgEl.src = 'img/' + gambar;
          wrap.classList.remove('d-none');
        } else {
          imgEl.src = '';
          wrap.classList.add('d-none');
        }
      });
    });
  })();
</script>
