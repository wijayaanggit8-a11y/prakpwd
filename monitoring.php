<?php
session_start();
require_once 'config.php';
cekLogin();
$pdo = getDB();

// Handle hapus — hanya admin
if (isset($_GET['hapus'])) {
    if (!isAdmin()) { header('Location: monitoring.php?akses=ditolak'); exit; }
    $id = (int)$_GET['hapus'];
    $pdo->prepare("DELETE FROM lansia WHERE id = ?")->execute([$id]);
    header("Location: monitoring.php?msg=hapus"); exit;
}

// Filter & search
$filter_kondisi = $_GET['kondisi'] ?? '';
$search = $_GET['search'] ?? '';
$where = []; $params = [];

if ($filter_kondisi) { $where[] = "kondisi = ?"; $params[] = $filter_kondisi; }
if ($search) {
    $where[] = "(nama LIKE ? OR nik LIKE ? OR alamat LIKE ? OR penyakit LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s,$s,$s,$s]);
}

$sql = "SELECT * FROM lansia" . ($where ? " WHERE ".implode(" AND ",$where) : "") . " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

// Statistik
$total  = (int)$pdo->query("SELECT COUNT(*) FROM lansia")->fetchColumn();
$sehat  = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Sehat'")->fetchColumn();
$perlu  = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Perlu Perhatian'")->fetchColumn();
$kritis = (int)$pdo->query("SELECT COUNT(*) FROM lansia WHERE kondisi='Kritis'")->fetchColumn();

$page_title  = 'Monitoring';
$active_page = 'monitoring';
include 'navbar.php';
?>
<style>
.page-header{margin-bottom:24px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.alert{padding:12px 18px;border-radius:10px;font-size:13.5px;margin-bottom:20px}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.stats-mini{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px}
.sm-card{background:#fff;border-radius:12px;padding:16px 18px;border:1px solid #F0EAE2;display:flex;align-items:center;gap:12px;cursor:pointer;transition:all .18s;text-decoration:none;box-shadow:0 1px 6px rgba(0,0,0,.04)}
.sm-card:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(0,0,0,.09)}
.sm-card.active.sehat{border-color:var(--sage);background:#EAF4EB}
.sm-card.active.perlu{border-color:var(--gold);background:#FDF6E3}
.sm-card.active.kritis{border-color:#E74C3C;background:#FFEAEA}
.sm-card.active.all{border-color:var(--warm-brown);background:#FDF0E6}
.sm-icon{font-size:22px}
.sm-val{font-family:'Playfair Display',serif;font-size:22px;color:var(--text-dark);line-height:1}
.sm-label{font-size:11.5px;color:var(--text-muted)}
.toolbar{display:flex;gap:12px;align-items:center;margin-bottom:18px;flex-wrap:wrap}
.search-box{flex:1;min-width:200px;display:flex;align-items:center}
.search-box input{flex:1;padding:10px 14px;border:1.5px solid #E8E0D8;border-radius:9px 0 0 9px;font-family:'DM Sans',sans-serif;font-size:14px;outline:none;background:#FDFAF7}
.search-box input:focus{border-color:var(--gold)}
.search-box button{padding:10px 16px;background:var(--warm-brown);color:#fff;border:none;border-radius:0 9px 9px 0;cursor:pointer;font-size:14px}
.btn-add{padding:10px 20px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;font-weight:500;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.table-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.table-header{padding:16px 22px;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.table-header h3{font-size:15px;font-weight:600}
.count-badge{background:#F0EAE2;color:var(--warm-brown);font-size:12px;font-weight:600;padding:3px 10px;border-radius:20px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:750px}
thead th{background:#FDFAF6;padding:11px 14px;font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:1px solid #F0EAE2}
tbody td{padding:11px 14px;font-size:13px;color:var(--text-dark);border-bottom:1px solid #F8F2EC;vertical-align:middle}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:#FDFAF6}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.badge.laki{background:#EAF0FB;color:#2C52A0}
.badge.perempuan{background:#FAE8F4;color:#8A2070}
.action-btns{display:flex;gap:6px;flex-wrap:wrap}
.btn-action{padding:5px 11px;border-radius:7px;font-size:12px;cursor:pointer;text-decoration:none;border:1px solid transparent;transition:all .18s;display:inline-flex;align-items:center;gap:4px}
.btn-detail{background:#EAF0FB;color:#2C52A0;border-color:#C5D8F8}
.btn-detail:hover{background:#C5D8F8}
.btn-darurat{background:#FFEAEA;color:#C0392B;border-color:#FFCCCC}
.btn-darurat:hover{background:#FFD5D0}
.btn-del{background:#F8F4F0;color:var(--text-muted);border-color:#E8E0D8}
.btn-del:hover{background:#FFEAEA;color:#C0392B;border-color:#FFCCCC}
.empty-state{padding:48px;text-align:center;color:var(--text-muted)}
.nik-code{font-size:11.5px;background:#F0EAE2;padding:2px 7px;border-radius:4px;font-family:monospace}
@media(max-width:700px){.stats-mini{grid-template-columns:repeat(2,1fr)}}

/* Modal Detail */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:500;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:20px;max-width:600px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 30px 60px rgba(0,0,0,.2)}
.modal-header{padding:24px 28px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));border-radius:20px 20px 0 0;display:flex;align-items:center;justify-content:space-between}
.modal-header h3{font-family:'Playfair Display',serif;color:#fff;font-size:20px}
.modal-close{background:rgba(255,255,255,.15);border:none;color:#fff;width:32px;height:32px;border-radius:8px;cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center}
.modal-body{padding:28px}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}
.detail-item label{font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px}
.detail-item p{font-size:14px;color:var(--text-dark)}
.kontak-list{background:#FDF6F0;border-radius:10px;padding:14px}
.kontak-item{display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid #F0EAE2}
.kontak-item:last-child{border-bottom:none}
.kontak-icon{width:36px;height:36px;border-radius:8px;background:var(--warm-brown);color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.kontak-info p{font-size:13.5px;font-weight:600;color:var(--text-dark)}
.kontak-info span{font-size:12px;color:var(--text-muted)}
.kontak-call{margin-left:auto;padding:6px 12px;background:#EAF4EB;color:#2D7A37;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none}
</style>

<!-- Modal Detail -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modalTitle">Detail Warga</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body" id="modalBody">Memuat...</div>
  </div>
</div>

<main class="main-content">
  <div class="page-header">
    <h2>Monitoring Warga Lansia</h2>
    <p>Pantau dan kelola data seluruh warga lanjut usia yang terdaftar</p>
  </div>

  <?php if (isset($_GET['msg']) && $_GET['msg']==='hapus'): ?>
  <div class="alert alert-success">✅ Data berhasil dihapus dari sistem.</div>
  <?php endif; ?>

  <div class="stats-mini">
    <a href="monitoring.php" class="sm-card all <?= !$filter_kondisi?'active':'' ?>">
      <div class="sm-icon">👥</div>
      <div><div class="sm-val"><?= $total ?></div><div class="sm-label">Total</div></div>
    </a>
    <a href="monitoring.php?kondisi=Sehat" class="sm-card sehat <?= $filter_kondisi==='Sehat'?'active':'' ?>">
      <div class="sm-icon">💚</div>
      <div><div class="sm-val"><?= $sehat ?></div><div class="sm-label">Sehat</div></div>
    </a>
    <a href="monitoring.php?kondisi=Perlu+Perhatian" class="sm-card perlu <?= $filter_kondisi==='Perlu Perhatian'?'active':'' ?>">
      <div class="sm-icon">⚠️</div>
      <div><div class="sm-val"><?= $perlu ?></div><div class="sm-label">Perlu Perhatian</div></div>
    </a>
    <a href="monitoring.php?kondisi=Kritis" class="sm-card kritis <?= $filter_kondisi==='Kritis'?'active':'' ?>">
      <div class="sm-icon">🔴</div>
      <div><div class="sm-val"><?= $kritis ?></div><div class="sm-label">Kritis</div></div>
    </a>
  </div>

  <div class="toolbar">
    <form method="GET" action="monitoring.php" class="search-box">
      <?php if ($filter_kondisi): ?><input type="hidden" name="kondisi" value="<?= htmlspecialchars($filter_kondisi) ?>"><?php endif; ?>
      <input type="text" name="search" placeholder="Cari nama, NIK, penyakit, atau alamat..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit">🔍</button>
    </form>
    <?php if (isAdmin()): ?><a href="input.php" class="btn-add">+ Tambah Data</a><?php endif; ?>
  </div>

  <div class="table-card">
    <div class="table-header">
      <h3>Daftar Warga Lansia</h3>
      <span class="count-badge"><?= count($data) ?> data</span>
    </div>
    <div class="table-wrap">
      <?php if (empty($data)): ?>
      <div class="empty-state">
        <p style="font-size:40px;margin-bottom:12px">📋</p>
        <p>Tidak ada data yang ditemukan.</p>
        <?php if($search||$filter_kondisi): ?><a href="monitoring.php" style="color:var(--warm-brown)">Reset filter</a><?php else: ?><a href="input.php" style="color:var(--warm-brown)">Tambah data baru</a><?php endif; ?>
      </div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>#</th><th>NIK</th><th>Nama Lengkap</th><th>Umur</th><th>JK</th>
            <th>Kondisi</th><th>Penyakit</th><th>Tgl Input</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($data as $i => $d):
          $cls = $d['kondisi']==='Sehat'?'sehat':($d['kondisi']==='Kritis'?'kritis':'perlu');
          $ico = $d['kondisi']==='Sehat'?'💚':($d['kondisi']==='Kritis'?'🔴':'⚠️');
        ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><span class="nik-code"><?= htmlspecialchars($d['nik']) ?></span></td>
          <td>
            <strong><?= htmlspecialchars($d['nama']) ?></strong><br>
            <small style="color:var(--text-muted)"><?= htmlspecialchars(substr($d['alamat'],0,30)) . (strlen($d['alamat'])>30?'...':'') ?></small>
          </td>
          <td><?= $d['umur'] ?> th</td>
          <td><span class="badge <?= $d['jk']==='Laki-laki'?'laki':'perempuan' ?>"><?= $d['jk']==='Laki-laki'?'♂':'♀' ?> <?= htmlspecialchars($d['jk']) ?></span></td>
          <td><span class="badge <?= $cls ?>"><?= $ico ?> <?= htmlspecialchars($d['kondisi']) ?></span></td>
          <td style="max-width:140px;font-size:12px"><?= htmlspecialchars($d['penyakit']?:'-') ?></td>
          <td style="font-size:12px;color:var(--text-muted)"><?= date('d/m/Y', strtotime($d['created_at'])) ?></td>
          <td>
            <div class="action-btns">
              <button class="btn-action btn-detail" onclick="showDetail(<?= $d['id'] ?>)">👁 Detail</button>
              <a href="darurat.php?lansia_id=<?= $d['id'] ?>" class="btn-action btn-darurat">🚨 Darurat</a>
              <?php if (isAdmin()): ?><a href="monitoring.php?hapus=<?= $d['id'] ?>" class="btn-action btn-del" onclick="return confirm('Hapus data <?= htmlspecialchars(addslashes($d['nama'])) ?>?')">🗑</a><?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</main>

<script>
function showDetail(id) {
  document.getElementById('modalOverlay').classList.add('open');
  document.getElementById('modalBody').innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-muted)">⏳ Memuat data...</div>';
  fetch('api_detail.php?id=' + id)
    .then(r => r.json())
    .then(d => {
      document.getElementById('modalTitle').textContent = '👴 ' + d.nama;
      let kondisiCls = d.kondisi === 'Sehat' ? 'sehat' : (d.kondisi === 'Kritis' ? 'kritis' : 'perlu');
      let ico = d.kondisi === 'Sehat' ? '💚' : (d.kondisi === 'Kritis' ? '🔴' : '⚠️');
      let kontak_html = '';
      if (d.kontak && d.kontak.length > 0) {
        d.kontak.forEach(k => {
          kontak_html += `<div class="kontak-item">
            <div class="kontak-icon">📞</div>
            <div class="kontak-info">
              <p>${k.nama} <small style="font-weight:normal;color:var(--text-muted)">(${k.hubungan})</small></p>
              <span>${k.no_hp}</span>
            </div>
            <a href="tel:${k.no_hp}" class="kontak-call">📲 Hubungi</a>
          </div>`;
        });
      } else {
        kontak_html = '<p style="color:var(--text-muted);font-size:13px">Belum ada kontak darurat terdaftar.</p>';
      }
      document.getElementById('modalBody').innerHTML = `
        <div class="detail-grid">
          <div class="detail-item"><label>NIK</label><p>${d.nik}</p></div>
          <div class="detail-item"><label>Kondisi</label><p><span class="badge ${kondisiCls}">${ico} ${d.kondisi}</span></p></div>
          <div class="detail-item"><label>Tanggal Lahir</label><p>${d.tgl_lahir} (${d.umur} tahun)</p></div>
          <div class="detail-item"><label>Jenis Kelamin</label><p>${d.jk}</p></div>
          <div class="detail-item"><label>No. HP</label><p>${d.no_hp || '-'}</p></div>
          <div class="detail-item"><label>Golongan Darah</label><p>${d.golongan_darah}</p></div>
          <div class="detail-item"><label>No. BPJS</label><p>${d.bpjs_number || '-'}</p></div>
          <div class="detail-item"><label>Alergi Obat</label><p style="color:#C0392B">${d.alergi_obat || 'Tidak Ada'}</p></div>
          <div class="detail-item" style="grid-column:span 2"><label>Alamat</label><p>${d.alamat}${d.rt_rw ? ', '+d.rt_rw : ''}${d.kelurahan ? ', '+d.kelurahan : ''}${d.kecamatan ? ', '+d.kecamatan : ''}</p></div>
          <div class="detail-item" style="grid-column:span 2"><label>Riwayat Penyakit</label><p>${d.penyakit || '-'}</p></div>
          ${d.catatan ? `<div class="detail-item" style="grid-column:span 2"><label>Catatan</label><p>${d.catatan}</p></div>` : ''}
        </div>
        <p style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px">📞 Kontak Darurat</p>
        <div class="kontak-list">${kontak_html}</div>
        <div style="margin-top:18px;display:flex;gap:10px">
          <a href="darurat.php?lansia_id=${d.id}" style="flex:1;padding:12px;background:linear-gradient(135deg,#E74C3C,#C0392B);color:#fff;border-radius:10px;text-align:center;text-decoration:none;font-weight:500;font-size:14px">🚨 Panggil Darurat</a>
          <a href="riwayat.php?lansia_id=${d.id}" style="flex:1;padding:12px;background:#EAF4EB;color:#2D7A37;border-radius:10px;text-align:center;text-decoration:none;font-weight:500;font-size:14px">❤️ Riwayat Kesehatan</a>
        </div>`;
    });
}
function closeModal() {
  document.getElementById('modalOverlay').classList.remove('open');
}
document.getElementById('modalOverlay').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</body>
</html>