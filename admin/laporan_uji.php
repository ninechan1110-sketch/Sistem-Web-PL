
<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$admin_username = $_SESSION['username'];

$q_admin_info = mysqli_query(
    $conn,
    "SELECT * FROM admin WHERE username='" .
    mysqli_real_escape_string($conn, $admin_username) .
    "' LIMIT 1"
);

$admin_data = mysqli_fetch_assoc($q_admin_info);

$nama_admin_tampil = !empty($admin_data['nama_lengkap'])
    ? $admin_data['nama_lengkap']
    : ($admin_data['username'] ?? 'Admin');

$foto_admin = $admin_data['foto'] ?? '';

/* =====================================================
   PROSES UPLOAD LHU
   VALIDASI PDF DAN UKURAN MAKSIMAL 5 MB
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_upload_lhu'])) {

    $id_pengajuan = (int)($_POST['id_pengajuan'] ?? 0);
    $uploadDir = "../assets/upload_lhu/";
    $maksUkuran = 5 * 1024 * 1024;

    if ($id_pengajuan <= 0) {
        header("Location: laporan_uji.php?pesan=gagal_id");
        exit;
    }

    if (!isset($_FILES['file_lhu'])) {
        header("Location: laporan_uji.php?pesan=gagal_file");
        exit;
    }

    $file = $_FILES['file_lhu'];

    if ($file['error'] !== UPLOAD_ERR_OK) {

        if (
            $file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            header("Location: laporan_uji.php?pesan=terlalu_besar");
        } else {
            header("Location: laporan_uji.php?pesan=gagal_file");
        }

        exit;
    }

    // Validasi ukuran maksimal 5 MB
    if ($file['size'] > $maksUkuran) {
        header("Location: laporan_uji.php?pesan=terlalu_besar");
        exit;
    }

    // Validasi ekstensi
    $fileExt = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if ($fileExt !== 'pdf') {
        header("Location: laporan_uji.php?pesan=bukan_pdf");
        exit;
    }

    // Validasi MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if ($mimeType !== 'application/pdf') {
        header("Location: laporan_uji.php?pesan=bukan_pdf");
        exit;
    }

    // Validasi header PDF
    $handle = fopen($file['tmp_name'], 'rb');
    $headerPDF = fread($handle, 5);
    fclose($handle);

    if ($headerPDF !== '%PDF-') {
        header("Location: laporan_uji.php?pesan=bukan_pdf");
        exit;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        header("Location: laporan_uji.php?pesan=gagal_file");
        exit;
    }

    // Pastikan folder upload tersedia
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            header("Location: laporan_uji.php?pesan=gagal_upload");
            exit;
        }
    }

    // Nama file unik
    $newFileName = "LHU_" . time() . "_" .
        bin2hex(random_bytes(5)) . ".pdf";

    $destination = $uploadDir . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        header("Location: laporan_uji.php?pesan=gagal_upload");
        exit;
    }

    mysqli_begin_transaction($conn);

    try {

        // Periksa pengajuan
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM pengajuan WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id_pengajuan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) === 0) {
            throw new Exception("Pengajuan tidak ditemukan.");
        }

        mysqli_stmt_close($stmt);

        // Update status dan file LHU
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengajuan
             SET status = 'Selesai', file_lhu = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $newFileName,
            $id_pengajuan
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal memperbarui pengajuan.");
        }

        mysqli_stmt_close($stmt);

        // Periksa histori status
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM histori_status
             WHERE id_pengajuan = ?
             AND status = 'Selesai'
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "i", $id_pengajuan);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $sudahAda = mysqli_num_rows($result) > 0;

        mysqli_stmt_close($stmt);

        // Tambahkan histori jika belum ada
        if (!$sudahAda) {

            $catatan = "Berkas Laporan Hasil Uji (LHU) resmi diunggah oleh Admin. Pengujian dinyatakan Selesai.";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO histori_status
                (id_pengajuan, status, catatan)
                VALUES (?, 'Selesai', ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "is",
                $id_pengajuan,
                $catatan
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal menyimpan histori.");
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($conn);

        header("Location: laporan_uji.php?pesan=sukses_upload");
        exit;

    } catch (Exception $e) {

        mysqli_rollback($conn);

        if (file_exists($destination)) {
            unlink($destination);
        }

        error_log("Upload LHU: " . $e->getMessage());

        header("Location: laporan_uji.php?pesan=gagal_upload");
        exit;
    }
}

/* =====================================================
   PENCARIAN DAN PAGINATION
===================================================== */

$search = isset($_GET['search'])
    ? mysqli_real_escape_string($conn, $_GET['search'])
    : '';

$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where = " WHERE
    pengajuan.no_lp IS NOT NULL
    AND pengajuan.no_lp != ''
    AND pengajuan.no_lp != '-'
    AND pengajuan.status NOT LIKE '%Ditolak%'";

if (!empty($search)) {
    $where .= " AND (
        pelanggan.nama_lengkap LIKE '%$search%'
        OR pengajuan.nama_pemohon LIKE '%$search%'
        OR pengajuan.jenis_contoh LIKE '%$search%'
        OR pengajuan.no_lp LIKE '%$search%'
    )";
}

$sql_count = "
    SELECT COUNT(*) AS total
    FROM pengajuan
    LEFT JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id
    $where
";

$query_count = mysqli_query($conn, $sql_count);
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

$sql = "
    SELECT pengajuan.*, pelanggan.nama_lengkap
    FROM pengajuan
    LEFT JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id
    $where
    ORDER BY pengajuan.id DESC
    LIMIT $limit OFFSET $offset
";

$query_laporan = mysqli_query($conn, $sql);

/* =====================================================
   NOTIFIKASI
===================================================== */

$pesan = $_GET['pesan'] ?? '';

$notifikasi = [
    'sukses_upload' => [
        'success',
        'File LHU berhasil diunggah! Status pengujian berubah menjadi Selesai.'
    ],
    'terlalu_besar' => [
        'danger',
        'Upload gagal! Ukuran file tidak boleh melebihi 5 MB.'
    ],
    'bukan_pdf' => [
        'danger',
        'Upload gagal! File harus benar-benar berformat PDF.'
    ],
    'gagal_file' => [
        'danger',
        'Upload gagal! File tidak ditemukan atau terjadi kesalahan.'
    ],
    'gagal_upload' => [
        'danger',
        'Upload gagal! Terjadi kesalahan saat menyimpan data.'
    ],
    'gagal_id' => [
        'danger',
        'Data pengajuan tidak valid.'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Uji | BRMP Admin</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background:
        radial-gradient(circle at 88% 8%, rgba(15,118,110,.10), transparent 26%),
        radial-gradient(circle at 12% 90%, rgba(20,184,166,.07), transparent 24%),
        #f5f7fb;
    min-height: 100vh;
    overflow-x: hidden;
}

.sidebar {
    width: 260px;
    background: linear-gradient(180deg,#0f766e 0%,#115e59 100%);
    color: white;
    padding: 25px 20px;
    flex-shrink: 0;
    min-height: 100vh;
    box-shadow: 8px 0 30px rgba(15,118,110,.10);
    position: relative;
}

.sidebar .brand {
    font-size: 22px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 35px;
}

.sidebar .nav-link {
    color: rgba(255,255,255,.8)!important;
    font-weight: 500;
    padding: 12px 18px;
    border-radius: 12px;
    margin-bottom: 8px;
    transition: .3s;
    display: flex;
    align-items: center;
    gap: 12px;
}

.sidebar .nav-link:hover,
.sidebar .nav-link.active {
    background: rgba(255,255,255,.15);
    color: white!important;
    font-weight: 600;
}

.main-content {
    flex-grow: 1;
    padding: 32px 34px;
    overflow-y: auto;
    width: 100%;
}

.card-custom {
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid rgba(15,118,110,.08);
    border-radius: 18px;
    padding: 25px;
    box-shadow: 0 14px 35px rgba(15,23,42,.07);
}

.card-custom::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg,#0f766e,#2dd4bf,#0f766e);
}

.btn-teal {
    background: #0f766e;
    color: white;
}

.btn-teal:hover {
    background: #115e59;
    color: white;
}

.text-teal {
    color: #0f766e!important;
}

.btn-admin-profile {
    display: inline-flex!important;
    align-items: center;
    gap: 8px;
    background: white!important;
    color: #1e293b!important;
    border-radius: 50px!important;
    padding: 6px 16px!important;
}

.profile-avatar-wrapper {
    position: relative;
    display: inline-block;
    cursor: pointer;
    width: 110px;
    height: 110px;
    margin: 0 auto;
}

.profile-avatar-img {
    width: 110px;
    height: 110px;
    object-fit: cover;
    border-radius: 50%;
    border: 3px solid #0f766e;
}

.camera-badge {
    position: absolute;
    bottom: 2px;
    right: 2px;
    background: #0f766e;
    color: white;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid white;
}

.page-heading::before {
    content: "✦";
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    margin-right: 9px;
    border-radius: 9px;
    background: rgba(15,118,110,.10);
    color: #0f766e;
}

.page-heading h3 {
    display: inline;
}

.report-toolbar {
    padding: 15px 16px;
    border-radius: 14px;
    background: linear-gradient(135deg,#f0fdfa,#fff);
    border: 1px solid rgba(15,118,110,.10);
}

.report-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-title-icon {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    background: rgba(15,118,110,.10);
    color: #0f766e;
}

.search-box {
    min-width: 280px;
}

.search-box .form-control {
    border: 1px solid #dbe5e4;
    background: white;
}

.report-table {
    border-collapse: separate;
    border-spacing: 0 7px;
    margin-top: -7px;
    margin-bottom: -7px;
}

.report-table thead th {
    background: #f0fdfa;
    color: #47615f;
    border: 0;
    padding: 13px 12px;
    font-size: 11px;
    white-space: nowrap;
}

.report-table tbody tr {
    background: white;
    box-shadow: 0 3px 12px rgba(15,23,42,.035);
}

.report-table tbody td {
    border-top: 1px solid #edf2f2;
    border-bottom: 1px solid #edf2f2;
    padding: 13px 12px;
}

.report-table tbody td:first-child {
    border-left: 1px solid #edf2f2;
    border-radius: 11px 0 0 11px;
}

.report-table tbody td:last-child {
    border-right: 1px solid #edf2f2;
    border-radius: 0 10px 10px 0;
}

.lp-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 12px;
    padding: 6px 9px;
    font-weight: 600;
}

.parameter-cell {
    min-width: 220px;
    max-width: 330px;
}

.parameter-list {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    max-height: 70px;
    overflow-y: auto;
}

.parameter-chip {
    display: inline-flex;
    align-items: center;
    max-width: 100%;
    padding: 5px 8px;
    border-radius: 8px;
    background: #f0fdfa;
    color: #0f766e;
    border: 1px solid #bde7e2;
    font-size: 10.5px;
    font-weight: 600;
}

.parameter-more {
    background: #0f766e!important;
    color: white!important;
    border-color: #0f766e!important;
}

.upload-btn,
.pdf-btn {
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.history-box {
    background: linear-gradient(135deg,#f8fffe,#f8fafc)!important;
    border-color: #dcebea!important;
}

.pagination .page-link {
    color: #0f766e;
    border-radius: 8px;
    margin: 0 3px;
}

.pagination .active .page-link {
    background: #0f766e;
    border-color: #0f766e;
    color: white;
}

.empty-report {
    padding: 55px 20px!important;
}

.empty-report i {
    font-size: 22px;
    color: #0f766e;
    margin-bottom: 10px;
}

.upload-modal .modal-header {
    padding: 22px 24px 12px;
}

.upload-modal .modal-body {
    padding: 18px 24px;
}

.complaint-modal .modal-header {
    background: linear-gradient(135deg,#dc2626,#ef4444);
}

@media(max-width:991.98px) {
    .wrapper-admin {
        flex-direction: column!important;
    }

    .sidebar {
        width: 100%!important;
        min-height: auto!important;
        padding: 15px 20px!important;
    }

    .sidebar .brand {
        margin-bottom: 0!important;
    }

    .sidebar .nav {
        flex-direction: row!important;
        flex-wrap: wrap!important;
        gap: 5px;
        margin-top: 15px;
    }

    .sidebar .nav-link {
        padding: 8px 12px!important;
        font-size: 13px!important;
        margin-bottom: 0!important;
    }

    .main-content {
        padding: 20px 12px!important;
    }

    .card-custom {
        padding: 15px!important;
    }

    .search-box {
        min-width: 0;
        width: 100%;
        max-width: none!important;
    }

    .report-toolbar {
        gap: 14px;
        flex-wrap: wrap;
    }

    .table th,
    .table td {
        white-space: nowrap;
        font-size: 13px;
    }
}
</style>
</head>

<body>

<div class="d-flex wrapper-admin">

<!-- SIDEBAR -->
<div class="sidebar d-flex flex-column justify-content-between">
    <div>
        <div class="brand text-white">
            <i class="fa-solid fa-flask-vial"></i> KRYPTON
        </div>

        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="kelola_pengajuan.php" class="nav-link">
                <i class="fa-solid fa-file-signature"></i> Kelola Pengajuan
            </a>
            <a href="data_pelanggan.php" class="nav-link">
                <i class="fa-solid fa-users"></i> Data Pelanggan
            </a>
            <a href="laporan_uji.php" class="nav-link active">
                <i class="fa-solid fa-chart-line"></i> Laporan Uji
            </a>
            <a href="histori_pengaduan.php" class="nav-link">
                <i class="fa-solid fa-clock-rotate-left"></i> Histori Pengaduan
            </a>
        </nav>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4 page-heading">
        <div>
            <h3 class="fw-bold text-dark mb-1">Kelola Laporan Hasil Uji (LHU)</h3>
        </div>

        <div class="d-flex align-items-center">

            <?php
            $q_notif_komplain = mysqli_query(
                $conn,
                "SELECT COUNT(*) AS total FROM pengaduan
                 WHERE status_baca != 'Selesai'
                 OR status_baca IS NULL"
            );

            $jml_komplain = mysqli_fetch_assoc($q_notif_komplain)['total'];
            ?>

            <button type="button"
                class="btn bg-white shadow-sm border-0 rounded-circle position-relative me-3"
                style="width:42px;height:42px"
                data-bs-toggle="modal"
                data-bs-target="#modalPopupKomplain">

                <i class="fa-solid fa-bell fs-5 text-secondary"></i>

                <?php if ($jml_komplain > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?= $jml_komplain; ?>
                    </span>
                <?php endif; ?>
            </button>

            <div class="dropdown d-none d-lg-block">
                <button class="btn btn-white bg-white rounded-pill px-3 py-2 shadow-sm border-0 btn-admin-profile"
                    type="button" data-bs-toggle="dropdown">

                    <?php if (!empty($foto_admin) && file_exists("../assets/upload/".$foto_admin)): ?>
                        <img src="../assets/upload/<?= htmlspecialchars($foto_admin); ?>"
                            class="rounded-circle border"
                            width="32" height="32" style="object-fit:cover">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true"
                            class="rounded-circle" width="32" height="32">
                    <?php endif; ?>

                    <span class="fw-semibold text-dark small">
                        <?= htmlspecialchars($nama_admin_tampil); ?>
                    </span>

                    <i class="fa-solid fa-caret-down text-secondary small"></i>
                </button>

                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm rounded-3 mt-2">
                    <li>
                        <a class="dropdown-item py-2" href="#"
                            data-bs-toggle="modal"
                            data-bs-target="#modalGantiFotoAdmin">
                            <i class="fa-solid fa-camera text-teal me-2"></i>
                            Ganti Foto Profil
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger py-2" href="../auth/logout.php">
                            <i class="fa-solid fa-right-from-bracket me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($notifikasi[$pesan])): ?>
        <div class="alert alert-<?= $notifikasi[$pesan][0]; ?> alert-dismissible fade show rounded-3">
            <i class="fa-solid fa-circle-info me-2"></i>
            <?= htmlspecialchars($notifikasi[$pesan][1]); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card-custom">

        <!-- PENCARIAN -->
        <div class="d-flex justify-content-between align-items-center mb-4 report-toolbar">
            <div class="report-title">
                <span class="report-title-icon">
                    <i class="fa-solid fa-file-circle-check"></i>
                </span>
                <h5 class="fw-bold m-0">Daftar Pengujian Ber-LP</h5>
            </div>

            <form action="laporan_uji.php" method="GET"
                class="d-flex gap-2 search-box" style="max-width:300px">

                <input type="text" name="search"
                    class="form-control form-control-sm rounded-pill px-3"
                    placeholder="Cari..."
                    value="<?= htmlspecialchars($search); ?>">

                <button type="submit" class="btn btn-sm btn-teal rounded-pill px-3">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <!-- TABEL -->
        <div class="table-responsive">
            <table class="table table-hover align-middle report-table">

                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NO. PENERIMA</th>
                        <th>PEMOHON</th>
                        <th>JENIS CONTOH</th>
                        <th style="min-width:220px">PARAMETER UJI</th>
                        <th>BERKAS PDF (LHU)</th>
                        <th class="text-center">AKSI</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($query_laporan && mysqli_num_rows($query_laporan) > 0): ?>

                    <?php
                    $no = $offset + 1;

                    while ($row = mysqli_fetch_assoc($query_laporan)):

                        $nama_pemohon = !empty($row['nama_pemohon'])
                            ? $row['nama_pemohon']
                            : $row['nama_lengkap'];

                        $jenis_contoh = !empty($row['jenis_contoh'])
                            ? $row['jenis_contoh']
                            : '-';

                        $raw_params = !empty($row['jenis_pengujian'])
                            ? explode(',', $row['jenis_pengujian'])
                            : [];

                        $param_count = count($raw_params);
                    ?>

                    <tr>
                        <td class="fw-bold text-secondary"><?= $no++; ?></td>

                        <td>
                            <span class="lp-badge">
                                <i class="fa-solid fa-hashtag"></i>
                                <?= htmlspecialchars($row['no_lp'] ?? '-'); ?>
                            </span>
                        </td>

                        <td><strong><?= htmlspecialchars($nama_pemohon); ?></strong></td>

                        <td><?= htmlspecialchars($jenis_contoh); ?></td>

                        <td class="parameter-cell">
                            <?php if ($param_count > 0): ?>
                                <div class="parameter-list">
                                    <?php
                                    $show_limit = 3;

                                    for ($i=0; $i<min($param_count,$show_limit); $i++):
                                        $p_name = trim($raw_params[$i]);
                                    ?>
                                        <span class="parameter-chip">
                                            <i class="fa-solid fa-vial me-1"></i>
                                            <?= htmlspecialchars($p_name); ?>
                                        </span>
                                    <?php endfor; ?>

                                    <?php if ($param_count > $show_limit): ?>
                                        <span class="parameter-chip parameter-more"
                                            data-bs-toggle="tooltip"
                                            title="<?= htmlspecialchars(implode(', ', array_map('trim',$raw_params))); ?>">
                                            +<?= $param_count-$show_limit; ?> parameter lagi
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if (!empty($row['file_lhu']) &&
                                file_exists("../assets/upload_lhu/".$row['file_lhu'])): ?>

                                <a href="../assets/upload_lhu/<?= rawurlencode($row['file_lhu']); ?>"
                                    target="_blank"
                                    class="btn btn-sm btn-outline-success rounded-pill px-3 pdf-btn">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Lihat PDF
                                </a>

                            <?php else: ?>

                                <span class="badge bg-warning text-dark">
                                    <i class="fa-solid fa-clock me-1"></i>
                                    Belum Upload
                                </span>

                            <?php endif; ?>
                        </td>

                        <td class="text-center">
                            <button class="btn btn-sm btn-teal rounded-pill px-3 upload-btn"
                                data-bs-toggle="modal"
                                data-bs-target="#modalUpload<?= $row['id']; ?>">

                                <i class="fa-solid fa-cloud-arrow-up me-1"></i>
                                Upload / Ganti LHU
                            </button>
                        </td>
                    </tr>

                    <!-- MODAL UPLOAD -->
                    <div class="modal fade" id="modalUpload<?= $row['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 upload-modal">

                                <div class="modal-header border-0">
                                    <h5 class="modal-title fw-bold">
                                        <i class="fa-solid fa-file-pdf text-teal me-2"></i>
                                        Upload Berkas LHU (PDF)
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <form action="laporan_uji.php"
                                    method="POST"
                                    enctype="multipart/form-data">

                                    <div class="modal-body">

                                        <input type="hidden" name="proses_upload_lhu" value="1">
                                        <input type="hidden" name="id_pengajuan" value="<?= (int)$row['id']; ?>">

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Nomor Penerima</label>
                                            <input type="text" class="form-control bg-light"
                                                value="<?= htmlspecialchars($row['no_lp'] ?? '-'); ?>" readonly>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Nama Pemohon</label>
                                            <input type="text" class="form-control bg-light"
                                                value="<?= htmlspecialchars($nama_pemohon); ?>" readonly>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Jenis Contoh Uji</label>
                                            <input type="text" class="form-control bg-light"
                                                value="<?= htmlspecialchars($jenis_contoh); ?>" readonly>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Pilih File PDF LHU</label>

                                            <input type="file"
                                                name="file_lhu"
                                                class="form-control"
                                                accept=".pdf,application/pdf"
                                                required>

                                            <small class="text-muted">
                                                Format wajib <strong>PDF</strong>.
                                                Maksimal <strong>5 MB</strong>.
                                            </small>
                                        </div>

                                        <?php
                                        $q_histori_admin = mysqli_query(
                                            $conn,
                                            "SELECT MIN(id) AS id, status,
                                            MIN(created_at) AS created_at
                                            FROM histori_status
                                            WHERE id_pengajuan = '".$row['id']."'
                                            GROUP BY status
                                            ORDER BY MIN(id) ASC"
                                        );

                                        if ($q_histori_admin && mysqli_num_rows($q_histori_admin)>0):
                                        ?>

                                        <div class="mt-3 p-3 bg-light rounded-3 border history-box">
                                            <h6 class="fw-bold text-dark small mb-2">
                                                <i class="fa-solid fa-clock-rotate-left me-1 text-teal"></i>
                                                Riwayat Status Saat Ini:
                                            </h6>

                                            <ul class="list-unstyled mb-0 ms-1 border-start border-2 ps-2">
                                                <?php while ($h_adm=mysqli_fetch_assoc($q_histori_admin)): ?>
                                                    <li class="mb-2">
                                                        <strong class="small">
                                                            <?= htmlspecialchars($h_adm['status']); ?>
                                                        </strong>
                                                        <small class="text-muted d-block" style="font-size:10px">
                                                            <?= date('d/m/Y H:i',strtotime($h_adm['created_at'])); ?> WIB
                                                        </small>
                                                    </li>
                                                <?php endwhile; ?>
                                            </ul>
                                        </div>

                                        <?php endif; ?>

                                    </div>

                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-light rounded-pill"
                                            data-bs-dismiss="modal">
                                            Batal
                                        </button>

                                        <button type="submit" class="btn btn-teal rounded-pill px-4">
                                            Simpan Berkas & Selesaikan
                                        </button>
                                    </div>

                                </form>
                            </div>
                        </div>
                    </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center empty-report text-muted">
                            <i class="fa-solid fa-flask-vial"></i>
                            <br>Belum ada sampel ber-LP.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1): ?>

        <div class="d-flex justify-content-between align-items-center mt-4">

            <small class="text-secondary">
                Menampilkan <strong><?= $offset+1; ?></strong> -
                <strong><?= min($offset+$limit,$total_data); ?></strong>
                dari <strong><?= $total_data; ?></strong> data
            </small>

            <nav>
                <ul class="pagination pagination-sm mb-0">

                    <li class="page-item <?= $page<=1?'disabled':''; ?>">
                        <a class="page-link"
                            href="laporan_uji.php?search=<?= urlencode($search); ?>&page=<?= $page-1; ?>">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    </li>

                    <?php for ($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?= $page==$i?'active':''; ?>">
                            <a class="page-link"
                                href="laporan_uji.php?search=<?= urlencode($search); ?>&page=<?= $i; ?>">
                                <?= $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?= $page>=$total_pages?'disabled':''; ?>">
                        <a class="page-link"
                            href="laporan_uji.php?search=<?= urlencode($search); ?>&page=<?= $page+1; ?>">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </li>

                </ul>
            </nav>
        </div>

        <?php endif; ?>

    </div>
</div>
</div>

<!-- MODAL PENGADUAN -->
<div class="modal fade" id="modalPopupKomplain" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg complaint-modal">

            <div class="modal-header text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    Daftar Pengaduan & Kontrak Masuk
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4 bg-light">
                <div class="table-responsive bg-white rounded-3 p-2 shadow-sm">
                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr class="text-center small">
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
                        $q_popup_data = mysqli_query(
                            $conn,
                            "SELECT pengaduan.*, pengajuan.no_lp,
                            pelanggan.nama_lengkap, pelanggan.username
                            FROM pengaduan
                            JOIN pengajuan ON pengaduan.id_pengajuan = pengajuan.id
                            JOIN pelanggan ON pengaduan.id_pelanggan = pelanggan.id
                            WHERE pengaduan.status_baca != 'Selesai'
                            OR pengaduan.status_baca IS NULL
                            ORDER BY pengaduan.id DESC"
                        );

                        if ($q_popup_data && mysqli_num_rows($q_popup_data)>0):
                            $no_pop=1;

                            while ($row_pop=mysqli_fetch_assoc($q_popup_data)):
                        ?>

                        <tr>
                            <td class="fw-bold text-center"><?= $no_pop++; ?></td>

                            <td class="small text-center text-muted">
                                <?= date('d M Y, H:i',strtotime($row_pop['tanggal_pengaduan'])); ?>
                            </td>

                            <td>
                                <strong><?= htmlspecialchars($row_pop['nama_lengkap']); ?></strong>
                                <br>
                                <small class="text-muted">
                                    @<?= htmlspecialchars($row_pop['username']); ?>
                                </small>
                            </td>

                            <td class="text-center">
                                <span class="badge bg-secondary">
                                    <?= htmlspecialchars($row_pop['no_lp'] ?? '-'); ?>
                                </span>
                            </td>

                            <td style="max-width:200px">
                                <p class="mb-0 small">
                                    <?= nl2br(htmlspecialchars($row_pop['isi_keluhan'])); ?>
                                </p>
                            </td>

                            <td class="text-center">
                                <?php if (!empty($row_pop['file_pendukung'])): ?>
                                    <a href="../assets/upload_komplain/<?= rawurlencode($row_pop['file_pendukung']); ?>"
                                        target="_blank"
                                        class="btn btn-sm btn-outline-danger rounded-pill">
                                        <i class="fa-solid fa-file-pdf"></i> Kontrak
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted">Tidak ada</span>
                                <?php endif; ?>
                            </td>

                            <td class="text-center">
                                <a href="proses_baca_pengaduan.php?id=<?= (int)$row_pop['id']; ?>"
                                    class="btn btn-sm btn-success rounded-pill">
                                    <i class="fa-solid fa-check"></i> Selesai
                                </a>
                            </td>
                        </tr>

                        <?php
                            endwhile;
                        else:
                        ?>

                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Belum ada pengaduan baru yang masuk.
                            </td>
                        </tr>

                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4"
                    data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>

        </div>
    </div>
</div>

<!-- MODAL GANTI FOTO ADMIN -->
<div class="modal fade" id="modalGantiFotoAdmin" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">

            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-camera me-2 text-teal"></i>
                    Ganti Foto Profil Admin
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form action="ganti_profile_admin.php" method="POST" enctype="multipart/form-data">

                <input type="file" id="inputFotoAdminLU"
                    name="foto_admin"
                    accept="image/*"
                    class="d-none"
                    onchange="previewImageAdminLU(event)"
                    required>

                <div class="modal-body text-center py-4">

                    <div class="profile-avatar-wrapper mb-2"
                        onclick="document.getElementById('inputFotoAdminLU').click()">

                        <?php if (!empty($foto_admin) && file_exists("../assets/upload/".$foto_admin)): ?>

                            <img id="avatarPreviewAdminLU"
                                src="../assets/upload/<?= htmlspecialchars($foto_admin); ?>"
                                class="profile-avatar-img shadow-sm">

                        <?php else: ?>

                            <img id="avatarPreviewAdminLU"
                                src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true"
                                class="profile-avatar-img shadow-sm">

                        <?php endif; ?>

                        <div class="camera-badge">
                            <i class="fa-solid fa-camera"></i>
                        </div>
                    </div>

                    <p class="text-muted small mt-2 mb-0">
                        Klik foto untuk mengganti
                    </p>
                </div>

                <div class="modal-footer border-0 justify-content-center pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn text-white rounded-pill px-4"
                        style="background:#0f766e">
                        Simpan Foto
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function previewImageAdminLU(event) {
    const reader = new FileReader();

    reader.onload = function() {
        document.getElementById('avatarPreviewAdminLU').src = reader.result;
    };

    if (event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
    }
}

const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');

tooltipTriggerList.forEach(function(element) {
    new bootstrap.Tooltip(element);
});
</script>

</body>
</html>
