<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/email_config.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

/**
 * Kirim kode OTP ke email pelanggan.
 * Return true jika berhasil terkirim, false jika gagal (detail error ada di $error).
 */
function kirim_email_otp($tujuan, $nama, $kode, $menit = 5, &$error = null)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        // Jika di XAMPP muncul error sertifikat SSL, hilangkan komentar blok di bawah (hanya untuk pengujian lokal):
        // $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($tujuan, $nama);

        $namaAman = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
        $mail->isHTML(true);
        $mail->Subject = 'Kode OTP Unduh LHU - BRMP Lab System';
        $mail->Body    = '
            <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;border:1px solid #e5e7eb;border-radius:12px;padding:24px">
                <h2 style="margin:0 0 8px;color:#0f766e">Verifikasi 2 Langkah</h2>
                <p style="color:#374151">Halo <b>' . $namaAman . '</b>,</p>
                <p style="color:#374151">Gunakan kode berikut untuk mengunduh Laporan Hasil Uji (LHU):</p>
                <div style="font-size:32px;font-weight:bold;letter-spacing:8px;text-align:center;background:#f0fdfa;border-radius:8px;padding:16px;color:#0f766e">' . $kode . '</div>
                <p style="color:#374151;margin-top:16px">Kode berlaku selama <b>' . (int)$menit . ' menit</b>. Jangan bagikan kode ini kepada siapa pun.</p>
                <p style="color:#9ca3af;font-size:12px">Jika Anda tidak merasa meminta kode ini, abaikan email ini.</p>
            </div>';
        $mail->AltBody = "Kode OTP unduh LHU Anda: $kode (berlaku $menit menit). Jangan bagikan kode ini kepada siapa pun.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        $error = $mail->ErrorInfo;
        error_log('[OTP EMAIL] ' . $mail->ErrorInfo);
        return false;
    }
}
