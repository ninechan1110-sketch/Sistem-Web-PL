<?php
session_start();
include "../config/koneksi.php";

// 1. Cek sesi login pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

// 2. Ambil data pelanggan dari database
$query = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");
$data  = mysqli_fetch_assoc($query);

$id_pelanggan = $data['id'];

// 3. Query Hitung Statistik Real-Time
$q_total   = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE id_pelanggan = '$id_pelanggan'");
$total_uji = mysqli_fetch_assoc($q_total)['total'];

$q_proses  = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE id_pelanggan = '$id_pelanggan' AND status != 'Selesai' AND status NOT LIKE '%Ditolak%' AND status NOT LIKE '%Dibatalkan%'");
$sedang_proses = mysqli_fetch_assoc($q_proses)['total'];

$q_selesai = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE id_pelanggan = '$id_pelanggan' AND status = 'Selesai'");
$selesai   = mysqli_fetch_assoc($q_selesai)['total'];

$q_ditolak = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE id_pelanggan = '$id_pelanggan' AND (status LIKE '%Ditolak%' OR status LIKE '%Dibatalkan%')");
$ditolak   = mysqli_fetch_assoc($q_ditolak)['total'];

// --- LOGIKA PAGINATION TABEL RIWAYAT (10 DATA PER HALAMAN) ---
$limit = 10;
$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$offset = ($page - 1) * $limit;

$total_pages = ceil($total_uji / $limit);

// 4. Query Ambil Riwayat Pengajuan Real-Time
$q_riwayat = mysqli_query($conn, "SELECT * FROM pengajuan WHERE id_pelanggan = '$id_pelanggan' ORDER BY id DESC LIMIT $limit OFFSET $offset");

$data_modals = array();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Pelanggan | BRMP</title>

    <!-- BOOTSTRAP 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FONT AWESOME ICON -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <!-- GOOGLE FONTS POPPINS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f5f7fb;
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* NAVBAR CUSTOM STYLING (DIKUNCI TINGGINYA) */
        .navbar-custom {
            background: #0f766e;
            padding: 0 25px;
            height: 70px;
            display: flex;
            align-items: center;
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: 700;
            color: white !important;
            letter-spacing: 0.5px;
            height: 100%;
            display: flex;
            align-items: center;
        }

        /* STYLE LOGO AGAR BISA BESAR TANPA MERUSAK TINGGI NAVBAR */
        .navbar-brand img {
            height: 90px;
            width: auto;
            object-fit: contain;
        }

        .nav-link {
            color: white !important;
            font-weight: 600;
        }

        .dropdown-item {
            font-size: 14px;
            font-weight: 500;
            padding: 10px 20px;
        }

        .dropdown-menu {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,.15);
        }

        /* CONTENT & TOPBAR CONTAINER */
        .content {
            padding: 25px 20px;
        }

        .topbar {
            background: white;
            padding: 18px 25px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0,0,0,.08);
            margin-bottom: 25px;
        }

        .topbar h4 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }

        .topbar p {
            font-size: 14px;
            font-weight: 500;
            color: #64748b !important;
        }

        /* CARDS STATISTIK STYLING */
        .card-dashboard {
            background: white;
            border: none;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,.08);
            transition: .3s;
            height: 100%;
        }

        .card-dashboard:hover {
            transform: translateY(-5px);
        }

        .icon {
            font-size: 32px;
            color: #0f766e;
            margin-bottom: 10px;
        }

        .icon-danger {
            color: #dc3545;
        }

        /* BUTTON & TABLE STYLING */
        .btn-ajukan {
            background: #0f766e;
            color: white;
            border-radius: 50px;
            padding: 10px 25px;
            font-weight: 600;
        }

        .btn-ajukan:hover {
            background: #115e59;
            color: white;
        }

        .table {
            background: white;
            margin-bottom: 0;
        }

        .table td, .table th {
            font-size: 14px;
            padding: 14px 10px;
        }

        /* STYLE FITUR PAGINATION */
        .page-link {
            color: #0f766e;
            border-radius: 8px;
            margin: 0 3px;
        }

        .page-item.active .page-link {
            background-color: #0f766e;
            border-color: #0f766e;
        }

        /* CHIP BADGE PARAMETER MODERN & ESTETIK */
        .badge-parameter {
            background-color: #0f766e !important;
            color: #ffffff !important;
            font-weight: 500;
            font-size: 12px;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-block;
            white-space: normal;
            word-break: break-word;
            box-shadow: 0 2px 5px rgba(15, 118, 110, 0.15);
        }

        /* KOTAK PESAN ADMIN */
        .box-pesan-admin {
            background-color: #fffbebf8;
            border: 1px solid #fde68a;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            color: #78350f;
            margin-top: 6px;
            text-align: left;
            line-height: 1.4;
        }

        @media (max-width: 767.98px) {
            .content { padding: 15px 10px; }
            .topbar { padding: 15px; margin-bottom: 15px; }
            .topbar h4 { font-size: 18px; }
            .card-dashboard { padding: 15px 10px; border-radius: 14px; }
            .card-dashboard h2 { font-size: 22px; }
            .card-dashboard p { font-size: 12px; }
            .icon { font-size: 26px; margin-bottom: 5px; }
            .table th, .table td { white-space: nowrap; font-size: 13px; }
        }

        /* =========================
           FORM PENGADUAN F 7.9 (UKURAN 12PT)
           ========================= */
        .f79-paper {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #d1d5db;
            padding: 0 28px 20px;
            color: #000;
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.35;
        }

        .f79-header-table {
            width: calc(100% + 56px);
            margin: 0 -28px 14px;
            background: #d9d9d9;
            border-bottom: 1px solid #8c8c8c;
            border-collapse: collapse;
        }
        .f79-header-table td {
            padding: 10px 14px;
            vertical-align: middle;
        }

        .f79-title {
            text-align: center;
            font-weight: 700;
            font-size: 13pt;
            margin-bottom: 10px;
        }

        .f79-address { margin-bottom: 8px; }
        .f79-normal { margin-bottom: 4px; }
        .f79-paragraph { text-align: justify; margin: 6px 0; }

        .f79-table-identitas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .f79-table-identitas td {
            padding: 2px 0;
            vertical-align: top;
            white-space: nowrap;
        }

        .f79-section-title {
            font-weight: 700;
            margin-top: 8px;
            margin-bottom: 2px;
        }

        .f79-table-keluhan {
            width: 100%;
            border-collapse: collapse;
        }
        .f79-table-keluhan td {
            padding: 2px 0;
            vertical-align: middle;
        }

        .f79-input {
            border: 0 !important;
            border-bottom: 1px solid #777 !important;
            border-radius: 0 !important;
            padding: 0 3px !important;
            background: transparent !important;
            box-shadow: none !important;
            color: #000 !important;
            font-family: "Times New Roman", Times, serif !important;
            font-size: 12pt !important;
            width: 100%;
        }

        .f79-input::placeholder { color: #777; opacity: .8; }

        .f79-input:focus {
            border-bottom-color: #0f766e !important;
            box-shadow: none !important;
        }

        .f79-signature {
            width: 230px;
            margin-left: auto;
            margin-top: 12px;
            text-align: center;
        }

        .signature-pad-wrap {
            margin: 2px auto;
            width: 100%;
        }

        .signature-pad {
            width: 100%;
            height: 85px;
            display: block;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            cursor: crosshair;
            touch-action: none;
        }

        .signature-tools {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 3px;
        }

        .signature-tools button {
            font-size: 10px;
            border-radius: 999px;
            padding: 1px 8px;
        }

        .signature-hint {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .pdf-signature-image {
            display: block;
            width: 200px;
            height: 65px;
            object-fit: contain;
            object-position: center;
            margin: 0 auto;
        }

        .f79-action-card {
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
            background: #f8f9fa;
            border: 1px solid #e2e5e8;
            border-radius: 14px;
            padding: 18px;
        }

        @media (max-width: 767.98px) {
            .f79-paper { padding: 0 16px 16px; font-size: 11pt; }
            .f79-input { font-size: 11pt !important; }
            .f79-signature { width: 190px; }
        }
    </style>

<style>
/* =========================================================
   UI ONLY: RIWAYAT + DETAIL/HISTORI
   Tidak mengubah navbar, statistik, banner, atau bagian lain.
   ========================================================= */

/* --- RIWAYAT PENGUJIAN --- */
#riwayat {
    border: 1px solid rgba(15, 118, 110, .10);
    border-radius: 20px;
    background: linear-gradient(145deg, rgba(255,255,255,.98), rgba(247,253,252,.98));
    box-shadow: 0 10px 30px rgba(15, 118, 110, .08);
    overflow: hidden;
}

#riwayat > h4 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 800;
    color: #164e4a;
    letter-spacing: -.2px;
}

#riwayat > h4::before {
    content: "";
    width: 5px;
    height: 27px;
    border-radius: 99px;
    background: linear-gradient(180deg, #0f766e, #14b8a6);
    display: inline-block;
}

#riwayat .table-responsive {
    border-radius: 15px;
}

#riwayat table {
    border-collapse: separate;
    border-spacing: 0 8px;
    margin-bottom: 0;
}

#riwayat thead th {
    background: #e8f7f4 !important;
    color: #155e59;
    border: 0 !important;
    padding: 13px 12px;
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .35px;
    white-space: nowrap;
}

#riwayat thead th:first-child {
    border-radius: 12px 0 0 12px;
}

#riwayat thead th:last-child {
    border-radius: 0 12px 12px 0;
}

#riwayat tbody tr {
    background: #fff;
    box-shadow: 0 3px 12px rgba(15, 118, 110, .055);
    transition: transform .18s ease, box-shadow .18s ease;
}

#riwayat tbody tr:hover {
    transform: translateY(-1px);
    box-shadow: 0 7px 18px rgba(15, 118, 110, .10);
}

#riwayat tbody td {
    border-top: 1px solid #edf4f3 !important;
    border-bottom: 1px solid #edf4f3 !important;
    padding: 13px 11px;
    vertical-align: middle;
}

#riwayat tbody td:first-child {
    border-left: 1px solid #edf4f3;
    border-radius: 13px 0 0 13px;
}

#riwayat tbody td:last-child {
    border-right: 1px solid #edf4f3;
    border-radius: 0 13px 13px 0;
}

#riwayat .box-pesan-admin {
    margin-top: 8px;
    padding: 8px 10px;
    border-radius: 10px;
    background: #fff9e8;
    border: 1px solid #f5e2a8;
    color: #6b5b2b;
    font-size: 11px;
    line-height: 1.45;
}

#riwayat .badge-parameter,
.modal[id^="modalDetail"] .badge-parameter {
    display: inline-flex;
    align-items: center;
    padding: 6px 9px;
    border-radius: 8px;
    background: #eef9f7;
    color: #0f766e;
    border: 1px solid #ccece7;
    font-size: 11px;
    font-weight: 700;
}

#riwayat .pagination {
    gap: 5px;
}

#riwayat .pagination .page-link {
    border: 1px solid #d8ebe8;
    border-radius: 9px !important;
    color: #0f766e;
    background: #fff;
    min-width: 34px;
    text-align: center;
}

#riwayat .pagination .active .page-link {
    background: #0f766e;
    border-color: #0f766e;
    color: #fff;
}

#riwayat .pagination .disabled .page-link {
    opacity: .45;
}

/* --- MODAL DETAIL & HISTORI --- */
.modal[id^="modalDetail"] .modal-dialog {
    max-width: 650px;
}

.modal[id^="modalDetail"] .modal-content {
    border: 1px solid rgba(15, 118, 110, .12) !important;
    border-radius: 22px !important;
    overflow: hidden;
    box-shadow: 0 22px 60px rgba(15, 118, 110, .18) !important;
}

.modal[id^="modalDetail"] .modal-header {
    padding: 22px 24px 10px;
    background: linear-gradient(135deg, #f0fbf9, #ffffff);
}

.modal[id^="modalDetail"] .modal-title {
    color: #164e4a !important;
    font-size: 1.05rem;
}

.modal[id^="modalDetail"] .modal-body {
    padding: 16px 24px 20px;
    background: #fff;
}

.modal[id^="modalDetail"] .modal-body > .bg-light {
    background: linear-gradient(135deg, #effaf8, #f9fdfc) !important;
    border: 1px solid #d8eeeb !important;
    border-radius: 14px !important;
}

.modal[id^="modalDetail"] .list-group-item {
    padding-top: 11px;
    padding-bottom: 11px;
    border-color: #edf3f2;
}

.modal[id^="modalDetail"] .list-group-item > span {
    font-size: .83rem;
}

.modal[id^="modalDetail"] .list-group-item > strong {
    max-width: 58%;
    text-align: right;
    font-size: .85rem;
}

.modal[id^="modalDetail"] .list-group-item:has(.badge-parameter) {
    align-items: flex-start !important;
}

.modal[id^="modalDetail"] .p-3.bg-light {
    background: #f7fbfa !important;
    border: 1px solid #dfeeed !important;
    border-radius: 15px !important;
}

.modal[id^="modalDetail"] .p-3.bg-light h6 {
    color: #164e4a !important;
}

/* Timeline histori dibuat lebih jelas */
.modal[id^="modalDetail"] .border-start.border-2 {
    padding-left: 16px;
}

.modal[id^="modalDetail"] .border-start.border-2 > li {
    padding: 9px 11px 9px 14px !important;
    margin-bottom: 7px !important;
    border-radius: 10px;
    background: #fff;
    border: 1px solid #e4efed;
    box-shadow: 0 3px 9px rgba(15, 118, 110, .045);
}

.modal[id^="modalDetail"] .border-start.border-2 > li > span {
    width: 11px !important;
    height: 11px !important;
    left: -6px !important;
    top: 15px !important;
    border: 3px solid #e9f8f5;
    box-sizing: content-box;
}

.modal[id^="modalDetail"] .border-start.border-2 > li .fw-bold {
    color: #155e59 !important;
    font-size: .82rem;
}

.modal[id^="modalDetail"] .border-start.border-2 > li small {
    color: #7a8b89 !important;
}

.modal[id^="modalDetail"] .modal-footer {
    padding: 8px 24px 22px;
    background: #fff;
}

.modal[id^="modalDetail"] .modal-footer .btn-secondary {
    background: #f1f5f4;
    border-color: #dce8e6;
    color: #41615d;
}

@media (max-width: 576px) {
    #riwayat {
        border-radius: 15px;
    }

    #riwayat table {
        min-width: 900px;
    }

    .modal[id^="modalDetail"] .modal-body,
    .modal[id^="modalDetail"] .modal-header {
        padding-left: 16px;
        padding-right: 16px;
    }

    .modal[id^="modalDetail"] .list-group-item > strong {
        max-width: 52%;
    }
}
</style>

</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
  <div class="container-fluid d-flex justify-content-between align-items-center">

    <!-- LOGO BRMP UAT (LOGO-DASHBOARD2.PNG) DIPERBESAR TANPA MERUSAK TINGGI NAVBAR -->
    <a class="navbar-brand" href="#">
        <img src="../assets/img/logo-dashboard2.png" alt="Logo BRMP">
    </a>

    <div class="dropdown">
      <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 fw-semibold text-white" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        
        <?php 
        $foto_img = "../assets/img/" . ($data['foto'] ?? '');
        $foto_upload = "../assets/upload/" . ($data['foto'] ?? '');
        
        if (!empty($data['foto']) && file_exists($foto_img)) { ?>
          <img src="<?php echo $foto_img; ?>" alt="Foto Profil" class="rounded-circle border border-2 border-white shadow-sm" width="38" height="38" style="object-fit: cover;">
        <?php } elseif (!empty($data['foto']) && file_exists($foto_upload)) { ?>
          <img src="<?php echo $foto_upload; ?>" alt="Foto Profil" class="rounded-circle border border-2 border-white shadow-sm" width="38" height="38" style="object-fit: cover;">
        <?php } else { ?>
          <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($data['nama_lengkap'] ?? $data['username'] ?? 'User'); ?>&background=ffffff&color=0f766e&bold=true" alt="Foto Profil" class="rounded-circle border border-2 border-white shadow-sm" width="38" height="38" style="object-fit: cover;">
        <?php } ?>

        <span class="fs-6 fw-bold text-white"><?php echo htmlspecialchars($data['nama_lengkap'] ?? $data['username'] ?? 'User'); ?></span>
      </a>

      <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="profile.php">
            <i class="fa-solid fa-user text-secondary"></i> Profil
          </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li>
          <a class="dropdown-item text-danger d-flex align-items-center gap-2 py-2" href="../auth/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
          </a>
        </li>
      </ul>
    </div>

  </div>
</nav>

<!-- CONTENT MAIN -->
<div class="content" id="dashboard"> 

    <!-- TOPBAR GREETING -->
    <div class="topbar">
        <div>
            <h4 class="mb-1">Halo, <?php echo htmlspecialchars($data['nama_lengkap'] ?? $data['username'] ?? 'User'); ?> 👋</h4>
            <p class="text-secondary mb-0">Selamat datang di KRYPTON</p>
        </div>
    </div>

    <!-- NOTIFIKASI SUKSES / GAGAL -->
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'sukses_upload') : ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> <strong>Berhasil!</strong> Bukti pembayaran telah terkirim dan sedang diverifikasi oleh admin.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'sukses_komplain') : ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> <strong>Berhasil!</strong> Pengaduan atau komplain hasil uji telah dikirim ke admin.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal_komplain') : ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Gagal!</strong> Pengaduan gagal dikirim. Pastikan format file sesuai (JPG/PNG/PDF/DOC) dan ukuran maksimal 5 MB.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- BANNER INFORMASI ALUR & TOMBOL PANDUAN PEMBAYARAN -->
    <div class="alert alert-info border-0 shadow-sm rounded-4 p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white rounded-circle p-2 text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width: 45px; height: 45px;">
                <i class="fa-solid fa-circle-info fs-4"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-1 text-dark">Informasi Alur Pengunduhan Hasil Uji & Pengaduan</h6>
                <p class="mb-0 text-secondary small">
                    Setelah status pengujian selesai, pastikan Anda telah melunasi tagihan dan mengunggah bukti bayar. Untuk mengunduh <strong>Laporan Hasil Uji (LHU PDF)</strong>, pelanggan diwajibkan mengisi <strong>Survei Kepuasan Pelanggan</strong> terlebih dahulu. Jika terdapat ketidaksesuaian terhadap hasil analisa, pengaduan dapat diajukan paling lambat <strong>7 hari kalender</strong> setelah hasil keluar.
                </p>
            </div>
        </div>
        <div>
            <a href="panduan_pembayaran.php" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3 shadow-sm text-teal" style="color: #0f766e;">
                <i class="fa-solid fa-book-open me-1"></i> Panduan Pembayaran
            </a>
        </div>
    </div>

    <!-- CARDS STATISTIK REAL-TIME -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card-dashboard text-center">
                <div class="icon">
                    <i class="fa-solid fa-file-invoice"></i>
                </div>
                <h2><?php echo $total_uji; ?></h2>
                <p class="mb-0 text-muted">Total Pengujian</p>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card-dashboard text-center">
                <div class="icon">
                    <i class="fa-solid fa-flask"></i>
                </div>
                <h2><?php echo $sedang_proses; ?></h2>
                <p class="mb-0 text-muted">Sedang Diproses</p>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card-dashboard text-center">
                <div class="icon text-success">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <h2><?php echo $selesai; ?></h2>
                <p class="mb-0 text-muted">Selesai</p>
            </div>
        </div>

        <div class="col-6 col-md-3">
            <div class="card-dashboard text-center">
                <div class="icon icon-danger">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
                <h2><?php echo $ditolak; ?></h2>
                <p class="mb-0 text-muted">Ditolak / Batal</p>
            </div>
        </div>
    </div>

    <!-- BUTTON AJUKAN PENGAJUAN BARU -->
    <div class="mb-4">
        <a href="pengajuan.php" class="btn btn-ajukan">
            <i class="fa-solid fa-file-circle-plus me-1"></i> Ajukan Pengujian
        </a>
    </div>

    <!-- TABLE RIWAYAT -->
    <div class="card-dashboard p-3 p-md-4" id="riwayat">
        <h4 class="mb-4">Riwayat Pengujian</h4>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-success">
                    <tr class="text-center">
                        <th style="width: 50px;">NO</th>
                        <th>Tanggal Pengajuan</th>
                        <th>No. Penerima</th>
                        <th class="text-start">Jenis Contoh</th>
                        <th>Status Uji & Tagihan</th>
                        <th class="text-center">Aksi & Tagihan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($q_riwayat && mysqli_num_rows($q_riwayat) > 0) {
                        $no = $offset + 1;
                        while ($row = mysqli_fetch_assoc($q_riwayat)) {
                            $data_modals[] = $row;

                            $tgl = !empty($row['tanggal_pengajuan']) ? date('d F Y', strtotime($row['tanggal_pengajuan'])) : '-';
                            $status = htmlspecialchars($row['status'] ?? 'Pengajuan Ditinjau');
                            
                            $badge_color = 'bg-warning text-dark';
                            if ($status == 'Selesai') {
                                $badge_color = 'bg-success';
                            } elseif ($status == 'Contoh Diterima' || $status == 'Sampel Diterima') {
                                $badge_color = 'bg-info text-dark';
                            } elseif ($status == 'Preparasi' || $status == 'Analisis' || $status == 'Validasi') {
                                $badge_color = 'bg-primary';
                            } elseif ($status == 'Pengajuan Ditolak' || $status == 'Ditolak' || strpos($status, 'Ditolak') !== false || strpos($status, 'Dibatalkan') !== false) {
                                $badge_color = 'bg-danger text-white';
                            }

                            // Variabel Billing Tagihan
                            $status_pay = $row['status_pembayaran'] ?? 'Belum Bayar';
                            $pay_badge  = 'bg-secondary';
                            if ($status_pay == 'Lunas') { $pay_badge = 'bg-success'; }
                            elseif ($status_pay == 'Menunggu Verifikasi') { $pay_badge = 'bg-warning text-dark'; }
                            elseif ($status_pay == 'Ditolak') { $pay_badge = 'bg-danger'; }

                            // Pengecekan Tenggat 7 Hari
                            $tenggat_bill = !empty($row['tgl_tenggat_bill']) ? $row['tgl_tenggat_bill'] : date('Y-m-d H:i:s', strtotime($row['tanggal_pengajuan'] . ' +7 days'));
                            $is_expired  = (strtotime(date('Y-m-d H:i:s')) > strtotime($tenggat_bill)) && ($status_pay != 'Lunas');

                            // Jenis Contoh
                            $jenis_contoh_label = !empty($row['jenis_contoh']) ? $row['jenis_contoh'] : ($row['nama_contoh'] ?? '-');

                            // AMBIL CATATAN / PESAN DARI ADMIN
                            $catatan_admin = $row['catatan'] ?? $row['alasan_penolakan'] ?? '';
                    ?>
                    <tr>
                        <td class="fw-bold text-secondary text-center"><?php echo $no++; ?></td>
                        <td class="text-center fw-bold"><?php echo $tgl; ?></td>

                        <td class="text-center">
                            <?php if (!empty($row['no_lp'])) { ?>
                                <span class="badge bg-secondary fw-semibold fs-6"><?php echo htmlspecialchars($row['no_lp']); ?></span>
                            <?php } else { ?>
                                <span class="text-muted fst-italic">-</span>
                            <?php } ?>
                        </td>

                        <td class="text-start" style="max-width: 250px;">
                            <strong class="fs-6"><?php echo htmlspecialchars($jenis_contoh_label); ?></strong>

                            <?php if (!empty($catatan_admin)) : ?>
                                <div class="box-pesan-admin">
                                    <i class="fa-solid fa-comment-dots me-1 text-warning"></i>
                                    <strong>Pesan Admin:</strong> "<?= htmlspecialchars($catatan_admin); ?>"
                                </div>
                            <?php endif; ?>
                        </td>

                        <td class="text-center">
                            <span class="badge <?php echo $badge_color; ?> px-3 py-2 mb-1 fs-6 d-inline-block"><?php echo $status; ?></span><br>
                            <span class="badge <?php echo $pay_badge; ?> rounded-pill px-3 py-1" style="font-size: 12px;"><?php echo $status_pay; ?></span>
                            <small class="fw-bold text-teal d-block mt-1" style="font-size: 13px;">Rp <?php echo number_format($row['total_biaya'] ?? 0, 0, ',', '.'); ?></small>
                        </td>

                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-1">
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDetail<?= $row['id']; ?>">
                                        <i class="fa-solid fa-eye me-1"></i> Detail & Histori
                                    </button>

                                    <?php if (!empty($row['file_bill_baru'])) : ?>
                                        <a href="../assets/upload_bill/<?= $row['file_bill_baru']; ?>" download class="btn btn-sm btn-primary rounded-pill px-2 shadow-sm text-white" style="font-size: 11px;">
                                            <i class="fa-solid fa-file-arrow-down me-1"></i> Unduh Billing
                                        </a>
                                    <?php else : ?>
                                        <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 11px;">
                                            <i class="fa-solid fa-clock me-1"></i> Billing Menunggu Admin
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <?php if (empty($row['no_lp']) && (empty($row['status']) || $row['status'] == 'Pengajuan Ditinjau')) : ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm mt-1" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalBatal<?= $row['id']; ?>">
                                        <i class="fa-solid fa-xmark me-1"></i> Batalkan Pengajuan
                                    </button>
                                <?php endif; ?>

                                <?php if ($status_pay == 'Belum Bayar' && !$is_expired && strpos($status, 'Dibatalkan') === false) : ?>
                                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm mt-1" data-bs-toggle="modal" data-bs-target="#modalUploadPay<?= $row['id']; ?>" style="font-size: 12px;">
                                        <i class="fa-solid fa-upload me-1"></i> Upload Bukti
                                    </button>
                                <?php elseif ($status_pay == 'Menunggu Verifikasi') : ?>
                                    <div class="d-flex flex-column align-items-center mt-1">
                                        <span class="badge bg-light text-primary border border-primary-subtle rounded-pill px-2 py-1 mb-1" style="font-size: 11px;">
                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Bukti Sedang Diverifikasi
                                        </span>
                                        <button type="button" class="btn btn-link text-muted text-decoration-none p-0" data-bs-toggle="modal" data-bs-target="#modalUploadPay<?= $row['id']; ?>" style="font-size: 11px;">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Ganti Bukti Transfer
                                        </button>
                                    </div>
                                <?php elseif ($status_pay == 'Ditolak') : ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3 shadow-sm mt-1" data-bs-toggle="modal" data-bs-target="#modalUploadPay<?= $row['id']; ?>" style="font-size: 12px;">
                                        <i class="fa-solid fa-rotate-right me-1"></i> Upload Ulang Bukti
                                    </button>
                                <?php elseif ($is_expired && $status_pay != 'Lunas' && strpos($status, 'Dibatalkan') === false) : ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-1 mt-1" style="font-size: 11px;">Bill Kedaluwarsa (7 Hari)</span>
                                <?php endif; ?>

                                <!-- FITUR PENGADUAN KELUHAN / KOMPLAIN HASIL 7 HARI, SURVEI & 2FA OTP DOWNLOAD LHU -->
                                <?php if ($status == 'Selesai') { ?>
                                    <?php if ($status_pay == 'Lunas') { ?>
                                        <div id="wrapperAksiLhu<?= $row['id']; ?>" class="mt-1">
                                            <?php if (!isset($row['status_survei']) || $row['status_survei'] != 'Sudah') { ?>
                                                <!-- TAHAP 1: WAJIB ISI SURVEI -->
                                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm" 
                                                        data-bs-toggle="modal" data-bs-target="#modalSurvei<?= $row['id']; ?>" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-square-poll-vertical me-1"></i> 1. Isi Survei Dulu
                                                </button>
                                            <?php } elseif (!isset($row['status_otp']) || $row['status_otp'] != 'Sudah') { ?>
                                                <!-- TAHAP 2: VERIFIKASI 2 LANGKAH (OTP) -->
                                                <button type="button" class="btn btn-sm btn-primary fw-bold rounded-pill px-3 shadow-sm" 
                                                        onclick="mintaOtpLHU(<?= $row['id']; ?>, '<?= htmlspecialchars($row['no_lp'] ?? ''); ?>')" style="font-size: 11.5px;">
                                                    <i class="fa-solid fa-shield-halved me-1"></i> 2. Verifikasi OTP LHU
                                                </button>
                                            <?php } else { ?>
                                                <!-- TAHAP 3: DOWNLOAD LHU TERBUKA (TERVERIFIKASI) -->
                                                <?php if (!empty($row['file_lhu']) && file_exists("../assets/upload_lhu/" . $row['file_lhu'])) { ?>
                                                    <a href="../assets/upload_lhu/<?php echo $row['file_lhu']; ?>" download target="_blank" 
                                                       class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm" style="font-size: 11.5px;">
                                                        <i class="fa-solid fa-file-arrow-down me-1"></i> Download LHU
                                                    </a>
                                                <?php } else { ?>
                                                    <span class="badge bg-secondary" style="font-size: 11px;">LHU Belum Diunggah</span>
                                                <?php } ?>
                                            <?php } ?>
                                        </div>

                                        <!-- TOMBOL MEMBUKA MODAL KOMPLAIN FORMAT F 7.9 -->
                                        <div class="mt-1">
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalKomplain<?= $row['id']; ?>" style="font-size: 10px;">
                                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Komplain Hasil (7 Hari)
                                            </button>
                                        </div>

                                    <?php } else { ?>
                                        <small class="text-danger fst-italic mt-1" style="font-size: 11px;"><i class="fa-solid fa-lock me-1"></i>Pelunasan Diperlukan</small>
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                    ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat pengajuan pengujian.</td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1) : ?>
            <div class="d-flex justify-content-end mt-4">
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="dashboard.php?page=<?= $page - 1; ?>#riwayat">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                            <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                <a class="page-link" href="dashboard.php?page=<?= $i; ?>#riwayat"><?= $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="dashboard.php?page=<?= $page + 1; ?>#riwayat">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- MODALS -->
<?php 
if (!empty($data_modals)) :
    foreach ($data_modals as $m) : 
        $jenis_c = !empty($m['jenis_contoh']) ? $m['jenis_contoh'] : ($m['nama_contoh'] ?? '-');
        $pay_status_m = $m['status_pembayaran'] ?? 'Belum Bayar';
?>
    <!-- MODAL DETAIL -->
    <div class="modal fade" id="modalDetail<?= $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-file-lines me-2" style="color: #0f766e;"></i>Detail & Histori Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-start">
                    <div class="bg-light p-3 rounded-3 border mb-3">
                        <small class="text-muted d-block mb-1">Jenis Contoh Uji:</small>
                        <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($jenis_c); ?></h5>
                    </div>

                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted"><i class="fa-solid fa-vial me-2"></i>Jenis Contoh</span>
                            <strong class="text-dark"><?= htmlspecialchars($jenis_c); ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted"><i class="fa-solid fa-droplet me-2"></i>Kondisi Contoh</span>
                            <strong class="text-dark"><?= htmlspecialchars($m['kondisi_contoh'] ?? $m['Kondisi_contoh'] ?? 'Baik / Normal'); ?></strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span class="text-muted"><i class="fa-solid fa-vials me-2"></i>Jumlah Sampel</span>
                            <strong class="text-dark"><?= $m['jumlah'] ?? 1; ?> Sampel</strong>
                        </li>

                        <li class="list-group-item d-flex justify-content-between align-items-start px-0 py-3">
                            <span class="text-muted flex-shrink-0 me-2"><i class="fa-solid fa-flask-vial me-2"></i>Parameter Pengujian</span>
                            <div class="d-flex flex-wrap gap-1 justify-content-end align-items-center" style="max-width: 65%;">
                                <?php 
                                $modal_params_str = $m['jenis_pengujian'] ?? $m['jenis_contoh'] ?? '-';
                                $modal_params_arr = array_map('trim', explode(',', $modal_params_str));
                                foreach ($modal_params_arr as $mp) : 
                                    if (!empty($mp)) :
                                ?>
                                    <span class="badge badge-parameter"><?= htmlspecialchars($mp); ?></span>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </li>
                    </ul>

                    <?php 
                    // MENGGUNAKAN GROUP BY STATUS AGAR HISTORI DUPLIKAT HANYA MUNCUL SEKALI
                    $q_histori_pelanggan = mysqli_query($conn, "SELECT MIN(id) as id, status, MIN(created_at) as created_at FROM histori_status WHERE id_pengajuan = '".$m['id']."' GROUP BY status ORDER BY id ASC");
                    ?>
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left me-2 text-teal" style="color:#0f766e;"></i>Riwayat Perubahan Status</h6>
                        <?php if (mysqli_num_rows($q_histori_pelanggan) > 0) : ?>
                            <ul class="list-unstyled mb-0 ms-2 border-start border-2 position-relative" style="border-color:#0f766e !important;">
                                <?php while ($h_pel = mysqli_fetch_assoc($q_histori_pelanggan)) : ?>
                                    <li class="mb-3 ps-3 position-relative">
                                        <span class="position-absolute rounded-circle" style="width: 10px; height: 10px; background-color: #0f766e; left: -6px; top: 5px;"></span>
                                        <div class="fw-bold text-dark small mb-0"><?= htmlspecialchars($h_pel['status']); ?></div>
                                        <small class="text-muted d-block" style="font-size: 11px;">
                                            <i class="fa-regular fa-calendar-alt me-1"></i><?= date('d M Y, H:i', strtotime($h_pel['created_at'])); ?> WIB
                                        </small>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        <?php else : ?>
                            <p class="small text-muted fst-italic mb-0">Belum ada riwayat perubahan status.</p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($m['deskripsi'])) : ?>
                        <div class="bg-light p-3 rounded-3 border mb-2">
                            <small class="text-muted d-block mb-1"><i class="fa-solid fa-comment-dots me-1"></i>Catatan Anda:</small>
                            <p class="mb-0 text-dark fst-italic">"<?= htmlspecialchars($m['deskripsi']); ?>"</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL BATAL -->
    <div class="modal fade" id="modalBatal<?= $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content rounded-4 border-0 shadow text-center p-3">
                <div class="modal-body pb-0">
                    <div class="text-danger mb-3">
                        <i class="fa-solid fa-circle-exclamation display-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Konfirmasi Batal</h5>
                    <p class="text-muted small mb-0">Apakah Anda yakin ingin membatalkan pengajuan sampel ini?</p>
                </div>
                <div class="modal-footer border-0 justify-content-center gap-2 pt-4">
                    <button type="button" class="btn btn-light rounded-pill px-3 py-1 small" data-bs-dismiss="modal">Tidak</button>
                    <a href="batal_pengajuan.php?id=<?= $m['id']; ?>" class="btn btn-danger rounded-pill px-3 py-1 small">Ya, Batalkan</a>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL UPLOAD BUKTI -->
    <div class="modal fade" id="modalUploadPay<?= $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-upload me-2 text-teal"></i>
                        <?= ($pay_status_m == 'Menunggu Verifikasi') ? 'Perbarui Bukti Transfer' : 'Upload Bukti Pembayaran'; ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="upload_pembayaran.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body text-start">
                        <input type="hidden" name="id_pengajuan" value="<?= $m['id']; ?>">
                        
                        <div class="bg-light p-3 rounded-3 border mb-3">
                            <small class="text-muted d-block mb-1">Total Tagihan:</small>
                            <h4 class="fw-bold text-teal mb-0">Rp <?= number_format($m['total_biaya'] ?? 0, 0, ',', '.'); ?></h4>
                        </div>

                        <?php if ($pay_status_m == 'Menunggu Verifikasi') : ?>
                            <div class="alert alert-info border-0 rounded-3 p-2 small mb-3">
                                <i class="fa-solid fa-circle-info me-1"></i> Anda sudah mengirim berkas bukti bayar. Mengunggah berkas baru akan <strong>menimpa</strong> berkas lama.
                            </div>
                        <?php elseif ($pay_status_m == 'Ditolak') : ?>
                            <div class="alert alert-danger border-0 rounded-3 p-2 small mb-3">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Bukti sebelumnya <strong>Ditolak</strong> oleh admin. Harap unggah bukti transfer yang sah.
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Pilih Berkas Foto / PDF Bukti Transfer</label>
                            <input type="file" name="bukti_transfer" class="form-control" accept="image/*,application/pdf" required>
                            <small class="text-muted">Format: JPG, PNG, PDF. Maks. 5 MB.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-teal rounded-pill px-4 text-white" style="background:#0f766e;">
                            <?= ($pay_status_m == 'Menunggu Verifikasi') ? 'Kirim Perubahan' : 'Kirim Bukti Bayar'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL SURAT PENGADUAN / KELUHAN PELANGGAN F 7.9 -->
    <div class="modal fade" id="modalKomplain<?= $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 bg-light rounded-top-4">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-1">
                            <i class="fa-solid fa-file-pen me-2 text-danger"></i>Pengaduan / Keluhan Pelanggan
                        </h5>
                        <small class="text-muted">Isi formulir sesuai ketidaksesuaian yang ingin diadukan, lalu unduh PDF untuk ditandatangani.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form action="proses_pengaduan.php" method="POST" enctype="multipart/form-data" id="formKomplain<?= $m['id']; ?>">
                    <div class="modal-body p-3 p-md-4" style="max-height:78vh; overflow-y:auto;">
                        <input type="hidden" name="id_pengajuan" value="<?= $m['id']; ?>">
                        <input type="hidden" name="id_pelanggan" value="<?= $id_pelanggan; ?>">

                        <!-- FORM YANG DIBUAT MENYERUPAI DOKUMEN WORD -->
                        <div class="f79-paper" id="f79Paper<?= $m['id']; ?>">
                            <!-- HEADER ABU-ABU TABEL PRESISI PDF -->
                            <table class="f79-header-table">
                                <tr>
                                    <td style="text-align: center; font-weight: bold; font-size: 12pt; line-height: 1.3; border-right: 1px solid #999;">
                                        DOKUMEN FORMAT LABORATORIUM PELAYANAN KIMIA<br>
                                        BALAI PERAKITAN DAN PENGUJIAN UNGGAS DAN ANEKA TERNAK
                                    </td>
                                    <td style="width: 250px; font-size: 9.5pt; line-height: 1.4;">
                                        <div><strong>Nomor Bagian</strong> : F 7.9</div>
                                        <div><strong>Terbitan / Revisi</strong> : 3/0</div>
                                        <div><strong>Tanggal berlaku</strong> : <?= date('d F Y'); ?></div>
                                        <div><strong>Halaman</strong> : 1 dari 1</div>
                                    </td>
                                </tr>
                            </table>

                            <div class="f79-title">Pengaduan / Keluhan Pelanggan</div>

                            <div class="f79-address">
                                Kepada Yth.<br>
                                <strong>Manajer Puncak</strong><br>
                                c/q Manajer Teknis<br>
                                Laboratorium BRMP UAT<br>
                                Bogor
                            </div>

                            <p class="f79-normal">Yang bertanda tangan di bawah ini:</p>

                            <!-- TABEL IDENTITAS (LEBAR KOLOM 250PX SUPAYA TIDAK ADA YANG TURUN KE BAWAH) -->
                            <table class="f79-table-identitas">
                                <tr>
                                    <td style="width: 250px;">1. Pemohon Uji</td>
                                    <td style="width: 15px; text-align: center;">:</td>
                                    <td><strong><?= htmlspecialchars($data['nama_lengkap'] ?? $data['username']); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>2. Contoh Uji yang Diuji</td>
                                    <td style="text-align: center;">:</td>
                                    <td><strong><?= htmlspecialchars($jenis_c); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>3. Nomor Laporan Hasil Analisis</td>
                                    <td style="text-align: center;">:</td>
                                    <td><strong><?= htmlspecialchars($m['no_lp'] ?? '-'); ?></strong></td>
                                </tr>
                            </table>

                            <p class="f79-paragraph">
                                Setelah kami membaca dan memeriksa hasil pengujian yang dilakukan oleh Laboratorium
                                Balai Perakitan dan Pengujian Unggas dan Aneka Ternak, ternyata pengujian yang
                                dilaksanakan untuk contoh uji tersebut di atas tidak sesuai.
                            </p>

                            <p class="f79-paragraph">
                                Untuk itu kami mengajukan pengajuan ketidaksesuaian tersebut yang terdiri dari
                                (diisi pada bagian yang terdapat keluhan saja):
                            </p>

                            <div class="f79-section-title">Bidang Manajemen</div>

                            <table class="f79-table-keluhan">
                                <?php
                                $fields_manajemen = [
                                    ['keluhan_manajemen_prosedur', 'Prosedur Pengajuan Pengujian'],
                                    ['keluhan_manajemen_waktu_uji', 'Waktu Pelaksanaan Pengujian'],
                                    ['keluhan_manajemen_waktu_laporan', 'Waktu Penyelesaian Laporan'],
                                    ['keluhan_manajemen_barang_uji', 'Penanganan Barang Uji'],
                                    ['keluhan_manajemen_lainnya', 'Keluhan lainnya']
                                ];
                                foreach ($fields_manajemen as $f):
                                ?>
                                    <tr>
                                        <td style="width: 15px; text-align: center;">-</td>
                                        <td style="width: 250px; white-space: nowrap;"><?= htmlspecialchars($f[1]); ?></td>
                                        <td style="width: 15px; text-align: center;">:</td>
                                        <td>
                                            <input type="text" name="<?= $f[0]; ?>"
                                                   class="form-control form-control-sm f79-input"
                                                   placeholder="Isi jika ada keluhan...">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>

                            <div class="f79-section-title mt-2">Bidang Teknik</div>

                            <table class="f79-table-keluhan">
                                <?php
                                $fields_teknik = [
                                    ['keluhan_teknik_metode', 'Metode Pengujian'],
                                    ['keluhan_teknik_peralatan', 'Peralatan / Instrumen'],
                                    ['keluhan_teknik_personel', 'Personel Pelaksana'],
                                    ['keluhan_teknik_hasil', 'Hasil Pengujian'],
                                    ['keluhan_teknik_lainnya', 'Keluhan lainnya']
                                ];
                                foreach ($fields_teknik as $f):
                                ?>
                                    <tr>
                                        <td style="width: 15px; text-align: center;">-</td>
                                        <td style="width: 250px; white-space: nowrap;"><?= htmlspecialchars($f[1]); ?></td>
                                        <td style="width: 15px; text-align: center;">:</td>
                                        <td>
                                            <input type="text" name="<?= $f[0]; ?>"
                                                   class="form-control form-control-sm f79-input"
                                                   placeholder="Isi jika ada keluhan...">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>

                            <!-- KOLOM TANDA TANGAN DIGITAL -->
                            <div class="f79-signature">
                                <div>Pemohon Uji,</div>

                                <div class="signature-pad-wrap">
                                    <canvas class="signature-pad"
                                            id="signaturePad<?= $m['id']; ?>"
                                            width="520"
                                            height="160"></canvas>

                                    <div class="signature-tools">
                                        <button type="button"
                                                class="btn btn-outline-secondary"
                                                onclick="clearSignature(<?= $m['id']; ?>)">
                                            <i class="fa-solid fa-eraser me-1"></i>Hapus TTD
                                        </button>
                                    </div>

                                    <div class="signature-hint">
                                        Tanda tangan langsung dengan mouse, trackpad, atau layar sentuh.
                                    </div>
                                </div>

                                <input type="hidden"
                                       name="signature_data"
                                       id="signatureData<?= $m['id']; ?>">

                                <div>(PT/CV. <?= htmlspecialchars($data['nama_lengkap'] ?? $data['username']); ?>)</div>
                            </div>
                        </div>

                        <!-- DOWNLOAD DAN UPLOAD -->
                        <div class="f79-action-card mt-4">
                            <div class="row g-3 align-items-center">
                                <div class="col-lg-7">
                                    <h6 class="fw-bold mb-1">
                                        <i class="fa-solid fa-file-pdf me-2 text-danger"></i>1. Unduh Form Pengaduan
                                    </h6>
                                    <p class="small text-muted mb-0">
                                        Isi keluhan bila ada, lalu bubuhkan tanda tangan langsung pada kolom TTD di atas.
                                        Setelah itu klik tombol di samping. Tanda tangan digital akan otomatis masuk ke PDF.
                                    </p>
                                </div>
                                <div class="col-lg-5 text-lg-end">
                                    <button type="button" class="btn btn-danger rounded-pill px-4 fw-semibold"
                                            onclick="downloadF79PDF(<?= $m['id']; ?>)">
                                        <i class="fa-solid fa-download me-1"></i> Download PDF
                                    </button>
                                </div>
                            </div>

                            <hr class="my-3">

                            <div>
                                <label class="form-label fw-bold mb-1">
                                    <i class="fa-solid fa-upload me-2 text-primary"></i>2. Upload Surat yang Sudah Ditandatangani
                                </label>
                                <input type="file" name="file_pendukung" class="form-control"
                                       accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" required>
                                <small class="text-muted">Format: JPG, PNG, PDF, DOC, DOCX. Maksimal 5 MB.</small>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-0 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Kirim Pengaduan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 5. MODAL SURVEI KEPUASAN (GOOGLE FORM RESMI BALAI) -->
    <div class="modal fade" id="modalSurvei<?= $m['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-square-poll-vertical me-2 text-warning"></i>Survei Kepuasan Pelanggan (Balai)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="bg-light p-3 rounded-3 mb-3 border text-start">
                        <small class="text-muted d-block">Nomor Permohonan / Sampel:</small>
                        <strong class="text-dark">#<?= htmlspecialchars($m['no_lp'] ?? '-'); ?> - <?= htmlspecialchars($jenis_c); ?></strong>
                    </div>

                    <p class="small text-secondary mb-3">
                        Sesuai ketentuan resmi balai, sebelum mengunduh Laporan Hasil Uji (LHU), Anda diwajibkan mengisi formulir survei kepuasan pelanggan melalui <strong>Google Form resmi BRMP</strong> berikut:
                    </p>

                    <!-- TOMBOL LINK KE GOOGLE FORM RESMI -->
                    <div class="mb-3">
                        <a href="https://forms.gle/iYPRd1zQcpKeX8mf6" target="_blank" 
                           class="btn btn-warning text-dark fw-bold rounded-pill w-100 py-2 shadow-sm d-flex align-items-center justify-content-center gap-2"
                           id="btnBukaGform<?= $m['id']; ?>" onclick="aktifkanLanjutOtp(<?= $m['id']; ?>)">
                            <i class="fa-brands fa-google fa-lg text-danger"></i>
                            <span>Buka Google Form Survei Balai</span>
                            <i class="fa-solid fa-arrow-up-right-from-square small"></i>
                        </a>
                        <small class="text-muted mt-1 d-block" style="font-size: 11px;">
                            (Akan terbuka di tab baru. Silakan isi dan kirimkan survei di Google Form tersebut)
                        </small>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3 text-start">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-circle-info text-primary mt-1"></i>
                            <div class="small text-secondary">
                                Setelah Anda selesai mengisi Google Form di tab baru, klik tombol <strong>"Saya Sudah Mengisi & Lanjut ke OTP"</strong> di bawah ini untuk menerima kode OTP verifikasi 2 langkah unduh LHU.
                            </div>
                        </div>
                    </div>

                    <!-- TOMBOL KONFIRMASI SUDAH ISI SURVEI -->
                    <button type="button" class="btn btn-teal w-100 rounded-pill py-2 fw-semibold shadow-sm" 
                            id="btnLanjutOtp<?= $m['id']; ?>" onclick="konfirmasiSudahIsiGform(<?= $m['id']; ?>)">
                        <i class="fa-solid fa-circle-check me-2"></i> Saya Sudah Mengisi & Lanjut ke OTP
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. MODAL VERIFIKASI 2 LANGKAH (OTP) UNTUK DOWNLOAD LHU -->
    <div class="modal fade" id="modalOtp<?= $m['id']; ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle text-primary d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #e0f2fe; color: #0284c7;">
                            <i class="fa-solid fa-shield-halved fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Verifikasi 2 Langkah (2FA)</h5>
                            <small class="text-muted" style="font-size: 11px;">Keamanan Akses Laporan Hasil Uji (LHU)</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted small mb-3">
                        Untuk menjamin kerahasiaan & keabsahan dokumen LHU, masukkan 6 digit kode OTP yang telah dikirim ke email Anda:
                    </p>

                    <!-- Info Tujuan Pengiriman -->
                    <div class="d-flex justify-content-center gap-2 mb-3 flex-wrap">
                        <span class="badge bg-light text-dark border px-3 py-2 small">
                            <i class="fa-solid fa-envelope me-1 text-primary"></i> <span id="maskedEmail<?= $m['id']; ?>">Memuat...</span>
                        </span>
                    </div>

                    <!-- INPUT KODE OTP -->
                    <div class="mb-3 px-4">
                        <label class="form-label small fw-bold text-dark">Masukkan 6 Digit Kode OTP</label>
                        <input type="text" id="inputOtp<?= $m['id']; ?>" class="form-control text-center fw-bold fs-4 rounded-pill py-2" 
                               placeholder="······" maxlength="6" autocomplete="off" style="letter-spacing: 8px;">
                        <div id="otpErrorMsg<?= $m['id']; ?>" class="text-danger small fw-semibold mt-2 d-none"></div>
                    </div>

                    <!-- TIMER & KIRIM ULANG -->
                    <div class="d-flex justify-content-between align-items-center px-4 mb-2">
                        <small class="text-muted" style="font-size: 11.5px;">
                            Berlaku: <span id="otpTimer<?= $m['id']; ?>" class="fw-bold text-dark">05:00</span>
                        </small>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="mintaOtpLHU(<?= $m['id']; ?>, '<?= htmlspecialchars($m['no_lp'] ?? ''); ?>', true)">
                            <i class="fa-solid fa-rotate-right me-1"></i> Kirim Ulang OTP
                        </button>
                    </div>

                    <!-- TOMBOL VERIFIKASI -->
                    <div class="px-4 mt-3">
                        <button type="button" class="btn btn-teal w-100 rounded-pill py-2 fw-semibold" id="btnVerifOtp<?= $m['id']; ?>" onclick="verifikasiOtpLHU(<?= $m['id']; ?>)">
                            <i class="fa-solid fa-lock-open me-2"></i> Verifikasi OTP & Unduh LHU
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php 
    endforeach; 
endif;
?>


<!-- SCRIPT CETAK PDF BERSIH MENGGUNAKAN FITUR PRINT BROWSER -->
<script>
/* =========================
   TANDA TANGAN DIGITAL
   ========================= */
const signaturePads = {};

function setupSignaturePad(id) {
    const canvas = document.getElementById('signaturePad' + id);
    if (!canvas || signaturePads[id]) return;

    const ctx = canvas.getContext('2d');
    ctx.lineWidth = 2.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111827';

    let drawing = false;
    let hasSignature = false;

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        const source = e.touches ? e.touches[0] : e;
        return {
            x: (source.clientX - rect.left) * (canvas.width / rect.width),
            y: (source.clientY - rect.top) * (canvas.height / rect.height)
        };
    }

    function start(e) {
        e.preventDefault();
        drawing = true;
        const p = getPos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    }

    function move(e) {
        if (!drawing) return;
        e.preventDefault();
        const p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        hasSignature = true;
    }

    function end(e) {
        if (!drawing) return;
        e.preventDefault();
        drawing = false;

        const hidden = document.getElementById('signatureData' + id);
        if (hidden) {
            hidden.value = hasSignature ? canvas.toDataURL('image/png') : '';
        }
    }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    canvas.addEventListener('mouseup', end);
    canvas.addEventListener('mouseleave', end);

    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end, { passive: false });

    signaturePads[id] = {
        canvas,
        ctx,
        clear: function() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            hasSignature = false;
            const hidden = document.getElementById('signatureData' + id);
            if (hidden) hidden.value = '';
        }
    };
}

function clearSignature(id) {
    setupSignaturePad(id);
    if (signaturePads[id]) signaturePads[id].clear();
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.signature-pad').forEach(function(canvas) {
        const id = canvas.id.replace('signaturePad', '');
        setupSignaturePad(id);
    });
});

document.addEventListener('shown.bs.modal', function(event) {
    const canvas = event.target.querySelector('.signature-pad');
    if (canvas) {
        const id = canvas.id.replace('signaturePad', '');
        setupSignaturePad(id);
    }
});

function downloadF79PDF(id) {
    const paper = document.getElementById('f79Paper' + id);
    if (!paper) return;

    setupSignaturePad(id);

    const signatureCanvas = document.getElementById('signaturePad' + id);
    if (!signatureCanvas) {
        alert('Kolom tanda tangan tidak ditemukan.');
        return;
    }

    const pixels = signatureCanvas.getContext('2d').getImageData(
        0, 0, signatureCanvas.width, signatureCanvas.height
    ).data;

    let hasSignature = false;
    for (let i = 3; i < pixels.length; i += 4) {
        if (pixels[i] > 0) {
            hasSignature = true;
            break;
        }
    }

    if (!hasSignature) {
        alert('Silakan bubuhkan tanda tangan terlebih dahulu pada kolom TTD.');
        return;
    }

    // Ambil semua isi input teks user ke dalam elemen kertas
    const inputs = paper.querySelectorAll('.f79-input');
    inputs.forEach(input => {
        let val = input.value.trim();
        let span = document.createElement('span');
        span.textContent = val;
        span.className = 'temp-print-value';
        span.style.borderBottom = '1px solid #777';
        span.style.display = 'inline-block';
        span.style.width = '100%';
        span.style.minHeight = '18px';
        input.style.display = 'none';
        input.parentNode.appendChild(span);
    });

    // Ubah canvas TTD jadi gambar
    const signWrap = paper.querySelector('.signature-pad-wrap');
    let imgSign = document.createElement('img');
    imgSign.src = signatureCanvas.toDataURL('image/png');
    imgSign.className = 'temp-print-img';
    imgSign.style.display = 'block';
    imgSign.style.width = '200px';
    imgSign.style.height = '65px';
    imgSign.style.objectFit = 'contain';
    imgSign.style.margin = '0 auto';
    if (signWrap) {
        signWrap.style.display = 'none';
        signWrap.parentNode.insertBefore(imgSign, signWrap);
    }

    // Buka jendela cetak khusus untuk kertas surat
    const printWindow = window.open('', '_blank', 'width=900,height=650');
    printWindow.document.write('<html><head><title>Form_Pengaduan_F7.9_' + id + '</title>');
    printWindow.document.write('<style>');
    printWindow.document.write('body { font-family: "Times New Roman", Times, serif; font-size: 12pt; color: #000; padding: 20px; line-height: 1.35; }');
    printWindow.document.write('.f79-paper { width: 100%; max-width: 794px; margin: 0 auto; background: #fff; }');
    printWindow.document.write('.f79-header-table { width: 100%; margin-bottom: 14px; background: #d9d9d9 !important; -webkit-print-color-adjust: exact; border-bottom: 1px solid #8c8c8c; border-collapse: collapse; }');
    printWindow.document.write('.f79-header-table td { padding: 10px 14px; vertical-align: middle; }');
    printWindow.document.write('.f79-title { text-align: center; font-weight: bold; font-size: 13pt; margin-bottom: 10px; }');
    printWindow.document.write('.f79-address { margin-bottom: 8px; }');
    printWindow.document.write('.f79-normal { margin-bottom: 4px; }');
    printWindow.document.write('.f79-paragraph { text-align: justify; margin: 6px 0; }');
    printWindow.document.write('.f79-table-identitas { width: 100%; border-collapse: collapse; margin-bottom: 8px; }');
    printWindow.document.write('.f79-table-identitas td { padding: 2px 0; vertical-align: top; white-space: nowrap; }');
    printWindow.document.write('.f79-section-title { font-weight: bold; margin-top: 8px; margin-bottom: 2px; }');
    printWindow.document.write('.f79-table-keluhan { width: 100%; border-collapse: collapse; }');
    printWindow.document.write('.f79-table-keluhan td { padding: 2px 0; vertical-align: middle; }');
    printWindow.document.write('.f79-signature { width: 230px; margin-left: auto; margin-top: 12px; text-align: center; }');
    printWindow.document.write('@media print { body { padding: 0; } @page { size: A4; margin: 15mm; } }');
    printWindow.document.write('</style></head><body>');
    printWindow.document.write(paper.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();

    printWindow.onload = function() {
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    };

    // Bersihkan elemen sementara di form modal asli
    setTimeout(() => {
        inputs.forEach(input => input.style.display = 'block');
        paper.querySelectorAll('.temp-print-value').forEach(el => el.remove());
        if (signWrap) signWrap.style.display = 'block';
        if (imgSign) imgSign.remove();
    }, 1000);
}

/* ==============================================================
   FITUR VERIFIKASI 2 LANGKAH (2FA OTP) DAN SURVEI DOWNLOAD LHU
   ============================================================== */
let otpTimers = {};

// Efek visual saat tombol Google Form diklik
function aktifkanLanjutOtp(id) {
    const btnLanjut = document.getElementById('btnLanjutOtp' + id);
    if (btnLanjut) {
        btnLanjut.classList.remove('btn-teal');
        btnLanjut.classList.add('btn-success');
    }
}

// 1. Konfirmasi Setelah Mengisi Google Form Resmi Balai (AJAX)
function konfirmasiSudahIsiGform(id) {
    const btn = document.getElementById('btnLanjutOtp' + id);
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memverifikasi survei...';

    const formData = new FormData();
    formData.append('id_pengajuan', id);

    fetch('proses_simpan_survei.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-circle-check me-2"></i> Saya Sudah Mengisi & Lanjut ke OTP';

        if (data.status === 'success') {
            // Tutup Modal Survei Gform
            const modalSurveiEl = document.getElementById('modalSurvei' + id);
            const modalSurveiInstance = bootstrap.Modal.getInstance(modalSurveiEl);
            if (modalSurveiInstance) {
                modalSurveiInstance.hide();
            }

            // Update wrapper tombol di tabel secara instan menjadi tombol OTP
            const wrapper = document.getElementById('wrapperAksiLhu' + id);
            if (wrapper) {
                wrapper.innerHTML = `
                    <button type="button" class="btn btn-sm btn-primary fw-bold rounded-pill px-3 shadow-sm" 
                            onclick="mintaOtpLHU(${id}, '')" style="font-size: 11.5px;">
                        <i class="fa-solid fa-shield-halved me-1"></i> 2. Verifikasi OTP LHU
                    </button>
                `;
            }

            // Buka modal OTP dan minta server mengirim kode ke email pelanggan
            mintaOtpLHU(id, '');
        } else {
            alert(data.message || 'Gagal menyimpan status survei!');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-circle-check me-2"></i> Saya Sudah Mengisi & Lanjut ke OTP';
        console.error(err);
        alert('Terjadi kesalahan koneksi saat verifikasi survei.');
    });
}

// 2. Minta Kode OTP Baru (dibuat server & dikirim ke email pelanggan)
function mintaOtpLHU(id, no_lp, isResend = false) {
    // Buka Modal jika belum terbuka
    const modalOtpEl = document.getElementById('modalOtp' + id);
    let modalOtpInstance = bootstrap.Modal.getInstance(modalOtpEl);
    if (!modalOtpInstance) {
        modalOtpInstance = new bootstrap.Modal(modalOtpEl);
    }
    modalOtpInstance.show();

    // Reset error & input
    document.getElementById('inputOtp' + id).value = '';
    const errBox = document.getElementById('otpErrorMsg' + id);
    errBox.classList.add('d-none');
    errBox.textContent = '';

    const emailSpan = document.getElementById('maskedEmail' + id);
    emailSpan.textContent = 'Mengirim kode...';

    const formData = new FormData();
    formData.append('action', 'kirim_otp');
    formData.append('id_pengajuan', id);

    fetch('proses_otp_lhu.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            emailSpan.textContent = data.masked_email;
            mulaiTimerOtp(id, data.expired_in || 300);
            if (isResend) {
                alert(data.message || 'Kode OTP baru telah dikirim ke email Anda.');
            }
        } else {
            emailSpan.textContent = 'Gagal mengirim';
            alert(data.message || 'Gagal mengirim kode OTP.');
        }
    })
    .catch(err => {
        console.error(err);
        emailSpan.textContent = 'Gagal mengirim';
        alert('Terjadi kesalahan koneksi saat mengirim kode OTP.');
    });
}

// 4. Hitung Mundur Timer OTP (5 Menit)
function mulaiTimerOtp(id, seconds) {
    if (otpTimers[id]) {
        clearInterval(otpTimers[id]);
    }

    const timerEl = document.getElementById('otpTimer' + id);
    let remaining = seconds;

    function updateDisplay() {
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        timerEl.textContent = `${m < 10 ? '0' : ''}${m}:${s < 10 ? '0' : ''}${s}`;
        if (remaining <= 0) {
            clearInterval(otpTimers[id]);
            timerEl.textContent = 'Kedaluwarsa';
        }
        remaining--;
    }

    updateDisplay();
    otpTimers[id] = setInterval(updateDisplay, 1000);
}

// 5. Verifikasi OTP dan Download LHU
function verifikasiOtpLHU(id) {
    const inputOtp = document.getElementById('inputOtp' + id).value.trim();
    const errBox = document.getElementById('otpErrorMsg' + id);
    const btnVerif = document.getElementById('btnVerifOtp' + id);

    if (inputOtp.length !== 6) {
        errBox.classList.remove('d-none');
        errBox.textContent = 'Kode OTP harus terdiri dari 6 digit angka!';
        return;
    }

    errBox.classList.add('d-none');
    btnVerif.disabled = true;
    btnVerif.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memverifikasi...';

    const formData = new FormData();
    formData.append('action', 'verifikasi_otp');
    formData.append('id_pengajuan', id);
    formData.append('kode_otp', inputOtp);

    fetch('proses_otp_lhu.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        btnVerif.disabled = false;
        btnVerif.innerHTML = '<i class="fa-solid fa-lock-open me-2"></i> Verifikasi OTP & Unduh LHU';

        if (data.status === 'success') {
            // Tutup modal OTP
            const modalOtpEl = document.getElementById('modalOtp' + id);
            const modalOtpInstance = bootstrap.Modal.getInstance(modalOtpEl);
            if (modalOtpInstance) modalOtpInstance.hide();

            // Ubah tombol di tabel menjadi tombol Download LHU Hijau aktif
            const wrapper = document.getElementById('wrapperAksiLhu' + id);
            if (wrapper) {
                if (data.lhu_url) {
                    wrapper.innerHTML = `
                        <a href="${data.lhu_url}" download target="_blank" 
                           class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm" style="font-size: 11.5px;">
                            <i class="fa-solid fa-file-arrow-down me-1"></i> Download LHU
                        </a>
                    `;
                } else {
                    wrapper.innerHTML = `
                        <span class="badge bg-secondary" style="font-size: 11px;">LHU Belum Diunggah</span>
                    `;
                }
            }

            alert('Verifikasi 2 Langkah Berhasil! Dokumen Laporan Hasil Uji (LHU) Anda siap diunduh.');

            // Otomatis buka/download file LHU jika ada
            if (data.lhu_url) {
                const link = document.createElement('a');
                link.href = data.lhu_url;
                link.download = data.file_name || 'LHU_BRMP.pdf';
                link.target = '_blank';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        } else {
            errBox.classList.remove('d-none');
            errBox.textContent = data.message || 'Kode OTP salah!';
        }
    })
    .catch(err => {
        btnVerif.disabled = false;
        btnVerif.innerHTML = '<i class="fa-solid fa-lock-open me-2"></i> Verifikasi OTP & Unduh LHU';
        console.error(err);
        errBox.classList.remove('d-none');
        errBox.textContent = 'Terjadi kesalahan sistem saat verifikasi OTP.';
    });
}

// Auto buka OTP jika diarahkan dari query string ?buka_otp=ID
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    const bukaOtpId = urlParams.get('buka_otp');
    if (bukaOtpId) {
        mintaOtpLHU(bukaOtpId, '');
    }
});
</script>

<!-- BOOTSTRAP JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>