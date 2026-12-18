<?php
// Mengambil tanggal filter
$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Ringkasan laporan
$ringkasan = $db->sql("
    SELECT
        COUNT(*) AS total_penitipan,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
        SUM(CASE WHEN status = 'berlangsung' THEN 1 ELSE 0 END) AS berlangsung,
        COALESCE((
            SELECT SUM(pb.jumlah_bayar)
            FROM pembayaran pb
            WHERE pb.status_pembayaran = 'lunas'
            AND DATE(pb.tanggal_bayar) BETWEEN ? AND ?
        ), 0) AS total_pendapatan
    FROM penitipan
    WHERE DATE(tanggal_masuk) BETWEEN ? AND ?
", [
    $tanggal_awal,
    $tanggal_akhir,
    $tanggal_awal,
    $tanggal_akhir
]);

$ringkasan = $ringkasan[0] ?? [];

// Ringkasan pendapatan berdasarkan periode
$pendapatan_periode = $db->sql("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN DATE(tanggal_bayar) = CURDATE()
                THEN jumlah_bayar ELSE 0
            END
        ), 0) AS harian,
        COALESCE(SUM(
            CASE
                WHEN YEARWEEK(tanggal_bayar, 1) = YEARWEEK(CURDATE(), 1)
                THEN jumlah_bayar ELSE 0
            END
        ), 0) AS mingguan,
        COALESCE(SUM(
            CASE
                WHEN MONTH(tanggal_bayar) = MONTH(CURDATE())
                AND YEAR(tanggal_bayar) = YEAR(CURDATE())
                THEN jumlah_bayar ELSE 0
            END
        ), 0) AS bulanan,
        COALESCE(SUM(
            CASE
                WHEN YEAR(tanggal_bayar) = YEAR(CURDATE())
                THEN jumlah_bayar ELSE 0
            END
        ), 0) AS tahunan
    FROM pembayaran
    WHERE status_pembayaran = 'lunas'
    AND tanggal_bayar IS NOT NULL
");

$pendapatan_periode = $pendapatan_periode[0] ?? [];


// Rincian laporan
$data_laporan = $db->sql("
    SELECT
        p.id_penitipan,
        h.nama_hewan,
        h.jenis_hewan,
        u.nama AS nama_pelanggan,
        p.tanggal_masuk,
        p.tanggal_keluar,
        p.total_biaya,
        p.status,
        COALESCE(b.total_bayar, 0) AS total_bayar,
        COALESCE(b.status_bayar, 'belum_bayar') AS status_bayar
    FROM penitipan p
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
    LEFT JOIN (
        SELECT
            id_penitipan,
            SUM(jumlah_bayar) AS total_bayar,
            CASE
                WHEN SUM(CASE WHEN status_pembayaran = 'lunas' THEN 1 ELSE 0 END) > 0
                THEN 'lunas'
                ELSE 'belum_bayar'
            END AS status_bayar
        FROM pembayaran
        GROUP BY id_penitipan
    ) b ON p.id_penitipan = b.id_penitipan
    WHERE DATE(p.tanggal_masuk) BETWEEN ? AND ?
    ORDER BY p.tanggal_masuk DESC
", [$tanggal_awal, $tanggal_akhir]);

// Format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>
<!-- Judul halaman -->
<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Laporan Penitipan</h3>
        <p class="text-muted mb-0">
            Ringkasan aktivitas dan pendapatan PETCORE.
        </p>
    </div>
</div>
<div class="app-content">
    <div class="container-fluid">
        <!-- Filter tanggal -->
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title">Filter Periode Laporan</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="index.php">
                    <input type="hidden" name="page" value="laporan">

                    <div class="row align-items-end">
                        <div class="col-md-4 mb-2">
                            <label>Tanggal Awal</label>
                            <input type="date" name="tanggal_awal"
                                class="form-control"
                                value="<?= htmlspecialchars($tanggal_awal); ?>"
                                required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label>Tanggal Akhir</label>
                            <input type="date" name="tanggal_akhir"
                                class="form-control"
                                value="<?= htmlspecialchars($tanggal_akhir); ?>"
                                required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                            <a href="index.php?page=laporan"
                                class="btn btn-secondary">
                                Reset
                            </a>
                            <button type="button" onclick="window.print()"
                                class="btn btn-success">
                                <i class="bi bi-printer"></i> Cetak
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ringkasan laporan -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3><?= $ringkasan['total_penitipan'] ?? 0; ?></h3>
                        <p>Total Penitipan</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-house-heart"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3><?= $ringkasan['selesai'] ?? 0; ?></h3>
                        <p>Penitipan Selesai</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-warning">
                    <div class="inner">
                        <h3><?= $ringkasan['berlangsung'] ?? 0; ?></h3>
                        <p>Sedang Berlangsung</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-info">
                    <div class="inner">
                        <h4><?= rupiah($ringkasan['total_pendapatan'] ?? 0); ?></h4>
                        <p>Total Pendapatan Lunas</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Ringkasan Pendapatan Berdasarkan Periode -->
        <div class="row">

            <!-- Pendapatan Harian -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?= rupiah($pendapatan_periode['harian'] ?? 0) ?></h3>
                        <p>Pendapatan Hari Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                </div>
            </div>

            <!-- Pendapatan Mingguan -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?= rupiah($pendapatan_periode['mingguan'] ?? 0) ?></h3>
                        <p>Pendapatan Minggu Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                </div>
            </div>

            <!-- Pendapatan Bulanan -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?= rupiah($pendapatan_periode['bulanan'] ?? 0) ?></h3>
                        <p>Pendapatan Bulan Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>

            <!-- Pendapatan Tahunan -->
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?= rupiah($pendapatan_periode['tahunan'] ?? 0) ?></h3>
                        <p>Pendapatan Tahun Ini</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel laporan -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Rincian Data Penitipan</h3>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Pelanggan</th>
                            <th>Nama Hewan</th>
                            <th>Jenis Hewan</th>
                            <th>Tanggal Masuk</th>
                            <th>Tanggal Keluar</th>
                            <th>Total Biaya</th>
                            <th>Pembayaran</th>
                            <th>Status Penitipan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($data_laporan)): ?>
                            <?php $no = 1; ?>
                            <?php foreach ($data_laporan as $row): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($row['nama_pelanggan']); ?></td>
                                    <td><?= htmlspecialchars($row['nama_hewan']); ?></td>
                                    <td><?= htmlspecialchars($row['jenis_hewan']); ?></td>
                                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_masuk'])); ?></td>
                                    <td><?= date('d-m-Y H:i', strtotime($row['tanggal_keluar'])); ?></td>
                                    <td><?= rupiah($row['total_biaya']); ?></td>
                                    <td>
                                        <?= htmlspecialchars(ucfirst($row['status_bayar'])); ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars(ucfirst($row['status'])); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Tidak ada data penitipan pada periode ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>