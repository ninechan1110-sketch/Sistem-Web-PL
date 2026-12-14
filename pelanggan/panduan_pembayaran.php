<?php
session_start();
include "../config/koneksi.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panduan Pembayaran | BRMP LAB</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #f8fafc; color: #1e293b; min-height: 100vh; }
        .navbar-custom { background: #0f766e; padding: 12px 25px; }
        .card-custom { background: white; border: none; border-radius: 18px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,.05); }
        .text-teal { color: #0f766e !important; }
        
        /* Styling Tombol Kembali di Bawah */
        .btn-back-bottom {
            background: #0f766e;
            color: white;
            font-weight: 600;
            border-radius: 50px;
            padding: 10px 25px;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(15, 118, 110, 0.2);
        }
        .btn-back-bottom:hover {
            background: #115e59;
            color: white;
            transform: translateY(-2px);
        }

        /* Styling Step Card ala Infografis */
        .step-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
            height: 100%;
            transition: .3s ease;
            position: relative;
            overflow: hidden;
        }
        .step-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(15, 118, 110, 0.1);
            border-color: #0f766e;
        }
        .step-number {
            position: absolute;
            top: 0;
            right: 0;
            background: #0f766e;
            color: white;
            font-weight: 700;
            font-size: 12px;
            padding: 6px 14px;
            border-bottom-left-radius: 12px;
        }
        .nav-pills .nav-link {
            color: #0f766e;
            background: #f0fdfa;
            font-weight: 600;
            border-radius: 50px;
            padding: 10px 25px;
            border: 1px solid #ccfbf1;
            transition: .3s;
        }
        .nav-pills .nav-link.active {
            color: white !important;
            background: #0f766e !important;
            box-shadow: 0 4px 12px rgba(15, 118, 110, 0.25);
        }
    </style>
</head>
<body>

    <!-- NAVBAR BERSIH HANYA DENGAN LOGO -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm">
        <div class="container-fluid d-flex align-items-center">
            <a class="navbar-brand py-0 d-flex align-items-center" href="dashboard.php" style="height: 45px; overflow: visible; position: relative; top: -2px;">
                <img src="../assets/img/logo-dashboard2.png" alt="Logo BRMP" style="height: 45px !important; width: auto !important; transform: scale(2.2); transform-origin: left center; filter: drop-shadow(0px 0px 2px rgba(255, 255, 255, 0.9)); margin-left: 10px;">
            </a>
        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                
                <div class="card-custom mb-4">
                    <div class="text-center mb-4">
                        <span class="badge bg-teal text-white px-3 py-2 rounded-pill mb-2" style="background:#0f766e;">Informasi Resmi</span>
                        <h2 class="fw-bold text-dark">Panduan Pembayaran Layanan Pengujian</h2>
                        <p class="text-muted">Pilih metode bank di bawah ini untuk melihat langkah-langkah pembayaran secara interaktif.</p>
                    </div>

                    <div class="alert alert-warning border-0 rounded-3 p-3 mb-4 small">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i> 
                        <strong>Catatan Penting:</strong> Lakukan pembayaran hanya setelah Anda menerima nomor billing/tagihan resmi dari pengelola laboratorium, lalu unggah bukti transfer pada menu riwayat pengajuan Anda.
                    </div>

                    <!-- TAB NAVIGASI PILIHAN BANK -->
                    <ul class="nav nav-pills justify-content-center gap-2 mb-5" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="pills-bni-tab" data-bs-toggle="pill" data-bs-target="#pills-bni" type="button" role="tab">
                                <i class="fa-solid fa-building-columns me-2"></i>Bank BNI
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="pills-atm-tab" data-bs-toggle="pill" data-bs-target="#pills-atm" type="button" role="tab">
                                <i class="fa-solid fa-credit-card me-2"></i>Mesin ATM Umum
                            </button>
                        </li>
                    </ul>

                    <!-- KONTEN TAB -->
                    <div class="tab-content mb-5" id="pills-tabContent">
                        
                        <!-- TAB BNI -->
                        <div class="tab-pane fade show active" id="pills-bni" role="tabpanel">
                            <div class="text-center mb-4">
                                <h5 class="fw-bold text-dark"><i class="fa-solid fa-mobile-screen text-teal me-2"></i>Langkah Pembayaran via BNI Mobile / ATM</h5>
                                <p class="text-muted small">Ikuti 4 tahapan praktis berikut untuk menyelesaikan tagihan melalui BNI.</p>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">01</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-right-to-bracket"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Login Aplikasi</h6>
                                        <p class="text-secondary small mb-0">Buka aplikasi BNI Mobile Banking Anda lalu masukkan MPIN.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">02</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-list-check"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Menu Pembayaran</h6>
                                        <p class="text-secondary small mb-0">Pilih menu <strong>Bayar & Beli</strong>, lalu klik opsi <strong>Lihat Semua</strong>.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">03</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Penerimaan Negara</h6>
                                        <p class="text-secondary small mb-0">Cari dan pilih kategori <strong>Penerimaan Negara</strong> / Billing.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">04</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-circle-check"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Masukkan Nomor</h6>
                                        <p class="text-secondary small mb-0">Ketik nomor tagihan/billing, konfirmasi nominal, dan selesaikan transaksi.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB ATM UMUM -->
                        <div class="tab-pane fade" id="pills-atm" role="tabpanel">
                            <div class="text-center mb-4">
                                <h5 class="fw-bold text-dark"><i class="fa-solid fa-credit-card text-teal me-2"></i>Langkah Pembayaran via Mesin ATM</h5>
                                <p class="text-muted small">Panduan umum transaksi menggunakan kartu ATM bank apa saja.</p>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">01</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-id-card"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Masukkan Kartu</h6>
                                        <p class="text-secondary small mb-0">Masukkan kartu ATM ke mesin, lalu pilih Bahasa Indonesia dan ketik PIN.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">02</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-bars-progress"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Menu Transaksi</h6>
                                        <p class="text-secondary small mb-0">Pilih menu <strong>Transaksi Lainnya</strong> > pilih opsi <strong>Transfer / Pembayaran</strong>.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">03</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-keyboard"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Ketik Kode Tagihan</h6>
                                        <p class="text-secondary small mb-0">Masukkan rekening tujuan atau kode billing resmi laboratorium.</p>
                                    </div>
                                </div>

                                <div class="col-md-6 col-lg-3">
                                    <div class="step-card">
                                        <div class="step-number">04</div>
                                        <div class="text-teal fs-3 mb-2"><i class="fa-solid fa-receipt"></i></div>
                                        <h6 class="fw-bold text-dark mb-1">Simpan Struk</h6>
                                        <p class="text-secondary small mb-0">Periksa detail layar, tekan <strong>Ya/Benar</strong>, lalu ambil struk ATM.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- TOMBOL KEMBALI DI BAGIAN BAWAH -->
                    <div class="text-center pt-3 border-top">
                        <a href="dashboard.php" class="btn btn-back-bottom text-decoration-none d-inline-flex align-items-center gap-2">
                            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
                        </a>
                    </div>

                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>