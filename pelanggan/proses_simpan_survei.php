<?php
session_start();
include "../config/koneksi.php";

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Cek sesi login pelanggan
if (!isset($_SESSION['username'])) {
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => 'Sesi telah habis, silakan login kembali.']);
        exit;
    }
    header("Location: ../login.php");
    exit;
}
$username = mysqli_real_escape_string($conn, $_SESSION['username']);

// Tandai survei selesai HANYA untuk pengajuan milik pelanggan yang login.
// Kode OTP tidak dibuat di sini; OTP dibuat dan dikirim ke email oleh proses_otp_lhu.php (aksi kirim_otp).
function tandai_survei($conn, $id, $username) {
    mysqli_query($conn, "UPDATE pengajuan SET status_survei = 'Sudah', status_otp = 'Belum', kode_otp = NULL, otp_expired = NULL
                         WHERE id = '$id'
                           AND id_pelanggan = (SELECT id FROM pelanggan WHERE username = '$username' LIMIT 1)");
    return mysqli_affected_rows($conn) >= 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pengajuan'])) {
    $id_pengajuan = intval($_POST['id_pengajuan']);
    tandai_survei($conn, $id_pengajuan, $username);

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'       => 'success',
            'message'      => 'Survei dikonfirmasi. Kode OTP akan dikirim ke email Anda.',
            'id_pengajuan' => $id_pengajuan
        ]);
        exit;
    }

    // POST biasa: kembali ke dashboard dan buka modal OTP (dashboard akan meminta pengiriman OTP)
    header("Location: dashboard.php?buka_otp=" . $id_pengajuan);
    exit;

} else if (isset($_GET['id'])) {
    $id_pengajuan = intval($_GET['id']);
    tandai_survei($conn, $id_pengajuan, $username);

    // Arahkan ke Google Form resmi balai
    header("Location: https://forms.gle/iYPRd1zQcpKeX8mf6");
    exit;
} else {
    header("Location: dashboard.php");
    exit;
}
?>
