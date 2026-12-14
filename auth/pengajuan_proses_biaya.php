<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_pelanggan     = $_SESSION['id_user'];
$nama_pemohon     = mysqli_real_escape_string($conn, $_POST['nama_pemohon'] ?? '');
$pekerjaan        = mysqli_real_escape_string($conn, $_POST['pekerjaan'] ?? '');
$instansi         = mysqli_real_escape_string($conn, $_POST['instansi'] ?? '');
$alamat_instansi  = mysqli_real_escape_string($conn, $_POST['alamat_instansi'] ?? '');
$no_hp            = mysqli_real_escape_string($conn, $_POST['no_hp'] ?? '');
$email_form       = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
$jenis_contoh     = mysqli_real_escape_string($conn, $_POST['jenis_contoh'] ?? '');
$deskripsi_contoh = mysqli_real_escape_string($conn, $_POST['deskripsi_contoh'] ?? '');
$jumlah           = (int)($_POST['jumlah'] ?? 1);
$kondisi_contoh   = mysqli_real_escape_string($conn, $_POST['Kondisi_contoh'] ?? '');
$berat_volume     = mysqli_real_escape_string($conn, $_POST['berat_volume'] ?? '');

// Tanda tangan digital untuk dokumen Tender & Kontrak (F 7.1)
// Berupa data URI base64 (mis. "data:image/png;base64,....") dari canvas tanda tangan di form.
$tanda_tangan_kontrak = mysqli_real_escape_string($conn, $_POST['tanda_tangan_kontrak'] ?? '');

// 1. Ambil Array Parameter Uji yang Dicentang
$jenis_uji_arr = $_POST['jenis_uji'] ?? [];
$jenis_uji     = mysqli_real_escape_string($conn, implode(", ", $jenis_uji_arr));

// 2. Daftar Pricelist Resmi
$daftar_harga = [
    "Air" => 20000, 
    "Protein Kasar" => 75000, 
    "Lemak Kasar" => 60000, 
    "Energi Kasar" => 40000,
    "Serat Kasar" => 50000, 
    "Abu" => 25000, 
    "Kalsium (Ca)" => 75000, 
    "Fosfor (P)" => 75000,
    "Serat Deterjen Netral (SDN)" => 60000, 
    "Serat Deterjen Asam (SDA)" => 60000, 
    "Selulosa" => 40000,
    "Lignin" => 45000, 
    "Magnesium (Mg)" => 75000, 
    "Kalium (K)" => 75000, 
    "Natrium (Na)" => 75000,
    "Tembaga (Cu)" => 75000, 
    "Besi (Fe)" => 75000, 
    "Mangan (Mn)" => 75000, 
    "Seng (Zn)" => 75000,
    "Kecernaan Bahan Kering (KCBK) & Kecernaan Bahan Organik (KCBO)" => 105000, 
    "Volatil Fatty Acid (VFA)" => 150000,
    "Acid Insoluble Ash (AIA)" => 75000, 
    "NaCl" => 75000, 
    "C Organik" => 75000, 
    "Sulfur" => 75000,
    "Asam Amino" => 500000, 
    "pH" => 25000, 
    "Karbon" => 50000, 
    "Hemiselulosa" => 40000,
    "BETN/TDN" => 30000, 
    "Amonia (NH3)" => 40000
];

// 3. Kalkulasi Otomatis Total Biaya
$total_per_sampel = 0;
foreach ($jenis_uji_arr as $item) {
    $clean_item = trim(str_replace('(Terakreditasi)', '', $item));
    
    if (isset($daftar_harga[$clean_item])) {
        $total_per_sampel += $daftar_harga[$clean_item];
    }
}

// Total Biaya = (Jumlah Biaya Parameter) x (Jumlah Contoh)
$total_biaya = $total_per_sampel * $jumlah;

// 4. Unggah File Surat Permohonan
$nama_file_surat = "";
if (isset($_FILES['surat_permohonan']) && $_FILES['surat_permohonan']['error'] === UPLOAD_ERR_OK) {
    $file_tmp  = $_FILES['surat_permohonan']['tmp_name'];
    $file_name = $_FILES['surat_permohonan']['name'];
    $nama_file_surat = time() . '_' . basename($file_name); 
    $target_dir      = "../assets/upload_surat/";

    if (!is_dir($target_dir)) { 
        mkdir($target_dir, 0777, true); 
    }
    move_uploaded_file($file_tmp, $target_dir . $nama_file_surat);
}

// Validasi wajib: dokumen Tender & Kontrak (F 7.1) harus sudah ditandatangani sebelum disimpan
if (empty($tanda_tangan_kontrak)) {
    echo "Gagal menyimpan pengajuan: Tanda tangan Tender & Kontrak (F 7.1) belum diisi. Silakan kembali ke form dan lengkapi tanda tangan terlebih dahulu.";
    exit;
}

// 5. Tenggat Waktu Pembayaran 7 Hari
$tgl_tenggat = date('Y-m-d H:i:s', strtotime('+7 days'));

// 6. Simpan Ke Database (Kolom nama_contoh sudah dihapus dan disesuaikan)
$query = "INSERT INTO pengajuan 
          (id_pelanggan, nama_pemohon, email_form, nama_instansi, pekerjaan, jenis_contoh, deskripsi, jumlah, kondisi_contoh, jenis_pengujian, total_biaya, status_pembayaran, tgl_tenggat_bill, surat_permohonan, tanda_tangan_kontrak, status, tanggal_pengajuan) 
          VALUES 
          ('$id_pelanggan', '$nama_pemohon', '$email_form', '$instansi', '$pekerjaan', '$jenis_contoh', '$deskripsi_contoh', '$jumlah', '$kondisi_contoh', '$jenis_uji', '$total_biaya', 'Belum Bayar', '$tgl_tenggat', '$nama_file_surat', '$tanda_tangan_kontrak', 'Pengajuan Ditinjau', NOW())";

if (mysqli_query($conn, $query)) {
    header("Location: ../pelanggan/dashboard.php?pesan=sukses_pengajuan");
    exit;
} else {
    echo "Gagal menyimpan pengajuan: " . mysqli_error($conn);
}
?>