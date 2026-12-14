<?php
session_start();
include "../config/koneksi.php";

// 1. Cek Sesi Login Pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

// 2. Ambil data pelanggan login
$q_pelanggan = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");
$user_data   = mysqli_fetch_assoc($q_pelanggan);
$id_pelanggan = $user_data['id'];

// 3. Tangkap ID Pengajuan dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id_pengajuan = mysqli_real_escape_string($conn, $_GET['id']);

// 4. Ambil Detail Pengajuan (Hanya milik pelanggan yang sedang login demi keamanan)
$query = mysqli_query($conn, "SELECT * FROM pengajuan WHERE id='$id_pengajuan' AND id_pelanggan='$id_pelanggan'");

if (mysqli_num_rows($query) === 0) {
    echo "<script>alert('Data pengajuan tidak ditemukan!'); window.location='dashboard.php';</script>";
    exit;
}

$detail = mysqli_fetch_assoc($query);

// Warna Badge Status
$status = htmlspecialchars($detail['status'] ?? 'Pengajuan Ditinjau');
$badge_color = 'bg-warning text-dark';
if ($status == 'Selesai') {
    $badge_color = 'bg-success text-white';
} elseif ($status == 'Contoh Diterima') {
    $badge_color = 'bg-info text-dark';
} elseif ($status == 'Pengajuan Ditolak') {
    $badge_color = 'bg-danger text-white';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Pengajuan | BRMP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f5f7fb; }
        .navbar-custom { background: #0f766e; padding: 15px 35px; }
        .navbar-brand { font-size: 28px; font-weight: 700; color: white !important; }
        .content { padding: 30px; }
        .card-custom {
            background: white; border: none; border-radius: 18px;
            padding: 30px; box-shadow: 0 8px 20px rgba(0,0,0,.08);
        }
        .btn-kembali {
            background: #64748b; color: white; border-radius: 50px; padding: 10px 25px;
        }
        .btn-kembali:hover { background: #475569; color: white; }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">BRMP</a>
    <div class="d-flex align-items-center gap-2 text-white fw-bold ms-auto">
        <span>Halo, <?= htmlspecialchars($user_data['nama_lengkap']); ?></span>
    </div>
  </div>
</nav>

<!-- CONTENT -->
<div class="content"> 
    <div class="container" style="max-width: 900px;">
        
        <!-- Tombol Kembali -->
        <div class="mb-4">
            <a href="dashboard.php" class="btn btn-kembali">
                <i class="fa-solid fa-arrow-left me-2"></i> Kembali ke Dashboard
            </a>
        </div>

        <div class="card-custom">
            <!-- Header Detail -->
            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-1" style="color: #0f766e;">Detail Pengajuan Pengujian</h4>
                    <small class="text-muted">Tanggal Pengajuan: <?= !empty($detail['tanggal_pengajuan']) ? date('d F Y', strtotime($detail['tanggal_pengajuan'])) : '-'; ?></small>
                </div>
                <div>
                    <span class="badge <?= $badge_color; ?> px-3 py-2 fs-6 rounded-pill">
                        <?= $status; ?>
                    </span>
                </div>
            </div>

            <!-- Jika Status DITOLAK: Tampilkan Box Alasan Penolakan -->
            <?php if ($status === 'Pengajuan Ditolak') : ?>
                <div class="alert alert-danger border-danger border-2 rounded-3 mb-4 p-3">
                    <!-- Informasi Billing & Pembayaran -->
            <h6 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Informasi Tagihan (Billing)</h6>
            
            <div class="p-3 bg-light rounded-3 border mb-4">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <small class="text-muted d-block">Batas Tenggat Pembayaran</small>
                        <strong class="text-dark">
                            <?= !empty($detail['tgl_tenggat_bill']) ? date('d F Y, H:i', strtotime($detail['tgl_tenggat_bill'])) : 'Belum diatur'; ?>
                        </strong>
                        <!-- Keterangan durasi 7 hari -->
                        <div class="text-muted small mt-1">
                            <i class="fa-solid fa-circle-info me-1"></i> Tagihan ini memiliki batas masa berlaku <strong>7 hari</strong> sejak pengajuan dibuat.
                        </div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <?php 
                        if (!empty($detail['tgl_tenggat_bill'])) {
                            $tgl_tenggat = $detail['tgl_tenggat_bill'];
                            $sekarang    = date('Y-m-d H:i:s');

                            if ($sekarang > $tgl_tenggat) {
                                echo '<span class="badge bg-danger px-3 py-2 fs-6 rounded-pill"><i class="fa-solid fa-triangle-exclamation me-1"></i> Billing Expired (Kedaluwarsa)</span>';
                            } else {
                                echo '<span class="badge bg-warning text-dark px-3 py-2 fs-6 rounded-pill"><i class="fa-solid fa-clock me-1"></i> Menunggu Pembayaran</span>';
                            }
                        } else {
                            echo '<span class="badge bg-secondary px-3 py-2 fs-6 rounded-pill">Belum ada tagihan</span>';
                        }
                        ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Informasi Pemohon & Instansi -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <small class="text-muted d-block mb-1">Nama Pemohon</small>
                        <strong class="text-dark fs-6"><?= htmlspecialchars(!empty($detail['nama_pemohon']) ? $detail['nama_pemohon'] : '-'); ?></strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <small class="text-muted d-block mb-1">Instansi / Perusahaan</small>
                        <strong class="text-dark fs-6"><?= htmlspecialchars(!empty($detail['nama_instansi']) ? $detail['nama_instansi'] : '-'); ?></strong>
                    </div>
                </div>
            </div>

            <!-- Informasi Billing & Pembayaran -->
            <h6 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Informasi Tagihan (Billing)</h6>
            
            <div class="p-3 bg-light rounded-3 border mb-4">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <small class="text-muted d-block">Batas Tenggat Pembayaran (7 Hari)</small>
                        <strong class="text-dark">
                            <?= !empty($detail['tgl_tenggat_bill']) ? date('d F Y, H:i', strtotime($detail['tgl_tenggat_bill'])) : 'Belum diatur'; ?>
                        </strong>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <?php 
                        if (!empty($detail['tgl_tenggat_bill'])) {
                            $tgl_tenggat = $detail['tgl_tenggat_bill'];
                            $sekarang    = date('Y-m-d H:i:s');

                            // Cek apakah sudah lewat dari tanggal tenggat
                            if ($sekarang > $tgl_tenggat) {
                                echo '<span class="badge bg-danger px-3 py-2 fs-6 rounded-pill"><i class="fa-solid fa-triangle-exclamation me-1"></i> Billing Expired (Kedaluwarsa)</span>';
                            } else {
                                echo '<span class="badge bg-warning text-dark px-3 py-2 fs-6 rounded-pill"><i class="fa-solid fa-clock me-1"></i> Menunggu Pembayaran</span>';
                            }
                        } else {
                            echo '<span class="badge bg-secondary px-3 py-2 fs-6 rounded-pill">Belum ada tagihan</span>';
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Informasi Sampel Pengujian -->
            <h6 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-vial me-2"></i> Rincian Contoh</h6>
            
            <table class="table table-bordered align-middle mb-4">
                <tbody>
                    <tr>
                        <th class="bg-light" style="width: 30%;">Nama Contoh</th>
                        <td><strong><?= htmlspecialchars($detail['nama_contoh']); ?></strong></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Jumlah Contoh</th>
                        <td><?= htmlspecialchars($detail['jumlah']); ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Jenis Pengujian</th>
                        <td><?= htmlspecialchars(!empty($detail['jenis_pengujian']) ? $detail['jenis_pengujian'] : $detail['jenis_sampel']); ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Deskripsi / Catatan</th>
                        <td><?= nl2br(htmlspecialchars(!empty($detail['deskripsi']) ? $detail['deskripsi'] : '-')); ?></td>
                    </tr>
                    <tr>
                        <th class="bg-light">Surat Permohonan</th>
                        <td>
                            <?php if (!empty($detail['surat_permohonan'])) : ?>
                                <a href="../assets/upload_surat/<?= $detail['surat_permohonan']; ?>" target="_blank" class="btn btn-sm btn-outline-danger fw-semibold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Lihat Dokumen Surat
                                </a>
                            <?php else : ?>
                                <span class="text-muted small">Tidak ada file diunggah</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>