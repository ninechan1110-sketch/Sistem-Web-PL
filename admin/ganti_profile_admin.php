<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_FILES['foto_admin']) && $_FILES['foto_admin']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['foto_admin']['tmp_name'];
        $file_name  = $_FILES['foto_admin']['name'];
        $ukuran_file= $_FILES['foto_admin']['size'];

        $ext        = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed    = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allowed)) {
            if ($ukuran_file <= 2097152) { // Maksimal 2MB

                $nama_foto_baru = "admin_" . time() . "_" . rand(100, 999) . "." . $ext;
                
                $target_dir = "../assets/upload/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $target_file = $target_dir . $nama_foto_baru;

                // Ambil foto lama admin untuk dihapus
                $q_foto_lama = mysqli_query($conn, "SELECT foto FROM admin WHERE username='$username'");
                $d_foto_lama = mysqli_fetch_assoc($q_foto_lama);
                $foto_lama   = $d_foto_lama['foto'] ?? '';

                if (move_uploaded_file($file_tmp, $target_file)) {
                    
                    if (!empty($foto_lama) && file_exists($target_dir . $foto_lama)) {
                        unlink($target_dir . $foto_lama);
                    }

                    $query = "UPDATE admin SET foto = '$nama_foto_baru' WHERE username = '$username'";

                    if (mysqli_query($conn, $query)) {
                        echo "<script>
                                alert('Foto profil admin berhasil diperbarui!');
                                window.location.href = '" . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php') . "';
                              </script>";
                        exit;
                    } else {
                        echo "Gagal update database: " . mysqli_error($conn);
                    }
                } else {
                    echo "<script>alert('Gagal mengunggah foto ke server!'); window.history.back();</script>";
                }

            } else {
                echo "<script>alert('Ukuran foto terlalu besar! Maksimal 2MB.'); window.history.back();</script>";
            }
        } else {
            echo "<script>alert('Format file tidak valid! Gunakan JPG, PNG, atau WEBP.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Harap pilih file foto terlebih dahulu.'); window.history.back();</script>";
    }

} else {
    header("Location: dashboard.php");
    exit;
}
?>