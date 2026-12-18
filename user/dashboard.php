<?php
// Jumlah hewan milik pelanggan yang sedang login
$jmlHewan = $db->countWhere('hewan', [
    'id_user' => $idUser
]);

// Ringkasan penitipan pelanggan
$ringkas = $db->sql(
    "SELECT
        COALESCE(SUM(p.status IN ('menunggu','diterima','berlangsung')), 0) AS aktif,
        COALESCE(SUM(p.status = 'menunggu'), 0) AS menunggu,
        COALESCE(SUM(p.status = 'selesai'), 0) AS selesai
     FROM penitipan p
     JOIN hewan h ON h.id_hewan = p.id_hewan
     WHERE h.id_user = ?",
    [$idUser]
);
$penitipanAktif = (int) ($ringkas[0]['aktif'] ?? 0);
$penitipanMenunggu = (int) ($ringkas[0]['menunggu'] ?? 0);
$penitipanSelesai = (int) ($ringkas[0]['selesai'] ?? 0);

// Total tagihan yang belum lunas
$tagihan = $db->sql(
    "SELECT COALESCE(SUM(b.jumlah_bayar), 0) AS total
     FROM pembayaran b
     JOIN penitipan p ON p.id_penitipan = b.id_penitipan
     JOIN hewan h ON h.id_hewan = p.id_hewan
     WHERE h.id_user = ? AND b.status_pembayaran <> 'lunas'",
    [$idUser]
);
$totalTagihan = (float) ($tagihan[0]['total'] ?? 0);

// 2. MENGAMBIL 5 DATA PENITIPAN TERBARU
$penitipanTerakhir = $db->sql(
    "SELECT p.*, h.nama_hewan, h.jenis_hewan, pk.nama_paket
     FROM penitipan p
     JOIN hewan h ON h.id_hewan = p.id_hewan
     LEFT JOIN paket pk ON pk.id_paket = p.id_paket
     WHERE h.id_user = ?
     ORDER BY p.id_penitipan DESC
     LIMIT 5",
    [$idUser]
);

// 3. MENGAMBIL 3 DATA PEMANTAUAN TERBARU
$pemantauanTerakhir = $db->sql(
    "SELECT m.*, h.nama_hewan
     FROM pemantauan m
     JOIN penitipan p ON p.id_penitipan = m.id_penitipan
     JOIN hewan h ON h.id_hewan = p.id_hewan
     WHERE h.id_user = ?
     ORDER BY m.tanggal_pemantauan DESC, m.id_pemantauan DESC
     LIMIT 3",
    [$idUser]
);

// Fungsi untuk mengamankan teks
function pc_dashboard_e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Fungsi format rupiah
function pc_dashboard_rp($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Fungsi format tanggal
function pc_dashboard_date($tanggal) {
    return $tanggal
        ? date('d-m-Y H:i', strtotime($tanggal))
        : '-';
}
?>

<!-- HEADER DASHBOARD -->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Dashboard PETCARE</h1>
                <p class="text-secondary mb-0">
                    Selamat datang, <?= pc_dashboard_e($user['nama']); ?>.
                </p>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item active">
                            Dashboard
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- ISI DASHBOARD -->
<div class="app-content">
    <div class="container-fluid">

        <!-- KARTU STATISTIK -->
        <div class="row">

            <!-- TOTAL HEWAN -->
            <div class="col-md-6 col-xl-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-primary">
                        <i class="bi bi-heart"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Hewan Terdaftar</span>
                        <span class="info-box-number">
                            <?= $jmlHewan; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- PENITIPAN AKTIF -->
            <div class="col-md-6 col-xl-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-success">
                        <i class="bi bi-house-heart"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Penitipan Aktif</span>
                        <span class="info-box-number">
                            <?= $penitipanAktif; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- MENUNGGU KONFIRMASI -->
            <div class="col-md-6 col-xl-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Menunggu Konfirmasi</span>
                        <span class="info-box-number">
                            <?= $penitipanMenunggu; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- TAGIHAN BELUM LUNAS -->
            <div class="col-md-6 col-xl-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon text-bg-danger">
                        <i class="bi bi-wallet2"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text">Tagihan Belum Lunas</span>
                        <span class="info-box-number">
                            <?= pc_dashboard_rp($totalTagihan); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL PENITIPAN DAN PEMANTAUAN -->
        <div class="row">

            <!-- PENITIPAN TERBARU -->
            <div class="col-lg-8">
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="bi bi-clock-history me-2"></i>
                            Penitipan Terbaru
                        </h3>
                        <a href="riwayat.php" class="btn btn-sm btn-outline-primary">
                            Lihat Semua
                        </a>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Hewan</th>
                                    <th>Periode</th>
                                    <th>Status</th>
                                    <th>Biaya</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($penitipanTerakhir)): ?>
                                    <?php $no = 1; ?>

                                    <?php foreach ($penitipanTerakhir as $row): ?>
                                        <?php
                                        $warna = [
                                            'menunggu' => 'warning',
                                            'diterima' => 'info',
                                            'berlangsung' => 'success',
                                            'selesai' => 'secondary',
                                            'ditolak' => 'danger'
                                        ];

                                        $status = $row['status'];
                                        $badge = $warna[$status] ?? 'secondary';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td>
                                                <strong>
                                                    <?= pc_dashboard_e($row['nama_hewan']); ?>
                                                </strong>
                                                <div class="small text-secondary">
                                                    <?= pc_dashboard_e($row['jenis_hewan']); ?>
                                                </div>
                                            </td>
                                            <td class="text-nowrap small">
                                                <?= pc_dashboard_date($row['tanggal_masuk']); ?>
                                                <br>
                                                <span class="text-secondary">
                                                    s.d.
                                                    <?= pc_dashboard_date($row['tanggal_keluar']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge text-bg-<?= $badge; ?>">
                                                    <?= ucfirst($status); ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <?= pc_dashboard_rp($row['total_biaya']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                            Belum ada data penitipan.
                                            <div class="mt-2">
                                                <a href="index.php?page=ajukan-penitipan"
                                                   class="btn btn-sm btn-primary">
                                                    <i class="bi bi-calendar-plus me-1"></i>
                                                    Ajukan Penitipan
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PEMANTAUAN TERBARU -->
            <div class="col-lg-4">
                <div class="card mt-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="bi bi-clipboard2-pulse me-2"></i>
                            Pemantauan Terbaru
                        </h3>
                        <a href="index.php?page=pemantauan" class="btn btn-sm btn-outline-primary">
                            Semua
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pemantauanTerakhir)): ?>
                            <?php foreach ($pemantauanTerakhir as $m): ?>
                                <div class="d-flex gap-3 mb-3">
                                    <div class="text-primary fs-4">
                                        <i class="bi bi-heart-pulse"></i>
                                    </div>
                                    <div>
                                        <strong>
                                            <?= pc_dashboard_e($m['nama_hewan']); ?>
                                        </strong>
                                        <div class="small text-secondary">
                                            <?= pc_dashboard_date($m['tanggal_pemantauan']); ?>
                                        </div>
                                        <div class="small">
                                            <?= pc_dashboard_e($m['kondisi_hewan']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center text-secondary py-3">
                                <i class="bi bi-camera fs-3 d-block mb-2"></i>
                                Belum ada catatan pemantauan.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- INFORMASI DASHBOARD -->
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-info-circle me-2"></i>
                    Informasi Dashboard
                </h3>
            </div>
            <div class="card-body">
                Selamat datang di sistem PETCARE.
                Melalui halaman ini, Anda dapat melihat jumlah hewan
                terdaftar, status penitipan, tagihan, dan informasi
                pemantauan hewan peliharaan Anda.
            </div>
        </div>
    </div>
</div>
