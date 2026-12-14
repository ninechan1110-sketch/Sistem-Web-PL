<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengajuan = mysqli_real_escape_string($conn, $_POST['id_pengajuan'] ?? '');
    $aksi         = mysqli_real_escape_string($conn, $_POST['aksi'] ?? '');

    if (empty($id_pengajuan)) {
        header("Location: dashboard.php");
        exit;
    }

    // Ambil status pengujian saat ini untuk kebutuhan log histori
    $q_curr = mysqli_query($conn, "SELECT status FROM pengajuan WHERE id = '$id_pengajuan'");
    $d_curr = mysqli_fetch_assoc($q_curr);
    $status_sekarang = $d_curr['status'] ?? 'Sampel Diterima';

    // 1. JIKA ADMIN MENYETUJUI PEMBAYARAN (LUNAS)
    if ($aksi == 'terima') {
        $query = "UPDATE pengajuan SET status_pembayaran = 'Lunas' WHERE id = '$id_pengajuan'";
        mysqli_query($conn, $query);

        $catatan_log = "Pembayaran telah diverifikasi dan dikonfirmasi LUNAS oleh admin.";
        mysqli_query($conn, "INSERT INTO histori_status (id_pengajuan, status, catatan) VALUES ('$id_pengajuan', '$status_sekarang', '$catatan_log')");

    // 2. JIKA ADMIN MENOLAK BUKTI TRANSFER
    } elseif ($aksi == 'tolak') {
        $catatan = mysqli_real_escape_string($conn, $_POST['catatan_pembayaran'] ?? 'Bukti transfer tidak valid / tidak sesuai.');
        $query = "UPDATE pengajuan SET status_pembayaran = 'Ditolak', catatan = '$catatan' WHERE id = '$id_pengajuan'";
        mysqli_query($conn, $query);

        $catatan_log = "Bukti pembayaran ditolak. Alasan: " . $catatan;
        mysqli_query($conn, "INSERT INTO histori_status (id_pengajuan, status, catatan) VALUES ('$id_pengajuan', '$status_sekarang', '$catatan_log')");

    // 3. JIKA ADMIN MENGUNGGAH BILL PENYESUAIAN BARU (KEDALUWARSA)
    } elseif ($aksi == 'upload_bill_baru') {
        if (isset($_FILES['file_bill_baru']) && $_FILES['file_bill_baru']['error'] === UPLOAD_ERR_OK) {
            $file_tmp   = $_FILES['file_bill_baru']['tmp_name'];
            $file_name  = $_FILES['file_bill_baru']['name'];
            $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $nama_bill  = 'BILL_RENEW_' . time() . '_' . rand(100, 999) . '.' . $file_ext;
            $target_dir = "../assets/upload_bill/";

            if (!is_dir($target_dir)) { 
                mkdir($target_dir, 0777, true); 
            }

            if (move_uploaded_file($file_tmp, $target_dir . $nama_bill)) {
                // Perbarui bill, reset status bayar, dan set tenggat 7 hari baru
                $tgl_tenggat_baru = date('Y-m-d H:i:s', strtotime('+7 days'));
                $query = "UPDATE pengajuan SET 
                            file_bill_baru = '$nama_bill', 
                            status_pembayaran = 'Belum Bayar',
                            tgl_tenggat_bill = '$tgl_tenggat_baru'
                          WHERE id = '$id_pengajuan'";
                mysqli_query($conn, $query);

                $catatan_log = "Admin telah menerbitkan berkas tagihan (Bill) penyesuaian baru.";
                mysqli_query($conn, "INSERT INTO histori_status (id_pengajuan, status, catatan) VALUES ('$id_pengajuan', '$status_sekarang', '$catatan_log')");
            }
        }
    }
}

header("Location: dashboard.php?status=verifikasi_sukses");
exit;
?>