<?php

// Mengambil kata kunci pencarian
$tcari = $_POST['tcari'] ?? '';

// Mengambil data hewan dan nama pemilik
if (empty($tcari)) {
    $data = $db->sql("
        SELECT
            h.id_hewan,
            h.nama_hewan,
            h.jenis_hewan,
            h.ras,
            h.umur,
            h.berat,
            h.catatan,
            h.created_at,
            u.nama AS nama_pemilik
        FROM hewan h
        JOIN users u ON h.id_user = u.id_user
        ORDER BY h.created_at DESC
    ");
} else {
    $data = $db->sql("
        SELECT
            h.id_hewan,
            h.nama_hewan,
            h.jenis_hewan,
            h.ras,
            h.umur,
            h.berat,
            h.catatan,
            h.created_at,
            u.nama AS nama_pemilik
        FROM hewan h
        JOIN users u ON h.id_user = u.id_user
        WHERE h.nama_hewan LIKE ?
           OR u.nama LIKE ?
        ORDER BY h.created_at DESC
    ", [
        "%$tcari%",
        "%$tcari%"
    ]);

}
?>
<main class="app-main">

    <!-- HEADER HALAMAN -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Data Hewan</h1>
                    <p class="text-secondary mb-0">
                        Daftar hewan yang didaftarkan pelanggan PETCARE.
                    </p>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">Home</li>
                            <li class="breadcrumb-item active">
                                Data Hewan
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- ISI HALAMAN -->
    <div class="app-content">
        <div class="container-fluid">
            <div class="card">

                <!-- HEADER CARD -->
                <div class="card-header">
                    <h3 class="card-title">
                        Daftar Hewan Pelanggan
                    </h3>
                </div>

                <!-- BODY CARD -->
                <div class="card-body">

                    <!-- FORM PENCARIAN -->
                    <form method="post" action="">
                        <div class="row mb-3">
                            <div class="col-md-5">
                                <input
                                    type="text"
                                    name="tcari"
                                    class="form-control"
                                    placeholder="Cari nama hewan atau pemilik..."
                                    value="<?= htmlspecialchars($tcari); ?>"
                                >
                            </div>
                            <div class="col-md-2">
                                <button
                                    type="submit"
                                    class="btn btn-success"
                                >
                                    <i class="bi bi-search"></i>
                                    Cari
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- TABEL DATA HEWAN -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Hewan</th>
                                    <th>Nama Pemilik</th>
                                    <th>Jenis Hewan</th>
                                    <th>Ras</th>
                                    <th>Umur</th>
                                    <th>Berat</th>
                                    <th>Catatan</th>
                                    <th>Tanggal Daftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($data)): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($data as $d): ?>
                                        <tr>
                                            <td>
                                                <?= $no++; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['nama_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['nama_pemilik']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['jenis_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['ras'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?= $d['umur'] !== null ? htmlspecialchars($d['umur']) . ' tahun' : '-'; ?>
                                            </td>
                                            <td>
                                                <?=$d['berat'] !== null ? htmlspecialchars($d['berat']) : '-';?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['catatan'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?= date('d-m-Y', strtotime($d['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center">
                                            Tidak ada data hewan ditemukan.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- INFORMASI JUMLAH DATA -->
                    <div class="mt-3 text-secondary">
                        <?php if (!empty($tcari)): ?>
                            Ditemukan
                            <strong><?= count($data); ?></strong>
                            data berdasarkan pencarian
                            "<strong><?= htmlspecialchars($tcari); ?></strong>".
                        <?php else: ?>
                            Total data hewan:
                            <strong><?= count($data); ?></strong>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>