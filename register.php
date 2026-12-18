<?php
session_start();
require_once 'config.php';
$db = new Database();
$pesan_error = '';
$pesan_berhasil = '';

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi'];

    // Validasi input
    if ($nama == '' || $email == '' || $password == '' || $konfirmasi == '') {
        $pesan_error = 'Semua kolom wajib diisi!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = 'Format email tidak valid!';
    } elseif (strlen($password) < 8) {
        $pesan_error = 'Password minimal 8 karakter!';
    } elseif ($password !== $konfirmasi) {
        $pesan_error = 'Konfirmasi password tidak sama!';
    } else {
        // Memeriksa apakah email sudah terdaftar
        $cek_email = $db->countWhere('users', [
            'email' => $email
        ]);
        if ($cek_email > 0) {
            $pesan_error = 'Email sudah digunakan!';
        } else {
            // Mengamankan password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            // Menyimpan akun pelanggan
            $simpan = $db->insert('users', [
                'nama' => $nama,
                'email' => $email,
                'password' => $password_hash,
                'role' => 'user'
            ]);

            if ($simpan > 0) {
                $pesan_berhasil = 'Pendaftaran berhasil! Silakan login.';
            } else {
                $pesan_error = 'Pendaftaran gagal. Silakan coba lagi.';
            }
        }
    }
}
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | PETCARE</title>
    <link rel="stylesheet" href="/penitipan_hewan/assets/css/adminlte.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css">
</head>
<body class="login-page bg-body-secondary">
    <main class="login-box">
        <div class="card">
            <div class="card-body login-card-body">
                <div class="text-center mb-3">
                    <i class="bi bi-heart-pulse-fill text-success"
                        style="font-size: 45px;"></i>
                    <h4 class="mt-2">PETCARE</h4>
                    <p class="login-box-msg">
                        Daftar sebagai Pelanggan
                    </p>
                </div>
                <?php if ($pesan_error != ''): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($pesan_error); ?>
                    </div>
                <?php endif; ?>
                <?php if ($pesan_berhasil != ''): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($pesan_berhasil); ?>
                        <br>
                        <a href="index.php" class="alert-link">
                            Login sekarang
                        </a>
                    </div>
                <?php endif; ?>
                <?php if ($pesan_berhasil == ''): ?>
                <form action="" method="post">
                    <div class="input-group mb-3">
                        <input
                            type="text"
                            name="nama"
                            class="form-control"
                            placeholder="Nama Lengkap"
                            value="<?= htmlspecialchars($_POST['nama'] ?? ''); ?>"
                            required>
                        <div class="input-group-text">
                            <i class="bi bi-person"></i>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="Email"
                            value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
                            required>
                        <div class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="Password (minimal 8 karakter)"
                            required>
                        <div class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input
                            type="password"
                            name="konfirmasi"
                            class="form-control"
                            placeholder="Konfirmasi Password"
                            required>
                        <div class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </div>
                    </div>
                    <div class="d-grid mb-3">
                        <button
                            type="submit"
                            name="daftar"
                            class="btn btn-success">
                            Daftar Sekarang
                        </button>
                    </div>
                </form>
                <?php endif; ?>
                <hr>
                <p class="text-center mb-0">
                    Sudah memiliki akun?
                    <a href="/penitipan_hewan/index.php" class="text-success fw-bold">
                        Login Sekarang
                    </a>
                </p>
            </div>
        </div>
        <p class="text-center text-secondary mt-3">
            &copy; 2026 PETCARE
            <br>
            Layanan Penitipan Hewan
        </p>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/penitipan_hewan/assets/js/adminlte.js"></script>
</body>
</html>