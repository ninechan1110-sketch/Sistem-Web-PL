<?php
// Tangkap data dari form web
$nama_pemohon     = $_POST['nama_pemohon'] ?? '[ Nama Pemohon ]';
$pekerjaan        = $_POST['pekerjaan'] ?? '[ Pekerjaan ]';
$no_hp            = $_POST['no_hp'] ?? '[ No HP / WhatsApp ]';
$email            = $_POST['email'] ?? '[ Email Aktif ]';
$jenis_contoh     = $_POST['jenis_contoh'] ?? '[ Uraian Sampel ]';
$jumlah           = $_POST['jumlah'] ?? '1';
$berat_volume     = $_POST['berat_volume'] ?? '[ Berat / Volume ]';
$jenis_uji        = $_POST['jenis_uji'] ?? [];
$signature        = $_POST['signature'] ?? '';

// Format parameter uji menggunakan abjad dan spasi khusus (&nbsp;) agar menjorok rapi di Word
$list_parameter = "";
if (is_array($jenis_uji) && count($jenis_uji) > 0) {
    $huruf = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z'];
    foreach ($jenis_uji as $idx => $uji) {
        $huruf_list = $huruf[$idx] ?? ($idx + 1);
        $list_parameter .= '&nbsp;&nbsp;&nbsp;&nbsp;' . $huruf_list . ". " . htmlspecialchars($uji) . "<br>";
    }
} else {
    $list_parameter = '&nbsp;&nbsp;&nbsp;&nbsp;a. -';
}

// Set header agar file terunduh sebagai dokumen Word siap cetak / simpan PDF
header("Content-type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename=Surat_Pengantar_Pengujian_" . preg_replace('/[^A-Za-z0-9]/', '_', $nama_pemohon) . ".doc");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pengantar Pengujian Sampel</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
            margin: 40px;
            color: #000;
        }
        .header-surat {
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 25px;
            font-size: 14pt;
        }
        table.tabel-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
            table-layout: fixed;
        }
        table.tabel-data, table.tabel-data th, table.tabel-data td {
            border: 1px solid black;
            padding: 10px 12px;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.tabel-data th {
            text-align: center;
            background-color: #f2f2f2;
        }
        /* PENGATURAN POSISI TANDA TANGAN */
        .ttd-container {
            width: 100%;
            margin-top: 30px;
        }
        .ttd-box {
            margin-left: 60%; 
            text-align: center;
            width: 250px;
        }
    </style>
</head>
<body>

    <div class="header-surat">
        <u>SURAT PENGANTAR</u>
    </div>

    <p align="right">Semarang, <?= date('d F Y'); ?></p>

    <p style="line-height: 1.3;">
        Yth.<br>
        Kepala Balai Perakitan dan Pengujian Unggas dan Aneka Ternak<br>
        di<br>
        Bogor
    </p>

    <p>Dengan Hormat,</p>
    
    <p>Bersama surat ini, saya yang bertanda tangan di bawah ini:</p>
    
    <table style="width: 100%; border: none;">
        <tr>
            <td width="120" style="border: none;">Nama</td>
            <td width="15" style="border: none;">:</td>
            <td style="border: none;"><b><?= htmlspecialchars($nama_pemohon); ?></b></td>
        </tr>
        <tr>
            <td style="border: none;">Profesi</td>
            <td style="border: none;">:</td>
            <td style="border: none;"><?= htmlspecialchars($pekerjaan); ?></td>
        </tr>
        <tr>
            <td style="border: none;">No. HP</td>
            <td style="border: none;">:</td>
            <td style="border: none;"><?= htmlspecialchars($no_hp); ?></td>
        </tr>
        <tr>
            <td style="border: none;">Email</td>
            <td style="border: none;">:</td>
            <td style="border: none;"><?= htmlspecialchars($email); ?></td>
        </tr>
    </table>

    <p>Bermaksud mengirimkan sampel bahan pakan untuk dilakukan analisis kandungan nutrisinya di laboratorium yang Bapak/Ibu pimpin.</p>

    <p>Adapun rincian sampel yang saya lampirkan adalah sebagai berikut:</p>

    <!-- TABEL DENGAN FORMAT SPASI KETERANGAN MENJOROK -->
    <table class="tabel-data">
        <thead>
            <tr>
                <th style="width: 8%;">No.</th>
                <th style="width: 22%;">Uraian</th>
                <th style="width: 18%;">Berat</th>
                <th style="width: 52%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td align="center" style="width: 8%;">1.</td>
                <td style="width: 22%; white-space: pre-line; word-break: break-word;">
                    <b><?= htmlspecialchars($jenis_contoh); ?></b>
                </td>
                <td align="center" style="width: 18%;">
                    <?= htmlspecialchars($berat_volume); ?><br>
                    (<?= htmlspecialchars($jumlah); ?> Sampel)
                </td>
                <td style="width: 52%;">
                    Disampaikan dengan hormat untuk diketahui dan dilakukan pengujian:<br><br>
                    <?= $list_parameter; ?>
                </td>
            </tr>
        </tbody>
    </table>
    
    <p>Seluruh sampel telah dikemas sesuai dengan standar keamanan pengiriman barang laboratorium agar tidak rusak selama perjalanan.</p>

    <p>Demikian surat pengantar ini saya sampaikan. Atas perhatian, kerja sama, dan bantuan Bapak/Ibu, saya ucapkan terima kasih.</p>

    <!-- BAGIAN TANDA TANGAN -->
    <div class="ttd-container">
        <div class="ttd-box">
            <p style="margin: 0;">Hormat Saya,</p>
            <div style="height: 70px; margin: 5px 0;">
                <?php if (!empty($signature)): ?>
                    <img src="<?= $signature; ?>" style="max-height: 65px;" />
                <?php endif; ?>
            </div>
            <p style="margin: 0;"><b>( <?= htmlspecialchars($nama_pemohon); ?> )</b></p>
        </div>
        <div style="clear: both;"></div>
    </div>

</body>
</html>