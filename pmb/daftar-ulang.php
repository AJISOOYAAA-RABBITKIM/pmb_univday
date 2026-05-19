<?php
// daftar-ulang.php - Halaman Daftar Ulang & Pembayaran
session_start();
require_once 'config/database.php';
requireLogin();

$db = Database::getInstance();
$pendaftar = $db->fetch(
    "SELECT p.*, ps.nama_prodi, ps.fakultas, ps.jenjang, ps.ukt_min, ps.ukt_max
     FROM pendaftar p JOIN program_studi ps ON p.prodi_id = ps.id WHERE p.id = ?",
    [$_SESSION['pendaftar_id']]
);

$hasil = $db->fetch("SELECT * FROM pengumuman_hasil WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
$daftarUlang = $db->fetch("SELECT * FROM daftar_ulang WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);

// Redirect if not accepted
if (!$hasil || $hasil['status_kelulusan'] !== 'diterima') {
    flash('error', 'Halaman daftar ulang hanya untuk pendaftar yang diterima.');
    redirect(APP_URL . '/dashboard.php');
}

$message = ''; $messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$daftarUlang) {
    $metodeBayar = sanitize($_POST['metode_bayar'] ?? '');
    $nominalUkt = (float)($_POST['nominal_ukt'] ?? 0);
    $biayaLain = 750000; // Biaya lain-lain tetap
    $total = $nominalUkt + $biayaLain;
    $noTrx = 'TRX' . date('Y') . str_pad(rand(1,99999), 5, '0', STR_PAD_LEFT);

    if ($nominalUkt < $pendaftar['ukt_min'] || $nominalUkt > $pendaftar['ukt_max']) {
        $message = 'Nominal UKT di luar rentang yang ditentukan.'; $messageType = 'danger';
    } elseif (empty($metodeBayar)) {
        $message = 'Pilih metode pembayaran.'; $messageType = 'danger';
    } else {
        $bank = sanitize($_POST['bank'] ?? '');
        $noRek = '';
        if ($metodeBayar === 'transfer_bank' || $metodeBayar === 'virtual_account') {
            $rekeningMap = ['BRI' => '0123-01-1234567-89-0', 'BNI' => '0145678901', 'BCA' => '1234567890', 'Mandiri' => '1100098765432'];
            $noRek = $rekeningMap[$bank] ?? '-';
        }

        $db->insert(
            "INSERT INTO daftar_ulang (pendaftar_id, no_transaksi, nominal_ukt, nominal_biaya_lain, total_bayar, metode_bayar, bank, no_rekening_tujuan, status_bayar) VALUES (?,?,?,?,?,?,?,?,'menunggu')",
            [$_SESSION['pendaftar_id'], $noTrx, $nominalUkt, $biayaLain, $total, $metodeBayar, $bank, $noRek]
        );
        $db->execute("UPDATE pendaftar SET status = 'daftar_ulang' WHERE id = ?", [$_SESSION['pendaftar_id']]);
        $message = 'Data daftar ulang berhasil disimpan! Silakan lakukan pembayaran.';
        $messageType = 'success';
        $daftarUlang = $db->fetch("SELECT * FROM daftar_ulang WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
    }
}

// Handle upload bukti bayar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_bayar']) && $daftarUlang) {
    $file = $_FILES['bukti_bayar'];
    if ($file['error'] === UPLOAD_ERR_OK && in_array($file['type'], ['image/jpeg','image/jpg','image/png','application/pdf'])) {
        $dir = __DIR__ . '/uploads/bukti/' . $_SESSION['pendaftar_id'] . '/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fname = 'bukti_' . time() . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $dir . $fname)) {
            $relPath = 'uploads/bukti/' . $_SESSION['pendaftar_id'] . '/' . $fname;
            $db->execute("UPDATE daftar_ulang SET bukti_bayar = ?, status_bayar = 'verifikasi', tgl_bayar = NOW() WHERE id = ?",
                [$relPath, $daftarUlang['id']]);
            $message = 'Bukti pembayaran berhasil diupload, sedang diverifikasi admin.'; $messageType = 'success';
            $daftarUlang = $db->fetch("SELECT * FROM daftar_ulang WHERE pendaftar_id = ?", [$_SESSION['pendaftar_id']]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Ulang - PMB</title>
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

.payment-method{border:2px solid var(--border);border-radius:12px;padding:1rem 1.25rem;cursor:pointer;transition:all 0.2s;margin-bottom:0.75rem;}
.payment-method:hover{border-color:var(--primary-light);}
.payment-method.selected{border-color:var(--primary);background:var(--primary-pale);}
.payment-method input{display:none;}
.payment-icon{width:42px;height:42px;border-radius:10px;background:var(--primary-pale);display:flex;align-items:center;justify-content:center;font-size:1.1rem;color:var(--primary);flex-shrink:0;}

.payment-info-box{background:linear-gradient(135deg,var(--primary-pale),#deeeff);border-radius:12px;padding:1.5rem;border:2px solid var(--primary-light);}
.rekening-num{font-family:monospace;font-size:1.4rem;font-weight:800;color:var(--primary-dark);letter-spacing:2px;}
.total-box{background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:12px;padding:1.5rem;color:white;text-align:center;}
.total-num{font-family:'Playfair Display',serif;font-size:2rem;font-weight:800;}

.status-badge-large{display:inline-flex;align-items:center;gap:8px;padding:0.6rem 1.25rem;border-radius:50px;font-weight:700;font-size:0.9rem;}
.status-menunggu{background:#fef3c7;color:#92400e;}
.status-verifikasi{background:#dbeafe;color:#1e40af;}
.status-lunas{background:#dcfce7;color:#166534;}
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
    <a href="daftar-ulang.php" class="sidebar-link active"><i class="fas fa-credit-card"></i> Daftar Ulang</a>
    <a href="info-ospek.php" class="sidebar-link"><i class="fas fa-star"></i> Info OSPEK</a>
    <div class="nav-section">Akun</div>
    <a href="logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Keluar</a>
  </nav>
</div>

<div class="main">
  <div class="topbar">
    <div style="font-weight:700;color:var(--text-dark)"><i class="fas fa-credit-card me-2 text-primary"></i>Daftar Ulang & Pembayaran</div>
    <a href="dashboard.php" style="font-size:0.85rem;color:var(--text-muted);text-decoration:none"><i class="fas fa-arrow-left me-1"></i>Kembali</a>
  </div>

  <div class="content">
    <!-- Accepted Banner -->
    <div style="background:linear-gradient(135deg,#dcfce7,#a7f3d0);border:2px solid #34d399;border-radius:14px;padding:1.25rem 1.5rem;margin-bottom:1.5rem">
      <div class="d-flex align-items-center gap-3">
        <div style="font-size:2rem">🎉</div>
        <div>
          <div class="fw-800" style="color:#065f46;font-size:1.05rem">Selamat! Anda diterima di <?= $pendaftar['nama_prodi'] ?></div>
          <div style="color:#047857;font-size:0.88rem">No. Registrasi: <strong><?= $hasil['nomor_registrasi'] ?? '-' ?></strong> · Segera selesaikan daftar ulang sebelum batas waktu.</div>
        </div>
      </div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> rounded-3 mb-4 alert-dismissible fade show">
      <i class="fas fa-<?= $messageType==='success'?'check-circle':'exclamation-triangle' ?> me-2"></i><?= $message ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!$daftarUlang): ?>
    <!-- FORM DAFTAR ULANG -->
    <div class="row g-4">
      <div class="col-lg-7">
        <form method="POST">
          <div class="info-card">
            <div class="card-header-blue"><h6><i class="fas fa-money-bill me-2 text-primary"></i>Penetapan UKT</h6></div>
            <div class="card-body-pad">
              <div class="alert alert-info rounded-3 mb-3" style="font-size:0.85rem">
                <i class="fas fa-info-circle me-2"></i>
                Besaran UKT ditentukan berdasarkan penghasilan orang tua. Rentang UKT prodi ini: <strong><?= formatRupiah($pendaftar['ukt_min']) ?> – <?= formatRupiah($pendaftar['ukt_max']) ?></strong>
              </div>
              <div class="mb-3">
                <label class="form-label fw-700">Nominal UKT per Semester <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text" style="border:2px solid var(--border);border-right:none;border-radius:10px 0 0 10px;background:var(--surface);color:var(--text-muted)">Rp</span>
                  <input type="number" name="nominal_ukt" id="uktInput" class="form-control" 
                    min="<?= $pendaftar['ukt_min'] ?>" max="<?= $pendaftar['ukt_max'] ?>" 
                    step="500000" value="<?= $pendaftar['ukt_min'] ?>"
                    style="border:2px solid var(--border);border-left:none;border-radius:0 10px 10px 0"
                    onchange="updateTotal()" oninput="updateTotal()" required>
                </div>
                <div class="form-text">Masukkan nominal sesuai kelompok UKT Anda</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-700">Biaya Lain-lain</label>
                <input type="text" class="form-control" value="Rp 750.000 (biaya administrasi, jas almamater, dll)" readonly style="background:var(--surface);border:2px solid var(--border);border-radius:10px">
              </div>
              <div class="total-box mt-3">
                <div style="font-size:0.8rem;opacity:0.8;margin-bottom:4px">TOTAL PEMBAYARAN</div>
                <div class="total-num" id="totalDisplay">Rp 0</div>
              </div>
            </div>
          </div>

          <div class="info-card">
            <div class="card-header-blue"><h6><i class="fas fa-wallet me-2 text-primary"></i>Metode Pembayaran</h6></div>
            <div class="card-body-pad">
              <input type="hidden" name="metode_bayar" id="metodeBayarInput" required>
              
              <div class="payment-method" onclick="selectMetode('transfer_bank',this)">
                <div class="d-flex align-items-center gap-3">
                  <div class="payment-icon"><i class="fas fa-university"></i></div>
                  <div>
                    <div class="fw-700">Transfer Bank</div>
                    <div style="font-size:0.78rem;color:var(--text-muted)">Transfer ke rekening universitas</div>
                  </div>
                </div>
              </div>
              <div class="payment-method" onclick="selectMetode('virtual_account',this)">
                <div class="d-flex align-items-center gap-3">
                  <div class="payment-icon"><i class="fas fa-qrcode"></i></div>
                  <div>
                    <div class="fw-700">Virtual Account</div>
                    <div style="font-size:0.78rem;color:var(--text-muted)">Bayar via ATM/Mobile Banking</div>
                  </div>
                </div>
              </div>
              <div class="payment-method" onclick="selectMetode('tunai',this)">
                <div class="d-flex align-items-center gap-3">
                  <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                  <div>
                    <div class="fw-700">Tunai (Kasir)</div>
                    <div style="font-size:0.78rem;color:var(--text-muted)">Bayar langsung di kasir universitas</div>
                  </div>
                </div>
              </div>

              <!-- Bank selection (shown for transfer/VA) -->
              <div id="bankSelect" style="display:none;margin-top:1rem">
                <label class="form-label fw-600">Pilih Bank</label>
                <select name="bank" class="form-select" style="border:2px solid var(--border);border-radius:10px">
                  <option value="">-- Pilih Bank --</option>
                  <option value="BRI">Bank BRI</option>
                  <option value="BNI">Bank BNI</option>
                  <option value="BCA">Bank BCA</option>
                  <option value="Mandiri">Bank Mandiri</option>
                </select>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-3 fw-700 rounded-3 fs-6">
            <i class="fas fa-paper-plane me-2"></i>Simpan & Dapatkan Nomor Pembayaran
          </button>
        </form>
      </div>

      <div class="col-lg-5">
        <!-- Ringkasan -->
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-clipboard me-2 text-primary"></i>Ringkasan Pendaftaran</h6></div>
          <div class="card-body-pad">
            <?php $fields = ['Nama'=>$pendaftar['nama_lengkap'],'No. Pendaftaran'=>$pendaftar['no_pendaftaran'],'Program Studi'=>$pendaftar['nama_prodi'],'Fakultas'=>$pendaftar['fakultas'],'No. Registrasi'=>$hasil['nomor_registrasi']??'-'];
            foreach ($fields as $k => $v): ?>
            <div class="d-flex mb-2" style="font-size:0.87rem">
              <span class="text-muted" style="min-width:140px"><?= $k ?></span>
              <span class="fw-600"><?= $v ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="info-card" style="border:2px solid rgba(239,68,68,0.2)">
          <div class="card-body-pad">
            <h6 class="fw-700 text-danger mb-2"><i class="fas fa-calendar-times me-1"></i>Batas Waktu Daftar Ulang</h6>
            <?php $ta = $db->fetch("SELECT * FROM tahun_akademik WHERE id = ?", [$pendaftar['tahun_akademik_id']]); ?>
            <div class="fw-700" style="font-size:1.1rem;color:var(--text-dark)"><?= $ta ? formatTanggal($ta['tgl_daftar_ulang_akhir']) : '-' ?></div>
            <div style="font-size:0.8rem;color:var(--text-muted)">Pastikan pembayaran terverifikasi sebelum tanggal ini.</div>
          </div>
        </div>
      </div>
    </div>

    <?php else: ?>
    <!-- SUDAH ADA DATA DAFTAR ULANG -->
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-receipt me-2 text-primary"></i>Informasi Pembayaran</h6></div>
          <div class="card-body-pad">
            <div class="d-flex align-items-center gap-2 mb-4">
              <div class="status-badge-large <?= $daftarUlang['status_bayar']==='lunas'?'status-lunas':($daftarUlang['status_bayar']==='verifikasi'?'status-verifikasi':'status-menunggu') ?>">
                <i class="fas fa-<?= $daftarUlang['status_bayar']==='lunas'?'check-circle':($daftarUlang['status_bayar']==='verifikasi'?'hourglass-half':'clock') ?>"></i>
                Status: <?= ucfirst($daftarUlang['status_bayar']) ?>
              </div>
            </div>

            <div class="payment-info-box mb-4">
              <div style="font-size:0.75rem;color:var(--primary);font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:0.25rem">No. Transaksi</div>
              <div class="rekening-num"><?= $daftarUlang['no_transaksi'] ?></div>
              <?php if ($daftarUlang['bank'] && $daftarUlang['no_rekening_tujuan']): ?>
              <hr style="border-color:rgba(26,111,196,0.2)">
              <div style="font-size:0.78rem;color:var(--text-muted)">Transfer ke:</div>
              <div class="fw-700" style="color:var(--primary-dark)"><?= $daftarUlang['bank'] ?></div>
              <div class="rekening-num" style="font-size:1.1rem"><?= $daftarUlang['no_rekening_tujuan'] ?></div>
              <?php endif; ?>
            </div>

            <div class="row g-2 mb-4">
              <?php $items = ['UKT'=>formatRupiah($daftarUlang['nominal_ukt']),'Biaya Lain'=>formatRupiah($daftarUlang['nominal_biaya_lain']),'TOTAL'=>formatRupiah($daftarUlang['total_bayar'])]; ?>
              <?php foreach ($items as $k=>$v): ?>
              <div class="col-4 text-center p-3" style="background:white;border-radius:10px;border:1px solid var(--border)">
                <div style="font-size:0.72rem;color:var(--text-muted);font-weight:600"><?= $k ?></div>
                <div class="fw-700" style="color:var(--<?= $k==='TOTAL'?'primary-dark':'text-dark' ?>);font-size:<?= $k==='TOTAL'?'1rem':'0.9rem' ?>"><?= $v ?></div>
              </div>
              <?php endforeach; ?>
            </div>

            <?php if ($daftarUlang['status_bayar'] === 'menunggu'): ?>
            <form method="POST" enctype="multipart/form-data">
              <label class="form-label fw-700">Upload Bukti Pembayaran</label>
              <div style="border:2px dashed var(--border);border-radius:12px;padding:1.5rem;text-align:center;cursor:pointer;background:var(--surface)" onclick="document.getElementById('buktiInput').click()">
                <i class="fas fa-cloud-upload-alt text-primary fs-3 mb-2 d-block"></i>
                <div class="fw-600" style="font-size:0.9rem">Klik untuk upload bukti transfer</div>
                <div style="font-size:0.75rem;color:var(--text-muted)">JPG, PNG, atau PDF, maks 5MB</div>
                <input type="file" name="bukti_bayar" id="buktiInput" style="display:none" accept=".jpg,.jpeg,.png,.pdf" onchange="document.getElementById('buktiBtn').style.display='block';document.getElementById('buktiName').textContent=this.files[0].name">
              </div>
              <div id="buktiName" class="text-muted mt-1" style="font-size:0.82rem"></div>
              <button type="submit" id="buktiBtn" class="btn btn-success w-100 mt-2 rounded-3 fw-700" style="display:none">
                <i class="fas fa-upload me-2"></i>Upload Bukti Bayar
              </button>
            </form>
            <?php elseif ($daftarUlang['status_bayar'] === 'verifikasi'): ?>
            <div class="alert alert-info rounded-3"><i class="fas fa-hourglass-half me-2"></i>Bukti pembayaran sedang diverifikasi oleh admin. Proses 1x24 jam.</div>
            <?php elseif ($daftarUlang['status_bayar'] === 'lunas'): ?>
            <div class="alert alert-success rounded-3 fw-700"><i class="fas fa-check-circle me-2"></i>Pembayaran terverifikasi! Daftar ulang selesai. Pantau info OSPEK.</div>
            <a href="info-ospek.php" class="btn btn-primary w-100 rounded-3"><i class="fas fa-arrow-right me-2"></i>Lihat Info OSPEK</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="info-card">
          <div class="card-header-blue"><h6><i class="fas fa-list-check me-2 text-primary"></i>Checklist Daftar Ulang</h6></div>
          <div class="card-body-pad">
            <?php
            $checklist = [
              ['Pendaftaran Online', true],
              ['Upload Dokumen', true],
              ['Pengumuman Diterima', true],
              ['Isi Form Daftar Ulang', true],
              ['Upload Bukti Bayar', !empty($daftarUlang['bukti_bayar'])],
              ['Verifikasi Pembayaran', $daftarUlang['status_bayar'] === 'lunas'],
              ['Terdaftar OSPEK', $daftarUlang['status_bayar'] === 'lunas'],
            ];
            foreach ($checklist as [$label, $done]): ?>
            <div class="d-flex align-items-center gap-2 mb-2" style="font-size:0.88rem">
              <i class="fas fa-<?= $done?'check-circle text-success':'circle text-muted' ?>" style="font-size:1rem;width:18px"></i>
              <span class="<?= $done?'fw-600':'text-muted' ?>"><?= $label ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const uktMin = <?= $pendaftar['ukt_min'] ?>;
const biayaLain = 750000;

function updateTotal() {
  const ukt = parseInt(document.getElementById('uktInput').value) || 0;
  const total = ukt + biayaLain;
  document.getElementById('totalDisplay').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function selectMetode(val, el) {
  document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('metodeBayarInput').value = val;
  document.getElementById('bankSelect').style.display = (val === 'transfer_bank' || val === 'virtual_account') ? 'block' : 'none';
}

updateTotal();
</script>
</body>
</html>
