<?php
session_start();
include "../config/koneksi.php";

// Cek sesi login pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit;
}

$username = $_SESSION['username'];

// Ambil data pelanggan dari database
$query = mysqli_query($conn, "SELECT * FROM pelanggan WHERE username='$username'");
$data  = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Saya | BRMP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f5f7fb;
            min-height: 100vh;
            overflow-x: hidden;
        }

        .navbar-custom {
            background: #0f766e;
            padding: 15px 25px;
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: 700;
            color: white !important;
        }

        .card-custom {
            background: white;
            border: none;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 8px 20px rgba(0,0,0,.08);
        }

        .btn-teal {
            background: #0f766e;
            color: white;
        }

        .btn-teal:hover {
            background: #115e59;
            color: white;
        }

        /* CONTAINER FOTO PROFIL DENGAN IKON KAMERA OVERLAY */
        .profile-avatar-wrapper {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }

        .profile-avatar-img {
            width: 110px;
            height: 110px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #0f766e;
            transition: 0.3s;
        }

        .profile-avatar-wrapper:hover .profile-avatar-img {
            opacity: 0.85;
        }

        .camera-badge {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #0f766e;
            color: white;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            font-size: 14px;
        }

        /* STYLING TOMBOL ACTION */
        .action-buttons {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* RESPONSIF LAYAR HP */
        @media (max-width: 767.98px) {
            .container {
                padding-left: 12px;
                padding-right: 12px;
            }

            .card-custom {
                padding: 20px 15px !important;
                border-radius: 14px !important;
            }

            .action-buttons {
                flex-direction: column-reverse;
                width: 100%;
            }

            .action-buttons a, 
            .action-buttons button {
                width: 100% !important;
                justify-content: center;
                margin-bottom: 5px;
            }

            .right-btns {
                display: flex;
                flex-direction: column;
                width: 100%;
                gap: 10px;
            }
        }
    </style>

    <style>
        /* ===== PROFILE PAGE REFRESH ===== */
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 8% 12%, rgba(20,184,166,.14), transparent 28%),
                radial-gradient(circle at 92% 18%, rgba(13,148,136,.11), transparent 25%),
                linear-gradient(135deg, #f0fdfa 0%, #f8fafc 48%, #ecfeff 100%);
        }

        .profile-page-wrap {
            position: relative;
            padding-top: 42px;
        }

        .profile-page-wrap::before,
        .profile-page-wrap::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        .profile-page-wrap::before {
            width: 170px;
            height: 170px;
            right: -80px;
            top: 35px;
            background: rgba(20,184,166,.10);
        }
        .profile-page-wrap::after {
            width: 120px;
            height: 120px;
            left: -55px;
            bottom: 80px;
            background: rgba(15,118,110,.07);
        }

        .profile-shell {
            position: relative;
            z-index: 1;
            overflow: hidden;
            border: 1px solid rgba(15,118,110,.12);
            border-radius: 26px;
            background: rgba(255,255,255,.94);
            box-shadow: 0 22px 55px rgba(15,118,110,.12);
        }

        .profile-hero {
            position: relative;
            padding: 30px 34px 25px;
            background: linear-gradient(135deg, #0f766e, #0d9488);
            color: #fff;
        }
        .profile-hero::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            right: -80px;
            top: -100px;
            background: rgba(255,255,255,.10);
        }
        .profile-hero .eyebrow {
            font-size: .72rem;
            letter-spacing: .13em;
            text-transform: uppercase;
            font-weight: 800;
            opacity: .78;
        }
        .profile-hero h4 {
            color: #fff !important;
            margin: 5px 0 0 !important;
            font-size: 1.45rem;
        }
        .profile-hero p {
            margin: 6px 0 0;
            color: rgba(255,255,255,.82);
            font-size: .92rem;
        }

        .profile-content {
            padding: 30px 34px 34px;
        }

        .profile-photo-section {
            display: block;
            text-align: center;
            padding: 10px 10px 18px;
            margin-bottom: 24px;
            border-radius: 18px;
            background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 100%);
            border: 1px solid #ccfbf1;
        }
        .profile-photo-section .photo-copy {
            text-align: center;
            margin-top: 14px;
        }
        .profile-photo-section .photo-copy .title {
            font-weight: 800;
            color: #134e4a;
            margin-bottom: 3px;
        }
        .profile-photo-section .photo-copy .desc {
            font-size: .84rem;
            color: #64748b;
            margin: 0;
        }

        .profile-avatar-img {
            width: 118px !important;
            height: 118px !important;
            border: 4px solid #fff !important;
            outline: 3px solid #14b8a6;
            box-shadow: 0 10px 25px rgba(15,118,110,.20) !important;
        }

        .form-section {
            position: relative;
            padding: 22px;
            margin-bottom: 18px;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            background: #fff;
        }
        .form-section-title {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 18px;
            color: #0f766e;
            font-weight: 800;
        }
        .form-section-title i {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #ccfbf1;
            color: #0f766e;
        }

        .profile-content .form-label {
            color: #334155;
            font-weight: 700 !important;
        }
        .profile-content .form-control,
        .profile-content .form-select {
            min-height: 46px;
            border: 1px solid #dbe4ea;
            border-radius: 12px;
            background: #f8fafc;
        }
        .profile-content .form-control:focus,
        .profile-content .form-select:focus {
            border-color: #2dd4bf;
            box-shadow: 0 0 0 .22rem rgba(20,184,166,.13);
            background: #fff;
        }

        .profile-content .action-buttons {
            padding-top: 20px;
            margin-top: 24px;
            border-top: 1px dashed #cbd5e1;
        }

        .profile-content .btn-teal {
            background: linear-gradient(135deg, #0f766e, #0d9488);
            border: 0;
            box-shadow: 0 8px 18px rgba(15,118,110,.20) !important;
        }
        .profile-content .btn-teal:hover {
            transform: translateY(-1px);
        }

        @media (max-width: 767.98px) {
            .profile-page-wrap { padding-top: 18px; }
            .profile-hero { padding: 24px 20px 21px; }
            .profile-content { padding: 20px 16px 24px; }
            .profile-photo-section {
                flex-direction: column;
                text-align: center;
            }
            .profile-photo-section .photo-copy { text-align: center; }
            .form-section { padding: 17px; }
        }
    </style>

    <style>
        /* ===== SENTUHAN ESTETIK RINGAN ===== */
        .profile-shell {
            position: relative;
        }
        .profile-shell::before {
            content: "";
            display: block;
            height: 4px;
            background: linear-gradient(90deg, #0f766e, #2dd4bf, #99f6e4);
        }

        .profile-hero {
            padding: 27px 34px 23px;
        }
        .profile-hero .eyebrow::before {
            content: "✦";
            margin-right: 7px;
            opacity: .9;
        }

        .profile-content {
            background:
                radial-gradient(circle at 96% 5%, rgba(20,184,166,.06), transparent 22%),
                #fff;
        }

        .form-section {
            box-shadow: 0 6px 18px rgba(15,118,110,.045);
            transition: .2s ease;
        }
        .form-section:hover {
            border-color: #bfeee8;
            box-shadow: 0 10px 24px rgba(15,118,110,.07);
        }

        .profile-content .form-control,
        .profile-content .form-select {
            transition: .2s ease;
        }
        .profile-content .form-control:hover,
        .profile-content .form-select:hover {
            border-color: #99f6e4;
        }

        .camera-badge {
            box-shadow: 0 5px 14px rgba(15,118,110,.25);
        }

        @media (max-width: 767.98px) {
            .profile-hero { padding: 23px 20px 20px; }
            .profile-content { padding: 20px 16px 24px; }
        }
    </style>

</head>

<body>
<div class="container py-2 mb-5 profile-page-wrap">
    <div class="profile-shell">
        <div class="profile-hero">
            <div class="eyebrow">Akun Pengguna</div>
            <h4>Pengaturan Profil</h4>
            <p>Kelola informasi akun dan foto profil kamu di sini.</p>
        </div>
        <div class="profile-content">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    
                    <div class="card-custom">
                        
                        <!-- ACTION DIARAHKAN KE update_profile.php DENGAN ENCTYPE MULTIPART -->
                        <form action="update_profile.php" method="POST" enctype="multipart/form-data">
                            
                            <!-- INPUT FILE TERSEMBUNYI -->
                            <input type="file" id="inputFoto" name="foto" accept="image/*" class="d-none" onchange="previewImage(event)">

                            <!-- UI FOTO PROFIL + LOGO KAMERA -->
                            <div class="text-center mb-4 profile-photo-section">
                                <div class="profile-avatar-wrapper" onclick="document.getElementById('inputFoto').click();">
                                    <?php 
                                    $foto_path = "../assets/img/" . ($data['foto'] ?? '');
                                    $foto_alt_path = "../assets/upload/" . ($data['foto'] ?? '');
                                    
                                    if (!empty($data['foto']) && file_exists($foto_path)) : ?>
                                        <img id="avatarPreview" src="<?= $foto_path; ?>" alt="Foto Profil" class="profile-avatar-img shadow">
                                    <?php elseif (!empty($data['foto']) && file_exists($foto_alt_path)) : ?>
                                        <img id="avatarPreview" src="<?= $foto_alt_path; ?>" alt="Foto Profil" class="profile-avatar-img shadow">
                                    <?php else : ?>
                                        <img id="avatarPreview" src="https://ui-avatars.com/api/?name=<?= urlencode($data['nama_lengkap'] ?? 'User'); ?>&background=0f766e&color=ffffff&bold=true" alt="Foto Profil" class="profile-avatar-img shadow">
                                    <?php endif; ?>
                                    
                                    <!-- LOGO KAMERA KECIL OVERLAY -->
                                    <div class="camera-badge">
                                        <i class="fa-solid fa-camera"></i>
                                    </div>
                                </div>
                                <p class="text-muted small mt-2 mb-0">Klik foto untuk mengganti</p>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Username</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($data['username'] ?? ''); ?>" readonly>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Lengkap</label>
                                    <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($data['nama_lengkap'] ?? ''); ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email'] ?? ''); ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">No. HP / WhatsApp</label>
                                    <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($data['no_hp'] ?? ''); ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Instansi / Perusahaan</label>
                                    <input type="text" name="instansi" class="form-control" value="<?= htmlspecialchars($data['instansi'] ?? ''); ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Pekerjaan</label>
                                    <input type="text" name="pekerjaan" class="form-control" value="<?= htmlspecialchars($data['pekerjaan'] ?? ''); ?>">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Alamat Lengkap</label>
                                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($data['alamat'] ?? ''); ?></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Bukti Identitas (KTP)</label>
                                    <div class="p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background-color: #ccfbf1; color: #0f766e;">
                                                <i class="fa-solid fa-id-card fa-lg"></i>
                                            </div>
                                            <div>
                                                <span class="small fw-bold d-block text-dark">
                                                    <?= !empty($data['foto_ktp']) ? 'KTP Telah Terlampir' : 'Belum Ada Berkas KTP'; ?>
                                                </span>
                                                <span class="text-muted" style="font-size: 11px;">
                                                    <?= !empty($data['foto_ktp']) ? htmlspecialchars($data['foto_ktp']) : 'Berkas identitas wajib diunggah saat registrasi.'; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php if (!empty($data['foto_ktp']) && file_exists("../assets/upload_ktp/" . $data['foto_ktp'])) : 
                                            $ext_ktp = strtolower(pathinfo($data['foto_ktp'], PATHINFO_EXTENSION));
                                        ?>
                                            <a href="../assets/upload_ktp/<?= htmlspecialchars($data['foto_ktp']); ?>" target="_blank" class="btn btn-sm btn-outline-teal rounded-pill px-3">
                                                <i class="fa-solid <?= ($ext_ktp === 'pdf') ? 'fa-file-pdf text-danger' : 'fa-eye'; ?> me-1"></i> Buka Berkas KTP
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4 opacity-25">

                            <!-- AREA TOMBOL APLIKASI -->
                            <div class="action-buttons">
                                <a href="dashboard.php" class="btn btn-light border rounded-pill px-4 py-2 fw-semibold text-secondary">
                                    <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                                </a>

                                <div class="right-btns d-flex gap-2">
                                    <!-- TOMBOL UBAH PASSWORD YANG DIPERBAIKI (BERADA DI LUAR FORM UTAMA PROFIL SEHINGGA TIDAK BENTROK) -->
                                    <button type="button" class="btn btn-outline-warning text-dark rounded-pill px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalPassword">
                                        <i class="fa-solid fa-key me-1"></i> Ubah Password
                                    </button>

                                    <button type="submit" class="btn btn-teal rounded-pill px-4 py-2 fw-semibold shadow-sm">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </div>

                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UBAH PASSWORD -->
<div class="modal fade" id="modalPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-key me-2 text-warning"></i>Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_ubah_password.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Password Lama</label>
                        <input type="password" name="password_lama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Password Baru</label>
                        <input type="password" name="password_baru" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Konfirmasi Password Baru</label>
                        <input type="password" name="konfirmasi_password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 text-dark fw-bold">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- JAVASCRIPT PREVIEW GAMBAR SECARA REAL-TIME -->
<script>
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function() {
            const output = document.getElementById('avatarPreview');
            output.src = reader.result;
        };
        if(event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    }
</script>
</body>
</html>