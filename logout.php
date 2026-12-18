
<?php
session_start();

// Menghapus semua data session
$_SESSION = [];

// Menghapus cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Menghancurkan session
session_destroy();

// Kembali ke halaman login
header("Location: /penitipan_hewan/index.php");
exit;
?>
