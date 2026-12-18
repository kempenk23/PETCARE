<?php
$p=$_GET['page']?? '';

switch ($p) {
	case 'hewan':
		require_once 'hewan.php';
		break;
	case 'pelanggan':
		require_once 'pelanggan.php';
		break;
	case 'penitipan':
		require_once 'penitipan.php';
		break;
	case 'kandang':
		require_once 'kandang.php';
		break;
	case 'pemantauan':
		require_once 'pemantauan.php';
		break;
	case 'pembayaran':
		require_once 'pembayaran.php';
		break;
	case 'laporan':
		require_once 'laporan.php';
		break;

	default:
		require_once 'dashboard.php';
		break;
}