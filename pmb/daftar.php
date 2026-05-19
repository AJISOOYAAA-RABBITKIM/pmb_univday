<?php
// daftar.php - Form Pendaftaran Online
session_start();
require_once 'config/database.php';

if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');

$db = Database::getInstance();
$prodi = $db->fetchAll("SELECT * FROM program_studi WHERE is_active = 1 ORDER BY fakultas, nama_prodi");
$tahun = $db->fetch("SELECT * FROM tahun_akademik WHERE is_active = 1 LIMIT 1");

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    
    // Validasi
    $required = ['nama_lengkap','nik','tempat_lahir','tanggal_lahir','jenis_kelamin','agama',
                 'alamat','kelurahan','kecamatan','kota','provinsi','kode_pos',
                 'no_hp','email','password','password_confirm',
                 'nama_ayah','pekerjaan_ayah','nama_ibu','pekerjaan_ibu','no_hp_ortu','penghasilan_ortu',
                 'asal_sekolah','jurusan_sekolah','tahun_lulus','prodi_id'];
    
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $errors[$field] = 'Kolom ini wajib diisi';
        }
    }
    
    if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid';
    }
    if (!empty($_POST['password']) && strlen($_POST['password']) < 8) {
        $errors['password'] = 'Password minimal 8 karakter';
    }
    if (!empty($_POST['password']) && $_POST['password'] !== $_POST['password_confirm']) {
        $errors['password_confirm'] = 'Konfirmasi password tidak cocok';
    }
    
    // Cek duplikat
    if (empty($errors['email'])) {
        $exist = $db->fetch("SELECT id FROM pendaftar WHERE email = ?", [$_POST['email']]);
        if ($exist) $errors['email'] = 'Email sudah terdaftar';
    }
    if (empty($errors['nik'])) {
        $exist = $db->fetch("SELECT id FROM pendaftar WHERE nik = ?", [$_POST['nik']]);
        if ($exist) $errors['nik'] = 'NIK sudah terdaftar';
    }
    
    if (empty($errors)) {
        // Generate no pendaftaran
        $count = $db->fetch("SELECT COUNT(*) as cnt FROM pendaftar WHERE tahun_akademik_id = ?", [$tahun['id']]);
        $no_pdft = 'PMB' . substr($tahun['tahun'], 0, 4) . str_pad($count['cnt'] + 1, 5, '0', STR_PAD_LEFT);
        
        $id = $db->insert(
            "INSERT INTO pendaftar (no_pendaftaran, tahun_akademik_id, prodi_id, nama_lengkap, nik, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, alamat, kelurahan, kecamatan, kota, provinsi, kode_pos, no_hp, email, password, nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, no_hp_ortu, penghasilan_ortu, asal_sekolah, jurusan_sekolah, tahun_lulus, nilai_rata_rata, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $no_pdft, $tahun['id'], (int)$_POST['prodi_id'],
                sanitize($_POST['nama_lengkap']), sanitize($_POST['nik']),
                sanitize($_POST['tempat_lahir']), $_POST['tanggal_lahir'],
                $_POST['jenis_kelamin'], $_POST['agama'],
                sanitize($_POST['alamat']), sanitize($_POST['kelurahan']),
                sanitize($_POST['kecamatan']), sanitize($_POST['kota']),
                sanitize($_POST['provinsi']), sanitize($_POST['kode_pos']),
                sanitize($_POST['no_hp']), sanitize($_POST['email']),
                password_hash($_POST['password'], PASSWORD_DEFAULT),
                sanitize($_POST['nama_ayah']), sanitize($_POST['pekerjaan_ayah']),
                sanitize($_POST['nama_ibu']), sanitize($_POST['pekerjaan_ibu']),
                sanitize($_POST['no_hp_ortu']), $_POST['penghasilan_ortu'],
                sanitize($_POST['asal_sekolah']), sanitize($_POST['jurusan_sekolah']),
                (int)$_POST['tahun_lulus'], !empty($_POST['nilai_rata_rata']) ? (float)$_POST['nilai_rata_rata'] : null,
                'draft'
            ]
        );
        
        $_SESSION['pendaftar_id'] = $id;
        $_SESSION['no_pendaftaran'] = $no_pdft;
        $_SESSION['nama'] = sanitize($_POST['nama_lengkap']);
        flash('success', "Pendaftaran berhasil! No. Pendaftaran Anda: <strong>$no_pdft</strong>. Silakan lengkapi dokumen.");
        redirect(APP_URL . '/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pendaftaran Online - PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
  :root {
    --primary:#1a6fc4; --primary-light:#3b8de0; --primary-dark:#0d4f94;
    --primary-pale:#e8f2fd; --accent:#f0a500; --surface:#f4f8fe;
    --border:#d0e3f8; --text-dark:#0f1c33; --text-muted:#6b84a3;
  }
  body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); }
  
  .top-bar { background:linear-gradient(135deg,var(--primary-dark),var(--primary)); padding:1rem 0; color:white; }
  .top-bar h4 { font-family:'Playfair Display',serif; margin:0; }
  
  .step-nav { background:white; border-bottom:2px solid var(--border); position:sticky; top:0; z-index:100; padding:1rem 0; }
  .step-item { display:flex; flex-direction:column; align-items:center; gap:4px; }
  .step-circle { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.9rem; border:2px solid var(--border); color:var(--text-muted); background:white; transition:all 0.3s; }
  .step-circle.active { background:var(--primary); border-color:var(--primary); color:white; box-shadow:0 4px 12px rgba(26,111,196,0.3); }
  .step-circle.done { background:#22c55e; border-color:#22c55e; color:white; }
  .step-label { font-size:0.72rem; font-weight:600; color:var(--text-muted); white-space:nowrap; }
  .step-label.active { color:var(--primary); }
  .step-line { height:2px; background:var(--border); flex:1; margin-top:-19px; }
  .step-line.done { background:var(--primary); }
  
  .form-section { background:white; border-radius:16px; box-shadow:0 4px 24px rgba(26,111,196,0.08); overflow:hidden; margin-bottom:2rem; }
  .form-section-header { background:linear-gradient(135deg,var(--primary-pale),#deeeff); padding:1.25rem 1.5rem; border-bottom:1px solid var(--border); }
  .form-section-header h6 { color:var(--primary-dark); font-weight:700; margin:0; }
  .form-section-body { padding:1.5rem; }
  
  .form-label { font-weight:600; font-size:0.88rem; color:var(--text-dark); margin-bottom:4px; }
  .form-control, .form-select { border:2px solid var(--border); border-radius:10px; padding:0.6rem 0.9rem; font-size:0.9rem; transition:all 0.2s; }
  .form-control:focus, .form-select:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,111,196,0.12); }
  .form-control.is-invalid, .form-select.is-invalid { border-color:#dc3545; }
  .required { color:#dc3545; }
  
  .btn-primary { background:linear-gradient(135deg,var(--primary),var(--primary-light)); border:none; border-radius:10px; padding:0.7rem 2rem; font-weight:700; }
  .btn-primary:hover { opacity:0.9; transform:translateY(-1px); }
  
  .prodi-option { border:2px solid var(--border); border-radius:12px; padding:1rem; cursor:pointer; transition:all 0.2s; margin-bottom:0.75rem; }
  .prodi-option:hover { border-color:var(--primary); background:var(--primary-pale); }
  .prodi-option input { display:none; }
  .prodi-option.selected { border-color:var(--primary); background:var(--primary-pale); }
  
  @media(max-width:576px) { .step-label { display:none; } }
</style>
</head>
<body>
<!-- TOP BAR -->
<div class="top-bar">
  <div class="container">
    <div class="d-flex align-items-center justify-content-between">
      <div>
        <h4><i class="fas fa-graduation-cap me-2"></i>Pendaftaran Online PMB</h4>
        <div style="font-size:0.82rem;opacity:0.8">Tahun Akademik <?= $tahun['tahun'] ?? '2025/2026' ?></div>
      </div>
      <a href="index.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:white;border:1px solid rgba(255,255,255,0.3)">
        <i class="fas fa-arrow-left me-1"></i>Beranda
      </a>
    </div>
  </div>
</div>

<!-- STEP NAV -->
<div class="step-nav">
  <div class="container">
    <div class="d-flex align-items-center">
      <div class="step-item">
        <div class="step-circle active" id="step1-circle">1</div>
        <div class="step-label active">Data Pribadi</div>
      </div>
      <div class="step-line" id="line1"></div>
      <div class="step-item">
        <div class="step-circle" id="step2-circle">2</div>
        <div class="step-label" id="step2-label">Data Pendidikan</div>
      </div>
      <div class="step-line" id="line2"></div>
      <div class="step-item">
        <div class="step-circle" id="step3-circle">3</div>
        <div class="step-label" id="step3-label">Data Orang Tua</div>
      </div>
      <div class="step-line" id="line3"></div>
      <div class="step-item">
        <div class="step-circle" id="step4-circle">4</div>
        <div class="step-label" id="step4-label">Akun & Prodi</div>
      </div>
    </div>
  </div>
</div>

<div class="container py-4">
  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger rounded-3 mb-4">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <strong>Mohon perbaiki kesalahan berikut:</strong>
    <ul class="mb-0 mt-2">
      <?php foreach ($errors as $e): ?>
      <li><?= $e ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <form method="POST" id="daftarForm" novalidate>
  
  <!-- STEP 1: DATA PRIBADI -->
  <div id="formStep1">
    <div class="form-section">
      <div class="form-section-header">
        <h6><i class="fas fa-user me-2 text-primary"></i>Data Pribadi Calon Mahasiswa</h6>
      </div>
      <div class="form-section-body">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Nama Lengkap <span class="required">*</span></label>
            <input type="text" name="nama_lengkap" class="form-control <?= isset($errors['nama_lengkap'])?'is-invalid':'' ?>" value="<?= $old['nama_lengkap'] ?? '' ?>" placeholder="Sesuai KTP/Ijazah" required>
            <?php if(isset($errors['nama_lengkap'])): ?><div class="invalid-feedback"><?= $errors['nama_lengkap'] ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">NIK (No. KTP) <span class="required">*</span></label>
            <input type="text" name="nik" class="form-control <?= isset($errors['nik'])?'is-invalid':'' ?>" value="<?= $old['nik'] ?? '' ?>" maxlength="16" placeholder="16 digit NIK" required>
            <?php if(isset($errors['nik'])): ?><div class="invalid-feedback"><?= $errors['nik'] ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Jenis Kelamin <span class="required">*</span></label>
            <select name="jenis_kelamin" class="form-select <?= isset($errors['jenis_kelamin'])?'is-invalid':'' ?>" required>
              <option value="">-- Pilih --</option>
              <option value="L" <?= ($old['jenis_kelamin']??'')==='L'?'selected':'' ?>>Laki-laki</option>
              <option value="P" <?= ($old['jenis_kelamin']??'')==='P'?'selected':'' ?>>Perempuan</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tempat Lahir <span class="required">*</span></label>
            <input type="text" name="tempat_lahir" class="form-control" value="<?= $old['tempat_lahir'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tanggal Lahir <span class="required">*</span></label>
            <input type="date" name="tanggal_lahir" class="form-control" value="<?= $old['tanggal_lahir'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Agama <span class="required">*</span></label>
            <select name="agama" class="form-select" required>
              <option value="">-- Pilih --</option>
              <?php foreach(['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu'] as $a): ?>
              <option value="<?= $a ?>" <?= ($old['agama']??'')===$a?'selected':'' ?>><?= $a ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">No. HP / WhatsApp <span class="required">*</span></label>
            <input type="tel" name="no_hp" class="form-control" value="<?= $old['no_hp'] ?? '' ?>" placeholder="08xxxxxxxxxx" required>
          </div>
          <div class="col-12">
            <label class="form-label">Alamat Lengkap <span class="required">*</span></label>
            <textarea name="alamat" class="form-control" rows="2" required><?= $old['alamat'] ?? '' ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">Kelurahan/Desa <span class="required">*</span></label>
            <input type="text" name="kelurahan" class="form-control" value="<?= $old['kelurahan'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Kecamatan <span class="required">*</span></label>
            <input type="text" name="kecamatan" class="form-control" value="<?= $old['kecamatan'] ?? '' ?>" required>
          </div>
          <div class="col-md-5">
            <label class="form-label">Kota/Kabupaten <span class="required">*</span></label>
            <input type="text" name="kota" class="form-control" value="<?= $old['kota'] ?? '' ?>" required>
          </div>
          <div class="col-md-5">
            <label class="form-label">Provinsi <span class="required">*</span></label>
            <input type="text" name="provinsi" class="form-control" value="<?= $old['provinsi'] ?? '' ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">Kode Pos <span class="required">*</span></label>
            <input type="text" name="kode_pos" class="form-control" value="<?= $old['kode_pos'] ?? '' ?>" maxlength="5" required>
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex justify-content-end">
      <button type="button" class="btn btn-primary" onclick="nextStep(1)">
        Selanjutnya <i class="fas fa-arrow-right ms-2"></i>
      </button>
    </div>
  </div>

  <!-- STEP 2: DATA PENDIDIKAN -->
  <div id="formStep2" style="display:none">
    <div class="form-section">
      <div class="form-section-header">
        <h6><i class="fas fa-school me-2 text-primary"></i>Data Pendidikan Terakhir</h6>
      </div>
      <div class="form-section-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Nama Sekolah/Madrasah <span class="required">*</span></label>
            <input type="text" name="asal_sekolah" class="form-control" value="<?= $old['asal_sekolah'] ?? '' ?>" placeholder="e.g. SMA Negeri 1 Cirebon" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Tahun Lulus <span class="required">*</span></label>
            <select name="tahun_lulus" class="form-select" required>
              <option value="">-- Pilih --</option>
              <?php for ($y = date('Y'); $y >= date('Y')-10; $y--): ?>
              <option value="<?= $y ?>" <?= ($old['tahun_lulus']??'')==$y?'selected':'' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Jurusan <span class="required">*</span></label>
            <select name="jurusan_sekolah" class="form-select" required>
              <option value="">-- Pilih --</option>
              <option value="IPA" <?= ($old['jurusan_sekolah']??'')==='IPA'?'selected':'' ?>>IPA / MIPA</option>
              <option value="IPS" <?= ($old['jurusan_sekolah']??'')==='IPS'?'selected':'' ?>>IPS</option>
              <option value="Bahasa" <?= ($old['jurusan_sekolah']??'')==='Bahasa'?'selected':'' ?>>Bahasa</option>
              <option value="SMK" <?= ($old['jurusan_sekolah']??'')==='SMK'?'selected':'' ?>>SMK (Semua Jurusan)</option>
              <option value="Agama" <?= ($old['jurusan_sekolah']??'')==='Agama'?'selected':'' ?>>Keagamaan/Agama</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Nilai Rata-Rata Rapor/Ijazah</label>
            <input type="number" name="nilai_rata_rata" class="form-control" value="<?= $old['nilai_rata_rata'] ?? '' ?>" min="0" max="100" step="0.01" placeholder="e.g. 85.50">
          </div>
          <div class="col-md-6">
            <label class="form-label">No. Ijazah / SKL</label>
            <input type="text" name="no_ijazah" class="form-control" value="<?= $old['no_ijazah'] ?? '' ?>" placeholder="Nomor Ijazah atau SKL">
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex justify-content-between">
      <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)"><i class="fas fa-arrow-left me-2"></i>Kembali</button>
      <button type="button" class="btn btn-primary" onclick="nextStep(2)">Selanjutnya <i class="fas fa-arrow-right ms-2"></i></button>
    </div>
  </div>

  <!-- STEP 3: DATA ORANG TUA -->
  <div id="formStep3" style="display:none">
    <div class="form-section">
      <div class="form-section-header">
        <h6><i class="fas fa-users me-2 text-primary"></i>Data Orang Tua / Wali</h6>
      </div>
      <div class="form-section-body">
        <div class="row g-3">
          <div class="col-12"><div class="fw-700 text-primary mb-1"><i class="fas fa-male me-1"></i>Data Ayah</div></div>
          <div class="col-md-6">
            <label class="form-label">Nama Ayah <span class="required">*</span></label>
            <input type="text" name="nama_ayah" class="form-control" value="<?= $old['nama_ayah'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Pekerjaan Ayah <span class="required">*</span></label>
            <input type="text" name="pekerjaan_ayah" class="form-control" value="<?= $old['pekerjaan_ayah'] ?? '' ?>" required>
          </div>
          <div class="col-12"><div class="fw-700 text-primary mb-1 mt-2"><i class="fas fa-female me-1"></i>Data Ibu</div></div>
          <div class="col-md-6">
            <label class="form-label">Nama Ibu <span class="required">*</span></label>
            <input type="text" name="nama_ibu" class="form-control" value="<?= $old['nama_ibu'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Pekerjaan Ibu <span class="required">*</span></label>
            <input type="text" name="pekerjaan_ibu" class="form-control" value="<?= $old['pekerjaan_ibu'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">No. HP Orang Tua <span class="required">*</span></label>
            <input type="tel" name="no_hp_ortu" class="form-control" value="<?= $old['no_hp_ortu'] ?? '' ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Penghasilan Orang Tua/Bulan <span class="required">*</span></label>
            <select name="penghasilan_ortu" class="form-select" required>
              <option value="">-- Pilih --</option>
              <?php foreach(['< 1 Juta','1-3 Juta','3-5 Juta','5-10 Juta','> 10 Juta'] as $p): ?>
              <option value="<?= $p ?>" <?= ($old['penghasilan_ortu']??'')===$p?'selected':'' ?>><?= $p ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex justify-content-between">
      <button type="button" class="btn btn-outline-secondary" onclick="prevStep(3)"><i class="fas fa-arrow-left me-2"></i>Kembali</button>
      <button type="button" class="btn btn-primary" onclick="nextStep(3)">Selanjutnya <i class="fas fa-arrow-right ms-2"></i></button>
    </div>
  </div>

  <!-- STEP 4: AKUN & PRODI -->
  <div id="formStep4" style="display:none">
    <div class="form-section">
      <div class="form-section-header">
        <h6><i class="fas fa-book me-2 text-primary"></i>Pilih Program Studi</h6>
      </div>
      <div class="form-section-body">
        <input type="hidden" name="prodi_id" id="prodi_id" value="<?= $old['prodi_id'] ?? '' ?>">
        <?php
        $prodiByFakultas = [];
        foreach ($prodi as $p) $prodiByFakultas[$p['fakultas']][] = $p;
        foreach ($prodiByFakultas as $fak => $prodiList): ?>
        <h6 class="text-muted fw-600 mb-2 mt-3" style="font-size:0.8rem;text-transform:uppercase;letter-spacing:1px"><?= $fak ?></h6>
        <div class="row g-2 mb-2">
          <?php foreach ($prodiList as $p): ?>
          <div class="col-md-6">
            <div class="prodi-option <?= ($old['prodi_id']??'')==$p['id']?'selected':'' ?>" onclick="selectProdi(<?= $p['id'] ?>,this)">
              <div class="d-flex align-items-start gap-2">
                <div style="width:36px;height:36px;border-radius:8px;background:var(--primary-pale);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                  <i class="fas fa-book-open text-primary" style="font-size:0.8rem"></i>
                </div>
                <div>
                  <div class="fw-700" style="font-size:0.9rem"><?= $p['nama_prodi'] ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted)"><?= $p['jenjang'] ?> · Kuota: <?= $p['kuota'] ?></div>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php if(isset($errors['prodi_id'])): ?>
        <div class="text-danger small mt-1"><i class="fas fa-exclamation-circle me-1"></i><?= $errors['prodi_id'] ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-section">
      <div class="form-section-header">
        <h6><i class="fas fa-key me-2 text-primary"></i>Buat Akun Login</h6>
      </div>
      <div class="form-section-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Email Aktif <span class="required">*</span></label>
            <input type="email" name="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>" value="<?= $old['email'] ?? '' ?>" placeholder="email@domain.com" required>
            <?php if(isset($errors['email'])): ?><div class="invalid-feedback"><?= $errors['email'] ?></div><?php endif; ?>
            <div class="form-text">Email ini digunakan untuk login dan menerima pengumuman</div>
          </div>
          <div class="col-md-6"></div>
          <div class="col-md-6">
            <label class="form-label">Password <span class="required">*</span></label>
            <div class="input-group">
              <input type="password" name="password" id="pwField" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>" placeholder="Min. 8 karakter" required>
              <button type="button" class="btn btn-outline-secondary" onclick="togglePw('pwField')"><i class="fas fa-eye"></i></button>
            </div>
            <?php if(isset($errors['password'])): ?><div class="text-danger small"><?= $errors['password'] ?></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Konfirmasi Password <span class="required">*</span></label>
            <div class="input-group">
              <input type="password" name="password_confirm" id="pwField2" class="form-control <?= isset($errors['password_confirm'])?'is-invalid':'' ?>" placeholder="Ulangi password" required>
              <button type="button" class="btn btn-outline-secondary" onclick="togglePw('pwField2')"><i class="fas fa-eye"></i></button>
            </div>
            <?php if(isset($errors['password_confirm'])): ?><div class="text-danger small"><?= $errors['password_confirm'] ?></div><?php endif; ?>
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="agree" required>
              <label class="form-check-label" for="agree" style="font-size:0.88rem">
                Saya menyatakan bahwa data yang saya isi adalah <strong>benar</strong> dan dapat dipertanggungjawabkan. Saya menyetujui <a href="#" class="text-primary">syarat & ketentuan</a> PMB.
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center">
      <button type="button" class="btn btn-outline-secondary" onclick="prevStep(4)"><i class="fas fa-arrow-left me-2"></i>Kembali</button>
      <button type="submit" class="btn btn-primary px-5" id="submitBtn">
        <i class="fas fa-paper-plane me-2"></i>Daftarkan Diri Saya
      </button>
    </div>
  </div>
  </form>

  <div class="text-center mt-3 text-muted" style="font-size:0.85rem">
    Sudah punya akun? <a href="login.php" class="text-primary fw-600">Login di sini</a>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentStep = 1;

function showStep(step) {
  for (let i = 1; i <= 4; i++) {
    document.getElementById('formStep' + i).style.display = i === step ? 'block' : 'none';
    const circle = document.getElementById('step' + i + '-circle');
    const label = document.getElementById('step' + i + '-label');
    if (i < step) {
      circle.className = 'step-circle done';
      circle.innerHTML = '<i class="fas fa-check" style="font-size:0.8rem"></i>';
    } else if (i === step) {
      circle.className = 'step-circle active';
      circle.innerHTML = i;
    } else {
      circle.className = 'step-circle';
      circle.innerHTML = i;
    }
    if (label) label.className = 'step-label' + (i === step ? ' active' : '');
    if (i < 4) {
      const line = document.getElementById('line' + i);
      if (line) line.className = 'step-line' + (i < step ? ' done' : '');
    }
  }
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function nextStep(from) {
  if (validateStep(from)) {
    currentStep = from + 1;
    showStep(currentStep);
  }
}

function prevStep(from) {
  currentStep = from - 1;
  showStep(currentStep);
}

function validateStep(step) {
  const stepEl = document.getElementById('formStep' + step);
  const inputs = stepEl.querySelectorAll('[required]');
  let valid = true;
  inputs.forEach(input => {
    if (!input.value.trim()) {
      input.classList.add('is-invalid');
      valid = false;
    } else {
      input.classList.remove('is-invalid');
    }
  });
  if (!valid) {
    alert('Mohon lengkapi semua field yang wajib diisi.');
  }
  return valid;
}

function selectProdi(id, el) {
  document.querySelectorAll('.prodi-option').forEach(o => o.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('prodi_id').value = id;
}

function togglePw(fieldId) {
  const field = document.getElementById(fieldId);
  field.type = field.type === 'password' ? 'text' : 'password';
}

// Auto-show step with errors
<?php if (!empty($errors)): ?>
  showStep(4);
<?php endif; ?>
</script>
</body>
</html>
