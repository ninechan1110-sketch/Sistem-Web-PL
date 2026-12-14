<?php
include "../config/koneksi.php";

if(isset($_POST['register'])){

    $nama       = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $instansi   = mysqli_real_escape_string($conn, $_POST['instansi']);
    $pekerjaan  = mysqli_real_escape_string($conn, $_POST['pekerjaan']);
    $email      = mysqli_real_escape_string($conn, $_POST['email']);
    $no_hp      = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat     = mysqli_real_escape_string($conn, $_POST['alamat']);
    $username   = mysqli_real_escape_string($conn, $_POST['username']);

    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek username apakah sudah ada
    $cek = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");

    if(mysqli_num_rows($cek) > 0){
        echo "<script>
        alert('Username sudah digunakan! Harap gunakan username lain.');
        window.location='../register.php';
        </script>";
        exit;
    }

    // Validasi & Upload Berkas KTP
    if(!isset($_FILES['foto_ktp']) || $_FILES['foto_ktp']['error'] !== UPLOAD_ERR_OK){
        echo "<script>
        alert('Harap unggah bukti Foto atau Scan KTP Anda!');
        history.back();
        </script>";
        exit;
    }

    $file_ktp    = $_FILES['foto_ktp'];
    $file_name   = $file_ktp['name'];
    $tmp_name    = $file_ktp['tmp_name'];
    $file_size   = $file_ktp['size'];
    $ext         = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    if(!in_array($ext, $allowed_ext)){
        echo "<script>
        alert('Format file KTP tidak valid! Hanya diperbolehkan berkas JPG, PNG, atau PDF.');
        history.back();
        </script>";
        exit;
    }

    // Maksimal 2MB (2 * 1024 * 1024 byte)
    if($file_size > 2097152){
        echo "<script>
        alert('Ukuran file KTP terlalu besar! Maksimal 2MB.');
        history.back();
        </script>";
        exit;
    }

    // Target folder upload KTP
    $target_dir = "../assets/upload_ktp/";
    if(!file_exists($target_dir)){
        mkdir($target_dir, 0777, true);
    }

    $nama_ktp_baru = "ktp_" . time() . "_" . uniqid() . "." . $ext;
    $target_path   = $target_dir . $nama_ktp_baru;

    if(!move_uploaded_file($tmp_name, $target_path)){
        echo "<script>
        alert('Gagal mengunggah berkas KTP ke server! Silakan coba kembali.');
        history.back();
        </script>";
        exit;
    }

    // Cek dan pastikan kolom foto_ktp ada di tabel pelanggan (auto-healing)
    $col_check = mysqli_query($conn, "SHOW COLUMNS FROM pelanggan LIKE 'foto_ktp'");
    if(mysqli_num_rows($col_check) == 0){
        mysqli_query($conn, "ALTER TABLE pelanggan ADD COLUMN foto_ktp VARCHAR(255) NULL AFTER foto");
    }

    // Bersihkan kolom status_verifikasi dan catatan_verifikasi jika masih ada di database
    $col_status = mysqli_query($conn, "SHOW COLUMNS FROM pelanggan LIKE 'status_verifikasi'");
    if($col_status && mysqli_num_rows($col_status) > 0){
        mysqli_query($conn, "ALTER TABLE pelanggan DROP COLUMN status_verifikasi");
    }
    $col_catatan = mysqli_query($conn, "SHOW COLUMNS FROM pelanggan LIKE 'catatan_verifikasi'");
    if($col_catatan && mysqli_num_rows($col_catatan) > 0){
        mysqli_query($conn, "ALTER TABLE pelanggan DROP COLUMN catatan_verifikasi");
    }

    // Query INSERT data registrasi pelanggan termasuk foto_ktp
    $sql = "INSERT INTO pelanggan (nama_lengkap, instansi, pekerjaan, email, no_hp, alamat, username, password, foto_ktp) 
            VALUES ('$nama', '$instansi', '$pekerjaan', '$email', '$no_hp', '$alamat', '$username', '$password', '$nama_ktp_baru')";

    $query = mysqli_query($conn, $sql);

    if($query){
        echo "<script>
        alert('Registrasi berhasil! Akun Anda telah aktif, silakan login.');
        window.location='../login.php';
        </script>";
    }else{
        // Bersihkan file yang terupload jika query insert gagal
        if(file_exists($target_path)){
            unlink($target_path);
        }
        echo "<script>
        alert('Registrasi gagal: " . addslashes(mysqli_error($conn)) . "');
        history.back();
        </script>";
    }

}
?>
