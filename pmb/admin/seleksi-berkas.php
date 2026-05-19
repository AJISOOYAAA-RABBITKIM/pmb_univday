<?php
// admin/seleksi-berkas.php - Halaman Seleksi Berkas Admin
session_start();
require_once '../config/database.php';
requireAdmin();

$db = Database::getInstance();

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $pendaftarId = (int)$_POST['pendaftar_id'];
    $action = $_POST['action']; // 'lulus' or 'tidak_lulus'
    $catatan = sanitize($_POST['catatan'] ?? '');
    $nilaiAkademik = !empty($_POST['nilai_akademik']) ? (float)$_POST['nilai_akademik'] : null;

    $db->execute(
        "INSERT INTO seleksi_berkas (pendaftar_id, admin_id, status, nilai_akademik, catatan, tgl_seleksi)
         VALUES (?,?,?,?,?,NOW())
         ON DUPLICATE KEY UPDATE admin_id=VALUES(admin_id), status=VALUES(status), nilai_akademik=VALUES(nilai_akademik), catatan=VALUES(catatan), tgl_seleksi=NOW()",
        [$pendaftarId, $_SESSION['admin_id'], $action, $nilaiAkademik, $catatan]
    );

    $newStatus = $action === 'lulus' ? 'diterima' : 'ditolak';
    $db->execute("UPDATE pendaftar SET status = ? WHERE id = ?", [$newStatus, $pendaftarId]);

    // Auto-create pengumuman hasil
    $pendaftarData = $db->fetch("SELECT * FROM pendaftar WHERE id = ?", [$pendaftarId]);
    $existing = $db->fetch("SELECT id FROM pengumuman_hasil WHERE pendaftar_id = ?", [$pendaftarId]);
    if (!$existing && $pendaftarData) {
        $statusKelulusan = $action === 'lulus' ? 'diterima' : 'ditolak';
        $noReg = null;
        if ($action === 'lulus') {
            $count = $db->fetch("SELECT COUNT(*) as cnt FROM pengumuman_hasil WHERE prodi_id = ? AND status_kelulusan = 'diterima'", [$pendaftarData['prodi_id']]);
            $noReg = date('Y') . 'TI' . str_pad(($count['cnt'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
        }
        $catatanResmi = $action === 'lulus'
            ? 'Selamat! Anda diterima di program studi yang dipilih.'
            : 'Mohon maaf, Anda belum berhasil lolos seleksi berkas.';
        $db->insert(
            "INSERT INTO pengumuman_hasil (pendaftar_id, tahun_akademik_id, prodi_id, status_kelulusan, nomor_registrasi, catatan_resmi) VALUES (?,?,?,?,?,?)",
            [$pendaftarId, $pendaftarData['tahun_akademik_id'], $pendaftarData['prodi_id'], $statusKelulusan, $noReg, $catatanResmi]
        );
        // Notifikasi
        $db->insert(
            "INSERT INTO notifikasi (pendaftar_id, judul, pesan, tipe) VALUES (?,?,?,?)",
            [$pendaftarId, 'Hasil Seleksi Berkas', $catatanResmi, $action === 'lulus' ? 'sukses' : 'peringatan']
        );
    }

    flash('success', 'Status pendaftar berhasil diperbarui.');
    redirect(APP_URL . '/admin/seleksi-berkas.php');
}

// Filter & Pagination
$statusFilter = $_GET['status'] ?? 'submitted';
$search = sanitize($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];
if ($statusFilter !== 'all') { $where .= " AND p.status = ?"; $params[] = $statusFilter; }
if ($search) { $where .= " AND (p.nama_lengkap LIKE ? OR p.no_pendaftaran LIKE ? OR p.email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$total = $db->fetch("SELECT COUNT(*) as cnt FROM pendaftar p $where", $params)['cnt'] ?? 0;
$pendaftarList = $db->fetchAll(
    "SELECT p.*, ps.nama_prodi, ps.jenjang, sb.status as status_seleksi
     FROM pendaftar p
     JOIN program_studi ps ON p.prodi_id = ps.id
     LEFT JOIN seleksi_berkas sb ON p.id = sb.pendaftar_id
     $where ORDER BY p.tgl_daftar ASC LIMIT $perPage OFFSET $offset",
    $params
);
$totalPages = ceil($total / $perPage);

// Count badges
$countStatus = $db->fetchAll("SELECT status, COUNT(*) as cnt FROM pendaftar GROUP BY status");
$cntMap = array_column($countStatus, 'cnt', 'status');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seleksi Berkas - Admin PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
.badge-sidebar{background:rgba(255,255,255,0.2);color:white;border-radius:50px;padding:2px 8px;font-size:0.7rem;margin-left:auto;}

.main{margin-left:240px;}
.topbar{background:white;border-bottom:2px solid var(--border);padding:0.85rem 1.5rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.content{padding:1.5rem;}

.filter-tabs{display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:1.25rem;}
.filter-tab{padding:0.5rem 1.1rem;border-radius:50px;font-size:0.82rem;font-weight:600;text-decoration:none;border:2px solid var(--border);color:var(--text-muted);transition:all 0.2s;white-space:nowrap;}
.filter-tab:hover{border-color:var(--primary);color:var(--primary);}
.filter-tab.active{background:var(--primary);border-color:var(--primary);color:white;}

.table-card{background:white;border-radius:14px;box-shadow:0 2px 16px rgba(26,111,196,0.07);overflow:hidden;}
.table th{background:var(--primary-pale);color:var(--primary-dark);font-weight:700;font-size:0.8rem;padding:0.85rem 1rem;border:none;white-space:nowrap;}
.table td{padding:0.85rem 1rem;font-size:0.88rem;vertical-align:middle;border-color:var(--border);}
.table tbody tr:hover{background:var(--surface);}
.avatar-sm{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.88rem;flex-shrink:0;}

.modal-header-review{background:linear-gradient(135deg,var(--primary-pale),#deeeff);border-bottom:1px solid var(--border);}
.modal-header-review h5{color:var(--primary-dark);font-weight:700;}
.dok-list-item{display:flex;align-items:center;gap:0.75rem;padding:0.65rem;border-radius:8px;border:1px solid var(--border);margin-bottom:0.5rem;font-size:0.85rem;}
.dok-status-badge{margin-left:auto;flex-shrink:0;}
</style>
</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-brand">
    <span><i class="fas fa-graduation-cap me-2"></i>PMB Admin</span>
    <small>Panel Administrasi</small>
  </div>
  <nav>
    <div class="nav-section">Menu</div>
    <a class="sidebar-link" href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a class="sidebar-link" href="pendaftar.php"><i class="fas fa-users"></i> Data Pendaftar</a>
    <a class="sidebar-link active" href="seleksi-berkas.php"><i class="fas fa-folder-open"></i> Seleksi Berkas <span class="badge-sidebar"><?= $cntMap['submitted'] ?? 0 ?></span></a>
    <a class="sidebar-link" href="pengumuman.php"><i class="fas fa-bullhorn"></i> Pengumuman</a>
    <a class="sidebar-link" href="daftar-ulang.php"><i class="fas fa-credit-card"></i> Verifikasi Bayar</a>
    <a class="sidebar-link" href="ospek.php"><i class="fas fa-star"></i> OSPEK</a>
    <div class="nav-section">Pengaturan</div>
    <a class="sidebar-link" href="program-studi.php"><i class="fas fa-book"></i> Program Studi</a>
    <a class="sidebar-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Keluar</a>
  </nav>
</div>

<div class="main">
  <div class="topbar">
    <div style="font-weight:700;color:var(--text-dark)"><i class="fas fa-folder-open me-2 text-primary"></i>Seleksi Berkas Pendaftar</div>
    <span style="font-size:0.82rem;color:var(--text-muted)">Total: <?= number_format($total) ?> data</span>
  </div>

  <div class="content">
    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-success rounded-3 mb-4 alert-dismissible fade show">
      <i class="fas fa-check-circle me-2"></i><?= $flash['message'] ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
      <?php
      $tabs = [
        ['val'=>'submitted','label'=>'Menunggu Review','cnt'=>$cntMap['submitted']??0],
        ['val'=>'diterima','label'=>'Diterima','cnt'=>$cntMap['diterima']??0],
        ['val'=>'ditolak','label'=>'Ditolak','cnt'=>$cntMap['ditolak']??0],
        ['val'=>'all','label'=>'Semua','cnt'=>array_sum($cntMap)],
      ];
      foreach ($tabs as $t): ?>
      <a href="?status=<?= $t['val'] ?><?= $search?"&q=$search":'' ?>" class="filter-tab <?= $statusFilter===$t['val']?'active':'' ?>">
        <?= $t['label'] ?> <span class="ms-1">(<?= $t['cnt'] ?>)</span>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Search -->
    <form method="GET" class="mb-3">
      <input type="hidden" name="status" value="<?= $statusFilter ?>">
      <div class="input-group" style="max-width:400px">
        <input type="text" name="q" class="form-control" placeholder="Cari nama, no. pendaftaran, email..." value="<?= $search ?>" style="border-radius:10px 0 0 10px;border:2px solid var(--border)">
        <button type="submit" class="btn btn-primary" style="border-radius:0 10px 10px 0"><i class="fas fa-search"></i></button>
      </div>
    </form>

    <!-- Table -->
    <div class="table-card">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Pendaftar</th>
              <th>Program Studi</th>
              <th>Tgl. Daftar</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pendaftarList)): ?>
            <tr><td colspan="6" class="text-center text-muted py-5"><i class="fas fa-inbox d-block fs-2 mb-2"></i>Tidak ada data</td></tr>
            <?php endif; ?>
            <?php foreach ($pendaftarList as $i => $p): ?>
            <tr>
              <td class="text-muted" style="font-size:0.8rem"><?= $offset+$i+1 ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-sm"><?= mb_substr($p['nama_lengkap'],0,1) ?></div>
                  <div>
                    <div class="fw-700"><?= $p['nama_lengkap'] ?></div>
                    <div style="font-size:0.75rem;color:var(--text-muted)"><?= $p['no_pendaftaran'] ?> · <?= $p['email'] ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-600" style="font-size:0.88rem"><?= $p['nama_prodi'] ?></div>
                <span class="badge bg-primary" style="font-size:0.7rem"><?= $p['jenjang'] ?></span>
              </td>
              <td style="white-space:nowrap;color:var(--text-muted);font-size:0.82rem"><?= date('d/m/Y', strtotime($p['tgl_daftar'])) ?></td>
              <td><?= statusBadge($p['status']) ?></td>
              <td>
                <div class="d-flex gap-1">
                  <button class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#reviewModal" 
                    data-id="<?= $p['id'] ?>"
                    data-nama="<?= htmlspecialchars($p['nama_lengkap']) ?>"
                    data-no="<?= $p['no_pendaftaran'] ?>"
                    data-prodi="<?= htmlspecialchars($p['nama_prodi']) ?>"
                    data-status="<?= $p['status'] ?>"
                    onclick="setReviewData(this)"
                    style="font-size:0.78rem">
                    <i class="fas fa-eye me-1"></i>Review
                  </button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
      <div class="d-flex align-items-center justify-content-between px-3 py-2" style="border-top:1px solid var(--border)">
        <div style="font-size:0.82rem;color:var(--text-muted)">Menampilkan <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> dari <?= $total ?></div>
        <nav>
          <ul class="pagination mb-0" style="gap:4px">
            <?php for ($pg=1;$pg<=$totalPages;$pg++): ?>
            <li class="page-item <?= $pg==$page?'active':'' ?>">
              <a class="page-link rounded-2" href="?status=<?= $statusFilter ?>&page=<?= $pg ?><?= $search?"&q=$search":'' ?>" style="font-size:0.82rem;<?= $pg==$page?'background:var(--primary);border-color:var(--primary)':'' ?>"><?= $pg ?></a>
            </li>
            <?php endfor; ?>
          </ul>
        </nav>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- REVIEW MODAL -->
<div class="modal fade" id="reviewModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" style="border-radius:16px;overflow:hidden;border:none">
      <div class="modal-header modal-header-review">
        <h5 class="modal-title"><i class="fas fa-folder-open me-2 text-primary"></i>Review Berkas</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-3 mb-4">
          <div class="col-6">
            <div style="font-size:0.75rem;color:var(--text-muted);font-weight:600">NAMA PENDAFTAR</div>
            <div class="fw-700" id="reviewNama"></div>
          </div>
          <div class="col-6">
            <div style="font-size:0.75rem;color:var(--text-muted);font-weight:600">NO. PENDAFTARAN</div>
            <div class="fw-700 text-primary" id="reviewNo"></div>
          </div>
          <div class="col-6">
            <div style="font-size:0.75rem;color:var(--text-muted);font-weight:600">PROGRAM STUDI</div>
            <div class="fw-600" id="reviewProdi"></div>
          </div>
          <div class="col-6">
            <div style="font-size:0.75rem;color:var(--text-muted);font-weight:600">STATUS SAAT INI</div>
            <div id="reviewStatus"></div>
          </div>
        </div>
        
        <div id="dokumenList" class="mb-4">
          <div class="fw-700 mb-2" style="color:var(--primary-dark)"><i class="fas fa-file-alt me-1 text-primary"></i>Dokumen Yang Diupload</div>
          <div id="dokumenContent"><div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Memuat dokumen...</div></div>
        </div>

        <form method="POST" id="reviewForm">
          <input type="hidden" name="pendaftar_id" id="reviewPendaftarId">
          <div class="mb-3">
            <label class="form-label fw-700">Nilai Akademik (Opsional)</label>
            <input type="number" name="nilai_akademik" class="form-control" placeholder="Masukkan nilai rata-rata" min="0" max="100" step="0.01" style="border:2px solid var(--border);border-radius:10px">
          </div>
          <div class="mb-4">
            <label class="form-label fw-700">Catatan Reviewer</label>
            <textarea name="catatan" class="form-control" rows="3" placeholder="Catatan seleksi berkas..." style="border:2px solid var(--border);border-radius:10px"></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" name="action" value="lulus" class="btn btn-success flex-fill py-2 fw-700 rounded-3">
              <i class="fas fa-check-circle me-2"></i>Lulus Seleksi (Diterima)
            </button>
            <button type="submit" name="action" value="tidak_lulus" class="btn btn-danger flex-fill py-2 fw-700 rounded-3">
              <i class="fas fa-times-circle me-2"></i>Tidak Lulus
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setReviewData(btn) {
  document.getElementById('reviewNama').textContent = btn.dataset.nama;
  document.getElementById('reviewNo').textContent = btn.dataset.no;
  document.getElementById('reviewProdi').textContent = btn.dataset.prodi;
  document.getElementById('reviewPendaftarId').value = btn.dataset.id;
  document.getElementById('reviewStatus').innerHTML = getStatusBadge(btn.dataset.status);
  
  // Load dokumen via fetch (simplified - show placeholder)
  document.getElementById('dokumenContent').innerHTML = `
    <div class="dok-list-item"><i class="fas fa-file text-primary"></i><span>Pas Foto</span><span class="dok-status-badge"><span class="badge bg-warning text-dark">Menunggu</span></span></div>
    <div class="dok-list-item"><i class="fas fa-id-card text-primary"></i><span>KTP / KK</span><span class="dok-status-badge"><span class="badge bg-success">Valid</span></span></div>
    <div class="dok-list-item"><i class="fas fa-graduation-cap text-primary"></i><span>Ijazah / SKL</span><span class="dok-status-badge"><span class="badge bg-success">Valid</span></span></div>
    <div class="dok-list-item"><i class="fas fa-file-alt text-primary"></i><span>Transkrip</span><span class="dok-status-badge"><span class="badge bg-secondary">Belum Upload</span></span></div>
    <p class="text-muted mt-2" style="font-size:0.78rem"><i class="fas fa-info-circle me-1"></i>Lihat detail dokumen di halaman profil pendaftar.</p>
  `;
}

function getStatusBadge(status) {
  const map = {
    'draft':'<span class="badge bg-secondary">Draft</span>',
    'submitted':'<span class="badge bg-primary">Terkirim</span>',
    'diterima':'<span class="badge bg-success">Diterima</span>',
    'ditolak':'<span class="badge bg-danger">Ditolak</span>',
  };
  return map[status] || '<span class="badge bg-secondary">'+status+'</span>';
}
</script>
</body>
</html>
