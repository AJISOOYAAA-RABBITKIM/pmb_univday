<?php
// index.php - Landing Page PMB
session_start();
require_once 'config/database.php';

$db = Database::getInstance();
$tahun = $db->fetch("SELECT * FROM tahun_akademik WHERE is_active = 1 LIMIT 1");
$pengumuman = $db->fetchAll("SELECT * FROM pengumuman_umum WHERE is_published = 1 ORDER BY created_at DESC LIMIT 5");
$prodi = $db->fetchAll("SELECT * FROM program_studi WHERE is_active = 1 ORDER BY fakultas, nama_prodi");
$stats = $db->fetch("SELECT * FROM v_statistik_pmb LIMIT 1");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PMB - Penerimaan Mahasiswa Baru</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --primary: #1a6fc4;
    --primary-light: #3b8de0;
    --primary-dark: #0d4f94;
    --primary-pale: #e8f2fd;
    --accent: #f0a500;
    --text-dark: #0f1c33;
    --text-muted: #6b84a3;
    --surface: #f4f8fe;
    --white: #ffffff;
    --border: #d0e3f8;
    --shadow: 0 4px 24px rgba(26,111,196,0.10);
    --shadow-hover: 0 8px 40px rgba(26,111,196,0.18);
    --radius: 16px;
    --radius-sm: 10px;
  }

  * { box-sizing: border-box; }
  
  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: var(--surface);
    color: var(--text-dark);
    line-height: 1.6;
  }

  /* NAVBAR */
  .navbar-pmb {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(20px);
    box-shadow: 0 2px 20px rgba(26,111,196,0.08);
    padding: 0.75rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    border-bottom: 2px solid var(--primary-pale);
  }
  .navbar-brand-img { width: 42px; height: 42px; object-fit: contain; }
  .navbar-brand-text { font-weight: 800; color: var(--primary-dark); font-size: 1.2rem; line-height: 1.1; }
  .navbar-brand-sub { font-size: 0.7rem; color: var(--text-muted); font-weight: 400; }
  .nav-link { color: var(--text-dark) !important; font-weight: 500; padding: 0.5rem 1rem !important; border-radius: var(--radius-sm); transition: all 0.2s; }
  .nav-link:hover { color: var(--primary) !important; background: var(--primary-pale); }
  .btn-daftar { background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: white !important; border-radius: 50px !important; padding: 0.5rem 1.5rem !important; font-weight: 600 !important; box-shadow: 0 4px 16px rgba(26,111,196,0.3); transition: all 0.3s !important; }
  .btn-daftar:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,111,196,0.4) !important; }

  /* HERO */
  .hero {
    background: linear-gradient(145deg, #0d4f94 0%, #1a6fc4 40%, #2e8de8 100%);
    min-height: 88vh;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
    padding: 80px 0;
  }
  .hero::before {
    content: '';
    position: absolute;
    top: -30%;
    right: -10%;
    width: 700px;
    height: 700px;
    border-radius: 50%;
    background: rgba(255,255,255,0.04);
    pointer-events: none;
  }
  .hero::after {
    content: '';
    position: absolute;
    bottom: -20%;
    left: -5%;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    background: rgba(255,255,255,0.03);
    pointer-events: none;
  }
  .hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.25);
    color: white;
    border-radius: 50px;
    padding: 6px 18px;
    font-size: 0.82rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    margin-bottom: 1.5rem;
    backdrop-filter: blur(10px);
  }
  .hero-badge .dot { width: 8px; height: 8px; background: #4ade80; border-radius: 50%; animation: pulse 2s infinite; }
  @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
  
  .hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.4rem, 5vw, 3.8rem);
    font-weight: 800;
    color: white;
    line-height: 1.15;
    margin-bottom: 1.25rem;
  }
  .hero h1 span { color: var(--accent); }
  .hero p { color: rgba(255,255,255,0.82); font-size: 1.1rem; max-width: 520px; margin-bottom: 2rem; }
  
  .hero-cta { display: flex; gap: 1rem; flex-wrap: wrap; }
  .btn-hero-primary {
    background: white;
    color: var(--primary-dark);
    border: none;
    border-radius: 50px;
    padding: 0.85rem 2rem;
    font-weight: 700;
    font-size: 1rem;
    box-shadow: 0 8px 32px rgba(0,0,0,0.15);
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  .btn-hero-primary:hover { transform: translateY(-3px); box-shadow: 0 12px 40px rgba(0,0,0,0.2); color: var(--primary-dark); }
  .btn-hero-secondary {
    background: rgba(255,255,255,0.12);
    border: 2px solid rgba(255,255,255,0.4);
    color: white;
    border-radius: 50px;
    padding: 0.85rem 2rem;
    font-weight: 600;
    font-size: 1rem;
    backdrop-filter: blur(10px);
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  .btn-hero-secondary:hover { background: rgba(255,255,255,0.2); color: white; transform: translateY(-2px); }

  /* HERO CARD */
  .hero-card {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: var(--radius);
    padding: 1.5rem;
    backdrop-filter: blur(20px);
    color: white;
  }
  .hero-card-title { font-size: 0.8rem; color: rgba(255,255,255,0.6); font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem; }
  .hero-card-value { font-size: 1.8rem; font-weight: 800; }
  .hero-card-sub { font-size: 0.82rem; color: rgba(255,255,255,0.65); margin-top: 2px; }

  /* ALUR SECTION */
  .section { padding: 80px 0; }
  .section-badge {
    display: inline-block;
    background: var(--primary-pale);
    color: var(--primary);
    border-radius: 50px;
    padding: 4px 16px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 0.75rem;
  }
  .section-title { font-family: 'Playfair Display', serif; font-size: clamp(1.8rem, 3.5vw, 2.5rem); font-weight: 700; color: var(--text-dark); margin-bottom: 0.5rem; }
  .section-sub { color: var(--text-muted); font-size: 1rem; max-width: 580px; margin: 0 auto; }

  /* ALUR CARDS */
  .alur-wrap {
    position: relative;
    display: flex;
    gap: 0;
    align-items: flex-start;
    overflow-x: auto;
    padding-bottom: 10px;
  }
  .alur-item {
    flex: 1;
    min-width: 170px;
    position: relative;
    text-align: center;
  }
  .alur-connector {
    position: absolute;
    top: 40px;
    right: -50%;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, var(--primary), var(--primary-light));
    z-index: 0;
  }
  .alur-item:last-child .alur-connector { display: none; }
  .alur-icon-wrap {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    box-shadow: 0 8px 24px rgba(26,111,196,0.25);
    position: relative;
    z-index: 1;
    transition: all 0.3s;
  }
  .alur-item:hover .alur-icon-wrap { transform: translateY(-4px); box-shadow: 0 16px 32px rgba(26,111,196,0.35); }
  .alur-icon-wrap i { color: white; font-size: 1.6rem; }
  .alur-step { font-size: 0.7rem; font-weight: 700; color: var(--primary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
  .alur-name { font-weight: 700; font-size: 0.95rem; color: var(--text-dark); margin-bottom: 4px; }
  .alur-desc { font-size: 0.78rem; color: var(--text-muted); line-height: 1.4; }
  .alur-num {
    position: absolute;
    top: -6px;
    right: calc(50% - 50px);
    width: 22px;
    height: 22px;
    background: var(--accent);
    border-radius: 50%;
    color: white;
    font-size: 0.7rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
  }

  /* TIMELINE JADWAL */
  .jadwal-card {
    background: white;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    transition: all 0.3s;
  }
  .jadwal-card:hover { box-shadow: var(--shadow-hover); transform: translateY(-2px); }
  .jadwal-header {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: white;
    padding: 1.25rem 1.5rem;
  }
  .jadwal-body { padding: 0; }
  .jadwal-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--border);
    transition: background 0.2s;
  }
  .jadwal-item:last-child { border-bottom: none; }
  .jadwal-item:hover { background: var(--primary-pale); }
  .jadwal-dot { width: 12px; height: 12px; border-radius: 50%; background: var(--primary); flex-shrink: 0; }
  .jadwal-dot.done { background: #22c55e; }
  .jadwal-dot.upcoming { background: var(--accent); }
  .jadwal-label { font-weight: 600; font-size: 0.9rem; color: var(--text-dark); }
  .jadwal-date { font-size: 0.8rem; color: var(--text-muted); margin-left: auto; white-space: nowrap; }

  /* PRODI CARDS */
  .prodi-card {
    background: white;
    border-radius: var(--radius);
    padding: 1.5rem;
    box-shadow: var(--shadow);
    border: 2px solid transparent;
    transition: all 0.3s;
    height: 100%;
  }
  .prodi-card:hover { border-color: var(--primary); box-shadow: var(--shadow-hover); transform: translateY(-3px); }
  .prodi-badge { background: var(--primary-pale); color: var(--primary); padding: 3px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; display: inline-block; margin-bottom: 0.75rem; }
  .prodi-name { font-weight: 700; font-size: 1.05rem; color: var(--text-dark); margin-bottom: 4px; }
  .prodi-fakultas { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem; }
  .prodi-info { display: flex; gap: 1rem; }
  .prodi-info-item { text-align: center; }
  .prodi-info-val { font-weight: 700; color: var(--primary); font-size: 1rem; }
  .prodi-info-lab { font-size: 0.72rem; color: var(--text-muted); }

  /* ANNOUNCEMENT */
  .pengumuman-card {
    background: white;
    border-radius: var(--radius-sm);
    padding: 1.25rem 1.5rem;
    box-shadow: 0 2px 12px rgba(26,111,196,0.06);
    border-left: 4px solid var(--primary);
    margin-bottom: 1rem;
    transition: all 0.2s;
  }
  .pengumuman-card:hover { box-shadow: var(--shadow); transform: translateX(4px); }
  .pengumuman-card.penting { border-color: var(--accent); }
  .pengumuman-card.jadwal { border-color: #22c55e; }

  /* STAT COUNTER */
  .stat-card {
    background: white;
    border-radius: var(--radius);
    padding: 2rem 1.5rem;
    text-align: center;
    box-shadow: var(--shadow);
    transition: all 0.3s;
  }
  .stat-card:hover { box-shadow: var(--shadow-hover); transform: translateY(-4px); }
  .stat-icon { width: 56px; height: 56px; border-radius: var(--radius-sm); background: var(--primary-pale); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
  .stat-icon i { color: var(--primary); font-size: 1.4rem; }
  .stat-number { font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 800; color: var(--primary-dark); line-height: 1; }
  .stat-label { color: var(--text-muted); font-size: 0.88rem; margin-top: 6px; }

  /* FOOTER */
  .footer {
    background: var(--text-dark);
    color: rgba(255,255,255,0.75);
    padding: 60px 0 30px;
  }
  .footer-brand { color: white; font-weight: 800; font-size: 1.3rem; margin-bottom: 0.75rem; }
  .footer-link { color: rgba(255,255,255,0.6); text-decoration: none; display: block; margin-bottom: 6px; font-size: 0.9rem; transition: color 0.2s; }
  .footer-link:hover { color: white; }
  .footer-divider { border-color: rgba(255,255,255,0.1); margin: 2rem 0 1rem; }

  /* UTILS */
  .gradient-text { background: linear-gradient(135deg, var(--primary), var(--primary-light)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
  .bg-hero-surface { background: linear-gradient(145deg, var(--primary-pale), #deeeff); }
  
  @media(max-width:768px) {
    .hero { padding: 60px 0 40px; min-height: auto; }
    .hero h1 { font-size: 2rem; }
    .alur-wrap { flex-direction: column; gap: 1.5rem; }
    .alur-connector { display: none; }
  }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-pmb navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <div style="width:42px;height:42px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:10px;display:flex;align-items:center;justify-content:center;">
        <i class="fas fa-graduation-cap text-white fs-5"></i>
      </div>
      <div>
        <div class="navbar-brand-text">UNIVERSITAS</div>
        <div class="navbar-brand-sub">Penerimaan Mahasiswa Baru</div>
      </div>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <i class="fas fa-bars" style="color:var(--primary)"></i>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item"><a class="nav-link" href="#alur">Alur PMB</a></li>
        <li class="nav-item"><a class="nav-link" href="#jadwal">Jadwal</a></li>
        <li class="nav-item"><a class="nav-link" href="#prodi">Program Studi</a></li>
        <li class="nav-item"><a class="nav-link" href="#pengumuman">Pengumuman</a></li>
        <?php if (isLoggedIn()): ?>
          <li class="nav-item"><a class="nav-link btn-daftar" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Masuk</a></li>
          <li class="nav-item"><a class="nav-link btn-daftar" href="daftar.php"><i class="fas fa-pen me-1"></i> Daftar Sekarang</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <div class="hero-badge">
          <span class="dot"></span>
          Pendaftaran <?= $tahun['tahun'] ?? '2025/2026' ?> Dibuka
        </div>
        <h1>Mulai Perjalanan<br><span>Akademik</span> Terbaikmu</h1>
        <p>Raih masa depan cerah bersama kami. Proses pendaftaran mudah, transparan, dan sepenuhnya online. Bergabunglah dengan ribuan mahasiswa berprestasi.</p>
        <div class="hero-cta">
          <a href="daftar.php" class="btn-hero-primary">
            <i class="fas fa-rocket"></i> Daftar Sekarang
          </a>
          <a href="cek-status.php" class="btn-hero-secondary">
            <i class="fas fa-search"></i> Cek Status
          </a>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="row g-3">
          <div class="col-6">
            <div class="hero-card">
              <div class="hero-card-title"><i class="fas fa-users me-1"></i> Total Pendaftar</div>
              <div class="hero-card-value"><?= number_format($stats['total_pendaftar'] ?? 0) ?></div>
              <div class="hero-card-sub">Tahun ini</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-card">
              <div class="hero-card-title"><i class="fas fa-book me-1"></i> Program Studi</div>
              <div class="hero-card-value"><?= count($prodi) ?></div>
              <div class="hero-card-sub">Terakreditasi</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-card">
              <div class="hero-card-title"><i class="fas fa-calendar me-1"></i> Tutup Pendaftaran</div>
              <div class="hero-card-value" style="font-size:1.1rem"><?= isset($tahun['tgl_tutup_pendaftaran']) ? formatTanggal($tahun['tgl_tutup_pendaftaran']) : '-' ?></div>
              <div class="hero-card-sub">Segera daftarkan diri!</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-card">
              <div class="hero-card-title"><i class="fas fa-check-circle me-1"></i> Diterima</div>
              <div class="hero-card-value"><?= number_format($stats['diterima'] ?? 0) ?></div>
              <div class="hero-card-sub">Mahasiswa baru</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ALUR PMB -->
<section class="section" id="alur">
  <div class="container">
    <div class="text-center mb-5">
      <span class="section-badge">Alur Pendaftaran</span>
      <h2 class="section-title">Proses PMB yang<br>Mudah & Transparan</h2>
      <p class="section-sub">Ikuti langkah-langkah berikut untuk menyelesaikan proses penerimaan mahasiswa baru</p>
    </div>
    <div class="alur-wrap justify-content-center gap-4 flex-wrap flex-md-nowrap">
      <?php
      $alur = [
        ['icon' => 'fas fa-laptop', 'step' => 'Langkah 1', 'name' => 'Pendaftaran Online', 'desc' => 'Isi formulir & unggah dokumen persyaratan', 'color' => ''],
        ['icon' => 'fas fa-folder-open', 'step' => 'Langkah 2', 'name' => 'Seleksi Berkas', 'desc' => 'Tim kami memverifikasi kelengkapan dokumen', 'color' => ''],
        ['icon' => 'fas fa-bullhorn', 'step' => 'Langkah 3', 'name' => 'Pengumuman', 'desc' => 'Hasil seleksi diumumkan secara online', 'color' => ''],
        ['icon' => 'fas fa-credit-card', 'step' => 'Langkah 4', 'name' => 'Daftar Ulang', 'desc' => 'Lengkapi administrasi & bayar UKT', 'color' => ''],
        ['icon' => 'fas fa-star', 'step' => 'Langkah 5', 'name' => 'OSPEK', 'desc' => 'Pengenalan kehidupan kampus & komunitas', 'color' => ''],
      ];
      foreach ($alur as $i => $a): ?>
      <div class="alur-item">
        <div class="alur-connector"></div>
        <div class="alur-num"><?= $i+1 ?></div>
        <div class="alur-icon-wrap">
          <i class="<?= $a['icon'] ?>"></i>
        </div>
        <div class="alur-step"><?= $a['step'] ?></div>
        <div class="alur-name"><?= $a['name'] ?></div>
        <div class="alur-desc"><?= $a['desc'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- CTA Banner -->
    <div class="mt-5 p-4 rounded-4 text-center" style="background:linear-gradient(135deg,var(--primary-pale),#d0e8ff);">
      <h4 class="fw-700 mb-2" style="color:var(--primary-dark)">Siap untuk mendaftar?</h4>
      <p class="text-muted mb-3">Daftarkan diri sekarang sebelum kuota penuh. Proses cepat dan mudah!</p>
      <a href="daftar.php" class="btn btn-primary rounded-pill px-4 py-2 fw-600">
        <i class="fas fa-arrow-right me-2"></i>Mulai Pendaftaran
      </a>
    </div>
  </div>
</section>

<!-- JADWAL & PROGRAM STUDI -->
<section class="section bg-white" id="jadwal" style="background:white!important">
  <div class="container">
    <div class="row g-4">
      <!-- Jadwal -->
      <div class="col-lg-5">
        <span class="section-badge">Jadwal PMB</span>
        <h2 class="section-title mb-4">Kalender Akademik<br>Tahun <?= $tahun['tahun'] ?? '2025/2026' ?></h2>
        <div class="jadwal-card">
          <div class="jadwal-header">
            <h6 class="mb-0 fw-700"><i class="fas fa-calendar-alt me-2"></i>Tahapan & Jadwal</h6>
          </div>
          <div class="jadwal-body">
            <?php if ($tahun): 
              $jadwal_items = [
                ['label' => 'Buka Pendaftaran', 'date' => $tahun['tgl_buka_pendaftaran'], 'dot' => 'done'],
                ['label' => 'Tutup Pendaftaran', 'date' => $tahun['tgl_tutup_pendaftaran'], 'dot' => 'upcoming'],
                ['label' => 'Seleksi Berkas', 'date' => $tahun['tgl_tutup_pendaftaran'], 'dot' => ''],
                ['label' => 'Pengumuman Hasil', 'date' => $tahun['tgl_pengumuman'], 'dot' => ''],
                ['label' => 'Daftar Ulang Mulai', 'date' => $tahun['tgl_daftar_ulang_mulai'], 'dot' => ''],
                ['label' => 'Daftar Ulang Akhir', 'date' => $tahun['tgl_daftar_ulang_akhir'], 'dot' => ''],
                ['label' => 'OSPEK', 'date' => $tahun['tgl_ospek'], 'dot' => ''],
              ];
              foreach ($jadwal_items as $j): ?>
            <div class="jadwal-item">
              <div class="jadwal-dot <?= $j['dot'] ?>"></div>
              <span class="jadwal-label"><?= $j['label'] ?></span>
              <span class="jadwal-date"><?= formatTanggal($j['date']) ?></span>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

      <!-- Program Studi -->
      <div class="col-lg-7" id="prodi">
        <span class="section-badge">Program Studi</span>
        <h2 class="section-title mb-4">Pilih Program<br>Studimu</h2>
        <div class="row g-3">
          <?php foreach (array_slice($prodi, 0, 6) as $p): ?>
          <div class="col-md-6">
            <div class="prodi-card">
              <div class="prodi-badge"><?= $p['jenjang'] ?></div>
              <div class="prodi-name"><?= $p['nama_prodi'] ?></div>
              <div class="prodi-fakultas"><i class="fas fa-university me-1"></i><?= $p['fakultas'] ?></div>
              <div class="prodi-info">
                <div class="prodi-info-item">
                  <div class="prodi-info-val"><?= $p['kuota'] ?></div>
                  <div class="prodi-info-lab">Kuota</div>
                </div>
                <div class="prodi-info-item">
                  <div class="prodi-info-val"><?= formatRupiah($p['ukt_min']) ?></div>
                  <div class="prodi-info-lab">UKT Min</div>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if (count($prodi) > 6): ?>
        <div class="text-center mt-3">
          <a href="prodi.php" class="btn btn-outline-primary rounded-pill px-4">Lihat Semua Program Studi</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- PENGUMUMAN -->
<section class="section" id="pengumuman">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <span class="section-badge">Pengumuman</span>
        <h2 class="section-title mb-4">Info & Pengumuman<br>Terbaru</h2>
        <?php foreach ($pengumuman as $p): ?>
        <div class="pengumuman-card <?= $p['tipe'] ?>">
          <div class="d-flex align-items-start gap-3">
            <div style="width:36px;height:36px;border-radius:8px;background:var(--primary-pale);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas fa-<?= $p['tipe'] === 'jadwal' ? 'calendar' : ($p['tipe'] === 'penting' ? 'exclamation' : 'info') ?>" style="color:var(--primary);font-size:0.9rem"></i>
            </div>
            <div>
              <h6 class="fw-700 mb-1" style="color:var(--text-dark)"><?= $p['judul'] ?></h6>
              <p class="mb-1 text-muted" style="font-size:0.88rem"><?= Str_limit($p['konten'], 150) ?></p>
              <small class="text-muted"><i class="fas fa-clock me-1"></i><?= formatTanggal(date('Y-m-d', strtotime($p['created_at']))) ?></small>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="col-lg-4">
        <!-- Quick Links -->
        <div class="bg-white rounded-4 p-4 shadow-sm mb-4">
          <h6 class="fw-700 mb-3" style="color:var(--primary-dark)"><i class="fas fa-link me-2 text-primary"></i>Akses Cepat</h6>
          <div class="d-grid gap-2">
            <a href="daftar.php" class="btn btn-primary rounded-3"><i class="fas fa-pen me-2"></i>Daftar Baru</a>
            <a href="login.php" class="btn btn-outline-primary rounded-3"><i class="fas fa-sign-in-alt me-2"></i>Login Akun</a>
            <a href="cek-status.php" class="btn btn-outline-secondary rounded-3"><i class="fas fa-search me-2"></i>Cek Status Pendaftaran</a>
          </div>
        </div>
        <!-- Contact -->
        <div class="bg-white rounded-4 p-4 shadow-sm">
          <h6 class="fw-700 mb-3" style="color:var(--primary-dark)"><i class="fas fa-phone me-2 text-primary"></i>Kontak PMB</h6>
          <div class="d-flex flex-column gap-2">
            <div class="d-flex align-items-center gap-2 text-muted" style="font-size:0.88rem"><i class="fas fa-phone text-primary" style="width:16px"></i> (0231) 123-4567</div>
            <div class="d-flex align-items-center gap-2 text-muted" style="font-size:0.88rem"><i class="fab fa-whatsapp text-success" style="width:16px"></i> 0812-3456-7890</div>
            <div class="d-flex align-items-center gap-2 text-muted" style="font-size:0.88rem"><i class="fas fa-envelope text-primary" style="width:16px"></i> pmb@universitas.ac.id</div>
            <div class="d-flex align-items-center gap-2 text-muted" style="font-size:0.88rem"><i class="fas fa-clock text-primary" style="width:16px"></i> Senin–Jumat, 08.00–16.00</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="footer-brand"><i class="fas fa-graduation-cap me-2 text-primary"></i>PMB UNIVERSITAS</div>
        <p style="font-size:0.88rem">Sistem Penerimaan Mahasiswa Baru yang transparan, efisien, dan mudah diakses oleh seluruh calon mahasiswa.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="text-white fw-700 mb-3">Menu</h6>
        <a href="index.php" class="footer-link">Beranda</a>
        <a href="#alur" class="footer-link">Alur PMB</a>
        <a href="#jadwal" class="footer-link">Jadwal</a>
        <a href="#prodi" class="footer-link">Program Studi</a>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="text-white fw-700 mb-3">Layanan</h6>
        <a href="daftar.php" class="footer-link">Daftar Online</a>
        <a href="login.php" class="footer-link">Login</a>
        <a href="cek-status.php" class="footer-link">Cek Status</a>
      </div>
      <div class="col-lg-4">
        <h6 class="text-white fw-700 mb-3">Alamat</h6>
        <p style="font-size:0.88rem">Jl. Kampus Raya No. 1<br>Cirebon, Jawa Barat 45143<br>Indonesia</p>
      </div>
    </div>
    <hr class="footer-divider">
    <div class="text-center" style="font-size:0.82rem">
      © <?= date('Y') ?> PMB Universitas. Seluruh hak cipta dilindungi.
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php
function Str_limit($str, $limit) {
    if (strlen($str) > $limit) return substr($str, 0, $limit) . '...';
    return $str;
}
?>
</body>
</html>
