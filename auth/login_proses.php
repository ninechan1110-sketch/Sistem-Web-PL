<?php
session_start();
include "../config/koneksi.php";

$username       = trim(mysqli_real_escape_string($conn, $_POST['username'] ?? ''));
$password_input = trim($_POST['password'] ?? '');

// Jika username atau password kosong
if (empty($username) || empty($password_input)) {
    header("Location: ../login.php?pesan=kosong");
    exit;
}

$password_md5 = md5($password_input);

// 1. CEK KE TABEL ADMIN DULU
$query_admin = mysqli_query($conn, "SELECT * FROM admin WHERE username='$username'");

if ($query_admin && mysqli_num_rows($query_admin) > 0) {
    $data = mysqli_fetch_assoc($query_admin);
    
    // Cek password Admin (MD5, Hash, atau Plain Text)
    if ($password_input === $data['password'] || $password_md5 === $data['password'] || password_verify($password_input, $data['password'])) {
        $_SESSION['id_user']  = $data['id'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['nama']     = $data['nama'] ?? $data['username'];
        $_SESSION['role']     = 'admin';

        header("Location: ../admin/dashboard.php");
        exit;
    }
}

// 2. CEK KE TABEL PELANGGAN
$query_pelanggan = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");

if ($query_pelanggan && mysqli_num_rows($query_pelanggan) > 0) {
    $data = mysqli_fetch_assoc($query_pelanggan);
    
    // Cek password Pelanggan (Bcrypt Hash, MD5, atau Plain Text)
    if (password_verify($password_input, $data['password']) || $password_input === $data['password'] || $password_md5 === $data['password']) {
        $_SESSION['id_user']  = $data['id'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['nama']     = $data['nama_lengkap'] ?? $data['nama'] ?? $data['username'];
        $_SESSION['role']     = 'pelanggan';

        header("Location: ../pelanggan/dashboard.php");
        exit;
    }
}

// 3. JIKA USERNAME TIDAK ADA ATAU PASSWORD SALAH
header("Location: ../login.php?pesan=gagal");
exit;
?>