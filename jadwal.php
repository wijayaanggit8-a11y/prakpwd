<?php
session_start();
require_once 'config.php';
cekLogin();
$pdo = getDB();
$success = ""; $error = "";

// Handle update status jadwal
if (isset($_POST['update_jadwal'])) {
    if (!isAdmin()) { header('Location: jadwal.php'); exit; }
    $jid    = (int)$_POST['jadwal_id'];
    $status = $_POST['status'];
    $catatan= trim($_POST['catatan'] ?? '');
    $pdo->prepare("UPDATE jadwal_kunjungan SET status=?, catatan=? WHERE id=?")->execute([$status,$catatan,$jid]);
    $success = "Status jadwal berhasil diperbarui!";
}

// Handle tambah jadwal
if (isset($_POST['tambah_jadwal'])) {
    if (!isAdmin()) { header('Location: jadwal.php'); exit; }
    $lansia_id  = (int)$_POST['lansia_id'];
    $tanggal    = $_POST['tanggal_kunjungan'];
    $jam        = $_POST['jam_kunjungan'] ?: null;
    $jenis      = $_POST['jenis_kunjungan'];
    $petugas    = trim($_POST['petugas'] ?? '');
    $catatan    = trim($_POST['catatan'] ?? '');
    if ($lansia_id && $tanggal && $jenis) {
        $pdo->prepare("INSERT INTO jadwal_kunjungan (lansia_id,tanggal_kunjungan,jam_kunjungan,jenis_kunjungan,petugas,catatan)
            VALUES (?,?,?,?,?,?)")
            ->execute([$lansia_id,$tanggal,$jam,$jenis,$petugas,$catatan]);
        $success = "Jadwal kunjungan berhasil ditambahkan!";
    } else {
        $error = "Pilih warga, tanggal, dan jenis kunjungan!";
    }
}

// Handle hapus
if (isset($_GET['hapus'])) {
    if (!isAdmin()) { header('Location: jadwal.php'); exit; }
    $pdo->prepare("DELETE FROM jadwal_kunjungan WHERE id=?")->execute([(int)$_GET['hapus']]);
    header("Location: jadwal.php?msg=hapus"); exit;
}

$filter_status = $_GET['status'] ?? '';
$where = []; $params = [];
if ($filter_status) { $where[] = "j.status=?"; $params[] = $filter_status; }

$sql = "SELECT j.*, l.nama as lansia_nama, l.kondisi, l.no_hp as lansia_hp
        FROM jadwal_kunjungan j JOIN lansia l ON j.lansia_id = l.id"
       . ($where ? " WHERE ".implode(" AND ",$where) : "")
       . " ORDER BY j.tanggal_kunjungan ASC, j.jam_kunjungan ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jadwal_list = $stmt->fetchAll();

$semua_lansia = $pdo->query("SELECT id,nama,nik FROM lansia ORDER BY nama")->fetchAll();

// Stats
$terjadwal   = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE status='Terjadwal'")->fetchColumn();
$hari_ini    = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE tanggal_kunjungan=CURDATE() AND status='Terjadwal'")->fetchColumn();
$selesai_j   = (int)$pdo->query("SELECT COUNT(*) FROM jadwal_kunjungan WHERE status='Selesai'")->fetchColumn();

$page_title  = 'Jadwal Kunjungan';
$active_page = 'jadwal';
include 'navbar.php';
?>
<style>
.page-header{margin-bottom:24px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.alert{padding:12px 18px;border-radius:10px;font-size:13.5px;margin-bottom:18px;display:flex;align-items:center;gap:10px}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.alert-error{background:#FFF0EE;border-left:4px solid var(--soft-orange);color:#B84040}
.two-col{display:flex;flex-direction:column;gap:22px}
.form-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.form-card-header{padding:18px 22px;background:linear-gradient(135deg,#5B8DD9,#2C52A0)}
.form-card-header h3{font-family:'Playfair Display',serif;font-size:17px;color:#fff}
.form-card-header p{font-size:12.5px;color:rgba(255,255,255,.75);margin-top:2px}
.form-body{padding:18px 22px}.form-inner{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px 18px;align-items:end}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:13px}
.form-group label{font-size:12px;font-weight:600;color:var(--text-dark);text-transform:uppercase;letter-spacing:.4px}
.form-control{padding:10px 13px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.form-control:focus{border-color:#5B8DD9;background:#fff;box-shadow:0 0 0 3px rgba(91,141,217,.1)}
select.form-control{cursor:pointer}
textarea.form-control{resize:vertical;min-height:64px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,#5B8DD9,#2C52A0);color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(44,82,160,.3)}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
.stat-mini{background:#fff;border-radius:10px;padding:14px 16px;border:1px solid #F0EAE2;text-align:center}
.stat-mini .sv{font-family:'Playfair Display',serif;font-size:24px}
.stat-mini .sl{font-size:12px;color:var(--text-muted)}
.filter-bar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.filter-btn{padding:8px 16px;border-radius:20px;border:1.5px solid #E8E0D8;background:#fff;font-family:'DM Sans',sans-serif;font-size:12.5px;cursor:pointer;text-decoration:none;color:var(--text-dark);transition:all .2s}
.filter-btn:hover,.filter-btn.active{border-color:#5B8DD9;color:#2C52A0;background:#EAF0FB}
.jadwal-table{background:#fff;border-radius:14px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04);width:100%}
.jt-header{padding:14px 18px;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.jt-header h3{font-size:15px;font-weight:600}
.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}.table-wrap::-webkit-scrollbar{height:6px}.table-wrap::-webkit-scrollbar-track{background:#F0EAE2;border-radius:3px}.table-wrap::-webkit-scrollbar-thumb{background:var(--warm-brown);border-radius:3px}
table{width:100%;border-collapse:collapse;min-width:850px}
thead th{background:#FDFAF6;padding:10px 14px;font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:1px solid #F0EAE2}
tbody td{padding:11px 14px;font-size:13px;color:var(--text-dark);border-bottom:1px solid #F8F2EC;vertical-align:middle}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:#FDFAF6}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.terjadwal{background:#EAF0FB;color:#2C52A0}
.badge.selesai{background:#EAF4EB;color:#2D7A37}
.badge.dibatalkan{background:#F0EAE2;color:var(--text-muted)}
.badge.tidak-hadir{background:#FFEAEA;color:#C0392B}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.hari-ini-row td{background:#EAF0FB!important}
.action-btns{display:flex;gap:6px}
.btn-sm{padding:5px 11px;border-radius:7px;font-size:11.5px;font-weight:500;cursor:pointer;border:none;transition:all .18s;font-family:'DM Sans',sans-serif;text-decoration:none;display:inline-flex;align-items:center;gap:3px}
.btn-selesai{background:#EAF4EB;color:#2D7A37}
.btn-selesai:hover{background:#C8E8CA}
.btn-batal{background:#F0EAE2;color:var(--text-muted)}
.btn-batal:hover{background:#FFEAEA;color:#C0392B}
.btn-hapus{background:#F0EAE2;color:var(--text-muted)}
.btn-hapus:hover{background:#FFEAEA;color:#C0392B}
.empty-state{padding:40px;text-align:center;color:var(--text-muted)}
/* Scroll hint arrow */
.scroll-hint{text-align:right;font-size:11.5px;color:var(--text-muted);padding:6px 14px 0;display:flex;align-items:center;justify-content:flex-end;gap:5px}
/* Kolom nama tidak terlalu sempit */
table td:first-child,table th:first-child{min-width:140px}
table td:nth-child(2),table th:nth-child(2){min-width:130px;white-space:nowrap}
table td:nth-child(3),table th:nth-child(3){min-width:90px}
table td:nth-child(4),table th:nth-child(4){min-width:110px}
table td:nth-child(5),table th:nth-child(5){min-width:110px}
table td:nth-child(6),table th:nth-child(6){min-width:110px}
table td:last-child,table th:last-child{min-width:120px}
/* Btn submit full pada form-inner */
.btn-submit{width:100%;padding:11px;background:linear-gradient(135deg,#5B8DD9,#2C52A0);color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:13.5px;font-weight:500;cursor:pointer;transition:all .2s}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(44,82,160,.3)}
/* Modal */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:500;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:16px;max-width:400px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,.2)}
.modal-header{padding:18px 22px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));border-radius:16px 16px 0 0;display:flex;align-items:center;justify-content:space-between}
.modal-header h3{font-family:'Playfair Display',serif;color:#fff;font-size:16px}
.modal-close{background:rgba(255,255,255,.15);border:none;color:#fff;width:28px;height:28px;border-radius:7px;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center}
.modal-body{padding:22px}
.btn-update{width:100%;padding:12px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer}
@media(max-width:700px){.stats-row{grid-template-columns:1fr 1fr}.form-inner{grid-template-columns:1fr}}
</style>

<!-- Modal Update -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3>Update Status Jadwal</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="update_jadwal" value="1">
        <input type="hidden" name="jadwal_id" id="modalJadwalId">
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="modalStatus" class="form-control">
            <option value="Selesai">✅ Selesai</option>
            <option value="Tidak Hadir">❌ Tidak Hadir</option>
            <option value="Dibatalkan">🚫 Dibatalkan</option>
          </select>
        </div>
        <div class="form-group">
          <label>Catatan</label>
          <textarea name="catatan" class="form-control" placeholder="Keterangan tambahan..."></textarea>
        </div>
        <button type="submit" class="btn-update">💾 Simpan</button>
      </form>
    </div>
  </div>
</div>

<main class="main-content">
  <div class="page-header">
    <h2>📅 Jadwal Kunjungan</h2>
    <p>Rencanakan dan pantau jadwal kunjungan petugas ke warga lansia</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if (isset($_GET['msg'])&&$_GET['msg']==='hapus'): ?><div class="alert alert-success">✅ Jadwal berhasil dihapus.</div><?php endif; ?>

  <div class="two-col">
    <?php if (isAdmin()): ?><div class="form-card">
      <div class="form-card-header">
        <h3>➕ Buat Jadwal Kunjungan</h3>
        <p>Jadwalkan kunjungan petugas ke warga</p>
      </div>
      <div class="form-body">
        <form method="POST">
          <input type="hidden" name="tambah_jadwal" value="1">
          <div class="form-inner">
            <div class="form-group">
              <label>Warga Lansia *</label>
              <select name="lansia_id" class="form-control" required>
                <option value="">-- Pilih Warga --</option>
                <?php foreach ($semua_lansia as $l): ?>
                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Tanggal *</label>
              <input type="date" name="tanggal_kunjungan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label>Jam</label>
              <input type="time" name="jam_kunjungan" class="form-control">
            </div>
            <div class="form-group">
              <label>Jenis Kunjungan *</label>
              <select name="jenis_kunjungan" class="form-control" required>
                <option value="Rutin">🔄 Rutin</option>
                <option value="Kontrol">🏥 Kontrol</option>
                <option value="Darurat">🚨 Darurat</option>
                <option value="Vaksinasi">💉 Vaksinasi</option>
              </select>
            </div>
            <div class="form-group">
              <label>Petugas</label>
              <input type="text" name="petugas" class="form-control" placeholder="Nama petugas" value="<?= htmlspecialchars($_SESSION['admin_nama']??$_SESSION['admin']) ?>">
            </div>
            <div class="form-group">
              <label>Catatan</label>
              <input type="text" name="catatan" class="form-control" placeholder="Keterangan tambahan...">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end">
              <button type="submit" class="btn-submit" style="white-space:nowrap">📅 Simpan Jadwal</button>
            </div>
          </div>
        </form>
      </div>
    </div><?php endif; ?>

    <div class="stats-row">
        <div class="stat-mini">
          <div class="sv" style="color:#5B8DD9"><?= $hari_ini ?></div>
          <div class="sl">📅 Hari Ini</div>
        </div>
        <div class="stat-mini">
          <div class="sv" style="color:var(--warm-brown)"><?= $terjadwal ?></div>
          <div class="sl">🗓️ Terjadwal</div>
        </div>
        <div class="stat-mini">
          <div class="sv" style="color:var(--sage)"><?= $selesai_j ?></div>
          <div class="sl">✅ Selesai</div>
        </div>
      </div>

      <div class="filter-bar">
        <a href="jadwal.php" class="filter-btn <?= !$filter_status?'active':'' ?>">Semua</a>
        <a href="jadwal.php?status=Terjadwal" class="filter-btn <?= $filter_status==='Terjadwal'?'active':'' ?>">📋 Terjadwal</a>
        <a href="jadwal.php?status=Selesai" class="filter-btn <?= $filter_status==='Selesai'?'active':'' ?>">✅ Selesai</a>
        <a href="jadwal.php?status=Tidak+Hadir" class="filter-btn <?= $filter_status==='Tidak Hadir'?'active':'' ?>">❌ Tidak Hadir</a>
      </div>

      <div class="jadwal-table">
        <div class="jt-header">
          <h3>Daftar Jadwal Kunjungan</h3>
          <span style="font-size:12px;color:var(--text-muted)"><?= count($jadwal_list) ?> jadwal</span>
        </div>
        <div class="scroll-hint">← geser untuk lihat semua kolom →</div>
        <div class="table-wrap">
          <?php if (empty($jadwal_list)): ?>
          <div class="empty-state">
            <p style="font-size:36px;margin-bottom:12px">📅</p>
            <p>Tidak ada jadwal kunjungan.</p>
          </div>
          <?php else: ?>
          <table>
            <thead>
              <tr><th>Warga</th><th>Tanggal & Jam</th><th>Jenis</th><th>Petugas</th><th>Kondisi</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($jadwal_list as $j):
              $isHariIni = ($j['tanggal_kunjungan'] === date('Y-m-d') && $j['status']==='Terjadwal');
              $stcls_map = ['Terjadwal'=>'terjadwal','Selesai'=>'selesai','Dibatalkan'=>'dibatalkan','Tidak Hadir'=>'tidak-hadir'];
              $stcls = $stcls_map[$j['status']] ?? 'terjadwal';
              $kcls  = $j['kondisi']==='Sehat'?'sehat':($j['kondisi']==='Kritis'?'kritis':'perlu');
            ?>
            <tr <?= $isHariIni ? 'class="hari-ini-row"' : '' ?>>
              <td><strong><?= htmlspecialchars($j['lansia_nama']) ?></strong><?= $isHariIni ? ' <span style="font-size:10px;background:#5B8DD9;color:#fff;padding:1px 6px;border-radius:4px">Hari Ini</span>' : '' ?></td>
              <td><?= date('d M Y', strtotime($j['tanggal_kunjungan'])) ?><?= $j['jam_kunjungan'] ? '<br><small>'.date('H:i',strtotime($j['jam_kunjungan'])).'</small>' : '' ?></td>
              <td><?= htmlspecialchars($j['jenis_kunjungan']) ?></td>
              <td style="font-size:12.5px"><?= htmlspecialchars($j['petugas']?:'-') ?></td>
              <td><span class="badge <?= $kcls ?>"><?= htmlspecialchars($j['kondisi']) ?></span></td>
              <td><span class="badge <?= $stcls ?>"><?= htmlspecialchars($j['status']) ?></span></td>
              <td>
                <div class="action-btns">
                  <?php if ($j['status']==='Terjadwal'): ?>
                  <button class="btn-sm btn-selesai" onclick="openModal(<?= $j['id'] ?>,'Selesai')">✅</button>
                  <button class="btn-sm btn-batal" onclick="openModal(<?= $j['id'] ?>,'Tidak Hadir')">❌</button>
                  <?php endif; ?>
                  <a href="jadwal.php?hapus=<?= $j['id'] ?>" class="btn-sm btn-hapus" onclick="return confirm('Hapus jadwal ini?')">🗑</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
  </div>
</main>

<script>
function openModal(id, defaultStatus) {
  document.getElementById('modalJadwalId').value = id;
  document.getElementById('modalStatus').value = defaultStatus;
  document.getElementById('modalOverlay').classList.add('open');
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