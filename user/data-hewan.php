<?php
$idUser = (int) $_SESSION['id_user'];
$pesan = '';

// Menentukan mode halaman
$modeTambah = isset($_GET['tambah']) && $_GET['tambah'] == '1';
$modeEdit = isset($_GET['edit']) && (int) $_GET['edit'] > 0;
$dataEdit = null;

// Mengambil data hewan yang akan diedit
if ($modeEdit) {
    $idHewan = (int) $_GET['edit'];
    $hasilEdit = $db->sql("
        SELECT *
        FROM hewan
        WHERE id_hewan = ?
        AND id_user = ?
    ", [$idHewan, $idUser]);
    $dataEdit = $hasilEdit[0] ?? null;
    if (!$dataEdit) {
        $modeEdit = false;
        $pesan = 'Data hewan tidak ditemukan.';
    }
}

// Proses tambah hewan
if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama_hewan'] ?? '');
    $jenis = $_POST['jenis_hewan'] ?? '';
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $ras = trim($_POST['ras'] ?? '');
    $umur = $_POST['umur'] ?? '';
    $satuanUmur = $_POST['satuan_umur'] ?? '';
    $berat = $_POST['berat'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if (
    $nama === '' ||
    !in_array($jenis, ['kucing', 'anjing'], true) ||
    !in_array($jenisKelamin, ['jantan', 'betina'], true) ||
    !in_array($satuanUmur, ['bulan', 'tahun'], true) ||
    $umur === '' ||
    !ctype_digit((string) $umur) ||
    $berat === '' ||
    !is_numeric($berat) ||
    (float) $berat <= 0
) {
    $pesan = 'Periksa kembali data hewan yang kamu masukkan.';
    $modeTambah = true;
    } else {
        $dataBaru = [
            'id_user' => $idUser,
            'nama_hewan' => $nama,
            'jenis_hewan' => $jenis,
            'jenis_kelamin' => $jenisKelamin,
            'ras' => $ras !== '' ? $ras : null,
            'umur' => (int) $umur,
            'satuan_umur' => $satuanUmur,
            'berat' => (float) $berat,
            'catatan' => $catatan !== '' ? $catatan : null
        ];
        $db->insert('hewan', $dataBaru);
        echo '<script>
            window.location.replace("index.php?page=hewan&berhasil=1");
        </script>';
        exit;
    }
}

// Pesan dari proses tambah, edit, dan hapus
if (isset($_GET['berhasil'])) {
    $pesan = 'Data hewan berhasil ditambahkan.';
}

if (isset($_GET['hapus']) && $_GET['hapus'] == 'berhasil') {
    $pesan = 'Data hewan berhasil dihapus.';
}

if (isset($_GET['edit_berhasil'])) {
    $pesan = 'Data hewan berhasil diperbarui.';
}

if (isset($_GET['pesan']) && $_GET['pesan'] == 'validasi') {
    $pesan = 'Periksa kembali data hewan yang kamu masukkan.';
}

if (isset($_GET['pesan']) && $_GET['pesan'] == 'tidak_ditemukan') {
    $pesan = 'Data hewan tidak ditemukan.';
}

// Pencarian data hewan
$tcari = trim($_POST['tcari'] ?? '');
if ($tcari === '') {
    $data = $db->sql("
        SELECT *
        FROM hewan
        WHERE id_user = ?
        ORDER BY created_at DESC
    ", [$idUser]);
} else {
    $data = $db->sql("
        SELECT *
        FROM hewan
        WHERE id_user = ?
        AND (
            nama_hewan LIKE ?
            OR jenis_hewan LIKE ?
        )
        ORDER BY created_at DESC
    ", [
        $idUser,
        "%$tcari%",
        "%$tcari%"
    ]);
}

// Menentukan warna pesan
$classAlert = (
    isset($_GET['berhasil']) ||
    isset($_GET['hapus']) ||
    isset($_GET['edit_berhasil'])
) ? 'alert-success' : 'alert-warning';
?>

<!-- HEADER -->
<div class="app-content-header">
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-6">
                <h1 class="mb-0 fs-3">Data Hewan</h1>
                <p class="text-secondary mb-0">
                    Kelola data hewan peliharaan kamu di PETCARE.
                </p>
            </div>
            <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <a href="index.php">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item active">
                            Data Hewan
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</div>
<div class="app-content">
    <div class="container-fluid">

        <!-- PESAN -->
        <?php if ($pesan !== ''): ?>
            <div class="alert <?= $classAlert; ?> alert-dismissible fade show">
                <?= htmlspecialchars($pesan); ?>
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- FORM TAMBAH HEWAN -->
        <?php if ($modeTambah): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="bi bi-plus-circle me-1"></i>
                        Form Tambah Hewan
                    </h3>
                </div>
                <form method="POST"
                      action="index.php?page=hewan&tambah=1">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Hewan</label>
                                <input type="text"
                                       name="nama_hewan"
                                       class="form-control"
                                       maxlength="100"
                                       required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Hewan</label>
                                <select name="jenis_hewan"
                                        class="form-select" required>
                                    <option value="">Pilih Jenis Hewan</option>
                                    <option value="kucing">Kucing</option>
                                    <option value="anjing">Anjing</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Kelamin</label>
                                <select name="jenis_kelamin"
                                        class="form-select" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="jantan">Jantan</option>
                                    <option value="betina">Betina</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ras Hewan</label>
                                <input type="text"
                                       name="ras"
                                       class="form-control"
                                       maxlength="100"
                                       placeholder="Contoh: Persia">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Umur</label>
                                <div class="input-group">
                                    <input type="number"
                                           name="umur"
                                           class="form-control"
                                           min="0"
                                           required
                                           placeholder="Masukkan umur">
                                    <select name="satuan_umur"
                                            class="form-select" required>
                                        <option value="bulan">Bulan</option>
                                        <option value="tahun">Tahun</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Berat Hewan (kg)</label>
                                <input type="number"
                                    name="berat"
                                    class="form-control"
                                    min="0.1"
                                    step="0.01"
                                    placeholder="Contoh: 4.5"
                                    required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Catatan Khusus</label>
                                <textarea name="catatan"
                                          class="form-control"
                                          rows="3"
                                          placeholder="Informasi tambahan tentang hewan..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit"
                                name="simpan"
                                class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Data
                        </button>
                        <a href="index.php?page=hewan"
                           class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i>
                            Batal
                        </a>
                    </div>
                </form>
            </div>

        <!-- FORM EDIT HEWAN -->
        <?php elseif ($modeEdit && $dataEdit): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="bi bi-pencil-square me-1"></i>
                        Edit Data Hewan
                    </h3>
                </div>
                <form method="POST"
                      action="edit-hewan.php?id=<?= (int) $dataEdit['id_hewan']; ?>">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Hewan</label>
                                <input type="text"
                                       name="nama_hewan"
                                       class="form-control"
                                       maxlength="100"
                                       value="<?= htmlspecialchars($dataEdit['nama_hewan']); ?>"
                                       required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Hewan</label>
                                <select name="jenis_hewan"
                                        class="form-select" required>
                                    <option value="kucing"
                                        <?= $dataEdit['jenis_hewan'] == 'kucing' ? 'selected' : ''; ?>>
                                        Kucing
                                    </option>
                                    <option value="anjing"
                                        <?= $dataEdit['jenis_hewan'] == 'anjing' ? 'selected' : ''; ?>>
                                        Anjing
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Kelamin</label>
                                <select name="jenis_kelamin"
                                        class="form-select" required>
                                    <option value="jantan"
                                        <?= $dataEdit['jenis_kelamin'] == 'jantan' ? 'selected' : ''; ?>>
                                        Jantan
                                    </option>
                                    <option value="betina"
                                        <?= $dataEdit['jenis_kelamin'] == 'betina' ? 'selected' : ''; ?>>
                                        Betina
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ras Hewan</label>
                                <input type="text"
                                       name="ras"
                                       class="form-control"
                                       maxlength="100"
                                       value="<?= htmlspecialchars($dataEdit['ras'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Umur</label>

                                <div class="input-group">
                                    <input type="number"
                                           name="umur"
                                           class="form-control"
                                           min="0"
                                           value="<?= htmlspecialchars($dataEdit['umur'] ?? ''); ?>"
                                           required>
                                    <select name="satuan_umur"
                                            class="form-select" required>
                                        <option value="bulan"
                                            <?= $dataEdit['satuan_umur'] == 'bulan' ? 'selected' : ''; ?>>
                                            Bulan
                                        </option>
                                        <option value="tahun"
                                            <?= $dataEdit['satuan_umur'] == 'tahun' ? 'selected' : ''; ?>>
                                            Tahun
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Berat Hewan (kg)</label>
                                <input type="number"
                                    name="berat"
                                    class="form-control"
                                    min="0.1"
                                    step="0.01"
                                    value="<?= htmlspecialchars($dataEdit['berat'] ?? ''); ?>"
                                    required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Catatan Khusus</label>
                                <textarea name="catatan"
                                          class="form-control"
                                          rows="3"><?= htmlspecialchars($dataEdit['catatan'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit"
                                name="simpan"
                                class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan
                        </button>
                        <a href="index.php?page=hewan"
                           class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i>
                            Batal
                        </a>
                    </div>
                </form>
            </div>

        <!-- DAFTAR HEWAN -->
        <?php else: ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="bi bi-heart me-1"></i>
                        Daftar Hewan Saya
                    </h3>
                    <a href="index.php?page=hewan&tambah=1"
                       class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Hewan
                    </a>
                </div>
                <div class="card-body">

                    <!-- PENCARIAN -->
                    <form method="POST"
                          action="index.php?page=hewan">

                        <div class="row mb-3">
                            <div class="col-md-5">
                                <input type="text"
                                       name="tcari"
                                       class="form-control"
                                       placeholder="Cari nama atau jenis hewan..."
                                       value="<?= htmlspecialchars($tcari); ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit"
                                        class="btn btn-success">
                                    <i class="bi bi-search"></i>
                                    Cari
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- TABEL HEWAN -->
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Hewan</th>
                                    <th>Jenis Hewan</th>
                                    <th>Jenis Kelamin</th>
                                    <th>Ras</th>
                                    <th>Umur</th>
                                    <th>Berat (kg)</th>
                                    <th>Catatan</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($data)): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($data as $d): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td>
                                                <?= htmlspecialchars($d['nama_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['jenis_hewan']); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars(ucfirst($d['jenis_kelamin'] ?? '-')); ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['ras'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?= $d['umur'] !== null
                                                    ? htmlspecialchars($d['umur']) . ' ' .
                                                      htmlspecialchars($d['satuan_umur'] ?? 'tahun')
                                                    : '-'; ?>
                                            </td>
                                            <td>
                                                <?= $d['berat'] !== null
                                                    ? htmlspecialchars($d['berat']) . ' kg'
                                                    : '-'; ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($d['catatan'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?= date('d-m-Y', strtotime($d['created_at'])); ?>
                                            </td>
                                            <td>
                                                <a href="index.php?page=hewan&edit=<?= (int) $d['id_hewan']; ?>"
                                                   class="btn btn-warning btn-sm mb-1">
                                                    <i class="bi bi-pencil-square"></i>
                                                    Edit
                                                </a>
                                                <form method="POST"
                                                      action="hapus-hewan.php"
                                                      onsubmit="return confirm('Yakin ingin menghapus data hewan ini?');">

                                                    <input type="hidden"
                                                           name="id_hewan"
                                                           value="<?= (int) $d['id_hewan']; ?>">

                                                    <button type="submit"
                                                            class="btn btn-danger btn-sm">
                                                        <i class="bi bi-trash"></i>
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10"
                                            class="text-center text-muted py-4">
                                            Belum ada data hewan.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 text-secondary">
                        Total hewan:
                        <strong><?= count($data); ?></strong>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>