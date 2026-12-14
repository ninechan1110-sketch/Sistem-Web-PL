<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

function getRomawi($bulan) {
    $romawi = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
    ];
    return $romawi[(int)$bulan] ?? 'I';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pengajuan = mysqli_real_escape_string($conn, $_POST['id_pengajuan'] ?? '');
    $status       = mysqli_real_escape_string($conn, $_POST['status'] ?? '');
    $catatan_admin = mysqli_real_escape_string($conn, $_POST['alasan_penolakan'] ?? ''); // Menangkap catatan admin
    $redirect_to  = mysqli_real_escape_string($conn, $_POST['redirect_to'] ?? 'dashboard.php');

    if (empty($id_pengajuan)) {
        header("Location: " . $redirect_to);
        exit;
    }

    // A. JIKA STATUS YANG DIPILIH ADALAH 'Sampel Diterima'
    if ($status == 'Sampel Diterima') {
        $q_curr = mysqli_query($conn, "SELECT * FROM pengajuan WHERE id = '$id_pengajuan'");
        $curr_data = mysqli_fetch_assoc($q_curr);
        
        $val_jumlah  = isset($curr_data['jumlah']) && (int)$curr_data['jumlah'] > 0 ? (int)$curr_data['jumlah'] : 1;
        $existing_lp = trim($curr_data['no_lp'] ?? '');

        if (!empty($existing_lp) && $existing_lp != '-') {
            $no_lp = $existing_lp;
            $query = "UPDATE pengajuan SET status = 'Sampel Diterima', catatan = '$catatan_admin' WHERE id = '$id_pengajuan'";
        } else {
            $tahun_sekarang = date('Y');
            $q_all_lp = mysqli_query($conn, "SELECT no_lp FROM pengajuan WHERE no_lp IS NOT NULL AND no_lp != '' AND no_lp != '-' AND no_lp LIKE '%/$tahun_sekarang'");
            
            $max_lp_num = 0;
            while ($row = mysqli_fetch_assoc($q_all_lp)) {
                $str_lp = trim($row['no_lp']);
                $parts  = explode('/', $str_lp);

                if (isset($parts[0])) {
                    $clean_lp = preg_replace('/[^0-9]/', '', $parts[0]);
                    $lp_val   = (int)$clean_lp;
                    if ($lp_val > $max_lp_num && $lp_val <= 999) {
                        $max_lp_num = $lp_val;
                    }
                }
            }

            $next_lp_num = ($max_lp_num >= 999) ? 1 : $max_lp_num + 1;
            $str_lp_no   = sprintf('%03d', $next_lp_num);

            $tgl_pengajuan = !empty($curr_data['tanggal_pengajuan']) ? $curr_data['tanggal_pengajuan'] : date('Y-m-d');
            $bulan_angka   = date('n', strtotime($tgl_pengajuan));
            $bulan_romawi  = getRomawi($bulan_angka);

            $no_lp = "LP{$str_lp_no}/{$bulan_romawi}/{$tahun_sekarang}";
            $query = "UPDATE pengajuan SET status = 'Sampel Diterima', no_lp = '$no_lp', catatan = '$catatan_admin' WHERE id = '$id_pengajuan'";

            // AUTO-SYNC GOOGLE SHEETS
            $jenis_pengujian_str = $curr_data['jenis_pengujian'] ?? '';
            $raw_param_arr = array_map('trim', explode(',', $jenis_pengujian_str));
            $clean_param_selected = [];
            foreach ($raw_param_arr as $item) {
                $clean_param_selected[] = trim(str_replace('(Terakreditasi)', '', $item));
            }

            $google_script_url = "https://script.google.com/macros/s/AKfycbyd_xVaWKURQnwvQey6UIdUla_uIWbzHXR-JxvL1QcHWUon0oaaV3LE-pB8ae6vZOGrlw/exec";

            $data_sheet = array(
                "tanggal"            => date('d/m/Y', strtotime($tgl_pengajuan)),
                "no_lp"              => $no_lp,
                "nama_pemohon"       => $curr_data['nama_pemohon'] ?? '',
                "instansi"           => $curr_data['nama_instansi'] ?? '',
                "jenis_contoh"       => $curr_data['jenis_contoh'] ?? '',
                "jumlah_contoh"      => (string)$val_jumlah,
                "parameter_selected" => $clean_param_selected
            );

            $ch = curl_init($google_script_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data_sheet));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_exec($ch);
            curl_close($ch);
        }

        $log_catatan = !empty($catatan_admin) ? $catatan_admin : "Sampel fisik diterima. LP terbit: " . ($no_lp ?? '-');

    // B. JIKA STATUS 'Pengajuan Ditolak'
    } elseif ($status == 'Pengajuan Ditolak') {
        $query = "UPDATE pengajuan SET status = 'Pengajuan Ditolak', catatan = '$catatan_admin' WHERE id = '$id_pengajuan'";
        $log_catatan = "Ditolak. Alasan: " . $catatan_admin;

    // C. STATUS TAHAPAN LAINNYA (Preparasi, Analisis, Validasi)
    } else {
        $query = "UPDATE pengajuan SET status = '$status', catatan = '$catatan_admin' WHERE id = '$id_pengajuan'";
        $log_catatan = $catatan_admin;
    }

    // EKSEKUSI UPDATE & MENCATAT KE HISTORI
    if (mysqli_query($conn, $query)) {
        mysqli_query($conn, "INSERT INTO histori_status (id_pengajuan, status, catatan) VALUES ('$id_pengajuan', '$status', '$log_catatan')");

        header("Location: " . $redirect_to . "?status=success");
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>