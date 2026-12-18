<?php
// Mengambil ID pelanggan yang sedang login
$idUser = (int) $_SESSION['id_user'];

// Proses menyimpan data hewan
if (isset($_POST['simpan'])) {
    $data = [
        'id_user' => $idUser,
        'nama_hewan' => trim($_POST['nama_hewan']),
        'jenis_hewan' => $_POST['jenis_hewan'],
        'ras' => trim($_POST['ras']) !== '' ? trim($_POST['ras']) : null,
        'umur' => $_POST['umur'] !== '' ? (int) $_POST['umur'] : null,
        'catatan' => trim($_POST['catatan']) !== '' ? trim($_POST['catatan']) : null
    ];
    $db->insert('hewan', $data);

    // Kembali ke halaman Data Hewan
    header("Location: index.php?page=hewan");
    exit;
}
?>

<!-- HEADER HALAMAN -->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Tambah Hewan</h1>
                <p class="text-secondary mb-0">
                    Daftarkan hewan peliharaan kamu di PETCARE.
                </p>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="index.php">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="index.php?page=hewan">Data Hewan</a>
                        </li>
                        <li class="breadcrumb-item active">
                            Tambah Hewan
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
            <div class="card-header">
                <h3 class="card-title">
                    <i class="bi bi-plus-circle me-1"></i>
                    Form Tambah Hewan
                </h3>
            </div>
            <form method="POST" action="index.php?page=tambah-hewan">
                <div class="card-body">
                    <div class="row">

                        <!-- Nama Hewan -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Nama Hewan
                            </label>
                            <input
                                type="text"
                                name="nama_hewan"
                                class="form-control"
                                placeholder="Contoh: Mochi"
                                maxlength="100"
                                required
                            >
                        </div>

                        <!-- Jenis Hewan -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Jenis Hewan
                            </label>
                            <select
                                name="jenis_hewan"
                                class="form-select"
                                required
                            >
                                <option value="">Pilih Jenis Hewan</option>
                                <option value="kucing">Kucing</option>
                                <option value="anjing">Anjing</option>
                            </select>
                        </div>

                        <!-- Ras -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Ras Hewan
                            </label>
                            <input
                                type="text"
                                name="ras"
                                class="form-control"
                                placeholder="Contoh: Persia, Anggora, atau Campuran"
                                maxlength="100"
                            >
                        </div>

                        <!-- Umur -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Umur (Tahun)
                            </label>
                            <input
                                type="number"
                                name="umur"
                                class="form-control"
                                placeholder="Contoh: 2"
                                min="0"
                            >
                        </div>

                        <!-- Catatan -->
                        <div class="col-12 mb-3">
                            <label class="form-label">
                                Catatan Khusus
                            </label>
                            <textarea
                                name="catatan"
                                class="form-control"
                                rows="4"
                                placeholder="Tuliskan informasi tambahan tentang hewan, misalnya sifat atau kebiasaannya."
                            ></textarea>
                        </div>
                    </div>
                    <div class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i>
                        Pastikan informasi hewan yang dimasukkan sudah benar.
                    </div>
                </div>

                <!-- FOOTER FORM -->
                <div class="card-footer">
                    <button
                        type="submit"
                        name="simpan"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-save me-1"></i>
                        Simpan Data
                    </button>
                    <a
                        href="index.php?page=hewan"
                        class="btn btn-secondary"
                    >
                        <i class="bi bi-arrow-left me-1"></i>
                        Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>