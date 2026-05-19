<?php
// login.php - Login Pendaftar
session_start();
require_once 'config/database.php';

if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $db = Database::getInstance();
        $user = $db->fetch("SELECT * FROM pendaftar WHERE email = ?", [$email]);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['pendaftar_id'] = $user['id'];
            $_SESSION['no_pendaftaran'] = $user['no_pendaftaran'];
            $_SESSION['nama'] = $user['nama_lengkap'];
            flash('success', 'Selamat datang, <strong>' . $user['nama_lengkap'] . '</strong>!');
            redirect(APP_URL . '/dashboard.php');
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - PMB Universitas</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<style>
:root {
  --primary:#1a6fc4; --primary-light:#3b8de0; --primary-dark:#0d4f94;
  --primary-pale:#e8f2fd; --surface:#f4f8fe; --border:#d0e3f8;
  --text-dark:#0f1c33; --text-muted:#6b84a3;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Plus Jakarta Sans', sans-serif;
  min-height: 100vh;
  display: flex;
  background: var(--surface);
}

.left-panel {
  flex: 1;
  background: linear-gradient(145deg, #0a3d6b 0%, var(--primary-dark) 40%, var(--primary) 80%, #3b8de0 100%);
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 3rem;
  position: relative;
  overflow: hidden;
}
.left-panel::before {
  content: '';
  position: absolute;
  top: -100px; right: -100px;
  width: 400px; height: 400px;
  border-radius: 50%;
  background: rgba(255,255,255,0.04);
}
.left-panel::after {
  content: '';
  position: absolute;
  bottom: -80px; left: -60px;
  width: 300px; height: 300px;
  border-radius: 50%;
  background: rgba(255,255,255,0.03);
}
.left-logo {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 3rem; position: relative; z-index: 1;
}
.left-logo-icon {
  width: 50px; height: 50px;
  background: rgba(255,255,255,0.15);
  border: 2px solid rgba(255,255,255,0.3);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.4rem; color: white;
}
.left-logo-text { color: white; font-weight: 800; font-size: 1.1rem; line-height: 1.2; }
.left-logo-sub { color: rgba(255,255,255,0.6); font-size: 0.75rem; font-weight: 400; }
.left-heading {
  font-family: 'Playfair Display', serif;
  font-size: clamp(1.8rem, 3vw, 2.8rem);
  font-weight: 800;
  color: white;
  line-height: 1.2;
  margin-bottom: 1.25rem;
  position: relative; z-index: 1;
}
.left-heading span { color: #fde68a; }
.left-desc { color: rgba(255,255,255,0.75); font-size: 0.95rem; line-height: 1.6; max-width: 400px; position: relative; z-index: 1; margin-bottom: 2.5rem; }

.feature-item {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 1rem; position: relative; z-index: 1;
}
.feature-icon {
  width: 36px; height: 36px;
  background: rgba(255,255,255,0.12);
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  color: white; font-size: 0.9rem; flex-shrink: 0;
}
.feature-text { color: rgba(255,255,255,0.85); font-size: 0.88rem; font-weight: 500; }

.right-panel {
  width: 480px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 3rem 2.5rem;
  background: white;
  box-shadow: -4px 0 40px rgba(26,111,196,0.08);
}
.login-title { font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 700; color: var(--text-dark); margin-bottom: 0.4rem; }
.login-sub { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 2rem; }

.form-label { font-weight: 600; font-size: 0.85rem; color: var(--text-dark); margin-bottom: 5px; }
.form-control {
  border: 2px solid var(--border);
  border-radius: 10px;
  padding: 0.7rem 1rem;
  font-size: 0.9rem;
  font-family: 'Plus Jakarta Sans', sans-serif;
  transition: all 0.2s;
}
.form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,111,196,0.12); outline: none; }
.input-icon-wrap { position: relative; }
.input-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.9rem; }
.input-icon-wrap .form-control { padding-left: 2.4rem; }
.pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 0.9rem; }

.btn-login {
  background: linear-gradient(135deg, var(--primary), var(--primary-light));
  border: none;
  border-radius: 10px;
  padding: 0.8rem;
  color: white;
  font-weight: 700;
  font-size: 1rem;
  font-family: 'Plus Jakarta Sans', sans-serif;
  width: 100%;
  transition: all 0.3s;
  box-shadow: 0 4px 16px rgba(26,111,196,0.3);
}
.btn-login:hover { opacity: 0.9; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,111,196,0.4); }

.divider { position: relative; text-align: center; margin: 1.5rem 0; }
.divider::before { content:''; position:absolute; top:50%; left:0; width:100%; height:1px; background:var(--border); }
.divider span { background:white; padding:0 12px; font-size:0.82rem; color:var(--text-muted); position:relative; }

.alert-error { background:#fef2f2; border:2px solid #fca5a5; border-radius:10px; padding:0.9rem 1.1rem; color:#991b1b; font-size:0.88rem; display:flex; align-items:center; gap:8px; margin-bottom:1.25rem; }

@media(max-width:900px) {
  .left-panel { display: none; }
  .right-panel { width: 100%; padding: 2rem 1.5rem; box-shadow: none; }
  body { justify-content: center; align-items: center; min-height: 100vh; }
}
</style>
</head>
<body>
<!-- LEFT PANEL -->
<div class="left-panel">
  <div class="left-logo">
    <div class="left-logo-icon"><i class="fas fa-graduation-cap"></i></div>
    <div>
      <div class="left-logo-text">PMB UNIVERSITAS</div>
      <div class="left-logo-sub">Penerimaan Mahasiswa Baru</div>
    </div>
  </div>
  <h1 class="left-heading">Portal <span>Pendaftaran</span><br>Mahasiswa Baru</h1>
  <p class="left-desc">Masuk ke akun Anda untuk memantau status pendaftaran, mengunggah dokumen, dan mengikuti seluruh proses PMB secara online.</p>
  <div class="feature-item">
    <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
    <div class="feature-text">Data aman & terenkripsi</div>
  </div>
  <div class="feature-item">
    <div class="feature-icon"><i class="fas fa-bell"></i></div>
    <div class="feature-text">Notifikasi status real-time</div>
  </div>
  <div class="feature-item">
    <div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>
    <div class="feature-text">Akses dari mana saja</div>
  </div>
  <div class="feature-item">
    <div class="feature-icon"><i class="fas fa-file-check"></i></div>
    <div class="feature-text">Upload dokumen mudah</div>
  </div>
</div>

<!-- RIGHT PANEL -->
<div class="right-panel">
  <a href="index.php" style="text-decoration:none;color:var(--text-muted);font-size:0.85rem;display:inline-flex;align-items:center;gap:6px;margin-bottom:2rem">
    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
  </a>
  
  <div class="login-title">Selamat Datang</div>
  <div class="login-sub">Masuk dengan akun PMB Anda</div>

  <?php if ($error): ?>
  <div class="alert-error">
    <i class="fas fa-exclamation-circle"></i>
    <?= $error ?>
  </div>
  <?php endif; ?>

  <form method="POST" autocomplete="off">
    <div class="mb-3">
      <label class="form-label">Alamat Email</label>
      <div class="input-icon-wrap">
        <i class="fas fa-envelope input-icon"></i>
        <input type="email" name="email" class="form-control" placeholder="email@domain.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      </div>
    </div>
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center">
        <label class="form-label mb-0">Password</label>
        <a href="lupa-password.php" style="font-size:0.8rem;color:var(--primary);text-decoration:none">Lupa password?</a>
      </div>
      <div class="input-icon-wrap mt-1">
        <i class="fas fa-lock input-icon"></i>
        <input type="password" name="password" id="pwField" class="form-control" placeholder="Masukkan password" required>
        <button type="button" class="pw-toggle" onclick="togglePw()"><i class="fas fa-eye" id="pwIcon"></i></button>
      </div>
    </div>
    <div class="mb-4">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="remember">
        <label class="form-check-label" for="remember" style="font-size:0.85rem;color:var(--text-muted)">Ingat saya di browser ini</label>
      </div>
    </div>
    <button type="submit" class="btn-login">
      <i class="fas fa-sign-in-alt me-2"></i>Masuk ke Dashboard
    </button>
  </form>

  <div class="divider"><span>Belum punya akun?</span></div>
  
  <a href="daftar.php" class="btn btn-outline-primary w-100 rounded-3 py-2 fw-600">
    <i class="fas fa-pen me-2"></i>Daftar Sebagai Mahasiswa Baru
  </a>

  <div class="text-center mt-4 pt-2" style="border-top:1px solid var(--border)">
    <a href="admin/login.php" style="font-size:0.8rem;color:var(--text-muted);text-decoration:none">
      <i class="fas fa-user-shield me-1"></i>Login sebagai Admin
    </a>
  </div>
</div>

<script>
function togglePw() {
  const f = document.getElementById('pwField');
  const i = document.getElementById('pwIcon');
  if (f.type === 'password') { f.type = 'text'; i.className = 'fas fa-eye-slash'; }
  else { f.type = 'password'; i.className = 'fas fa-eye'; }
}
</script>
</body>
</html>
