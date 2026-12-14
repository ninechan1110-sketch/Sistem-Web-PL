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

// Fitur Pencarian Pelanggan
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// --- LOGIKA PAGINATION ---
$limit = 10;
$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$offset = ($page - 1) * $limit;

$where = " WHERE 1=1";

if (!empty($search)) {
    $where .= " AND (nama_lengkap LIKE '%$search%' 
               OR email LIKE '%$search%' 
               OR no_hp LIKE '%$search%' 
               OR username LIKE '%$search%'
               OR instansi LIKE '%$search%')";
}

// Hitung total data
$sql_count = "SELECT COUNT(*) as total FROM pelanggan $where";
$query_count = mysqli_query($conn, $sql_count);
$total_data = mysqli_fetch_assoc($query_count)['total'];
$total_pages = ceil($total_data / $limit);

// Query dengan limit & offset
$sql = "SELECT * FROM pelanggan $where ORDER BY id DESC LIMIT $limit OFFSET $offset";
$query_pelanggan = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Pelanggan | BRMP Admin</title>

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
        .page-link { color: #0f766e; border-radius: 8px; margin: 0 3px; }
        .page-item.active .page-link { background-color: #0f766e; border-color: #0f766e; }
        .btn-admin-profile { display: inline-flex !important; align-items: center; gap: 8px; background-color: #ffffff !important; color: #1e293b !important; border-radius: 50px !important; padding: 6px 16px !important; }
        .profile-avatar-wrapper { position: relative; display: inline-block; cursor: pointer; width: 110px; height: 110px; margin: 0 auto; }
        .profile-avatar-img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; border: 3px solid #0f766e; }
        .camera-badge { position: absolute; bottom: 2px; right: 2px; background-color: #0f766e; color: #ffffff; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; font-size: 14px; }
        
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
                <a href="kelola_pengajuan.php" class="nav-link">
                    <i class="fa-solid fa-file-signature"></i> Kelola Pengajuan
                </a>
                <a href="data_pelanggan.php" class="nav-link active">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Data Pelanggan Terdaftar</h3>
                <p class="text-secondary mb-0">Kelola dan lihat informasi pengguna layanan laboratorium.</p>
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

                <!-- DROPDOWN PROFIL ADMIN -->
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

        <div class="card-custom">
            <!-- HEADER TABEL & SEARCH BAR -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <h5 class="fw-bold mb-0">Daftar Pengguna</h5>

                <form action="data_pelanggan.php" method="GET" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari" value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-sm btn-teal rounded-pill px-3"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>

            <!-- TABEL DATA PELANGGAN -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>Foto</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No. Telepon / HP</th>
                            <th>Total Pengajuan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($query_pelanggan) > 0) : 
                            $no = $offset + 1;
                            while ($row = mysqli_fetch_assoc($query_pelanggan)) : 
                                $id_pelanggan = $row['id'];
                                
                                $q_hitung = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan WHERE id_pelanggan = '$id_pelanggan'");
                                $total_pengajuan = mysqli_fetch_assoc($q_hitung)['total'];
                        ?>
                            <tr>
                                <td class="fw-bold text-secondary"><?= $no++; ?></td>
                                <td>
                                    <?php if (!empty($row['foto']) && file_exists("../assets/upload/" . $row['foto'])) : ?>
                                        <img src="../assets/upload/<?= $row['foto']; ?>" alt="Foto" class="rounded-circle shadow-sm" width="38" height="38" style="object-fit: cover;">
                                    <?php else : ?>
                                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($row['nama_lengkap'] ?? 'User'); ?>&background=0f766e&color=ffffff&bold=true" alt="Foto" class="rounded-circle shadow-sm" width="38" height="38" style="object-fit: cover;">
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></strong></td>
                                <td><?= htmlspecialchars($row['email'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></td>
                                <td>
                                    <span class="btn btn-sm btn-teal rounded-pill px-3 py-1 fw-semibold disabled opacity-100">
                                        <?= $total_pengajuan; ?> Pengajuan
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-info rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalDetailPelanggan<?= $row['id']; ?>">
                                        <i class="fa-solid fa-eye me-1"></i> Detail
                                    </button>
                                </td>
                            </tr>

                            <!-- MODAL POPUP DETAIL PELANGGAN -->
                            <div class="modal fade" id="modalDetailPelanggan<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content rounded-4 border-0">
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold">Detail Akun Pelanggan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-center py-4">
                                            <?php if (!empty($row['foto']) && file_exists("../assets/upload/" . $row['foto'])) : ?>
                                                <img src="../assets/upload/<?= $row['foto']; ?>" alt="Foto" class="rounded-circle shadow mb-3" width="90" height="90" style="object-fit: cover;">
                                            <?php else : ?>
                                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($row['nama_lengkap'] ?? 'User'); ?>&background=0f766e&color=ffffff&bold=true" alt="Foto" class="rounded-circle shadow mb-3" width="90" height="90" style="object-fit: cover;">
                                            <?php endif; ?>

                                            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></h5>
                                            <p class="text-muted small mb-3">@<?= htmlspecialchars($row['username'] ?? '-'); ?></p>

                                            <div class="text-start bg-light p-3 rounded-3 mb-3">
                                                <div class="row mb-2">
                                                    <div class="col-4 text-secondary small fw-semibold">Pekerjaan</div>
                                                    <div class="col-8 small fw-bold text-dark"><?= htmlspecialchars($row['pekerjaan'] ?? '-'); ?></div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-4 text-secondary small fw-semibold">Email</div>
                                                    <div class="col-8 small fw-bold text-dark"><?= htmlspecialchars($row['email'] ?? '-'); ?></div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-4 text-secondary small fw-semibold">No. HP / WA</div>
                                                    <div class="col-8 small fw-bold text-dark"><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-4 text-secondary small fw-semibold">Instansi</div>
                                                    <div class="col-8 small fw-bold text-dark"><?= htmlspecialchars($row['instansi'] ?? '-'); ?></div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-4 text-secondary small fw-semibold">Alamat</div>
                                                    <div class="col-8 small fw-bold text-dark"><?= htmlspecialchars($row['alamat'] ?? $row['alamat_instansi'] ?? '-'); ?></div>
                                                </div>
                                                <div class="row pt-2 mt-2 border-top">
                                                    <div class="col-4 text-secondary small fw-semibold">Bukti KTP</div>
                                                    <div class="col-8 small">
                                                        <?php if (!empty($row['foto_ktp']) && file_exists("../assets/upload_ktp/" . $row['foto_ktp'])) : 
                                                            $ext_ktp = strtolower(pathinfo($row['foto_ktp'], PATHINFO_EXTENSION));
                                                        ?>
                                                            <a href="../assets/upload_ktp/<?= htmlspecialchars($row['foto_ktp']); ?>" target="_blank" class="btn btn-sm btn-outline-teal rounded-pill px-3 py-1">
                                                                <i class="fa-solid <?= ($ext_ktp === 'pdf') ? 'fa-file-pdf text-danger' : 'fa-id-card text-teal'; ?> me-1"></i> Lihat Bukti KTP
                                                            </a>
                                                        <?php else : ?>
                                                            <span class="badge bg-secondary-subtle text-secondary border">Belum Unggah KTP</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <a href="kelola_pengajuan.php?search=<?= urlencode($row['nama_lengkap']); ?>" class="btn btn-teal rounded-pill w-100 py-2">
                                                <i class="fa-solid fa-list-check me-1"></i> Lihat Semua Riwayat Pengajuan
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        <?php 
                            endwhile; 
                        else : 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada data pelanggan terdaftar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <?php if ($total_pages > 1) : ?>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <small class="text-secondary">
                        Menampilkan <strong><?= $offset + 1; ?></strong> - <strong><?= min($offset + $limit, $total_data); ?></strong> dari <strong><?= $total_data; ?></strong> data
                    </small>

                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="data_pelanggan.php?search=<?= urlencode($search); ?>&page=<?= $page - 1; ?>"><i class="fa-solid fa-chevron-left"></i></a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                                <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                    <a class="page-link" href="data_pelanggan.php?search=<?= urlencode($search); ?>&page=<?= $i; ?>"><?= $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="data_pelanggan.php?search=<?= urlencode($search); ?>&page=<?= $page + 1; ?>"><i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>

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
                <input type="file" id="inputFotoAdminDP" name="foto_admin" accept="image/*" class="d-none" onchange="previewImageAdminDP(event)" required>

                <div class="modal-body text-center py-4">
                    <div class="profile-avatar-wrapper mb-2" onclick="document.getElementById('inputFotoAdminDP').click();">
                        <?php if (!empty($foto_admin) && file_exists("../assets/upload/" . $foto_admin)) : ?>
                            <img id="avatarPreviewAdminDP" src="../assets/upload/<?= $foto_admin; ?>" alt="Foto Profil Admin" class="profile-avatar-img shadow-sm">
                        <?php else : ?>
                            <img id="avatarPreviewAdminDP" src="https://ui-avatars.com/api/?name=<?= urlencode($nama_admin_tampil); ?>&background=0f766e&color=ffffff&bold=true" alt="Foto Profil Admin" class="profile-avatar-img shadow-sm">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function previewImageAdminDP(event) {
    const reader = new FileReader();
    reader.onload = function(){
        const output = document.getElementById('avatarPreviewAdminDP');
        output.src = reader.result;
    };
    if (event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
    }
}
</script>
</body>
</html>