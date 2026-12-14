<?php
session_start();
include "../config/koneksi.php";

// Cek sesi login admin
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$admin_username = $_SESSION['username'];
$q_admin_info   = mysqli_query($conn, "SELECT * FROM admin WHERE username='$admin_username' LIMIT 1");
$admin_data     = mysqli_fetch_assoc($q_admin_info);
$nama_admin_tampil = !empty($admin_data['nama_lengkap']) ? $admin_data['nama_lengkap'] : ($admin_data['username'] ?? 'Admin');

// Menangkap filter status, bulan, dan pencarian
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'semua';
$filter_bulan  = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$search        = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// --- LOGIKA PAGINATION ---
$limit = 10; 
$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$offset = ($page - 1) * $limit;

$where = " WHERE 1=1";

if ($filter_status != 'semua') {
    if ($filter_status == 'ditinjau') {
        $where .= " AND (pengajuan.status = 'Pengajuan Ditinjau' OR pengajuan.status IS NULL OR pengajuan.status = '')";
    } elseif ($filter_status == 'proses') {
        $where .= " AND pengajuan.status IN ('Sampel Diterima', 'Contoh Diterima', 'Diproses', 'Preparasi', 'Analisis', 'Validasi')";
    } elseif ($filter_status == 'selesai') {
        $where .= " AND pengajuan.status = 'Selesai'";
    } elseif ($filter_status == 'ditolak') {
        $where .= " AND (pengajuan.status LIKE '%Ditolak%' OR pengajuan.status LIKE '%Dibatalkan%')";
    }
}

// Tambahan filter berdasarkan bulan
if (!empty($filter_bulan)) {
    $where .= " AND MONTH(pengajuan.tanggal_pengajuan) = '$filter_bulan'";
}

if (!empty($search)) {
    $where .= " AND (pelanggan.nama_lengkap LIKE '%$search%' 
               OR pengajuan.nama_pemohon LIKE '%$search%'
               OR pengajuan.no_lp LIKE '%$search%' 
               OR pengajuan.jenis_contoh LIKE '%$search%' 
               OR pengajuan.deskripsi LIKE '%$search%'
               OR pengajuan.jenis_pengujian LIKE '%$search%' 
               OR DATE_FORMAT(pengajuan.tanggal_pengajuan, '%d %M %Y') LIKE '%$search%')";
}

// Hitung Total Data untuk Pagination
$sql_count = "SELECT COUNT(*) as total FROM pengajuan LEFT JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id $where";
$query_count = mysqli_query($conn, $sql_count);
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

// Query Data Utama
$sql = "SELECT pengajuan.*, pelanggan.nama_lengkap AS akun_nama, pelanggan.username AS akun_username
        FROM pengajuan 
        LEFT JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id 
        $where
        ORDER BY pengajuan.id DESC 
        LIMIT $limit OFFSET $offset";

$query_pengajuan = mysqli_query($conn, $sql);
$data_modals_kp  = array();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pengajuan | BRMP Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #f5f7fb; min-height: 100vh; overflow-x: hidden; }
        .sidebar { width: 260px; background: #0f766e; color: white; padding: 25px 20px; flex-shrink: 0; min-height: 100vh; }
        .sidebar .brand { font-size: 22px; font-weight: 700; display: flex; align-items: center; gap: 10px; margin-bottom: 35px; }
        .sidebar .nav-link { color: rgba(255, 255, 255, 0.8) !important; font-weight: 500; padding: 12px 18px; border-radius: 12px; margin-bottom: 8px; transition: 0.3s; display: flex; align-items: center; gap: 12px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255, 255, 255, 0.15); color: white !important; font-weight: 600; }
        .main-content { flex-grow: 1; padding: 30px; overflow-y: auto; width: 100%; }
        .card-custom { background: white; border: none; border-radius: 18px; padding: 25px; box-shadow: 0 8px 20px rgba(0,0,0,.08); }
        .btn-teal { background: #0f766e; color: white; }
        .btn-teal:hover { background: #115e59; color: white; }
        .btn-outline-teal { border-color: #0f766e; color: #0f766e; }
        .btn-outline-teal:hover { background: #0f766e; color: white; }
        .text-teal { color: #0f766e !important; }
        .border-teal { border-color: #0f766e !important; }
        .bg-teal { background-color: #0f766e !important; }
        .page-link { color: #0f766e; border-radius: 8px; margin: 0 3px; }
        .page-item.active .page-link { background-color: #0f766e; border-color: #0f766e; }
        .btn-admin-profile { display: inline-flex !important; align-items: center; gap: 8px; background-color: #ffffff !important; color: #1e293b !important; border-radius: 50px !important; padding: 6px 16px !important; }
        .profile-avatar-wrapper { position: relative; display: inline-block; cursor: pointer; width: 110px; height: 110px; margin: 0 auto; }
        .profile-avatar-img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid #0f766e; }
        .camera-badge { position: absolute; bottom: 2px; right: 2px; background-color: #0f766e; color: #ffffff; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; font-size: 14px; }

        /* ===== INTERACTIVE UI ENHANCEMENT ===== */
        :root { --teal:#0f766e; --teal-dark:#115e59; --soft:#f5f7fb; --line:#e7edf3; }
        .main-content { scroll-behavior:smooth; }
        .page-header { position:sticky; top:0; z-index:20; background:rgba(245,247,251,.94); backdrop-filter:blur(10px); padding:4px 0 18px; }
        .page-title-wrap h3 { letter-spacing:-.3px; }
        .header-subtitle { max-width:700px; }
        .quick-stats { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
        .quick-stat { flex:1 1 150px; min-width:140px; background:#fff; border:1px solid var(--line); border-radius:15px; padding:13px 15px; display:flex; align-items:center; gap:12px; box-shadow:0 5px 16px rgba(15,23,42,.045); transition:.2s ease; }
        .quick-stat:hover { transform:translateY(-2px); box-shadow:0 10px 22px rgba(15,23,42,.08); }
        .quick-stat-icon { width:38px; height:38px; border-radius:11px; display:grid; place-items:center; background:#ecfdf5; color:var(--teal); flex:none; }
        .quick-stat .label { font-size:11px; color:#64748b; margin-bottom:1px; }
        .quick-stat .value { font-size:18px; font-weight:700; line-height:1.1; color:#0f172a; }
        .filter-toolbar { position:sticky; top:78px; z-index:15; background:#fff; padding:14px; border:1px solid var(--line); border-radius:16px; box-shadow:0 5px 18px rgba(15,23,42,.05); }
        .filter-tabs { overflow:auto; scrollbar-width:none; }
        .filter-tabs::-webkit-scrollbar { display:none; }
        .filter-tabs .btn { white-space:nowrap; }
        .search-box { min-width:240px; position:relative; }
        .search-box input { padding-right:70px; }
        .search-clear { position:absolute; right:45px; top:50%; transform:translateY(-50%); border:0; background:transparent; color:#94a3b8; display:none; }
        .search-clear.show { display:block; }
        .table-shell { border:1px solid var(--line); border-radius:15px; overflow:hidden; background:#fff; }
        .table-shell .table-responsive { max-height:calc(100vh - 360px); min-height:260px; overflow:auto; }
        .table-shell thead th { position:sticky; top:0; z-index:5; background:#f8fafc !important; border-bottom:1px solid #dfe7ef; font-size:12px; letter-spacing:.2px; }
        .table-shell tbody tr { transition:background .16s ease, transform .16s ease; }
        .table-shell tbody tr:hover { background:#f8fffd !important; }
        .table-shell tbody td { border-color:#edf1f5; }
        .row-number { width:32px; height:32px; border-radius:10px; display:grid; place-items:center; background:#f1f5f9; font-size:12px; }
        .status-badge { padding:.48em .72em; border-radius:999px; font-size:11px; white-space:nowrap; }
        .action-btn { width:34px; height:34px; display:inline-grid !important; place-items:center; padding:0 !important; transition:.18s ease; }
        .action-btn:hover { transform:translateY(-1px) scale(1.03); }
        .pagination-wrap { position:sticky; bottom:0; background:linear-gradient(transparent,#fff 22%); padding-top:18px; }
        .empty-state { padding:55px 20px !important; }
        .empty-state .empty-icon { width:70px; height:70px; margin:auto; border-radius:20px; display:grid; place-items:center; background:#f0fdfa; color:var(--teal); font-size:27px; }
        .mobile-menu-btn { display:none; }
        @media (max-width:991.98px){
            .mobile-menu-btn{display:inline-flex;}
            .page-header{position:static; padding-bottom:10px;}
            .filter-toolbar{position:static;}
            .table-shell .table-responsive{max-height:none;}
            .quick-stats{overflow:auto; flex-wrap:nowrap; padding-bottom:4px;}
            .quick-stat{min-width:165px;}
            .search-box{min-width:100%;}
        }
        @media (max-width:575.98px){
            .page-title-wrap h3{font-size:20px;}
            .header-subtitle{font-size:12px;}
            .filter-toolbar{padding:10px;}
            .filter-tabs{width:100%;}
            .table-shell{border-radius:12px;}
        }
        .loading-overlay { position:fixed; inset:0; background:rgba(255,255,255,.55); backdrop-filter:blur(2px); z-index:2000; display:none; align-items:center; justify-content:center; }
        .loading-overlay.show { display:flex; }
        .loading-card { background:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 15px 40px rgba(15,23,42,.15); font-size:13px; }
        
        @media (max-width: 991.98px) {
            .wrapper-admin { flex-direction: column !important; }
            .sidebar { width: 100% !important; min-height: auto !important; padding: 15px 20px !important; }
            .sidebar .brand { margin-bottom: 0 !important; }
            .sidebar .nav { flex-direction: row !important; flex-wrap: wrap !important; gap: 5px; margin-top: 15px; }
            .sidebar .nav-link { padding: 8px 12px !important; font-size: 13px !important; margin-bottom: 0 !important; }
            .main-content { padding: 15px 10px !important; }
            .card-custom { padding: 15px !important; border-radius: 14px !important; }
            .table th, .table td { white-space: nowrap; font-size: 13px; }
        }

/* ===== POLISH: TANGGAL & PARAMETER UJI ===== */
.table-shell th:nth-child(2), .table-shell td:nth-child(2) {
    min-width:105px; white-space:nowrap;
}
.parameter-cell { min-width:250px; max-width:360px; }
.parameter-list {
    display:flex; flex-wrap:wrap; gap:6px; max-height:82px;
    overflow-y:auto; overflow-x:hidden; padding:2px; scrollbar-width:thin;
}
.parameter-list::-webkit-scrollbar, .parameter-modal-list::-webkit-scrollbar { width:5px; }
.parameter-list::-webkit-scrollbar-thumb, .parameter-modal-list::-webkit-scrollbar-thumb {
    background:#cbd5e1; border-radius:99px;
}
.parameter-chip {
    display:inline-flex; align-items:center; gap:5px; max-width:100%;
    padding:6px 9px; border:1px solid #d7ebe8; border-radius:9px;
    background:#f8fffe; color:#115e59; font-size:10.5px; font-weight:600;
    line-height:1.25; white-space:normal; word-break:break-word;
}
.parameter-chip i { flex:0 0 auto; font-size:9px; }
.parameter-more {
    display:inline-flex; align-items:center; justify-content:center;
    min-height:29px; padding:5px 9px; border-radius:9px;
    background:#0f766e; color:#fff; font-size:10.5px; font-weight:700;
    cursor:pointer; white-space:nowrap;
}
.parameter-modal-box {
    background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:12px;
}
.parameter-modal-list {
    display:flex; flex-wrap:wrap; gap:7px; max-height:170px;
    overflow-y:auto; padding:2px; scrollbar-width:thin;
}
.parameter-modal-chip {
    display:inline-flex; align-items:center; gap:6px; padding:7px 10px;
    border-radius:10px; background:#fff; border:1px solid #dbe7e5;
    color:#334155; font-size:11px; font-weight:500;
    box-shadow:0 2px 7px rgba(15,23,42,.035); line-height:1.3;
}
@media (max-width:575.98px) {
    .table-shell th:nth-child(2), .table-shell td:nth-child(2) { min-width:100px; }
    .parameter-cell { min-width:210px; max-width:260px; }
    .parameter-list { max-height:75px; }
}

    </style>
</head>

<body>

<div class="d-flex wrapper-admin">

    <!-- SIDEBAR ADMIN -->
    <div class="sidebar d-flex flex-column justify-content-between">
        <div>
            <div class="d-flex justify-content-between align-items-center">
                <div class="brand text-white">
                    <i class="fa-solid fa-flask-vial"></i> KRYPTON
                </div>

                <div class="dropdown d-lg-none">
                    <button class="btn btn-sm bg-white rounded-pill px-3 py-1 shadow-sm border-0 btn-admin-profile" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php 
                        $foto_admin = $admin_data['foto'] ?? '';
                        if (!empty($foto_admin) && file_exists("../assets/upload/" . $foto_admin)) : ?>
                            <img src="../assets/upload/<?= $foto_admin; ?>" class="rounded-circle" width="28" height="28" style="object-fit:cover;">
                        <?php else : ?>
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true" class="rounded-circle" width="28" height="28">
                        <?php endif; ?>
                        <span class="fw-semibold text-dark small me-1"><?= htmlspecialchars($nama_admin_tampil); ?></span>
                        <i class="fa-solid fa-caret-down text-secondary small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3 mt-2">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="#" data-bs-toggle="modal" data-bs-target="#modalGantiFotoAdmin">
                                <i class="fa-solid fa-camera text-teal"></i> Ganti Foto Profil
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger d-flex align-items-center gap-2" href="../auth/logout.php">
                                <i class="fa-solid fa-right-from-bracket"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <nav class="nav">
                <a href="dashboard.php" class="nav-link">
                    <i class="fa-solid fa-gauge"></i> Dashboard
                </a>
                <a href="kelola_pengajuan.php" class="nav-link active">
                    <i class="fa-solid fa-file-signature"></i> Kelola Pengajuan
                </a>
                <a href="data_pelanggan.php" class="nav-link">
                    <i class="fa-solid fa-users"></i> Data Pelanggan
                </a>
                <a href="laporan_uji.php" class="nav-link">
                    <i class="fa-solid fa-chart-line"></i> Laporan Uji
                </a>
                <a href="histori_pengaduan.php" class="nav-link">
                    <i class="fa-solid fa-clock-rotate-left"></i> Histori Pengaduan
                </a>
            </nav>
        </div>
        <div></div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- HEADER TOPBAR -->
        <div class="page-header d-flex justify-content-between align-items-center mb-3 gap-3">
            <div class="page-title-wrap">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <button class="btn btn-light rounded-circle mobile-menu-btn shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Buka menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h3 class="fw-bold text-dark mb-0">Kelola Pengajuan Pengujian</h3>
                </div>
                <p class="text-secondary mb-0 header-subtitle">Verifikasi, setujui, dan perbarui status contoh laboratorium.</p>
            </div>

            <div class="d-flex align-items-center">
                <!-- TOMBOL LONCENG NOTIFIKASI PENGADUAN -->
                <?php
                $q_notif_komplain = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status_baca != 'Selesai' OR status_baca IS NULL");
                $jml_komplain = mysqli_fetch_assoc($q_notif_komplain)['total'];
                ?>
                <button type="button" class="btn btn-white bg-white shadow-sm border-0 rounded-circle position-relative me-3 text-secondary d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;" data-bs-toggle="modal" data-bs-target="#modalPopupKomplain" title="Daftar Pengaduan">
                    <i class="fa-solid fa-bell fs-5 text-secondary"></i>
                    <?php if ($jml_komplain > 0) : ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 10px;">
                            <?= $jml_komplain; ?>
                        </span>
                    <?php endif; ?>
                </button>

                <div class="dropdown d-none d-lg-block">
                    <button class="btn btn-white bg-white rounded-pill px-3 py-2 shadow-sm border-0 btn-admin-profile" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php 
                        $foto_admin = $admin_data['foto'] ?? '';
                        if (!empty($foto_admin) && file_exists("../assets/upload/" . $foto_admin)) : ?>
                            <img src="../assets/upload/<?= $foto_admin; ?>" class="rounded-circle border" width="32" height="32" style="object-fit:cover;">
                        <?php else : ?>
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true" class="rounded-circle" width="32" height="32">
                        <?php endif; ?>
                        <span class="fw-semibold text-dark small me-1"><?= htmlspecialchars($nama_admin_tampil); ?></span>
                        <i class="fa-solid fa-caret-down text-secondary small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3 mt-2">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalGantiFotoAdmin">
                                <i class="fa-solid fa-camera text-teal"></i> Ganti Foto Profil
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
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'success') : ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> Status pengajuan berhasil diperbarui!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['import_msg'])) : ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['import_type'] ?? 'info'); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                <i class="fa-solid fa-circle-info me-2"></i> <?= htmlspecialchars($_SESSION['import_msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['import_msg'], $_SESSION['import_type']); ?>
        <?php endif; ?>

        <?php
            $q_total = mysqli_query($conn, "SELECT COUNT(*) AS n FROM pengajuan");
            $q_selesai = mysqli_query($conn, "SELECT COUNT(*) AS n FROM pengajuan WHERE status='Selesai'");
            $q_proses = mysqli_query($conn, "SELECT COUNT(*) AS n FROM pengajuan WHERE status IN ('Sampel Diterima','Contoh Diterima','Diproses','Preparasi','Analisis','Validasi')");
            $q_tinjau = mysqli_query($conn, "SELECT COUNT(*) AS n FROM pengajuan WHERE status IS NULL OR status='' OR status='Pengajuan Ditinjau'");
            $stat_total = (int)mysqli_fetch_assoc($q_total)['n'];
            $stat_selesai = (int)mysqli_fetch_assoc($q_selesai)['n'];
            $stat_proses = (int)mysqli_fetch_assoc($q_proses)['n'];
            $stat_tinjau = (int)mysqli_fetch_assoc($q_tinjau)['n'];
        ?>
        <div class="quick-stats">
            <div class="quick-stat"><div class="quick-stat-icon"><i class="fa-solid fa-layer-group"></i></div><div><div class="label">Total Pengajuan</div><div class="value"><?= number_format($stat_total); ?></div></div></div>
            <div class="quick-stat"><div class="quick-stat-icon"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="label">Perlu Ditinjau</div><div class="value"><?= number_format($stat_tinjau); ?></div></div></div>
            <div class="quick-stat"><div class="quick-stat-icon"><i class="fa-solid fa-flask"></i></div><div><div class="label">Sedang Diproses</div><div class="value"><?= number_format($stat_proses); ?></div></div></div>
            <div class="quick-stat"><div class="quick-stat-icon"><i class="fa-solid fa-circle-check"></i></div><div><div class="label">Selesai</div><div class="value"><?= number_format($stat_selesai); ?></div></div></div>
        </div>

        <div class="card-custom">

            <!-- FILTER TAB & SEARCH BAR -->
            <div class="filter-toolbar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div class="btn-group flex-wrap filter-tabs" role="group">
                    <a href="kelola_pengajuan.php?status=semua&bulan=<?= htmlspecialchars($filter_bulan); ?>" class="btn btn-sm <?= $filter_status == 'semua' ? 'btn-teal' : 'btn-outline-teal'; ?>">Semua</a>
                    <a href="kelola_pengajuan.php?status=ditinjau&bulan=<?= htmlspecialchars($filter_bulan); ?>" class="btn btn-sm <?= $filter_status == 'ditinjau' ? 'btn-warning text-dark' : 'btn-outline-warning'; ?>">Perlu Ditinjau</a>
                    <a href="kelola_pengajuan.php?status=proses&bulan=<?= htmlspecialchars($filter_bulan); ?>" class="btn btn-sm <?= $filter_status == 'proses' ? 'btn-info text-dark' : 'btn-outline-info'; ?>">Diproses</a>
                    <a href="kelola_pengajuan.php?status=selesai&bulan=<?= htmlspecialchars($filter_bulan); ?>" class="btn btn-sm <?= $filter_status == 'selesai' ? 'btn-success' : 'btn-outline-success'; ?>">Selesai</a>
                    <a href="kelola_pengajuan.php?status=ditolak&bulan=<?= htmlspecialchars($filter_bulan); ?>" class="btn btn-sm <?= $filter_status == 'ditolak' ? 'btn-danger' : 'btn-outline-danger'; ?>">Ditolak / Batal</a>
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <form action="kelola_pengajuan.php" method="GET" class="d-flex gap-2 search-box">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status); ?>">
                        <input type="hidden" name="bulan" value="<?= htmlspecialchars($filter_bulan); ?>">
                        <input id="searchPengajuan" type="text" name="search" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari nama, LP, contoh..." value="<?= htmlspecialchars($search); ?>" autocomplete="off"><button type="button" class="search-clear" id="clearSearch" aria-label="Hapus pencarian"><i class="fa-solid fa-xmark"></i></button>
                        <button type="submit" class="btn btn-sm btn-teal rounded-pill px-3"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </form>

                    <a href="https://docs.google.com/spreadsheets/d/1Q1iOt9H16dzi5x0_JHI0-9yY23pUcvxw2rULPvK2vjM/edit?usp=sharing" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm">
                        <i class="fa-solid fa-table me-1"></i> Buka Google Sheets
                    </a>

                    <!-- Tombol Export Excel & Import Dataset & Dropdown Bulan Berjejer di Sini -->
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalImportDataset">
                            <i class="fa-solid fa-file-arrow-up me-1"></i> Import Dataset
                        </button>

                        <a href="export_rekapitulasi.php?status=<?= urlencode($filter_status); ?>&bulan=<?= urlencode($filter_bulan); ?>&search=<?= urlencode($search); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 shadow-sm" target="_blank">
                            <i class="fa-solid fa-file-excel me-1"></i> Export Excel
                        </a>

                        <form action="kelola_pengajuan.php" method="GET" class="d-inline">
                            <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status); ?>">
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search); ?>">
                            <select name="bulan" class="form-select form-select-sm rounded-pill px-2" style="font-size: 12px; height: 31px;" onchange="this.form.submit()" title="Filter Bulan">
                                <option value="">Semua Bulan</option>
                                <option value="01" <?= $filter_bulan == '01' ? 'selected' : ''; ?>>Januari</option>
                                <option value="02" <?= $filter_bulan == '02' ? 'selected' : ''; ?>>Februari</option>
                                <option value="03" <?= $filter_bulan == '03' ? 'selected' : ''; ?>>Maret</option>
                                <option value="04" <?= $filter_bulan == '04' ? 'selected' : ''; ?>>April</option>
                                <option value="05" <?= $filter_bulan == '05' ? 'selected' : ''; ?>>Mei</option>
                                <option value="06" <?= $filter_bulan == '06' ? 'selected' : ''; ?>>Juni</option>
                                <option value="07" <?= $filter_bulan == '07' ? 'selected' : ''; ?>>Juli</option>
                                <option value="08" <?= $filter_bulan == '08' ? 'selected' : ''; ?>>Agustus</option>
                                <option value="09" <?= $filter_bulan == '09' ? 'selected' : ''; ?>>September</option>
                                <option value="10" <?= $filter_bulan == '10' ? 'selected' : ''; ?>>Oktober</option>
                                <option value="11" <?= $filter_bulan == '11' ? 'selected' : ''; ?>>November</option>
                                <option value="12" <?= $filter_bulan == '12' ? 'selected' : ''; ?>>Desember</option>
                            </select>
                        </form>
                    </div>
                </div>
            </div>

            <!-- TABEL PENGAJUAN -->
            <div class="table-shell">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">NO</th> 
                            <th>TGL PENGAJUAN</th>
                            <th>PEMOHON</th>
                            <th>NO. PENERIMA</th>
                            <th>JENIS CONTOH</th>
                            <th style="min-width: 220px;">PARAMETER UJI</th>
                            <th>STATUS</th>
                            <th class="text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($query_pengajuan) > 0) : 
                            $no = $offset + 1;
                            while ($row = mysqli_fetch_assoc($query_pengajuan)) : 
                                $status = $row['status'] ?? 'Pengajuan Ditinjau';
                                $badge_color = 'bg-warning text-dark';
                                if ($status == 'Selesai') {
                                    $badge_color = 'bg-success';
                                } elseif ($status == 'Sampel Diterima' || $status == 'Contoh Diterima') {
                                    $badge_color = 'bg-info text-dark';
                                } elseif ($status == 'Preparasi' || $status == 'Analisis' || $status == 'Validasi') {
                                    $badge_color = 'bg-primary';
                                } elseif (strpos($status, 'Ditolak') !== false || strpos($status, 'Dibatalkan') !== false) {
                                    $badge_color = 'bg-danger';
                                }

                                $nama_pemohon = !empty($row['nama_pemohon']) ? $row['nama_pemohon'] : $row['akun_nama'];
                                $jenis_contoh = !empty($row['jenis_contoh']) ? $row['jenis_contoh'] : '-';
                                $deskripsi_contoh = !empty($row['deskripsi']) ? $row['deskripsi'] : ($row['deskripsi_contoh'] ?? '-');

                                $raw_params = !empty($row['jenis_pengujian']) ? explode(',', $row['jenis_pengujian']) : [];
                                $param_count = count($raw_params);

                                $sudah_upload_billing = !empty($row['file_bill_baru']);

                                $data_modals_kp[] = array(
                                    'row'                  => $row,
                                    'nama_pemohon'         => $nama_pemohon,
                                    'jenis_contoh'         => $jenis_contoh,
                                    'deskripsi_contoh'     => $deskripsi_contoh,
                                    'raw_params'           => $raw_params,
                                    'param_count'          => $param_count,
                                    'status'               => $status,
                                    'sudah_upload_billing' => $sudah_upload_billing,
                                );
                        ?>
                                <tr>
                                    <td><span class="row-number fw-bold text-secondary"><?= $no++; ?></span></td>
                                    <td><?= date('d M Y', strtotime($row['tanggal_pengajuan'])); ?></td>
                                    <td><strong><?= htmlspecialchars($nama_pemohon); ?></strong></td>
                                    <td>
                                        <?php if (!empty($row['no_lp'])) : ?>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($row['no_lp']); ?></span>
                                        <?php else : ?>
                                            <span class="text-muted fst-italic">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($jenis_contoh); ?></td>

                                    <td class="parameter-cell">
                                        <?php if ($param_count > 0) : ?>
                                            <div class="parameter-list">
                                                <?php
                                                $show_limit = 3;
                                                for ($i = 0; $i < min($param_count, $show_limit); $i++) :
                                                    $p_name = trim($raw_params[$i]);
                                                ?>
                                                    <span class="parameter-chip">
                                                        <i class="fa-solid fa-vial"></i>
                                                        <span><?= htmlspecialchars($p_name); ?></span>
                                                    </span>
                                                <?php endfor; ?>
                                                <?php if ($param_count > $show_limit) : ?>
                                                    <span class="parameter-more"
                                                          data-bs-toggle="tooltip"
                                                          data-bs-html="true"
                                                          title="<?= htmlspecialchars(implode('<br>', array_map('trim', $raw_params))); ?>">
                                                        +<?= ($param_count - $show_limit); ?> lagi
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else : ?>
                                            <span class="text-muted fst-italic">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td><span class="badge status-badge <?= $badge_color; ?>"><?= htmlspecialchars($status); ?></span></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <?php if ($sudah_upload_billing) : ?>
                                                <button type="button" class="btn btn-sm btn-success rounded-pill px-2 py-1 shadow-sm text-white action-btn" data-bs-toggle="modal" data-bs-target="#modalBillBaru<?= $row['id']; ?>" style="font-size: 11px;" title="Billing Sudah Aktif (Klik untuk ganti)">
                                                    <i class="fa-solid fa-file-circle-check"></i>
                                                </button>
                                            <?php else : ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1 shadow-sm action-btn" data-bs-toggle="modal" data-bs-target="#modalBillBaru<?= $row['id']; ?>" style="font-size: 11px;" title="Upload Billing">
                                                    <i class="fa-solid fa-file-arrow-up"></i>
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($status == 'Dibatalkan Pelanggan') : ?>
                                                <span class="badge bg-secondary rounded-pill px-2 py-1" style="font-size: 10px;">Dibatalkan</span>
                                            <?php else : ?>
                                                <button class="btn btn-sm btn-teal rounded-pill px-2 py-1 shadow-sm action-btn" data-bs-toggle="modal" data-bs-target="#modalUpdate<?= $row['id']; ?>" style="font-size: 11px;" title="Update Status">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                            <?php endif; ?>

                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1 shadow-sm action-btn" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $row['id']; ?>" style="font-size: 11px;" title="Hapus Pengajuan">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="8" class="text-center empty-state"><div class="empty-icon mb-3"><i class="fa-solid fa-inbox"></i></div><h6 class="fw-bold text-dark mb-1">Belum ada pengajuan</h6><p class="text-muted small mb-0">Coba ubah filter atau kata pencarian.</p></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>

            <!-- PAGINATION -->
            <?php if ($total_pages > 1) : ?>
                <div class="pagination-wrap d-flex justify-content-between align-items-center mt-3 gap-3">
                    <small class="text-secondary">
                        Menampilkan <strong><?= $offset + 1; ?></strong> - <strong><?= min($offset + $limit, $total_data); ?></strong> dari <strong><?= $total_data; ?></strong> data
                    </small>

                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="kelola_pengajuan.php?status=<?= urlencode($filter_status); ?>&bulan=<?= urlencode($filter_bulan); ?>&search=<?= urlencode($search); ?>&page=<?= $page - 1; ?>"><i class="fa-solid fa-chevron-left"></i></a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                    <a class="page-link" href="kelola_pengajuan.php?status=<?= urlencode($filter_status); ?>&bulan=<?= urlencode($filter_bulan); ?>&search=<?= urlencode($search); ?>&page=<?= $i; ?>"><?= $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="kelola_pengajuan.php?status=<?= urlencode($filter_status); ?>&bulan=<?= urlencode($filter_bulan); ?>&search=<?= urlencode($search); ?>&page=<?= $page + 1; ?>"><i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>

        </div>

    </div>

</div>

<!-- MODAL PER-BARIS PENGAJUAN (BILLING, HAPUS, UPDATE STATUS) -->
<?php
if (!empty($data_modals_kp)) :
    foreach ($data_modals_kp as $dm) :
        $row                  = $dm['row'];
        $nama_pemohon         = $dm['nama_pemohon'];
        $jenis_contoh         = $dm['jenis_contoh'];
        $deskripsi_contoh     = $dm['deskripsi_contoh'];
        $raw_params           = $dm['raw_params'];
        $param_count          = $dm['param_count'];
        $status               = $dm['status'];
        $sudah_upload_billing = $dm['sudah_upload_billing'];
?>
    <!-- MODAL UPLOAD BILLING -->
    <div class="modal fade" id="modalBillBaru<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-file-invoice me-2 text-teal"></i>Upload Dokumen Billing Bendahara</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="verifikasi_pembayaran.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body text-start">
                        <input type="hidden" name="id_pengajuan" value="<?= $row['id']; ?>">
                        <input type="hidden" name="aksi" value="upload_bill_baru">

                        <?php if ($sudah_upload_billing) : ?>
                            <div class="alert alert-success border-0 rounded-3 p-2 small mb-3">
                                <i class="fa-solid fa-circle-check me-1"></i> Dokumen billing sudah ada. Mengunggah file baru akan memperbarui tagihan dan mereset masa berlaku 7 hari.
                            </div>
                        <?php endif; ?>

                        <label class="form-label small fw-semibold">Pilih Berkas Gambar Billing dari Bendahara</label>
                        <input type="file" name="file_bill_baru" class="form-control mb-1" accept="image/png, image/jpeg, image/jpg" required>
                        <small class="text-muted"><i class="fa-solid fa-info-circle me-1"></i>Format yang didukung: PNG, JPG, JPEG. Maksimal 5 MB.</small>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-teal rounded-pill px-4 text-white" style="background:#0f766e;">Unggah Billing</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <div class="modal fade" id="modalHapus<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content rounded-4 border-0 shadow text-center p-3">
                <div class="modal-body pb-0">
                    <div class="text-danger mb-3">
                        <i class="fa-solid fa-triangle-exclamation display-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Hapus Pengajuan?</h5>
                    <p class="text-muted small mb-0">Data pengajuan milik <strong><?= htmlspecialchars($nama_pemohon); ?></strong> akan dihapus permanen dari sistem.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center gap-2 pt-4">
                    <button type="button" class="btn btn-light rounded-pill px-3 py-1 small" data-bs-dismiss="modal">Batal</button>
                    <a href="hapus_pengajuan.php?id=<?= $row['id']; ?>" class="btn btn-danger rounded-pill px-3 py-1 small">Ya, Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL UPDATE STATUS -->
    <div class="modal fade" id="modalUpdate<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-signature me-2 text-teal"></i>Detail & Update Status Pengajuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form action="proses_update_pengajuan.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id_pengajuan" value="<?= $row['id']; ?>">
                        <input type="hidden" name="redirect_to" value="kelola_pengajuan.php">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small">Nama Pemohon</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($nama_pemohon); ?>" readonly>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small">Jenis Contoh Uji</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($jenis_contoh); ?>" readonly>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small">Deskripsi Contoh Uji</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($deskripsi_contoh); ?>" readonly>
                            </div>

                            <?php if (!empty($row['no_lp'])) : ?>
                                <div class="col-12 mb-3">
                                    <label class="form-label fw-semibold small">Nomor LP</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($row['no_lp']); ?>" readonly>
                                </div>
                            <?php endif; ?>

                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small text-teal">
                                    <i class="fa-solid fa-flask me-1"></i> Parameter Pengujian Diminta
                                    <span class="text-secondary">(<?= $param_count; ?> parameter)</span>
                                </label>
                                <div class="parameter-modal-box">
                                    <div class="parameter-modal-list">
                                        <?php foreach ($raw_params as $p_item) : ?>
                                            <span class="parameter-modal-chip">
                                                <i class="fa-solid fa-check text-teal"></i>
                                                <span><?= htmlspecialchars(trim($p_item)); ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small">Pilih Tahapan Status Pengajuan</label>
                                <select name="status" class="form-select" required>
                                    <option value="Pengajuan Ditinjau" <?= $status == 'Pengajuan Ditinjau' ? 'selected' : ''; ?>>Pengajuan Ditinjau</option>
                                    <option value="Sampel Diterima" <?= ($status == 'Sampel Diterima' || $status == 'Contoh Diterima') ? 'selected' : ''; ?>>Sampel Diterima</option>
                                    <option value="Preparasi" <?= $status == 'Preparasi' ? 'selected' : ''; ?>>Preparasi</option>
                                    <option value="Analisis" <?= $status == 'Analisis' ? 'selected' : ''; ?>>Analisis</option>
                                    <option value="Validasi" <?= $status == 'Validasi' ? 'selected' : ''; ?>>Validasi</option>
                                    <option value="Pengajuan Ditolak" <?= strpos($status, 'Ditolak') !== false ? 'selected' : ''; ?>>Pengajuan Ditolak</option>
                                </select>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold small">Catatan / Alasan (Opsional)</label>
                                <textarea name="alasan_penolakan" class="form-control" rows="3" placeholder="Isi catatan atau alasan penolakan jika status ditolak..."><?= htmlspecialchars($row['catatan'] ?? $row['alasan_penolakan'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-teal rounded-pill px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; endif; ?>

<!-- MODAL POP-UP DAFTAR PENGADUAN & KONTRAK PELANGGAN -->
<div class="modal fade" id="modalPopupKomplain" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Daftar Pengaduan & Kontrak Masuk
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="table-responsive bg-white rounded-3 p-2 shadow-sm">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-center small text-secondary">
                                <th>NO</th>
                                <th>WAKTU</th>
                                <th>PEMOHON</th>
                                <th>NO. LP</th>
                                <th>KELUHAN</th>
                                <th>KONTRAK</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q_popup_data = mysqli_query($conn, "SELECT pengaduan.*, pengajuan.no_lp, pelanggan.nama_lengkap, pelanggan.username 
                                                                 FROM pengaduan 
                                                                 JOIN pengajuan ON pengaduan.id_pengajuan = pengajuan.id 
                                                                 JOIN pelanggan ON pengaduan.id_pelanggan = pelanggan.id 
                                                                 WHERE pengaduan.status_baca != 'Selesai' OR pengaduan.status_baca IS NULL
                                                                 ORDER BY pengaduan.id DESC");
                            if ($q_popup_data && mysqli_num_rows($q_popup_data) > 0) {
                                $no_pop = 1;
                                while ($row_pop = mysqli_fetch_assoc($q_popup_data)) {
                            ?>
                            <tr>
                                <td class="fw-bold text-center"><?= $no_pop++; ?></td>
                                <td class="small text-center text-muted"><?= date('d M Y, H:i', strtotime($row_pop['tanggal_pengaduan'])); ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row_pop['nama_lengkap']); ?></strong><br>
                                    <small class="text-muted">@<?= htmlspecialchars($row_pop['username']); ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?= htmlspecialchars($row_pop['no_lp'] ?? '-'); ?></span>
                                </td>
                                <td style="max-width: 200px;">
                                    <p class="mb-0 small text-dark"><?= nl2br(htmlspecialchars($row_pop['isi_keluhan'])); ?></p>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($row_pop['file_pendukung'])) { ?>
                                        <a href="../assets/upload_komplain/<?= $row_pop['file_pendukung']; ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm" style="font-size: 11px;">
                                            <i class="fa-solid fa-file-pdf me-1"></i> Kontrak
                                        </a>
                                    <?php } else { ?>
                                        <span class="badge bg-light text-muted">Tidak ada</span>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <a href="proses_baca_pengaduan.php?id=<?= $row_pop['id']; ?>" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm" style="font-size: 11px;" title="Tandai Selesai">
                                        <i class="fa-solid fa-check me-1"></i> Selesai
                                    </a>
                                </td>
                            </tr>
                            <?php 
                                }
                            } else {
                            ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada pengaduan baru yang masuk.</td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL GANTI FOTO PROFIL ADMIN -->
<div class="modal fade" id="modalGantiFotoAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-camera me-2 text-teal"></i>Ganti Foto Profil Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="ganti_profile_admin.php" method="POST" enctype="multipart/form-data">
                <input type="file" id="inputFotoAdminKP" name="foto_admin" accept="image/*" class="d-none" onchange="previewImageAdminKP(event)" required>

                <div class="modal-body text-center py-4">
                    <div class="profile-avatar-wrapper mb-2" onclick="document.getElementById('inputFotoAdminKP').click();">
                        <?php if (!empty($foto_admin) && file_exists("../assets/upload/" . $foto_admin)) : ?>
                            <img id="avatarPreviewAdminKP" src="../assets/upload/<?= $foto_admin; ?>" alt="Foto Profil Admin" class="profile-avatar-img shadow-sm">
                        <?php else : ?>
                            <img id="avatarPreviewAdminKP" src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true" alt="Foto Profil Admin" class="profile-avatar-img shadow-sm">
                        <?php endif; ?>

                        <div class="camera-badge">
                            <i class="fa-solid fa-camera"></i>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Klik foto untuk mengganti</p>
                </div>

                <div class="modal-footer border-0 pt-0 justify-content-center pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white rounded-pill px-4" style="background:#0f766e;">Simpan Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Dataset Balai -->
<div class="modal fade" id="modalImportDataset" tabindex="-1" aria-labelledby="modalImportDatasetLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalImportDatasetLabel">
                    <i class="fa-solid fa-file-import text-teal me-2"></i>Import Dataset Manual Balai
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="proses_import_dataset.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body py-3">
                    <p class="text-muted small mb-3">
                        Gunakan fitur ini untuk memasukkan data log / pengujian manual dari Balai ke dalam sistem web. Format file harus berupa <strong>.CSV</strong> (Comma Delimited / Titik Koma).
                    </p>

                    <div class="alert alert-light border rounded-3 p-3 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-semibold text-dark"><i class="fa-solid fa-file-csv text-success me-1"></i> Format Template Dataset</span>
                            <a href="download_template_dataset.php" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1 small" style="font-size:12px;">
                                <i class="fa-solid fa-download me-1"></i> Unduh Template
                            </a>
                        </div>
                        <p class="text-secondary small mb-0" style="font-size: 11px;">
                            Jika data Anda masih di Microsoft Excel (.xlsx), cukup buka file Excel lalu pilih <strong>File &gt; Save As &gt; pilih CSV (Comma delimited) (*.csv)</strong>.
                        </p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Pilih File Dataset (.csv) <span class="text-danger">*</span></label>
                        <input type="file" name="file_dataset" class="form-control rounded-3" accept=".csv, text/csv" required>
                    </div>

                    <div class="bg-light rounded-3 p-2 small text-muted" style="font-size: 11px;">
                        <i class="fa-solid fa-circle-check text-success me-1"></i> Kolom yang otomatis dibaca:
                        <ul class="mb-0 ps-3 mt-1">
                            <li>Tanggal Pengajuan, Nama Pemohon, Instansi</li>
                            <li>No LP, Jenis Contoh/Sampel, Jumlah</li>
                            <li>Parameter Uji, Kondisi, Status, Total Biaya</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-teal rounded-pill px-4">
                        <i class="fa-solid fa-upload me-1"></i> Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mobile Navigation -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-teal" id="mobileNavLabel"><i class="fa-solid fa-flask-vial me-2"></i>BRMP LAB</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div class="nav flex-column gap-2">
            <a href="dashboard.php" class="nav-link text-dark rounded-3 p-3"><i class="fa-solid fa-gauge me-2 text-teal"></i>Dashboard</a>
            <a href="kelola_pengajuan.php" class="nav-link text-white rounded-3 p-3 bg-teal"><i class="fa-solid fa-file-signature me-2"></i>Kelola Pengajuan</a>
            <a href="data_pelanggan.php" class="nav-link text-dark rounded-3 p-3"><i class="fa-solid fa-users me-2 text-teal"></i>Data Pelanggan</a>
            <a href="laporan_uji.php" class="nav-link text-dark rounded-3 p-3"><i class="fa-solid fa-chart-line me-2 text-teal"></i>Laporan Uji</a>
            <a href="histori_pengaduan.php" class="nav-link text-dark rounded-3 p-3"><i class="fa-solid fa-clock-rotate-left me-2 text-teal"></i>Histori Pengaduan</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function previewImageAdminKP(event) {
        const reader = new FileReader();
        reader.onload = function(){
            const output = document.getElementById('avatarPreviewAdminKP');
            output.src = reader.result;
        };
        if (event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    }

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })

    // Search UX: clear button + submit on Enter
    const searchInput = document.getElementById('searchPengajuan');
    const clearSearch = document.getElementById('clearSearch');
    function syncSearchClear(){
        if (!searchInput || !clearSearch) return;
        clearSearch.classList.toggle('show', searchInput.value.trim().length > 0);
    }
    if (searchInput) {
        searchInput.addEventListener('input', syncSearchClear);
        searchInput.addEventListener('keydown', function(e){
            if (e.key === 'Escape') { searchInput.value=''; syncSearchClear(); searchInput.focus(); }
        });
        syncSearchClear();
    }
    if (clearSearch) {
        clearSearch.addEventListener('click', function(){
            searchInput.value='';
            syncSearchClear();
            searchInput.focus();
        });
    }

    // Keyboard shortcut: / focuses search, Esc closes modals
    document.addEventListener('keydown', function(e){
        if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            e.preventDefault();
            if (searchInput) searchInput.focus();
        }
    });

    // Prevent accidental double submit on status/billing forms
    document.querySelectorAll('form').forEach(function(form){
        form.addEventListener('submit', function(){
            const submit = form.querySelector('button[type="submit"]');
            if (!submit || form.classList.contains('search-box')) return;
            submit.disabled = true;
            const original = submit.innerHTML;
            submit.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Menyimpan...';
            setTimeout(function(){ submit.disabled=false; submit.innerHTML=original; }, 6000);
        });
    });
</script>
</body>
</html>