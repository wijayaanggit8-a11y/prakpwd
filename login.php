<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error_login   = "";
$error_daftar  = "";
$success_daftar= "";
$tab = $_GET['tab'] ?? 'login';
$pdo = getDB();

// ── PROSES LOGIN ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = md5($_POST['password'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'aktif'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && $user['password'] === $password) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['nama']      = $user['nama_lengkap'] ?? $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['admin']     = $user['username'];
        $_SESSION['admin_nama']= $user['nama_lengkap'] ?? $user['username'];
        $_SESSION['admin_id']  = $user['id'];
        header("Location: index.php"); exit;
    } else {
        $error_login = "Username atau password salah, atau akun tidak aktif!";
        $tab = 'login';
    }
}

// ── PROSES DAFTAR ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'daftar') {
    $tab          = 'daftar';
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username_baru= trim($_POST['username_baru'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $pw           = $_POST['password_baru'] ?? '';
    $konfirmasi   = $_POST['konfirmasi'] ?? '';

    if (empty($nama_lengkap) || empty($username_baru) || empty($email) || empty($pw)) {
        $error_daftar = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_daftar = "Format email tidak valid!";
    } elseif (strlen($pw) < 6) {
        $error_daftar = "Password minimal 6 karakter!";
    } elseif ($pw !== $konfirmasi) {
        $error_daftar = "Konfirmasi password tidak cocok!";
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $cek->execute([$username_baru, $email]);
        if ($cek->fetch()) {
            $error_daftar = "Username atau email sudah digunakan!";
        } else {
            $pdo->prepare("INSERT INTO users (username,password,nama_lengkap,email,role,status) VALUES (?,?,?,?,'user','aktif')")
                ->execute([$username_baru, md5($pw), $nama_lengkap, $email]);
            $success_daftar = "Akun berhasil dibuat! Silakan login.";
            $tab = 'login';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login / Daftar — Lansia Care</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--cream:#FAF6F0;--warm-brown:#8B5E3C;--deep-brown:#4A2E1A;--sage:#7A9E7E;--gold:#C9A84C;--soft-orange:#E8845A;--text-dark:#2D1F13;--text-muted:#8A7060}
body{min-height:100vh;background:var(--cream);display:flex;align-items:center;justify-content:center;font-family:'DM Sans',sans-serif;position:relative;overflow:hidden;padding:20px}
body::before{content:'';position:fixed;top:-150px;right:-150px;width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(201,168,76,.15)0%,transparent 70%)}
body::after{content:'';position:fixed;bottom:-100px;left:-100px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(122,158,126,.15)0%,transparent 70%)}
.wrapper{display:flex;width:900px;min-height:580px;border-radius:24px;overflow:hidden;box-shadow:0 30px 80px rgba(74,46,26,.18);position:relative;z-index:1}
/* Kiri */
.panel-left{flex:1;background:linear-gradient(145deg,var(--deep-brown)0%,var(--warm-brown)60%,var(--soft-orange)100%);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:44px 32px;position:relative;overflow:hidden}
.panel-left::before{content:'';position:absolute;top:-60px;right:-60px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.06)}
.panel-left::after{content:'';position:absolute;bottom:-40px;left:-40px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.05)}
.logo-circle{width:76px;height:76px;background:rgba(255,255,255,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin-bottom:22px;border:2px solid rgba(255,255,255,.25);font-size:34px;position:relative;z-index:1}
.panel-left h1{font-family:'Playfair Display',serif;color:#fff;font-size:23px;text-align:center;line-height:1.35;margin-bottom:10px;position:relative;z-index:1}
.panel-left>p{color:rgba(255,255,255,.7);font-size:13px;text-align:center;line-height:1.7;position:relative;z-index:1}
.badges{display:flex;gap:7px;margin-top:22px;flex-wrap:wrap;justify-content:center;position:relative;z-index:1}
.badge{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:rgba(255,255,255,.85);font-size:11px;padding:5px 12px;border-radius:20px}
.role-cards{margin-top:24px;width:100%;position:relative;z-index:1;display:flex;flex-direction:column;gap:10px}
.role-card{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:11px;padding:13px 15px}
.role-card h4{color:#fff;font-size:13px;margin-bottom:4px;display:flex;align-items:center;gap:7px}
.role-card p{color:rgba(255,255,255,.65);font-size:11.5px;line-height:1.5}
/* Kanan */
.panel-right{flex:1.15;background:#fff;display:flex;flex-direction:column;overflow:hidden}
.tab-bar{display:flex;border-bottom:2px solid #F0EAE2}
.tab-btn{flex:1;padding:17px;background:transparent;border:none;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;color:var(--text-muted);transition:all .2s;position:relative}
.tab-btn.active{color:var(--warm-brown);background:#FDFAF6}
.tab-btn.active::after{content:'';position:absolute;bottom:-2px;left:0;right:0;height:2px;background:var(--warm-brown)}
.tab-btn:hover:not(.active){background:#FDFAF6;color:var(--text-dark)}
.form-area{flex:1;padding:30px 38px;overflow-y:auto}
.form-title{font-family:'Playfair Display',serif;font-size:23px;color:var(--text-dark);margin-bottom:5px}
.form-subtitle{color:var(--text-muted);font-size:13px;margin-bottom:24px}
.alert{padding:11px 15px;border-radius:9px;font-size:13px;margin-bottom:18px;display:flex;align-items:flex-start;gap:8px}
.alert-error{background:#FFF0EE;border-left:4px solid var(--soft-orange);color:#B84040}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.fg{margin-bottom:16px}
.fg label{display:block;font-size:11.5px;font-weight:600;color:var(--text-dark);margin-bottom:7px;letter-spacing:.4px;text-transform:uppercase}
.fg input{width:100%;padding:11px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.fg input:focus{border-color:var(--gold);background:#fff;box-shadow:0 0 0 3px rgba(201,168,76,.1)}
.fg input::placeholder{color:#C0B0A0}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.btn-submit{width:100%;padding:13px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14.5px;font-weight:500;cursor:pointer;transition:all .25s;margin-top:4px}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(74,46,26,.28)}
.switch-link{margin-top:16px;text-align:center;font-size:13px;color:var(--text-muted)}
.switch-link a{color:var(--warm-brown);font-weight:600;text-decoration:none;cursor:pointer}
.switch-link a:hover{text-decoration:underline}
.divider{display:flex;align-items:center;gap:12px;margin:18px 0;color:var(--text-muted);font-size:11.5px}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:#E8E0D8}
.demo-box{background:#F8F4EE;border-radius:9px;padding:11px 14px}
.demo-box p{font-size:11.5px;color:var(--text-muted);margin-bottom:7px;font-weight:600;text-transform:uppercase;letter-spacing:.4px}
.demo-item{display:flex;justify-content:space-between;font-size:12.5px;color:var(--text-dark);padding:4px 0;border-bottom:1px solid #EFE8E0}
.demo-item:last-child{border-bottom:none}
.demo-item .di-label{color:var(--text-muted)}
.demo-item .di-val{font-weight:600;color:var(--warm-brown);font-family:monospace;font-size:12px}
.info-note{margin-top:14px;padding:11px 13px;background:#FDF6E3;border-radius:8px;font-size:12px;color:#9A7020;border-left:3px solid var(--gold);line-height:1.5}
.tab-content{display:none;animation:fadeIn .25s ease}
.tab-content.active{display:block}
@keyframes fadeIn{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:750px){.panel-left{display:none}.wrapper{width:100%;min-height:auto;border-radius:16px}.form-area{padding:26px 22px}.form-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="wrapper">

  <!-- ── PANEL KIRI ── -->
  <div class="panel-left">
    <div class="logo-circle">🏥</div>
    <h1>Sistem Pendataan<br>Warga Lansia</h1>
    <p>Portal administrasi terpadu untuk<br>pengelolaan data kesehatan &<br>layanan darurat warga lanjut usia</p>
    <div class="badges">
      <span class="badge">📋 Data Warga</span>
      <span class="badge">🚨 Darurat</span>
      <span class="badge">📊 Monitoring</span>
      <span class="badge">📄 Laporan</span>
    </div>
    <div class="role-cards">
      <div class="role-card">
        <h4>🛡️ Admin</h4>
        <p>Menambah, mengubah, menghapus data, serta mengelola seluruh fitur sistem.</p>
      </div>
      <div class="role-card">
        <h4>👁️ User / Petugas</h4>
        <p>Dapat melihat dan memantau data serta laporan — tidak dapat mengubah data.</p>
      </div>
    </div>
  </div>

  <!-- ── PANEL KANAN ── -->
  <div class="panel-right">
    <div class="tab-bar">
      <button class="tab-btn <?= $tab==='login'?'active':'' ?>" onclick="switchTab('login')">🔑 Masuk</button>
      <button class="tab-btn <?= $tab==='daftar'?'active':'' ?>" onclick="switchTab('daftar')">📝 Daftar Akun</button>
    </div>

    <div class="form-area">

      <!-- TAB MASUK -->
      <div class="tab-content <?= $tab==='login'?'active':'' ?>" id="tab-login">
        <div class="form-title">Selamat Datang</div>
        <div class="form-subtitle">Masuk menggunakan akun Anda</div>

        <?php if ($error_login): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($error_login) ?></div>
        <?php endif; ?>
        <?php if ($success_daftar): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success_daftar) ?></div>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="aksi" value="login">
          <div class="fg">
            <label>Username</label>
            <input type="text" name="username" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
          </div>
          <div class="fg">
            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password" required>
          </div>
          <button type="submit" class="btn-submit">Masuk ke Sistem →</button>
        </form>

        <div class="switch-link">
          Belum punya akun? <a onclick="switchTab('daftar')">Daftar di sini</a>
        </div>

        <div class="divider">Akun Demo</div>
        <div class="demo-box">
          <p>Coba dengan akun berikut</p>
          <div class="demo-item">
            <span class="di-label">🛡️ Admin (akses penuh)</span>
            <span class="di-val">admin / admin123</span>
          </div>
          <div class="demo-item">
            <span class="di-label">👁️ User (read-only)</span>
            <span class="di-val">petugas / user123</span>
          </div>
        </div>
      </div>

      <!-- TAB DAFTAR -->
      <div class="tab-content <?= $tab==='daftar'?'active':'' ?>" id="tab-daftar">
        <div class="form-title">Buat Akun Baru</div>
        <div class="form-subtitle">Daftar sebagai pengguna sistem</div>

        <?php if ($error_daftar): ?>
        <div class="alert alert-error">⚠️ <?= htmlspecialchars($error_daftar) ?></div>
        <?php endif; ?>

        <form method="POST">
          <input type="hidden" name="aksi" value="daftar">
          <div class="fg">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap" placeholder="Nama lengkap Anda" value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>" required>
          </div>
          <div class="form-row">
            <div class="fg">
              <label>Username</label>
              <input type="text" name="username_baru" placeholder="Buat username unik" value="<?= htmlspecialchars($_POST['username_baru'] ?? '') ?>" required>
            </div>
            <div class="fg">
              <label>Email</label>
              <input type="email" name="email" placeholder="email@contoh.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
          </div>
          <div class="form-row">
            <div class="fg">
              <label>Password</label>
              <input type="password" name="password_baru" placeholder="Min. 6 karakter" required>
            </div>
            <div class="fg">
              <label>Konfirmasi Password</label>
              <input type="password" name="konfirmasi" placeholder="Ulangi password" required>
            </div>
          </div>
          <button type="submit" class="btn-submit">Buat Akun →</button>
        </form>

        <div class="switch-link">
          Sudah punya akun? <a onclick="switchTab('login')">Masuk di sini</a>
        </div>

        <div class="info-note">
          ℹ️ Akun baru otomatis mendapat akses <strong>read-only</strong> (hanya bisa melihat data). Untuk akses penuh, minta administrator mengubah role Anda.
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function switchTab(t) {
  document.querySelectorAll('.tab-content').forEach(e => e.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(e => e.classList.remove('active'));
  document.getElementById('tab-' + t).classList.add('active');
  document.querySelectorAll('.tab-btn')[t === 'login' ? 0 : 1].classList.add('active');
}
</script>
</body>
</html>