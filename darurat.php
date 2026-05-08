<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
require_once 'config.php';

$pdo = getDB();
$success = "";
$error   = "";

// Handle update status
if (isset($_POST['update_status'])) {
    $pid    = (int)$_POST['darurat_id'];
    $status = $_POST['status'];
    $tindakan = trim($_POST['tindakan'] ?? '');
    $petugas  = trim($_POST['petugas'] ?? '');
    $now = date('Y-m-d H:i:s');

    $set = "status=?, tindakan=?, petugas=?";
    $params = [$status, $tindakan, $petugas];

    if ($status === 'Dalam Penanganan') { $set .= ", waktu_respon=?"; $params[] = $now; }
    if ($status === 'Selesai' || $status === 'Dibatalkan') { $set .= ", waktu_selesai=?"; $params[] = $now; }
    $params[] = $pid;

    $pdo->prepare("UPDATE panggilan_darurat SET $set WHERE id=?")->execute($params);
    $success = "Status panggilan darurat berhasil diperbarui!";
}

// Handle panggilan baru
if (isset($_POST['buat_darurat'])) {
    $lansia_id = (int)$_POST['lansia_id'];
    $jenis     = $_POST['jenis_darurat'];
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $lokasi    = trim($_POST['lokasi_kejadian'] ?? '');

    if ($lansia_id && $jenis) {
        $pdo->prepare("INSERT INTO panggilan_darurat (lansia_id, jenis_darurat, deskripsi, lokasi_kejadian, created_by) VALUES (?,?,?,?,?)")
            ->execute([$lansia_id,$jenis,$deskripsi,$lokasi,$_SESSION['admin_id']??null]);
        $success = "Panggilan darurat berhasil dibuat! Segera hubungi petugas dan kontak keluarga.";
    } else {
        $error = "Pilih warga dan jenis darurat terlebih dahulu!";
    }
}

// Ambil data
$lansia_id_filter = (int)($_GET['lansia_id'] ?? 0);
$status_filter    = $_GET['status'] ?? '';

$where = []; $params = [];
if ($status_filter) { $where[] = "p.status=?"; $params[] = $status_filter; }
$sql = "SELECT p.*, l.nama as lansia_nama, l.nik, l.alamat, l.no_hp, l.kondisi, l.golongan_darah, l.alergi_obat
        FROM panggilan_darurat p
        JOIN lansia l ON p.lansia_id = l.id"
        . ($where ? " WHERE ".implode(" AND ",$where) : "")
        . " ORDER BY FIELD(p.status,'Aktif','Dalam Penanganan','Selesai','Dibatalkan'), p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$panggilan = $stmt->fetchAll();

// Semua lansia untuk dropdown
$semua_lansia = $pdo->query("SELECT id, nama, nik, kondisi FROM lansia ORDER BY nama ASC")->fetchAll();

// Statistik
$aktif       = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status='Aktif'")->fetchColumn();
$penanganan  = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status='Dalam Penanganan'")->fetchColumn();
$selesai     = (int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat WHERE status='Selesai'")->fetchColumn();
$total_darurat=(int)$pdo->query("SELECT COUNT(*) FROM panggilan_darurat")->fetchColumn();

// Jika dari monitoring, prefill lansia
$prefill_lansia = null;
if ($lansia_id_filter) {
    $sl = $pdo->prepare("SELECT * FROM lansia WHERE id=?");
    $sl->execute([$lansia_id_filter]);
    $prefill_lansia = $sl->fetch();
}

$page_title  = 'Layanan Darurat';
$active_page = 'darurat';
include 'navbar.php';
?>
<style>
.page-header{margin-bottom:24px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.alert{padding:14px 18px;border-radius:10px;font-size:14px;margin-bottom:20px;display:flex;align-items:center;gap:10px}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.alert-error{background:#FFF0EE;border-left:4px solid var(--soft-orange);color:#B84040}
.two-col{display:grid;grid-template-columns:380px 1fr;gap:22px;align-items:start}
/* Form Darurat */
.darurat-form{background:#fff;border-radius:16px;border:2px solid #FFCCCC;overflow:hidden;box-shadow:0 4px 24px rgba(231,76,60,.12);position:sticky;top:90px}
.darurat-form-header{padding:20px 24px;background:linear-gradient(135deg,#E74C3C,#C0392B)}
.darurat-form-header h3{font-family:'Playfair Display',serif;font-size:18px;color:#fff;margin-bottom:4px}
.darurat-form-header p{font-size:13px;color:rgba(255,255,255,.75)}
.darurat-form-body{padding:22px 24px}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
.form-group label{font-size:12px;font-weight:600;color:var(--text-dark);text-transform:uppercase;letter-spacing:.4px}
.form-control{padding:10px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.form-control:focus{border-color:#E74C3C;background:#fff;box-shadow:0 0 0 3px rgba(231,76,60,.1)}
select.form-control{cursor:pointer}
textarea.form-control{resize:vertical;min-height:72px}
.btn-darurat-submit{width:100%;padding:14px;background:linear-gradient(135deg,#E74C3C,#C0392B);color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s;margin-top:4px}
.btn-darurat-submit:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(231,76,60,.35)}
.darurat-nomor{background:#FFF8F8;border-radius:10px;padding:12px;margin-bottom:14px}
.darurat-nomor p{font-size:11.5px;color:var(--text-muted);margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.5px}
.nomor-list{display:flex;flex-direction:column;gap:4px}
.nomor-item{display:flex;align-items:center;justify-content:space-between;font-size:13px}
.nomor-item span{color:var(--text-dark)}
.nomor-item a{color:#2D7A37;font-weight:600;text-decoration:none;font-size:13px}
/* Filter bar */
.filter-bar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.filter-btn{padding:8px 18px;border-radius:20px;border:1.5px solid #E8E0D8;background:#fff;font-family:'DM Sans',sans-serif;font-size:13px;cursor:pointer;text-decoration:none;color:var(--text-dark);transition:all .2s}
.filter-btn:hover{border-color:var(--warm-brown);color:var(--warm-brown)}
.filter-btn.aktif-btn.active{background:#FFEAEA;border-color:#E74C3C;color:#C0392B}
.filter-btn.penanganan-btn.active{background:#FDF6E3;border-color:var(--gold);color:#9A7020}
.filter-btn.selesai-btn.active{background:#EAF4EB;border-color:var(--sage);color:#2D7A37}
.filter-btn.all-btn.active{background:#FDF0E6;border-color:var(--warm-brown);color:var(--warm-brown)}
/* Kartu panggilan */
.panggilan-list{display:flex;flex-direction:column;gap:14px}
.panggilan-card{background:#fff;border-radius:14px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05);transition:box-shadow .2s}
.panggilan-card:hover{box-shadow:0 4px 20px rgba(0,0,0,.1)}
.panggilan-card.aktif{border-color:#FFCCCC;border-left:4px solid #E74C3C;animation:cardPulse 2s infinite}
.panggilan-card.penanganan{border-left:4px solid var(--gold)}
.panggilan-card.selesai{border-left:4px solid var(--sage);opacity:.85}
.panggilan-card.dibatalkan{border-left:4px solid #ccc;opacity:.7}
@keyframes cardPulse{0%,100%{box-shadow:0 2px 10px rgba(0,0,0,.05)}50%{box-shadow:0 2px 20px rgba(231,76,60,.2)}}
.pk-header{padding:14px 18px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #F8F2EC}
.pk-name{font-size:15px;font-weight:600;color:var(--text-dark)}
.pk-time{font-size:12px;color:var(--text-muted)}
.badge-status{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600}
.badge-aktif{background:#FFEAEA;color:#C0392B;animation:badgePulse 1.5s infinite}
.badge-penanganan{background:#FDF6E3;color:#9A7020}
.badge-selesai{background:#EAF4EB;color:#2D7A37}
.badge-dibatalkan{background:#F0EAE2;color:var(--text-muted)}
@keyframes badgePulse{0%,100%{opacity:1}50%{opacity:.6}}
.pk-body{padding:14px 18px;display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px}
.pk-field label{font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:2px;display:block}
.pk-field p{color:var(--text-dark)}
.pk-body-full{padding:0 18px 14px;font-size:13px;color:var(--text-muted)}
.pk-actions{padding:12px 18px;background:#FDFAF6;border-top:1px solid #F0EAE2;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.btn-sm{padding:7px 14px;border-radius:8px;font-size:12.5px;font-weight:500;cursor:pointer;border:none;transition:all .18s;font-family:'DM Sans',sans-serif}
.btn-tangani{background:var(--gold);color:#7A5010}
.btn-tangani:hover{background:#B8962C;color:#fff}
.btn-selesai{background:var(--sage);color:#1A5C20}
.btn-selesai:hover{background:#5A8060;color:#fff}
.btn-batal{background:#F0EAE2;color:var(--text-muted)}
.btn-batal:hover{background:#E8E0D8}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px}
.stat-mini{background:#fff;border-radius:10px;padding:14px 16px;border:1px solid #F0EAE2;text-align:center}
.stat-mini .sv{font-family:'Playfair Display',serif;font-size:24px}
.stat-mini .sl{font-size:12px;color:var(--text-muted)}
.empty-state{padding:48px;text-align:center;color:var(--text-muted)}
/* Modal Update Status */
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:500;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:16px;max-width:480px;width:100%;box-shadow:0 30px 60px rgba(0,0,0,.2)}
.modal-header{padding:20px 24px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));border-radius:16px 16px 0 0;display:flex;align-items:center;justify-content:space-between}
.modal-header h3{font-family:'Playfair Display',serif;color:#fff;font-size:17px}
.modal-close{background:rgba(255,255,255,.15);border:none;color:#fff;width:30px;height:30px;border-radius:7px;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center}
.modal-body{padding:24px}
.btn-update{width:100%;padding:13px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14.5px;font-weight:500;cursor:pointer}
@media(max-width:900px){.two-col{grid-template-columns:1fr}.darurat-form{position:static}.stats-row{grid-template-columns:repeat(2,1fr)}}
</style>

<!-- Modal Update Status -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3>Update Status Panggilan</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="darurat_id" id="modalDaruratId">
        <div class="form-group">
          <label>Status Baru</label>
          <select name="status" id="modalStatus" class="form-control">
            <option value="Dalam Penanganan">Dalam Penanganan</option>
            <option value="Selesai">Selesai</option>
            <option value="Dibatalkan">Dibatalkan</option>
          </select>
        </div>
        <div class="form-group">
          <label>Petugas yang Menangani</label>
          <input type="text" name="petugas" class="form-control" placeholder="Nama petugas" value="<?= htmlspecialchars($_SESSION['admin_nama']??$_SESSION['admin']) ?>">
        </div>
        <div class="form-group">
          <label>Tindakan yang Dilakukan</label>
          <textarea name="tindakan" class="form-control" placeholder="Deskripsi tindakan penanganan..."></textarea>
        </div>
        <button type="submit" class="btn-update">💾 Simpan Update</button>
      </form>
    </div>
  </div>
</div>

<main class="main-content">
  <div class="page-header">
    <h2>🚨 Layanan Darurat Kesehatan</h2>
    <p>Kelola dan pantau panggilan darurat warga lansia secara real-time</p>
  </div>

  <?php if ($success): ?>
  <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="two-col">
    <!-- FORM KIRI -->
    <div>
      <div class="darurat-form">
        <div class="darurat-form-header">
          <h3>🆘 Buat Panggilan Darurat</h3>
          <p>Isi form ini untuk melaporkan kondisi darurat warga</p>
        </div>
        <div class="darurat-form-body">
          <!-- Nomor Darurat -->
          <div class="darurat-nomor">
            <p>📞 Nomor Darurat Nasional</p>
            <div class="nomor-list">
              <div class="nomor-item"><span>🚑 Ambulans</span><a href="tel:118">118</a></div>
              <div class="nomor-item"><span>🚒 Damkar</span><a href="tel:113">113</a></div>
              <div class="nomor-item"><span>🚓 Polisi</span><a href="tel:110">110</a></div>
              <div class="nomor-item"><span>🏥 IGD RSUP Sardjito</span><a href="tel:02746006ib">(0274) 587333</a></div>
            </div>
          </div>

          <form method="POST">
            <input type="hidden" name="buat_darurat" value="1">
            <div class="form-group">
              <label>Warga Lansia *</label>
              <select name="lansia_id" class="form-control" required>
                <option value="">-- Pilih Warga --</option>
                <?php foreach ($semua_lansia as $l): ?>
                <option value="<?= $l['id'] ?>" <?= ($prefill_lansia && $prefill_lansia['id']==$l['id'])?'selected':'' ?>>
                  <?= htmlspecialchars($l['nama']) ?> (<?= $l['nik'] ?>)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Jenis Kedaruratan *</label>
              <select name="jenis_darurat" class="form-control" required>
                <option value="">-- Pilih Jenis --</option>
                <?php foreach(['Jatuh','Sesak Nafas','Nyeri Dada','Hilang Kesadaran','Stroke','Luka Parah','Lainnya'] as $j): ?>
                <option value="<?= $j ?>"><?= $j ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Lokasi Kejadian</label>
              <input type="text" name="lokasi_kejadian" class="form-control" placeholder="Alamat / tempat kejadian">
            </div>
            <div class="form-group">
              <label>Deskripsi Kondisi</label>
              <textarea name="deskripsi" class="form-control" placeholder="Jelaskan kondisi warga saat ini..."></textarea>
            </div>
            <button type="submit" class="btn-darurat-submit">🚨 Buat Panggilan Darurat</button>
          </form>
        </div>
      </div>
    </div>

    <!-- LIST KANAN -->
    <div>
      <!-- Stats -->
      <div class="stats-row">
        <div class="stat-mini">
          <div class="sv" style="color:#E74C3C"><?= $aktif ?></div>
          <div class="sl">🔴 Aktif</div>
        </div>
        <div class="stat-mini">
          <div class="sv" style="color:var(--gold)"><?= $penanganan ?></div>
          <div class="sl">⚠️ Penanganan</div>
        </div>
        <div class="stat-mini">
          <div class="sv" style="color:var(--sage)"><?= $selesai ?></div>
          <div class="sl">✅ Selesai</div>
        </div>
        <div class="stat-mini">
          <div class="sv"><?= $total_darurat ?></div>
          <div class="sl">📋 Total</div>
        </div>
      </div>

      <!-- Filter -->
      <div class="filter-bar">
        <a href="darurat.php" class="filter-btn all-btn <?= !$status_filter?'active':'' ?>">Semua</a>
        <a href="darurat.php?status=Aktif" class="filter-btn aktif-btn <?= $status_filter==='Aktif'?'active':'' ?>">🔴 Aktif (<?= $aktif ?>)</a>
        <a href="darurat.php?status=Dalam+Penanganan" class="filter-btn penanganan-btn <?= $status_filter==='Dalam Penanganan'?'active':'' ?>">⚠️ Penanganan</a>
        <a href="darurat.php?status=Selesai" class="filter-btn selesai-btn <?= $status_filter==='Selesai'?'active':'' ?>">✅ Selesai</a>
      </div>

      <!-- List Panggilan -->
      <div class="panggilan-list">
        <?php if (empty($panggilan)): ?>
        <div class="empty-state" style="background:#fff;border-radius:14px;border:1px solid #F0EAE2">
          <p style="font-size:40px;margin-bottom:12px">🕊️</p>
          <p>Tidak ada panggilan darurat<?= $status_filter ? ' dengan status '.$status_filter : '' ?>.</p>
        </div>
        <?php else: foreach ($panggilan as $p):
          $stcls = strtolower(str_replace(' ','',$p['status']));
          $stcls_map = ['aktif'=>'aktif','dalampenanganan'=>'penanganan','selesai'=>'selesai','dibatalkan'=>'dibatalkan'];
          $cardcls = $stcls_map[$stcls] ?? 'penanganan';
        ?>
        <div class="panggilan-card <?= $cardcls ?>">
          <div class="pk-header">
            <div>
              <div class="pk-name">👴 <?= htmlspecialchars($p['lansia_nama']) ?></div>
              <div class="pk-time"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></div>
            </div>
            <span class="badge-status badge-<?= $cardcls ?>">
              <?= $p['status']==='Aktif'?'🔴':($p['status']==='Selesai'?'✅':($p['status']==='Dibatalkan'?'❌':'⚠️')) ?> <?= htmlspecialchars($p['status']) ?>
            </span>
          </div>
          <div class="pk-body">
            <div class="pk-field">
              <label>Jenis Darurat</label>
              <p><strong><?= htmlspecialchars($p['jenis_darurat']) ?></strong></p>
            </div>
            <div class="pk-field">
              <label>No. HP Warga</label>
              <p><?= $p['no_hp'] ? '<a href="tel:'.$p['no_hp'].'" style="color:var(--sage);font-weight:600">'.htmlspecialchars($p['no_hp']).'</a>' : '-' ?></p>
            </div>
            <div class="pk-field">
              <label>Golongan Darah</label>
              <p><?= htmlspecialchars($p['golongan_darah']) ?></p>
            </div>
            <div class="pk-field">
              <label>Alergi Obat</label>
              <p style="color:#C0392B"><?= htmlspecialchars($p['alergi_obat']?:'Tidak Ada') ?></p>
            </div>
            <?php if ($p['lokasi_kejadian']): ?>
            <div class="pk-field" style="grid-column:span 2">
              <label>Lokasi</label>
              <p><?= htmlspecialchars($p['lokasi_kejadian']) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($p['petugas']): ?>
            <div class="pk-field">
              <label>Petugas</label>
              <p><?= htmlspecialchars($p['petugas']) ?></p>
            </div>
            <?php endif; ?>
          </div>
          <?php if ($p['deskripsi']): ?>
          <div class="pk-body-full">💬 <?= htmlspecialchars($p['deskripsi']) ?></div>
          <?php endif; ?>
          <?php if ($p['tindakan']): ?>
          <div class="pk-body-full">📋 Tindakan: <?= htmlspecialchars($p['tindakan']) ?></div>
          <?php endif; ?>
          <div class="pk-actions">
            <?php if ($p['status'] === 'Aktif'): ?>
            <button class="btn-sm btn-tangani" onclick="openModal(<?= $p['id'] ?>,'Dalam Penanganan')">⚡ Tangani</button>
            <?php endif; ?>
            <?php if (in_array($p['status'], ['Aktif','Dalam Penanganan'])): ?>
            <button class="btn-sm btn-selesai" onclick="openModal(<?= $p['id'] ?>,'Selesai')">✅ Tandai Selesai</button>
            <button class="btn-sm btn-batal" onclick="openModal(<?= $p['id'] ?>,'Dibatalkan')">❌ Batalkan</button>
            <?php endif; ?>
            <a href="kontak_darurat.php?lansia_id=<?= $p['lansia_id'] ?>" class="btn-sm" style="background:#EAF0FB;color:#2C52A0">📞 Kontak Keluarga</a>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</main>

<script>
function openModal(id, defaultStatus) {
  document.getElementById('modalDaruratId').value = id;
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