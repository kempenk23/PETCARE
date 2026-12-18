<?php
$idUser = (int) $_SESSION['id_user'];
$pesan = '';
$jenisPesan = 'danger';

// Mengambil data hewan milik pelanggan
$dataHewan = $db->sql("
    SELECT h.*,
        (
            SELECT COUNT(*)
            FROM penitipan p
            WHERE p.id_hewan = h.id_hewan
            AND p.status IN ('menunggu', 'diterima', 'berlangsung')
        ) AS penitipan_aktif
    FROM hewan h
    WHERE h.id_user = ?
    ORDER BY h.nama_hewan ASC
", [$idUser]);

// Mengambil paket penitipan yang aktif
$dataPaket = $db->sql("
    SELECT *
    FROM paket
    WHERE status = 'aktif'
    ORDER BY nama_paket ASC
");

// Nilai awal formulir
$old = [
    'id_hewan' => '',
    'id_paket' => '',
    'tanggal_masuk' => '',
    'tanggal_keluar' => ''
];

// Proses pengajuan penitipan
if (isset($_POST['ajukan'])) {
    $old = [
        'id_hewan' => $_POST['id_hewan'] ?? '',
        'id_paket' => $_POST['id_paket'] ?? '',
        'tanggal_masuk' => $_POST['tanggal_masuk'] ?? '',
        'tanggal_keluar' => $_POST['tanggal_keluar'] ?? ''
    ];
    $idHewan = (int) $old['id_hewan'];
    $idPaket = (int) $old['id_paket'];

    // Memastikan hewan milik pelanggan
    $hasilHewan = $db->sql("
        SELECT *
        FROM hewan
        WHERE id_hewan = ?
        AND id_user = ?
    ", [$idHewan, $idUser]);
    $hewan = $hasilHewan[0] ?? null;

    // Memastikan paket tersedia
    $hasilPaket = $db->sql("
        SELECT *
        FROM paket
        WHERE id_paket = ?
        AND status = 'aktif'
    ", [$idPaket]);
    $paket = $hasilPaket[0] ?? null;

    // Mengubah tanggal menjadi format database
    $masuk = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        $old['tanggal_masuk']
    );
    $keluar = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        $old['tanggal_keluar']
    );

    // Validasi hewan dan paket
    if (!$hewan) {
        $pesan = 'Hewan yang dipilih tidak ditemukan.';
    } elseif (!$paket) {
        $pesan = 'Paket penitipan yang dipilih tidak tersedia.';
    } elseif (!$masuk || !$keluar) {
        $pesan = 'Tanggal masuk dan keluar wajib diisi dengan benar.';
    } elseif ($masuk < new DateTime()) {
    $pesan = 'Tanggal masuk tidak boleh menggunakan tanggal yang sudah lewat.';
    } elseif ($keluar <= $masuk) {
        $pesan = 'Tanggal keluar harus setelah tanggal masuk.';
    } else {

        // Memeriksa apakah hewan masih memiliki penitipan aktif
        $cekAktif = $db->sql("
            SELECT COUNT(*) AS jumlah
            FROM penitipan
            WHERE id_hewan = ?
            AND status IN ('menunggu', 'diterima', 'berlangsung')
        ", [$idHewan]);
        if ((int) $cekAktif[0]['jumlah'] > 0) {
            $pesan = 'Hewan ini masih memiliki pengajuan penitipan yang belum selesai.';
        } else {

            // Menghitung durasi
            $detik = $keluar->getTimestamp() - $masuk->getTimestamp();
            $jenisDurasi = $paket['jenis_durasi'];
            if ($jenisDurasi === 'jam') {
                $satuanDetik = 3600;
            } else {
                $satuanDetik = 86400;
            }
            $durasi = max(1, (int) ceil($detik / $satuanDetik));

            // Menghitung biaya
            $harga = (float) $paket['harga'];
            $totalBiaya = $durasi * $harga;

            // Menyimpan pengajuan
            $db->insert('penitipan', [
                'id_hewan' => $idHewan,
                'id_paket' => $idPaket,
                'tanggal_masuk' => $masuk->format('Y-m-d H:i:s'),
                'tanggal_keluar' => $keluar->format('Y-m-d H:i:s'),
                'durasi' => $durasi,
                'jenis_durasi' => $jenisDurasi,
                'total_biaya' => $totalBiaya,
                'status' => 'menunggu'
            ]);

            // Redirect karena halaman ini dimuat melalui index.php
            echo '<script>
                window.location.replace("index.php?page=ajukan-penitipan&berhasil=1");
            </script>';
            exit;
        }
    }
}

// Pesan berhasil
if (isset($_GET['berhasil'])) {
    $pesan = 'Pengajuan penitipan berhasil dikirim. Silakan tunggu konfirmasi admin.';
    $jenisPesan = 'success';
}
?>

<!-- HEADER -->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Ajukan Penitipan</h1>
                <p class="text-secondary mb-0">
                    Ajukan penitipan hewan peliharaan kamu di PETCARE.
                </p>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="index.php">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item active">
                            Ajukan Penitipan
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- CONTENT -->
<div class="app-content">
    <div class="container-fluid">
        <?php if ($pesan !== ''): ?>
            <div class="alert alert-<?= $jenisPesan; ?> alert-dismissible fade show">
                <?= htmlspecialchars($pesan); ?>
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <div class="row g-3">

            <!-- FORM PENGAJUAN -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h3 class="card-title">
                            <i class="bi bi-calendar2-plus me-2 text-success"></i>
                            Form Pengajuan
                        </h3>
                        <a href="index.php?page=riwayat"
                           class="btn btn-sm btn-outline-success">
                            <i class="bi bi-clock-history me-1"></i>
                            Riwayat Penitipan
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($dataHewan)): ?>

                            <div class="text-center py-4">
                                <i class="bi bi-heart display-4 text-secondary"></i>
                                <h5 class="mt-3">Belum Ada Data Hewan</h5>
                                <p class="text-secondary">
                                    Daftarkan hewan terlebih dahulu sebelum mengajukan penitipan.
                                </p>
                                <a href="index.php?page=hewan&tambah=1"
                                   class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Tambah Hewan
                                </a>
                            </div>
                        <?php elseif (empty($dataPaket)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-box-seam display-4 text-secondary"></i>
                                <h5 class="mt-3">Paket Belum Tersedia</h5>
                                <p class="text-secondary">
                                    Belum ada paket penitipan aktif. Silakan hubungi admin.
                                </p>
                            </div>
                        <?php else: ?>
                            <form method="POST"
                                  action="index.php?page=ajukan-penitipan"
                                  id="formAjukan">
                                <div class="row g-3">

                                    <!-- PILIH HEWAN -->
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Pilih Hewan
                                            <span class="text-danger">*</span>
                                        </label>
                                        <select name="id_hewan"
                                                class="form-select" required>
                                            <option value="">Pilih Hewan</option>
                                            <?php foreach ($dataHewan as $h): ?>
                                                <?php $sibuk = (int) $h['penitipan_aktif'] > 0; ?>
                                                <option value="<?= (int) $h['id_hewan']; ?>"
                                                    <?= (string) $old['id_hewan'] === (string) $h['id_hewan'] ? 'selected' : ''; ?>
                                                    <?= $sibuk ? 'disabled' : ''; ?>>
                                                    <?= htmlspecialchars($h['nama_hewan']); ?>
                                                    (<?= htmlspecialchars($h['jenis_hewan']); ?>)
                                                    <?= $sibuk ? ' - Sedang memiliki penitipan aktif' : ''; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- PILIH PAKET -->
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Paket Penitipan
                                            <span class="text-danger">*</span>
                                        </label>
                                        <select name="id_paket"
                                                id="id_paket"
                                                class="form-select" required>
                                            <option value="">Pilih Paket</option>
                                            <?php foreach ($dataPaket as $p): ?>
                                                <option value="<?= (int) $p['id_paket']; ?>"
                                                    data-harga="<?= (float) $p['harga']; ?>"
                                                    data-durasi="<?= htmlspecialchars($p['jenis_durasi']); ?>"
                                                    <?= (string) $old['id_paket'] === (string) $p['id_paket'] ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($p['nama_paket']); ?>
                                                    - Rp<?= number_format((float) $p['harga'], 0, ',', '.'); ?>
                                                    / <?= htmlspecialchars($p['jenis_durasi']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- TANGGAL MASUK -->
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Tanggal dan Waktu Masuk
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="datetime-local"
                                               name="tanggal_masuk"
                                               id="tanggal_masuk"
                                               class="form-control"
                                               min="<?= date('Y-m-d\TH:i'); ?>"
                                               value="<?= htmlspecialchars($old['tanggal_masuk']); ?>"
                                               required>
                                    </div>

                                    <!-- TANGGAL KELUAR -->
                                    <div class="col-md-6">
                                        <label class="form-label">
                                            Tanggal dan Waktu Keluar
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="datetime-local"
                                               name="tanggal_keluar"
                                               id="tanggal_keluar"
                                               class="form-control"
                                               value="<?= htmlspecialchars($old['tanggal_keluar']); ?>"
                                               required>
                                    </div>

                                    <!-- ESTIMASI BIAYA -->
                                    <div class="col-12">
                                        <div class="alert alert-success mb-0">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <span>
                                                    <i class="bi bi-calculator me-1"></i>
                                                    Estimasi Biaya
                                                </span>
                                                <strong id="estimasiBiaya">
                                                    -
                                                </strong>
                                            </div>
                                            <div class="small mt-1"
                                                 id="estimasiDurasi"></div>
                                        </div>
                                    </div>

                                    <!-- TOMBOL -->
                                    <div class="col-12 d-flex gap-2 pt-2 border-top">
                                        <button type="submit"
                                                name="ajukan"
                                                class="btn btn-primary">
                                            <i class="bi bi-send me-1"></i>
                                            Ajukan Penitipan
                                        </button>
                                        <a href="index.php"
                                           class="btn btn-secondary">
                                            Batal
                                        </a>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- INFORMASI PENITIPAN -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-list-check me-2 text-success"></i>
                            Ketentuan Penitipan
                        </h3>
                    </div>
                    <div class="card-body">
                        <ul class="small text-secondary ps-3 mb-0">
                            <li class="mb-2">
                                Pengajuan akan berstatus <strong>menunggu</strong> sampai dikonfirmasi admin.
                            </li>
                            <li class="mb-2">
                                Hewan yang masih memiliki penitipan aktif tidak dapat mengajukan penitipan baru.
                            </li>
                            <li class="mb-2">
                                Biaya dihitung berdasarkan durasi dan harga paket.
                            </li>
                            <li class="mb-2">
                                Pastikan tanggal masuk dan keluar sudah benar.
                            </li>
                            <li>
                                Pantau pengajuan melalui menu Riwayat Penitipan.
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- DAFTAR PAKET -->
                <?php if (!empty($dataPaket)): ?>
                    <div class="card mt-3">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="bi bi-box-seam me-2 text-success"></i>
                                Paket Tersedia
                            </h3>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($dataPaket as $p): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">
                                            <?= htmlspecialchars($p['nama_paket']); ?>
                                        </div>
                                        <div class="small text-secondary">
                                            Per <?= htmlspecialchars($p['jenis_durasi']); ?>
                                        </div>
                                    </div>
                                    <span class="fw-semibold text-success">
                                        Rp<?= number_format((float) $p['harga'], 0, ',', '.'); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PERHITUNGAN ESTIMASI BIAYA -->
<script>
(function () {
    const paket = document.getElementById('id_paket');
    const masuk = document.getElementById('tanggal_masuk');
    const keluar = document.getElementById('tanggal_keluar');
    const biaya = document.getElementById('estimasiBiaya');
    const durasi = document.getElementById('estimasiDurasi');

    if (!paket || !masuk || !keluar) {
        return;
    }
    function rupiah(angka) {
        return 'Rp ' + angka.toLocaleString('id-ID');
    }
    function hitung() {
        const pilihan = paket.options[paket.selectedIndex];
        const harga = parseFloat(
            pilihan.getAttribute('data-harga') || '0'
        );
        const satuan = pilihan.getAttribute('data-durasi');

        if (!masuk.value || !keluar.value || !harga) {
            biaya.textContent = '-';
            durasi.textContent = '';
            return;
        }
        const waktuMasuk = new Date(masuk.value);
        const waktuKeluar = new Date(keluar.value);

        if (
            isNaN(waktuMasuk.getTime()) ||
            isNaN(waktuKeluar.getTime()) ||
            waktuKeluar <= waktuMasuk
        ) {
            biaya.textContent = '-';
            durasi.textContent = 'Tanggal keluar harus setelah tanggal masuk.';
            return;
        }
        const selisih = waktuKeluar - waktuMasuk;
        const satuanWaktu = satuan === 'jam'
            ? 3600000
            : 86400000;

        const jumlah = Math.max(
            1,
            Math.ceil(selisih / satuanWaktu)
        );
        const total = jumlah * harga;
        biaya.textContent = rupiah(total);
        durasi.textContent =
            jumlah + ' ' +
            (satuan === 'jam' ? 'jam' : 'hari') +
            ' x ' + rupiah(harga);
    }
    paket.addEventListener('change', hitung);
    masuk.addEventListener('change', hitung);
    keluar.addEventListener('change', hitung);
    hitung();
})();
</script>