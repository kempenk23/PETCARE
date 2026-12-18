<?php
// Proses tambah kandang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_kandang'])) {

    $kode = trim($_POST['kode_kandang'] ?? '');
    $nama = trim($_POST['nama_kandang'] ?? '');
    $jenis = trim($_POST['jenis_hewan'] ?? '');
    $idPaket = (int) ($_POST['id_paket'] ?? 0);
    $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
    $status = $_POST['status'] ?? 'tersedia';
    $keterangan = trim($_POST['keterangan'] ?? '');

    // Validasi data
    if ($nama === '' || $jenis === '' || $idPaket <= 0 || $kapasitas < 1) {
        echo "<script>
            alert('Nama kandang, jenis hewan, dan kapasitas wajib diisi dengan benar.');
            window.location.href = 'index.php?page=kandang';
        </script>";
        exit;
    }
    // Memastikan paket tersedia dan masih aktif
    $cekPaket = $db->sql("
        SELECT id_paket
        FROM paket
        WHERE id_paket = ?
        AND status = 'aktif'
        LIMIT 1
    ", [$idPaket]);

    if (empty($cekPaket)) {
        echo "<script>
            alert('Paket tidak ditemukan atau sudah tidak aktif.');
            window.location.href = 'index.php?page=kandang';
        </script>";
        exit;
    }

    // Membuat kode otomatis jika dikosongkan
    if ($kode === '') {
        $kode = 'KDG-' . date('YmdHis');
    }

    // Memastikan kode kandang belum digunakan
    $cekKode = $db->sql(
        "SELECT id_kandang FROM kandang WHERE kode_kandang = ?",
        [$kode]
    );

    if (!empty($cekKode)) {
        echo "<script>
            alert('Kode kandang sudah digunakan. Silakan gunakan kode lain.');
            window.location.href = 'index.php?page=kandang';
        </script>";
        exit;
    }

    // Menyimpan data kandang
    $db->insert('kandang', [
        'kode_kandang' => $kode,
        'nama_kandang' => $nama,
        'jenis_hewan' => $jenis,
        'id_paket' => $idPaket,
        'kapasitas' => $kapasitas,
        'status' => $status,
        'keterangan' => $keterangan
    ]);

    echo "<script>
        alert('Kandang berhasil ditambahkan.');
        window.location.href = 'index.php?page=kandang';
    </script>";
    exit;
}

// PROSES EDIT KANDANG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_kandang'])) {
    $idKandang = (int) ($_POST['id_kandang'] ?? 0);
    $kode = trim($_POST['kode_kandang'] ?? '');
    $nama = trim($_POST['nama_kandang'] ?? '');
    $jenis = trim($_POST['jenis_hewan'] ?? '');
    $idPaket = (int) ($_POST['id_paket'] ?? 0);
    $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $pesan = '';

    // Validasi data wajib
    if (
        $idKandang <= 0 ||
        $kode === '' ||
        $nama === '' ||
        $idPaket <= 0 ||
        $kapasitas <= 0 ||
        !in_array($jenis, ['Kucing', 'Anjing'], true) ||
        !in_array($status, ['tersedia', 'perawatan'], true)
    ) {
        $pesan = 'Data kandang tidak lengkap atau tidak valid.';
    } else {

        // Pastikan kandang tersedia di database
        $kandangLama = $db->sql(
            "SELECT * FROM kandang WHERE id_kandang = ?",
            [$idKandang]
        );
        if (empty($kandangLama)) {
            $pesan = 'Data kandang tidak ditemukan.';
        } else {
            // Periksa kode kandang agar tidak duplikat
            $kodeAda = $db->sql(
                "SELECT id_kandang FROM kandang
                 WHERE kode_kandang = ? AND id_kandang != ?",
                [$kode, $idKandang]
            );

            if (!empty($kodeAda)) {
                $pesan = 'Kode kandang sudah digunakan.';
            } else {

                // Pastikan paket masih aktif
                $paketAda = $db->sql(
                    "SELECT id_paket FROM paket
                     WHERE id_paket = ? AND status = 'aktif'",
                    [$idPaket]
                );

                if (empty($paketAda)) {
                    $pesan = 'Paket tidak ditemukan atau sudah tidak aktif.';
                } else {

                    // Hitung kandang yang sedang digunakan
                    $jumlahTerisi = $db->sql(
                        "SELECT COUNT(*) AS total
                         FROM penitipan
                         WHERE id_kandang = ?
                         AND status IN ('diterima', 'berlangsung')",
                        [$idKandang]
                    );
                    $terisi = (int) ($jumlahTerisi[0]['total'] ?? 0);

                    // Kapasitas tidak boleh lebih kecil dari jumlah terisi
                    if ($kapasitas < $terisi) {
                        $pesan = 'Kapasitas tidak boleh lebih kecil dari jumlah hewan yang sedang dititipkan.';
                    } elseif ($status === 'perawatan' && $terisi > 0) {
                        $pesan = 'Kandang tidak bisa diubah menjadi perawatan karena masih digunakan.';
                    } else {

                        // Simpan perubahan kandang
                        $db->sql(
                            "UPDATE kandang SET
                                kode_kandang = ?,
                                nama_kandang = ?,
                                jenis_hewan = ?,
                                id_paket = ?,
                                kapasitas = ?,
                                status = ?,
                                keterangan = ?
                             WHERE id_kandang = ?",
                            [
                                $kode,
                                $nama,
                                $jenis,
                                $idPaket,
                                $kapasitas,
                                $status,
                                $keterangan,
                                $idKandang
                            ]
                        );

                        $pesan = 'Data kandang berhasil diperbarui.';
                    }
                }
            }
        }
    }
    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = 'index.php?page=kandang';
    </script>";
    exit;
}

$tcari = $_POST['tcari'] ?? '';

// PROSES HAPUS KANDANG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_kandang'])) {
    $idKandang = (int) ($_POST['id_kandang'] ?? 0);

    if ($idKandang <= 0) {
        $pesan = 'ID kandang tidak valid.';
    } else {

        // Pastikan kandang tersedia
        $cekKandang = $db->sql(
            "SELECT id_kandang FROM kandang WHERE id_kandang = ?",
            [$idKandang]
        );

        if (empty($cekKandang)) {
            $pesan = 'Data kandang tidak ditemukan.';
        } else {

            // Periksa apakah kandang pernah digunakan dalam penitipan
            $cekRiwayat = $db->sql(
                "SELECT COUNT(*) AS total
                 FROM penitipan
                 WHERE id_kandang = ?",
                [$idKandang]
            );
            $jumlahRiwayat = (int) ($cekRiwayat[0]['total'] ?? 0);

            if ($jumlahRiwayat > 0) {
                $pesan = 'Kandang tidak dapat dihapus karena sudah memiliki riwayat penitipan.';
            } else {

                // Hapus kandang jika belum pernah digunakan
                $db->sql(
                    "DELETE FROM kandang WHERE id_kandang = ?",
                    [$idKandang]
                );

                $pesan = 'Kandang berhasil dihapus.';
            }
        }
    }
    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = 'index.php?page=kandang';
    </script>";
    exit;
}
if (empty($tcari)) {
    $data = $db->sql("
        SELECT k.*, pk.nama_paket,
            (
                SELECT COUNT(*)
                FROM penitipan p
                WHERE p.id_kandang = k.id_kandang
                AND p.status IN ('diterima', 'berlangsung')
            ) AS jumlah_terisi
        FROM kandang k
        LEFT JOIN paket pk ON k.id_paket = pk.id_paket
        ORDER BY k.id_kandang DESC
    ");
} else {
    $data = $db->sql("
        SELECT k.*, pk.nama_paket,
            (
                SELECT COUNT(*)
                FROM penitipan p
                WHERE p.id_kandang = k.id_kandang
                AND p.status IN ('diterima', 'berlangsung')
            ) AS jumlah_terisi
        FROM kandang k
        LEFT JOIN paket pk ON k.id_paket = pk.id_paket
        WHERE k.kode_kandang LIKE ?
            OR k.nama_kandang LIKE ?
            OR k.jenis_hewan LIKE ?
            OR k.status LIKE ?
        ORDER BY k.id_kandang DESC
    ", [
        "%$tcari%",
        "%$tcari%",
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
                    <h1 class="mb-0 fs-3">Data Kandang</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">Home</li>
                            <li class="breadcrumb-item active">Data Kandang</li>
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
                            <div style="
                                display: flex;
                                align-items: center;
                                width: 100%;
                            ">
                                <h3 style="margin: 0; font-size: 18px;">
                                    Daftar Kandang
                                </h3>
                                <button type="button"
                                    class="btn btn-success"
                                    style="margin-left: auto;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTambahKandang">

                                    <i class="bi bi-plus-lg"></i>
                                    Tambah Kandang
                                </button>
                            </div>
                        </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Kode Kandang</th>
                                            <th>Nama Kandang</th>
                                            <th>Jenis Hewan</th>
                                            <th>Paket</th>
                                            <th>Kapasitas</th>
                                            <th>Okupansi</th>
                                            <th>Keterangan</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = 0;
                                        foreach ($data as $d) {
                                            $no++;
                                            $kapasitas = (int) $d['kapasitas'];
                                            $terisi = (int) $d['jumlah_terisi'];
                                            $persentase = $kapasitas > 0
                                                ? min(100, round(($terisi / $kapasitas) * 100))
                                                : 0;

                                            // Status kandang otomatis
                                            if ($d['status'] === 'perawatan') {
                                                $statusTampil = 'Perawatan';
                                                $warna = 'warning';
                                            } elseif ($terisi >= $kapasitas) {
                                                $statusTampil = 'Penuh';
                                                $warna = 'danger';
                                            } else {
                                                $statusTampil = 'Tersedia';
                                                $warna = 'success';
                                            }
                                        ?>
                                            <tr>
                                                <td><?= $no; ?></td>
                                                <td><?= htmlspecialchars($d['kode_kandang']); ?></td>
                                                <td><?= htmlspecialchars($d['nama_kandang']); ?></td>
                                                <td><?= htmlspecialchars($d['jenis_hewan']); ?></td>
                                                <td><?= htmlspecialchars($d['nama_paket'] ?? '-'); ?></td>
                                                <td><?= $d['kapasitas']; ?> ekor</td>
                                                <td style="min-width: 170px;">
                                                    <div class="d-flex justify-content-between mb-1">
                                                        <small><?=$terisi; ?> terisi</small>
                                                        <small><?=$persentase; ?>%</small>
                                                    </div>
                                                    <div class="progress" style="height: 8px;">
                                                        <div class="progress-bar bg-success"
                                                            role="progressbar"
                                                            style="width: <?= $persentase; ?>%;">
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($d['keterangan'] ?? '-'); ?></td>
                                                <td>
                                                    <span class="badge text-bg-<?= $warna; ?>">
                                                        <?= $statusTampil; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <!--edit kandang-->
                                                    <button
                                                        type="button"
                                                        class="btn btn-warning btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEditKandang<?= $d['id_kandang']; ?>">
                                                        <i class="bi bi-pencil-square"></i> Edit
                                                    </button>
                                                    <form method="POST" class="d-inline"
                                                        onsubmit="return confirm('apakah kamu yakin ingin menghapus kandang ini?');">
                                                        <input type="hidden" name="id_kandang"
                                                            value="<?= $d['id_kandang']; ?>">
                                                        <button type="submit"
                                                            name="hapus_kandang"
                                                            class="btn btn-danger btn-sm">
                                                            <i class="bi bi-trash"></i> Hapus
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                        if ($no == 0) {
                                        ?>
                                            <tr>
                                                <td colspan="10" class="text-center">
                                                    Data kandang belum tersedia.
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                            <p class="mt-3">
                                Total kandang: <b><?= $no; ?></b>
                            </p>
                        </div>
                        <div class="card-footer"></div>
                        <!-- Modal Tambah Kandang -->
                        <div class="modal fade" id="modalTambahKandang" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Tambah Kandang</h5>
                                            <button type="button" class="btn-close"
                                                data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Kode Kandang</label>
                                                <input type="text"
                                                    name="kode_kandang"
                                                    class="form-control"
                                                    placeholder="Otomatis jika kosong">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Nama Kandang</label>
                                                <input type="text"
                                                    name="nama_kandang"
                                                    class="form-control"
                                                    required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Jenis Hewan</label>
                                                <select name="jenis_hewan"
                                                    class="form-select"
                                                    required>
                                                    <option value="">Pilih jenis hewan</option>
                                                    <option value="Anjing">Anjing</option>
                                                    <option value="Kucing">Kucing</option>
                                                </select>
                                                <small class="text-muted">
                                                    Harus sama dengan jenis hewan yang ditempatkan.
                                                </small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Paket Penitipan</label>
                                                <select name="id_paket" class="form-select" required>
                                                    <option value="">Pilih paket penitipan</option>

                                                    <?php
                                                    $paketAktif = $db->sql("
                                                        SELECT id_paket, nama_paket
                                                        FROM paket
                                                        WHERE status = 'aktif'
                                                        ORDER BY nama_paket ASC
                                                    ");

                                                    foreach ($paketAktif as $pk) {
                                                    ?>
                                                        <option value="<?= (int) $pk['id_paket']; ?>">
                                                            <?= htmlspecialchars($pk['nama_paket']); ?>
                                                        </option>
                                                    <?php } ?>
                                                </select>
                                                <small class="text-muted">
                                                    Pilih paket yang sesuai dengan layanan kandang.
                                                </small>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Kapasitas</label>
                                                <input type="number"
                                                    name="kapasitas"
                                                    class="form-control"
                                                    min="1"
                                                    required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="tersedia">Tersedia</option>
                                                    <option value="perawatan">Perawatan</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Keterangan</label>
                                                <textarea name="keterangan"
                                                    class="form-control"
                                                    rows="3"
                                                    placeholder="Lokasi, fasilitas, atau catatan kandang."></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button"
                                                class="btn btn-secondary"
                                                data-bs-dismiss="modal">
                                                Batal
                                            </button>
                                            <button type="submit"
                                                name="tambah_kandang"
                                                class="btn btn-success">
                                                Simpan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Modal Edit Kandang -->
<?php foreach ($data as $dEdit): ?>
<div class="modal fade" id="modalEditKandang<?= $dEdit['id_kandang']; ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kandang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_kandang"
                        value="<?= $dEdit['id_kandang']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Kode Kandang</label>
                        <input type="text" name="kode_kandang"
                            class="form-control"
                            value="<?= htmlspecialchars($dEdit['kode_kandang']); ?>"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Kandang</label>
                        <input type="text" name="nama_kandang"
                            class="form-control"
                            value="<?= htmlspecialchars($dEdit['nama_kandang']); ?>"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Hewan</label>
                        <select name="jenis_hewan" class="form-select" required>
                            <option value="Kucing"
                                <?= $dEdit['jenis_hewan'] === 'Kucing' ? 'selected' : ''; ?>>
                                Kucing
                            </option>
                            <option value="Anjing"
                                <?= $dEdit['jenis_hewan'] === 'Anjing' ? 'selected' : ''; ?>>
                                Anjing
                            </option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Paket</label>
                        <select name="id_paket" class="form-select" required>
                            <option value="">Pilih Paket</option>
                            <?php foreach ($paketAktif as $paket): ?>
                                <option value="<?= $paket['id_paket']; ?>"
                                    <?= $dEdit['id_paket'] == $paket['id_paket'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($paket['nama_paket']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kapasitas (ekor)</label>
                        <input type="number" name="kapasitas"
                            class="form-control"
                            min="1"
                            value="<?= $dEdit['kapasitas']; ?>"
                            required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="tersedia"
                                <?= $dEdit['status'] === 'tersedia' ? 'selected' : ''; ?>>
                                Tersedia
                            </option>
                            <option value="perawatan"
                                <?= $dEdit['status'] === 'perawatan' ? 'selected' : ''; ?>>
                                Perawatan
                            </option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control"
                            rows="3"><?= htmlspecialchars($dEdit['keterangan'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_kandang"
                        class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
</main>
