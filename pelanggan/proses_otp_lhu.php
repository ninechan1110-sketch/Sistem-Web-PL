<?php
session_start();
include "../config/koneksi.php";
require_once "../config/kirim_email.php";

header('Content-Type: application/json; charset=utf-8');

const OTP_MASA_BERLAKU = 300; // detik (5 menit)
const OTP_JEDA_KIRIM   = 60;  // detik minimal antar pengiriman ulang
const OTP_MAKS_SALAH   = 5;   // maksimal percobaan salah per kode

function balas($arr) { echo json_encode($arr); exit; }

// Cek sesi login
if (!isset($_SESSION['username'])) {
    balas(['status' => 'error', 'message' => 'Sesi login telah berakhir, silakan login kembali.']);
}
$username = mysqli_real_escape_string($conn, $_SESSION['username']);

$action       = $_POST['action'] ?? $_GET['action'] ?? '';
$id_pengajuan = intval($_POST['id_pengajuan'] ?? $_GET['id_pengajuan'] ?? 0);

if ($id_pengajuan <= 0) {
    balas(['status' => 'error', 'message' => 'ID permohonan pengajuan tidak valid.']);
}

// Ambil data pengajuan milik pelanggan yang sedang login
$q = mysqli_query($conn, "SELECT pengajuan.*, UNIX_TIMESTAMP(pengajuan.otp_expired) AS otp_exp_ts,
                                 pelanggan.email, pelanggan.nama_lengkap
                          FROM pengajuan
                          JOIN pelanggan ON pengajuan.id_pelanggan = pelanggan.id
                          WHERE pengajuan.id = '$id_pengajuan' AND pelanggan.username = '$username'");
$data = mysqli_fetch_assoc($q);

if (!$data) {
    balas(['status' => 'error', 'message' => 'Data permohonan pengajuan tidak ditemukan di sistem.']);
}

// Samarkan email: ab***@gmail.com
function samarkan_email($email) {
    $parts = explode('@', $email);
    $depan = $parts[0];
    return (strlen($depan) > 2 ? substr($depan, 0, 2) : $depan) . '***@' . ($parts[1] ?? '');
}

// -------------------------------------------------------------
// AKSI 1: BUAT & KIRIM KODE OTP KE EMAIL PELANGGAN
// -------------------------------------------------------------
if ($action === 'kirim_otp') {
    $email = trim($data['email'] ?? '');
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        balas(['status' => 'error', 'message' => 'Email akun Anda tidak valid. Perbarui email pada menu Profil terlebih dahulu.']);
    }

    $sekarang = time();
    $exp_lama = intval($data['otp_exp_ts'] ?? 0);

    // Jika kode sebelumnya baru dikirim (< 60 detik), jangan kirim ulang
    if (!empty($data['kode_otp']) && $exp_lama > $sekarang) {
        $terkirim_pada = $exp_lama - OTP_MASA_BERLAKU;
        if ($sekarang - $terkirim_pada < OTP_JEDA_KIRIM) {
            balas([
                'status'       => 'success',
                'expired_in'   => $exp_lama - $sekarang,
                'masked_email' => samarkan_email($email),
                'message'      => 'Kode OTP sudah dikirim ke email Anda. Kirim ulang baru tersedia setelah ' . OTP_JEDA_KIRIM . ' detik.'
            ]);
        }
    }

    // Buat kode 6 digit acak yang aman secara kriptografis
    $otp_baru = strval(random_int(100000, 999999));
    $exp_baru = $sekarang + OTP_MASA_BERLAKU;

    mysqli_query($conn, "UPDATE pengajuan
                         SET kode_otp = '$otp_baru', otp_expired = FROM_UNIXTIME($exp_baru), status_otp = 'Belum'
                         WHERE id = '$id_pengajuan'");
    $_SESSION['otp_salah_' . $id_pengajuan] = 0;

    // Kirim ke email pelanggan
    $err = null;
    $ok  = kirim_email_otp($email, $data['nama_lengkap'] ?? 'Pelanggan', $otp_baru, OTP_MASA_BERLAKU / 60, $err);

    if (!$ok) {
        // Gagal kirim: batalkan kode supaya tidak ada kode "gantung"
        mysqli_query($conn, "UPDATE pengajuan SET kode_otp = NULL, otp_expired = NULL WHERE id = '$id_pengajuan'");
        balas(['status' => 'error', 'message' => 'Kode OTP gagal dikirim ke email. Silakan coba lagi beberapa saat atau hubungi admin.']);
    }

    // Kode OTP TIDAK dikirim ke browser, hanya ke email
    balas([
        'status'       => 'success',
        'expired_in'   => OTP_MASA_BERLAKU,
        'masked_email' => samarkan_email($email),
        'message'      => 'Kode OTP 6 digit telah dikirim ke email Anda. Berlaku selama ' . (OTP_MASA_BERLAKU / 60) . ' menit.'
    ]);
}

// -------------------------------------------------------------
// AKSI 2: VERIFIKASI KODE OTP
// -------------------------------------------------------------
if ($action === 'verifikasi_otp') {
    $input_otp = trim($_POST['kode_otp'] ?? '');
    $valid_otp = $data['kode_otp'] ?? '';
    $exp_ts    = intval($data['otp_exp_ts'] ?? 0);

    if ($input_otp === '') {
        balas(['status' => 'error', 'message' => 'Silakan masukkan 6 digit kode OTP terlebih dahulu!']);
    }

    // Belum ada kode aktif
    if (empty($valid_otp)) {
        balas(['status' => 'error', 'message' => 'Belum ada kode OTP aktif. Silakan klik Kirim Ulang OTP.']);
    }

    // 1. Kedaluwarsa
    if ($exp_ts > 0 && time() > $exp_ts) {
        mysqli_query($conn, "UPDATE pengajuan SET kode_otp = NULL, otp_expired = NULL WHERE id = '$id_pengajuan'");
        balas(['status' => 'expired', 'message' => 'Kode OTP telah kedaluwarsa (lebih dari 5 menit). Silakan klik Kirim Ulang OTP.']);
    }

    // 2. Batas percobaan salah
    $salah = intval($_SESSION['otp_salah_' . $id_pengajuan] ?? 0);
    if ($salah >= OTP_MAKS_SALAH) {
        mysqli_query($conn, "UPDATE pengajuan SET kode_otp = NULL, otp_expired = NULL WHERE id = '$id_pengajuan'");
        balas(['status' => 'error', 'message' => 'Terlalu banyak percobaan salah. Silakan klik Kirim Ulang OTP untuk mendapatkan kode baru.']);
    }

    // 3. Kecocokan kode
    if (hash_equals($valid_otp, $input_otp)) {
        mysqli_query($conn, "UPDATE pengajuan SET status_otp = 'Sudah', kode_otp = NULL, otp_expired = NULL WHERE id = '$id_pengajuan'");
        $_SESSION['otp_verified_' . $id_pengajuan] = true;
        unset($_SESSION['otp_salah_' . $id_pengajuan]);

        $file_lhu = $data['file_lhu'] ?? '';
        $lhu_url  = (!empty($file_lhu) && file_exists("../assets/upload_lhu/" . $file_lhu))
                    ? "../assets/upload_lhu/" . $file_lhu
                    : '';

        balas([
            'status'    => 'success',
            'message'   => 'Verifikasi 2 Langkah Berhasil! Dokumen LHU siap diunduh.',
            'lhu_url'   => $lhu_url,
            'file_name' => $file_lhu
        ]);
    }

    $_SESSION['otp_salah_' . $id_pengajuan] = $salah + 1;
    balas(['status' => 'error', 'message' => 'Kode OTP tidak cocok! Periksa kembali kode pada email Anda atau klik Kirim Ulang OTP.']);
}

balas(['status' => 'error', 'message' => 'Permintaan aksi tidak valid.']);
