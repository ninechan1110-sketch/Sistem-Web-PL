<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username']) || !isset($_POST['id_pengajuan'])) {
    header("Location: status.php");
    exit;
}

$id_pengajuan = $_POST['id_pengajuan'];
$tahun_ini    = date('Y');

// Hitung berapa banyak sampel yang SUDAH punya Nomor LP di tahun ini
$q_cek = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE no_lp IS NOT NULL AND YEAR(tanggal_pengajuan) = '$tahun_ini'");
$d_cek = mysqli_fetch_assoc($q_cek);

// Buat urutan LP baru (Contoh: LP-2026-0001, LP-2026-0002)
$urutan = $d_cek['total'] + 1;
$nomor_lp_baru = "LP-" . $tahun_ini . "-" . sprintf("%04d", $urutan);

// Update database HeidiSQL
$status_baru = "Sampel Diterima / Proses Pengujian";
$query_update = "UPDATE pengajuan SET no_lp = '$no_lp_baru', status = '$status_baru' WHERE id = '$id_pengajuan'";

if (mysqli_query($conn, $query_update)) {
    header("Location: status.php?msg=lp_berhasil");
    exit;
} else {
    echo "Gagal memperbarui Nomor LP: " . mysqli_error($conn);
}
?>