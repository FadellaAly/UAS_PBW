<?php
// Data 3 anggota kelompok — ganti nama, NIM, kontak, dan nama file foto di bawah.
// Simpan file foto di folder img/ (jika belum ada, akan otomatis menampilkan ikon avatar).
$members = [
    [
        'nama' => 'Nama Anggota 1',
        'nim' => 'A11.2025.XXXXX',
        'prodi' => 'Teknik Informatika',
        'email' => 'anggota1@mhs.dinus.ac.id',
        'telepon' => '+62 8XX-XXXX-XXXX',
        'alamat' => 'Kota',
        'foto' => 'anggota1.jpg',
    ],
    [
        'nama' => 'Nama Anggota 2',
        'nim' => 'A11.2025.XXXXX',
        'prodi' => 'Teknik Informatika',
        'email' => 'anggota2@mhs.dinus.ac.id',
        'telepon' => '+62 8XX-XXXX-XXXX',
        'alamat' => 'Kota',
        'foto' => 'anggota2.jpg',
    ],
    [
        'nama' => 'Nama Anggota 3',
        'nim' => 'A11.2025.XXXXX',
        'prodi' => 'Teknik Informatika',
        'email' => 'anggota3@mhs.dinus.ac.id',
        'telepon' => '+62 8XX-XXXX-XXXX',
        'alamat' => 'Kota',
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
                        src="img/<?= htmlspecialchars($groupPhoto, ENT_QUOTES, 'UTF-8') ?>"
                        class="w-100"
                        alt="Foto Tim Bertiga"
                        style="max-height: 360px; object-fit: cover;"
                    />
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row row-cols-1 row-cols-md-3 g-4 justify-content-center">
        <?php foreach ($members as $idx => $m): ?>
            <?php
            $fotoName = basename((string) ($m['foto'] ?? ''));
            $hasFoto = $fotoName !== '' && is_file('img/' . $fotoName);
            ?>
            <div class="col">
                <div class="card h-100 shadow-sm rounded-4 profile-card">
                    <div class="card-body p-4 text-center d-flex flex-column">
                        <div class="mb-3 d-flex justify-content-center">
                            <?php if ($hasFoto): ?>
                                <img
                                    src="img/<?= htmlspecialchars($fotoName, ENT_QUOTES, 'UTF-8') ?>"
                                    class="rounded-circle profile-img img-thumbnail shadow-sm"
                                    alt="Foto <?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                />
                            <?php else: ?>
                                <div class="rounded-circle profile-avatar-placeholder bg-primary-subtle text-primary border border-primary-subtle shadow-sm d-flex align-items-center justify-content-center">
                                    <i class="bi bi-person-fill display-4"></i>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h5 class="fw-bold text-primary mb-1">
                            <?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8') ?>
                        </h5>
                        <div class="small text-body-secondary mb-3">
                            <?= htmlspecialchars($m['nim'], ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <hr class="mt-0 mb-3" />

                        <div class="table-responsive text-start small mt-auto">
                            <table class="table table-borderless table-sm align-middle mb-0">
                                <tbody>
                                    <tr>
                                        <th scope="row" class="text-body-secondary fw-semibold ps-0" style="width: 34%;">Prodi</th>
                                        <td class="pe-0">: <?= htmlspecialchars($m['prodi'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row" class="text-body-secondary fw-semibold ps-0">Email</th>
                                        <td class="pe-0 text-break">: <?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row" class="text-body-secondary fw-semibold ps-0">Telepon</th>
                                        <td class="pe-0">: <?= htmlspecialchars($m['telepon'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row" class="text-body-secondary fw-semibold ps-0">Alamat</th>
                                        <td class="pe-0">: <?= htmlspecialchars($m['alamat'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
