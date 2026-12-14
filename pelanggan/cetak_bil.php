<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$id_pengajuan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$query = mysqli_query($conn, "SELECT * FROM pengajuan WHERE id = '$id_pengajuan'");
$data  = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data pengajuan tidak ditemukan.";
    exit;
}

$tgl_pengajuan = date('d F Y', strtotime($data['tanggal_pengajuan']));
$tenggat_bill  = !empty($data['tgl_tenggat_bill']) ? date('d F Y H:i', strtotime($data['tgl_tenggat_bill'])) : date('d F Y H:i', strtotime($data['tanggal_pengajuan'] . ' +7 days'));
$is_expired   = strtotime(date('Y-m-d H:i:s')) > strtotime($tenggat_bill);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice Bill Tagihan #<?= $data['id']; ?> - BRMP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; padding: 30px 0; }
        .invoice-card { background: #fff; border-radius: 16px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,.08); max-width: 800px; margin: auto; }
        .bill-header { border-bottom: 2px solid #0f766e; padding-bottom: 20px; margin-bottom: 25px; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .invoice-card { box-shadow: none; border: none; padding: 20px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="invoice-card">
        <div class="d-flex justify-content-between align-items-center bill-header">
            <div>
                <h3 class="fw-bold text-success mb-1"><i class="fa-solid fa-flask-vial me-2"></i>BRMP LAB SYSTEM</h3>
                <p class="text-secondary small mb-0">Layanan Pengujian & Penilaian Kesesuaian Laboratorium</p>
            </div>
            <div class="text-end">
                <h5 class="fw-bold mb-0">INVOICE TAGIHAN</h5>
                <small class="text-muted">No. Order: #INV-<?= str_pad($data['id'], 5, '0', STR_PAD_LEFT); ?></small>
            </div>
        </div>

        <?php if ($is_expired && $data['status_pembayaran'] != 'Lunas') : ?>
            <div class="alert alert-danger rounded-3 mb-4">
                <i class="fa-solid fa-triangle-exclamation me-2"></i><strong>Masa Berlaku Bill Habis!</strong> Bill ini telah melewati tenggat 7 hari. Silakan hubungi admin untuk menerbitkan bill penyesuaian baru.
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-6">
                <small class="text-muted d-block">Ditujukan Kepada:</small>
                <strong class="fs-6"><?= htmlspecialchars($data['nama_pemohon']); ?></strong><br>
                <span class="small text-secondary"><?= htmlspecialchars($data['nama_instansi'] ?? '-'); ?></span><br>
                <span class="small text-secondary"><?= htmlspecialchars($data['email_form'] ?? '-'); ?></span>
            </div>
            <div class="col-6 text-end">
                <small class="text-muted d-block">Tanggal Pengajuan:</small>
                <strong><?= $tgl_pengajuan; ?></strong><br>
                <small class="text-danger d-block mt-2">Batas Tenggat Bayar (7 Hari):</small>
                <strong class="text-danger"><?= $tenggat_bill; ?> WIB</strong>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Rincian Sampel & Parameter Uji</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($data['nama_contoh']); ?></strong>
                            <div class="small text-muted mt-1">Parameter: <?= htmlspecialchars($data['jenis_pengujian']); ?></div>
                        </td>
                        <td class="text-center"><?= $data['jumlah']; ?> Sampel</td>
                        <td class="text-end fw-bold">Rp <?= number_format($data['total_biaya'], 0, ',', '.'); ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" class="text-end fs-5">TOTAL HARGA:</th>
                        <th class="text-end fs-5 text-teal">Rp <?= number_format($data['total_biaya'], 0, ',', '.'); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="bg-light p-3 rounded-3 border mb-4">
            <h6 class="fw-bold mb-2"><i class="fa-solid fa-building-columns me-2"></i>Informasi Rekening Pembayaran:</h6>
            <div class="row small">
                <div class="col-md-6">
                    <strong>Bank Mandiri:</strong> 133-00-1234567-8<br>
                    <strong>Atas Nama:</strong> BRMP Laboratorium Pengujian
                </div>
                <div class="col-md-6">
                    <small class="text-muted">*Dasar Tarif: PP No. 28 Tahun 2023</small>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center no-print">
            <button onclick="window.history.back()" class="btn btn-secondary rounded-pill px-4"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</button>
            <button onclick="window.print()" class="btn btn-primary rounded-pill px-4"><i class="fa-solid fa-print me-1"></i> Cetak / Save PDF</button>
        </div>
    </div>
</div>

</body>
</html>