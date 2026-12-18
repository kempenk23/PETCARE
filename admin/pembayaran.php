<?php
// Proses konfirmasi pembayaran oleh admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_bayar'])) {
    $idPembayaran = (int) ($_POST['id_pembayaran'] ?? 0);
    if ($idPembayaran > 0) {

        // Mengubah status pembayaran menjadi lunas
        $db->sql("
            UPDATE pembayaran
            SET status_pembayaran = 'lunas',
                tanggal_bayar = NOW()
            WHERE id_pembayaran = ?
              AND status_pembayaran = 'menunggu'
        ", [$idPembayaran]);
    }

    // Kembali ke halaman pembayaran
    echo "<script>
        alert('Pembayaran berhasi dikonfirmasi dan dinyatakan lunas');
        window.location.href='index.php?page=pembayaran';
    </script>";
    exit;
}

// Filter status pembayaran
$status_filter = $_GET['status'] ?? '';
$status_valid = ['belum_bayar', 'menunggu', 'lunas'];
if (!in_array($status_filter, $status_valid, true)) {
    $status_filter = '';
}

// Ringkasan pembayaran
$ringkasan = $db->sql("
    SELECT
        COUNT(*) AS total_transaksi,
        SUM(CASE WHEN status_pembayaran = 'lunas' THEN 1 ELSE 0 END) AS lunas,
        SUM(CASE WHEN status_pembayaran = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status_pembayaran = 'belum_bayar' THEN 1 ELSE 0 END) AS belum_bayar,
        COALESCE(SUM(
            CASE WHEN status_pembayaran = 'lunas'
            THEN jumlah_bayar ELSE 0 END
        ), 0) AS total_pendapatan
    FROM pembayaran
");

$ringkasan = $ringkasan[0] ?? [];

// Mengambil data pembayaran
$sql = "
    SELECT
        pb.id_pembayaran,
        pb.id_penitipan,
        pb.jumlah_bayar,
        pb.metode_pembayaran,
        pb.status_pembayaran,
        pb.tanggal_bayar,
        p.total_biaya,
        h.nama_hewan,
        h.jenis_hewan,
        u.nama AS nama_pelanggan
    FROM pembayaran pb
    JOIN penitipan p ON pb.id_penitipan = p.id_penitipan
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
";
$params = [];

if ($status_filter !== '') {
    $sql .= " WHERE pb.status_pembayaran = ?";
    $params[] = $status_filter;
}
$sql .= " ORDER BY pb.created_at DESC";
$data_pembayaran = $db->sql($sql, $params);

// Format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!-- Judul halaman -->
<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Data Pembayaran</h3>
        <p class="text-muted mb-0">
            Kelola dan pantau transaksi pembayaran penitipan hewan.
        </p>
    </div>
</div>
<div class="app-content">
    <div class="container-fluid">

        <!-- Ringkasan pembayaran -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3><?= $ringkasan['total_transaksi'] ?? 0; ?></h3>
                        <p>Total Transaksi</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-success">
                    <div class="inner">
                        <h3><?= $ringkasan['lunas'] ?? 0; ?></h3>
                        <p>Pembayaran Lunas</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-warning">
                    <div class="inner">
                        <h3><?= $ringkasan['menunggu'] ?? 0; ?></h3>
                        <p>Menunggu Pembayaran</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-info">
                    <div class="inner">
                        <h4><?= formatRupiah($ringkasan['total_pendapatan'] ?? 0); ?></h4>
                        <p>Total Pembayaran Lunas</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel pembayaran -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Daftar Transaksi Pembayaran</h3>
            </div>
            <div class="card-body">

                <!-- Filter status -->
                <form method="GET" action="index.php" class="mb-3">
                    <input type="hidden" name="page" value="pembayaran">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Filter Status</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="belum_bayar"
                                    <?= $status_filter == 'belum_bayar' ? 'selected' : ''; ?>>
                                    Belum Bayar
                                </option>
                                <option value="menunggu"
                                    <?= $status_filter == 'menunggu' ? 'selected' : ''; ?>>
                                    Menunggu
                                </option>
                                <option value="lunas"
                                    <?= $status_filter == 'lunas' ? 'selected' : ''; ?>>
                                    Lunas
                                </option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Filter
                            </button>
                            <a href="index.php?page=pembayaran"
                                class="btn btn-secondary">
                                Reset
                            </a>
                        </div>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Pembayaran</th>
                                <th>Pelanggan</th>
                                <th>Nama Hewan</th>
                                <th>Total Biaya</th>
                                <th>Jumlah Bayar</th>
                                <th>Metode</th>
                                <th>Tanggal Bayar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($data_pembayaran)): ?>
                                <?php $no = 1; ?>
                                <?php foreach ($data_pembayaran as $row): ?>
                                    <tr>
                                        <td><?= $no++; ?></td>
                                        <td><?= $row['id_pembayaran']; ?></td>
                                        <td><?= htmlspecialchars($row['nama_pelanggan']); ?></td>
                                        <td>
                                            <?= htmlspecialchars($row['nama_hewan']); ?>
                                            <small class="text-muted d-block">
                                                <?= htmlspecialchars($row['jenis_hewan']); ?>
                                            </small>
                                        </td>
                                        <td><?= formatRupiah($row['total_biaya']); ?></td>
                                        <td><?= formatRupiah($row['jumlah_bayar']); ?></td>
                                        <td>
                                            <?= htmlspecialchars($row['metode_pembayaran'] ?? '-'); ?>
                                        </td>
                                        <td>
                                            <?= $row['tanggal_bayar']
                                                ? date('d-m-Y H:i', strtotime($row['tanggal_bayar']))
                                                : '-'; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status_pembayaran'] == 'lunas'): ?>
                                                <span class="badge text-bg-success">Lunas</span>
                                            <?php elseif ($row['status_pembayaran'] == 'menunggu'): ?>
                                                <span class="badge text-bg-warning">Menunggu</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-danger">Belum Bayar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status_pembayaran'] === 'menunggu'): ?>

                                                <form method="POST" action="index.php?page=pembayaran"
                                                    onsubmit="return confirm('Apakah Anda yakin ingin mengonfirmasi pembayaran ini?');">

                                                    <input type="hidden"
                                                        name="id_pembayaran"
                                                        value="<?= (int) $row['id_pembayaran']; ?>">

                                                    <button type="submit"
                                                            name="konfirmasi_bayar"
                                                            value="1"
                                                            class="btn btn-success btn-sm">

                                                        <i class="bi bi-check-circle"></i>
                                                        Konfirmasi

                                                    </button>
                                                </form>

                                            <?php elseif ($row['status_pembayaran'] === 'lunas'): ?>

                                                <span class="text-success">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    Selesai
                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted">Belum ada pembayaran</span>

                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted">
                                        Belum ada data pembayaran.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>