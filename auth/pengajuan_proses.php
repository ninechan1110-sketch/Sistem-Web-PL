<?php
session_start();
include "../config/koneksi.php";

// 1. Cek apakah user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_pelanggan = $_SESSION['id_user'];

// 2. Tangkap semua data dari form pengajuan.php
$nama_pemohon   = mysqli_real_escape_string($conn, $_POST['nama_pemohon'] ?? '');
$pekerjaan      = mysqli_real_escape_string($conn, $_POST['pekerjaan'] ?? '');
$instansi       = mysqli_real_escape_string($conn, $_POST['instansi'] ?? '');
$email_form     = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
$nama_contoh    = mysqli_real_escape_string($conn, $_POST['nama_contoh'] ?? '');
$jenis_contoh   = mysqli_real_escape_string($conn, $_POST['jenis_contoh'] ?? '');
$jumlah         = mysqli_real_escape_string($conn, $_POST['jumlah'] ?? 0);
$kondisi_contoh = mysqli_real_escape_string($conn, $_POST['Kondisi_contoh'] ?? $_POST['kondisi_contoh'] ?? '');

// PROSES PENGGABUNGAN CHECKBOX JENIS PENGUJIAN (MULTIPLE SELECTION)
if (isset($_POST['jenis_uji']) && is_array($_POST['jenis_uji'])) {
    // Menggabungkan pilihan array menjadi string terpisah koma (contoh: "Air, Protein Kasar, Abu")
    $jenis_uji = mysqli_real_escape_string($conn, implode(", ", $_POST['jenis_uji']));
} else {
    $jenis_uji = mysqli_real_escape_string($conn, $_POST['jenis_uji'] ?? '');
}

$catatan        = mysqli_real_escape_string($conn, $_POST['Catatan'] ?? $_POST['catatan'] ?? '');

// 3. Proses Upload Surat Permohonan
$nama_file_surat = "";
if (isset($_FILES['surat_permohonan']) && $_FILES['surat_permohonan']['error'] === UPLOAD_ERR_OK) {
    $file_tmp  = $_FILES['surat_permohonan']['tmp_name'];
    $file_name = $_FILES['surat_permohonan']['name'];

    $nama_file_surat = basename($file_name); 
    $target_dir      = "../assets/upload_surat/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    move_uploaded_file($file_tmp, $target_dir . $nama_file_surat);
}

// 4. Simpan Data Pengajuan Lengkap ke Database
$query = "INSERT INTO pengajuan 
          (id_pelanggan, nama_pemohon, email_form, nama_instansi, pekerjaan, nama_contoh, jenis_contoh, jumlah, kondisi_contoh, jenis_pengujian, deskripsi, surat_permohonan, status, tanggal_pengajuan) 
          VALUES 
          ('$id_pelanggan', '$nama_pemohon', '$email_form', '$instansi', '$pekerjaan', '$nama_contoh', '$jenis_contoh', '$jumlah', '$kondisi_contoh', '$jenis_uji', '$catatan', '$nama_file_surat', 'Pengajuan Ditinjau', NOW())";

if (mysqli_query($conn, $query)) {
    header("Location: ../pelanggan/dashboard.php?pesan=sukses_pengajuan");
    exit;
} else {
    echo "Gagal menyimpan pengajuan: " . mysqli_error($conn);
}
?>