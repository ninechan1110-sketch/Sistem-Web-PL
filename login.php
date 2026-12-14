<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | BRMP LAB</title>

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
            /* GRADASI WARNA TOSKA LEMBUT YANG ELEGAN */
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 50%, #115e59 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* ---------- BACKGROUND SHAPES MENGAMBANG ---------- */
        .bg-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            z-index: 1;
            animation: floatShape 8s ease-in-out infinite;
        }
        .bg-shape.s1 { width: 260px; height: 260px; top: -80px; left: -80px; animation-delay: 0s; }
        .bg-shape.s2 { width: 180px; height: 180px; bottom: -60px; right: -60px; animation-delay: 1.5s; }
        .bg-shape.s3 { width: 110px; height: 110px; top: 60%; left: 8%; animation-delay: 3s; }
        .bg-shape.s4 { width: 90px; height: 90px; top: 12%; right: 12%; animation-delay: 4.5s; }
        @keyframes floatShape {
            0%, 100% { transform: translateY(0) translateX(0); }
            50% { transform: translateY(-25px) translateX(15px); }
        }

        /* ---------- ENTRANCE ANIMATION ---------- */
        @keyframes cardEntrance {
            from { opacity: 0; transform: translateY(30px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .login-box {
            animation: cardEntrance 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ---------- SHAKE ALERT ---------- */
        @keyframes shakeAlert {
            10%, 90% { transform: translateX(-2px); }
            20%, 80% { transform: translateX(4px); }
            30%, 50%, 70% { transform: translateX(-7px); }
            40%, 60% { transform: translateX(7px); }
        }
        .alert-shake {
            animation: shakeAlert 0.6s cubic-bezier(0.36, 0.07, 0.19, 0.97);
        }

        /* ---------- VALIDASI REAL-TIME ---------- */
        .input-group.is-valid-field {
            border-color: #16a34a;
        }
        .input-group.is-invalid-field {
            border-color: #dc2626;
        }

        /* ---------- RIPPLE PADA TOMBOL ---------- */
        .btn-login { position: relative; overflow: hidden; }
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

        .login-box {
            position: relative;
            width: 440px;
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .logo-wrapper {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo-icon {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
            color: white;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 12px;
            box-shadow: 0 8px 16px rgba(15, 118, 110, 0.25);
        }

        .logo-wrapper h2 {
            color: #0f172a;
            font-weight: 700;
            font-size: 24px;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .logo-wrapper p {
            color: #64748b;
            font-size: 13px;
        }

        /* STYLING INPUT GROUP BENTUK OVAL / PILL */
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

        /* BUTTON LOGIN BENTUK OVAL */
        .btn-login {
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

        .btn-login:hover {
            background: linear-gradient(135deg, #115e59 0%, #0f766e 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 118, 110, 0.35);
            color: white;
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .form-check-input:checked {
            background-color: #0f766e;
            border-color: #0f766e;
        }

        .link-register {
            color: #0f766e;
            transition: color 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .link-register:hover {
            color: #115e59;
            text-decoration: underline !important;
        }

        @media (max-width: 480px) {
            .login-box {
                padding: 35px 22px;
                border-radius: 20px;
            }
        }
    </style>
</head>

<body>

<!-- BACKGROUND SHAPES -->
<div class="bg-shape s1"></div>
<div class="bg-shape s2"></div>
<div class="bg-shape s3"></div>
<div class="bg-shape s4"></div>

<div class="login-box">

    <!-- HEADER BRANDING LOGO -->
    <div class="logo-wrapper">
        <div class="logo-icon">
            <i class="fa-solid fa-flask-vial"></i>
        </div>
        <h2>KRYPTON</h2>
        <p class="mb-0">Konektivitas Registrasi, Informasi & Pelaporan Laboratorium Terpadu Online</p>
    </div>

    <!-- ALERT NOTIFIKASI JIKA GAGAL / KOSONG -->
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'gagal') : ?>
        <div class="alert alert-danger alert-shake border-0 rounded-3 py-2 px-3 text-center mb-4 d-flex align-items-center justify-content-center gap-2" id="loginAlert" style="font-size: 13px; background-color: #fef2f2; color: #dc2626;">
            <i class="fa-solid fa-circle-xmark fs-6"></i>
            <span>Username atau Password salah!</span>
        </div>
    <?php elseif (isset($_GET['pesan']) && $_GET['pesan'] == 'kosong') : ?>
        <div class="alert alert-warning alert-shake border-0 rounded-3 py-2 px-3 text-center mb-4 d-flex align-items-center justify-content-center gap-2" id="loginAlert" style="font-size: 13px; background-color: #fffbeb; color: #d97706;">
            <i class="fa-solid fa-triangle-exclamation fs-6"></i>
            <span>Harap isi username dan password!</span>
        </div>
    <?php endif; ?>

    <form action="auth/login_proses.php" method="POST" id="loginForm">

        <!-- INPUT USERNAME OVAL -->
        <div class="mb-3">
            <label class="form-label fw-semibold small text-dark mb-1 ps-2">Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    required>
            </div>
        </div>

        <!-- INPUT PASSWORD OVAL DENGAN MATA INTIP -->
        <div class="mb-3">
            <label class="form-label fw-semibold small text-dark mb-1 ps-2">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                <input
                    type="password"
                    name="password"
                    class="form-control"
                    id="password"
                    placeholder="Masukkan password"
                    required>

                <span class="input-group-text pwd-btn" onclick="showPassword()">
                    <i class="fa-solid fa-eye" id="icon"></i>
                </span>
            </div>
        </div>

        <!-- REMEMBER ME -->
        <div class="d-flex justify-content-between align-items-center mb-4 ps-1">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember" style="cursor: pointer;">
                <label class="form-check-label small text-secondary" for="remember" style="cursor: pointer; user-select: none;">
                    Ingat Saya
                </label>
            </div>
        </div>

        <!-- SUBMIT BUTTON OVAL -->
        <button type="submit" name="login" class="btn btn-login w-100" id="btnLogin">
            <span id="btnLoginText"><i class="fa-solid fa-right-to-bracket me-2"></i> Masuk Sekarang</span>
        </button>

        <!-- LINK DAFTAR AKUN -->
        <div class="text-center mt-4 pt-2 text-secondary small">
            Belum memiliki akun? 
            <a href="register.php" class="text-decoration-none fw-bold link-register">Daftar Sekarang</a>
        </div>

    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// FITUR SHOW/HIDE PASSWORD
function showPassword(){
    let pass = document.getElementById("password");
    let icon = document.getElementById("icon");

    if(pass.type === "password"){
        pass.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        pass.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}

document.addEventListener('DOMContentLoaded', function () {

    // ---------- AUTO-DISMISS ALERT ----------
    var alertBox = document.getElementById('loginAlert');
    if (alertBox) {
        setTimeout(function () {
            alertBox.style.transition = 'opacity .5s ease, transform .5s ease';
            alertBox.style.opacity = '0';
            alertBox.style.transform = 'translateY(-8px)';
            setTimeout(function () { alertBox.remove(); }, 500);
        }, 4000);
    }

    // ---------- VALIDASI REAL-TIME INPUT ----------
    document.querySelectorAll('.form-control').forEach(function (input) {
        input.addEventListener('input', function () {
            var group = input.closest('.input-group');
            if (input.value.trim().length > 0) {
                group.classList.add('is-valid-field');
                group.classList.remove('is-invalid-field');
            } else {
                group.classList.remove('is-valid-field');
            }
        });
        input.addEventListener('blur', function () {
            var group = input.closest('.input-group');
            if (input.value.trim().length === 0 && input.required) {
                group.classList.add('is-invalid-field');
                group.classList.remove('is-valid-field');
            }
        });
    });

    // ---------- RIPPLE EFFECT ----------
    var btnLogin = document.getElementById('btnLogin');
    btnLogin.addEventListener('click', function (e) {
        var rect = btnLogin.getBoundingClientRect();
        var ripple = document.createElement('span');
        var size = Math.max(rect.width, rect.height);
        ripple.className = 'ripple-el';
        ripple.style.width = ripple.style.height = size + 'px';
        ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
        ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
        btnLogin.appendChild(ripple);
        setTimeout(function () { ripple.remove(); }, 600);
    });

    // ---------- LOADING STATE SAAT SUBMIT ----------
    var loginForm = document.getElementById('loginForm');
    loginForm.addEventListener('submit', function () {
        var username = loginForm.querySelector('[name="username"]').value.trim();
        var password = loginForm.querySelector('[name="password"]').value.trim();
        if (username.length === 0 || password.length === 0) return;

        var btnText = document.getElementById('btnLoginText');
        btnLogin.disabled = true;
        btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Memproses...';
    });

});
</script>

</body>
</html>