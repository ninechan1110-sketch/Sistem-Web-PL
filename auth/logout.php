<?php
session_start();

// 1. Hapus semua data sesi
$_SESSION = array();

// 2. Hapus cookie sesi jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hancurkan sesi sepenuhnya
session_destroy();

// 4. Redirect kembali ke halaman login dengan pesan sukses
header("Location: ../index.php?pesan=logout");
exit;
?>