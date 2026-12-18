<?php
session_start();

// Memastikan pelanggan sudah login
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}
require_once '../config.php';
$db = new Database();

// Mengambil ID pelanggan dan ID hewan
$idUser = (int) ($_SESSION['id_user'] ?? 0);
$idHewan = (int) ($_POST['id_hewan'] ?? 0);

// Pastikan permintaan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $idHewan <= 0) {
    header("Location: index.php?page=hewan");
    exit;
}

// Menghapus hanya hewan milik pelanggan yang sedang login
$db->sql("
    DELETE FROM hewan
    WHERE id_hewan = ?
      AND id_user = ?
", [$idHewan, $idUser]);

// Kembali ke halaman Data Hewan
header("Location: index.php?page=hewan&hapus=berhasil");
exit;
