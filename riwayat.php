<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
require_once 'config.php';

$pdo = getDB();
$success = ""; $error = "";

// Handle tambah riwayat
if (isset($_POST['tambah_riwayat'])) {
    $lansia_id    = (int)$_POST['lansia_id'];
    $tanggal      = $_POST['tanggal'];
    $tekanan_darah= trim($_POST['tekanan_darah'] ?? '');
    $berat_badan  = $_POST['berat_badan'] ?? null;
    $tinggi_badan = $_POST['tinggi_badan'] ?? null;
    $gula_darah   = trim($_POST['gula_darah'] ?? '');
    $keluhan      = trim($_POST['keluhan'] ?? '');
    $obat         = trim($_POST['obat_diberikan'] ?? '');
    $petugas      = trim($_POST['petugas'] ?? '');
    $catatan      = trim($_POST['catatan'] ?? '');
    if ($lansia_id && $tanggal) {
        $pdo->prepare("INSERT INTO riwayat_kesehatan (lansia_id,tanggal,tekanan_darah,berat_badan,tinggi_badan,gula_darah,keluhan,obat_diberikan,petugas,catatan)
            VALUES (?,?,?,?,?,?,?,?,?,?)")
            ->execute([$lansia_id,$tanggal,$tekanan_darah,$berat_badan?:null,$tinggi_badan?:null,$gula_darah,$keluhan,$obat,$petugas,$catatan]);

        // Update kondisi lansia jika ada
        if (!empty($_POST['update_kondisi'])) {
            $pdo->prepare("UPDATE lansia SET kondisi=? WHERE id=?")->execute([$_POST['update_kondisi'],$lansia_id]);
        }
        $success = "Riwayat kesehatan berhasil disimpan!";
    } else {
        $error = "Pilih warga dan tanggal pemeriksaan!";
    }
}

$lansia_id_filter = (int)($_GET['lansia_id'] ?? 0);
$semua_lansia = $pdo->query("SELECT id,nama,nik,kondisi FROM lansia ORDER BY nama")->fetchAll();

// Ambil riwayat
$sql = "SELECT r.*, l.nama as lansia_nama, l.kondisi as lansia_kondisi
        FROM riwayat_kesehatan r JOIN lansia l ON r.lansia_id = l.id"
       . ($lansia_id_filter ? " WHERE r.lansia_id=$lansia_id_filter" : "")
       . " ORDER BY r.tanggal DESC, r.created_at DESC";
$riwayat_list = $pdo->query($sql)->fetchAll();

// Prefill
$prefill = null;
if ($lansia_id_filter) {
    $s = $pdo->prepare("SELECT * FROM lansia WHERE id=?");
    $s->execute([$lansia_id_filter]);
    $prefill = $s->fetch();
}

$page_title  = 'Riwayat Kesehatan';
$active_page = 'riwayat';
include 'navbar.php';
?>
<style>
.page-header{margin-bottom:24px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.alert{padding:12px 18px;border-radius:10px;font-size:13.5px;margin-bottom:18px;display:flex;align-items:center;gap:10px}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.alert-error{background:#FFF0EE;border-left:4px solid var(--soft-orange);color:#B84040}
.two-col{display:grid;grid-template-columns:340px 1fr;gap:22px;align-items:start}
.form-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05);position:sticky;top:90px}
.form-card-header{padding:18px 22px;background:linear-gradient(135deg,var(--sage) 0%,#3A6E40 100%)}
.form-card-header h3{font-family:'Playfair Display',serif;font-size:17px;color:#fff}
.form-card-header p{font-size:12.5px;color:rgba(255,255,255,.75);margin-top:2px}
.form-body{padding:20px 22px}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:13px}
.form-group label{font-size:12px;font-weight:600;color:var(--text-dark);text-transform:uppercase;letter-spacing:.4px}
.form-control{padding:10px 13px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.form-control:focus{border-color:var(--sage);background:#fff;box-shadow:0 0 0 3px rgba(122,158,126,.12)}
select.form-control{cursor:pointer}
textarea.form-control{resize:vertical;min-height:64px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,var(--sage),#3A6E40);color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(58,110,64,.3)}
/* Riwayat cards */
.riwayat-list{display:flex;flex-direction:column;gap:12px}
.riwayat-card{background:#fff;border-radius:14px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 1px 8px rgba(0,0,0,.04)}
.rk-header{padding:12px 18px;background:#FDFAF6;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.rk-name{font-size:14.5px;font-weight:600;color:var(--text-dark)}
.rk-date{font-size:12px;color:var(--text-muted)}
.rk-body{padding:14px 18px;display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.rk-field label{font-size:10.5px;text-transform:uppercase;letter-spacing:.4px;color:var(--text-muted);margin-bottom:3px;display:block;font-weight:600}
.rk-field p{font-size:14px;font-weight:600;color:var(--text-dark)}
.rk-field p.normal{color:#2D7A37}
.rk-field p.warning{color:#9A7020}
.rk-field p.danger{color:#C0392B}
.rk-notes{padding:0 18px 14px;font-size:13px;color:var(--text-muted)}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.filter-bar{display:flex;gap:10px;margin-bottom:16px;align-items:center;flex-wrap:wrap}
.filter-bar select{flex:1;padding:8px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;outline:none;background:#fff;color:var(--text-dark)}
.empty-state{padding:48px;text-align:center;color:var(--text-muted);background:#fff;border-radius:14px;border:1px solid #F0EAE2}
@media(max-width:900px){.two-col{grid-template-columns:1fr}.form-card{position:static}.rk-body{grid-template-columns:1fr 1fr}}
</style>

<main class="main-content">
  <div class="page-header">
    <h2>❤️ Riwayat Kesehatan</h2>
    <p>Catat dan pantau data pemeriksaan kesehatan warga lansia secara berkala</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="two-col">
    <div class="form-card">
      <div class="form-card-header">
        <h3>📋 Catat Pemeriksaan</h3>
        <p>Input hasil pemeriksaan kesehatan</p>
      </div>
      <div class="form-body">
        <form method="POST">
          <input type="hidden" name="tambah_riwayat" value="1">
          <div class="form-group">
            <label>Warga Lansia *</label>
            <select name="lansia_id" class="form-control" required>
              <option value="">-- Pilih Warga --</option>
              <?php foreach ($semua_lansia as $l): ?>
              <option value="<?= $l['id'] ?>" <?= ($prefill&&$prefill['id']==$l['id'])?'selected':'' ?>><?= htmlspecialchars($l['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Tanggal Pemeriksaan *</label>
            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Tekanan Darah</label>
              <input type="text" name="tekanan_darah" class="form-control" placeholder="120/80">
            </div>
            <div class="form-group">
              <label>Gula Darah (mg/dL)</label>
              <input type="text" name="gula_darah" class="form-control" placeholder="90">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Berat Badan (kg)</label>
              <input type="number" name="berat_badan" class="form-control" placeholder="60" step="0.1">
            </div>
            <div class="form-group">
              <label>Tinggi Badan (cm)</label>
              <input type="number" name="tinggi_badan" class="form-control" placeholder="160" step="0.1">
            </div>
          </div>
          <div class="form-group">
            <label>Keluhan</label>
            <input type="text" name="keluhan" class="form-control" placeholder="Keluhan warga saat ini">
          </div>
          <div class="form-group">
            <label>Obat yang Diberikan</label>
            <input type="text" name="obat_diberikan" class="form-control" placeholder="Nama obat / dosis">
          </div>
          <div class="form-group">
            <label>Update Kondisi</label>
            <select name="update_kondisi" class="form-control">
              <option value="">-- Tidak Diubah --</option>
              <option value="Sehat">💚 Sehat</option>
              <option value="Perlu Perhatian">⚠️ Perlu Perhatian</option>
              <option value="Kritis">🔴 Kritis</option>
            </select>
          </div>
          <div class="form-group">
            <label>Petugas</label>
            <input type="text" name="petugas" class="form-control" placeholder="Nama petugas" value="<?= htmlspecialchars($_SESSION['admin_nama']??$_SESSION['admin']) ?>">
          </div>
          <div class="form-group">
            <label>Catatan Tambahan</label>
            <textarea name="catatan" class="form-control" placeholder="Catatan lainnya..."></textarea>
          </div>
          <button type="submit" class="btn-submit">💾 Simpan Riwayat</button>
        </form>
      </div>
    </div>

    <div>
      <div class="filter-bar">
        <span style="font-size:13px;color:var(--text-muted);font-weight:500">Filter:</span>
        <select onchange="location='riwayat.php?lansia_id='+this.value">
          <option value="0">-- Semua Warga --</option>
          <?php foreach ($semua_lansia as $l): ?>
          <option value="<?= $l['id'] ?>" <?= $lansia_id_filter==$l['id']?'selected':'' ?>><?= htmlspecialchars($l['nama']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($lansia_id_filter): ?><a href="riwayat.php" style="font-size:12px;color:var(--text-muted);text-decoration:none">✕ Reset</a><?php endif; ?>
      </div>

      <?php if (empty($riwayat_list)): ?>
      <div class="empty-state">
        <p style="font-size:36px;margin-bottom:12px">📊</p>
        <p>Belum ada riwayat kesehatan yang tercatat.</p>
      </div>
      <?php else: foreach ($riwayat_list as $r):
        $kcls = $r['lansia_kondisi']==='Sehat'?'sehat':($r['lansia_kondisi']==='Kritis'?'kritis':'perlu');
      ?>
      <div class="riwayat-card" style="margin-bottom:12px">
        <div class="rk-header">
          <div>
            <div class="rk-name">👴 <?= htmlspecialchars($r['lansia_nama']) ?></div>
            <div class="rk-date">📅 <?= date('d F Y', strtotime($r['tanggal'])) ?><?= $r['petugas'] ? ' — Petugas: '.$r['petugas'] : '' ?></div>
          </div>
          <span class="badge <?= $kcls ?>"><?= htmlspecialchars($r['lansia_kondisi']) ?></span>
        </div>
        <div class="rk-body">
          <div class="rk-field">
            <label>Tekanan Darah</label>
            <p class="<?= $r['tekanan_darah']?'':'normal' ?>"><?= htmlspecialchars($r['tekanan_darah']?:'-') ?></p>
          </div>
          <div class="rk-field">
            <label>Gula Darah</label>
            <p><?= htmlspecialchars($r['gula_darah']?:'-') ?></p>
          </div>
          <div class="rk-field">
            <label>Berat Badan</label>
            <p><?= $r['berat_badan'] ? $r['berat_badan'].' kg' : '-' ?></p>
          </div>
          <div class="rk-field">
            <label>Tinggi Badan</label>
            <p><?= $r['tinggi_badan'] ? $r['tinggi_badan'].' cm' : '-' ?></p>
          </div>
        </div>
        <?php if ($r['keluhan'] || $r['obat_diberikan'] || $r['catatan']): ?>
        <div class="rk-notes">
          <?= $r['keluhan'] ? '💬 <strong>Keluhan:</strong> '.htmlspecialchars($r['keluhan']).'<br>' : '' ?>
          <?= $r['obat_diberikan'] ? '💊 <strong>Obat:</strong> '.htmlspecialchars($r['obat_diberikan']).'<br>' : '' ?>
          <?= $r['catatan'] ? '📝 '.htmlspecialchars($r['catatan']) : '' ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</main>
</body>
</html>
