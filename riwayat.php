<?php
session_start();
require_once 'config.php';
cekLogin();
$pdo = getDB();
$success = ""; $error = "";

// Handle tambah riwayat
if (isset($_POST['tambah_riwayat'])) {
    if (!isAdmin()) { header('Location: riwayat.php'); exit; }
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
.two-col{display:flex;flex-direction:column;gap:22px}
/* Form card horizontal */
.form-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.form-card-header{padding:16px 24px;background:linear-gradient(135deg,var(--sage) 0%,#3A6E40 100%);display:flex;align-items:center;gap:12px}
.form-card-header h3{font-family:'Playfair Display',serif;font-size:17px;color:#fff}
.form-card-header p{font-size:12.5px;color:rgba(255,255,255,.75);margin-left:auto}
.form-body{padding:18px 24px}
/* Grid horizontal untuk form fields */
.form-inner{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px 16px;align-items:end}
.form-inner-full{display:grid;grid-template-columns:1fr;gap:12px;margin-top:12px}
.form-group{display:flex;flex-direction:column;gap:5px;margin-bottom:0}
.form-group label{font-size:11px;font-weight:700;color:var(--text-dark);text-transform:uppercase;letter-spacing:.5px}
.form-control{padding:9px 12px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none;width:100%}
.form-control:focus{border-color:var(--sage);background:#fff;box-shadow:0 0 0 3px rgba(122,158,126,.12)}
select.form-control{cursor:pointer}
textarea.form-control{resize:vertical;min-height:56px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn-submit{padding:10px 24px;background:linear-gradient(135deg,var(--sage),#3A6E40);color:#fff;border:none;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;font-weight:600;cursor:pointer;transition:all .2s;white-space:nowrap;width:100%}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(58,110,64,.3)}
/* Riwayat sebagai tabel */
.riwayat-table-wrap{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05)}
.rt-header{padding:14px 20px;border-bottom:1px solid #F0EAE2;display:flex;align-items:center;justify-content:space-between}
.rt-header h3{font-size:15px;font-weight:600;color:var(--text-dark)}
.scroll-hint{font-size:11.5px;color:var(--text-muted);display:flex;align-items:center;gap:5px}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
.table-scroll::-webkit-scrollbar{height:6px}
.table-scroll::-webkit-scrollbar-track{background:#F0EAE2;border-radius:3px}
.table-scroll::-webkit-scrollbar-thumb{background:var(--sage);border-radius:3px}
.riwayat-table{width:100%;border-collapse:collapse;min-width:900px}
.riwayat-table thead th{background:#FDFAF6;padding:10px 16px;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;text-align:left;border-bottom:1px solid #F0EAE2;white-space:nowrap}
.riwayat-table tbody td{padding:13px 16px;font-size:13.5px;color:var(--text-dark);border-bottom:1px solid #F8F2EC;vertical-align:middle}
.riwayat-table tbody tr:last-child td{border-bottom:none}
.riwayat-table tbody tr:hover td{background:#FDFAF6}
/* Nilai vital dengan warna */
.vital-val{font-size:15px;font-weight:700;color:var(--text-dark)}
.vital-val.ok{color:#2D7A37}
.vital-val.warn{color:#9A7020}
.vital-val.bad{color:#C0392B}
.vital-unit{font-size:11px;color:var(--text-muted);display:block}
/* nama & tanggal di tabel */
.td-nama strong{font-size:14px;color:var(--text-dark);display:block}
.td-nama small{font-size:11.5px;color:var(--text-muted)}
.td-catatan{max-width:200px;font-size:12px;color:var(--text-muted);line-height:1.4}
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge.sehat{background:#EAF4EB;color:#2D7A37}
.badge.perlu{background:#FDF6E3;color:#9A7020}
.badge.kritis{background:#FFEAEA;color:#C0392B}
.filter-bar{display:flex;gap:10px;margin-bottom:0;align-items:center;flex-wrap:wrap}
.filter-bar select{flex:1;max-width:320px;padding:8px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;outline:none;background:#fff;color:var(--text-dark)}
.empty-state{padding:48px;text-align:center;color:var(--text-muted)}
@media(max-width:700px){.form-inner{grid-template-columns:1fr 1fr}.riwayat-table{min-width:700px}}
@media(max-width:480px){.form-inner{grid-template-columns:1fr}}
</style>

<main class="main-content">
  <div class="page-header">
    <h2>❤️ Riwayat Kesehatan</h2>
    <p>Catat dan pantau data pemeriksaan kesehatan warga lansia secara berkala</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="two-col">
    <?php if (isAdmin()): ?><div class="form-card">
      <div class="form-card-header">
        <h3>📋 Catat Pemeriksaan</h3>
        <p>Input hasil pemeriksaan kesehatan</p>
      </div>
      <div class="form-body">
        <form method="POST">
          <input type="hidden" name="tambah_riwayat" value="1">
          <div class="form-inner">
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
            <div class="form-group">
              <label>Tekanan Darah</label>
              <input type="text" name="tekanan_darah" class="form-control" placeholder="120/80">
            </div>
            <div class="form-group">
              <label>Gula Darah (mg/dL)</label>
              <input type="text" name="gula_darah" class="form-control" placeholder="90">
            </div>
            <div class="form-group">
              <label>Berat Badan (kg)</label>
              <input type="number" name="berat_badan" class="form-control" placeholder="60" step="0.1">
            </div>
            <div class="form-group">
              <label>Tinggi Badan (cm)</label>
              <input type="number" name="tinggi_badan" class="form-control" placeholder="160" step="0.1">
            </div>
            <div class="form-group">
              <label>Keluhan</label>
              <input type="text" name="keluhan" class="form-control" placeholder="Keluhan warga">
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
              <input type="text" name="catatan" class="form-control" placeholder="Catatan lainnya...">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end">
              <button type="submit" class="btn-submit">💾 Simpan</button>
            </div>
          </div>
        </form>
      </div>
    </div><?php endif; ?>

  <!-- Tabel Riwayat Kesehatan (full width) -->
  <div class="riwayat-table-wrap">
    <div class="rt-header">
      <h3>📋 Daftar Riwayat Kesehatan</h3>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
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
        <span class="scroll-hint">← geser untuk semua kolom →</span>
      </div>
    </div>

    <div class="table-scroll">
      <?php if (empty($riwayat_list)): ?>
      <div class="empty-state">
        <p style="font-size:36px;margin-bottom:12px">📊</p>
        <p>Belum ada riwayat kesehatan yang tercatat.</p>
      </div>
      <?php else: ?>
      <table class="riwayat-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Nama Warga</th>
            <th>Tanggal</th>
            <th>Tekanan Darah</th>
            <th>Gula Darah</th>
            <th>Berat Badan</th>
            <th>Tinggi Badan</th>
            <th>Keluhan</th>
            <th>Obat Diberikan</th>
            <th>Kondisi</th>
            <th>Petugas</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($riwayat_list as $i => $r):
          $kcls = $r['lansia_kondisi']==='Sehat'?'sehat':($r['lansia_kondisi']==='Kritis'?'kritis':'perlu');
          $kico = $r['lansia_kondisi']==='Sehat'?'💚':($r['lansia_kondisi']==='Kritis'?'🔴':'⚠️');
          // Klasifikasi tekanan darah
          $td_class = 'vital-val';
          if ($r['tekanan_darah']) {
            $parts = explode('/', $r['tekanan_darah']);
            if (count($parts) == 2) {
              $sys = (int)$parts[0];
              if ($sys >= 140) $td_class = 'vital-val bad';
              elseif ($sys >= 120) $td_class = 'vital-val warn';
              else $td_class = 'vital-val ok';
            }
          }
          // Klasifikasi gula darah
          $gd_class = 'vital-val';
          if ($r['gula_darah']) {
            $gd = (int)$r['gula_darah'];
            if ($gd > 200) $gd_class = 'vital-val bad';
            elseif ($gd > 125) $gd_class = 'vital-val warn';
            else $gd_class = 'vital-val ok';
          }
        ?>
        <tr>
          <td style="color:var(--text-muted);font-size:12px"><?= $i+1 ?></td>
          <td class="td-nama">
            <strong><?= htmlspecialchars($r['lansia_nama']) ?></strong>
            <small><?= date('d M Y', strtotime($r['tanggal'])) ?></small>
          </td>
          <td style="font-size:12.5px;white-space:nowrap"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
          <td>
            <span class="<?= $td_class ?>"><?= htmlspecialchars($r['tekanan_darah']?:'-') ?></span>
            <?php if($r['tekanan_darah']): ?><span class="vital-unit">mmHg</span><?php endif; ?>
          </td>
          <td>
            <span class="<?= $gd_class ?>"><?= htmlspecialchars($r['gula_darah']?:'-') ?></span>
            <?php if($r['gula_darah']): ?><span class="vital-unit">mg/dL</span><?php endif; ?>
          </td>
          <td>
            <span class="vital-val"><?= $r['berat_badan'] ? number_format($r['berat_badan'],1) : '-' ?></span>
            <?php if($r['berat_badan']): ?><span class="vital-unit">kg</span><?php endif; ?>
          </td>
          <td>
            <span class="vital-val"><?= $r['tinggi_badan'] ? number_format($r['tinggi_badan'],1) : '-' ?></span>
            <?php if($r['tinggi_badan']): ?><span class="vital-unit">cm</span><?php endif; ?>
          </td>
          <td class="td-catatan"><?= htmlspecialchars($r['keluhan']?:'-') ?></td>
          <td class="td-catatan"><?= htmlspecialchars($r['obat_diberikan']?:'-') ?></td>
          <td><span class="badge <?= $kcls ?>"><?= $kico ?> <?= htmlspecialchars($r['lansia_kondisi']) ?></span></td>
          <td style="font-size:12.5px"><?= htmlspecialchars($r['petugas']?:'-') ?></td>
          <td class="td-catatan"><?= htmlspecialchars($r['catatan']?:'-') ?></td>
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