<?php
// upload-dokumen.php - Halaman Upload Dokumen
session_start();
require_once 'config/database.php';
requireLogin();

$db = Database::getInstance();
$pendaftar = $db->fetch("SELECT * FROM pendaftar WHERE id = ?", [$_SESSION['pendaftar_id']]);

$dokumen = $db->fetchAll("SELECT * FROM dokumen_pendaftar WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
$uploadedMap = [];
foreach ($dokumen as $d) $uploadedMap[$d['jenis_dokumen']] = $d;

$docsRequired = [
    'foto'                   => ['label' => 'Pas Foto 3x4', 'icon' => 'fa-image', 'desc' => 'Format JPG/PNG, background merah/biru, maks 2MB'],
    'ktp'                    => ['label' => 'KTP / Kartu Keluarga', 'icon' => 'fa-id-card', 'desc' => 'Scan KTP atau Kartu Keluarga, format JPG/PDF, maks 2MB'],
    'ijazah'                 => ['label' => 'Ijazah / SKL', 'icon' => 'fa-graduation-cap', 'desc' => 'Scan Ijazah/Surat Keterangan Lulus, format JPG/PDF, maks 5MB'],
    'transkrip_nilai'        => ['label' => 'Transkrip / SKHU', 'icon' => 'fa-file-alt', 'desc' => 'Scan transkrip nilai atau SKHU, format JPG/PDF, maks 5MB'],
    'surat_keterangan_lulus' => ['label' => 'Surat Keterangan Lulus', 'icon' => 'fa-certificate', 'desc' => 'SKL dari sekolah, format JPG/PDF, maks 2MB'],
    'kartu_keluarga'         => ['label' => 'Kartu Keluarga', 'icon' => 'fa-users', 'desc' => 'Scan KK yang berlaku, format JPG/PDF, maks 2MB'],
    'prestasi'               => ['label' => 'Sertifikat Prestasi', 'icon' => 'fa-trophy', 'desc' => '(Opsional) Sertifikat kejuaraan/prestasi, format JPG/PDF, maks 5MB'],
];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['dokumen_file'])) {
    $jenisDok = sanitize($_POST['jenis_dokumen'] ?? '');
    
    if (!array_key_exists($jenisDok, $docsRequired)) {
        $message = 'Jenis dokumen tidak valid.';
        $messageType = 'danger';
    } elseif (!isset($_FILES['dokumen_file']) || $_FILES['dokumen_file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Gagal mengupload file. Pastikan file tidak kosong.';
        $messageType = 'danger';
    } else {
        $file = $_FILES['dokumen_file'];
        $allowedMimes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
        $maxSize = 5 * 1024 * 1024;

        if (!in_array($file['type'], $allowedMimes)) {
            $message = 'Format file tidak didukung. Hanya JPG, PNG, dan PDF.';
            $messageType = 'danger';
        } elseif ($file['size'] > $maxSize) {
            $message = 'Ukuran file terlalu besar. Maksimal 5MB.';
            $messageType = 'danger';
        } else {
            $uploadDir = __DIR__ . '/uploads/dokumen/' . $_SESSION['pendaftar_id'] . '/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newName = $jenisDok . '_' . time() . '.' . $ext;
            $destination = $uploadDir . $newName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $relPath = 'uploads/dokumen/' . $_SESSION['pendaftar_id'] . '/' . $newName;

                // Hapus dokumen lama jika ada
                if (isset($uploadedMap[$jenisDok])) {
                    $oldPath = __DIR__ . '/' . $uploadedMap[$jenisDok]['path_file'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                    $db->execute("DELETE FROM dokumen_pendaftar WHERE id = ?", [$uploadedMap[$jenisDok]['id']]);
                }

                $db->insert(
                    "INSERT INTO dokumen_pendaftar (pendaftar_id, jenis_dokumen, nama_file, path_file, ukuran_file, mime_type) VALUES (?,?,?,?,?,?)",
                    [$_SESSION['pendaftar_id'], $jenisDok, $file['name'], $relPath, $file['size'], $file['type']]
                );
                $message = 'Dokumen <strong>' . $docsRequired[$jenisDok]['label'] . '</strong> berhasil diupload!';
                $messageType = 'success';

                // Refresh
                $dokumen = $db->fetchAll("SELECT * FROM dokumen_pendaftar WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
                $uploadedMap = [];
                foreach ($dokumen as $d) $uploadedMap[$d['jenis_dokumen']] = $d;
            } else {
                $message = 'Gagal menyimpan file. Hubungi admin.';
                $messageType = 'danger';
            }
        }
    }
}

// Hitung progress
$wajib = ['foto','ktp','ijazah','transkrip_nilai','surat_keterangan_lulus','kartu_keluarga'];
$uploaded = 0;
foreach ($wajib as $w) { if (isset($uploadedMap[$w])) $uploaded++; }
$progress = round($uploaded / count($wajib) * 100);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Dokumen - PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a6fc4;--primary-light:#3b8de0;--primary-dark:#0d4f94;--primary-pale:#e8f2fd;--surface:#f4f8fe;--border:#d0e3f8;--text-dark:#0f1c33;--text-muted:#6b84a3;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);}
.sidebar{width:240px;min-height:100vh;background:linear-gradient(180deg,#0a3d6b,var(--primary-dark) 60%,var(--primary));position:fixed;left:0;top:0;z-index:100;overflow-y:auto;}
.sidebar-brand{padding:1.25rem;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-brand span{color:white;font-weight:800;font-size:0.95rem;}
.sidebar-brand small{color:rgba(255,255,255,0.5);display:block;font-size:0.7rem;}
.sidebar-user{padding:1rem 1.25rem;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-avatar{width:38px;height:38px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:0.6rem 1.25rem;color:rgba(255,255,255,0.7);text-decoration:none;font-size:0.85rem;font-weight:500;border-left:3px solid transparent;transition:all 0.2s;}
.sidebar-link:hover,.sidebar-link.active{color:white;background:rgba(255,255,255,0.08);border-left-color:rgba(255,255,255,0.6);}
.sidebar-link i{width:16px;text-align:center;}
.nav-section{padding:0.75rem 1.25rem 0.25rem;font-size:0.65rem;color:rgba(255,255,255,0.4);font-weight:700;text-transform:uppercase;letter-spacing:1.5px;}

.main{margin-left:240px;}
.topbar{background:white;border-bottom:2px solid var(--border);padding:0.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.content{padding:1.5rem;}

.progress-card{background:white;border-radius:16px;box-shadow:0 4px 24px rgba(26,111,196,0.08);padding:1.5rem;margin-bottom:1.5rem;}
.progress-bar-custom{height:10px;border-radius:50px;background:var(--border);overflow:hidden;}
.progress-fill{height:100%;border-radius:50px;background:linear-gradient(90deg,var(--primary),var(--primary-light));transition:width 0.5s ease;}

.dok-card{background:white;border-radius:14px;box-shadow:0 2px 16px rgba(26,111,196,0.07);padding:1.25rem;border:2px solid transparent;transition:all 0.25s;margin-bottom:1rem;}
.dok-card:hover{border-color:var(--primary-light);box-shadow:0 6px 24px rgba(26,111,196,0.12);}
.dok-card.uploaded{border-color:rgba(34,197,94,0.4);background:linear-gradient(135deg,#f0fdf4,white);}
.dok-card.invalid{border-color:rgba(239,68,68,0.4);background:linear-gradient(135deg,#fef2f2,white);}
.dok-card.pending{border-color:rgba(234,179,8,0.4);background:linear-gradient(135deg,#fefce8,white);}

.dok-icon-wrap{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;}
.dik-blue{background:var(--primary-pale);color:var(--primary);}
.dik-green{background:#dcfce7;color:#16a34a;}
.dik-red{background:#fee2e2;color:#dc2626;}
.dik-yellow{background:#fef3c7;color:#d97706;}

.upload-zone{border:2px dashed var(--border);border-radius:10px;padding:1.5rem;text-align:center;cursor:pointer;transition:all 0.2s;background:var(--surface);}
.upload-zone:hover,.upload-zone.dragover{border-color:var(--primary);background:var(--primary-pale);}
.upload-zone input[type=file]{display:none;}

.btn-upload{background:linear-gradient(135deg,var(--primary),var(--primary-light));border:none;border-radius:8px;padding:0.55rem 1.25rem;color:white;font-weight:600;font-size:0.85rem;cursor:pointer;transition:all 0.2s;}
.btn-upload:hover{opacity:0.9;transform:translateY(-1px);}
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-brand">
    <span><i class="fas fa-graduation-cap me-2"></i>PMB Portal</span>
    <small>Mahasiswa</small>
  </div>
  <div class="sidebar-user">
    <div class="d-flex align-items-center gap-2">
      <div class="sidebar-avatar"><?= mb_substr($pendaftar['nama_lengkap'],0,1) ?></div>
      <div>
        <div style="color:white;font-weight:700;font-size:0.82rem"><?= mb_substr($pendaftar['nama_lengkap'],0,18) ?>...</div>
        <div style="color:rgba(255,255,255,0.5);font-size:0.7rem"><?= $pendaftar['no_pendaftaran'] ?></div>
      </div>
    </div>
  </div>
  <nav>
    <div class="nav-section">Menu</div>
    <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="upload-dokumen.php" class="sidebar-link active"><i class="fas fa-upload"></i> Upload Dokumen</a>
    <a href="pengumuman-hasil.php" class="sidebar-link"><i class="fas fa-bullhorn"></i> Pengumuman Hasil</a>
    <a href="daftar-ulang.php" class="sidebar-link"><i class="fas fa-credit-card"></i> Daftar Ulang</a>
    <a href="info-ospek.php" class="sidebar-link"><i class="fas fa-star"></i> Info OSPEK</a>
    <div class="nav-section">Akun</div>
    <a href="logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Keluar</a>
  </nav>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div style="font-weight:700;color:var(--text-dark)"><i class="fas fa-upload me-2 text-primary"></i>Upload Dokumen</div>
    <a href="dashboard.php" style="font-size:0.85rem;color:var(--text-muted);text-decoration:none"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
  </div>

  <div class="content">
    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
      <i class="fas fa-<?= $messageType==='success'?'check-circle':'exclamation-circle' ?> me-2"></i>
      <?= $message ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Progress -->
    <div class="progress-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <h6 class="fw-700 mb-0" style="color:var(--primary-dark)"><i class="fas fa-chart-pie me-2 text-primary"></i>Kelengkapan Dokumen Wajib</h6>
        <span class="fw-700" style="color:var(--primary);font-size:1.1rem"><?= $uploaded ?>/<?= count($wajib) ?></span>
      </div>
      <div class="progress-bar-custom mb-2">
        <div class="progress-fill" style="width:<?= $progress ?>%"></div>
      </div>
      <div style="font-size:0.82rem;color:var(--text-muted)">
        <?php if ($progress == 100): ?>
          <span class="text-success fw-600"><i class="fas fa-check-circle me-1"></i>Semua dokumen wajib telah diupload!</span>
        <?php else: ?>
          <span>Masih ada <?= count($wajib) - $uploaded ?> dokumen wajib yang perlu diupload.</span>
        <?php endif; ?>
      </div>
      <?php if ($progress == 100 && $pendaftar['status'] === 'draft'): ?>
      <form method="POST" action="submit-berkas.php" class="mt-3">
        <button type="submit" class="btn btn-success rounded-pill px-4 py-2 fw-700">
          <i class="fas fa-paper-plane me-2"></i>Submit Berkas Pendaftaran Sekarang
        </button>
      </form>
      <?php endif; ?>
    </div>

    <!-- Dokumen List -->
    <div class="row g-3">
      <?php foreach ($docsRequired as $key => $info):
        $uploaded_doc = $uploadedMap[$key] ?? null;
        $isWajib = in_array($key, $wajib);
        $cardClass = '';
        $iconClass = 'dik-blue';
        $statusBadge = '';
        if ($uploaded_doc) {
          if ($uploaded_doc['status_verifikasi'] === 'valid') { $cardClass = 'uploaded'; $iconClass = 'dik-green'; $statusBadge = '<span class="badge bg-success">✓ Terverifikasi</span>'; }
          elseif ($uploaded_doc['status_verifikasi'] === 'tidak_valid') { $cardClass = 'invalid'; $iconClass = 'dik-red'; $statusBadge = '<span class="badge bg-danger">✗ Tidak Valid</span>'; }
          else { $cardClass = 'pending'; $iconClass = 'dik-yellow'; $statusBadge = '<span class="badge bg-warning text-dark">⏳ Menunggu Verifikasi</span>'; }
        }
      ?>
      <div class="col-lg-6">
        <div class="dok-card <?= $cardClass ?>">
          <div class="d-flex align-items-start gap-3 mb-3">
            <div class="dok-icon-wrap <?= $iconClass ?>">
              <i class="fas <?= $info['icon'] ?>"></i>
            </div>
            <div class="flex-grow-1">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-700" style="font-size:0.92rem;color:var(--text-dark)"><?= $info['label'] ?></span>
                <?php if ($isWajib): ?><span class="badge" style="background:#fee2e2;color:#dc2626;font-size:0.65rem">WAJIB</span><?php else: ?><span class="badge bg-secondary" style="font-size:0.65rem">OPSIONAL</span><?php endif; ?>
              </div>
              <div style="font-size:0.78rem;color:var(--text-muted);margin-top:2px"><?= $info['desc'] ?></div>
              <?php if ($uploaded_doc): ?>
              <div class="mt-1"><?= $statusBadge ?></div>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($uploaded_doc): ?>
          <!-- Already uploaded -->
          <div style="background:rgba(0,0,0,0.03);border-radius:8px;padding:0.6rem 0.85rem;margin-bottom:0.75rem;display:flex;align-items:center;gap:8px;font-size:0.8rem">
            <i class="fas fa-file text-primary"></i>
            <span style="color:var(--text-dark);font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1"><?= $uploaded_doc['nama_file'] ?></span>
            <span style="color:var(--text-muted)"><?= round($uploaded_doc['ukuran_file']/1024) ?>KB</span>
          </div>
          <?php if ($uploaded_doc['status_verifikasi'] !== 'valid'): ?>
          <div>
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="jenis_dokumen" value="<?= $key ?>">
              <label class="upload-zone d-block" id="zone_<?= $key ?>">
                <input type="file" name="dokumen_file" accept=".jpg,.jpeg,.png,.pdf" onchange="handleFileSelect(this,'<?= $key ?>')">
                <i class="fas fa-sync-alt text-primary mb-1"></i>
                <div style="font-size:0.8rem;color:var(--text-muted)">Klik untuk ganti file</div>
              </label>
              <button type="submit" class="btn-upload w-100 mt-2" style="display:none" id="btn_<?= $key ?>">
                <i class="fas fa-upload me-1"></i> Upload Ulang
              </button>
            </form>
          </div>
          <?php else: ?>
          <div class="text-success" style="font-size:0.82rem"><i class="fas fa-lock me-1"></i>Dokumen telah diverifikasi, tidak dapat diubah.</div>
          <?php endif; ?>
          <?php else: ?>
          <!-- Not uploaded yet -->
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="jenis_dokumen" value="<?= $key ?>">
            <label class="upload-zone" id="zone_<?= $key ?>">
              <input type="file" name="dokumen_file" accept=".jpg,.jpeg,.png,.pdf" onchange="handleFileSelect(this,'<?= $key ?>')">
              <i class="fas fa-cloud-upload-alt text-primary mb-1 fs-4"></i>
              <div style="font-weight:600;font-size:0.88rem;color:var(--text-dark);margin-bottom:2px">Klik untuk upload</div>
              <div style="font-size:0.75rem;color:var(--text-muted)">JPG, PNG, atau PDF</div>
            </label>
            <div id="preview_<?= $key ?>" style="display:none;margin-top:0.5rem;font-size:0.82rem;color:var(--text-muted);padding:0.5rem;background:var(--surface);border-radius:6px"></div>
            <button type="submit" class="btn-upload w-100 mt-2" style="display:none" id="btn_<?= $key ?>">
              <i class="fas fa-upload me-1"></i> Upload Dokumen
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function handleFileSelect(input, key) {
  const btn = document.getElementById('btn_' + key);
  const preview = document.getElementById('preview_' + key);
  if (input.files && input.files[0]) {
    const file = input.files[0];
    if (btn) { btn.style.display = 'block'; btn.textContent = '⬆ Upload: ' + file.name; }
    if (preview) { preview.style.display = 'block'; preview.innerHTML = '<i class="fas fa-file me-1"></i>' + file.name + ' (' + Math.round(file.size/1024) + 'KB)'; }
    document.getElementById('zone_' + key).style.borderColor = '#1a6fc4';
    document.getElementById('zone_' + key).style.background = '#e8f2fd';
  }
}

// Drag and drop
document.querySelectorAll('.upload-zone').forEach(zone => {
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('dragover');
    const input = zone.querySelector('input[type=file]');
    if (input && e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      const key = zone.id.replace('zone_','');
      handleFileSelect(input, key);
    }
  });
});
</script>
</body>
</html>
