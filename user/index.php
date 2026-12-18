<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set("Asia/Jakarta");

// Mencegah halaman dibuka kembali melalui cache browser
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Memeriksa session user
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit;
}

require_once '../config.php';
$db = new Database();

// Mengambil data pelanggan yang sedang login
$idUser = (int) ($_SESSION['id_user'] ?? 0);
$user = $db->get('users', ['id_user' => $idUser]);

// Memastikan akun benar-benar pelanggan
if (!$user || $user['role'] !== 'user') {
    session_destroy();
    header("Location: ../index.php");
    exit;
}
$pageAktif = $_GET['page'] ?? 'dashboard';
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>PETCARE | Dashboard Pelanggan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">

    <!-- Theme Init -->
    <script>
        (() => {
            'use strict';
            const root = document.documentElement;
            const STORAGE_KEY = 'lte-theme';
            let stored = null;
            try {
                stored = localStorage.getItem(STORAGE_KEY);
            } catch (e) {}
            const authored = root.getAttribute('data-bs-theme');
            let resolved = 'light';
            if (stored === 'dark' || stored === 'light') {
                resolved = stored;
            } else if (authored === 'dark' || authored === 'light') {
                resolved = authored;
            } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
                resolved = 'dark';
            }
            root.setAttribute('data-bs-theme', resolved);
            root.style.colorScheme = resolved;
        })();
    </script>

    <!-- Fonts -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
        crossorigin="anonymous"
    >

    <!-- OverlayScrollbars -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
        crossorigin="anonymous"
    >

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        crossorigin="anonymous"
    >

    <!-- AdminLTE -->
    <link rel="stylesheet" href="../assets/css/adminlte.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

    <!-- Navbar -->
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link"
                       data-lte-toggle="sidebar"
                       href="#"
                       role="button">
                        <i class="bi bi-list"></i>
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">

                <!-- Nama Pelanggan -->
                <li class="nav-item d-flex align-items-center me-3">
                    <span class="text-body">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= htmlspecialchars($user['nama']); ?>
                    </span>
                </li>

                <!-- Fullscreen -->
                <li class="nav-item">
                    <a class="nav-link"
                       href="#"
                       data-lte-toggle="fullscreen">
                        <i data-lte-icon="maximize"
                           class="bi bi-arrows-fullscreen"></i>
                        <i data-lte-icon="minimize"
                           class="bi bi-fullscreen-exit d-none"></i>
                    </a>
                </li>

                <!-- Pengaturan Tema -->
                <li class="nav-item dropdown">
                    <a class="nav-link"
                       href="#"
                       id="bd-theme"
                       data-bs-toggle="dropdown">
                        <i class="bi bi-sun-fill"
                           data-lte-theme-icon="light"></i>
                        <i class="bi bi-moon-fill d-none"
                           data-lte-theme-icon="dark"></i>
                        <i class="bi bi-circle-half d-none"
                           data-lte-theme-icon="auto"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end"
                        aria-labelledby="bd-theme">
                        <li>
                            <button type="button"
                                    class="dropdown-item"
                                    data-bs-theme-value="light">
                                <i class="bi bi-sun-fill me-2"></i>
                                Light
                            </button>
                        </li>
                        <li>
                            <button type="button"
                                    class="dropdown-item"
                                    data-bs-theme-value="dark">
                                <i class="bi bi-moon-fill me-2"></i>
                                Dark
                            </button>
                        </li>
                        <li>
                            <button type="button"
                                    class="dropdown-item"
                                    data-bs-theme-value="auto">
                                <i class="bi bi-circle-half me-2"></i>
                                Auto
                            </button>
                        </li>
                    </ul>
                </li>

                <!-- Menu Akun -->
                <li class="nav-item dropdown user-menu">
                    <a href="#"
                       class="nav-link dropdown-toggle"
                       data-bs-toggle="dropdown">
                        <img
                            src="../assets/img/gojokucing.jpg"
                            class="user-image rounded-circle shadow"
                            alt="Foto Pelanggan"
                            style="width:35px; height:35px; object-fit:cover;"
                        >
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <li class="p-3">
                            <a href="../logout.php"
                               class="btn btn-danger w-100">
                                <i class="bi bi-box-arrow-right"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="app-sidebar bg-body-secondary shadow"
           data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="index.php" class="brand-link d-flex justify-content-center align-items-center gap-2">
                <i class="bi bi-heart-pulse-fill text-success"></i>
                <span class="brand-text fw-light w-100 text-center">PETCARE</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2" aria-label="Main navigation">
                <ul class="nav sidebar-menu flex-column"
                    data-lte-toggle="treeview"
                    data-accordion="false"
                    id="navigation">
                    <!-- Dashboard-->
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= $pageAktif === 'dashboard' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-speedometer"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <!--Data hewan-->
                    <li class="nav-item">
                        <a href="index.php?page=hewan" class="nav-link <?= $pageAktif === 'hewan' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-heart"></i>
                            <p>Data Hewan</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php?page=ajukan-penitipan" class="nav-link <?= $pageAktif === 'ajukan-penitipan' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-house-heart"></i>
                            <p>Ajukan Penitipan</p>
                        </a>
                    </li>
                    <!--Riwayat penitipan-->
                    <li class="nav-item">
                        <a href="index.php?page=riwayat" class="nav-link <?= $pageAktif === 'riwayat' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-clock-history"></i>
                            <p>Riwayat Penitipan</p>
                        </a>
                    </li>
                    <!-- Pemantauan hewan-->
                    <li class="nav-item">
                        <a href="index.php?page=pemantauan" class="nav-link <?= $pageAktif === 'pemantauan' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-clipboard2-pulse"></i>
                            <p>Pemantauan Hewan</p>
                        </a>
                    </li>
                    <!-- Pembayaran-->
                    <li class="nav-item">
                        <a href="index.php?page=pembayaran" class="nav-link <?= $pageAktif === 'pembayaran' ? 'active' : ''; ?>">
                            <i class="nav-icon bi bi-wallet2"></i>
                            <p>Pembayaran</p>
                        </a>
                    </li>
                </ul>
                <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
                    <label style="color:white">PETCARE Ver 1.0</label>
                </div>
            </nav>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="app-main">
        <?php require_once 'route.php'; ?>
    </main>

    <!-- Footer -->
    <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">
            Sistem Penitipan Hewan
        </div>
        <strong>
            Copyright &copy; 2026 PETCARE.
        </strong>
        All rights reserved.
    </footer>
</div>

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
        crossorigin="anonymous"></script>
<script src="../assets/js/adminlte.js"></script>
<script>
    const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
    const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
    };
    document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);
        const isMobile = window.innerWidth <= 992;
        if (
            sidebarWrapper &&
            globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
            !isMobile
        ) {
            OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                scrollbars: {
                    theme: Default.scrollbarTheme,
                    autoHide: Default.scrollbarAutoHide,
                    clickScroll: Default.scrollbarClickScroll,
                },
            });
        }
    });
</script>
</body>
</html>