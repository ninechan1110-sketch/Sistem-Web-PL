<?php
session_start();
include "../config/koneksi.php";

// Cek Login Admin (sesuaikan dengan session login admin kamu)
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') { // Ubah session role jika beda
    // header("Location: ../login.php");
    // exit;
}

// Ambil data pengaduan digabung dengan data pengajuan dan pelanggan
$query = mysqli_query($conn, "SELECT pengaduan.*, pengajuan.no_lp, pengajuan.jenis_contoh, pelanggan.nama_lengkap, pelanggan.username 
                              FROM pengaduan 
                              JOIN pengajuan ON pengaduan.id_pengajuan = pengajuan.id 
                              JOIN pelanggan ON pengaduan.id_pelanggan = pelanggan.id 
                              ORDER BY pengaduan.id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pengaduan & Komplain | Admin BRMP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: #f5f7fb; font-family: 'Poppins', sans-serif; }
        .card { border: none; border-radius: 18px; box-shadow: 0 8px 20px rgba(0,0,0,.08); }
        .table td, .table th { font-size: 14px; padding: 14px 10px; vertical-align: middle; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Kelola Pengaduan & Komplain</h3>
            <p class="text-muted small mb-0">Daftar komplain hasil uji lab dan dokumen kontrak/pendukung yang dikirimkan oleh pelanggan.</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary rounded-pill px-4">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr class="text-center">
                        <th style="width: 50px;">NO</th>
                        <th>Tanggal Komplain</th>
                        <th>Pemohon</th>
                        <th>No. LP / Sampel</th>
                        <th class="text-start">Isi Keluhan</th>
                        <th class="text-center">Dokumen Kontrak</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($query && mysqli_num_rows($query) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($query)) {
                            $tgl = date('d M Y, H:i', strtotime($row['tanggal_pengaduan']));
                    ?>
                    <tr>
                        <td class="fw-bold text-center"><?= $no++; ?></td>
                        <td class="text-center small"><?= $tgl; ?> WIB</td>
                        <td>
                            <strong><?= htmlspecialchars($row['nama_lengkap']); ?></strong><br>
                            <small class="text-muted">@<?= htmlspecialchars($row['username']); ?></small>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-secondary mb-1"><?= htmlspecialchars($row['no_lp'] ?? 'Belum ada LP'); ?></span><br>
                            <small class="fw-semibold text-dark"><?= htmlspecialchars($row['jenis_contoh']); ?></small>
                        </td>
                        <td class="text-start" style="max-width: 300px;">
                            <p class="mb-0 small text-dark"><?= nl2br(htmlspecialchars($row['isi_keluhan'])); ?></p>
                        </td>
                        <td class="text-center">
                            <?php if (!empty($row['file_pendukung'])) { ?>
                                <a href="../assets/upload_komplain/<?= $row['file_pendukung']; ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm">
                                    <i class="fa-solid fa-file-arrow-down me-1"></i> Lihat Dokumen
                                </a>
                            <?php } else { ?>
                                <span class="badge bg-light text-muted">Tidak ada file</span>
                            <?php } ?>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTanggapi<?= $row['id']; ?>">
                                <i class="fa-solid fa-reply me-1"></i> Tanggapi
                            </button>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                    ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pengaduan atau komplain dari pelanggan.</td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>