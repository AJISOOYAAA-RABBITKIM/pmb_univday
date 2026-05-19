<?php
// admin/index.php - Admin Dashboard
session_start();
require_once '../config/database.php';
requireAdmin();

$db = Database::getInstance();

// Statistik
$stat = $db->fetch("SELECT * FROM v_statistik_pmb LIMIT 1") ?? [];
$totalPendaftar = $stat['total_pendaftar'] ?? 0;
$totalDiterima = $stat['diterima'] ?? 0;
$totalDitolak = $stat['ditolak'] ?? 0;
$totalDaftarUlang = $stat['sudah_daftar_ulang'] ?? 0;

// Pendaftar terbaru
$pendaftarTerbaru = $db->fetchAll(
  "SELECT p.*, ps.nama_prodi, ps.jenjang FROM pendaftar p JOIN program_studi ps ON p.prodi_id = ps.id ORDER BY p.tgl_daftar DESC LIMIT 8"
);

// Menunggu review
$menungguReview = $db->fetchAll(
  "SELECT p.*, ps.nama_prodi FROM pendaftar p JOIN program_studi ps ON p.prodi_id = ps.id WHERE p.status = 'submitted' ORDER BY p.tgl_daftar ASC LIMIT 5"
);

// Statistik per prodi
$prodiStats = $db->fetchAll(
  "SELECT ps.nama_prodi, ps.kuota, COUNT(p.id) as jumlah
   FROM program_studi ps
   LEFT JOIN pendaftar p ON ps.id = p.prodi_id
   GROUP BY ps.id
   ORDER BY jumlah DESC LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
:root {
  --primary:#1a6fc4;--primary-light:#3b8de0;--primary-dark:#0d4f94;
  --primary-pale:#e8f2fd;--accent:#f0a500;--surface:#f4f8fe;
  --border:#d0e3f8;--text-dark:#0f1c33;--text-muted:#6b84a3;
}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);}

.sidebar{width:240px;min-height:100vh;background:linear-gradient(180deg,#0a3d6b 0%,var(--primary-dark) 50%,var(--primary) 100%);position:fixed;left:0;top:0;z-index:100;overflow-y:auto;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-brand span{color:white;font-weight:800;font-size:0.95rem;}
.sidebar-brand small{color:rgba(255,255,255,0.5);display:block;font-size:0.7rem;}
.nav-section{padding:0.75rem 1.25rem 0.25rem;font-size:0.65rem;color:rgba(255,255,255,0.4);font-weight:700;text-transform:uppercase;letter-spacing:1.5px;}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:0.6rem 1.25rem;color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.85rem;font-weight:500;border-left:3px solid transparent;transition:all 0.2s;}
.sidebar-link:hover,.sidebar-link.active{color:white;background:rgba(255,255,255,0.08);border-left-color:rgba(255,255,255,0.6);}
.sidebar-link i{width:16px;text-align:center;font-size:0.85rem;}
.badge-sidebar{background:rgba(255,255,255,0.2);color:white;border-radius:50px;padding:2px 8px;font-size:0.7rem;margin-left:auto;}

.main-content{margin-left:240px;}
.admin-topbar{background:white;border-bottom:2px solid var(--border);padding:0.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.admin-topbar-title{font-weight:700;color:var(--text-dark);}
.content{padding:1.5rem;}

.stat-card{background:white;border-radius:14px;padding:1.5rem;box-shadow:0 2px 16px rgba(26,111,196,0.08);border-left:4px solid var(--primary);transition:all 0.3s;height:100%;}
.stat-card:hover{box-shadow:0 6px 24px rgba(26,111,196,0.15);transform:translateY(-2px);}
.stat-card.green{border-left-color:#22c55e;}
.stat-card.red{border-left-color:#ef4444;}
.stat-card.orange{border-left-color:var(--accent);}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin-bottom:1rem;}
.si-blue{background:#dbeafe;color:var(--primary);}
.si-green{background:#dcfce7;color:#16a34a;}
.si-red{background:#fee2e2;color:#dc2626;}
.si-orange{background:#fef3c7;color:#d97706;}
.stat-number{font-family:'Playfair Display',serif;font-size:2.2rem;font-weight:700;color:var(--text-dark);line-height:1;}
.stat-label{color:var(--text-muted);font-size:0.82rem;margin-top:4px;}

.section-card{background:white;border-radius:14px;box-shadow:0 2px 16px rgba(26,111,196,0.08);overflow:hidden;margin-bottom:1.5rem;}
.section-card-header{padding:1rem 1.5rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;}
.section-card-header h6{margin:0;font-weight:700;color:var(--primary-dark);}
.section-card-body{padding:0;}

.tbl-row{display:flex;align-items:center;padding:0.85rem 1.5rem;border-bottom:1px solid var(--border);gap:1rem;transition:background 0.15s;}
.tbl-row:last-child{border-bottom:none;}
.tbl-row:hover{background:var(--primary-pale);}
.tbl-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.9rem;flex-shrink:0;}
.tbl-name{font-weight:600;font-size:0.9rem;color:var(--text-dark);}
.tbl-sub{font-size:0.75rem;color:var(--text-muted);}

.prodi-bar{background:#e2ecf8;border-radius:50px;height:8px;overflow:hidden;margin-top:4px;}
.prodi-bar-fill{background:linear-gradient(90deg,var(--primary),var(--primary-light));height:100%;border-radius:50px;transition:width 0.5s;}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-brand">
    <span><i class="fas fa-graduation-cap me-2"></i>PMB Admin</span>
    <small>Panel Administrasi</small>
  </div>
  <div class="nav-section">Menu Utama</div>
  <a class="sidebar-link active" href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
  <a class="sidebar-link" href="pendaftar.php"><i class="fas fa-users"></i> Data Pendaftar <span class="badge-sidebar"><?= $totalPendaftar ?></span></a>
  <a class="sidebar-link" href="seleksi-berkas.php"><i class="fas fa-folder-open"></i> Seleksi Berkas <?php if ($stat['menunggu_review'] ?? 0): ?><span class="badge-sidebar"><?= $stat['menunggu_review'] ?></span><?php endif; ?></a>
  <a class="sidebar-link" href="pengumuman.php"><i class="fas fa-bullhorn"></i> Pengumuman Hasil</a>
  <a class="sidebar-link" href="daftar-ulang.php"><i class="fas fa-credit-card"></i> Verifikasi Bayar</a>
  <a class="sidebar-link" href="ospek.php"><i class="fas fa-star"></i> Manajemen OSPEK</a>
  <div class="nav-section">Pengaturan</div>
  <a class="sidebar-link" href="program-studi.php"><i class="fas fa-book"></i> Program Studi</a>
  <a class="sidebar-link" href="tahun-akademik.php"><i class="fas fa-calendar"></i> Tahun Akademik</a>
  <a class="sidebar-link" href="pengumuman-umum.php"><i class="fas fa-newspaper"></i> Pengumuman Umum</a>
  <a class="sidebar-link" href="admin-users.php"><i class="fas fa-user-shield"></i> Pengguna Admin</a>
  <div class="nav-section">Akun</div>
  <a class="sidebar-link" href="profil.php"><i class="fas fa-user-cog"></i> Profil Admin</a>
  <a class="sidebar-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Keluar</a>
</div>

<div class="main-content">
  <div class="admin-topbar">
    <div class="admin-topbar-title"><i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard Administrasi PMB</div>
    <div class="d-flex align-items-center gap-3">
      <span style="font-size:0.82rem;color:var(--text-muted)"><i class="fas fa-clock me-1"></i><?= date('d M Y, H:i') ?></span>
      <span class="badge" style="background:var(--primary-pale);color:var(--primary);font-weight:600">
        <i class="fas fa-user-shield me-1"></i><?= $_SESSION['admin_nama'] ?? 'Admin' ?>
      </span>
    </div>
  </div>
  
  <div class="content">
    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="stat-card">
          <div class="stat-icon si-blue"><i class="fas fa-users"></i></div>
          <div class="stat-number"><?= number_format($totalPendaftar) ?></div>
          <div class="stat-label">Total Pendaftar</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card green">
          <div class="stat-icon si-green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-number"><?= number_format($totalDiterima) ?></div>
          <div class="stat-label">Diterima</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card red">
          <div class="stat-icon si-red"><i class="fas fa-times-circle"></i></div>
          <div class="stat-number"><?= number_format($totalDitolak) ?></div>
          <div class="stat-label">Tidak Diterima</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="stat-card orange">
          <div class="stat-icon si-orange"><i class="fas fa-money-bill"></i></div>
          <div class="stat-number"><?= number_format($totalDaftarUlang) ?></div>
          <div class="stat-label">Sudah Bayar</div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Pendaftar Terbaru -->
      <div class="col-lg-7">
        <div class="section-card">
          <div class="section-card-header">
            <h6><i class="fas fa-users me-2 text-primary"></i>Pendaftar Terbaru</h6>
            <a href="pendaftar.php" class="btn btn-sm btn-outline-primary rounded-pill">Lihat Semua</a>
          </div>
          <div class="section-card-body">
            <?php foreach ($pendaftarTerbaru as $p): ?>
            <div class="tbl-row">
              <div class="tbl-avatar"><?= mb_substr($p['nama_lengkap'],0,1) ?></div>
              <div class="flex-grow-1">
                <div class="tbl-name"><?= $p['nama_lengkap'] ?></div>
                <div class="tbl-sub"><?= $p['no_pendaftaran'] ?> · <?= $p['nama_prodi'] ?></div>
              </div>
              <div class="text-end">
                <?= statusBadge($p['status']) ?>
                <div class="tbl-sub mt-1"><?= date('d/m/Y', strtotime($p['tgl_daftar'])) ?></div>
              </div>
              <a href="detail-pendaftar.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" style="font-size:0.75rem">Detail</a>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pendaftarTerbaru)): ?>
            <div class="text-center text-muted py-4" style="font-size:0.9rem">
              <i class="fas fa-inbox d-block fs-2 mb-2"></i>Belum ada pendaftar
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <!-- Menunggu Review -->
        <?php if (!empty($menungguReview)): ?>
        <div class="section-card mb-4">
          <div class="section-card-header">
            <h6><i class="fas fa-folder-open me-2 text-warning"></i>Perlu Diseleksi</h6>
            <a href="seleksi-berkas.php" class="btn btn-sm btn-warning rounded-pill text-dark">Review</a>
          </div>
          <div class="section-card-body">
            <?php foreach ($menungguReview as $p): ?>
            <div class="tbl-row">
              <div class="tbl-avatar" style="background:linear-gradient(135deg,var(--accent),#f59e0b)"><?= mb_substr($p['nama_lengkap'],0,1) ?></div>
              <div class="flex-grow-1">
                <div class="tbl-name" style="font-size:0.85rem"><?= $p['nama_lengkap'] ?></div>
                <div class="tbl-sub"><?= $p['nama_prodi'] ?></div>
              </div>
              <a href="review-berkas.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3" style="font-size:0.72rem">Review</a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Statistik per Prodi -->
        <div class="section-card">
          <div class="section-card-header">
            <h6><i class="fas fa-chart-bar me-2 text-primary"></i>Pendaftar per Prodi</h6>
          </div>
          <div class="section-card-body" style="padding:1.25rem">
            <?php foreach ($prodiStats as $ps):
              $persen = $ps['kuota'] > 0 ? min(100, round($ps['jumlah'] / $ps['kuota'] * 100)) : 0;
            ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span style="font-size:0.82rem;font-weight:600;color:var(--text-dark)"><?= $ps['nama_prodi'] ?></span>
                <span style="font-size:0.78rem;color:var(--text-muted)"><?= $ps['jumlah'] ?>/<?= $ps['kuota'] ?></span>
              </div>
              <div class="prodi-bar">
                <div class="prodi-bar-fill" style="width:<?= $persen ?>%"></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="row g-3 mt-2">
      <div class="col-12">
        <div class="section-card">
          <div class="section-card-header">
            <h6><i class="fas fa-bolt me-2 text-primary"></i>Aksi Cepat</h6>
          </div>
          <div class="section-card-body" style="padding:1.25rem">
            <div class="row g-3">
              <div class="col-6 col-md-3">
                <a href="seleksi-berkas.php" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center gap-2" style="border-radius:12px">
                  <i class="fas fa-folder-open fs-4"></i>
                  <span style="font-size:0.82rem;font-weight:600">Seleksi Berkas</span>
                </a>
              </div>
              <div class="col-6 col-md-3">
                <a href="pengumuman.php" class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center gap-2" style="border-radius:12px">
                  <i class="fas fa-bullhorn fs-4"></i>
                  <span style="font-size:0.82rem;font-weight:600">Umumkan Hasil</span>
                </a>
              </div>
              <div class="col-6 col-md-3">
                <a href="daftar-ulang.php" class="btn btn-outline-warning w-100 py-3 d-flex flex-column align-items-center gap-2" style="border-radius:12px">
                  <i class="fas fa-credit-card fs-4"></i>
                  <span style="font-size:0.82rem;font-weight:600">Verifikasi Bayar</span>
                </a>
              </div>
              <div class="col-6 col-md-3">
                <a href="laporan.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2" style="border-radius:12px">
                  <i class="fas fa-file-excel fs-4"></i>
                  <span style="font-size:0.82rem;font-weight:600">Export Laporan</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
