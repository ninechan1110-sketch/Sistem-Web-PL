<?php
session_start();
include "../config/koneksi.php";

// 1. Cek Sesi Login Pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$id_pengajuan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Ambil ID Pelanggan yang Sedang Login
$q_user = mysqli_query($conn, "SELECT id FROM pelanggan WHERE username='$username' LIMIT 1");
$user   = mysqli_fetch_assoc($q_user);

if (!$user) {
    header("Location: ../login.php");
    exit;
}

$id_pelanggan = $user['id'];

// 3. Validasi Keamanan: Pastikan Pengajuan Ada & Merupakan Milik Pelanggan Ini
$q_cek = mysqli_query($conn, "SELECT * FROM pengajuan WHERE id='$id_pengajuan' AND id_pelanggan='$id_pelanggan'");
$data  = mysqli_fetch_assoc($q_cek);

if (!$data) {
    echo "<script>
            alert('Data pengajuan tidak ditemukan atau Anda tidak memiliki akses!');
            window.location.href='dashboard.php';
          </script>";
    exit;
}

// 4. PENJAGAAN UTAMA: Jika Nomor LP Sudah Diterbitkan Admin, Batalkan Akses Pembatalan
if (!empty($data['no_lp'])) {
    echo "<script>
            alert('Pengajuan tidak dapat dibatalkan karena Nomor LP telah diterbitkan oleh admin!');
            window.location.href='dashboard.php';
          </script>";
    exit;
}

// 5. Update Status Pengajuan Menjadi 'Dibatalkan Pelanggan'
$query_batal = "UPDATE pengajuan SET status='Dibatalkan Pelanggan' WHERE id='$id_pengajuan' AND id_pelanggan='$id_pelanggan'";

if (mysqli_query($conn, $query_batal)) {
    echo "<script>
            alert('Pengajuan pengujian berhasil dibatalkan.');
            window.location.href='dashboard.php#riwayat';
          </script>";
} else {
    echo "<script>
            alert('Gagal membatalkan pengajuan. Silakan coba lagi.');
            window.location.href='dashboard.php#riwayat';
          </script>";
}
?>