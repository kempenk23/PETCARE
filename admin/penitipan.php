<?php
// Proses aksi admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $idPenitipan = (int) ($_POST['id_penitipan'] ?? 0);
    $aksi = $_POST['aksi'];
    $pesan = '';

    if ($idPenitipan > 0) {

        // KONFIRMASI PENITIPAN
        if ($aksi === 'konfirmasi') {
            $idKandang = (int) ($_POST['id_kandang'] ?? 0);

            // Mengambil data penitipan dan jenis hewan
            $dataPenitipan = $db->sql("
                SELECT p.total_biaya, p.id_paket, h.jenis_hewan
                FROM penitipan p
                JOIN hewan h ON p.id_hewan = h.id_hewan
                WHERE p.id_penitipan = ?
                  AND p.status = 'menunggu'
            ", [$idPenitipan]);

            if (empty($dataPenitipan)) {
                $pesan = 'Data penitipan tidak ditemukan atau sudah diproses.';
            } elseif ($idKandang <= 0) {
                $pesan = 'Silakan pilih kandang terlebih dahulu.';
            } else {
                $jenisHewan = $dataPenitipan[0]['jenis_hewan'];
                $idPaketPenitipan = (int) $dataPenitipan[0]['id_paket'];

                // Memeriksa kandang dan menghitung okupansi
                $cekKandang = $db->sql("
                    SELECT k.*,
                        (
                            SELECT COUNT(*)
                            FROM penitipan p
                            WHERE p.id_kandang = k.id_kandang
                              AND p.status IN ('diterima', 'berlangsung')
                        ) AS jumlah_terisi
                    FROM kandang k
                    WHERE k.id_kandang = ?
                      AND LOWER(k.jenis_hewan) = LOWER(?)
                      AND k.id_paket = ?
                      AND k.status <> 'perawatan'
                    LIMIT 1
                ", [$idKandang, $jenisHewan, $idPaketPenitipan]);

                if (empty($cekKandang)) {
                    $pesan = 'Kandang tidak sesuai dengan jenis hewan atau sedang dalam perawatan.';
                } else {
                    $kapasitas = (int) $cekKandang[0]['kapasitas'];
                    $terisi = (int) $cekKandang[0]['jumlah_terisi'];

                    if ($kapasitas <= 0 || $terisi >= $kapasitas) {
                        $pesan = 'Kandang sudah penuh. Silakan pilih kandang lain.';
                    } else {

                        // Menyimpan kandang dan mengonfirmasi penitipan
                        $db->sql("
                            UPDATE penitipan
                            SET id_kandang = ?,
                                status = 'diterima'
                            WHERE id_penitipan = ?
                              AND status = 'menunggu'
                              AND id_kandang IS NULL
                        ", [$idKandang, $idPenitipan]);

                        // Membuat pembayaran jika belum tersedia
                        $cekPembayaran = $db->sql("
                            SELECT id_pembayaran
                            FROM pembayaran
                            WHERE id_penitipan = ?
                            LIMIT 1
                        ", [$idPenitipan]);

                        if (empty($cekPembayaran)) {
                            $db->insert('pembayaran', [
                                'id_penitipan' => $idPenitipan,
                                'jumlah_bayar' => $dataPenitipan[0]['total_biaya'],
                                'metode_pembayaran' => null,
                                'status_pembayaran' => 'belum_bayar',
                                'tanggal_bayar' => null
                            ]);
                        }
                        $pesan = 'Penitipan berhasil dikonfirmasi dan kandang berhasil ditentukan.';
                    }
                }
            }

        // MEMBATALKAN PENITIPAN
        } elseif ($aksi === 'batalkan') {
            $db->sql("
                UPDATE penitipan
                SET status = 'ditolak'
                WHERE id_penitipan = ?
                  AND status = 'menunggu'
            ", [$idPenitipan]);
            $pesan = 'Pengajuan penitipan berhasil dibatalkan.';

        // MENYELESAIKAN PENITIPAN
        } elseif ($aksi === 'selesaikan') {
            $db->sql("
                UPDATE penitipan
                SET status = 'selesai'
                WHERE id_penitipan = ?
                  AND status IN ('diterima', 'berlangsung')
            ", [$idPenitipan]);
            $pesan = 'Penitipan berhasil diselesaikan.';
        }
    }
    echo '<script>
        alert(' . json_encode($pesan) . ');
        window.location.replace("index.php?page=penitipan");
    </script>';
    exit;
}

// PENCARIAN DATA PENITIPAN
$tcari = $_GET['tcari'] ?? '';
$sql = "
    SELECT
        p.*,
        h.nama_hewan,
        h.jenis_hewan,
        h.ras,
        h.umur,
        h.satuan_umur,
        h.jenis_kelamin,
        h.catatan AS catatan_hewan,
        u.nama AS nama_pelanggan,
        u.email,
        pk.nama_paket,
        pk.harga AS harga_paket,
        k.kode_kandang,
        k.nama_kandang
    FROM penitipan p
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
    LEFT JOIN paket pk ON p.id_paket = pk.id_paket
    LEFT JOIN kandang k ON p.id_kandang = k.id_kandang
";

if (!empty($tcari)) {
    $sql .= "
        WHERE h.nama_hewan LIKE ?
        OR u.nama LIKE ?
        OR p.status LIKE ?
    ";
    $data = $db->sql($sql . " ORDER BY p.created_at DESC", [
        "%$tcari%",
        "%$tcari%",
        "%$tcari%"
    ]);
} else {
    $data = $db->sql($sql . " ORDER BY p.created_at DESC");
}    
    //MENGAMBIL DATA KANDANG DAN OKUPANSI
    $daftarKandang = $db->sql("
        SELECT k.*,
            (
                SELECT COUNT(*)
                FROM penitipan p
                WHERE p.id_kandang = k.id_kandang
                    AND p.status IN ('diterima', 'berlangsung')
            ) AS jumlah_terisi
        FROM kandang k
        ORDER BY k.nama_kandang ASC
    ");


// FUNGSI FORMAT TAMPILAN
function formatTanggalPenitipan($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }

    return date('d-m-Y H:i', strtotime($tanggal));
}
function formatRupiahPenitipan($nominal)
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}
?>

<!--HEADER HALAMAN-->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Data Penitipan</h1>
            </div>

            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">Home</li>
                        <li class="breadcrumb-item active">Data Penitipan</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<!--KONTEN HALAMAN-->
<div class="app-content">
    <div class="container-fluid">
        <?php if (isset($_GET['aksi'])) { ?>
            <div class="alert alert-success alert-dismissible fade show">
                Aksi penitipan berhasil diproses.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php } ?>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Penitipan Hewan</h3>
                    </div>
                    <div class="card-body">

                        <!-- FORM PENCARIAN -->
                        <form method="get" action="index.php">
                            <input type="hidden" name="page" value="penitipan">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <input
                                        type="text"
                                        name="tcari"
                                        class="form-control"
                                        placeholder="Cari nama hewan, pemilik, atau status"
                                        value="<?= htmlspecialchars($tcari); ?>">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-search"></i> Cari
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- TABEL PENITIPAN -->
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>ID Penitipan</th>
                                        <th>Nama Hewan</th>
                                        <th>Jenis Hewan</th>
                                        <th>Nama Pemilik</th>
                                        <th>Tanggal Masuk</th>
                                        <th>Tanggal Keluar</th>
                                        <th>Durasi</th>
                                        <th>Total Biaya</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = 0;
                                    foreach ($data as $d) {
                                        $no++;
                                        $warna = 'secondary';

                                        if ($d['status'] === 'menunggu') {
                                            $warna = 'warning';
                                        } elseif ($d['status'] === 'diterima') {
                                            $warna = 'info';
                                        } elseif ($d['status'] === 'berlangsung') {
                                            $warna = 'success';
                                        } elseif ($d['status'] === 'selesai') {
                                            $warna = 'primary';
                                        } elseif ($d['status'] === 'ditolak') {
                                            $warna = 'danger';
                                        }
                                        $idModal = 'detailModal' . $d['id_penitipan'];
                                    ?>
                                        <tr>
                                            <td><?= $no; ?></td>

                                            <td>
                                                #<?= (int) $d['id_penitipan']; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['nama_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['jenis_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['nama_pelanggan']); ?>
                                            </td>
                                            <td>
                                                <?= formatTanggalPenitipan($d['tanggal_masuk']); ?>
                                            </td>
                                            <td>
                                                <?= formatTanggalPenitipan($d['tanggal_keluar']); ?>
                                            </td>
                                            <td>
                                                <?= (int) $d['durasi']; ?>
                                                <?= htmlspecialchars($d['jenis_durasi']); ?>
                                            </td>
                                            <td>
                                                <?= formatRupiahPenitipan($d['total_biaya']); ?>
                                            </td>
                                            <td>
                                                <span class="badge text-bg-<?= $warna; ?>">
                                                    <?= ucfirst($d['status']); ?>
                                                </span>
                                            </td>

                                            <!-- KOLOM AKSI -->
                                            <td style="min-width: 115px;">

                                                <!-- TOMBOL DETAIL -->
                                                <button
                                                    type="button"
                                                    class="btn btn-outline-info btn-sm mb-1"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#<?= $idModal; ?>">
                                                    Detail
                                                </button>
                                                <?php if ($d['status'] === 'menunggu') { ?>
                                                                                               
                                                    <!-- TOMBOL KONFIRMASI -->
                                                    <form method="post" class="mb-2"
                                                        onsubmit="return confirm('Konfirmasi penitipan dan gunakan kandang yang dipilih?')">

                                                        <input type="hidden" name="id_penitipan"
                                                            value="<?= (int) $d['id_penitipan']; ?>">

                                                        <input type="hidden" name="aksi" value="konfirmasi">

                                                        <select name="id_kandang"
                                                            class="form-select form-select-sm mb-2"
                                                            required>

                                                            <option value="">Pilih Kandang</option>

                                                            <?php
                                                            $adaKandang = false;

                                                            foreach ($daftarKandang as $k) {
                                                                $jenisSesuai = strtolower(trim($k['jenis_hewan']))
                                                                    === strtolower(trim($d['jenis_hewan']));
                                                                $paketSesuai = (int) $k['id_paket']
                                                                    === (int) $d['id_paket'];

                                                                $kapasitas = (int) $k['kapasitas'];
                                                                $terisi = (int) $k['jumlah_terisi'];

                                                                $tersedia = $kapasitas > 0
                                                                    && $terisi < $kapasitas;

                                                                $bukanPerawatan = $k['status'] !== 'perawatan';

                                                                if ($jenisSesuai && $paketSesuai && $tersedia && $bukanPerawatan) {
                                                                    $adaKandang = true;
                                                            ?>
                                                                    <option value="<?= (int) $k['id_kandang']; ?>">
                                                                        <?= htmlspecialchars($k['kode_kandang']); ?>
                                                                        -
                                                                        <?= htmlspecialchars($k['nama_kandang']); ?>
                                                                        (Sisa <?= $kapasitas - $terisi; ?> tempat)
                                                                    </option>
                                                            <?php
                                                                }
                                                            }
                                                            ?>
                                                        </select>

                                                        <button
                                                            type="submit"
                                                            class="btn btn-success btn-sm w-100"
                                                            <?= !$adaKandang ? 'disabled' : ''; ?>>

                                                            <?= $adaKandang ? 'Konfirmasi' : 'Kandang tidak tersedia'; ?>

                                                        </button>
                                                    </form>


                                                    <!--TOMBOL BATALKAN-->
                                                    <form method="post"
                                                        onsubmit="return confirm('Batalkan pengajuan penitipan ini?')">
                                                        <input type="hidden" name="id_penitipan"
                                                            value="<?= $d['id_penitipan']; ?>">
                                                        <button
                                                            type="submit"
                                                            name="aksi"
                                                            value="batalkan"
                                                            class="btn btn-outline-danger btn-sm w-100">
                                                            Batalkan
                                                        </button>
                                                    </form>
                                                <?php } elseif (
                                                    $d['status'] === 'diterima' ||
                                                    $d['status'] === 'berlangsung'
                                                ) { ?>

                                                    <!-- TOMBOL SELESAIKAN -->
                                                    <form method="post"
                                                        onsubmit="return confirm('Tandai penitipan ini sudah selesai?')">
                                                        <input type="hidden" name="id_penitipan"
                                                            value="<?= $d['id_penitipan']; ?>">
                                                        <button
                                                            type="submit"
                                                            name="aksi"
                                                            value="selesaikan"
                                                            class="btn btn-success btn-sm w-100">
                                                            Selesaikan
                                                        </button>
                                                    </form>
                                                <?php } ?>
                                            </td>
                                        </tr>

                                        
                                             <!--MODAL DETAIL PENITIPAN-->
                                        <div class="modal fade"
                                            id="<?= $idModal; ?>"
                                            tabindex="-1"
                                            aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">
                                                            Detail Penitipan
                                                        </h5>
                                                        <button type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal"
                                                            aria-label="Close">
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                ID PENITIPAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                #<?= $d['id_penitipan']; ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                PELANGGAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['nama_pelanggan']); ?>
                                                                ·
                                                                <?= htmlspecialchars($d['email']); ?>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <h6 class="fw-bold mb-3">
                                                            Data Hewan
                                                        </h6>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                NAMA HEWAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['nama_hewan']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                JENIS HEWAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['jenis_hewan']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                JENIS KELAMIN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['jenis_kelamin'] ?? '-'); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                RAS
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['ras'] ?: '-'); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                UMUR
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?php
                                                                if ($d['umur'] !== null && $d['umur'] !== '') {
                                                                    echo (int) $d['umur'] . ' ' .
                                                                        htmlspecialchars($d['satuan_umur'] ?? 'tahun');
                                                                } else {
                                                                    echo '-';
                                                                }
                                                                ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                CATATAN HEWAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= nl2br(htmlspecialchars($d['catatan_hewan'] ?: '-')); ?>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <h6 class="fw-bold mb-3">
                                                            Informasi Penitipan
                                                        </h6>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                TANGGAL MASUK
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= formatTanggalPenitipan($d['tanggal_masuk']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                TANGGAL KELUAR
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= formatTanggalPenitipan($d['tanggal_keluar']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                DURASI
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= (int) $d['durasi']; ?>
                                                                <?= htmlspecialchars($d['jenis_durasi']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                PAKET
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= htmlspecialchars($d['nama_paket'] ?? '-'); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                KANDANG
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?php
                                                                if (!empty($d['id_kandang'])) {
                                                                    echo htmlspecialchars(
                                                                        ($d['kode_kandang'] ?: '-') .
                                                                        ' - ' .
                                                                        ($d['nama_kandang'] ?: '-')
                                                                    );
                                                                } else {
                                                                    echo '-';
                                                                }
                                                                ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                TOTAL BIAYA
                                                            </div>
                                                            <div class="col-md-8 fw-bold">
                                                                <?= formatRupiahPenitipan($d['total_biaya']); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                STATUS
                                                            </div>
                                                            <div class="col-md-8">
                                                                <span class="badge text-bg-<?= $warna; ?>">
                                                                    <?= ucfirst($d['status']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                CATATAN ADMIN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= nl2br(htmlspecialchars($d['catatan_admin'] ?: '-')); ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-2">
                                                            <div class="col-md-4 text-secondary fw-bold">
                                                                DIAJUKAN
                                                            </div>
                                                            <div class="col-md-8">
                                                                <?= formatTanggalPenitipan($d['created_at']); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal">
                                                            Tutup
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php } ?>
                                    <?php if ($no === 0) { ?>
                                        <tr>
                                            <td colspan="11" class="text-center">
                                                Data penitipan tidak ditemukan.
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-3">
                            Total data penitipan: <b><?= $no; ?></b>
                        </p>
                    </div>
                    <div class="card-footer"></div>
                </div>
            </div>
        </div>
    </div>
</div>