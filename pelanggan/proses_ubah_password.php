<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username            = $_SESSION['username'];
    $password_lama       = $_POST['password_lama'] ?? '';
    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        header("Location: profile.php?pesan=kosong");
        exit;
    }

    if ($password_baru !== $konfirmasi_password) {
        header("Location: profile.php?pesan=tidak_sama");
        exit;
    }

    $query = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");
    $data  = mysqli_fetch_assoc($query);

    if ($data) {
        $db_password = $data['password'];

        // Gunakan password_verify untuk mencocokkan password lama dengan hash di database
        // (Jaga-jaga jika ada data lama yang masih plaintext/md5, kita beri opsi fallback juga)
        $cek_lama = password_verify($password_lama, $db_password) || ($password_lama === $db_password) || (md5($password_lama) === $db_password);

        if ($cek_lama) {
            // Enkripsi password baru menggunakan password_hash agar aman dan sesuai format database
            $password_baru_hashed = password_hash($password_baru, PASSWORD_DEFAULT);

            $update = mysqli_query($conn, "UPDATE pelanggan SET password='$password_baru_hashed' WHERE username='$username'");

            if ($update) {
                header("Location: profile.php?pesan=sukses_ubah");
                exit;
            }
        } else {
            header("Location: profile.php?pesan=salah_lama");
            exit;
        }
    }
}

header("Location: profile.php");
exit;
?>