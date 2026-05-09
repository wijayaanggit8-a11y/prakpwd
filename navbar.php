<?php
// navbar.php — include di setiap halaman setelah cekLogin()
$active_page = $active_page ?? 'dashboard';
$pdo = getDB();

$notif_darurat = 0;
$kunjungan_hari_ini = 0;
try {
    $notif_darurat      = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status='Aktif'")->fetchColumn();
    $kunjungan_hari_ini = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE tanggal_kunjungan=CURDATE() AND status='Terjadwal'")->fetchColumn();
} catch(Exception $e){}

$is_admin = isAdmin();
$role_label = $is_admin ? 'Admin' : 'User';
$role_color = $is_admin ? '#C9A84C' : '#7A9E7E';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title ?? 'Lansia Care') ?> — Sistem Pendataan Lansia</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--cream:#FAF6F0;--warm-brown:#8B5E3C;--deep-brown:#4A2E1A;--sage:#7A9E7E;--gold:#C9A84C;--soft-orange:#E8845A;--red:#E74C3C;--text-dark:#2D1F13;--text-muted:#8A7060;--topbar-h:64px}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--text-dark);min-height:100vh}
/* TOPBAR */
.topbar{position:fixed;top:0;left:0;right:0;height:var(--topbar-h);background:var(--deep-brown);display:flex;align-items:center;padding:0 24px;z-index:200;box-shadow:0 2px 20px rgba(0,0,0,.2)}
.btn-menu{width:40px;height:40px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:background .2s;flex-shrink:0}
.btn-menu:hover{background:rgba(255,255,255,.18)}
.dot-icon{display:flex;flex-direction:column;gap:4px}
.dot{width:4px;height:4px;border-radius:50%;background:#fff}
.topbar-brand{display:flex;align-items:center;gap:12px;margin-left:18px}
.brand-icon{width:34px;height:34px;background:var(--gold);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px}
.topbar-brand h1{font-family:'Playfair Display',serif;color:#fff;font-size:17px;font-weight:600}
.topbar-right{margin-left:auto;display:flex;align-items:center;gap:10px}
.notif-btn{position:relative;width:38px;height:38px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:9px;display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:17px;transition:background .2s}
.notif-btn:hover{background:rgba(255,255,255,.2)}
.notif-badge{position:absolute;top:-5px;right:-5px;background:#E74C3C;color:#fff;font-size:10px;font-weight:700;min-width:18px;height:18px;border-radius:9px;display:flex;align-items:center;justify-content:center;padding:0 4px;border:2px solid var(--deep-brown)}
.user-chip{display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);padding:5px 12px 5px 6px;border-radius:20px}
.user-avatar{width:28px;height:28px;background:var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--deep-brown);font-weight:700;flex-shrink:0}
.user-info{display:flex;flex-direction:column}
.user-info .un{color:rgba(255,255,255,.9);font-size:13px;font-weight:500;line-height:1.2}
.user-info .ur{font-size:10px;font-weight:600;padding:1px 6px;border-radius:4px;display:inline-block;margin-top:1px}
/* SIDEBAR */
.sidebar-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:299;opacity:0;pointer-events:none;transition:opacity .3s}
.sidebar-overlay.active{opacity:1;pointer-events:all}
.sidebar{position:fixed;top:0;left:0;width:260px;height:100vh;background:#fff;z-index:300;transform:translateX(-100%);transition:transform .32s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;box-shadow:8px 0 40px rgba(0,0,0,.12)}
.sidebar.open{transform:translateX(0)}
.sidebar-header{background:linear-gradient(135deg,var(--deep-brown),var(--warm-brown));padding:22px 20px;display:flex;align-items:center;justify-content:space-between}
.sh-brand{display:flex;align-items:center;gap:10px}
.sh-icon{width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
.sidebar-header h2{font-family:'Playfair Display',serif;color:#fff;font-size:15px;line-height:1.3}
.sidebar-header p{color:rgba(255,255,255,.6);font-size:11px}
.btn-close-sidebar{width:30px;height:30px;background:rgba(255,255,255,.1);border:none;border-radius:7px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:18px;transition:background .2s}
.btn-close-sidebar:hover{background:rgba(255,255,255,.2)}
/* Role info di sidebar */
.sidebar-role{padding:12px 16px;background:#FDF6E3;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;gap:10px}
.sr-icon{font-size:18px}
.sr-text{font-size:11.5px;color:var(--text-muted);line-height:1.4}
.sr-text strong{color:var(--text-dark);font-weight:600}
.sidebar-nav{flex:1;padding:16px 14px;overflow-y:auto}
.nav-label{font-size:10.5px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;padding:0 8px;margin-bottom:8px;margin-top:4px}
.nav-item{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:10px;text-decoration:none;color:var(--text-dark);font-size:14px;transition:all .18s;margin-bottom:3px}
.nav-item:hover{background:#FDF5EC;color:var(--warm-brown)}
.nav-item.active{background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;font-weight:500}
.nav-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(0,0,0,.05);flex-shrink:0}
.nav-item.active .nav-icon{background:rgba(255,255,255,.15)}
.nav-arrow{margin-left:auto;font-size:12px;opacity:.4}
.nav-badge{margin-left:auto;background:#E74C3C;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px}
/* Darurat menu */
.nav-item.darurat:hover{background:#FFEAEA;color:#C0392B}
.nav-item.darurat.active{background:linear-gradient(135deg,#E74C3C,#C0392B)}
.nav-item.darurat .nav-icon{background:rgba(231,76,60,.1)}
.nav-item.darurat.active .nav-icon{background:rgba(255,255,255,.2)}
/* Menu disabled untuk user */
.nav-item.disabled{opacity:.45;pointer-events:none;cursor:not-allowed}
.nav-item.disabled::after{content:'🔒';margin-left:auto;font-size:11px}
.sidebar-footer{padding:16px 14px;border-top:1px solid #F0EAE2}
.btn-logout{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:10px;text-decoration:none;color:#C0392B;font-size:14px;font-weight:500;transition:all .18s;width:100%}
.btn-logout:hover{background:#FFF0EE}
/* Akses ditolak banner */
.banner-akses{background:#FFF0EE;border-left:4px solid var(--soft-orange);padding:12px 18px;font-size:13.5px;color:#B84040;display:flex;align-items:center;gap:10px;position:fixed;top:var(--topbar-h);left:0;right:0;z-index:150;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.main-content{padding:calc(var(--topbar-h) + 28px) 28px 40px}
</style>
</head>
<body>

<?php if (isset($_GET['akses']) && $_GET['akses'] === 'ditolak'): ?>
<div class="banner-akses">⛔ Akses ditolak. Fitur ini hanya tersedia untuk <strong>Administrator</strong>.</div>
<?php endif; ?>

<header class="topbar">
  <button class="btn-menu" id="btnMenu">
    <div class="dot-icon"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div>
  </button>
  <div class="topbar-brand">
    <div class="brand-icon">🏥</div>
    <h1>Lansia Care</h1>
  </div>
  <div class="topbar-right">
    <?php if ($notif_darurat > 0): ?>
    <a href="darurat.php" class="notif-btn" title="<?= $notif_darurat ?> darurat aktif">
      🚨<span class="notif-badge"><?= $notif_darurat ?></span>
    </a>
    <?php endif; ?>
    <div class="user-chip">
      <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?></div>
      <div class="user-info">
        <span class="un"><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'User') ?></span>
        <span class="ur" style="background:<?= $role_color ?>;color:<?= $is_admin?'#4A2E1A':'#1A4A1A' ?>"><?= $role_label ?></span>
      </div>
    </div>
  </div>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="sh-brand">
      <div class="sh-icon">🏥</div>
      <div><h2>Lansia Care</h2><p>Admin Panel</p></div>
    </div>
    <button class="btn-close-sidebar" id="btnCloseSidebar">✕</button>
  </div>

  <!-- Info role di sidebar -->
  <div class="sidebar-role">
    <div class="sr-icon"><?= $is_admin ? '🛡️' : '👁️' ?></div>
    <div class="sr-text">
      Login sebagai <strong><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></strong><br>
      Role: <strong style="color:<?= $role_color ?>"><?= $role_label ?></strong>
      <?php if (!$is_admin): ?> — <span style="color:#C0392B">Read Only</span><?php endif; ?>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-label">Menu Utama</div>
    <a href="index.php" class="nav-item <?= $active_page==='dashboard'?'active':'' ?>">
      <div class="nav-icon">🏠</div>Dashboard<span class="nav-arrow">›</span>
    </a>
    <!-- Input Data: hanya admin -->
    <?php if ($is_admin): ?>
    <a href="input.php" class="nav-item <?= $active_page==='input'?'active':'' ?>">
      <div class="nav-icon">📝</div>Input Data<span class="nav-arrow">›</span>
    </a>
    <?php else: ?>
    <span class="nav-item disabled">
      <div class="nav-icon">📝</div>Input Data
    </span>
    <?php endif; ?>

    <a href="monitoring.php" class="nav-item <?= $active_page==='monitoring'?'active':'' ?>">
      <div class="nav-icon">📊</div>Monitoring<span class="nav-arrow">›</span>
    </a>
    <a href="riwayat.php" class="nav-item <?= $active_page==='riwayat'?'active':'' ?>">
      <div class="nav-icon">❤️</div>Riwayat Kesehatan<span class="nav-arrow">›</span>
    </a>
    <a href="jadwal.php" class="nav-item <?= $active_page==='jadwal'?'active':'' ?>">
      <div class="nav-icon">📅</div>Jadwal Kunjungan
      <?php if($kunjungan_hari_ini>0): ?><span class="nav-badge"><?=$kunjungan_hari_ini?></span><?php else: ?><span class="nav-arrow">›</span><?php endif; ?>
    </a>
    <a href="laporan.php" class="nav-item <?= $active_page==='laporan'?'active':'' ?>">
      <div class="nav-icon">📄</div>Laporan<span class="nav-arrow">›</span>
    </a>

    <div class="nav-label" style="margin-top:14px">Layanan Darurat</div>
    <a href="darurat.php" class="nav-item darurat <?= $active_page==='darurat'?'active':'' ?>">
      <div class="nav-icon">🚨</div>Panggil Darurat
      <?php if($notif_darurat>0): ?><span class="nav-badge"><?=$notif_darurat?></span><?php else: ?><span class="nav-arrow">›</span><?php endif; ?>
    </a>
    <a href="kontak_darurat.php" class="nav-item <?= $active_page==='kontak'?'active':'' ?>">
      <div class="nav-icon">📞</div>Kontak Darurat<span class="nav-arrow">›</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="btn-logout">
      <div class="nav-icon" style="background:#FFE8E5">🚪</div>Keluar / Logout
    </a>
  </div>
</aside>

<script>
const sidebar=document.getElementById('sidebar'),overlay=document.getElementById('sidebarOverlay');
document.getElementById('btnMenu').addEventListener('click',()=>{sidebar.classList.add('open');overlay.classList.add('active')});
document.getElementById('btnCloseSidebar').addEventListener('click',()=>{sidebar.classList.remove('open');overlay.classList.remove('active')});
overlay.addEventListener('click',()=>{sidebar.classList.remove('open');overlay.classList.remove('active')});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){sidebar.classList.remove('open');overlay.classList.remove('active')}});
</script>