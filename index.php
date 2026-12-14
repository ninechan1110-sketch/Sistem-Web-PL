<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BRMP Lab System</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- AOS (Animate On Scroll) -->
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

<style>
  /* Penyesuaian khusus tampilan HP */
  @media (max-width: 767.98px) {
      .hero-section, section.hero, .hero {
          padding-top: 100px !important;
      }
      .hero-section h1, .hero h1, h1.display-4 {
          font-size: 1.8rem !important;
          line-height: 1.3 !important;
      }
      .hero h2 {
          font-size: 1.2rem !important;
          line-height: 1.4 !important;
      }
      .hero-section p, .hero p {
          font-size: 0.95rem !important;
      }
  }

  *{
      margin:0;
      padding:0;
      box-sizing:border-box;
      font-family:'Poppins',sans-serif;
  }

  body{
      overflow-x:hidden;
      scroll-behavior:smooth;
  }

  /*================ PRELOADER ================*/
  #preloader{
      position:fixed;
      inset:0;
      z-index:99999;
      background:#0f766e;
      display:flex;
      align-items:center;
      justify-content:center;
      transition:opacity .5s ease, visibility .5s ease;
  }
  #preloader.hide{
      opacity:0;
      visibility:hidden;
  }
  .preloader-spinner{
      width:55px;
      height:55px;
      border:5px solid rgba(255,255,255,.25);
      border-top-color:#fff;
      border-radius:50%;
      animation:spin .8s linear infinite;
  }
  @keyframes spin{
      to{ transform:rotate(360deg); }
  }

  /*================ SCROLL PROGRESS BAR ================*/
  #scroll-progress{
      position:fixed;
      top:0;
      left:0;
      height:3px;
      width:0%;
      background:#20c997;
      z-index:2000;
      transition:width .1s ease-out;
  }

  /*================ NAVBAR ================*/
  .navbar{
      background:#0f766e;
      box-shadow:0 5px 15px rgba(0,0,0,.15);
      padding:12px 0;
      transition:padding .3s ease, box-shadow .3s ease, background .3s ease;
  }
  .navbar.scrolled{
      background:#0b554e;
      padding:8px 0;
      box-shadow:0 8px 20px rgba(0,0,0,.2);
  }
  .navbar-brand{
      font-size:28px;
      font-weight:bold;
      color:#ffffff !important;
  }
  .nav-link{
      position:relative;
      color:#ffffff !important;
      margin-left:18px;
      font-weight:500;
      transition:color .25s ease;
  }
  .nav-link::after{
      content:"";
      position:absolute;
      left:0;
      bottom:-4px;
      width:0;
      height:2px;
      background:#20c997;
      transition:width .3s ease;
  }
  .nav-link:hover{
      color:#a7f3d0 !important;
  }
  .nav-link:hover::after,
  .nav-link.active::after{
      width:100%;
  }
  .nav-link.active{
      color:#a7f3d0 !important;
      font-weight:600;
  }

  .navbar-toggler {
      border-color: rgba(255,255,255,0.5);
  }
  .navbar-toggler-icon {
      filter: invert(1);
  }

  /*================ BACK TO TOP ================*/
  #backToTop{
      position:fixed;
      right:25px;
      bottom:25px;
      width:48px;
      height:48px;
      border-radius:50%;
      background:#0f766e;
      color:white;
      border:none;
      display:flex;
      align-items:center;
      justify-content:center;
      font-size:18px;
      opacity:0;
      visibility:hidden;
      transform:translateY(15px);
      transition:.3s ease;
      z-index:1500;
      box-shadow:0 6px 18px rgba(0,0,0,.2);
  }
  #backToTop.show{
      opacity:1;
      visibility:visible;
      transform:translateY(0);
  }
  #backToTop:hover{
      background:#115e59;
      transform:translateY(-4px);
  }

  /*================ RIPPLE BUTTON ================*/
  .btn-daftar{
      position:relative;
      overflow:hidden;
  }
  .ripple{
      position:absolute;
      border-radius:50%;
      background:rgba(255,255,255,.55);
      transform:scale(0);
      animation:ripple-anim .6s linear;
      pointer-events:none;
  }
  @keyframes ripple-anim{
      to{
          transform:scale(3);
          opacity:0;
      }
  }

  /*================ LIGHTBOX ZOOM ================*/
  .zoomable{
      cursor:zoom-in;
  }

  /*================ HERO BACKGROUND ULTRA SMOOTH ZOOM LOOP ================*/
  @keyframes smoothZoomLoop {
      0% {
          background-size: 100% auto;
          background-position: center center;
      }
      50% {
          background-size: 115% auto;
          background-position: center center;
      }
      100% {
          background-size: 100% auto;
          background-position: center center;
      }
  }

  /*================ HERO ================*/
  .hero{
      min-height:100vh;
      display:flex;
      align-items:center;
      background: linear-gradient(rgba(0,0,0,.55), rgba(0,0,0,.55)), url("assets/img/bg-lab.jpg");
      background-position: center;
      background-repeat: no-repeat;
      position: relative;
      overflow: hidden;
      /* Menggunakan ease-in-out dengan durasi 15 detik agar perpindahan ke titik awal terasa sangat halus dan tidak mengejutkan */
      animation: smoothZoomLoop 40s ease-in-out infinite;
  }
  .hero h1{
      color:white;
      font-size:60px;
      font-weight:700;
      margin-bottom:20px;
  }
  .hero h2{
      color: #ffffff;
      font-size: 24px;
      font-weight: 500;
      margin-bottom: 20px;
      line-height: 1.4;
  }
  .hero p{
      color:white;
      font-size:20px;
      margin-bottom:35px;
  }
  .btn-daftar{
      background:#0f766e;
      color:white;
      padding:14px 35px;
      border-radius:50px;
      text-decoration:none;
      transition:.3s;
  }
  .btn-daftar:hover{
      background:#115e59;
      color:white;
  }
  .hero-card{
      background:rgba(255,255,255,.15);
      backdrop-filter:blur(12px);
      padding:25px;
      border-radius:20px;
      transition:transform .4s ease, background .4s ease;
  }
  .hero-card:hover{
      transform:translateY(-8px);
      background:rgba(255,255,255,.22);
  }

  @media(max-width:992px){
      .hero{ text-align:center; }
      .hero h1{ font-size:40px; }
      .hero h2{ font-size:20px; }
      .hero-card{ margin-top:50px; }
  }

  /*================ ABOUT & CARDS ================*/
  #about{
      padding:100px 0;
  }
  #about img{
      transition:.4s;
  }
  #about img:hover{
      transform:scale(1.03);
  }
  
  .custom-card {
      transition: all 0.3s ease;
      border: 1px solid rgba(0,0,0,0.05);
  }
  .custom-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important;
  }

  .vision-mission-box {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      padding: 30px;
      height: 100%;
      border-top: 4px solid #0f766e;
  }

  .scrollable-misi {
      max-height: 135px;
      overflow-y: auto;
      padding-right: 5px;
  }
  .scrollable-misi::-webkit-scrollbar {
      width: 5px;
  }
  .scrollable-misi::-webkit-scrollbar-thumb {
      background-color: #cbd5e1;
      border-radius: 10px;
  }

  /*================ FOOTER ================*/
  footer{
      font-size:15px;
      background-color: #005A36;
  }
  footer h5{
      margin-bottom:20px;
  }
  footer a:hover{
      color:#20c997 !important;
  }

  /*================ MENU PANDUAN & VIDEO TAMBAHAN ================*/
  .nav-help-icon{
      display:inline-flex;
      align-items:center;
      gap:7px;
  }

  .nav-help-icon i{
      font-size:15px;
  }

  @media(max-width:991.98px){
      .nav-help-icon{
          display:flex;
          margin-left:18px;
      }
  }

</style>
</head>

<body>

<!-- PRELOADER -->
<div id="preloader">
  <div class="preloader-spinner"></div>
</div>

<!-- SCROLL PROGRESS -->
<div id="scroll-progress"></div>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg fixed-top" id="mainNavbar" style="padding-top: 8px; padding-bottom: 8px; overflow: visible !important;">
  <div class="container" style="position: relative; overflow: visible !important;">
    <a class="navbar-brand py-0 d-flex align-items-center" href="#" style="height: 85px;">
        <!-- Logo digeser ke kiri dengan left: -15px -->
        <img src="assets/img/logo-dashboard2.png" alt="Logo BRMP" style="height: 160px !important; width: auto !important; max-height: none !important; filter: drop-shadow(0px 0px 3px rgba(255, 255, 255, 0.9)); position: absolute; top: -38px; left: -300px; z-index: 1000;">
    </a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav ms-auto align-items-center" id="navMenu">
        <li class="nav-item"><a class="nav-link" href="#about">About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="register.php">Daftar</a></li>
        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>

        <!-- MENU TAMBAHAN: BUKU PANDUAN -->
        <li class="nav-item">
          <a class="nav-link nav-help-icon" href="assets/panduan/buku-panduan.pdf" target="_blank" title="Buku Panduan">
            <i class="fa-solid fa-book-open"></i>
            <span>Buku Panduan</span>
          </a>
        </li>

        <!-- MENU TAMBAHAN: VIDEO PENGGUNAAN WEBSITE -->
        <li class="nav-item">
          <a class="nav-link nav-help-icon"
            href="https://canva.link/e2qbg7dtu7wzfw6"
            target="_blank"
            title="Video Penggunaan Website">
            <i class="fa-solid fa-circle-play"></i>
            <span>Video</span>
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-7" data-aos="fade-right" data-aos-duration="800">
        <h1>KRYPTON</h1>
        <h2 class="text-white">Konektivitas Registrasi, Informasi & Pelaporan Laboratorium Terpadu Online</h2>
        <p>Mempermudah proses pengajuan layanan pengujian laboratorium, pemantauan status pengujian, serta pengunduhan hasil pengujian secara online.</p>
        <a href="register.php" class="btn-daftar" id="btnDaftar">Daftar Pengujian</a>
      </div>
      <div class="col-lg-5" data-aos="fade-left" data-aos-duration="800" data-aos-delay="150">
        <div class="hero-card text-center">
          <div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-lg mb-3">
            <img src="assets/img/laboran.jpeg" alt="Suasana Laboratorium BRMP" class="w-100 h-100 object-fit-cover">
          </div>
          <h3 class="text-white mt-3 mb-1" style="font-size: 20px; font-weight: 600;">KRYPTON</h3>
          <p class="text-white small mb-0">Cepat • Akurat • Transparan • Terintegrasi</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= ABOUT ================= -->
<section id="about" class="py-5 bg-light">
  <div class="container">

    <!-- 1. BAGIAN TENTANG BRMP -->
    <div class="row align-items-center d-flex flex-column flex-lg-row gy-4 mb-5">
      <div class="col-lg-6 order-2 order-lg-1 text-center" data-aos="zoom-in" data-aos-duration="700">
        <div id="carouselSertifikat" class="carousel slide rounded-4 shadow-sm" data-bs-ride="carousel">
          <div class="carousel-inner rounded-4">
            <div class="carousel-item active">
              <img src="assets/img/sertifikat-akreditasi.png" class="d-block w-100 zoomable" alt="Sertifikat Akreditasi LP-347-IDN" data-bs-toggle="modal" data-bs-target="#imgModalSertifikat">
            </div>
            <div class="carousel-item">
              <img src="assets/img/lampiran-akreditasi.png" class="d-block w-100 zoomable" alt="Lampiran Sertifikat Akreditasi LP-347-IDN" data-bs-toggle="modal" data-bs-target="#imgModalLampiran">
            </div>
          </div>
          <button class="carousel-control-prev" type="button" data-bs-target="#carouselSertifikat" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#carouselSertifikat" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
          </button>
          <div class="carousel-indicators">
            <button type="button" data-bs-target="#carouselSertifikat" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#carouselSertifikat" data-bs-slide-to="1"></button>
          </div>
        </div>
      </div>
      <div class="col-lg-6 order-1 order-lg-2" data-aos="fade-up" data-aos-duration="700">
        <h1 class="mt-2 fw-bold text-dark">Laboratorium Pengujian Pakan dan Bahan Pakan</h1>
        <h3 class="fw-semibold text-success">Laboratorium Pelayanan Kimia</h3>
        <p class="mt-3 text-secondary">
          Selamat datang di Laboratorium Pengujian Pakan Ternak, Bahan Pakan Ternak dan Cairan Rumen Balai Perakitan dan Pengujian Unggas dan Aneka Ternak. Di sini, kami berkomitmen untuk memberikan layanan terbaik dengan mengikuti standar internasional ISO 17025:2017. Ini berarti bahwa kami telah melalui proses akreditasi yang ketat untuk memastikan integritas, keandalan, dan kompetensi dalam setiap uji yang kami lakukan. 
        </p>
        <p class="text-secondary">
          Tim kami yang kompeten dan berdedikasi untuk memastikan kualitas pakan ternak dan bahan pakan ternak yang optimal untuk mendukung pertumbuhan dan kesehatan hewan ternak Anda. 
        </p>
        <div class="row mt-4">
          <div class="col-6">
            <h5 class="text-success fw-bold"><i class="fa-solid fa-bolt me-2"></i>Cepat</h5>
            <p class="text-muted small mb-0">Proses informasi dan pengujian lebih efisien.</p>
          </div>
          <div class="col-6">
            <h5 class="text-success fw-bold"><i class="fa-solid fa-eye me-2"></i>Transparan</h5>
            <p class="text-muted small mb-0">Status pengujian dapat dipantau secara real-time.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL LIGHTBOX SERTIFIKAT & LAMPIRAN -->
    <div class="modal fade" id="imgModalSertifikat" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-transparent">
          <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:10;"></button>
          <img src="assets/img/sertifikat-akreditasi.png" alt="Sertifikat Akreditasi LP-347-IDN" class="img-fluid rounded-3">
        </div>
      </div>
    </div>
    <div class="modal fade" id="imgModalLampiran" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-transparent">
          <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:10;"></button>
          <img src="assets/img/lampiran-akreditasi.png" alt="Lampiran Sertifikat Akreditasi LP-347-IDN" class="img-fluid rounded-3">
        </div>
      </div>
    </div>

    <hr class="my-5 opacity-25">

    <!-- 2. BAGIAN SEJARAH SINGKAT -->
    <div class="row justify-content-center mb-5">
      <div class="col-lg-10">
        <div class="text-center mb-4">
          <span class="text-success fw-bold text-uppercase">REKAM JEJAK</span>
          <h2 class="fw-bold text-dark mt-1 mb-2">Sejarah Singkat BRMP</h2>
          <p class="text-secondary">Perjalanan panjang instansi dalam mengawal sektor peternakan dan kesehatan hewan.</p>
        </div>
        
        <div class="row gy-3">
          <div class="col-md-4" data-aos="fade-up" data-aos-duration="600">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white custom-card border-top border-4 border-success">
              <h5 class="fw-bold text-dark mb-2"><i class="fa-solid fa-landmark text-success me-2"></i>Sejarah Singkat</h5>
              <p class="text-secondary small mb-0">BRMP Unggas berakar dari penggabungan dua lembaga penelitian peternakan legendaris di Bogor (LPP dan P3T) yang telah berdiri sejak tahun 1981.</p>
            </div>
          </div>
          <div class="col-md-4" data-aos="fade-up" data-aos-duration="600" data-aos-delay="150">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white custom-card border-top border-4 border-success">
              <h5 class="fw-bold text-dark mb-2"><i class="fa-solid fa-shuffle text-success me-2"></i>Transformasi Nama</h5>
              <p class="text-secondary small mb-0">Sempat dikenal sebagai BPSIUAT di bawah BSIP, instansi ini resmi bertransformasi menjadi Balai Perakitan dan Pengujian Unggas dan Aneka Ternak (BRMP Unggas) melalui Permentan No. 02 Tahun 2025.</p>
            </div>
          </div>
          <div class="col-md-4" data-aos="fade-up" data-aos-duration="600" data-aos-delay="300">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white custom-card border-top border-4 border-success">
              <h5 class="fw-bold text-dark mb-2"><i class="fa-solid fa-tasks text-success me-2"></i>Tugas & Fungsi</h5>
              <p class="text-secondary small mb-0">Berada di bawah Badan Perakitan dan Modernisasi Pertanian (BRMP), bertugas melaksanakan perakitan serta pengujian standar instrumen bidang perunggasan dan aneka ternak nasional.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. BAGIAN VISI & MISI -->
    <div class="row justify-content-center mb-5">
      <div class="col-lg-10">
        <div class="text-center mb-4">
          <span class="text-success fw-bold text-uppercase">ARAH & TUJUAN</span>
          <h2 class="fw-bold text-dark mt-1 mb-2">Visi & Misi</h2>
          <p class="text-secondary">Landasan strategis dan komitmen pembangunan nasional, pertanian, hingga tingkat balai.</p>
        </div>

        <div class="row gy-4">
          <!-- 1. Presiden & Wakil Presiden -->
          <div class="col-lg-6" data-aos="fade-right" data-aos-duration="600">
            <div class="vision-mission-box">
              <div class="d-flex align-items-center mb-3">
                <div class="bg-success text-white p-3 rounded-3 me-3">
                  <i class="fa-solid fa-flag fs-5"></i>
                </div>
                <h5 class="fw-bold mb-0 text-dark">Presiden & Wakil Presiden</h5>
              </div>
              <div class="mb-3">
                <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Visi</span>
                <p class="text-secondary small fst-italic mb-0">"Terwujudnya Indonesia Maju yang Berdaulat, Mandiri, dan Berkepribadian Berdasarkan Gotong Royong"</p>
              </div>
              <div>
                <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Misi</span>
                <div class="scrollable-misi">
                  <ol class="text-secondary small ps-3 mb-0">
                    <li class="mb-1">Peningkatan kualitas manusia Indonesia.</li>
                    <li class="mb-1">Struktur ekonomi yang produktif, merata dan berdaya saing.</li>
                    <li class="mb-1">Pembangunan yang merata dan berkeadilan.</li>
                    <li class="mb-1">Mencapai lingkungan hidup yang berkelanjutan.</li>
                    <li class="mb-1">Kemajuan budaya yang mencerminkan kepribadian bangsa.</li>
                    <li class="mb-1">Penegakan sistem hukum yang bebas korupsi, bermartabat dan terpercaya.</li>
                    <li class="mb-1">Perlindungan bagi segenap bangsa dan memberikan rasa aman.</li>
                    <li class="mb-1">Pengelolaan pemerintah yang bersih, efektif, dan terpercaya.</li>
                    <li class="mb-1">Sinergi pemerintah daerah dalam kerangka Negara Kesatuan.</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <!-- 2. Kementerian Pertanian -->
          <div class="col-lg-6" data-aos="fade-left" data-aos-duration="600">
            <div class="vision-mission-box">
              <div class="d-flex align-items-center mb-3">
                <div class="bg-success text-white p-3 rounded-3 me-3">
                  <i class="fa-solid fa-seedling fs-5"></i>
                </div>
                <h5 class="fw-bold mb-0 text-dark">Kementerian Pertanian</h5>
              </div>
              <div class="mb-3">
                <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Visi</span>
                <p class="text-secondary small fst-italic mb-0">“Pertanian yang maju, mandiri dan modern untuk terwujudnya Indonesia maju yang berdaulat, mandiri, dan berkepribadian”</p>
              </div>
              <div>
                <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Misi</span>
                <ul class="text-secondary small ps-3 mb-0">
                  <li class="mb-1">Mewujudkan ketahanan pangan nasional.</li>
                  <li class="mb-1">Meningkatkan nilai tambah dan daya saing pertanian.</li>
                  <li class="mb-1">Meningkatkan kualitas SDM dan prasarana Kementerian Pertanian.</li>
                </ul>
              </div>
            </div>
          </div>

          <!-- 3. Badan Perakitan & Modernisasi Pertanian (BRMP) -->
          <div class="col-12" data-aos="fade-up" data-aos-duration="600">
            <div class="vision-mission-box">
              <div class="row align-items-center">
                <div class="col-lg-4 border-end-lg pe-lg-4 mb-3 mb-lg-0">
                  <div class="d-flex align-items-center mb-3">
                    <div class="bg-success text-white p-3 rounded-3 me-3">
                      <i class="fa-solid fa-industry fs-5"></i>
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">Badan Perakitan & Modernisasi Pertanian</h5>
                  </div>
                  <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Visi</span>
                  <p class="text-secondary small fst-italic mb-0">“Mewujudkan Lembaga Unggul dalam Perekayasaan dan Perakitan Teknologi Pertanian Terapan Modern yang Inovatif”</p>
                </div>
                <div class="col-lg-8 ps-lg-4">
                  <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 mb-1">Misi</span>
                  <ol class="text-secondary small ps-3 mb-0">
                    <li class="mb-1">Melaksanakan perekayasaan dan perakitan teknologi pertanian terapan yang inovatif dan adaptif.</li>
                    <li class="mb-1">Mengembangkan prototipe/produk/model teknologi pertanian terapan yang mendukung produktivitas.</li>
                    <li class="mb-1">Meningkatkan kapasitas SDM dan kelembagaan dalam perekayasaan teknologi.</li>
                    <li class="mb-1">Memfasilitasi diseminasi dan pemanfaatan hasil perekayasaan kepada pelaku usaha.</li>
                    <li class="mb-1">Membangun kemitraan strategis dan jejaring inovasi dengan pemangku kepentingan.</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <hr class="my-5 opacity-25">

    <!-- 4. BAGIAN STRUKTUR ORGANISASI -->
    <div class="row text-center justify-content-center" data-aos="fade-up" data-aos-duration="700">
      <div class="col-lg-10">
        <span class="text-success fw-bold text-uppercase">TATA KELOLA</span>
        <h2 class="fw-bold text-dark mt-1 mb-3">Struktur Organisasi</h2>
        <p class="text-secondary mb-4">Bagan susunan kepemimpinan dan tata kerja di lingkungan BRMP. <span class="text-success">(Klik gambar untuk memperbesar)</span></p>
        
        <div class="bg-white p-2 p-md-3 rounded-4 shadow-sm overflow-hidden border-0 text-center">
          <img src="assets/img/struktur-organisasi.png" alt="Struktur Organisasi BRMP" class="img-fluid rounded-3 w-100 zoomable" style="clip-path: polygon(0 0, 99% 0, 99% 100%, 0 100%);" data-bs-toggle="modal" data-bs-target="#imgModal">
        </div>
      </div>
    </div>

    <!-- MODAL LIGHTBOX -->
    <div class="modal fade" id="imgModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-transparent">
          <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:10;"></button>
          <img src="assets/img/struktur-organisasi.png" alt="Struktur Organisasi BRMP" class="img-fluid rounded-3">
        </div>
      </div>
    </div>

  </div>
</section>

<!-- ================= POPUP PENGUMUMAN OTOMATIS ================= -->
<div class="modal fade" id="popupPengumuman" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0 justify-content-end position-absolute top-0 end-0 z-3 p-3">
                <button type="button" class="btn-close bg-white rounded-circle p-2 shadow-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 text-center bg-white">
                <div class="p-4">
                    <img src="assets/img/popup2.jpeg" alt="Pengumuman Indeks Kepuasan Masyarakat" class="img-fluid rounded-3 shadow-sm" style="max-height: 500px; object-fit: contain;">
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-center bg-light py-3">
                <button type="button" class="btn rounded-pill px-4 fw-semibold text-white" data-bs-dismiss="modal" style="background: #0f766e;">
                    Saya Mengerti & Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= FOOTER ================= -->
<footer class="text-white pt-5 pb-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-6" data-aos="fade-right" data-aos-duration="600">
        <h5 class="fw-bold mb-3">Lokasi Kami</h5>
        <div class="ratio ratio-16x9 rounded overflow-hidden shadow-sm">
          <iframe src="https://maps.google.com/maps?q=Balai%20Pengujian%20Standar%20Instrumen%20Unggas%20dan%20Aneka%20Ternak%20Ciawi&t=&z=15&ie=UTF8&iwloc=&output=embed" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      </div>

      <div class="col-md-6" data-aos="fade-left" data-aos-duration="600">
        <h5 class="fw-bold mb-3">Hubungi Kami</h5>
        <ul class="list-unstyled small">
          <li class="mb-2"><i class="fa-solid fa-phone me-2"></i>WA Layanan: (+62) 858 8824 5075(chat only)</li>
          <li class="mb-2"><i class="fa-solid fa-briefcase me-2"></i>Fax: (+62) 251 8240754</li>
          <li class="mb-2"><i class="fa-solid fa-envelope me-2"></i>brmp.unggas@pertanian.go.id</li>
          <li class="mb-2"><i class="fa-solid fa-clock me-2"></i>Jam Operasional: 08.00 - 17.00 WIB</li>
          <li class="mt-3">
            <i class="fa-solid fa-location-dot me-2"></i> <strong>Alamat:</strong><br>
            Jl. Raya Veteran III No.1, Banjarwaru, Kecamatan Ciawi, Kabupaten Bogor, Jawa Barat 16720
          </li>
          <li class="mt-2">
            <i class="fa-solid fa-globe me-2"></i> Website: <a href="https://unggas.brmp.pertanian.go.id" target="_blank" class="text-white text-decoration-underline">https://unggas.brmp.pertanian.go.id</a>
          </li>
        </ul>
      </div>
    </div>
    
    <hr class="my-4 opacity-25">
    <div class="text-center small">
      © 2026 BRMP UNGGAS. All Right Reserved.
    </div>
  </div>
</footer>

<!-- BACK TO TOP -->
<button id="backToTop" title="Kembali ke atas">
  <i class="fa-solid fa-arrow-up"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  window.addEventListener('load', function () {
    var preloader = document.getElementById('preloader');
    if (preloader) {
      setTimeout(function () {
        preloader.classList.add('hide');
      }, 250);
    }
  });

  var popupEl = document.getElementById('popupPengumuman');
  if (popupEl) {
    var myPopup = new bootstrap.Modal(popupEl);
    myPopup.show();
  }

  if (window.AOS) {
    AOS.init({
      once: true,
      offset: 80,
      easing: 'ease-out-cubic'
    });
  }

  var navbar = document.getElementById('mainNavbar');
  function handleNavbarScroll() {
    if (window.scrollY > 40) {
      navbar.classList.add('scrolled');
    } else {
      navbar.classList.remove('scrolled');
    }
  }
  handleNavbarScroll();
  window.addEventListener('scroll', handleNavbarScroll);

  var progressBar = document.getElementById('scroll-progress');
  function updateProgress() {
    var scrollTop = window.scrollY;
    var docHeight = document.documentElement.scrollHeight - window.innerHeight;
    var pct = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
    progressBar.style.width = pct + '%';
  }
  updateProgress();
  window.addEventListener('scroll', updateProgress);

  var backToTop = document.getElementById('backToTop');
  window.addEventListener('scroll', function () {
    if (window.scrollY > 400) {
      backToTop.classList.add('show');
    } else {
      backToTop.classList.remove('show');
    }
  });
  backToTop.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  var sections = document.querySelectorAll('section[id]');
  var navLinks = document.querySelectorAll('#navMenu .nav-link[href^="#"]');
  function highlightNav() {
    var scrollPos = window.scrollY + 120;
    sections.forEach(function (section) {
      var top = section.offsetTop;
      var height = section.offsetHeight;
      var id = section.getAttribute('id');
      var link = document.querySelector('#navMenu .nav-link[href="#' + id + '"]');
      if (link) {
        if (scrollPos >= top && scrollPos < top + height) {
          navLinks.forEach(function (l) { l.classList.remove('active'); });
          link.classList.add('active');
        }
      }
    });
  }
  highlightNav();
  window.addEventListener('scroll', highlightNav);

  var menu = document.getElementById('menu');
  document.querySelectorAll('#navMenu .nav-link').forEach(function (link) {
    link.addEventListener('click', function () {
      if (menu.classList.contains('show')) {
        var bsCollapse = bootstrap.Collapse.getOrCreateInstance(menu);
        bsCollapse.hide();
      }
    });
  });

  var btnDaftar = document.getElementById('btnDaftar');
  if (btnDaftar) {
    btnDaftar.addEventListener('click', function (e) {
      const rect = btnDaftar.getBoundingClientRect();
      const ripple = document.createElement('span');
      const size = Math.max(rect.width, rect.height);
      ripple.className = 'ripple';
      ripple.style.width = ripple.style.height = size + 'px';
      ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
      ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btnDaftar.appendChild(ripple);
      setTimeout(function () { ripple.remove(); }, 600);
    });
  }

});
</script>
</body>
</html>