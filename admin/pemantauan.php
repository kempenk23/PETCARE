<?php
// PROSES TAMBAH, EDIT, DAN HAPUS PEMANTAUAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // TAMBAH DAN EDIT PEMANTAUAN
    if (in_array($action, ['tambah', 'edit'], true)) {
        $idPenitipan = (int) ($_POST['id_penitipan'] ?? 0);
        $idPemantauan = (int) ($_POST['id_pemantauan'] ?? 0);
        $kondisi = trim($_POST['kondisi_hewan'] ?? '');
        $aktivitas = trim($_POST['aktivitas'] ?? '');
        $jadwalMakan = trim($_POST['jadwal_makan'] ?? '');
        $catatan = trim($_POST['catatan'] ?? '');

        // Memastikan penitipan masih aktif
        $cekPenitipan = $db->sql(
            "SELECT id_penitipan FROM penitipan
             WHERE id_penitipan = ?
             AND status IN ('diterima', 'berlangsung')",
            [$idPenitipan]
        );
        if (!$cekPenitipan || $kondisi === '') {
            echo "<script>alert('Data penitipan atau kondisi hewan tidak valid.');</script>";
        } else {
            $fotoLama = null;
            $namaFoto = null;

            // Mengambil data lama ketika edit
            if ($action === 'edit') {
                $cekData = $db->sql(
                    "SELECT foto FROM pemantauan
                     WHERE id_pemantauan = ?
                     AND id_penitipan = ?",
                    [$idPemantauan, $idPenitipan]
                );
                if (!$cekData) {
                    echo "<script>alert('Catatan pemantauan tidak ditemukan.');</script>";
                    exit;
                }
                $fotoLama = $cekData[0]['foto'];
                $namaFoto = $fotoLama;
            }
            $uploadBerhasil = true;

            // Memeriksa upload foto baru
            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    $uploadBerhasil = false;
                } elseif ($_FILES['foto']['size'] > 3 * 1024 * 1024) {
                    $uploadBerhasil = false;
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES['foto']['tmp_name']);
                    $jenisFoto = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];
                    if (!isset($jenisFoto[$mime])) {
                        $uploadBerhasil = false;
                    } else {
                        $folderFoto = __DIR__ . '/../uploads/pemantauan/';
                        if (!is_dir($folderFoto)) {
                            mkdir($folderFoto, 0775, true);
                        }
                        $namaFile = 'pemantauan_' . uniqid() . '.' . $jenisFoto[$mime];
                        if (
                            move_uploaded_file(
                                $_FILES['foto']['tmp_name'],
                                $folderFoto . $namaFile
                            )
                        ) {
                            $namaFoto = 'uploads/pemantauan/' . $namaFile;
                        } else {
                            $uploadBerhasil = false;
                        }
                    }
                }
            }

            if (!$uploadBerhasil) {
                echo "<script>alert('Upload gagal. Periksa format dan ukuran foto.');</script>";
            } else {

                // Menambahkan catatan baru
                if ($action === 'tambah') {
                    $db->insert('pemantauan', [
                        'id_penitipan' => $idPenitipan,
                        'tanggal_pemantauan' => date('Y-m-d H:i:s'),
                        'kondisi_hewan' => $kondisi,
                        'foto' => $namaFoto,
                        'aktivitas' => $aktivitas,
                        'jadwal_makan' => $jadwalMakan,
                        'catatan' => $catatan
                    ]);
                }

                // Mengedit catatan
                else {
                    $db->sql(
                        "UPDATE pemantauan SET
                            kondisi_hewan = ?,
                            foto = ?,
                            aktivitas = ?,
                            jadwal_makan = ?,
                            catatan = ?
                         WHERE id_pemantauan = ?
                         AND id_penitipan = ?",
                        [
                            $kondisi,
                            $namaFoto,
                            $aktivitas,
                            $jadwalMakan,
                            $catatan,
                            $idPemantauan,
                            $idPenitipan
                        ]
                    );

                    // Menghapus foto lama jika diganti
                    if (
                        $namaFoto !== $fotoLama &&
                        !empty($fotoLama)
                    ) {

                        $fileLama = __DIR__ . '/../' . $fotoLama;

                        if (is_file($fileLama)) {
                            unlink($fileLama);
                        }
                    }
                }
                echo "<script>
                    alert('Catatan pemantauan berhasil disimpan.');
                    window.location.href = 'index.php?page=pemantauan';
                </script>";
                exit;
            }
        }
    }

    // HAPUS PEMANTAUAN
    elseif ($action === 'hapus') {
        $idPemantauan = (int) ($_POST['id_pemantauan'] ?? 0);
        $dataHapus = $db->sql(
            "SELECT foto FROM pemantauan
             WHERE id_pemantauan = ?",
            [$idPemantauan]
        );
        if ($dataHapus) {
            $foto = $dataHapus[0]['foto'];
            $db->sql(
                "DELETE FROM pemantauan
                 WHERE id_pemantauan = ?",
                [$idPemantauan]
            );

            // Menghapus file foto
            if (!empty($foto)) {
                $fileFoto = __DIR__ . '/../' . $foto;
                if (is_file($fileFoto)) {
                    unlink($fileFoto);
                }
            }
            echo "<script>
                alert('Catatan pemantauan berhasil dihapus.');
                window.location.href = 'index.php?page=pemantauan';
            </script>";
            exit;
        }
    }
}

// MENGAMBIL DATA HEWAN YANG SEDANG DITITIPKAN
$data_pemantauan = $db->sql("
    SELECT
        p.id_penitipan,
        p.tanggal_masuk,
        p.tanggal_keluar,
        p.durasi,
        p.jenis_durasi,
        p.status,
        h.nama_hewan,
        h.jenis_hewan,
        h.ras,
        h.catatan,
        u.nama AS nama_pemilik
    FROM penitipan p
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
    WHERE p.status IN ('diterima', 'berlangsung')
    ORDER BY p.tanggal_masuk DESC
");
?>

    <!--JUDUL HALAMAN-->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="mb-0">Pemantauan Hewan</h3>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item">
                        <a href="index.php">Home</a>
                    </li>
                    <li class="breadcrumb-item active">
                        Pemantauan Hewan
                    </li>
                </ol>
            </div>
        </div>
    </div>
</div>

    <!--MODAL TAMBAH DAN EDIT PEMANTAUAN-->
<div class="modal fade" id="modalPemantauan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="judulModal">
                        Tambah Pemantauan Hewan
                    </h5>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="pm_action" value="tambah">
                    <input type="hidden" name="id_pemantauan" id="pm_id_pemantauan">
                    <input type="hidden" name="id_penitipan" id="pm_id_penitipan">
                    <div class="alert alert-info">
                        Hewan:
                        <strong id="pm_nama_hewan">-</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kondisi Hewan</label>
                        <input
                            type="text"
                            name="kondisi_hewan"
                            id="pm_kondisi"
                            class="form-control"
                            placeholder="Contoh: Sehat dan aktif"
                            maxlength="100"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Aktivitas</label>
                        <input
                            type="text"
                            name="aktivitas"
                            id="pm_aktivitas"
                            class="form-control"
                            placeholder="Contoh: Bermain dan berjalan-jalan"
                            maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jadwal Makan</label>
                        <input
                            type="text"
                            name="jadwal_makan"
                            id="pm_jadwal"
                            class="form-control"
                            placeholder="Contoh: Pukul 07.00 dan 17.00"
                            maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea
                            name="catatan"
                            id="pm_catatan"
                            class="form-control"
                            rows="3"
                            placeholder="Tuliskan informasi tambahan tentang hewan..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto Hewan</label>
                        <input
                            type="file"
                            name="foto"
                            id="pm_foto"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp">
                        <small class="text-secondary">
                            Format JPG, PNG, atau WEBP. Maksimal 3 MB.
                        </small>
                        <div class="mt-2">
                            <img
                                id="pm_preview"
                                src=""
                                class="img-fluid rounded d-none"
                                style="max-height: 220px;"
                                alt="Pratinjau foto hewan">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Simpan Pemantauan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

     <!--ISI HALAMAN-->
<div class="app-content">
    <div class="container-fluid">

        <!-- INFORMASI HALAMAN -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-eye me-2"></i>
                    Pemantauan Penitipan
                </h5>
                <p class="text-secondary mb-0 mt-2">
                    Kelola kondisi, aktivitas, dan dokumentasi hewan
                    selama menjalani masa penitipan.
                </p>
            </div>
        </div>

        <!-- DAFTAR HEWAN -->
        <div class="row">
            <?php if (!empty($data_pemantauan)): ?>
                <?php foreach ($data_pemantauan as $hewan): ?>
                    <?php

                    // Mengambil catatan pemantauan setiap hewan
                    $daftarCatatan = $db->sql(
                        "SELECT *
                         FROM pemantauan
                         WHERE id_penitipan = ?
                         ORDER BY tanggal_pemantauan DESC",
                        [(int) $hewan['id_penitipan']]
                    );
                    ?>
                    <div class="col-md-6 col-xl-4 mb-4">
                        <div class="card h-100 shadow-sm">

                            <!-- HEADER KARTU -->
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="bi bi-heart-fill text-danger me-2"></i>
                                    <?= htmlspecialchars($hewan['nama_hewan']); ?>
                                </h5>
                            </div>

                            <!-- ISI KARTU -->
                            <div class="card-body">
                                <p class="mb-2">
                                    <strong>Pemilik:</strong>
                                    <?= htmlspecialchars($hewan['nama_pemilik']); ?>
                                </p>
                                <p class="mb-2">
                                    <strong>Jenis Hewan:</strong>
                                    <?= htmlspecialchars($hewan['jenis_hewan']); ?>
                                </p>
                                <p class="mb-2">
                                    <strong>Ras:</strong>
                                    <?= htmlspecialchars($hewan['ras'] ?? '-'); ?>
                                </p>
                                <hr>
                                <p class="mb-2">
                                    <strong>Tanggal Masuk:</strong><br>
                                    <?= date('d-m-Y H:i', strtotime($hewan['tanggal_masuk'])); ?>
                                </p>
                                <p class="mb-2">
                                    <strong>Tanggal Keluar:</strong><br>
                                    <?= date('d-m-Y H:i', strtotime($hewan['tanggal_keluar'])); ?>
                                </p>
                                <p class="mb-2">
                                    <strong>Durasi:</strong>
                                    <?= htmlspecialchars($hewan['durasi']); ?>
                                    <?= htmlspecialchars($hewan['jenis_durasi']); ?>
                                </p>
                                <p class="mb-2">
                                    <strong>Catatan Hewan:</strong><br>
                                    <?= htmlspecialchars($hewan['catatan'] ?? '-'); ?>
                                </p>
                            </div>

                            <!-- FOOTER KARTU -->
                            <div class="card-footer">
                                <?php if ($hewan['status'] === 'berlangsung'): ?>
                                    <span class="badge text-bg-success">
                                        <i class="bi bi-check-circle me-1"></i>
                                        Sedang Dititipkan
                                    </span>
                                <?php else: ?>
                                    <span class="badge text-bg-warning">
                                        <i class="bi bi-clock me-1"></i>
                                        Menunggu Penitipan
                                    </span>
                                <?php endif; ?>
                                <small class="text-secondary float-end">
                                    ID: <?= (int) $hewan['id_penitipan']; ?>
                                </small>

                                <!-- TOMBOL TAMBAH -->
                                <div class="mt-3">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPemantauan"
                                        data-action="tambah"
                                        data-penitipan="<?= (int) $hewan['id_penitipan']; ?>"
                                        data-nama="<?= htmlspecialchars($hewan['nama_hewan'], ENT_QUOTES); ?>">
                                        <i class="bi bi-camera me-1"></i>
                                        Tambah Pemantauan
                                    </button>
                                </div>

                                <!-- DAFTAR CATATAN -->
                                <?php if (!empty($daftarCatatan)): ?>
                                    <hr>
                                    <h6 class="mb-3">
                                        <i class="bi bi-journal-text me-1"></i>
                                        Riwayat Pemantauan
                                    </h6>
                                    <?php foreach ($daftarCatatan as $catatan): ?>
                                        <div class="border rounded p-3 mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <strong>
                                                    <?= htmlspecialchars($catatan['kondisi_hewan']); ?>
                                                </strong>
                                                <small class="text-secondary">
                                                    <?= date('d-m-Y H:i', strtotime($catatan['tanggal_pemantauan'])); ?>
                                                </small>
                                            </div>
                                            <?php if (!empty($catatan['foto'])): ?>
                                                <img
                                                    src="../<?= htmlspecialchars($catatan['foto']); ?>"
                                                    class="img-fluid rounded mb-2"
                                                    style="max-height: 160px; width: 100%; object-fit: cover;"
                                                    alt="Foto pemantauan">

                                            <?php endif; ?>
                                            <p class="small mb-1">
                                                <strong>Aktivitas:</strong>
                                                <?= htmlspecialchars($catatan['aktivitas'] ?: '-'); ?>
                                            </p>
                                            <p class="small mb-1">
                                                <strong>Jadwal Makan:</strong>
                                                <?= htmlspecialchars($catatan['jadwal_makan'] ?: '-'); ?>
                                            </p>
                                            <p class="small mb-3">
                                                <strong>Catatan:</strong><br>
                                                <?= nl2br(htmlspecialchars($catatan['catatan'] ?: '-')); ?>
                                            </p>

                                            <!-- TOMBOL EDIT DAN HAPUS -->
                                            <div class="d-flex gap-2">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalPemantauan"
                                                    data-action="edit"
                                                    data-id="<?= (int) $catatan['id_pemantauan']; ?>"
                                                    data-penitipan="<?= (int) $hewan['id_penitipan']; ?>"
                                                    data-nama="<?= htmlspecialchars($hewan['nama_hewan'], ENT_QUOTES); ?>"
                                                    data-kondisi="<?= htmlspecialchars($catatan['kondisi_hewan'], ENT_QUOTES); ?>"
                                                    data-aktivitas="<?= htmlspecialchars($catatan['aktivitas'] ?? '', ENT_QUOTES); ?>"
                                                    data-jadwal="<?= htmlspecialchars($catatan['jadwal_makan'] ?? '', ENT_QUOTES); ?>"
                                                    data-catatan="<?= htmlspecialchars($catatan['catatan'] ?? '', ENT_QUOTES); ?>"
                                                    data-foto="<?= htmlspecialchars($catatan['foto'] ?? '', ENT_QUOTES); ?>">
                                                    <i class="bi bi-pencil me-1"></i>
                                                    Edit
                                                </button>
                                                <form
                                                    method="POST"
                                                    onsubmit="return confirm('Yakin ingin menghapus catatan pemantauan ini?');">
                                                    <input type="hidden" name="action" value="hapus">
                                                    <input
                                                        type="hidden"
                                                        name="id_pemantauan"
                                                        value="<?= (int) $catatan['id_pemantauan']; ?>">
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash me-1"></i>
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-secondary small mt-3">
                                        Belum ada catatan pemantauan.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Belum ada hewan yang sedang menjalani penitipan.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

    <!--JAVASCRIPT MODAL-->
<script>
const modalPemantauan = document.getElementById('modalPemantauan');
modalPemantauan.addEventListener('show.bs.modal', function(event) {
    const tombol = event.relatedTarget;
    const action = tombol.dataset.action || 'tambah';

    // Mengatur judul modal
    document.getElementById('judulModal').textContent =
        action === 'edit'
            ? 'Edit Catatan Pemantauan'
            : 'Tambah Pemantauan Hewan';

    // Mengatur ID dan data hewan
    document.getElementById('pm_action').value = action;
    document.getElementById('pm_id_pemantauan').value =
        tombol.dataset.id || '';
    document.getElementById('pm_id_penitipan').value =
        tombol.dataset.penitipan || '';
    document.getElementById('pm_nama_hewan').textContent =
        tombol.dataset.nama || '-';


    // Mengisi data ketika edit
    document.getElementById('pm_kondisi').value =
        tombol.dataset.kondisi || '';
    document.getElementById('pm_aktivitas').value =
        tombol.dataset.aktivitas || '';
    document.getElementById('pm_jadwal').value =
        tombol.dataset.jadwal || '';
    document.getElementById('pm_catatan').value =
        tombol.dataset.catatan || '';


    // Mengatur foto
    const preview = document.getElementById('pm_preview');
    const foto = tombol.dataset.foto || '';
    preview.src = foto ? '../' + foto : '';
    preview.classList.toggle('d-none', !foto);
    document.getElementById('pm_foto').value = '';

});

// Pratinjau foto baru
document.getElementById('pm_foto').addEventListener('change', function() {
    const preview = document.getElementById('pm_preview');
    if (this.files && this.files[0]) {
        preview.src = URL.createObjectURL(this.files[0]);
        preview.classList.remove('d-none');
    } else {
        preview.src = '';
        preview.classList.add('d-none');
    }
});
</script>