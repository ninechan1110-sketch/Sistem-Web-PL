<?php
session_start();
include "../config/koneksi.php";

// Proteksi Akses Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pengajuan'])) {
    $id_pengajuan     = mysqli_real_escape_string($conn, $_POST['id_pengajuan']);
    $alasan_penolakan = mysqli_real_escape_string($conn, $_POST['alasan_penolakan']);

    $status_baru = "Pengajuan Ditolak";

    // Update status dan simpan alasan penolakan kontrak/surat
    $query = "UPDATE pengajuan 
              SET status = '$status_baru', alasan_penolakan = '$alasan_penolakan' 
              WHERE id = '$id_pengajuan'";

    if (mysqli_query($conn, $query)) {
        header("Location: dashboard.php?msg=ditolak");
        exit;
    } else {
        echo "Gagal menolak permohonan: " . mysqli_error($conn);
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>