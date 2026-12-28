<?php
// Data 3 anggota kelompok — ganti nama file foto sesuai file yang disimpan di folder img/.
// Jika file foto belum ada di img/, otomatis menampilkan ikon avatar agar tidak muncul gambar rusak.
$members = [
    [
        'nama' => 'Alya Nuha Shabira Faidh',
        'nim' => 'A11.2025.16370',
        'prodi' => 'Teknik Informatika',
        'email' => '111202516370@mhs.dinus.ac.id',
        'telepon' => '+62 877-1165-8755',
        'alamat' => 'Gedawang, Banyumanik, Semarang',
        'foto' => 'foto profile.jpg',
    ],
    [
        'nama' => 'Tasya Anugerahening Suhety',
        'nim' => 'A11.2025.16439',
        'prodi' => 'Teknik Informatika',
        'email' => '111202516439@mhs.dinus.ac.id',
        'telepon' => '+62 851-7440-6765',
        'alamat' => 'Kota Tegal',
        'foto' => 'anggota2.jpg',
    ],
    [
        'nama' => 'Fadella Aly Ramadani',
        'nim' => 'A11.2025.16257',
        'prodi' => 'Teknik Informatika',
        'email' => '111202516257@mhs.dinus.ac.id',
        'telepon' => '+62 831-3802-9723',
        'alamat' => 'Bangetayu Wetan, Genuk, Semarang',
        'foto' => 'anggota3.jpg',
    ],
];

// Opsional: foto bersama bertiga (simpan di img/foto_bertiga.jpg)
$groupPhoto = 'foto_bertiga.jpg';
$hasGroupPhoto = is_file('img/' . $groupPhoto);
?>
<div class="pt-2">
    <h2 class="fw-bold mb-2 text-center">Profil Mahasiswa</h2>
    <p class="text-body-secondary text-center small mb-4">Tim Pengembang My Daily Journal</p>

    <?php if ($hasGroupPhoto): ?>
        <div class="row justify-content-center mb-4">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <img
                        src="img/<?= htmlspecialchars(rawurlencode($groupPhoto), ENT_QUOTES, 'UTF-8') ?>"
                        class="w-100"
                        alt="Foto Tim Bertiga"
                        style="max-height: 360px; object-fit: cover;"
                    />
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4 justify-content-center align-items-stretch">
        <?php foreach ($members as $m): ?>
            <?php
            $fotoName = basename((string) ($m['foto'] ?? ''));
            $hasFoto = $fotoName !== '' && is_file('img/' . $fotoName);
            ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm rounded-4 profile-card bg-body">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="text-center">
                            <div class="mb-3 d-flex justify-content-center">
                                <?php if ($hasFoto): ?>
                                    <img
                                        src="img/<?= htmlspecialchars(rawurlencode($fotoName), ENT_QUOTES, 'UTF-8') ?>"
                                        class="rounded-circle profile-img border border-3 border-primary-subtle shadow-sm"
                                        alt="Foto <?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                    />
                                <?php else: ?>
                                    <div class="rounded-circle profile-avatar-placeholder bg-primary-subtle text-primary border border-3 border-primary-subtle shadow-sm d-flex align-items-center justify-content-center">
                                        <i class="bi bi-person-fill display-5"></i>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <h5 class="fw-bold text-primary mb-2 profile-name">
                                <?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>

                            <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                                <span class="badge rounded-pill bg-body-tertiary border text-body-secondary fw-semibold">
                                    <?= htmlspecialchars($m['nim'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="badge rounded-pill bg-body-tertiary border text-body-secondary fw-normal">
                                    <?= htmlspecialchars($m['prodi'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>

                        <hr class="my-3 opacity-25" />

                        <div class="profile-info-list">
                            <div class="profile-info-item">
                                <span class="profile-info-icon bg-primary-subtle text-primary">
                                    <i class="bi bi-envelope-fill"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="profile-info-label text-body-secondary fw-semibold">Email</div>
                                    <div class="profile-info-value text-break">
                                        <?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="profile-info-item">
                                <span class="profile-info-icon bg-primary-subtle text-primary">
                                    <i class="bi bi-telephone-fill"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="profile-info-label text-body-secondary fw-semibold">Telepon</div>
                                    <div class="profile-info-value">
                                        <?= htmlspecialchars($m['telepon'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>

                            <div class="profile-info-item">
                                <span class="profile-info-icon bg-primary-subtle text-primary">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="profile-info-label text-body-secondary fw-semibold">Alamat</div>
                                    <div class="profile-info-value">
                                        <?= htmlspecialchars($m['alamat'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
