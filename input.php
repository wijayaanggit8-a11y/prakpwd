<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
require_once 'config.php';

$pdo = getDB();

// Statistik utama
$total  = (int)$pdo->query("SELECT COUNT(*) FROM lansia")->fetchColumn();
$sehat  = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Sehat'")->fetchColumn();
$perlu  = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Perlu Perhatian'")->fetchColumn();
$kritis = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Kritis'")->fetchColumn();

// Darurat aktif hari ini
$darurat_aktif = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status='Aktif'")->fetchColumn();
$darurat_hari_ini = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE DATE(created_at)=CURDATE()")->fetchColumn();

// Kunjungan hari ini
$kunjungan = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE tanggal_kunjungan=CURDATE() AND status='Terjadwal'")->fetchColumn();

// Lansia terbaru
$recent = $pdo->query("SELECT * FROM lansia ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Darurat terbaru
$darurat_recent = $pdo->query("
    SELECT p.*, l.nama as lansia_nama, l.alamat
    FROM panggilan_darurat p
    JOIN lansia l ON p.lansia_id = l.id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

// Kunjungan mendatang
$kunjungan_list = $pdo->query("
    SELECT j.*, l.nama as lansia_nama, l.kondisi
    FROM jadwal_kunjungan j
    JOIN lansia l ON j.lansia_id = l.id
    WHERE j.tanggal_kunjungan >= CURDATE() AND j.status = 'Terjadwal'
    ORDER BY j.tanggal_kunjungan ASC LIMIT 5
")->fetchAll();

$page_title = 'Dashboard';
$active_page = 'dashboard';
include 'navbar.php';
?>
<style>
.page-header{margin-bottom:28px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:24px}
.stat-card{background:#fff;border-radius:16px;padding:22px 20px;box-shadow:0 2px 14px rgba(0,0,0,.05);display:flex;align-items:flex-start;gap:14px;border:1px solid #F0EAE2;transition:transform .2s,box-shadow .2s;text-decoration:none;color:inherit}
.stat-card:hover{transform:translateY(-2px);box-shadow:0 6px 24px rgba(0,0,0,.09)}
.stat-card.danger{border-color:#FFCCCC;background:#FFF8F8}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
.si-brown{background:#FDF0E6}
.si-sage{background:#EAF4EB}
.si-gold{background:#FDF6E3}
.si-red{background:#FFEAEA}
.si-blue{background:#EAF0FB}
.si-orange{background:#FFF3E0}
.stat-label{font-size:12px;color:var(--text-muted);margin-bottom:4px}
.stat-value{font-family:'Playfair Display',serif;font-size:28px;color:var(--text-dark);line-height:1;margin-bottom:4px}
.stat-value.red{color:#E74C3C}
.stat-sub{font-size:11.5px;color:var(--sage);font-weight:500}
.section-title{font-size:13px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:14px}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px}
.card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.card-header{padding:16px 22px;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.card-header h3{font-size:15px;font-weight:600;color:var(--text-dark)}
.card-header a{font-size:12.5px;color:var(--warm-brown);text-decoration:none;font-weight:500}
.card-header a:hover{text-decoration:underline}
table{width:100%;border-collapse:collapse}
thead th{background:#FDFAF6;padding:10px 16px;font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:1px solid #F0EAE2}
tbody td{padding:11px 16px;font-size:13px;color:var(--text-dark);border-bottom:1px solid #F8F2EC}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:#FDFAF6}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.badge.aktif{background:#FFEAEA;color:#C0392B;animation:pulse 1.5s infinite}
.badge.penanganan{background:#FDF6E3;color:#9A7020}
.badge.selesai{background:#EAF4EB;color:#2D7A37}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.6}}
.empty-state{padding:32px;text-align:center;color:var(--text-muted);font-size:13.5px}
.darurat-alert{background:linear-gradient(135deg,#E74C3C,#C0392B);border-radius:14px;padding:18px 22px;display:flex;align-items:center;gap:16px;margin-bottom:20px;box-shadow:0 4px 20px rgba(231,76,60,.3);animation:alertPulse 2s infinite}
@keyframes alertPulse{0%,100%{box-shadow:0 4px 20px rgba(231,76,60,.3)}50%{box-shadow:0 4px 30px rgba(231,76,60,.6)}}
.darurat-alert-icon{font-size:36px}
.darurat-alert-text{flex:1}
.darurat-alert-text h3{color:#fff;font-size:17px;margin-bottom:4px}
.darurat-alert-text p{color:rgba(255,255,255,.8);font-size:13px}
.darurat-alert-btn{background:#fff;color:#C0392B;padding:10px 20px;border-radius:10px;text-decoration:none;font-weight:600;font-size:13.5px;transition:all .2s;white-space:nowrap}
.darurat-alert-btn:hover{background:#FFE8E5;transform:scale(1.02)}
@media(max-width:768px){.two-col{grid-template-columns:1fr}.stats-grid{grid-template-columns:1fr 1fr}}
</style>

<main class="main-content">
  <div class="page-header">
    <h2>Dashboard Utama</h2>
    <p>Selamat datang, <strong><?= htmlspecialchars($_SESSION['admin_nama'] ?? $_SESSION['admin']) ?></strong> — <?= date('l, d F Y') ?></p>
  </div>

  <?php if ($darurat_aktif > 0): ?>
  <a href="darurat.php" style="text-decoration:none">
    <div class="darurat-alert">
      <div class="darurat-alert-icon">🚨</div>
      <div class="darurat-alert-text">
        <h3><?= $darurat_aktif ?> Panggilan Darurat Aktif!</h3>
        <p>Ada panggilan darurat yang membutuhkan penanganan segera. Klik untuk melihat detail.</p>
      </div>
      <span class="darurat-alert-btn">Tangani Sekarang →</span>
    </div>
  </a>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats-grid">
    <a href="monitoring.php" class="stat-card">
      <div class="stat-icon si-brown">👴</div>
      <div>
        <div class="stat-label">Total Warga Lansia</div>
        <div class="stat-value"><?= $total ?></div>
        <div class="stat-sub">Terdaftar dalam sistem</div>
      </div>
    </a>
    <a href="monitoring.php?kondisi=Sehat" class="stat-card">
      <div class="stat-icon si-sage">💚</div>
      <div>
        <div class="stat-label">Kondisi Sehat</div>
        <div class="stat-value"><?= $sehat ?></div>
        <div class="stat-sub">Status baik</div>
      </div>
    </a>
    <a href="monitoring.php?kondisi=Perlu+Perhatian" class="stat-card">
      <div class="stat-icon si-gold">⚠️</div>
      <div>
        <div class="stat-label">Perlu Perhatian</div>
        <div class="stat-value"><?= $perlu ?></div>
        <div class="stat-sub">Butuh pantauan</div>
      </div>
    </a>
    <a href="monitoring.php?kondisi=Kritis" class="stat-card">
      <div class="stat-icon si-red">🔴</div>
      <div>
        <div class="stat-label">Kondisi Kritis</div>
        <div class="stat-value"><?= $kritis ?></div>
        <div class="stat-sub">Perlu penanganan</div>
      </div>
    </a>
    <a href="darurat.php" class="stat-card <?= $darurat_aktif > 0 ? 'danger' : '' ?>">
      <div class="stat-icon si-red">🚨</div>
      <div>
        <div class="stat-label">Darurat Aktif</div>
        <div class="stat-value <?= $darurat_aktif > 0 ? 'red' : '' ?>"><?= $darurat_aktif ?></div>
        <div class="stat-sub"><?= $darurat_hari_ini ?> kejadian hari ini</div>
      </div>
    </a>
    <a href="jadwal.php" class="stat-card">
      <div class="stat-icon si-blue">📅</div>
      <div>
        <div class="stat-label">Kunjungan Hari Ini</div>
        <div class="stat-value"><?= $kunjungan ?></div>
        <div class="stat-sub">Terjadwal</div>
      </div>
    </a>
  </div>

  <!-- Tabel bawah -->
  <div class="two-col">
    <!-- Data Terbaru -->
    <div class="card">
      <div class="card-header">
        <h3>👴 Warga Terbaru</h3>
        <a href="monitoring.php">Lihat Semua →</a>
      </div>
      <?php if (empty($recent)): ?>
      <div class="empty-state">Belum ada data warga.</div>
      <?php else: ?>
      <table>
        <thead><tr><th>Nama</th><th>Umur</th><th>Kondisi</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r):
          $cls = $r['kondisi']==='Sehat'?'sehat':($r['kondisi']==='Kritis'?'kritis':'perlu');
          $ico = $r['kondisi']==='Sehat'?'💚':($r['kondisi']==='Kritis'?'🔴':'⚠️');
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['nama']) ?></strong><br><small style="color:var(--text-muted)"><?= htmlspecialchars($r['nik']) ?></small></td>
          <td><?= $r['umur'] ?> th</td>
          <td><span class="badge <?= $cls ?>"><?= $ico ?> <?= htmlspecialchars($r['kondisi']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- Darurat Terbaru -->
    <div class="card">
      <div class="card-header">
        <h3>🚨 Darurat Terbaru</h3>
        <a href="darurat.php">Lihat Semua →</a>
      </div>
      <?php if (empty($darurat_recent)): ?>
      <div class="empty-state">Tidak ada panggilan darurat.</div>
      <?php else: ?>
      <table>
        <thead><tr><th>Warga</th><th>Jenis</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($darurat_recent as $d):
          $st = strtolower(str_replace(' ','',iconv('UTF-8','ASCII//TRANSLIT',$d['status'])));
          $cls_map = ['aktif'=>'aktif','dalampenanganan'=>'penanganan','selesai'=>'selesai','dibatalkan'=>'selesai'];
          $bcls = $cls_map[$st] ?? 'penanganan';
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($d['lansia_nama']) ?></strong><br><small style="color:var(--text-muted)"><?= date('d/m H:i', strtotime($d['created_at'])) ?></small></td>
          <td style="font-size:12px"><?= htmlspecialchars($d['jenis_darurat']) ?></td>
          <td><span class="badge <?= $bcls ?>"><?= htmlspecialchars($d['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Jadwal kunjungan mendatang -->
  <div class="section-title">Kunjungan Mendatang</div>
  <div class="card">
    <div class="card-header">
      <h3>📅 Jadwal Kunjungan</h3>
      <a href="jadwal.php">Kelola Jadwal →</a>
    </div>
    <?php if (empty($kunjungan_list)): ?>
    <div class="empty-state">Tidak ada jadwal kunjungan mendatang.</div>
    <?php else: ?>
    <table>
      <thead><tr><th>Warga</th><th>Tanggal</th><th>Jenis</th><th>Petugas</th><th>Kondisi</th></tr></thead>
      <tbody>
      <?php foreach ($kunjungan_list as $j):
        $cls = $j['kondisi']==='Sehat'?'sehat':($j['kondisi']==='Kritis'?'kritis':'perlu');
      ?>
      <tr>
        <td><strong><?= htmlspecialchars($j['lansia_nama']) ?></strong></td>
        <td><?= date('d M Y', strtotime($j['tanggal_kunjungan'])) ?><?= $j['jam_kunjungan'] ? ' '.date('H:i', strtotime($j['jam_kunjungan'])) : '' ?></td>
        <td><?= htmlspecialchars($j['jenis_kunjungan']) ?></td>
        <td><?= htmlspecialchars($j['petugas'] ?: '-') ?></td>
        <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($j['kondisi']) ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</main>
</body>
</html>