<?php
// admin/login.php - Login Admin
session_start();
require_once '../config/database.php';

if (isAdminLoggedIn()) redirect(APP_URL . '/admin/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $db = Database::getInstance();
        $admin = $db->fetch("SELECT * FROM admin WHERE username = ?", [$username]);
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            $_SESSION['admin_role'] = $admin['role'];
            redirect(APP_URL . '/admin/index.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin - PMB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
<style>
:root{--primary:#1a6fc4;--primary-dark:#0d4f94;--primary-pale:#e8f2fd;--border:#d0e3f8;--text-dark:#0f1c33;--text-muted:#6b84a3;}
body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;background:linear-gradient(145deg,#0a3d6b,var(--primary-dark) 50%,var(--primary));display:flex;align-items:center;justify-content:center;padding:1.5rem;}
.login-box{width:100%;max-width:420px;background:white;border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.25);}
.login-header{background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:2rem;text-align:center;}
.login-header-icon{width:64px;height:64px;background:rgba(255,255,255,0.15);border:2px solid rgba(255,255,255,0.3);border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;font-size:1.6rem;color:white;}
.login-header h5{color:white;font-weight:800;font-size:1.25rem;margin-bottom:3px;}
.login-header p{color:rgba(255,255,255,0.65);font-size:0.82rem;margin:0;}
.login-body{padding:2rem;}
.form-label{font-weight:600;font-size:0.85rem;color:var(--text-dark);margin-bottom:5px;}
.form-control{border:2px solid var(--border);border-radius:10px;padding:0.7rem 1rem 0.7rem 2.4rem;font-size:0.9rem;transition:all 0.2s;font-family:'Plus Jakarta Sans',sans-serif;}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(26,111,196,0.12);outline:none;}
.input-wrap{position:relative;}
.input-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.88rem;}
.pw-btn{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:0.85rem;padding:4px;}
.btn-submit{background:linear-gradient(135deg,var(--primary),#3b8de0);border:none;border-radius:10px;padding:0.8rem;color:white;font-weight:700;font-size:0.95rem;width:100%;font-family:'Plus Jakarta Sans',sans-serif;transition:all 0.3s;box-shadow:0 4px 16px rgba(26,111,196,0.3);}
.btn-submit:hover{opacity:0.9;transform:translateY(-2px);box-shadow:0 8px 24px rgba(26,111,196,0.4);}
.alert-err{background:#fef2f2;border:2px solid #fca5a5;border-radius:10px;padding:0.8rem 1rem;color:#991b1b;font-size:0.85rem;display:flex;align-items:center;gap:8px;margin-bottom:1.25rem;}
.back-link{display:block;text-align:center;margin-top:1.25rem;font-size:0.82rem;color:var(--text-muted);text-decoration:none;}
.back-link:hover{color:var(--primary);}
</style>
</head>
<body>
<div class="login-box">
  <div class="login-header">
    <div class="login-header-icon"><i class="fas fa-user-shield"></i></div>
    <h5>Panel Administrasi</h5>
    <p>PMB Universitas — Akses Admin</p>
  </div>
  <div class="login-body">
    <?php if ($error): ?>
    <div class="alert-err"><i class="fas fa-exclamation-circle"></i><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <div class="input-wrap">
          <i class="fas fa-user"></i>
          <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" id="pw" class="form-control" placeholder="Masukkan password" required>
          <button type="button" class="pw-btn" onclick="document.getElementById('pw').type=document.getElementById('pw').type==='password'?'text':'password'"><i class="fas fa-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="btn-submit"><i class="fas fa-sign-in-alt me-2"></i>Masuk ke Dashboard</button>
    </form>
    <a href="../login.php" class="back-link"><i class="fas fa-arrow-left me-1"></i>Kembali ke Login Mahasiswa</a>
  </div>
</div>
</body>
</html>
