<?php
// MENGAMBIL DATA HEWAN MILIK PELANGGAN
$dataHewan = $db->getWhere('hewan', [
    'id_user' => $idUser
]);
$filterHewan = (int) ($_GET['hewan'] ?? 0);

// MENGAMBIL DATA PEMANTAUAN
$sql = "
    SELECT
        m.*,
        p.id_penitipan,
        p.tanggal_masuk,
        p.tanggal_keluar,
        p.status AS status_penitipan,
        h.id_hewan,
        h.nama_hewan,
        h.jenis_hewan
    FROM pemantauan m
    JOIN penitipan p ON p.id_penitipan = m.id_penitipan
    JOIN hewan h ON h.id_hewan = p.id_hewan
    WHERE h.id_user = ?
    AND p.status IN ('diterima', 'berlangsung')
";
$params = [$idUser];

if ($filterHewan > 0) {
    $sql .= " AND h.id_hewan = ?";
    $params[] = $filterHewan;
}
$sql .= "
    ORDER BY
        m.tanggal_pemantauan DESC,
        m.id_pemantauan DESC
";
$rows = $db->sql($sql, $params);

// MENGHITUNG TOTAL CATATAN PEMANTAUAN
$totalData = $db->sql("
    SELECT COUNT(*) AS jumlah
    FROM pemantauan m
    JOIN penitipan p ON p.id_penitipan = m.id_penitipan
    JOIN hewan h ON h.id_hewan = p.id_hewan
    WHERE h.id_user = ?
    AND p.status IN ('diterima', 'berlangsung')
", [$idUser]);
$totalCatatan = (int) ($totalData[0]['jumlah'] ?? 0);

// FORMAT TANGGAL
function formatTanggalPemantauan($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d-m-Y H:i', strtotime($tanggal));
}
function formatTanggalPendekPemantauan($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
}
?>

    <!--JUDUL HALAMAN-->
<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Pemantauan Hewan</h3>
        <p class="text-muted mb-0">
            Catatan kondisi dan foto hewan selama masa penitipan.
        </p>
    </div>
</div>
<div class="app-content">
    <div class="container-fluid">
       
            <!--RINGKASAN PEMANTAUAN-->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3><?= $totalCatatan; ?></h3>
                        <p>Total Catatan Pemantauan</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3><?= count($dataHewan); ?></h3>
                        <p>Total Hewan Terdaftar</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                </div>
            </div>
        </div>

            <!--DAFTAR PEMANTAUAN-->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h3 class="card-title">
                    <i class="bi bi-camera me-2 text-success"></i>
                    Catatan Pemantauan (<?= $totalCatatan; ?>)
                </h3>

                <!-- FILTER HEWAN -->
                <form method="get" action="index.php"
                    class="d-flex gap-2">
                    <input type="hidden" name="page" value="pemantauan">
                    <select name="hewan"
                        class="form-select form-select-sm"
                        onchange="this.form.submit()">
                        <option value="0">Semua Hewan</option>
                        <?php foreach ($dataHewan as $hewan): ?>
                            <option
                                value="<?= (int) $hewan['id_hewan']; ?>"
                                <?= $filterHewan === (int) $hewan['id_hewan'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($hewan['nama_hewan']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($filterHewan > 0): ?>
                        <a href="index.php?page=pemantauan"
                            class="btn btn-sm btn-secondary">
                            Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body">
                <?php if (empty($rows)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-camera fs-1 d-block mb-3"></i>
                        <h5>Belum Ada Catatan Pemantauan</h5>
                        <p class="mb-0">
                            <?= $filterHewan > 0
                                ? 'Belum ada catatan pemantauan untuk hewan ini.'
                                : 'Belum ada catatan pemantauan dari admin.'; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($rows as $row): ?>
                            <?php

                            // Lokasi foto
                            $foto = !empty($row['foto'])
                                ? '../' . ltrim($row['foto'], '/')
                                : '';
                            $idFoto = 'fotoModal' . (int) $row['id_pemantauan'];
                            ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="card h-100 mb-0">

                                    <!-- FOTO HEWAN -->
                                    <?php if ($foto !== ''): ?>
                                        <button
                                            type="button"
                                            class="border-0 p-0 bg-transparent"
                                            data-bs-toggle="modal"
                                            data-bs-target="#<?= $idFoto; ?>">
                                            <img
                                                src="<?= htmlspecialchars($foto); ?>"
                                                alt="Foto <?= htmlspecialchars($row['nama_hewan']); ?>"
                                                class="card-img-top"
                                                style="height:190px; object-fit:cover;">
                                        </button>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center text-secondary"
                                            style="height:110px; background:#f3f6f4; border-bottom:1px solid #e3e9e5;">
                                            <i class="bi bi-camera" style="font-size:2rem; opacity:.5;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <!-- INFORMASI PEMANTAUAN -->
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                            <div>
                                                <div class="fw-semibold text-capitalize">
                                                    <?= htmlspecialchars($row['nama_hewan']); ?>
                                                </div>
                                                <div class="small text-secondary">
                                                    <?= formatTanggalPemantauan($row['tanggal_pemantauan']); ?>
                                                </div>
                                            </div>
                                            <span class="badge text-bg-success">
                                                <?= htmlspecialchars($row['kondisi_hewan']); ?>
                                            </span>
                                        </div>
                                        <div class="row small mb-2">
                                            <div class="col-5 fw-semibold text-secondary">
                                                Aktivitas
                                            </div>
                                            <div class="col-7">
                                                <?= htmlspecialchars($row['aktivitas'] ?: '-'); ?>
                                            </div>
                                        </div>
                                        <div class="row small mb-2">
                                            <div class="col-5 fw-semibold text-secondary">
                                                Jadwal Makan
                                            </div>
                                            <div class="col-7">
                                                <?= htmlspecialchars($row['jadwal_makan'] ?: '-'); ?>
                                            </div>
                                        </div>
                                        <div class="row small mb-2">
                                            <div class="col-5 fw-semibold text-secondary">
                                                Catatan
                                            </div>
                                            <div class="col-7">
                                                <?= nl2br(htmlspecialchars($row['catatan'] ?: '-')); ?>
                                            </div>
                                        </div>
                                        <div class="row small">
                                            <div class="col-5 fw-semibold text-secondary">
                                                Periode
                                            </div>
                                            <div class="col-7">
                                                <?= formatTanggalPendekPemantauan($row['tanggal_masuk']); ?>
                                                -
                                                <?= formatTanggalPendekPemantauan($row['tanggal_keluar']); ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- FOOTER KARTU -->
                                    <div class="card-footer bg-white small text-secondary d-flex justify-content-between align-items-center">
                                        <span>
                                            Penitipan #<?= (int) $row['id_penitipan']; ?>
                                        </span>
                                        <a href="index.php?page=riwayat">
                                            Lihat Riwayat
                                        </a>
                                    </div>
                                </div>
                            </div>
                           
                                <!--MODAL FOTO-->
                            <?php if ($foto !== ''): ?>
                                <div class="modal fade"
                                    id="<?= $idFoto; ?>"
                                    tabindex="-1"
                                    aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">
                                                    <i class="bi bi-image me-2 text-success"></i>
                                                    Foto Pemantauan
                                                </h5>
                                                <button type="button"
                                                    class="btn-close"
                                                    data-bs-dismiss="modal">
                                                </button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <img
                                                    src="<?= htmlspecialchars($foto); ?>"
                                                    alt="Foto pemantauan"
                                                    class="img-fluid rounded"
                                                    style="max-height:70vh;">
                                                <p class="text-secondary small mt-2 mb-0">
                                                    <?= htmlspecialchars($row['nama_hewan']); ?>
                                                    ·
                                                    <?= formatTanggalPemantauan($row['tanggal_pemantauan']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>