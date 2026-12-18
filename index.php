<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
date_default_timezone_set("Asia/Jakarta");
$pesan_login='';

if (isset($_POST['clogin'])) {
    $tuser = trim($_POST['tuser']);
    $tpass = ($_POST['tpass']);

    require_once 'config.php';

    $db = new Database();

    // mengambil akun berdasarkan email
    $d = $db->get("users", [
        'email' => $tuser
    ]);

    $login_valid = false;

    if ($d) {
        //memeriksa password hasil register
        if (password_verify ($tpass,$d['password'])) {
            $login_valid = true;
        }
        //memeriksa password lama dengan md5
        elseif (md5($tpass) === $d['password']) {
            $login_valid = true;
        }
    }
    if ($login_valid) {
        $role = $d['role'];
        session_regenerate_id(true);
        unset($_SESSION['admin'],$_SESSION['user']);
        $_SESSION[$role] = true;
        $_SESSION['id_user'] = $d['id_user'];

        if ($role == 'admin') {
            header ("Location: /penitipan_hewan/admin/index.php");
        } else {
            header("Location: /penitipan_hewan/user/index.php");
        }
        exit;
    } else {
        $pesan_login = 'Email atau password salah';
    }
}
?>


<?php if(!empty($pesan_login)): ?>
        <div class="alert alert-danger mt-2">
            <?= $pesan_login; ?>
        </div>
    <?php endif; ?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login | PETCARE</title>

    <link rel="stylesheet" href="/penitipan_hewan/assets/css/adminlte.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css">
</head>

<body class="login-page bg-body-secondary">

    <main class="login-box">

        <div class="login-logo">
            <a href="index.php">
            </a>
        </div>

        <div class="card">

            <div class="card-body login-card-body">

                <div class="text-center mb-3">
                    <i class="bi bi-heart-pulse-fill text-success"
                        style="font-size: 45px;"></i>

                    <h4 class="mt-2">PETCARE</h4>

                    <p class="login-box-msg">
                        Penitipan Hewan
                    </p>
                </div>

                <form action="" method="post">

                    <div class="input-group mb-3">

                        <input
                            name="tuser"
                            type="text"
                            class="form-control"
                            placeholder="Email"
                            required>

                        <div class="input-group-text">
                            <span class="bi bi-person"></span>
                        </div>

                    </div>

                    <div class="input-group mb-3">

                        <input
                            name="tpass"
                            type="password"
                            class="form-control"
                            placeholder="Password"
                            required>

                        <div class="input-group-text">
                            <span class="bi bi-lock-fill"></span>
                        </div>

                    </div>

                    <div class="row">

                        <div class="col-7">
                            <div class="form-check">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="ingat">

                                <label class="form-check-label" for="ingat">
                                    Ingat saya
                                </label>
                            </div>
                        </div>

                        <div class="col-5">
                            <div class="d-grid">
                                <button
                                    type="submit"
                                    name="clogin"
                                    class="btn btn-success">
                                    Masuk
                                </button>
                            </div>
                        </div>

                    </div>

                </form>

                <hr>

                <p class="text-center mb-0">
                    Belum memiliki akun?
                    <a href="/penitipan_hewan/register.php" class="text-success fw-bold">
                        Daftar Sekarang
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
