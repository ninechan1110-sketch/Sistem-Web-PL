<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun | BRMP LAB</title>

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
            background: url("assets/img/hero.jpg") center center no-repeat;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px 15px;
            position: relative;
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(15, 118, 110, 0.82), rgba(15, 23, 42, 0.9));
            z-index: 1;
        }

        .card-register {
            position: relative;
            width: 980px;
            background: #ffffff;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: cardEntrance 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: transform;
        }

        @keyframes cardEntrance {
            from { opacity: 0; transform: translateY(30px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .form-progress-wrap {
            height: 6px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .form-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #0f766e, #2dd4bf);
            border-radius: 10px;
            transition: width 0.35s ease;
        }

        .pwd-strength-wrap {
            height: 5px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 6px;
        }
        .pwd-strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 10px;
            transition: width 0.3s ease, background 0.3s ease;
        }

        .input-group.is-valid-field { border-color: #16a34a; }
        .input-group.is-invalid-field { border-color: #dc2626; }

        .btn-register { position: relative; overflow: hidden; }
        .ripple-el {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,.5);
            transform: scale(0);
            animation: rippleAnim .6s linear;
            pointer-events: none;
        }
        @keyframes rippleAnim {
            to { transform: scale(3); opacity: 0; }
        }

        .left-side {
            background: linear-gradient(160deg, #0f766e 0%, #115e59 100%);
            color: white;
            padding: 50px 40px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .left-side::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 180px;
            height: 180px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
        }

        .left-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .left-content h3 {
            font-weight: 700;
            font-size: 26px;
            line-height: 1.3;
        }

        .feature-item {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
            padding: 12px 20px;
            border-radius: 50px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13.5px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .feature-item:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: translateX(6px);
        }

        .feature-item i {
            color: #2dd4bf;
            font-size: 16px;
        }

        .right-side {
            padding: 45px 50px;
            max-height: 90vh;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .form-title {
            color: #0f172a;
            font-weight: 700;
            font-size: 26px;
        }

        .form-subtitle {
            color: #64748b;
            font-size: 13.5px;
        }

        .input-group {
            border-radius: 50px !important;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            overflow: hidden;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .input-group-text {
            background-color: transparent;
            border: none;
            color: #0f766e;
            padding-left: 20px;
            padding-right: 12px;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .input-group-text.pwd-btn {
            cursor: pointer;
            color: #94a3b8;
            padding-right: 20px;
            padding-left: 12px;
            transition: color 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .input-group-text.pwd-btn:hover {
            color: #0f766e;
        }

        .form-control {
            height: 48px;
            border: none;
            font-size: 13.5px;
            background-color: transparent;
            padding-right: 20px;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        input[type="file"].form-control {
            padding-top: 11px;
            cursor: pointer;
        }

        .form-control:focus {
            background-color: transparent;
            box-shadow: none;
        }

        .input-group:focus-within {
            border-color: #0f766e;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.12);
        }

        .input-group:focus-within .input-group-text {
            color: #0f766e;
        }

        .btn-register {
            background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
            color: white;
            height: 50px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(15, 118, 110, 0.25);
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
        }

        .btn-register:hover {
            background: linear-gradient(135deg, #115e59 0%, #0f766e 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 118, 110, 0.35);
            color: white;
        }

        .link-login {
            color: #0f766e;
            transition: color 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .link-login:hover {
            color: #115e59;
            text-decoration: underline !important;
        }

        .right-side::-webkit-scrollbar {
            width: 6px;
        }
        .right-side::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        @media (max-width: 992px) {
            .card-register {
                width: 100%;
                border-radius: 20px;
            }
            .right-side {
                padding: 30px 25px;
                max-height: none;
            }
        }
    </style>
</head>
<body>

<div class="overlay"></div>

<div class="card-register">
    <div class="row g-0">
        
        <!-- SIDE LEFT: INFO BANNER -->
        <div class="col-lg-5 d-none d-lg-block">
            <div class="left-side">
                <div>
                    <div class="left-brand mb-4">
                        <i class="fa-solid fa-flask-vial"></i>
                        <span>KRYPTON</span>
                    </div>

                    <div class="left-content mt-4">
                        <h3 class="mb-3">Konektivitas Registrasi, Informasi & Pelaporan Laboratorium Terpadu Online</h3>
                        <p class="small opacity-75 mb-4">Buat akun untuk mengakses pendaftaran sampel, melacak status pengujian, dan mengunduh laporan hasil secara digital.</p>
                    </div>

                    <div class="mt-4">
                        <div class="feature-item">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Pengajuan Uji Praktis & Cepat</span>
                        </div>
                        <div class="feature-item">
                            <i class="fa-solid fa-chart-line"></i>
                            <span>Tracking Tahapan Sampel Real-time</span>
                        </div>
                        <div class="feature-item">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>Unduh LHU PDF Resmi</span>
                        </div>
                        <div class="feature-item">
                            <i class="fa-solid fa-star"></i>
                            <span>Integrasi Survei Kepuasan</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-top border-white-50 text-center text-white-50 small">
                    &copy; <?= date('Y'); ?> BRMP Kementan RI. All Rights Reserved.
                </div>
            </div>
        </div>

        <!-- SIDE RIGHT: FORM REGISTRASI -->
        <div class="col-lg-7">
            <div class="right-side">
                
                <div class="mb-4">
                    <h3 class="form-title mb-1">Daftar Akun Baru</h3>
                    <p class="form-subtitle">Lengkapi formulir di bawah ini untuk membuat akun baru.</p>
                </div>

                <!-- PROGRESS KELENGKAPAN FORM -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-secondary" style="font-size: 11.5px;">Kelengkapan Formulir</span>
                        <span class="fw-semibold text-success" id="progressPercent" style="font-size: 11.5px;">0%</span>
                    </div>
                    <div class="form-progress-wrap">
                        <div class="form-progress-bar" id="formProgressBar"></div>
                    </div>
                </div>

                <form action="auth/register_proses.php" method="POST" enctype="multipart/form-data" id="formRegister">
                    
                    <div class="row g-3">
                        <!-- 1. Nama Lengkap -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small text-dark ps-2">Nama Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                                <input type="text" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
                            </div>
                        </div>

                        <!-- 2. Instansi / Perusahaan -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Instansi/Perusahaan/Kampus</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-building"></i></span>
                                <input type="text" name="instansi" class="form-control" placeholder="Nama Instansi/Perusahaan/Kampus" required>
                            </div>
                        </div>

                        <!-- 3. Pekerjaan -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Pekerjaan</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-briefcase"></i></span>
                                <input type="text" name="pekerjaan" class="form-control" placeholder="Contoh: Dosen / Peneliti" required>
                            </div>
                        </div>

                        <!-- 4. Email -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Email Aktif</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                        </div>

                        <!-- 5. Nomor HP -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Nomor WhatsApp / HP</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                            </div>
                        </div>

                        <!-- 6. Alamat -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small text-dark ps-2">Alamat Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                                <input type="text" name="alamat" class="form-control" placeholder="Masukkan alamat domisili/instansi" required>
                            </div>
                        </div>

                        <!-- 7. Bukti Identitas (Upload KTP) -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small text-dark ps-2 d-flex justify-content-between align-items-center">
                                <span>Upload Bukti Foto / Scan KTP <span class="text-danger">*</span></span>
                                <span class="text-muted fw-normal" style="font-size: 11px;">Maks. 2MB (JPG, PNG, PDF)</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                                <input type="file" name="foto_ktp" id="inputFotoKtp" class="form-control" accept=".jpg,.jpeg,.png,.pdf" onchange="previewKTP(this)" required>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 ps-2">
                                <small class="text-muted" style="font-size: 11px;">Unggah identitas resmi sebagai bukti autentik pendaftaran.</small>
                                <small id="ktpFileHelp" class="text-teal fw-semibold" style="font-size: 11px;"></small>
                            </div>
                            <!-- Container Preview File KTP -->
                            <div id="ktpPreviewContainer" class="d-none mt-2 ps-2">
                                <div class="p-2 border rounded-3 bg-light d-inline-flex align-items-center gap-2">
                                    <img id="ktpPreviewImg" src="" alt="Preview KTP" style="max-height: 65px; border-radius: 6px; object-fit: contain;">
                                    <div id="ktpPdfPreview" class="d-none align-items-center gap-2 text-danger">
                                        <i class="fa-solid fa-file-pdf fa-2x"></i>
                                        <span class="small fw-semibold text-dark" id="ktpFileName">Dokumen PDF Terpilih</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2 py-0 px-2" onclick="removeKtpFile()" title="Hapus File"><i class="fa-solid fa-xmark"></i></button>
                                </div>
                            </div>
                        </div>

                        <!-- 8. Username (Diberikan onkeyup langsung agar pasti terpanggil) -->
                        <div class="col-md-12">
                            <label class="form-label fw-semibold small text-dark ps-2">Username Akun</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-at"></i></span>
                                <input type="text" name="username" id="inputUsername" class="form-control" placeholder="Contoh: febby23" onkeyup="cekUsername(this.value)" required>
                            </div>
                            <!-- Peringatan Live Check Username -->
                            <small id="usernameCheckStatus" class="d-none fw-semibold ps-2 mt-1" style="font-size: 11.5px;"></small>
                        </div>

                        <!-- 9. Password -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                                <input type="password" id="inputPassword" name="password" class="form-control" placeholder="Password" required>
                                <span class="input-group-text pwd-btn" onclick="togglePassword('inputPassword', 'iconPwd1')">
                                    <i class="fa-solid fa-eye" id="iconPwd1"></i>
                                </span>
                            </div>
                            <div class="pwd-strength-wrap">
                                <div class="pwd-strength-bar" id="pwdStrengthBar"></div>
                            </div>
                            <small class="text-secondary" id="pwdStrengthLabel" style="font-size: 11px;">&nbsp;</small>
                        </div>

                        <!-- 10. Konfirmasi Password -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small text-dark ps-2">Konfirmasi Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-shield-halved"></i></span>
                                <input type="password" id="inputConfirmPassword" name="konfirmasi_password" class="form-control" placeholder="Ulangi Password" onkeyup="checkPasswordMatch()" required>
                                <span class="input-group-text pwd-btn" onclick="togglePassword('inputConfirmPassword', 'iconPwd2')">
                                    <i class="fa-solid fa-eye" id="iconPwd2"></i>
                                </span>
                            </div>
                        </div>

                        <!-- PESAN PERINGATAN KECOCOKAN PASSWORD -->
                        <div class="col-12 mt-1 ps-2">
                            <small id="pwdMatchStatus" class="d-none fw-semibold" style="font-size: 11.5px;"></small>
                        </div>

                        <!-- SUBMIT BUTTON -->
                        <div class="col-md-12 mt-4">
                            <button type="submit" name="register" class="btn btn-register w-100" id="btnRegister">
                                <span id="btnRegisterText"><i class="fa-solid fa-user-plus me-2"></i> Buat Akun Sekarang</span>
                            </button>
                        </div>
                    </div>

                    <div class="text-center mt-4 pt-2 text-secondary small">
                        Sudah memiliki akun terdaftar? 
                        <a href="login.php" class="text-decoration-none fw-bold link-login">Login Sekarang</a>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// FUNGSI LIVE CHECK USERNAME (LANGSUNG JALAN SAAT DIKETIK)
function cekUsername(username) {
    const usernameStatus = document.getElementById('usernameCheckStatus');
    const btnRegister = document.getElementById('btnRegister');

    username = username.trim();

    if (username.length === 0) {
        usernameStatus.classList.add('d-none');
        btnRegister.style.pointerEvents = 'auto';
        btnRegister.style.opacity = '1';
        return;
    }

    fetch('cek_username.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'username=' + encodeURIComponent(username)
    })
    .then(response => response.text())
    .then(data => {
        usernameStatus.classList.remove('d-none');
        if (data.trim() === 'ada') {
            usernameStatus.style.color = '#dc2626';
            usernameStatus.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> Username sudah digunakan orang lain!';
            btnRegister.style.pointerEvents = 'none';
            btnRegister.style.opacity = '0.6';
        } else {
            usernameStatus.style.color = '#16a34a';
            usernameStatus.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Username tersedia!';
            btnRegister.style.pointerEvents = 'auto';
            btnRegister.style.opacity = '1';
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// PREVIEW DAN VALIDASI UPLOAD KTP
function previewKTP(input) {
    const previewContainer = document.getElementById('ktpPreviewContainer');
    const previewImg = document.getElementById('ktpPreviewImg');
    const pdfPreview = document.getElementById('ktpPdfPreview');
    const ktpFileName = document.getElementById('ktpFileName');
    const ktpFileHelp = document.getElementById('ktpFileHelp');

    if (!input.files || !input.files[0]) {
        previewContainer.classList.add('d-none');
        ktpFileHelp.textContent = '';
        return;
    }

    const file = input.files[0];
    const maxBytes = 2 * 1024 * 1024; // 2MB

    if (file.size > maxBytes) {
        alert('Ukuran file KTP terlalu besar! Maksimal 2MB.');
        input.value = '';
        previewContainer.classList.add('d-none');
        ktpFileHelp.textContent = '';
        const group = input.closest('.input-group');
        if (group) {
            group.classList.remove('is-valid-field');
            group.classList.add('is-invalid-field');
        }
        return;
    }

    const fileExt = file.name.split('.').pop().toLowerCase();
    const allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!allowed.includes(fileExt)) {
        alert('Format file KTP tidak didukung! Harap unggah format JPG, PNG, atau PDF.');
        input.value = '';
        previewContainer.classList.add('d-none');
        ktpFileHelp.textContent = '';
        const group = input.closest('.input-group');
        if (group) {
            group.classList.remove('is-valid-field');
            group.classList.add('is-invalid-field');
        }
        return;
    }

    const fileSizeKB = (file.size / 1024).toFixed(1) + ' KB';
    ktpFileHelp.textContent = file.name + ' (' + fileSizeKB + ')';

    previewContainer.classList.remove('d-none');
    if (fileExt === 'pdf') {
        previewImg.classList.add('d-none');
        pdfPreview.classList.remove('d-none');
        pdfPreview.classList.add('d-flex');
        ktpFileName.textContent = file.name + ' (' + fileSizeKB + ')';
    } else {
        pdfPreview.classList.add('d-none');
        pdfPreview.classList.remove('d-flex');
        previewImg.classList.remove('d-none');
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

function removeKtpFile() {
    const input = document.getElementById('inputFotoKtp');
    input.value = '';
    document.getElementById('ktpPreviewContainer').classList.add('d-none');
    document.getElementById('ktpFileHelp').textContent = '';
    const group = input.closest('.input-group');
    if (group) {
        group.classList.remove('is-valid-field');
        group.classList.add('is-invalid-field');
    }
    const event = new Event('change');
    input.dispatchEvent(event);
}

// FITUR SHOW/HIDE PASSWORD DENGAN IKON MATA
function togglePassword(inputId, iconId) {
    const pwdInput = document.getElementById(inputId);
    const pwdIcon = document.getElementById(iconId);

    if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        pwdIcon.classList.remove('fa-eye');
        pwdIcon.classList.add('fa-eye-slash');
    } else {
        pwdInput.type = 'password';
        pwdIcon.classList.remove('fa-eye-slash');
        pwdIcon.classList.add('fa-eye');
    }
}

// FITUR CEK KECOCOKAN PASSWORD REAL-TIME
function checkPasswordMatch() {
    const pwd = document.getElementById('inputPassword').value;
    const confirmPwd = document.getElementById('inputConfirmPassword').value;
    const statusText = document.getElementById('pwdMatchStatus');

    if (confirmPwd.length === 0) {
        statusText.classList.add('d-none');
        return;
    }

    statusText.classList.remove('d-none');
    if (pwd === confirmPwd) {
        statusText.style.color = '#16a34a';
        statusText.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Password cocok!';
    } else {
        statusText.style.color = '#dc2626';
        statusText.innerHTML = '<i class="fa-solid fa-circle-xmark me-1"></i> Password tidak cocok, harap periksa kembali.';
    }
}

document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('formRegister');
    var requiredInputs = Array.from(form.querySelectorAll('.form-control[required]'));
    var btnRegister = document.getElementById('btnRegister');

    // ---------- PROGRESS KELENGKAPAN FORM ----------
    function updateFormProgress() {
        var filled = requiredInputs.filter(function (el) { return el.value.trim().length > 0; }).length;
        var pct = Math.round((filled / requiredInputs.length) * 100);
        document.getElementById('formProgressBar').style.width = pct + '%';
        document.getElementById('progressPercent').textContent = pct + '%';
    }

    // ---------- VALIDASI REAL-TIME PER INPUT ----------
    requiredInputs.forEach(function (input) {
        var handleValChange = function () {
            var group = input.closest('.input-group');
            if (input.value.trim().length > 0) {
                if (group) {
                    group.classList.add('is-valid-field');
                    group.classList.remove('is-invalid-field');
                }
            } else {
                if (group) group.classList.remove('is-valid-field');
            }
            updateFormProgress();
        };

        input.addEventListener('input', handleValChange);
        input.addEventListener('change', handleValChange);

        input.addEventListener('blur', function () {
            var group = input.closest('.input-group');
            if (input.value.trim().length === 0) {
                if (group) {
                    group.classList.add('is-invalid-field');
                    group.classList.remove('is-valid-field');
                }
            }
        });
    });

    // ---------- METERAN KEKUATAN PASSWORD ----------
    var pwdInput = document.getElementById('inputPassword');
    var strengthBar = document.getElementById('pwdStrengthBar');
    var strengthLabel = document.getElementById('pwdStrengthLabel');

    pwdInput.addEventListener('input', function () {
        var val = pwdInput.value;
        var score = 0;
        if (val.length >= 6) score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        var pct = (score / 5) * 100;
        var color = '#dc2626';
        var label = 'Lemah';

        if (val.length === 0) {
            pct = 0; label = '';
        } else if (score <= 2) {
            color = '#dc2626'; label = 'Lemah';
        } else if (score <= 3) {
            color = '#d97706'; label = 'Sedang';
        } else if (score === 4) {
            color = '#0f766e'; label = 'Kuat';
        } else {
            color = '#16a34a'; label = 'Sangat Kuat';
        }

        strengthBar.style.width = pct + '%';
        strengthBar.style.background = color;
        strengthLabel.textContent = label;
        strengthLabel.style.color = color;
    });

    // ---------- RIPPLE EFFECT ----------
    btnRegister.addEventListener('click', function (e) {
        var rect = btnRegister.getBoundingClientRect();
        var ripple = document.createElement('span');
        var size = Math.max(rect.width, rect.height);
        ripple.className = 'ripple-el';
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
        ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
        btnRegister.appendChild(ripple);
        setTimeout(function () { ripple.remove(); }, 600);
    });

    // ---------- LOADING STATE & VALIDASI SUBMIT ----------
    form.addEventListener('submit', function (e) {
        const pwd = document.getElementById('inputPassword').value;
        const confirmPwd = document.getElementById('inputConfirmPassword').value;

        if (pwd !== confirmPwd) {
            e.preventDefault();
            alert('Password dan Konfirmasi Password tidak cocok! Harap periksa kembali.');
            return;
        }

        const ktpInput = document.getElementById('inputFotoKtp');
        if (!ktpInput.files || ktpInput.files.length === 0) {
            e.preventDefault();
            alert('Harap pilih dan unggah bukti Foto/Scan KTP Anda!');
            ktpInput.focus();
            return;
        }

        var btnText = document.getElementById('btnRegisterText');
        
        btnRegister.style.pointerEvents = 'none';
        btnRegister.style.opacity = '0.8';
        btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Memproses...';
    });

});
</script>

</body>
</html>