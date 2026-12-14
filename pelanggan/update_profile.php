<?php
session_start();
include "../config/koneksi.php";

// Cek sesi login pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Tangkap data dari form profile.php
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap'] ?? '');
    $email        = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $no_hp        = mysqli_real_escape_string($conn, $_POST['no_hp'] ?? '');
    $instansi     = mysqli_real_escape_string($conn, $_POST['instansi'] ?? '');
    $pekerjaan    = mysqli_real_escape_string($conn, $_POST['pekerjaan'] ?? '');
    $alamat       = mysqli_real_escape_string($conn, $_POST['alamat'] ?? '');

    // Cek jika ada foto baru yang diunggah
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $nama_file   = $_FILES['foto']['name'];
        $tmp_name    = $_FILES['foto']['tmp_name'];
        $ukuran_file = $_FILES['foto']['size'];

        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allowed)) {
            if ($ukuran_file <= 2097152) { // Maksimal 2MB
                $nama_foto_baru = "profile_" . time() . "_" . rand(100, 999) . "." . $ext;
                
                // KEMBALIKAN TARGET KE FOLDER ASSETS/UPLOAD/
                $target_dir = "../assets/upload/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $target_file = $target_dir . $nama_foto_baru;

                // Ambil data foto lama dari database untuk dihapus
                $q_foto_lama = mysqli_query($conn, "SELECT foto FROM pelanggan WHERE username='$username'");
                $d_foto_lama = mysqli_fetch_assoc($q_foto_lama);
                $foto_lama   = $d_foto_lama['foto'] ?? '';

                if (move_uploaded_file($tmp_name, $target_file)) {
                    
                    // HAPUS FOTO LAMA DI FOLDER UPLOAD
                    if (!empty($foto_lama)) {
                        if (file_exists("../assets/upload/" . $foto_lama)) {
                            unlink("../assets/upload/" . $foto_lama);
                        }
                    }

                    // UPDATE DATABASE DENGAN FOTO BARU
                    $query = "UPDATE pelanggan SET 
                                nama_lengkap = '$nama_lengkap',
                                email = '$email',
                                no_hp = '$no_hp',
                                instansi = '$instansi',
                                pekerjaan = '$pekerjaan',
                                alamat = '$alamat',
                                foto = '$nama_foto_baru'
                              WHERE username = '$username'";

                    if (mysqli_query($conn, $query)) {
                        echo "<script>alert('Profil dan foto berhasil diperbarui!'); window.location.href='profile.php';</script>";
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
        // Update data diri tanpa mengganti foto
        $query = "UPDATE pelanggan SET 
                    nama_lengkap = '$nama_lengkap',
                    email = '$email',
                    no_hp = '$no_hp',
                    instansi = '$instansi',
                    pekerjaan = '$pekerjaan',
                    alamat = '$alamat'
                  WHERE username = '$username'";

        if (mysqli_query($conn, $query)) {
            echo "<script>alert('Profil berhasil diperbarui!'); window.location.href='profile.php';</script>";
            exit;
        } else {
            echo "Gagal update database: " . mysqli_error($conn);
        }
    }
} else {
    header("Location: profile.php");
    exit;
}
?>