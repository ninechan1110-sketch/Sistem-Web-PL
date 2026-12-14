<?php
session_start();
include "../config/koneksi.php";

// Proteksi akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pengajuan'])) {
    $id_pengajuan = mysqli_real_escape_string($conn, $_POST['id_pengajuan']);
    
    // Format nomor LP: LP-YYYYMMDD-RandomDigit (Contoh: LP-20260731-896)
    $tanggal_kode = date('Ymd');
    $random_digit = rand(100, 999);
    $no_lp_baru = "LP-" . $tanggal_kode . "-" . $random_digit;

    $status_baru = "Sampel Diterima";

    // Update no_lp dan status di database
    $query = "UPDATE pengajuan 
              SET no_lp = '$no_lp_baru', status = '$status_baru' 
              WHERE id = '$id_pengajuan'";

    if (mysqli_query($conn, $query)) {
        header("Location: dashboard.php?status=sukses_terima");
        exit;
    } else {
        echo "Gagal memproses data: " . mysqli_error($conn);
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>