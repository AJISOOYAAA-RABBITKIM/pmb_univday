<?php
// dashboard.php - Dashboard Pendaftar
session_start();
require_once 'config/database.php';
requireLogin();

$db = Database::getInstance();
$pendaftar = $db->fetch(
  "SELECT p.*, ps.nama_prodi, ps.fakultas, ps.jenjang, ta.tahun AS tahun_akademik
   FROM pendaftar p
   JOIN program_studi ps ON p.prodi_id = ps.id
   JOIN tahun_akademik ta ON p.tahun_akademik_id = ta.id
   WHERE p.id = ?",
  [$_SESSION['pendaftar_id']]
);

if (!$pendaftar) { session_destroy(); redirect(APP_URL . '/login.php'); }

$dokumen = $db->fetchAll("SELECT * FROM dokumen_pendaftar WHERE pendaftar_id = ?", [$pendaftar['id']]);
$hasil = $db->fetch("SELECT * FROM pengumuman_hasil WHERE pendaftar_id = ?", [$pendaftar['id']]);
$daftar_ulang = $db->fetch("SELECT * FROM daftar_ulang WHERE pendaftar_id = ?", [$pendaftar['id']]);
$ospek = $db->fetch("SELECT * FROM peserta_ospek WHERE pendaftar_id = ?", [$pendaftar['id']]);
$notif = $db->fetchAll("SELECT * FROM notifikasi WHERE pendaftar_id = ? AND sudah_dibaca = 0 ORDER BY created_at DESC", [$pendaftar['id']]);

$flash = getFlash();

// Define alur steps
$steps = [
  ['key'=>'submitted','label'=>'Pendaftaran','icon'=>'fa-pen','done'=>in_array($pendaftar['status'],['submitted','dokumen_review','diterima','ditolak','daftar_ulang','lunas','ospek'])],
  ['key'=>'dokumen_review','label'=>'Seleksi Berkas','icon'=>'fa-folder-check','done'=>in_array($pendaftar['status'],['diterima','ditolak','daftar_ulang','lunas','ospek'])],
  ['key'=>'pengumuman','label'=>'Pengumuman','icon'=>'fa-bullhorn','done'=>in_array($pendaftar['status'],['diterima','ditolak','daftar_ulang','lunas','ospek'])],
  ['key'=>'daftar_ulang','label'=>'Daftar Ulang','icon'=>'fa-credit-card','done'=>in_array($pendaftar['status'],['lunas','ospek'])],
  ['key'=>'ospek','label'=>'OSPEK','icon'=>'fa-star','done'=>$pendaftar['status']==='ospek'],
];

$currentStepIdx = 0;
foreach ($steps as $i => $s) { if ($s['done']) $currentStepIdx = $i + 1; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard PMB - <?= $pendaftar['nama_lengkap'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
:root {
  --primary:#1a6fc4;--primary-light:#3b8de0;--primary-dark:#0d4f94;
  --primary-pale:#e8f2fd;--accent:#f0a500;--surface:#f4f8fe;
  --border:#d0e3f8;--text-dark:#0f1c33;--text-muted:#6b84a3;
}
body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); }
.sidebar {
  width: 260px; min-height: 100vh;
  background: linear-gradient(180deg, var(--primary-dark) 0%, var(--primary) 100%);
  position: fixed; left: 0; top: 0; z-index: 100;
  padding: 0; overflow-y: auto;
}
.sidebar-brand { padding: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.12); }
.sidebar-brand-title { color: white; font-weight: 800; font-size: 1rem; }
.sidebar-brand-sub { color: rgba(255,255,255,0.6); font-size: 0.75rem; }
.sidebar-user { padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.12); }
.sidebar-avatar { width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-weight: 700; color: white; font-size: 1.1rem; }
.sidebar-username { color: white; font-weight: 700; font-size: 0.9rem; line-height: 1.2; }
.sidebar-no { color: rgba(255,255,255,0.6); font-size: 0.72rem; font-family: monospace; }
.sidebar-nav { padding: 1rem 0; }
.sidebar-nav-item { display: flex; align-items: center; gap: 10px; padding: 0.65rem 1.5rem; color: rgba(255,255,255,0.75); text-decoration: none; font-size: 0.88rem; font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent; }
.sidebar-nav-item:hover, .sidebar-nav-item.active { background: rgba(255,255,255,0.1); color: white; border-left-color: white; }
.sidebar-nav-item i { width: 18px; text-align: center; }
.sidebar-section { padding: 0.5rem 1.5rem; font-size: 0.7rem; color: rgba(255,255,255,0.4); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-top: 0.5rem; }

.main { margin-left: 260px; min-height: 100vh; }
.topbar { background: white; border-bottom: 2px solid var(--border); padding: 0.85rem 1.5rem; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
.topbar-title { font-weight: 700; color: var(--text-dark); font-size: 1.05rem; }
.content { padding: 1.5rem; }

.status-timeline { background: white; border-radius: 16px; box-shadow: 0 4px 24px rgba(26,111,196,0.08); padding: 1.5rem; margin-bottom: 1.5rem; }
.timeline-steps { display: flex; align-items: flex-start; }
.ts-item { flex: 1; text-align: center; position: relative; }
.ts-item:not(:last-child)::after { content:''; position:absolute; top:20px; left:60%; width:80%; height:2px; background:var(--border); }
.ts-item.done:not(:last-child)::after { background: linear-gradient(90deg,var(--primary),var(--primary-light)); }
.ts-circle { width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 6px; border:2px solid var(--border); color:var(--text-muted); background:white; font-size:0.85rem; position:relative; z-index:1; transition:all 0.3s; }
.ts-circle.done { background:var(--primary); border-color:var(--primary); color:white; box-shadow:0 4px 12px rgba(26,111,196,0.3); }
.ts-circle.current { border-color:var(--primary); color:var(--primary); background:var(--primary-pale); }
.ts-circle.failed { background:#dc3545; border-color:#dc3545; color:white; }
.ts-label { font-size:0.72rem; font-weight:600; color:var(--text-muted); line-height:1.3; }
.ts-label.done { color:var(--primary); }
.ts-label.current { color:var(--primary-dark); font-weight:700; }

.info-card { background:white; border-radius:16px; box-shadow:0 4px 24px rgba(26,111,196,0.08); overflow:hidden; margin-bottom:1.5rem; }
.info-card-header { background:linear-gradient(135deg,var(--primary-pale),#deeeff); padding:1rem 1.5rem; border-bottom:1px solid var(--border); }
.info-card-header h6 { color:var(--primary-dark); font-weight:700; margin:0; font-size:0.95rem; }
.info-card-body { padding:1.5rem; }

.info-row { display:flex; margin-bottom:0.75rem; align-items:flex-start; }
.info-label { width:180px; font-size:0.82rem; color:var(--text-muted); font-weight:600; flex-shrink:0; }
.info-value { font-size:0.9rem; color:var(--text-dark); font-weight:500; }

.dokumen-item { display:flex; align-items:center; gap:0.75rem; padding:0.85rem; border-radius:10px; border:2px solid var(--border); margin-bottom:0.75rem; transition:all 0.2s; }
.dokumen-item:hover { border-color:var(--primary); background:var(--primary-pale); }
.dok-icon { width:40px; height:40px; border-radius:8px; background:var(--primary-pale); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.dok-name { font-weight:600; font-size:0.88rem; color:var(--text-dark); }
.dok-status { font-size:0.75rem; }

.alert-status { border-radius:12px; padding:1.25rem 1.5rem; margin-bottom:1.5rem; }
.alert-diterima { background:linear-gradient(135deg,#d1fae5,#a7f3d0); border:2px solid #34d399; }
.alert-ditolak { background:linear-gradient(135deg,#fee2e2,#fecaca); border:2px solid #f87171; }
.alert-menunggu { background:linear-gradient(135deg,var(--primary-pale),#deeeff); border:2px solid var(--primary-light); }

@media(max-width:768px) {
  .sidebar { width:100%; min-height:auto; position:relative; }
  .main { margin-left:0; }
  .ts-label { font-size:0.65rem; }
  .info-label { width:120px; }
}
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-brand">
    <div class="d-flex align-items-center gap-2">
      <div style="width:36px;height:36px;background:rgba(255,255,255,0.15);border-radius:8px;display:flex;align-items:center;justify-content:center">
        <i class="fas fa-graduation-cap text-white"></i>
      </div>
      <div>
        <div class="sidebar-brand-title">PMB Portal</div>
        <div class="sidebar-brand-sub">Mahasiswa</div>
      </div>
    </div>
  </div>
  <div class="sidebar-user">
    <div class="d-flex align-items-center gap-2">
      <div class="sidebar-avatar"><?= mb_substr($pendaftar['nama_lengkap'], 0, 1) ?></div>
      <div>
        <div class="sidebar-username"><?= mb_substr($pendaftar['nama_lengkap'], 0, 20) ?><?= strlen($pendaftar['nama_lengkap']) > 20 ? '...' : '' ?></div>
        <div class="sidebar-no"><?= $pendaftar['no_pendaftaran'] ?></div>
      </div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <div class="sidebar-section">Menu Utama</div>
    <a href="dashboard.php" class="sidebar-nav-item active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="upload-dokumen.php" class="sidebar-nav-item"><i class="fas fa-upload"></i> Upload Dokumen</a>
    <a href="pengumuman-hasil.php" class="sidebar-nav-item"><i class="fas fa-bullhorn"></i> Pengumuman Hasil</a>
    <a href="daftar-ulang.php" class="sidebar-nav-item"><i class="fas fa-credit-card"></i> Daftar Ulang</a>
    <a href="info-ospek.php" class="sidebar-nav-item"><i class="fas fa-star"></i> Info OSPEK</a>
    <div class="sidebar-section">Akun</div>
    <a href="profil.php" class="sidebar-nav-item"><i class="fas fa-user"></i> Profil Saya</a>
    <a href="logout.php" class="sidebar-nav-item"><i class="fas fa-sign-out-alt"></i> Keluar</a>
  </nav>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="topbar-title">
      <i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard PMB
    </div>
    <div class="d-flex align-items-center gap-3">
      <?php if (!empty($notif)): ?>
      <div class="position-relative">
        <i class="fas fa-bell text-primary fs-5"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem"><?= count($notif) ?></span>
      </div>
      <?php endif; ?>
      <span class="badge" style="background:var(--primary-pale);color:var(--primary);font-weight:600"><?= $pendaftar['no_pendaftaran'] ?></span>
    </div>
  </div>

  <div class="content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> rounded-3 alert-dismissible fade show" role="alert">
      <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
      <?= $flash['message'] ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- STATUS ALERT -->
    <?php if ($pendaftar['status'] === 'diterima' || ($hasil && $hasil['status_kelulusan'] === 'diterima')): ?>
    <div class="alert-status alert-diterima">
      <div class="d-flex align-items-center gap-3">
        <div style="width:50px;height:50px;background:rgba(52,211,153,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem">🎉</div>
        <div>
          <h5 class="fw-800 mb-1" style="color:#065f46">Selamat! Anda Diterima!</h5>
          <p class="mb-0" style="color:#047857;font-size:0.9rem">Anda diterima di <strong><?= $pendaftar['nama_prodi'] ?></strong>. Segera lakukan daftar ulang.</p>
        </div>
      </div>
    </div>
    <?php elseif ($pendaftar['status'] === 'ditolak' || ($hasil && $hasil['status_kelulusan'] === 'ditolak')): ?>
    <div class="alert-status alert-ditolak">
      <div class="d-flex align-items-center gap-3">
        <div style="width:50px;height:50px;background:rgba(248,113,113,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem">😔</div>
        <div>
          <h5 class="fw-800 mb-1" style="color:#991b1b">Belum Berhasil</h5>
          <p class="mb-0" style="color:#7f1d1d;font-size:0.9rem">Mohon maaf, Anda belum berhasil lolos seleksi. Semangat dan jangan menyerah!</p>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="alert-status alert-menunggu">
      <div class="d-flex align-items-center gap-3">
        <div style="width:50px;height:50px;background:rgba(26,111,196,0.15);border-radius:50%;display:flex;align-items:center;justify-content:center">
          <i class="fas fa-hourglass-half text-primary fs-5"></i>
        </div>
        <div>
          <h5 class="fw-700 mb-1" style="color:var(--primary-dark)">Pendaftaran Sedang Diproses</h5>
          <p class="mb-0 text-muted" style="font-size:0.9rem">Status saat ini: <?= statusBadge($pendaftar['status']) ?>. Pantau terus dashboard ini.</p>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- TIMELINE STATUS -->
    <div class="status-timeline">
      <h6 class="fw-700 mb-4" style="color:var(--primary-dark)"><i class="fas fa-map-signs me-2 text-primary"></i>Alur Pendaftaran Anda</h6>
      <div class="timeline-steps">
        <?php
        $statusMap = [
          'draft' => 0, 'submitted' => 1, 'dokumen_review' => 2,
          'diterima' => 3, 'ditolak' => 3, 'daftar_ulang' => 4, 'lunas' => 4, 'ospek' => 5
        ];
        $currentIdx = $statusMap[$pendaftar['status']] ?? 0;
        $tlSteps = [
          ['label'=>'Pendaftaran','icon'=>'fa-pen','idx'=>1],
          ['label'=>'Seleksi Berkas','icon'=>'fa-folder-open','idx'=>2],
          ['label'=>'Pengumuman','icon'=>'fa-bullhorn','idx'=>3],
          ['label'=>'Daftar Ulang','icon'=>'fa-credit-card','idx'=>4],
          ['label'=>'OSPEK','icon'=>'fa-star','idx'=>5],
        ];
        foreach ($tlSteps as $tl):
          $isDone = $currentIdx >= $tl['idx'];
          $isCurrent = $currentIdx + 1 == $tl['idx'] || ($currentIdx == $tl['idx'] && $pendaftar['status'] !== 'ditolak');
          $isFailed = $pendaftar['status'] === 'ditolak' && $tl['idx'] === 3;
        ?>
        <div class="ts-item <?= $isDone?'done':'' ?>">
          <div class="ts-circle <?= $isFailed?'failed':($isDone?'done':($isCurrent?'current':'')) ?>">
            <?php if ($isDone && !$isFailed): ?>
            <i class="fas fa-check"></i>
            <?php elseif ($isFailed): ?>
            <i class="fas fa-times"></i>
            <?php else: ?>
            <i class="fas <?= $tl['icon'] ?>"></i>
            <?php endif; ?>
          </div>
          <div class="ts-label <?= $isDone?'done':($isCurrent?'current':'') ?>"><?= $tl['label'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="row g-4">
      <!-- Biodata -->
      <div class="col-lg-6">
        <div class="info-card">
          <div class="info-card-header">
            <h6><i class="fas fa-user me-2 text-primary"></i>Data Pendaftaran</h6>
          </div>
          <div class="info-card-body">
            <div class="info-row"><span class="info-label">No. Pendaftaran</span><span class="info-value fw-700 text-primary"><?= $pendaftar['no_pendaftaran'] ?></span></div>
            <div class="info-row"><span class="info-label">Nama Lengkap</span><span class="info-value"><?= $pendaftar['nama_lengkap'] ?></span></div>
            <div class="info-row"><span class="info-label">Program Studi</span><span class="info-value"><?= $pendaftar['nama_prodi'] ?> (<?= $pendaftar['jenjang'] ?>)</span></div>
            <div class="info-row"><span class="info-label">Fakultas</span><span class="info-value"><?= $pendaftar['fakultas'] ?></span></div>
            <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?= $pendaftar['email'] ?></span></div>
            <div class="info-row"><span class="info-label">No. HP</span><span class="info-value"><?= $pendaftar['no_hp'] ?></span></div>
            <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?= statusBadge($pendaftar['status']) ?></span></div>
            <div class="info-row"><span class="info-label">Tgl. Daftar</span><span class="info-value"><?= formatTanggal(date('Y-m-d', strtotime($pendaftar['tgl_daftar']))) ?></span></div>
          </div>
        </div>
      </div>

      <!-- Dokumen -->
      <div class="col-lg-6">
        <div class="info-card">
          <div class="info-card-header d-flex align-items-center justify-content-between">
            <h6><i class="fas fa-file-alt me-2 text-primary"></i>Status Dokumen</h6>
            <a href="upload-dokumen.php" class="btn btn-sm btn-primary rounded-pill px-3" style="font-size:0.78rem">
              <i class="fas fa-upload me-1"></i>Upload
            </a>
          </div>
          <div class="info-card-body">
            <?php
            $docsRequired = [
              'foto' => 'Pas Foto 3x4',
              'ktp' => 'KTP / Kartu Keluarga',
              'ijazah' => 'Ijazah / SKL',
              'transkrip_nilai' => 'Transkrip / SKHU',
              'surat_keterangan_lulus' => 'Surat Keterangan Lulus',
            ];
            $uploadedDocs = array_column($dokumen, 'status_verifikasi', 'jenis_dokumen');
            foreach ($docsRequired as $key => $label):
              $status = $uploadedDocs[$key] ?? null;
            ?>
            <div class="dokumen-item">
              <div class="dok-icon">
                <i class="fas fa-file-alt text-primary"></i>
              </div>
              <div class="flex-grow-1">
                <div class="dok-name"><?= $label ?></div>
                <div class="dok-status">
                  <?php if (!$status): ?>
                    <span class="text-danger"><i class="fas fa-times-circle me-1"></i>Belum diupload</span>
                  <?php elseif ($status === 'menunggu'): ?>
                    <span class="text-warning"><i class="fas fa-clock me-1"></i>Menunggu verifikasi</span>
                  <?php elseif ($status === 'valid'): ?>
                    <span class="text-success"><i class="fas fa-check-circle me-1"></i>Terverifikasi</span>
                  <?php else: ?>
                    <span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>Perlu diperbaiki</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (in_array($pendaftar['status'], ['draft'])): ?>
            <div class="alert alert-warning rounded-3 mt-3" style="font-size:0.85rem">
              <i class="fas fa-exclamation-triangle me-2"></i>
              Upload semua dokumen dan klik <strong>Submit</strong> untuk mengirim berkas.
            </div>
            <form method="POST" action="submit-berkas.php">
              <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-paper-plane me-2"></i>Submit Berkas Pendaftaran
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Hasil & Daftar Ulang Info -->
      <?php if ($hasil): ?>
      <div class="col-12">
        <div class="info-card">
          <div class="info-card-header">
            <h6><i class="fas fa-bullhorn me-2 text-primary"></i>Hasil Seleksi</h6>
          </div>
          <div class="info-card-body">
            <div class="row align-items-center">
              <div class="col-md-8">
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?= $hasil['status_kelulusan'] === 'diterima' ? '<span class="badge bg-success fs-6">✅ DITERIMA</span>' : '<span class="badge bg-danger fs-6">❌ TIDAK DITERIMA</span>' ?></span></div>
                <?php if ($hasil['nomor_registrasi']): ?>
                <div class="info-row"><span class="info-label">No. Registrasi</span><span class="info-value fw-700 text-primary" style="font-size:1.1rem"><?= $hasil['nomor_registrasi'] ?></span></div>
                <?php endif; ?>
                <?php if ($hasil['catatan_resmi']): ?>
                <div class="info-row"><span class="info-label">Keterangan</span><span class="info-value"><?= $hasil['catatan_resmi'] ?></span></div>
                <?php endif; ?>
              </div>
              <?php if ($hasil['status_kelulusan'] === 'diterima' && !$daftar_ulang): ?>
              <div class="col-md-4 text-end">
                <a href="daftar-ulang.php" class="btn btn-primary btn-lg">
                  <i class="fas fa-arrow-right me-2"></i>Daftar Ulang Sekarang
                </a>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($daftar_ulang): ?>
      <div class="col-12">
        <div class="info-card">
          <div class="info-card-header">
            <h6><i class="fas fa-credit-card me-2 text-primary"></i>Status Daftar Ulang</h6>
          </div>
          <div class="info-card-body">
            <div class="row g-3">
              <div class="col-md-3 text-center">
                <div class="stat-number" style="font-size:1.5rem;font-family:'Playfair Display',serif;color:var(--primary-dark)"><?= formatRupiah($daftar_ulang['total_bayar']) ?></div>
                <div class="text-muted" style="font-size:0.8rem">Total Pembayaran</div>
              </div>
              <div class="col-md-3">
                <div class="info-row"><span class="info-label">No. Transaksi</span><span class="info-value"><?= $daftar_ulang['no_transaksi'] ?></span></div>
                <div class="info-row"><span class="info-label">Metode</span><span class="info-value"><?= ucwords(str_replace('_',' ',$daftar_ulang['metode_bayar'])) ?></span></div>
              </div>
              <div class="col-md-3">
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?= statusBadge($daftar_ulang['status_bayar']) ?></span></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
