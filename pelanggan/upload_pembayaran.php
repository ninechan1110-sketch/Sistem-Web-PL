<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengajuan = mysqli_real_escape_string($conn, $_POST['id_pengajuan'] ?? '');

    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['bukti_transfer']['tmp_name'];
        $file_name = $_FILES['bukti_transfer']['name'];
        
        $nama_file_bukti = 'PAY_' . time() . '_' . basename($file_name);
        $target_dir       = "../assets/upload_pembayaran/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($file_tmp, $target_dir . $nama_file_bukti)) {
            $query = "UPDATE pengajuan SET bukti_pembayaran = '$nama_file_bukti', status_pembayaran = 'Menunggu Verifikasi' WHERE id = '$id_pengajuan'";
            if (mysqli_query($conn, $query)) {
                header("Location: dashboard.php?pesan=upload_pembayaran_sukses");
                exit;
            }
        }
    }
}

header("Location: dashboard.php");
exit;
?>