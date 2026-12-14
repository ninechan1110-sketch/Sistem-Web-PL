<?php
// ============================================================
// KONFIGURASI PENGIRIMAN EMAIL (SMTP)
// Isi sesuai akun email pengirim. JANGAN dibagikan / diunggah ke GitHub.
// ============================================================
define('SMTP_HOST',       'smtp.gmail.com');
define('SMTP_PORT',       587);                       // 587 = STARTTLS
define('SMTP_USER',       'febbynurwidya@gmail.com');     // <-- ganti: alamat email pengirim
define('SMTP_PASS',       'mzii mkvp uzvl xjvz');     // <-- ganti: App Password 16 karakter (bukan password login Gmail)
define('SMTP_FROM_EMAIL', 'febbynurwidya@gmail.com');     // biasanya sama dengan SMTP_USER
define('SMTP_FROM_NAME',  'BRMP Lab System');
