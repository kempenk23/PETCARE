<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set("asia/jakarta");

//mencegah halaman dashboard agar tidak masuk saat di foward
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0, false");
header("Pragma: no-cache");
header("Expires");

if(!isset($_SESSION['admin'])){
  die("session admin tidak ditemukan");
  exit;
}

require_once '../config.php';
$db=new Database();

// Mengambil semua pengajuan penitipan yang masih menunggu
$notifikasi_penitipan = $db->sql("
    SELECT
        p.id_penitipan,
        p.tanggal_masuk,
        p.created_at,
        h.nama_hewan,
        h.jenis_hewan,
        u.nama AS nama_pelanggan
    FROM penitipan p
    JOIN hewan h ON p.id_hewan = h.id_hewan
    JOIN users u ON h.id_user = u.id_user
    WHERE p.status = 'menunggu'
    ORDER BY p.created_at DESC
");

// Menghitung jumlah notifikasi
$jumlah_notifikasi = count($notifikasi_penitipan);
// Menentukan halaman sidebar yang sedang dibuka
$pageAktif = $_GET['page'] ?? 'dashboard';
?>


<!doctype html>
<html lang="en">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>PETCARE | Dashboard Admin</title>

    <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;

        // Applications with their own theming opt out of AdminLTE's color mode
        // entirely, here as well as in the bundle.
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }

        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
          // localStorage may be unavailable (private mode, sandboxed iframe).
        }
        // Mirror the precedence in color-mode.ts: the visitor's stored choice
        // wins, then a theme this page declared itself, then the OS preference.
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
        // Flag values computed here, so the bundle does not mistake them for a
        // theme the page declared and stop following the OS preference.
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <!--end::Theme Init-->

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="AdminLTE 4 | Starter Page" />
    <meta name="author" content="ColorlibHQ" />
   
    <!--end::Primary Meta Tags-->

    <!--begin::Accessibility Features-->
    <!-- Skip links will be dynamically added by accessibility.js -->
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="preload" href="../assets/css/adminlte.css" as="style" />
    <!--end::Accessibility Features-->

    <!--begin::Fonts-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      integrity="sha256-5UwXtC6TaPHCAbVQ59waEAqOssHyhn/twyuLRRWszzo="
      crossorigin="anonymous"
      media="print"
      onload="this.media = 'all'"
    />
    <!--end::Fonts-->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(OverlayScrollbars)-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="../assets/css/adminlte.css" />
    <!--end::Required Plugin(AdminLTE)-->
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      
      <nav class="app-header navbar navbar-expand bg-body">
          <div class="container-fluid">

              <!-- Tombol sidebar -->
              <ul class="navbar-nav">
                  <li class="nav-item">
                      <a class="nav-link"
                        data-lte-toggle="sidebar"
                        href="#"
                        role="button"
                        aria-label="Toggle sidebar">
                          <i class="bi bi-list"></i>
                      </a>
                  </li>
              </ul>

              <!-- Menu kanan -->
              <ul class="navbar-nav ms-auto">

                  <!-- Notifikasi Pengajuan Penitipan -->
                  <li class="nav-item dropdown">
                      <a class="nav-link"
                        href="#"
                        data-bs-toggle="dropdown">

                          <i class="bi bi-bell-fill"></i>

                          <?php if ($jumlah_notifikasi > 0): ?>
                              <span class="navbar-badge badge text-bg-warning">
                                  <?= $jumlah_notifikasi; ?>
                              </span>
                          <?php endif; ?>
                      </a>

                      <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">

                          <span class="dropdown-header">
                              <?= $jumlah_notifikasi; ?> Pengajuan Penitipan Menunggu
                          </span>

                          <div style="max-height:350px; overflow-y:auto;">

                              <?php if (!empty($notifikasi_penitipan)): ?>

                                  <?php foreach ($notifikasi_penitipan as $notif): ?>

                                      <a href="index.php?page=penitipan"
                                        class="dropdown-item">

                                          <div class="d-flex">
                                              <div class="me-3">
                                                  <i class="bi bi-paw-fill text-warning fs-4"></i>
                                              </div>

                                              <div>
                                                  <strong>
                                                      <?= htmlspecialchars($notif['nama_pelanggan']); ?>
                                                  </strong>

                                                  <div class="text-muted small">
                                                      Mengajukan penitipan
                                                      <?= htmlspecialchars($notif['nama_hewan']); ?>
                                                  </div>

                                                  <div class="text-muted small">
                                                      <?= date(
                                                          'd-m-Y H:i',
                                                          strtotime($notif['created_at'])
                                                      ); ?>
                                                  </div>
                                              </div>
                                          </div>

                                      </a>

                                      <div class="dropdown-divider"></div>

                                  <?php endforeach; ?>

                              <?php else: ?>

                                  <div class="dropdown-item text-center text-muted">
                                      <i class="bi bi-check-circle text-success"></i>
                                      Tidak ada pengajuan baru.
                                  </div>

                              <?php endif; ?>

                          </div>

                          <a href="index.php?page=penitipan"
                            class="dropdown-item dropdown-footer">
                              Lihat Semua Pengajuan
                          </a>

                      </div>
                  </li>

                  <!-- Fullscreen -->
                  <li class="nav-item">
                      <a class="nav-link"
                        href="#"
                        data-lte-toggle="fullscreen"
                        aria-label="Toggle fullscreen">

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
                        data-bs-toggle="dropdown"
                        aria-label="Toggle color scheme">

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

                  <!-- Foto Profil Admin -->
                  <li class="nav-item dropdown user-menu">

                      <a href="#"
                        class="nav-link dropdown-toggle"
                        data-bs-toggle="dropdown">

                          <img
                              src="../assets/img/gojokucing.jpg"
                              class="user-image rounded-circle shadow"
                              alt="Foto Admin"
                              style="width:35px; height:35px; object-fit:cover;"
                          />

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

      <!--end::Header-->
      <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <!--begin::Brand Link-->
          <a href="./" class="brand-link">
            <!--begin::Brand Image-->
            <!--end::Brand Image-->
            <!--begin::Brand Text-->
            <div class="sidebar-brand">
            <a href="index.php" class="brand-link d-flex justify-content-center align-items-center gap-2">
                <i class="bi bi-heart-pulse-fill text-success"></i>
                <span class="brand-text fw-light w-100 text-center">PETCARE</span>
            </a>
            </div>
            <!--end::Brand Text-->
          </a>
          <!--end::Brand Link-->
        </div>
        <!--end::Sidebar Brand-->
        
        <!--begin::Sidebar Wrapper-->
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <!--begin::Sidebar Menu-->
            <ul
                class="nav sidebar-menu flex-column"
                data-lte-toggle="treeview"
                data-accordion="false"
                id="navigation"
            >

                <li class="nav-item">
                    <a href="index.php"
                        class="nav-link <?= $pageAktif === 'dashboard' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=hewan"
                        class="nav-link <?= $pageAktif === 'hewan' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-heart"></i>
                        <p>Data Hewan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=pelanggan"
                        class="nav-link <?= $pageAktif === 'pelanggan' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-people"></i>
                        <p>Data Pelanggan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=penitipan"
                        class="nav-link <?= $pageAktif === 'penitipan' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-house-heart"></i>
                        <p>Data Penitipan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=kandang"
                        class="nav-link <?= $pageAktif === 'kandang' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-houses"></i>
                        <p>Data Kandang</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=pemantauan"
                        class="nav-link <?= $pageAktif === 'pemantauan' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-clipboard2-pulse"></i>
                        <p>Pemantauan Hewan</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=pembayaran"
                        class="nav-link <?= $pageAktif === 'pembayaran' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-wallet2"></i>
                        <p>Data Pembayaran</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?page=laporan"
                        class="nav-link <?= $pageAktif === 'laporan' ? 'active' : ''; ?>">
                        <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
                        <p>Laporan</p>
                    </a>
                </li>
            </ul>
            <!--end::Sidebar Menu-->

            <!-- Docs CTA (bottom of sidebar) -->
            <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
              <label style="color: white">PETCARE Ver 1.0</label>
            </div>
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>
      <!--end::Sidebar-->
      <!--begin::App Main-->
      <main class="app-main">
        <?php
        require_once 'route.php';
        ?>
      </main>
      ?>
      <!--end::App Main-->
      <!--begin::Footer-->
      <footer class="app-footer">
        <!--begin::To the end-->
        <div class="float-end d-none d-sm-inline">Anything you want</div>
        <!--end::To the end-->
        <!--begin::Copyright-->
        <strong>
          Copyright &copy; 2014-2026&nbsp;
          <a href="https://adminlte.io" class="text-decoration-none">AdminLTE.io</a>.
        </strong>
        All rights reserved.
        <!--end::Copyright-->
      </footer>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->
    <!--begin::Script-->
    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
    <script src="../assets/js/adminlte.js"></script>
    <!--end::Required Plugin(AdminLTE)-->
    <!--begin::OverlayScrollbars Configure-->
    <script>
      const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
      const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
      };
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

        // Disable OverlayScrollbars on mobile devices to prevent touch interference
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
    <!--end::OverlayScrollbars Configure-->

    <!--begin::Color Mode Toggle-->
    <!-- The light/dark/auto switcher ships in adminlte.js as the ColorMode
     module (since 4.1) — no page script needed. Only the no-flash snippet
     in <head> stays inline, because it must run before first paint. -->
    <!--end::Color Mode Toggle-->

    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
