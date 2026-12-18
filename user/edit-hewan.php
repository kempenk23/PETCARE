<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';
$db = new Database();
$idUser = (int) ($_SESSION['id_user'] ?? 0);
$idHewan = (int) ($_GET['id'] ?? 0);

// Mengambil data hewan milik pelanggan
$hasil = $db->sql("
    SELECT *
    FROM hewan
    WHERE id_hewan = ?
    AND id_user = ?
", [$idHewan, $idUser]);
$hewan = $hasil[0] ?? null;

if (!$hewan) {
    header("Location: index.php?page=hewan&pesan=tidak_ditemukan");
    exit;
}

// Proses menyimpan perubahan
if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama_hewan'] ?? '');
    $jenis = $_POST['jenis_hewan'] ?? '';
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $ras = trim($_POST['ras'] ?? '');
    $umur = $_POST['umur'] ?? '';
    $satuanUmur = $_POST['satuan_umur'] ?? '';
    $berat = $_POST['berat'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    // Validasi
    if (
        $nama === '' ||
        !in_array($jenis, ['kucing', 'anjing'], true) ||
        !in_array($jenisKelamin, ['jantan', 'betina'], true) ||
        !in_array($satuanUmur, ['bulan', 'tahun'], true) ||
        $umur === '' ||
        !ctype_digit((string) $umur)  ||
        $berat === '' ||
        !is_numeric($berat) ||
        (float) $berat <= 0
    ) {
        header("Location: index.php?page=hewan&edit=" . $idHewan . "&pesan=validasi");
        exit;
    }
    $data = [
        'nama_hewan' => $nama,
        'jenis_hewan' => $jenis,
        'jenis_kelamin' => $jenisKelamin,
        'ras' => $ras !== '' ? $ras : null,
        'umur' => (int) $umur,
        'satuan_umur' => $satuanUmur,
        'berat' => (float) $berat,
        'catatan' => $catatan !== '' ? $catatan : null
    ];
    $db->save('hewan', $data, [
        'id_hewan' => $idHewan,
        'id_user' => $idUser
    ]);
    header("Location: index.php?page=hewan&edit_berhasil=1");
    exit;
}