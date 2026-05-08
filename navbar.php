<?php
// navbar.php - Include di setiap halaman
// Variabel $active_page harus di-set sebelum include ini
// Contoh: $active_page = 'dashboard';
$active_page = $active_page ?? 'dashboard';

// Ambil notifikasi darurat aktif
$notif_darurat = 0;
try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status = 'Aktif'");
    $notif_darurat = (int)$stmt->fetchColumn();
} catch(Exception $e) {}

// Kunjungan hari ini
$kunjungan_hari_ini = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM jadwal_kunjungan WHERE tanggal_kunjungan = CURDATE() AND status = 'Terjadwal'");
    $stmt->execute();
    $kunjungan_hari_ini = (int)$stmt->fetchColumn();
} catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Lansia Care' ?> — Sistem Pendataan Lansia</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--cream:#FAF6F0;--warm-brown:#8B5E3C;--deep-brown:#4A2E1A;--sage:#7A9E7E;--gold:#C9A84C;--soft-orange:#E8845A;--red:#E74C3C;--text-dark:#2D1F13;--text-muted:#8A7060;--sidebar-w:260px;--topbar-h:64px}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--text-dark);min-height:100vh}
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
.admin-chip{display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);padding:6px 14px;border-radius:20px}
.admin-avatar{width:26px;height:26px;background:var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;color:var(--deep-brown);font-weight:700}
.admin-chip span{color:rgba(255,255,255,.85);font-size:13px}
.sidebar-overlay{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:299;opacity:0;pointer-events:none;transition:opacity .3s}
.sidebar-overlay.active{opacity:1;pointer-events:all}
.sidebar{position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;background:#fff;z-index:300;transform:translateX(-100%);transition:transform .32s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;box-shadow:8px 0 40px rgba(0,0,0,.12)}
.sidebar.open{transform:translateX(0)}
.sidebar-header{background:linear-gradient(135deg,var(--deep-brown),var(--warm-brown));padding:22px 20px;display:flex;align-items:center;justify-content:space-between}
.sh-brand{display:flex;align-items:center;gap:10px}
.sh-icon{width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}
.sidebar-header h2{font-family:'Playfair Display',serif;color:#fff;font-size:15px;line-height:1.3}
.sidebar-header p{color:rgba(255,255,255,.6);font-size:11px}
.btn-close-sidebar{width:30px;height:30px;background:rgba(255,255,255,.1);border:none;border-radius:7px;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:18px;transition:background .2s}
.btn-close-sidebar:hover{background:rgba(255,255,255,.2)}
.sidebar-nav{flex:1;padding:20px 14px;overflow-y:auto}
.nav-label{font-size:10.5px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;padding:0 8px;margin-bottom:8px;margin-top:4px}
.nav-item{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:10px;text-decoration:none;color:var(--text-dark);font-size:14px;font-weight:400;transition:all .18s;margin-bottom:3px;position:relative}
.nav-item:hover{background:#FDF5EC;color:var(--warm-brown)}
.nav-item.active{background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;font-weight:500}
.nav-item .nav-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;background:rgba(0,0,0,.05);flex-shrink:0}
.nav-item.active .nav-icon{background:rgba(255,255,255,.15)}
.nav-arrow{margin-left:auto;font-size:12px;opacity:.4}
.nav-badge{margin-left:auto;background:#E74C3C;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px}
.nav-item.darurat:hover{background:#FFEAEA;color:#C0392B}
.nav-item.darurat.active{background:linear-gradient(135deg,#E74C3C,#C0392B)}
.nav-item.darurat .nav-icon{background:rgba(231,76,60,.1)}
.nav-item.darurat.active .nav-icon{background:rgba(255,255,255,.2)}
.sidebar-footer{padding:16px 14px;border-top:1px solid #F0EAE2}
.btn-logout{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:10px;text-decoration:none;color:#C0392B;font-size:14px;font-weight:500;transition:all .18s;width:100%}
.btn-logout:hover{background:#FFF0EE}
.main-content{padding:calc(var(--topbar-h) + 28px) 28px 40px}
</style>
</head>
<body>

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
      🚨 <span class="notif-badge"><?= $notif_darurat ?></span>
    </a>
    <?php endif; ?>
    <div class="admin-chip">
      <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin'], 0, 1)) ?></div>
      <span><?= htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin']) ?></span>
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
  <nav class="sidebar-nav">
    <div class="nav-label">Menu Utama</div>
    <a href="index.php" class="nav-item <?= $active_page==='dashboard'?'active':'' ?>">
      <div class="nav-icon">🏠</div>Dashboard<span class="nav-arrow">›</span>
    </a>
    <a href="input.php" class="nav-item <?= $active_page==='input'?'active':'' ?>">
      <div class="nav-icon">📝</div>Input Data<span class="nav-arrow">›</span>
    </a>
    <a href="monitoring.php" class="nav-item <?= $active_page==='monitoring'?'active':'' ?>">
      <div class="nav-icon">📊</div>Monitoring<span class="nav-arrow">›</span>
    </a>
    <a href="riwayat.php" class="nav-item <?= $active_page==='riwayat'?'active':'' ?>">
      <div class="nav-icon">❤️</div>Riwayat Kesehatan<span class="nav-arrow">›</span>
    </a>
    <a href="jadwal.php" class="nav-item <?= $active_page==='jadwal'?'active':'' ?>">
      <div class="nav-icon">📅</div>Jadwal Kunjungan<?php if($kunjungan_hari_ini>0): ?><span class="nav-badge"><?=$kunjungan_hari_ini?></span><?php endif; ?></a>
    <a href="laporan.php" class="nav-item <?= $active_page==='laporan'?'active':'' ?>">
      <div class="nav-icon">📄</div>Laporan<span class="nav-arrow">›</span>
    </a>

    <div class="nav-label" style="margin-top:16px">Layanan Darurat</div>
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