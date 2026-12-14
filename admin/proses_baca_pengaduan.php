<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id_pengaduan = (int)$_GET['id'];
    
    // Ubah status menjadi Selesai / Dibaca
    mysqli_query($conn, "UPDATE pengaduan SET status_baca = 'Selesai' WHERE id = '$id_pengaduan'");
}

// Redirect kembali ke halaman sebelumnya secara dinamis
$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'dashboard.php';
header("Location: " . $redirect);
exit;
?>