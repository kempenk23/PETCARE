<?php
// 1. MENGAMBIL DATA STATISTIK DASHBOARD
$statistik = $db->sql("
    SELECT
        (SELECT COUNT(*) 
         FROM users 
         WHERE role = 'user') AS total_pelanggan,

        (SELECT COUNT(*) 
         FROM hewan) AS total_hewan,

        (SELECT COUNT(*) 
         FROM penitipan 
         WHERE status = 'menunggu') AS pengajuan_menunggu,

        (SELECT COUNT(*) 
         FROM penitipan 
         WHERE status = 'berlangsung') AS penitipan_berlangsung,

        (SELECT COALESCE(SUM(jumlah_bayar), 0)
         FROM pembayaran
         WHERE status_pembayaran = 'lunas') AS total_pembayaran
")[0];

// 2. MENGAMBIL 5 DATA PENITIPAN TERBARU
$penitipan_terbaru = $db->sql("
    SELECT
        p.id_penitipan,
        h.nama_hewan,
        h.jenis_hewan,
        u.nama AS nama_pelanggan,
        p.tanggal_masuk,
        p.tanggal_keluar,
        p.status
    FROM penitipan p
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
    ORDER BY p.created_at DESC
    LIMIT 5
");
?>
<main class="app-main">
    
    <!-- HEADER DASHBOARD -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Dashboard PETCARE</h1>
                    <p class="text-secondary mb-0">
                        Selamat datang di halaman admin PETCARE.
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
            <div class="row">

                <!-- TOTAL PELANGGAN -->
                <div class="col-md-6 col-xl-4">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-primary">
                            <i class="bi bi-people"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">
                                Total Pelanggan
                            </span>
                            <span class="info-box-number">
                                <?= $statistik['total_pelanggan']; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- TOTAL HEWAN -->
                <div class="col-md-6 col-xl-4">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-success">
                            <i class="bi bi-heart"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">
                                Total Hewan
                            </span>
                            <span class="info-box-number">
                                <?= $statistik['total_hewan']; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- PENGAJUAN MENUNGGU -->
                <div class="col-md-6 col-xl-4">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">
                                Pengajuan Menunggu
                            </span>
                            <span class="info-box-number">
                                <?= $statistik['pengajuan_menunggu']; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- PENITIPAN BERLANGSUNG -->
                <div class="col-md-6 col-xl-6">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-info">
                            <i class="bi bi-house-heart"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">
                                Penitipan Berlangsung
                            </span>
                            <span class="info-box-number">
                                <?= $statistik['penitipan_berlangsung']; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- TOTAL PEMBAYARAN -->
                <div class="col-md-6 col-xl-6">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon text-bg-danger">
                            <i class="bi bi-wallet2"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">
                                Total Pembayaran Lunas
                            </span>
                            <span class="info-box-number">
                                Rp <?= number_format($statistik['total_pembayaran'], 0, ',', '.'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- TABEL PENITIPAN TERBARU -->
            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">
                        Penitipan Terbaru
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Pelanggan</th>
                                <th>Nama Hewan</th>
                                <th>Jenis Hewan</th>
                                <th>Tanggal Masuk</th>
                                <th>Tanggal Keluar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($penitipan_terbaru)): ?>
                                <?php $no = 1; ?>
                                <?php foreach ($penitipan_terbaru as $data): ?>
                                    <tr>
                                        <td>
                                            <?= $no++; ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($data['nama_pelanggan']); ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($data['nama_hewan']); ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($data['jenis_hewan']); ?>
                                        </td>
                                        <td>
                                            <?= date('d-m-Y H:i', strtotime($data['tanggal_masuk'])); ?>
                                        </td>
                                        <td>
                                            <?= date('d-m-Y H:i', strtotime($data['tanggal_keluar'])); ?>
                                        </td>
                                        <td>
                                            <?php
                                            $warna = [
                                                'menunggu' => 'warning',
                                                'diterima' => 'info',
                                                'berlangsung' => 'success',
                                                'selesai' => 'secondary',
                                                'ditolak' => 'danger'
                                            ];
                                            $status = $data['status'];
                                            $badge = $warna[$status] ?? 'secondary';
                                            ?>
                                            <span class="badge text-bg-<?= $badge ?>">
                                                <?= ucfirst($status); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-3">
                                        Belum ada data penitipan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- INFORMASI DASHBOARD -->
            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">
                        Informasi Dashboard
                    </h3>
                </div>
                <div class="card-body">
                    Selamat datang di sistem PETCARE.
                    Melalui halaman admin, 
                    admin dapat mengelola berbagai aktivitas
                     yang tidak tersedia pada fitur pelanggan, 
                     seperti mengubah data, mengelola penitipan, 
                     serta memantau pembayaran. Anda juga dapat 
                     melihat ringkasan data pelanggan, hewan, 
                     penitipan, dan pembayaran secara keseluruhan 
                     untuk memudahkan pengelolaan layanan PETCARE.
                </div>
            </div>
        </div>
    </div>
</main>
