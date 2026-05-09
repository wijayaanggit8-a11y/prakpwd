<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error_login    = "";
$error_daftar   = "";
$success_daftar = "";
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
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['nama']       = $user['nama_lengkap'] ?? $user['username'];
        $_SESSION['role']       = $user['role'];
        $_SESSION['admin']      = $user['username'];
        $_SESSION['admin_nama'] = $user['nama_lengkap'] ?? $user['username'];
        $_SESSION['admin_id']   = $user['id'];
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
<title>Login — Lansia Care</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --cream:#FAF6F0;
  --warm-brown:#8B5E3C;
  --deep-brown:#4A2E1A;
  --sage:#7A9E7E;
  --gold:#C9A84C;
  --soft-orange:#E8845A;
  --text-dark:#2D1F13;
  --text-muted:#8A7060;
}

/* ── BACKGROUND FULL SCREEN ── */
body {
  min-height: 100vh;
  font-family: 'DM Sans', sans-serif;
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px 16px;
  overflow-x: hidden;
}

/* Foto lansia sebagai background */
.bg-photo {
  position: fixed;
  inset: 0;
  background: url('https://png.pngtree.com/thumb_back/fw800/background/20250325/pngtree-elderly-couple-sunset-happiness-lifelong-companionship-image_17140274.jpg') center center / cover no-repeat;
  z-index: 0;
}
/* Overlay sepia + gelap biar card terbaca */
.bg-photo::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(
    135deg,
    rgba(74,46,26,0.45) 0%,
    rgba(30,18,8,0.30) 50%,
    rgba(74,46,26,0.50) 100%
  );
}

/* ── JUDUL DI ATAS CARD ── */
.page-title {
  position: relative;
  z-index: 1;
  text-align: center;
  margin-bottom: 24px;
}
.page-title .title-icon {
  width: 56px;
  height: 56px;
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  border: 2px solid rgba(255,255,255,0.3);
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 26px;
  margin: 0 auto 12px;
  box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}
.page-title h1 {
  font-family: 'Playfair Display', serif;
  font-size: 28px;
  font-weight: 700;
  color: #fff;
  text-shadow: 0 2px 12px rgba(0,0,0,0.5);
  letter-spacing: 0.3px;
}

/* ── CARD UTAMA ── */
.card {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 500px;
  background: #fff;
  border-radius: 20px;
  overflow: hidden;
  box-shadow:
    0 24px 60px rgba(0,0,0,0.25),
    0 8px 20px rgba(0,0,0,0.15);
}

/* ── TAB BAR ── */
.tab-bar {
  display: flex;
}
.tab-btn {
  flex: 1;
  padding: 16px 10px;
  border: none;
  font-family: 'DM Sans', sans-serif;
  font-size: 14.5px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  position: relative;
}
.tab-btn.active {
  background: var(--deep-brown);
  color: var(--gold);
}
.tab-btn.inactive {
  background: var(--cream);
  color: var(--text-muted);
}
.tab-btn.inactive:hover {
  background: #F0E8DE;
  color: var(--warm-brown);
}
/* Garis bawah aktif */
.tab-btn.active::after {
  content: '';
  position: absolute;
  bottom: 0; left: 0; right: 0;
  height: 3px;
  background: var(--gold);
}

/* ── FORM AREA ── */
.form-area {
  padding: 32px 36px 36px;
}
.form-title {
  font-family: 'Playfair Display', serif;
  font-size: 24px;
  color: var(--text-dark);
  margin-bottom: 5px;
  text-align: center;
}
.form-subtitle {
  color: var(--text-muted);
  font-size: 13.5px;
  margin-bottom: 26px;
  text-align: center;
}

/* Alert */
.alert {
  padding: 11px 14px;
  border-radius: 9px;
  font-size: 13px;
  margin-bottom: 18px;
  display: flex;
  align-items: flex-start;
  gap: 8px;
  line-height: 1.4;
}
.alert-error   { background:#FFF0EE; border-left:4px solid var(--soft-orange); color:#B84040; }
.alert-success { background:#EAF4EB; border-left:4px solid var(--sage); color:#2D7A37; }

/* Form fields */
.fg { margin-bottom: 18px; }
.fg label {
  display: block;
  font-size: 11px;
  font-weight: 700;
  color: var(--text-dark);
  margin-bottom: 7px;
  letter-spacing: 0.8px;
  text-transform: uppercase;
}
.fg input {
  width: 100%;
  padding: 12px 15px;
  border: 1.5px solid #E0D6CC;
  border-radius: 10px;
  font-family: 'DM Sans', sans-serif;
  font-size: 14px;
  color: var(--text-dark);
  background: #FDFAF7;
  transition: all 0.2s;
  outline: none;
}
.fg input:focus {
  border-color: var(--gold);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(201,168,76,0.12);
}
.fg input::placeholder { color: #C0B0A0; }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

/* Submit button */
.btn-submit {
  width: 100%;
  padding: 14px;
  background: var(--deep-brown);
  color: #fff;
  border: none;
  border-radius: 11px;
  font-family: 'DM Sans', sans-serif;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.22s;
  letter-spacing: 0.3px;
  margin-top: 4px;
}
.btn-submit:hover {
  background: #3A220E;
  transform: translateY(-1px);
  box-shadow: 0 8px 24px rgba(74,46,26,0.35);
}
.btn-submit:active { transform: translateY(0); }

/* Switch link */
.switch-link {
  margin-top: 16px;
  text-align: center;
  font-size: 13.5px;
  color: var(--text-muted);
}
.switch-link a {
  color: var(--warm-brown);
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}
.switch-link a:hover { text-decoration: underline; }

/* Role info bawah */
.role-info {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid #F0E8E0;
  display: flex;
  flex-direction: column;
  gap: 7px;
}
.role-item {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 12.5px;
  color: var(--text-muted);
}
.role-item .ri-icon {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  flex-shrink: 0;
}
.ri-admin { background: #FDF6E3; }
.ri-user  { background: #EAF4EB; }
.role-item strong { color: var(--text-dark); }

/* Info note daftar */
.info-note {
  margin-top: 14px;
  padding: 11px 13px;
  background: #FDF6E3;
  border-radius: 8px;
  font-size: 12px;
  color: #9A7020;
  border-left: 3px solid var(--gold);
  line-height: 1.5;
}

/* Tab content animation */
.tab-content { display: none; }
.tab-content.active {
  display: block;
  animation: fadeUp 0.25s ease;
}
@keyframes fadeUp {
  from { opacity:0; transform:translateY(8px); }
  to   { opacity:1; transform:translateY(0); }
}

/* Footer kecil */
.page-footer {
  position: relative;
  z-index: 1;
  margin-top: 18px;
  font-size: 12px;
  color: rgba(255,255,255,0.55);
  text-align: center;
}

@media(max-width:520px) {
  .form-area { padding: 24px 22px 28px; }
  .form-row  { grid-template-columns: 1fr; }
  .page-title h1 { font-size: 22px; }
}
</style>
</head>
<body>

<!-- Background foto lansia -->
<div class="bg-photo"></div>


<!-- Card utama -->
<div class="card">

  <!-- Tab Bar -->
  <div class="tab-bar">
    <button class="tab-btn <?= $tab==='login'?'active':'inactive' ?>" onclick="switchTab('login')">
      🔑 Masuk
    </button>
    <button class="tab-btn <?= $tab==='daftar'?'active':'inactive' ?>" onclick="switchTab('daftar')">
      📝 Daftar Akun
    </button>
  </div>

  <div class="form-area">

    <!-- ══ TAB MASUK ══ -->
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
          <input type="text" name="username" placeholder="Masukkan username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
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

      <!-- Role info -->
      <div class="role-info">
        <div class="role-item">
          <div class="ri-icon ri-admin">🛡️</div>
          <span><strong>Admin</strong> — akses penuh (tambah, ubah, hapus data)</span>
        </div>
        <div class="role-item">
          <div class="ri-icon ri-user">👁️</div>
          <span><strong>User</strong> — read-only (hanya melihat data)</span>
        </div>
      </div>
    </div>

    <!-- ══ TAB DAFTAR ══ -->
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
          <input type="text" name="nama_lengkap" placeholder="Nama lengkap Anda"
                 value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="fg">
            <label>Username</label>
            <input type="text" name="username_baru" placeholder="Buat username unik"
                   value="<?= htmlspecialchars($_POST['username_baru'] ?? '') ?>" required>
          </div>
          <div class="fg">
            <label>Email</label>
            <input type="email" name="email" placeholder="email@contoh.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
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
        ℹ️ Akun baru otomatis mendapat akses <strong>read-only</strong>. Untuk akses penuh, hubungi administrator.
      </div>
    </div>

  </div><!-- /form-area -->
</div><!-- /card -->

<div class="page-footer">
  &copy; <?= date('Y') ?> Lansia Care &mdash; Sistem Pendataan Warga Lanjut Usia
</div>

<script>
function switchTab(t) {
  document.querySelectorAll('.tab-content').forEach(e => e.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(e => {
    e.classList.remove('active');
    e.classList.add('inactive');
  });
  document.getElementById('tab-' + t).classList.add('active');
  const idx = t === 'login' ? 0 : 1;
  const btns = document.querySelectorAll('.tab-btn');
  btns[idx].classList.add('active');
  btns[idx].classList.remove('inactive');
}
</script>
</body>
</html>