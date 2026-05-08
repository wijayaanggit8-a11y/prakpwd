<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
require_once 'config.php';

$pdo = getDB();

$data   = $pdo->query("SELECT * FROM lansia ORDER BY nama ASC")->fetchAll();
$total  = count($data);
$sehat  = count(array_filter($data, fn($d)=>$d['kondisi']==='Sehat'));
$perlu  = count(array_filter($data, fn($d)=>$d['kondisi']==='Perlu Perhatian'));
$kritis = count(array_filter($data, fn($d)=>$d['kondisi']==='Kritis'));
$laki   = count(array_filter($data, fn($d)=>$d['jk']==='Laki-laki'));
$wanita = count(array_filter($data, fn($d)=>$d['jk']==='Perempuan'));
$avg_usia = $total > 0 ? round(array_sum(array_column($data,'umur'))/$total,1) : 0;

// Darurat bulan ini
$darurat_bulan = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();

// Kunjungan bulan ini
$kunjungan_bulan = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE MONTH(tanggal_kunjungan)=MONTH(CURDATE()) AND YEAR(tanggal_kunjungan)=YEAR(CURDATE()) AND status='Selesai'")->fetchColumn();

// Golongan darah distribusi
$gol_stmt = $pdo->query("SELECT golongan_darah, COUNT(*) as total FROM lansia GROUP BY golongan_darah");
$gol_darah = $gol_stmt->fetchAll();

$page_title  = 'Laporan';
$active_page = 'laporan';
include 'navbar.php';
?>
<style>
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:28px;gap:16px;flex-wrap:wrap}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.btn-print{padding:11px 22px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none}
.btn-print:hover{opacity:.9}
.summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:22px}
.sum-card{background:#fff;border-radius:14px;padding:20px;border:1px solid #F0EAE2;box-shadow:0 1px 8px rgba(0,0,0,.04)}
.sum-card .sc-icon{font-size:28px;margin-bottom:10px}
.sum-card .sc-val{font-family:'Playfair Display',serif;font-size:30px;color:var(--text-dark);margin-bottom:4px}
.sum-card .sc-label{font-size:13px;color:var(--text-muted)}
.two-chart{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:22px}
.chart-card{background:#fff;border-radius:16px;padding:22px;border:1px solid #F0EAE2;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.chart-card h3{font-size:15px;font-weight:600;color:var(--text-dark);margin-bottom:18px}
.bar-row{display:flex;align-items:center;gap:12px;margin-bottom:12px}
.bar-label{width:160px;font-size:13px;color:var(--text-dark);flex-shrink:0}
.bar-track{flex:1;height:12px;background:#F0EAE2;border-radius:6px;overflow:hidden}
.bar-fill{height:100%;border-radius:6px;transition:width 1s ease}
.bf-sehat{background:var(--sage)}
.bf-perlu{background:var(--gold)}
.bf-kritis{background:#E74C3C}
.bf-laki{background:#5B8DD9}
.bf-wanita{background:#D97B9A}
.bar-count{width:36px;text-align:right;font-size:13px;font-weight:600;color:var(--text-dark)}
.gol-grid{display:flex;flex-wrap:wrap;gap:10px;margin-top:8px}
.gol-item{background:#F8F4EE;border-radius:10px;padding:10px 16px;text-align:center;min-width:70px}
.gol-item .gv{font-family:'Playfair Display',serif;font-size:22px;color:var(--text-dark)}
.gol-item .gl{font-size:11.5px;color:var(--text-muted)}
.table-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.card-header{padding:16px 22px;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.card-header h3{font-size:15px;font-weight:600}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:700px}
thead th{background:#FDFAF6;padding:10px 14px;font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:1px solid #F0EAE2}
tbody td{padding:11px 14px;font-size:13px;color:var(--text-dark);border-bottom:1px solid #F8F2EC}
tbody tr:last-child td{border-bottom:none}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.empty-state{padding:40px;text-align:center;color:var(--text-muted)}

/* Print */
@media print{
  .topbar,.sidebar,.sidebar-overlay,.no-print{display:none!important}
  .main-content{padding:0!important}
  body{background:#fff!important}
  .print-header{display:block!important}
  .two-chart{grid-template-columns:1fr}
  .bar-fill{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
.print-header{display:none;text-align:center;padding:20px 0;border-bottom:2px solid #333;margin-bottom:20px}
.print-header h2{font-size:20px;font-weight:700}
.print-header p{font-size:13px;color:#666}
@media(max-width:768px){.two-chart{grid-template-columns:1fr}}
</style>

<main class="main-content">
  <!-- Print Header -->
  <div class="print-header">
    <h2>LAPORAN DATA WARGA LANSIA</h2>
    <p>Dicetak oleh: <?= htmlspecialchars($_SESSION['admin_nama']??$_SESSION['admin']) ?> | Tanggal: <?= date('d F Y H:i') ?></p>
  </div>

  <div class="page-header no-print">
    <div>
      <h2>Laporan Data Warga Lansia</h2>
      <p>Ringkasan dan rekap data per <?= date('d F Y') ?></p>
    </div>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak Laporan</button>
  </div>

  <!-- Summary Cards -->
  <div class="summary-grid">
    <div class="sum-card"><div class="sc-icon">👥</div><div class="sc-val"><?= $total ?></div><div class="sc-label">Total Warga Terdaftar</div></div>
    <div class="sum-card"><div class="sc-icon">📅</div><div class="sc-val"><?= $avg_usia ?></div><div class="sc-label">Rata-rata Usia (tahun)</div></div>
    <div class="sum-card"><div class="sc-icon">♂️</div><div class="sc-val"><?= $laki ?></div><div class="sc-label">Warga Laki-laki</div></div>
    <div class="sum-card"><div class="sc-icon">♀️</div><div class="sc-val"><?= $wanita ?></div><div class="sc-label">Warga Perempuan</div></div>
    <div class="sum-card"><div class="sc-icon">🚨</div><div class="sc-val"><?= $darurat_bulan ?></div><div class="sc-label">Darurat Bulan Ini</div></div>
    <div class="sum-card"><div class="sc-icon">🏃</div><div class="sc-val"><?= $kunjungan_bulan ?></div><div class="sc-label">Kunjungan Selesai Bulan Ini</div></div>
  </div>

  <!-- Charts -->
  <div class="two-chart">
    <div class="chart-card">
      <h3>📊 Distribusi Kondisi Kesehatan</h3>
      <?php $pct = fn($n)=>$total>0?round(($n/$total)*100):0; ?>
      <div class="bar-row">
        <div class="bar-label">💚 Sehat (<?= $pct($sehat) ?>%)</div>
        <div class="bar-track"><div class="bar-fill bf-sehat" style="width:<?= $pct($sehat) ?>%"></div></div>
        <div class="bar-count"><?= $sehat ?></div>
      </div>
      <div class="bar-row">
        <div class="bar-label">⚠️ Perlu Perhatian (<?= $pct($perlu) ?>%)</div>
        <div class="bar-track"><div class="bar-fill bf-perlu" style="width:<?= $pct($perlu) ?>%"></div></div>
        <div class="bar-count"><?= $perlu ?></div>
      </div>
      <div class="bar-row">
        <div class="bar-label">🔴 Kritis (<?= $pct($kritis) ?>%)</div>
        <div class="bar-track"><div class="bar-fill bf-kritis" style="width:<?= $pct($kritis) ?>%"></div></div>
        <div class="bar-count"><?= $kritis ?></div>
      </div>
      <h3 style="margin-top:22px;margin-bottom:14px">👥 Distribusi Jenis Kelamin</h3>
      <div class="bar-row">
        <div class="bar-label">♂ Laki-laki (<?= $pct($laki) ?>%)</div>
        <div class="bar-track"><div class="bar-fill bf-laki" style="width:<?= $pct($laki) ?>%"></div></div>
        <div class="bar-count"><?= $laki ?></div>
      </div>
      <div class="bar-row">
        <div class="bar-label">♀ Perempuan (<?= $pct($wanita) ?>%)</div>
        <div class="bar-track"><div class="bar-fill bf-wanita" style="width:<?= $pct($wanita) ?>%"></div></div>
        <div class="bar-count"><?= $wanita ?></div>
      </div>
    </div>

    <div class="chart-card">
      <h3>🩸 Distribusi Golongan Darah</h3>
      <div class="gol-grid">
        <?php foreach ($gol_darah as $g): ?>
        <div class="gol-item">
          <div class="gv"><?= $g['total'] ?></div>
          <div class="gl">Gol. <?= htmlspecialchars($g['golongan_darah']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($gol_darah)): ?><p style="color:var(--text-muted);font-size:13px">Belum ada data</p><?php endif; ?>
      </div>

      <h3 style="margin-top:22px;margin-bottom:14px">📊 Ringkasan Aktivitas</h3>
      <table style="min-width:0">
        <tbody>
          <tr><td style="padding:8px 0;font-size:13px;border:none">Total warga terdaftar</td><td style="padding:8px 0;font-size:13px;border:none;font-weight:600;text-align:right"><?= $total ?></td></tr>
          <tr><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2">Panggilan darurat bulan ini</td><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2;font-weight:600;text-align:right"><?= $darurat_bulan ?></td></tr>
          <tr><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2">Kunjungan selesai bulan ini</td><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2;font-weight:600;text-align:right"><?= $kunjungan_bulan ?></td></tr>
          <tr><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2">Rata-rata usia</td><td style="padding:8px 0;font-size:13px;border-top:1px solid #F0EAE2;font-weight:600;text-align:right"><?= $avg_usia ?> tahun</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Tabel Lengkap -->
  <div class="table-card">
    <div class="card-header">
      <h3>📋 Daftar Lengkap Warga Lansia</h3>
      <span style="font-size:13px;color:var(--text-muted)"><?= date('d/m/Y H:i') ?></span>
    </div>
    <div class="table-wrap">
      <?php if (empty($data)): ?>
      <div class="empty-state"><p style="font-size:36px;margin-bottom:10px">📄</p><p>Belum ada data untuk dilaporkan.</p></div>
      <?php else: ?>
      <table>
        <thead>
          <tr><th>#</th><th>NIK</th><th>Nama Lengkap</th><th>Umur</th><th>JK</th><th>Gol. Darah</th><th>BPJS</th><th>Kondisi</th><th>Penyakit</th><th>Alamat</th><th>Tgl Input</th></tr>
        </thead>
        <tbody>
        <?php foreach ($data as $i => $d):
          $cls = $d['kondisi']==='Sehat'?'sehat':($d['kondisi']==='Kritis'?'kritis':'perlu');
          $ico = $d['kondisi']==='Sehat'?'💚':($d['kondisi']==='Kritis'?'🔴':'⚠️');
        ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td style="font-size:11.5px;font-family:monospace"><?= htmlspecialchars($d['nik']) ?></td>
          <td><strong><?= htmlspecialchars($d['nama']) ?></strong></td>
          <td><?= $d['umur'] ?> th</td>
          <td><?= $d['jk']==='Laki-laki'?'♂':'♀' ?></td>
          <td><?= htmlspecialchars($d['golongan_darah']) ?></td>
          <td style="font-size:11.5px"><?= htmlspecialchars($d['bpjs_number']?:'-') ?></td>
          <td><span class="badge <?= $cls ?>"><?= $ico ?> <?= htmlspecialchars($d['kondisi']) ?></span></td>
          <td style="font-size:12px;max-width:120px"><?= htmlspecialchars($d['penyakit']?:'-') ?></td>
          <td style="font-size:12px;max-width:140px"><?= htmlspecialchars(substr($d['alamat'],0,40).(strlen($d['alamat'])>40?'...':'')) ?></td>
          <td style="font-size:12px"><?= date('d/m/Y',strtotime($d['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</main>
</body>
</html>
