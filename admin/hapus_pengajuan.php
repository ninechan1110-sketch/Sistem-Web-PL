<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Hapus data pengajuan berdasarkan ID
    mysqli_query($conn, "DELETE FROM pengajuan WHERE id = '$id'");

    // Redirect kembali ke halaman kelola pengajuan
    header("Location: kelola_pengajuan.php?status=hapus_sukses");
    exit;
}