<?php
// info-ospek.php - Informasi OSPEK
session_start();
require_once 'config/database.php';
requireLogin();

$db = Database::getInstance();
$pendaftar = $db->fetch(
    "SELECT p.*, ps.nama_prodi, ps.fakultas, ta.tgl_ospek
     FROM pendaftar p JOIN program_studi ps ON p.prodi_id = ps.id JOIN tahun_akademik ta ON p.tahun_akademik_id = ta.id
     WHERE p.id = ?", [$_SESSION['pendaftar_id']]
);
$ospek = $db->fetch("SELECT * FROM peserta_ospek WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
$daftarUlang = $db->fetch("SELECT * FROM daftar_ulang WHERE pendaftar_id = ? AND status_bayar = 'lunas'", [$_SESSION['pendaftar_id']]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Info OSPEK - PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a6fc4;--primary-light:#3b8de0;--primary-dark:#0d4f94;--primary-pale:#e8f2fd;--surface:#f4f8fe;--border:#d0e3f8;--text-dark:#0f1c33;--text-muted:#6b84a3;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);}
.sidebar{width:240px;min-height:100vh;background:linear-gradient(180deg,#0a3d6b,var(--primary-dark) 60%,var(--primary));position:fixed;left:0;top:0;z-index:100;overflow-y:auto;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-brand span{color:white;font-weight:800;}
.sidebar-brand small{color:rgba(255,255,255,0.5);font-size:0.7rem;display:block;}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:0.6rem 1.25rem;color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.85rem;font-weight:500;border-left:3px solid transparent;transition:all 0.2s;}
.sidebar-link:hover,.sidebar-link.active{color:white;background:rgba(255,255,255,0.08);border-left-color:rgba(255,255,255,0.6);}
.sidebar-link i{width:16px;text-align:center;}
.nav-section{padding:0.75rem 1.25rem 0.25rem;font-size:0.65rem;color:rgba(255,255,255,0.4);font-weight:700;text-transform:uppercase;letter-spacing:1.5px;}
.main{margin-left:240px;}
.topbar{background:white;border-bottom:2px solid var(--border);padding:0.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.content{padding:1.5rem;}
.info-card{background:white;border-radius:16px;box-shadow:0 4px 24px rgba(26,111,196,0.08);overflow:hidden;margin-bottom:1.5rem;}
.card-header-blue{background:linear-gradient(135deg,var(--primary-pale),#deeeff);padding:1rem 1.5rem;border-bottom:1px solid var(--border);}
.card-header-blue h6{color:var(--primary-dark);font-weight:700;margin:0;}
.card-body-pad{padding:1.5rem;}
.ospek-hero{background:linear-gradient(135deg,var(--primary-dark),var(--primary),#3b8de0);border-radius:16px;padding:2.5rem;color:white;margin-bottom:1.5rem;position:relative;overflow:hidden;}
.ospek-hero::before{content:'';position:absolute;top:-40px;right:-40px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,0.05);}
.item-persiapan{display:flex;align-items:flex-start;gap:1rem;padding:0.85rem;border-radius:10px;border:2px solid var(--border);margin-bottom:0.75rem;transition:all 0.2s;}
.item-persiapan:hover{border-color:var(--primary-light);background:var(--primary-pale);}
.item-icon{width:40px;height:40px;border-radius:10px;background:var(--primary-pale);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1rem;flex-shrink:0;}
.jadwal-item{display:flex;gap:1rem;padding:1rem;border-radius:10px;background:var(--surface);margin-bottom:0.75rem;}
.jadwal-time{font-weight:700;color:var(--primary);font-size:0.88rem;min-width:80px;}
.jadwal-event{font-weight:600;font-size:0.88rem;color:var(--text-dark);}
.jadwal-loc{font-size:0.78rem;color:var(--text-muted);}
</style>
</head>
<body>
<div class="sidebar">
  <div class="sidebar-brand">
    <span><i class="fas fa-graduation-cap me-2"></i>PMB Portal</span>
    <small>Mahasiswa</small>
  </div>
  <nav>
    <div class="nav-section">Menu</div>
    <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="upload-dokumen.php" class="sidebar-link"><i class="fas fa-upload"></i> Upload Dokumen</a>
    <a href="pengumuman-hasil.php" class="sidebar-link"><i class="fas fa-bullhorn"></i> Pengumuman Hasil</a>
    <a href="daftar-ulang.php" class="sidebar-link"><i class="fas fa-credit-card"></i> Daftar Ulang</a>
    <a href="info-ospek.php" class="sidebar-link active"><i class="fas fa-star"></i> Info OSPEK</a>
    <div class="nav-section">Akun</div>
    <a href="logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Keluar</a>
  </nav>
</div>

<div class="main">
  <div class="topbar">
    <div style="font-weight:700;color:var(--text-dark)"><i class="fas fa-star me-2 text-primary"></i>Informasi OSPEK</div>
    <a href="dashboard.php" style="font-size:0.85rem;color:var(--text-muted);text-decoration:none"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
  </div>

  <div class="content">
    <?php if (!$daftarUlang && $pendaftar['status'] !== 'ospek'): ?>
    <div class="alert alert-warning rounded-3 mb-4">
      <i class="fas fa-lock me-2"></i>
      Informasi OSPEK lengkap akan tersedia setelah pembayaran daftar ulang terverifikasi.
    </div>
    <?php endif; ?>

    <!-- OSPEK Hero Banner -->
    <div class="ospek-hero">
      <div style="position:relative;z-index:1">
        <div style="font-size:0.8rem;opacity:0.7;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:0.5rem">Orientasi Studi & Pengenalan Kampus</div>
        <h2 style="font-family:'Playfair Display',serif;font-weight:800;font-size:2rem;margin-bottom:0.5rem">Selamat Datang<br>Mahasiswa Baru!</h2>
        <p style="opacity:0.8;font-size:0.92rem;max-width:480px">OSPEK adalah program orientasi yang dirancang untuk memperkenalkan Anda dengan kehidupan kampus, komunitas akademik, dan nilai-nilai universitas.</p>
        <div class="d-flex gap-3 flex-wrap mt-3">
          <div style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);border-radius:10px;padding:0.75rem 1.25rem;backdrop-filter:blur(10px)">
            <div style="font-size:0.7rem;opacity:0.7">TANGGAL OSPEK</div>
            <div style="font-weight:800;font-size:1.05rem"><?= $pendaftar['tgl_ospek'] ? formatTanggal($pendaftar['tgl_ospek']) : '8 September 2025' ?></div>
          </div>
          <div style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);border-radius:10px;padding:0.75rem 1.25rem;backdrop-filter:blur(10px)">
            <div style="font-size:0.7rem;opacity:0.7">LOKASI</div>
            <div style="font-weight:800">Auditorium Utama</div>
          </div>
          <?php if ($ospek): ?>
          <div style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);border-radius:10px;padding:0.75rem 1.25rem;backdrop-filter:blur(10px)">
            <div style="font-size:0.7rem;opacity:0.7">NIM ANDA</div>
            <div style="font-weight:800;font-family:monospace"><?= $ospek['nim'] ?></div>
          </div>
          <div style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.25);border-radius:10px;padding:0.75rem 1.25rem;backdrop-filter:blur(10px)">
            <div style="font-size:0.7rem;opacity:0.7">KELOMPOK</div>
            <div style="font-weight:800"><?= $ospek['nama_kelompok'] ?? 'Belum ditentukan' ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Jadwal OSPEK -->
      <div class="col-lg-6">
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-calendar me-2 text-primary"></i>Jadwal OSPEK</h6></div>
          <div class="card-body-pad">
            <?php
            $jadwal = [
              ['Hari 1 – 08.00', 'Pembukaan & Sambutan Rektor', 'Auditorium Utama'],
              ['Hari 1 – 10.00', 'Pengenalan Civitas Akademika', 'Aula Fakultas Masing-masing'],
              ['Hari 1 – 13.00', 'Tour Kampus & Fasilitas', 'Seluruh Area Kampus'],
              ['Hari 2 – 08.00', 'Pengenalan Organisasi Mahasiswa', 'Lapangan Utama'],
              ['Hari 2 – 10.00', 'Workshop: Belajar Efektif di Kampus', 'Ruang Kuliah'],
              ['Hari 2 – 13.00', 'Kegiatan Kelompok & Team Building', 'Lapangan Olahraga'],
              ['Hari 3 – 08.00', 'Seminar Anti Narkoba & Kekerasan', 'Auditorium Utama'],
              ['Hari 3 – 13.00', 'Penutupan & Pentas Seni Mahasiswa', 'Lapangan Utama'],
            ];
            foreach ($jadwal as $j): ?>
            <div class="jadwal-item">
              <div class="jadwal-time"><?= $j[0] ?></div>
              <div>
                <div class="jadwal-event"><?= $j[1] ?></div>
                <div class="jadwal-loc"><i class="fas fa-map-marker-alt me-1"></i><?= $j[2] ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Persiapan OSPEK -->
      <div class="col-lg-6">
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-clipboard-list me-2 text-primary"></i>Yang Perlu Disiapkan</h6></div>
          <div class="card-body-pad">
            <?php
            $persiapan = [
              ['fa-id-badge','Kartu Peserta OSPEK','Cetak atau simpan di HP, dikirim via email'],
              ['fa-tshirt','Baju Putih & Celana Hitam','Seragam wajib hari 1 & 2'],
              ['fa-user-graduate','Jas Almamater','Pakai saat acara resmi dan foto wisuda'],
              ['fa-pen','Alat Tulis Lengkap','Buku catatan, pulpen, penggaris'],
              ['fa-bread-slice','Bekal Makan Siang','Bawa bekal sendiri untuk hari 1'],
              ['fa-droplet','Minum Air Cukup','Bawa botol minum minimal 1 liter/hari'],
              ['fa-face-smile','Semangat & Positif','Jaga sikap, hormati sesama'],
            ];
            foreach ($persiapan as $p): ?>
            <div class="item-persiapan">
              <div class="item-icon"><i class="fas <?= $p[0] ?>"></i></div>
              <div>
                <div class="fw-700" style="font-size:0.88rem"><?= $p[1] ?></div>
                <div style="font-size:0.78rem;color:var(--text-muted)"><?= $p[2] ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Tata Tertib -->
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-gavel me-2 text-primary"></i>Tata Tertib</h6></div>
          <div class="card-body-pad">
            <ul style="font-size:0.88rem;color:var(--text-dark);padding-left:1.25rem;line-height:1.8">
              <li>Hadir tepat waktu sesuai jadwal (toleransi 15 menit)</li>
              <li>Menggunakan pakaian sesuai ketentuan</li>
              <li>Dilarang membawa senjata tajam atau benda berbahaya</li>
              <li>Hormati sesama peserta dan panitia</li>
              <li>Tidak diperkenankan merokok di area kampus</li>
              <li>Peserta yang tidak hadir 2 hari dinyatakan tidak lulus OSPEK</li>
              <li>Segala bentuk perploncoan dilarang keras</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Contact Panitia -->
    <div class="info-card">
      <div class="card-header-blue"><h6><i class="fas fa-headset me-2 text-primary"></i>Kontak Panitia OSPEK</h6></div>
      <div class="card-body-pad">
        <div class="row g-3">
          <div class="col-md-4 text-center p-3" style="border-right:1px solid var(--border)">
            <i class="fas fa-whatsapp text-success fs-3 mb-2 d-block"></i>
            <div class="fw-700">WhatsApp Panitia</div>
            <div class="text-muted" style="font-size:0.85rem">0812-3456-7890</div>
          </div>
          <div class="col-md-4 text-center p-3" style="border-right:1px solid var(--border)">
            <i class="fas fa-envelope text-primary fs-3 mb-2 d-block"></i>
            <div class="fw-700">Email</div>
            <div class="text-muted" style="font-size:0.85rem">ospek@universitas.ac.id</div>
          </div>
          <div class="col-md-4 text-center p-3">
            <i class="fab fa-instagram text-danger fs-3 mb-2 d-block"></i>
            <div class="fw-700">Instagram</div>
            <div class="text-muted" style="font-size:0.85rem">@ospek_universitas</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
