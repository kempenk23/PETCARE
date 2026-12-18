<?php
// FILTER STATUS PENITIPAN
$allowedStatus = [
    'menunggu',
    'diterima',
    'berlangsung',
    'selesai',
    'ditolak'
];
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = '';
}
// RINGKASAN RIWAYAT PENITIPAN
$ringkasan = $db->sql("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN p.status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
        COALESCE(SUM(
             CASE
                 WHEN p.status != 'ditolak'
                 THEN p.total_biaya
                 ELSE 0 END ), 0) AS biaya,
        COALESCE(SUM(
            CASE
                WHEN p.status != 'ditolak' THEN (
                    SELECT COALESCE(SUM(b.jumlah_bayar), 0)
                    FROM pembayaran b
                    WHERE b.id_penitipan = p.id_penitipan
                    AND b.status_pembayaran = 'lunas'
            )
            ELSE 0
         END
        ), 0) AS dibayar
    FROM penitipan p
    JOIN hewan h ON h.id_hewan = p.id_hewan
    WHERE h.id_user = ?
", [$idUser]);
$stat = $ringkasan[0] ?? [
    'total' => 0,
    'selesai' => 0,
    'biaya' => 0,
    'dibayar' => 0
];

// MENGAMBIL DATA RIWAYAT PENITIPAN
$sql = "
    SELECT
        p.*,
        h.nama_hewan,
        h.jenis_hewan,
        pk.nama_paket,
        (
            SELECT b.status_pembayaran
            FROM pembayaran b
            WHERE b.id_penitipan = p.id_penitipan
            ORDER BY b.id_pembayaran DESC
            LIMIT 1
        ) AS status_pembayaran,
        (
            SELECT b.jumlah_bayar
            FROM pembayaran b
            WHERE b.id_penitipan = p.id_penitipan
            ORDER BY b.id_pembayaran DESC
            LIMIT 1
        ) AS jumlah_bayar,
        (
            SELECT COUNT(*)
            FROM pemantauan m
            WHERE m.id_penitipan = p.id_penitipan
        ) AS jml_pemantauan
    FROM penitipan p
    JOIN hewan h ON h.id_hewan = p.id_hewan
    LEFT JOIN paket pk ON pk.id_paket = p.id_paket
    WHERE h.id_user = ?
";
$params = [$idUser];

if ($statusFilter !== '') {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY p.id_penitipan DESC";
$rows = $db->sql($sql, $params);

// FORMAT RUPIAH
function formatRupiahRiwayat($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}
// INFORMASI STATUS PENITIPAN
function infoStatusRiwayat($status)
{
    $statusList = [
        'menunggu' => [
            'label' => 'Menunggu',
            'class' => 'warning'
        ],
        'diterima' => [
            'label' => 'Diterima',
            'class' => 'info'
        ],
        'berlangsung' => [
            'label' => 'Berlangsung',
            'class' => 'success'
        ],
        'selesai' => [
            'label' => 'Selesai',
            'class' => 'primary'
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'class' => 'danger'
        ]
    ];
    return $statusList[$status] ?? [
        'label' => ucfirst($status),
        'class' => 'secondary'
    ];
}

// INFORMASI STATUS PEMBAYARAN
function infoPembayaranRiwayat($status)
{
    $statusList = [
        'belum_bayar' => [
            'label' => 'Belum Bayar',
            'class' => 'danger'
        ],
        'menunggu' => [
            'label' => 'Menunggu',
            'class' => 'warning'
        ],
        'lunas' => [
            'label' => 'Lunas',
            'class' => 'success'
        ]
    ];
    return $statusList[$status] ?? [
        'label' => ucfirst($status),
        'class' => 'secondary'
    ];
}
?>
    <!--JUDUL HALAMAN-->

<div class="app-content-header">
    <div class="container-fluid">
        <h3 class="mb-0">Riwayat Penitipan</h3>
        <p class="text-muted mb-0">
            Seluruh transaksi penitipan yang pernah Anda ajukan.
        </p>
    </div>
</div>


<div class="app-content">
    <div class="container-fluid">

            <!--RINGKASAN RIWAYAT-->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-primary">
                    <div class="inner">
                        <h3><?= (int) $stat['total']; ?></h3>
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
                        <h3><?= (int) $stat['selesai']; ?></h3>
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
                        <h4><?= formatRupiahRiwayat($stat['biaya']); ?></h4>
                        <p>Total Biaya Penitipan</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="small-box text-bg-info">
                    <div class="inner">
                        <h4><?= formatRupiahRiwayat($stat['dibayar']); ?></h4>
                        <p>Total Sudah Dibayar</p>
                    </div>
                    <div class="small-box-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>
        </div>

            <!--TABEL RIWAYAT PENITIPAN-->
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h3 class="card-title">
                    <i class="bi bi-clock-history me-2 text-success"></i>
                    Riwayat Transaksi
                </h3>
                <a href="index.php?page=ajukan-penitipan"
                    class="btn btn-sm btn-primary">
                    <i class="bi bi-calendar2-plus me-1"></i>
                    Ajukan Baru
                </a>
            </div>
            <div class="card-body">

                <!-- FILTER STATUS -->
                <form method="get" action="index.php" class="mb-3">
                    <input type="hidden" name="page" value="riwayat">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label">Filter Status</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <?php foreach ($allowedStatus as $status): ?>
                                    <?php $info = infoStatusRiwayat($status); ?>
                                    <option value="<?= htmlspecialchars($status); ?>"
                                        <?= $statusFilter === $status ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($info['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i>
                                Filter
                            </button>
                            <?php if ($statusFilter !== ''): ?>
                                <a href="index.php?page=riwayat"
                                    class="btn btn-secondary">
                                    Reset
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>

                <!-- TABEL -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hewan</th>
                                <th>Periode</th>
                                <th>Durasi</th>
                                <th>Paket</th>
                                <th>Biaya</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th>Pemantauan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rows)): ?>
                                <?php foreach ($rows as $row): ?>
                                    <?php
                                    $st = infoStatusRiwayat($row['status']);
                                    $bayar = !empty($row['status_pembayaran'])
                                        ? infoPembayaranRiwayat($row['status_pembayaran'])
                                        : null;
                                    ?>
                                    <tr>
                                        <td class="fw-semibold text-nowrap">
                                            #<?= (int) $row['id_penitipan']; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-capitalize">
                                                <?= htmlspecialchars($row['nama_hewan']); ?>
                                            </div>
                                            <small class="text-muted text-capitalize">
                                                <?= htmlspecialchars($row['jenis_hewan']); ?>
                                            </small>
                                        </td>
                                        <td class="small text-nowrap">
                                            <?= date('d-m-Y H:i', strtotime($row['tanggal_masuk'])); ?>
                                            <br>
                                            <span class="text-secondary">
                                                s.d.
                                                <?= date('d-m-Y H:i', strtotime($row['tanggal_keluar'])); ?>
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            <?= (int) $row['durasi']; ?>
                                            <?= htmlspecialchars($row['jenis_durasi']); ?>
                                        </td>
                                        <td class="small">
                                            <?= htmlspecialchars($row['nama_paket'] ?? '-'); ?>
                                        </td>
                                        <td class="text-nowrap fw-semibold">
                                            <?= formatRupiahRiwayat($row['total_biaya']); ?>
                                        </td>
                                        <td>
                                            <span class="badge text-bg-<?= $st['class']; ?>">
                                                <?= htmlspecialchars($st['label']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($bayar): ?>
                                                <span class="badge text-bg-<?= $bayar['class']; ?>">
                                                    <?= htmlspecialchars($bayar['label']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-secondary small">
                                                    -
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <?php if ((int) $row['jml_pemantauan'] > 0): ?>
                                                <a href="index.php?page=pemantauan&hewan=<?= (int) $row['id_hewan']; ?>">
                                                    <i class="bi bi-clipboard2-pulse me-1"></i>
                                                    <?= (int) $row['jml_pemantauan']; ?> catatan
                                                </a>
                                            <?php else: ?>
                                                <span class="text-secondary small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                        Belum ada riwayat penitipan
                                        <?= $statusFilter !== ''
                                            ? 'dengan status tersebut'
                                            : ''; ?>.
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