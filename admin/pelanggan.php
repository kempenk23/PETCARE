<?php
$tcari = $_POST['tcari'] ?? '';

if (empty($tcari)) {
    $data = $db->sql("
        SELECT
            u.id_user,
            u.nama,
            u.email,
            u.created_at,
            COUNT(h.id_hewan) AS jumlah_hewan
        FROM users u
        LEFT JOIN hewan h ON u.id_user = h.id_user
        WHERE u.role = 'user'
        GROUP BY u.id_user, u.nama, u.email, u.created_at
        ORDER BY u.created_at DESC
    ");
} else {
    $data = $db->sql("
        SELECT
            u.id_user,
            u.nama,
            u.email,
            u.created_at,
            COUNT(h.id_hewan) AS jumlah_hewan
        FROM users u
        LEFT JOIN hewan h ON u.id_user = h.id_user
        WHERE u.role = 'user'
        AND (u.nama LIKE ? OR u.email LIKE ?)
        GROUP BY u.id_user, u.nama, u.email, u.created_at
        ORDER BY u.created_at DESC
    ", [
        "%$tcari%",
        "%$tcari%"
    ]);
}
?>

<main class="app-main">
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Data Pelanggan</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">Home</li>
                            <li class="breadcrumb-item active">Data Pelanggan</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daftar Pelanggan</h3>
                        </div>
                        <div class="card-body">
                            <form method="post" action="">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <input
                                            type="text"
                                            name="tcari"
                                            class="form-control"
                                            placeholder="Cari nama atau email pelanggan"
                                            value="<?= htmlspecialchars($tcari); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-success">
                                            Cari
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Pelanggan</th>
                                            <th>Nama Pelanggan</th>
                                            <th>Email</th>
                                            <th>Jumlah Hewan</th>
                                            <th>Tanggal Registrasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 0;

                                        foreach ($data as $d) {
                                            $no++;
                                        ?>
                                            <tr>
                                                <td><?= $no; ?></td>
                                                <td><?= $d['id_user']; ?></td>
                                                <td><?= htmlspecialchars($d['nama']); ?></td>
                                                <td><?= htmlspecialchars($d['email']); ?></td>
                                                <td><?= $d['jumlah_hewan']; ?> ekor</td>
                                                <td><?= date('d-m-Y', strtotime($d['created_at'])); ?></td>
                                            </tr>
                                        <?php
                                        }

                                        if ($no == 0) {
                                        ?>
                                            <tr>
                                                <td colspan="6" class="text-center">
                                                    Data pelanggan tidak ditemukan.
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                            <p class="mt-3">
                                Total pelanggan ditemukan: <b><?= $no; ?></b>
                            </p>
                        </div>
                        <div class="card-footer"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>
