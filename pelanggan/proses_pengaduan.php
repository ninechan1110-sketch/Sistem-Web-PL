<?php
session_start();
include "../config/koneksi.php";

// Cek sesi login
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];
$q_user = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");
$d_user = mysqli_fetch_assoc($q_user);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengajuan = (int)$_POST['id_pengajuan'];
    $id_pelanggan = (int)$_POST['id_pelanggan'];

    // =========================
    // TANGKAP DATA KELUHAN
    // =========================
    $keluhan_manajemen_prosedur = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_manajemen_prosedur'] ?? ''
    );

    $keluhan_manajemen_waktu_uji = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_manajemen_waktu_uji'] ?? ''
    );

    $keluhan_manajemen_waktu_laporan = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_manajemen_waktu_laporan'] ?? ''
    );

    $keluhan_manajemen_barang_uji = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_manajemen_barang_uji'] ?? ''
    );

    $keluhan_manajemen_lainnya = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_manajemen_lainnya'] ?? ''
    );

    $keluhan_teknik_metode = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_teknik_metode'] ?? ''
    );

    $keluhan_teknik_peralatan = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_teknik_peralatan'] ?? ''
    );

    $keluhan_teknik_personel = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_teknik_personel'] ?? ''
    );

    $keluhan_teknik_hasil = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_teknik_hasil'] ?? ''
    );

    $keluhan_teknik_lainnya = mysqli_real_escape_string(
        $conn,
        $_POST['keluhan_teknik_lainnya'] ?? ''
    );

    $isi_keluhan = mysqli_real_escape_string(
        $conn,
        $_POST['isi_keluhan'] ?? ''
    );

    // =========================
    // UPLOAD FILE PENDUKUNG
    // =========================
    $nama_file   = $_FILES['file_pendukung']['name'] ?? '';
    $ukuran_file = $_FILES['file_pendukung']['size'] ?? 0;
    $tmp_file    = $_FILES['file_pendukung']['tmp_name'] ?? '';
    $ext         = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];

    if (!empty($nama_file)) {

        if (
            in_array($ext, $allowed_ext) &&
            $ukuran_file <= 5 * 1024 * 1024
        ) {

            $nama_file_baru = "F79_" . $id_pengajuan . "_" . time() . "." . $ext;

            $upload_dir = "../assets/upload_komplain/";
            $destination = $upload_dir . $nama_file_baru;

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($tmp_file, $destination)) {

                // =========================
                // SIMPAN DATA PENGADUAN
                // =========================
                $query_insert = "INSERT INTO pengaduan_f79 (
                    id_pengajuan,
                    id_pelanggan,
                    manajemen_prosedur,
                    manajemen_waktu_uji,
                    manajemen_waktu_laporan,
                    manajemen_barang_uji,
                    manajemen_lainnya,
                    teknik_metode,
                    teknik_peralatan,
                    teknik_personel,
                    teknik_hasil,
                    teknik_lainnya,
                    keterangan_tambahan,
                    file_survei,
                    tanggal_pengaduan
                ) VALUES (
                    '$id_pengajuan',
                    '$id_pelanggan',
                    '$keluhan_manajemen_prosedur',
                    '$keluhan_manajemen_waktu_uji',
                    '$keluhan_manajemen_waktu_laporan',
                    '$keluhan_manajemen_barang_uji',
                    '$keluhan_manajemen_lainnya',
                    '$keluhan_teknik_metode',
                    '$keluhan_teknik_peralatan',
                    '$keluhan_teknik_personel',
                    '$keluhan_teknik_hasil',
                    '$keluhan_teknik_lainnya',
                    '$isi_keluhan',
                    '$nama_file_baru',
                    NOW()
                )";

                mysqli_query($conn, $query_insert);

                // =========================
                // AMBIL DATA PENGAJUAN
                // =========================
                $q_info = mysqli_query(
                    $conn,
                    "SELECT no_lp, jenis_contoh
                     FROM pengajuan
                     WHERE id = '$id_pengajuan'"
                );

                $d_info = mysqli_fetch_assoc($q_info);

                $no_lp = $d_info['no_lp'] ?? '-';
                $j_contoh = $d_info['jenis_contoh'] ?? '-';
                $nama_user = $d_user['nama_lengkap'] ?? $username;

                // =========================
                // WHATSAPP ADMIN LAB
                // =========================
                $no_wa_admin = "6281515522334";

                /*
                 * Template pesan WhatsApp.
                 *
                 * \n = pindah baris
                 * *text* = tulisan tebal di WhatsApp
                 */
                $pesan_wa = 
                    "Halo Admin BRMP,\n\n" .
                    "Saya *{$nama_user}* telah mengirimkan *Form Pengaduan (F 7.9)*.\n\n" .
                    "*Detail Pengaduan:*\n" .
                    "No. LP: *{$no_lp}*\n" .
                    "Jenis Contoh: *{$j_contoh}*\n\n" .
                    "Saya ingin menindaklanjuti pengaduan yang telah saya sampaikan. " .
                    "Mohon bantuan dan konfirmasi terkait proses penanganannya.\n\n" .
                    "Terima kasih.";

                // Encode pesan agar aman digunakan pada URL WhatsApp
                $pesan_wa_encoded = urlencode($pesan_wa);

                // Link WhatsApp dengan template otomatis
                $link_wa = "https://wa.me/{$no_wa_admin}?text={$pesan_wa_encoded}";

                // =========================
                // QR CODE WHATSAPP
                // =========================
                // QR Code mengarah ke LINK WHATSAPP
                // yang sama dengan tombol di bawah.
                $qr_code_url =
                    "https://api.qrserver.com/v1/create-qr-code/" .
                    "?size=220x220&data=" .
                    urlencode($link_wa);

            } else {

                header("Location: dashboard.php?pesan=gagal_komplain");
                exit;
            }

        } else {

            header("Location: dashboard.php?pesan=gagal_komplain");
            exit;
        }

    } else {

        header("Location: dashboard.php?pesan=gagal_komplain");
        exit;
    }

} else {

    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Pengaduan Berhasil | BRMP</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f5f7fb;
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .card-sukses {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,.08);
            max-width: 500px;
            width: 100%;
            padding: 35px;
            text-align: center;
        }

        .icon-success {
            font-size: 60px;
            color: #198754;
            margin-bottom: 15px;
        }

        .qr-box {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
            display: inline-block;
        }

        .qr-box img {
            width: 180px;
            height: 180px;
            object-fit: contain;
        }

        .detail-pengaduan {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 14px 18px;
            margin: 15px 0;
            text-align: left;
            font-size: 13px;
        }

        .detail-pengaduan .label {
            color: #6c757d;
        }

        .detail-pengaduan .value {
            font-weight: 600;
            color: #212529;
        }

    </style>

</head>

<body>

<div class="card-sukses">

    <!-- ICON BERHASIL -->
    <div class="icon-success">
        <i class="fa-solid fa-circle-check"></i>
    </div>

    <h3 class="fw-bold text-dark mb-2">
        Pengaduan Berhasil Dikirim!
    </h3>

    <p class="text-secondary small mb-3">
        Berkas Form Pengaduan (F 7.9) Anda telah berhasil
        diunggah dan disimpan oleh sistem.
    </p>

    <!-- DETAIL PENGADUAN -->
    <div class="detail-pengaduan">

        <div class="d-flex justify-content-between gap-3 mb-2">
            <span class="label">
                Nama
            </span>

            <span class="value text-end">
                <?= htmlspecialchars($nama_user); ?>
            </span>
        </div>

        <div class="d-flex justify-content-between gap-3 mb-2">
            <span class="label">
                No. LP
            </span>

            <span class="value text-end">
                <?= htmlspecialchars($no_lp); ?>
            </span>
        </div>

        <div class="d-flex justify-content-between gap-3">
            <span class="label">
                Jenis Contoh
            </span>

            <span class="value text-end">
                <?= htmlspecialchars($j_contoh); ?>
            </span>
        </div>

    </div>

    <p class="text-secondary small mb-3">
        Silakan lanjutkan diskusi penanganan keluhan
        dengan admin laboratorium melalui WhatsApp.
    </p>

    <!-- QR CODE WHATSAPP ADMIN -->
    <div class="qr-box">

        <img
            src="<?= htmlspecialchars($qr_code_url); ?>"
            alt="QR Code WhatsApp Admin"
        >

        <p class="text-muted small mt-2 mb-0 fw-semibold">
            <i class="fa-solid fa-qrcode me-1"></i>
            Scan QR untuk Chat WhatsApp
        </p>

    </div>

    <!-- TOMBOL WHATSAPP -->
    <div class="d-grid gap-2">

        <a
            href="<?= htmlspecialchars($link_wa); ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="btn btn-success rounded-pill fw-semibold py-2"
        >

            <i class="fa-brands fa-whatsapp me-2 fs-5 align-middle"></i>

            Lanjut Chat WhatsApp Sekarang

        </a>

        <a
            href="dashboard.php"
            class="btn btn-light text-secondary rounded-pill fw-semibold py-2"
        >
            Kembali ke Dashboard
        </a>

    </div>

</div>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>