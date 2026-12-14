<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$filename = "Template_Dataset_Pengajuan_BRMP.csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
// UTF-8 BOM for Microsoft Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Kolom
fputcsv($output, [
    'Tanggal Pengajuan (YYYY-MM-DD)',
    'Nama Pemohon',
    'Instansi / Perusahaan',
    'No LP',
    'Jenis Contoh',
    'Jumlah',
    'Parameter Uji',
    'Kondisi Contoh',
    'Status',
    'Total Biaya',
    'Deskripsi'
], ';');

// Baris Contoh 1
fputcsv($output, [
    date('Y-m-d'),
    'Budi Santoso',
    'PT Mekar Pertanian Jaya',
    'LP001/' . date('m') . '/' . date('Y'),
    'Traktor Roda 4',
    '1',
    'Uji Verifikasi, Uji Unjuk Kerja',
    'Baik & Lengkap',
    'Selesai',
    '1500000',
    'Pengujian performa mesin traktor'
], ';');

// Baris Contoh 2
fputcsv($output, [
    date('Y-m-d', strtotime('-5 days')),
    'Siti Aminah',
    'Dinas Pertanian Jawa Barat',
    'LP002/' . date('m') . '/' . date('Y'),
    'Pompa Air Sentrifugal',
    '2',
    'Debit Aliran, Konsumsi Bahan Bakar',
    'Baik',
    'Sampel Diterima',
    '750000',
    'Uji efisiensi debit air'
], ';');

fclose($output);
exit;
