<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$admin_username = $_SESSION['username'];
$q_admin_info   = mysqli_query($conn, "SELECT * FROM admin WHERE username='$admin_username' LIMIT 1");
$admin_data     = mysqli_fetch_assoc($q_admin_info);
$nama_admin_tampil = !empty($admin_data['nama_lengkap']) ? $admin_data['nama_lengkap'] : ($admin_data['username'] ?? 'Admin');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Histori Pengaduan | BRMP Admin</title>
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
    </style>
</head>
<body>
<div class="d-flex wrapper-admin">
    <div class="sidebar d-flex flex-column justify-content-between">
        <div>
            <div class="brand text-white"><i class="fa-solid fa-flask-vial"></i> KRYPTON</div>
            <nav class="nav">
                <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                <a href="kelola_pengajuan.php" class="nav-link"><i class="fa-solid fa-file-signature"></i> Kelola Pengajuan</a>
                <a href="data_pelanggan.php" class="nav-link"><i class="fa-solid fa-users"></i> Data Pelanggan</a>
                <a href="laporan_uji.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Laporan Uji</a>
                <a href="histori_pengaduan.php" class="nav-link active"><i class="fa-solid fa-clock-rotate-left"></i> Histori Pengaduan</a>
            </nav>
        </div>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Histori Pengaduan & Keluhan Selesai</h3>
                <p class="text-secondary mb-0">Daftar keluhan dan kendala pelanggan yang telah ditangani dan diarsipkan.</p>
            </div>
        </div>

        <div class="card-custom">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-clipboard-check me-2 text-teal"></i>Arsip Pengaduan Selesai</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr class="text-center small text-secondary">
                            <th>NO</th>
                            <th>WAKTU MASUK</th>
                            <th>PEMOHON</th>
                            <th>NO. LP</th>
                            <th>KELUHAN</th>
                            <th>KONTRAK</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $q_histori_komplain = mysqli_query($conn, "SELECT pengaduan.*, pengajuan.no_lp, pelanggan.nama_lengkap, pelanggan.username 
                                                                     FROM pengaduan 
                                                                     JOIN pengajuan ON pengaduan.id_pengajuan = pengajuan.id 
                                                                     JOIN pelanggan ON pengaduan.id_pelanggan = pelanggan.id 
                                                                     WHERE pengaduan.status_baca = 'Selesai'
                                                                     ORDER BY pengaduan.id DESC");
                        if ($q_histori_komplain && mysqli_num_rows($q_histori_komplain) > 0) {
                            $no = 1;
                            while ($row_h = mysqli_fetch_assoc($q_histori_komplain)) {
                        ?>
                        <tr>
                            <td class="fw-bold text-center"><?= $no++; ?></td>
                            <td class="small text-center text-muted"><?= date('d M Y, H:i', strtotime($row_h['tanggal_pengaduan'])); ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row_h['nama_lengkap']); ?></strong><br>
                                <small class="text-muted">@<?= htmlspecialchars($row_h['username']); ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary"><?= htmlspecialchars($row_h['no_lp'] ?? '-'); ?></span>
                            </td>
                            <td style="max-width: 250px;">
                                <p class="mb-0 small text-dark"><?= nl2br(htmlspecialchars($row_h['isi_keluhan'])); ?></p>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($row_h['file_pendukung'])) { ?>
                                    <a href="../assets/upload_komplain/<?= $row_h['file_pendukung']; ?>" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-sm" style="font-size: 11px;">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Kontrak
                                    </a>
                                <?php } else { ?>
                                    <span class="badge bg-light text-muted">Tidak ada</span>
                                <?php } ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success rounded-pill px-3 py-1">Selesai</span>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada histori pengaduan yang diselesaikan.</td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>