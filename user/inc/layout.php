
<?php
// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Mencegah halaman tampil dari cache setelah logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");
date_default_timezone_set("Asia/Jakarta");

// Memanggil koneksi database
require_once dirname(__DIR__, 2) . '/config.php';

// Fungsi untuk mengecek login pelanggan
function pc_user_boot()
{
    if (!isset($_SESSION['user']) || !isset($_SESSION['id_user'])) {
        header("Location: ../index.php");
        exit;
    }
    $db = new Database();
    $idUser = (int) $_SESSION['id_user'];

    $user = $db->get('users', ['id_user' => $idUser]);

    if (!$user || $user['role'] !== 'user') {
        $_SESSION = [];
        session_destroy();
        header("Location: ../index.php");
        exit;
    }
    return [$db, $user];
}

// Mengamankan teks sebelum ditampilkan
function pc_user_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format Rupiah
function pc_user_rp($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Format tanggal
function pc_user_date($tanggal)
{
    if (!$tanggal) {
        return '-';
    }

    return date('d-m-Y H:i', strtotime($tanggal));
}

// Mengubah status penitipan menjadi label
function pc_user_status_penitipan($status)
{
    $statusList = [
        'menunggu'    => ['label' => 'Menunggu', 'class' => 'text-bg-warning'],
        'diterima'    => ['label' => 'Diterima', 'class' => 'text-bg-info'],
        'berlangsung' => ['label' => 'Berlangsung', 'class' => 'text-bg-primary'],
        'selesai'     => ['label' => 'Selesai', 'class' => 'text-bg-success'],
        'ditolak'     => ['label' => 'Ditolak', 'class' => 'text-bg-danger'],
    ];

    return $statusList[$status] ?? [
        'label' => ucfirst((string) $status),
        'class' => 'text-bg-secondary'
    ];
}

// Membuat badge status
function pc_user_badge($label, $class)
{
    return '<span class="badge ' . pc_user_e($class) . '">' .
           pc_user_e($label) . '</span>';
}

// Bagian pembuka tampilan pelanggan
function pc_user_header($activePage, $title, $description = '')
{
    $menu = [
        'dashboard' => [
            'label' => 'Dashboard',
            'icon' => 'bi-speedometer',
            'url' => 'index.php'
        ],
        'hewan' => [
            'label' => 'Data Hewan',
            'icon' => 'bi-heart',
            'url' => 'data-hewan.php'
        ],
        'ajukan' => [
            'label' => 'Ajukan Penitipan',
            'icon' => 'bi-calendar2-plus',
            'url' => 'ajukan-penitipan.php'
        ],
        'riwayat' => [
            'label' => 'Riwayat Penitipan',
            'icon' => 'bi-clock-history',
            'url' => 'riwayat.php'
        ],
        'pemantauan' => [
            'label' => 'Pemantauan Hewan',
            'icon' => 'bi-clipboard2-pulse',
            'url' => 'pemantauan.php'
        ],
        'pembayaran' => [
            'label' => 'Pembayaran',
            'icon' => 'bi-wallet2',
            'url' => 'pembayaran.php'
        ],
    ];
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>PETCARE | <?= pc_user_e($title) ?></title>
        <script>
            (() => {
                const root = document.documentElement;
                const key = 'lte-theme';
                let theme = 'light';
                try {
                    const saved = localStorage.getItem(key);
                    if (saved === 'dark' || saved === 'light') {
                        theme = saved;
                    } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                        theme = 'dark';
                    }
                } catch (e) {}
                root.setAttribute('data-bs-theme', theme);
                root.style.colorScheme = theme;
            })();
        </script>
        <link rel="preload" href="../assets/css/adminlte.css" as="style">
        <link rel="stylesheet"
              href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css">
        <link rel="stylesheet"
              href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css">
        <link rel="stylesheet"
              href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="../assets/css/adminlte.css">
        <style>
            .pc-content-heading {
                padding: 1.25rem 1.25rem 0;
            }
            .pc-content-heading h1 {
                font-size: 1.5rem;
                font-weight: 600;
                margin-bottom: .25rem;
            }
            .pc-content-heading p {
                color: var(--bs-secondary-color);
                margin-bottom: 0;
            }
            .pc-welcome {
                background: linear-gradient(135deg, #198754, #20a36a);
                color: white;
                padding: 24px;
                border-radius: 12px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .pc-welcome h2 {
                font-size: 1.5rem;
                font-weight: 600;
                margin-bottom: 8px;
            }
            .pc-welcome p {
                margin: 0;
                opacity: .9;
            }
            .pc-welcome-mark {
                font-size: 3rem;
                opacity: .8;
            }
            .pc-stat-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 1rem;
            }
            .pc-stat {
                background: var(--bs-body-bg);
                border-radius: 10px;
                padding: 18px;
                display: flex;
                align-items: center;
                gap: 14px;
                box-shadow: 0 1px 4px rgba(0,0,0,.08);
            }
            .pc-stat-icon {
                width: 44px;
                height: 44px;
                border-radius: 10px;
                background: rgba(25,135,84,.12);
                color: #198754;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.35rem;
                flex-shrink: 0;
            }
            .pc-stat .label {
                color: var(--bs-secondary-color);
                font-size: .85rem;
                margin: 0;
            }
            .pc-stat .value {
                font-size: 1.3rem;
                font-weight: 700;
                margin: 2px 0 0;
            }
            .pc-quick-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            .pc-quick-grid a {
                display: flex;
                flex-direction: column;
                gap: 8px;
                padding: 14px;
                border: 1px solid var(--bs-border-color);
                border-radius: 8px;
                text-decoration: none;
                color: var(--bs-body-color);
                font-size: .9rem;
            }
            .pc-quick-grid a:hover {
                background: rgba(25,135,84,.08);
                border-color: #198754;
                color: #198754;
            }
            .pc-quick-grid i {
                font-size: 1.4rem;
            }
            .pc-empty {
                text-align: center;
                padding: 25px 12px !important;
                color: var(--bs-secondary-color);
            }
            .pc-empty i {
                display: block;
                font-size: 2rem;
                margin-bottom: 8px;
            }
            @media (max-width: 992px) {
                .pc-stat-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }
            @media (max-width: 576px) {
                .pc-stat-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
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

                    <!-- Pengaturan tema -->
                    <li class="nav-item dropdown">
                        <a class="nav-link"
                           href="#"
                           data-bs-toggle="dropdown">
                            <i class="bi bi-sun-fill"
                               data-lte-theme-icon="light"></i>
                            <i class="bi bi-moon-fill d-none"
                               data-lte-theme-icon="dark"></i>
                            <i class="bi bi-circle-half d-none"
                               data-lte-theme-icon="auto"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <button class="dropdown-item"
                                        type="button"
                                        data-bs-theme-value="light">
                                    <i class="bi bi-sun-fill me-2"></i>Light
                                </button>
                            </li>
                            <li>
                                <button class="dropdown-item"
                                        type="button"
                                        data-bs-theme-value="dark">
                                    <i class="bi bi-moon-fill me-2"></i>Dark
                                </button>
                            </li>
                            <li>
                                <button class="dropdown-item"
                                        type="button"
                                        data-bs-theme-value="auto">
                                    <i class="bi bi-circle-half me-2"></i>Auto
                                </button>
                            </li>
                        </ul>
                    </li>

                    <!-- Profil pelanggan -->
                    <li class="nav-item dropdown user-menu">
                        <a href="#"
                           class="nav-link dropdown-toggle"
                           data-bs-toggle="dropdown">
                            <img src="../assets/img/gojokucing.jpg"
                                 class="user-image rounded-circle shadow"
                                 alt="Foto Profil"
                                 style="width:35px;height:35px;object-fit:cover;">
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                            <li class="p-3">
                                <div class="fw-semibold mb-2">
                                    <?= pc_user_e($_SESSION['nama'] ?? 'Pelanggan PETCARE') ?>
                                </div>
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
                <a href="index.php" class="brand-link">
                    <img src="../assets/img/AdminLTELogo.png"
                         alt="PETCARE"
                         class="brand-image opacity-75 shadow">
                    <span class="brand-text fw-light">PETCARE</span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <nav class="mt-2" aria-label="Main navigation">
                    <ul class="nav sidebar-menu flex-column"
                        data-lte-toggle="treeview"
                        data-accordion="false">
                        <?php foreach ($menu as $key => $item): ?>
                            <li class="nav-item">
                                <a href="<?= pc_user_e($item['url']) ?>"
                                   class="nav-link <?= $activePage === $key ? 'active' : '' ?>">
                                    <i class="nav-icon bi <?= pc_user_e($item['icon']) ?>"></i>
                                    <p><?= pc_user_e($item['label']) ?></p>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
                        <span class="text-white">PETCARE Ver 1.0</span>
                    </div>
                </nav>
            </div>
        </aside>

        <!-- Konten utama -->
        <main class="app-main">

            <div class="pc-content-heading">
                <h1><?= pc_user_e($title) ?></h1>
                <p><?= pc_user_e($description) ?></p>
            </div>
            <div class="app-content">
                <div class="container-fluid py-3">
    <?php
}

// Bagian penutup tampilan pelanggan
function pc_user_footer()
{
    ?>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="app-footer">
            <div class="float-end d-none d-sm-inline">
                Sistem Informasi Penitipan Hewan
            </div>
            <strong>PETCARE &copy; 2026.</strong>
            All rights reserved.
        </footer>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
    <script src="../assets/js/adminlte.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarWrapper = document.querySelector('.sidebar-wrapper');

            if (
                sidebarWrapper &&
                window.innerWidth > 992 &&
                window.OverlayScrollbarsGlobal?.OverlayScrollbars
            ) {
                OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
                    scrollbars: {
                        theme: 'os-theme-light',
                        autoHide: 'leave',
                        clickScroll: true
                    }
                });
            }
        });
    </script>
    </body>
    </html>
    <?php
}
