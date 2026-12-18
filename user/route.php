<?php
$p=$_GET['page']?? '';

switch ($p) {
	case 'hewan':
		require_once 'data-hewan.php';
		break;
	case 'tambah-hewan':
		require_once 'tambah-hewan.php';
		break;
	case 'ajukan-penitipan':
		require_once 'ajukan-penitipan.php';
		break;
	case 'riwayat':
		require_once 'riwayat.php';
		break;
	case 'pemantauan':
		require_once 'pemantauan.php';
		break;
	case 'pembayaran':
		require_once 'pembayaran.php';
		break;
	default:
		require_once 'dashboard.php';
		break;
}