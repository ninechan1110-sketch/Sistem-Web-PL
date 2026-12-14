<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kelola_pengajuan.php");
    exit;
}

if (!isset($_FILES['file_dataset']) || $_FILES['file_dataset']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['import_msg'] = "Gagal mengunggah file. Silakan pilih file dataset terlebih dahulu.";
    $_SESSION['import_type'] = "danger";
    header("Location: kelola_pengajuan.php");
    exit;
}

$file_name = $_FILES['file_dataset']['name'];
$file_tmp  = $_FILES['file_dataset']['tmp_name'];
$file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

if ($file_ext !== 'csv' && $file_ext !== 'txt') {
    $_SESSION['import_msg'] = "Format file tidak didukung (.{$file_ext}). Mohon simpan (Save As) file Excel Anda sebagai format CSV (.csv) lalu coba unggah kembali.";
    $_SESSION['import_type'] = "warning";
    header("Location: kelola_pengajuan.php");
    exit;
}

$handle = fopen($file_tmp, 'r');
if (!$handle) {
    $_SESSION['import_msg'] = "Gagal membuka file dataset yang diunggah.";
    $_SESSION['import_type'] = "danger";
    header("Location: kelola_pengajuan.php");
    exit;
}

// Lewati UTF-8 BOM jika ada
$bom = fread($handle, 3);
if ($bom !== "\xEF\xBB\xBF") {
    rewind($handle);
}

// Deteksi delimiter (koma atau titik koma)
$sample_line = fgets($handle);
rewind($handle);
if ($bom === "\xEF\xBB\xBF") {
    fseek($handle, 3);
}

$delimiter = ',';
$count_semicolon = substr_count($sample_line, ';');
$count_comma = substr_count($sample_line, ',');
$count_tab = substr_count($sample_line, "\t");

if ($count_semicolon > $count_comma && $count_semicolon > $count_tab) {
    $delimiter = ';';
} elseif ($count_tab > $count_comma && $count_tab > $count_semicolon) {
    $delimiter = "\t";
}

// Baca header
$raw_headers = fgetcsv($handle, 0, $delimiter);
if (!$raw_headers) {
    fclose($handle);
    $_SESSION['import_msg'] = "File dataset kosong atau format tidak sesuai.";
    $_SESSION['import_type'] = "danger";
    header("Location: kelola_pengajuan.php");
    exit;
}

// Normalisasi header
$col_map = [];
foreach ($raw_headers as $idx => $header_text) {
    $clean_h = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $header_text)));
    
    if (in_array($clean_h, ['tanggalpengajuan', 'tanggal', 'tgl', 'tglpengajuan', 'date'])) {
        $col_map['tanggal_pengajuan'] = $idx;
    } elseif (in_array($clean_h, ['namapemohon', 'pemohon', 'nama', 'namalengkap', 'namapelanggan', 'pelanggan'])) {
        $col_map['nama_pemohon'] = $idx;
    } elseif (in_array($clean_h, ['instansi', 'namainstansi', 'instansiperusahaan', 'perusahaan', 'lembaga'])) {
        $col_map['nama_instansi'] = $idx;
    } elseif (in_array($clean_h, ['nolp', 'nomorlp', 'nopencrima', 'nopenerima', 'kodesampel', 'nomorpenerima'])) {
        $col_map['no_lp'] = $idx;
    } elseif (in_array($clean_h, ['jeniscontoh', 'contoh', 'sampel', 'jenissampel', 'namasampel', 'komoditas'])) {
        $col_map['jenis_contoh'] = $idx;
    } elseif (in_array($clean_h, ['jumlah', 'qty', 'banyak', 'volume'])) {
        $col_map['jumlah'] = $idx;
    } elseif (in_array($clean_h, ['parameteruji', 'parameter', 'jenispengujian', 'pengujian', 'uji'])) {
        $col_map['jenis_pengujian'] = $idx;
    } elseif (in_array($clean_h, ['kondisicontoh', 'kondisisampel', 'kondisi'])) {
        $col_map['kondisi_contoh'] = $idx;
    } elseif (in_array($clean_h, ['status', 'statuspengajuan', 'statusuji'])) {
        $col_map['status'] = $idx;
    } elseif (in_array($clean_h, ['totalbiaya', 'biaya', 'tarif', 'harga'])) {
        $col_map['total_biaya'] = $idx;
    } elseif (in_array($clean_h, ['deskripsi', 'keterangan', 'catatan'])) {
        $col_map['deskripsi'] = $idx;
    }
}

// Fungsi bantu parse tanggal fleksibel (YYYY-MM-DD atau DD/MM/YYYY atau DD-MM-YYYY)
function normalisasiTanggal($str) {
    $str = trim($str);
    if (empty($str)) return date('Y-m-d');
    
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
        return $str;
    }
    
    $clean_str = str_replace('/', '-', $str);
    $time = strtotime($clean_str);
    if ($time) {
        return date('Y-m-d', $time);
    }
    return date('Y-m-d');
}

$imported_count = 0;
$skipped_count  = 0;

while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
    // Lewati baris kosong
    if (empty(array_filter($row))) {
        continue;
    }

    $tgl_pengajuan  = isset($col_map['tanggal_pengajuan'], $row[$col_map['tanggal_pengajuan']]) ? normalisasiTanggal($row[$col_map['tanggal_pengajuan']]) : date('Y-m-d');
    $pemohon        = isset($col_map['nama_pemohon'], $row[$col_map['nama_pemohon']]) ? trim($row[$col_map['nama_pemohon']]) : '';
    $instansi       = isset($col_map['nama_instansi'], $row[$col_map['nama_instansi']]) ? trim($row[$col_map['nama_instansi']]) : '';
    $no_lp          = isset($col_map['no_lp'], $row[$col_map['no_lp']]) ? trim($row[$col_map['no_lp']]) : '';
    $jenis_contoh   = isset($col_map['jenis_contoh'], $row[$col_map['jenis_contoh']]) ? trim($row[$col_map['jenis_contoh']]) : '-';
    $jumlah         = isset($col_map['jumlah'], $row[$col_map['jumlah']]) ? (int)$row[$col_map['jumlah']] : 1;
    $parameter_uji  = isset($col_map['jenis_pengujian'], $row[$col_map['jenis_pengujian']]) ? trim($row[$col_map['jenis_pengujian']]) : '-';
    $kondisi_contoh = isset($col_map['kondisi_contoh'], $row[$col_map['kondisi_contoh']]) ? trim($row[$col_map['kondisi_contoh']]) : 'Baik';
    $status         = isset($col_map['status'], $row[$col_map['status']]) ? trim($row[$col_map['status']]) : 'Selesai';
    $total_biaya    = isset($col_map['total_biaya'], $row[$col_map['total_biaya']]) ? (int)preg_replace('/[^0-9]/', '', $row[$col_map['total_biaya']]) : 0;
    $deskripsi      = isset($col_map['deskripsi'], $row[$col_map['deskripsi']]) ? trim($row[$col_map['deskripsi']]) : '';

    if (empty($pemohon) && empty($no_lp) && empty($jenis_contoh)) {
        $skipped_count++;
        continue;
    }

    // Escape untuk keamanan query SQL
    $e_tgl        = mysqli_real_escape_string($conn, $tgl_pengajuan);
    $e_pemohon    = mysqli_real_escape_string($conn, $pemohon);
    $e_instansi   = mysqli_real_escape_string($conn, $instansi);
    $e_no_lp      = mysqli_real_escape_string($conn, $no_lp);
    $e_contoh     = mysqli_real_escape_string($conn, $jenis_contoh);
    $e_param      = mysqli_real_escape_string($conn, $parameter_uji);
    $e_kondisi    = mysqli_real_escape_string($conn, $kondisi_contoh);
    $e_status     = mysqli_real_escape_string($conn, !empty($status) ? $status : 'Selesai');
    $e_deskripsi  = mysqli_real_escape_string($conn, $deskripsi);

    $sql_insert = "INSERT INTO pengajuan (
        id_pelanggan,
        tanggal_pengajuan,
        nama_pemohon,
        nama_instansi,
        no_lp,
        jenis_contoh,
        jumlah,
        jenis_pengujian,
        kondisi_contoh,
        status,
        total_biaya,
        deskripsi,
        email_form
    ) VALUES (
        NULL,
        '$e_tgl',
        '$e_pemohon',
        '$e_instansi',
        '$e_no_lp',
        '$e_contoh',
        $jumlah,
        '$e_param',
        '$e_kondisi',
        '$e_status',
        $total_biaya,
        '$e_deskripsi',
        '-'
    )";

    if (mysqli_query($conn, $sql_insert)) {
        $imported_count++;
    } else {
        $skipped_count++;
    }
}

fclose($handle);

if ($imported_count > 0) {
    $_SESSION['import_msg'] = "Berhasil mengimpor {$imported_count} data dari dataset manual balai ke dalam sistem!" . ($skipped_count > 0 ? " ({$skipped_count} baris dilewati karena kosong/tidak valid)" : "");
    $_SESSION['import_type'] = "success";
} else {
    $_SESSION['import_msg'] = "Tidak ada data yang berhasil diimpor. Pastikan format kolom file CSV sudah sesuai dengan template.";
    $_SESSION['import_type'] = "warning";
}

header("Location: kelola_pengajuan.php");
exit;
