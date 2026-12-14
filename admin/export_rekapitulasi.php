<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'semua';
$filter_bulan  = isset($_GET['bulan']) ? mysqli_real_escape_string($conn, $_GET['bulan']) : '';
$search        = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$sql = "SELECT pengajuan.*, pelanggan.nama_lengkap, pelanggan.instansi, pelanggan.no_hp 
        FROM pengajuan 
        LEFT JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id 
        WHERE 1=1";

if ($filter_status != 'semua') {
    if ($filter_status == 'ditinjau') {
        $sql .= " AND (pengajuan.status = 'Pengajuan Ditinjau' OR pengajuan.status IS NULL OR pengajuan.status = '')";
    } elseif ($filter_status == 'proses') {
        $sql .= " AND pengajuan.status IN ('Sampel Diterima', 'Contoh Diterima', 'Diproses', 'Preparasi', 'Analisis', 'Validasi')";
    } elseif ($filter_status == 'selesai') {
        $sql .= " AND pengajuan.status = 'Selesai'";
    } elseif ($filter_status == 'ditolak') {
        $sql .= " AND (pengajuan.status LIKE '%Ditolak%' OR pengajuan.status LIKE '%Dibatalkan%')";
    }
}

// Filter bulan jika dipilih
if (!empty($filter_bulan)) {
    $bln_num = (int)$filter_bulan;
    $sql .= " AND MONTH(pengajuan.tanggal_pengajuan) = '$bln_num'";
}

if (!empty($search)) {
    $sql .= " AND (pelanggan.nama_lengkap LIKE '%$search%' 
               OR pengajuan.nama_pemohon LIKE '%$search%'
               OR pengajuan.no_lp LIKE '%$search%' 
               OR pengajuan.jenis_contoh LIKE '%$search%' 
               OR pengajuan.jenis_pengujian LIKE '%$search%' 
               OR pengajuan.deskripsi LIKE '%$search%'
               OR pengajuan.tanggal_pengajuan LIKE '%$search%')";
}

$sql .= " ORDER BY pengajuan.id DESC";
$query = mysqli_query($conn, $sql);

error_reporting(0);
ini_set('display_errors', 0);

$nama_bulan_arr = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$bln_int = !empty($filter_bulan) ? (int)$filter_bulan : 0;
$label_bulan = ($bln_int >= 1 && $bln_int <= 12) ? "_" . $nama_bulan_arr[$bln_int] : "_Semua";

$filename = "Rekapitulasi_Pengajuan_BRMP" . $label_bulan . "_" . date('Y-m-d_H-i') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'No.', 
    'Tanggal Pengajuan', 
    'Pemohon', 
    'No. Penerima', 
    'Jenis Contoh', 
    'Parameter Uji', 
    'Status', 
    'Status Survei'
], ';');

$no = 1;
if ($query && mysqli_num_rows($query) > 0) {
    while ($row = mysqli_fetch_assoc($query)) {
        $tgl = !empty($row['tanggal_pengajuan']) ? date('d-m-Y', strtotime($row['tanggal_pengajuan'])) : '-';
        $pemohon = !empty($row['nama_pemohon']) ? $row['nama_pemohon'] : (!empty($row['nama_lengkap']) ? $row['nama_lengkap'] : '-');
        $status = isset($row['status']) && !empty($row['status']) ? $row['status'] : 'Pengajuan Ditinjau';
        $status_survei = isset($row['status_survei']) && !empty($row['status_survei']) ? $row['status_survei'] : 'Belum';

        fputcsv($output, [
            $no++,
            $tgl,
            $pemohon,
            isset($row['no_lp']) && !empty($row['no_lp']) ? $row['no_lp'] : '-',
            isset($row['jenis_contoh']) && !empty($row['jenis_contoh']) ? $row['jenis_contoh'] : '-',
            isset($row['jenis_pengujian']) && !empty($row['jenis_pengujian']) ? $row['jenis_pengujian'] : '-',
            $status,
            $status_survei
        ], ';');
    }
}

fclose($output);
exit;
?>