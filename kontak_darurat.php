<?php
session_start();
require_once 'config.php';
cekLogin();
$pdo = getDB();
$success = ""; $error = "";

// Handle hapus kontak
if (isset($_GET['hapus_kontak'])) {
    if (!isAdmin()) { header('Location: kontak_darurat.php'); exit; }
    $kid = (int)$_GET['hapus_kontak'];
    $pdo->prepare("DELETE FROM kontak_darurat WHERE id=?")->execute([$kid]);
    header("Location: kontak_darurat.php?msg=hapus"); exit;
}

// Handle tambah kontak
if (isset($_POST['tambah_kontak'])) {
    if (!isAdmin()) { header('Location: kontak_darurat.php'); exit; }
    $lansia_id  = (int)$_POST['lansia_id'];
    $nama       = trim($_POST['nama']);
    $hubungan   = trim($_POST['hubungan']);
    $no_hp      = trim($_POST['no_hp']);
    $prioritas  = (int)$_POST['prioritas'];
    if ($lansia_id && $nama && $no_hp) {
        $pdo->prepare("INSERT INTO kontak_darurat (lansia_id,nama,hubungan,no_hp,prioritas) VALUES (?,?,?,?,?)")
            ->execute([$lansia_id,$nama,$hubungan,$no_hp,$prioritas]);
        $success = "Kontak darurat berhasil ditambahkan!";
    } else {
        $error = "Isi semua field yang diperlukan!";
    }
}

// Filter lansia
$lansia_id_filter = (int)($_GET['lansia_id'] ?? 0);

// Ambil semua kontak dengan data lansia
$sql = "SELECT k.*, l.nama as lansia_nama, l.nik, l.kondisi, l.no_hp as lansia_hp
        FROM kontak_darurat k
        JOIN lansia l ON k.lansia_id = l.id"
        . ($lansia_id_filter ? " WHERE k.lansia_id=$lansia_id_filter" : "")
        . " ORDER BY l.nama ASC, k.prioritas ASC";
$kontak_list = $pdo->query($sql)->fetchAll();

// Semua lansia untuk dropdown
$semua_lansia = $pdo->query("SELECT id,nama,nik FROM lansia ORDER BY nama")->fetchAll();

$page_title  = 'Kontak Darurat';
$active_page = 'kontak';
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
.form-card-header{padding:18px 22px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown))}
.form-card-header h3{font-family:'Playfair Display',serif;font-size:17px;color:#fff}
.form-card-header p{font-size:12.5px;color:rgba(255,255,255,.65);margin-top:2px}
.form-body{padding:22px}
.form-group{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
.form-group label{font-size:12px;font-weight:600;color:var(--text-dark);text-transform:uppercase;letter-spacing:.4px}
.form-control{padding:10px 13px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.form-control:focus{border-color:var(--gold);background:#fff;box-shadow:0 0 0 3px rgba(201,168,76,.12)}
select.form-control{cursor:pointer}
.btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(74,46,26,.25)}
.kontak-grouped{}
.group-header{background:#fff;border-radius:12px 12px 0 0;border:1px solid #F0EAE2;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;margin-top:14px;border-bottom:2px solid #F0EAE2}
.group-header:first-child{margin-top:0}
.gh-name{font-size:15px;font-weight:600;color:var(--text-dark)}
.gh-nik{font-size:12px;color:var(--text-muted)}
.badge-k{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:500}
.badge-sehat{background:#EAF4EB;color:#2D7A37}
.badge-perlu{background:#FDF6E3;color:#9A7020}
.badge-kritis{background:#FFEAEA;color:#C0392B}
.kontak-item-card{background:#fff;border:1px solid #F0EAE2;border-top:none;padding:12px 18px;display:flex;align-items:center;gap:14px;transition:background .18s}
.kontak-item-card:hover{background:#FDFAF6}
.kontak-item-card:last-child{border-radius:0 0 12px 12px}
.ki-priority{width:28px;height:28px;border-radius:50%;background:var(--gold);color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ki-priority.p2{background:#E8E0D8;color:var(--text-muted)}
.ki-info{flex:1}
.ki-info .ki-name{font-size:14px;font-weight:600;color:var(--text-dark)}
.ki-info .ki-rel{font-size:12px;color:var(--text-muted)}
.ki-hp{font-size:14px;color:var(--text-dark);font-weight:500}
.ki-actions{display:flex;gap:8px;align-items:center}
.btn-call{padding:6px 14px;background:#EAF4EB;color:#2D7A37;border-radius:8px;font-size:12.5px;font-weight:600;text-decoration:none;border:1px solid #C8E8CA}
.btn-call:hover{background:#C8E8CA}
.btn-hapus-k{padding:6px 10px;background:#F8F4F0;color:var(--text-muted);border-radius:8px;font-size:12px;text-decoration:none;border:1px solid #E8E0D8;cursor:pointer}
.btn-hapus-k:hover{background:#FFEAEA;color:#C0392B;border-color:#FFCCCC}
.empty-state{padding:40px;text-align:center;color:var(--text-muted);background:#fff;border-radius:14px;border:1px solid #F0EAE2}
.filter-bar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.filter-bar select{padding:8px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:13.5px;outline:none;background:#fff;color:var(--text-dark);cursor:pointer}
@media(max-width:900px){.two-col{grid-template-columns:1fr}.form-card{position:static}}
</style>

<main class="main-content">
  <div class="page-header">
    <h2>📞 Kontak Darurat</h2>
    <p>Kelola daftar kontak keluarga/penanggung jawab untuk setiap warga lansia</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if (isset($_GET['msg'])&&$_GET['msg']==='hapus'): ?><div class="alert alert-success">✅ Kontak berhasil dihapus.</div><?php endif; ?>

  <div class="two-col">
    <!-- Form Tambah -->
    <?php if (isAdmin()): ?><div class="form-card">
      <div class="form-card-header">
        <h3>➕ Tambah Kontak Darurat</h3>
        <p>Tambah kontak untuk warga yang sudah terdaftar</p>
      </div>
      <div class="form-body">
        <form method="POST">
          <input type="hidden" name="tambah_kontak" value="1">
          <div class="form-group">
            <label>Warga Lansia *</label>
            <select name="lansia_id" class="form-control" required>
              <option value="">-- Pilih Warga --</option>
              <?php foreach ($semua_lansia as $l): ?>
              <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nama']) ?> (<?= $l['nik'] ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Nama Kontak *</label>
            <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
          </div>
          <div class="form-group">
            <label>Hubungan</label>
            <select name="hubungan" class="form-control">
              <option value="">-- Pilih --</option>
              <?php foreach(['Anak Kandung','Suami','Istri','Menantu','Cucu','Saudara','Tetangga','Puskesmas','Dokter','Lainnya'] as $h): ?>
              <option value="<?= $h ?>"><?= $h ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>No. Handphone *</label>
            <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
          </div>
          <div class="form-group">
            <label>Prioritas</label>
            <select name="prioritas" class="form-control">
              <option value="1">⭐ Utama (Dihubungi Pertama)</option>
              <option value="2">📌 Cadangan</option>
            </select>
          </div>
          <button type="submit" class="btn-submit">💾 Simpan Kontak</button>
        </form>
      </div>
    </div><?php endif; ?>

    <!-- List Kontak -->
    <div>
      <div class="filter-bar">
        <span style="font-size:13px;color:var(--text-muted);font-weight:500">Filter Warga:</span>
        <select onchange="location='kontak_darurat.php?lansia_id='+this.value" style="flex:1">
          <option value="0">-- Semua Warga --</option>
          <?php foreach ($semua_lansia as $l): ?>
          <option value="<?= $l['id'] ?>" <?= $lansia_id_filter==$l['id']?'selected':'' ?>><?= htmlspecialchars($l['nama']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($lansia_id_filter): ?>
        <a href="kontak_darurat.php" style="font-size:12.5px;color:var(--text-muted);text-decoration:none">✕ Reset</a>
        <?php endif; ?>
      </div>

      <?php if (empty($kontak_list)): ?>
      <div class="empty-state">
        <p style="font-size:36px;margin-bottom:12px">📵</p>
        <p>Belum ada kontak darurat yang terdaftar.</p>
      </div>
      <?php else:
        // Group by lansia
        $grouped = [];
        foreach ($kontak_list as $k) {
            $key = $k['lansia_id'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['nama'=>$k['lansia_nama'],'nik'=>$k['nik'],'kondisi'=>$k['kondisi'],'items'=>[]];
            }
            $grouped[$key]['items'][] = $k;
        }
        foreach ($grouped as $gid => $g):
          $kcls = $g['kondisi']==='Sehat'?'sehat':($g['kondisi']==='Kritis'?'kritis':'perlu');
          $kico = $g['kondisi']==='Sehat'?'💚':($g['kondisi']==='Kritis'?'🔴':'⚠️');
      ?>
      <div class="kontak-grouped">
        <div class="group-header">
          <div>
            <div class="gh-name">👴 <?= htmlspecialchars($g['nama']) ?></div>
            <div class="gh-nik"><?= htmlspecialchars($g['nik']) ?></div>
          </div>
          <span class="badge-k badge-<?= $kcls ?>"><?= $kico ?> <?= htmlspecialchars($g['kondisi']) ?></span>
        </div>
        <?php foreach ($g['items'] as $ki): ?>
        <div class="kontak-item-card">
          <div class="ki-priority <?= $ki['prioritas']==2?'p2':'' ?>"><?= $ki['prioritas']==1?'1':'2' ?></div>
          <div class="ki-info">
            <div class="ki-name"><?= htmlspecialchars($ki['nama']) ?></div>
            <div class="ki-rel"><?= htmlspecialchars($ki['hubungan']?:'-') ?></div>
          </div>
          <div class="ki-hp"><?= htmlspecialchars($ki['no_hp']) ?></div>
          <div class="ki-actions">
            <a href="tel:<?= htmlspecialchars($ki['no_hp']) ?>" class="btn-call">📲 Hubungi</a>
            <a href="kontak_darurat.php?hapus_kontak=<?= $ki['id'] ?>" class="btn-hapus-k" onclick="return confirm('Hapus kontak ini?')">🗑</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</main>
</body>
</html>