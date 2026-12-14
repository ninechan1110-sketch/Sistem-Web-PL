<?php
session_start();
include "../config/koneksi.php";

// Cek apakah admin sudah login
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengajuan = mysqli_real_escape_string($conn, $_POST['id_pengajuan']);
    
    // 1. Tentukan folder tujuan penyimpanan file LHU
    $target_dir = "../assets/upload_lhu/";
    
    // Buat folder otomatis jika belum ada di server
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = $_FILES['file_lhu']['name'];
    $file_tmp  = $_FILES['file_lhu']['tmp_name'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // 2. Validasi ekstensi file harus PDF
    if ($file_ext == "pdf") {
        
        // Buat nama file unik agar tidak saling menimpa
        $new_file_name = "LHU_" . time() . "_" . rand(100, 999) . ".pdf";
        $target_file   = $target_dir . $new_file_name;

        // 3. Pindahkan file dari penyimpanan sementara ke folder target
        if (move_uploaded_file($file_tmp, $target_file)) {
            
            // 4. Update nama file LHU ke database
            $query_update = "UPDATE pengajuan SET file_lhu = '$new_file_name' WHERE id = '$id_pengajuan'";
            
            if (mysqli_query($conn, $query_update)) {
                // Berhasil -> Kembali ke laporan_uji.php dengan pesan sukses
                header("Location: laporan_uji.php?pesan=sukses_upload");
                exit;
            } else {
                echo "Gagal mengupdate database: " . mysqli_error($conn);
            }
        } else {
            echo "Gagal mengunggah file PDF ke folder tujuan. Pastikan folder assets/upload_lhu dapat diakses.";
        }
    } else {
        echo "<script>alert('Format file harus PDF!'); window.location.href='laporan_uji.php';</script>";
    }
} else {
    header("Location: laporan_uji.php");
    exit;
}
?>