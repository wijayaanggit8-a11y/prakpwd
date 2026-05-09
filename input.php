<?php
session_start();
require_once 'config.php';
adminOnly();
$success = "";
$error   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nik           = trim($_POST['nik'] ?? '');
    $nama          = trim($_POST['nama'] ?? '');
    $tgl_lahir     = $_POST['tgl_lahir'] ?? '';
    $jk            = $_POST['jk'] ?? '';
    $alamat        = trim($_POST['alamat'] ?? '');
    $rt_rw         = trim($_POST['rt_rw'] ?? '');
    $kelurahan     = trim($_POST['kelurahan'] ?? '');
    $kecamatan     = trim($_POST['kecamatan'] ?? '');
    $no_hp         = trim($_POST['no_hp'] ?? '');
    $kondisi       = $_POST['kondisi'] ?? '';
    $penyakit      = trim($_POST['penyakit'] ?? '');
    $alergi_obat   = trim($_POST['alergi_obat'] ?? '');
    $golongan_darah= $_POST['golongan_darah'] ?? 'Tidak Diketahui';
    $bpjs_number   = trim($_POST['bpjs_number'] ?? '');
    $catatan       = trim($_POST['catatan'] ?? '');

    // Kontak darurat
    $kd_nama       = trim($_POST['kd_nama'] ?? '');
    $kd_hubungan   = trim($_POST['kd_hubungan'] ?? '');
    $kd_hp         = trim($_POST['kd_hp'] ?? '');
    $kd2_nama      = trim($_POST['kd2_nama'] ?? '');
    $kd2_hubungan  = trim($_POST['kd2_hubungan'] ?? '');
    $kd2_hp        = trim($_POST['kd2_hp'] ?? '');

    if (empty($nik) || empty($nama) || empty($tgl_lahir) || empty($jk) || empty($alamat) || empty($kondisi)) {
        $error = "Harap lengkapi semua field yang wajib diisi!";
    } elseif (!preg_match('/^\d{16}$/', $nik)) {
        $error = "NIK harus 16 digit angka!";
    } else {
        $pdo = getDB();
        // Cek duplikat NIK
        $cek = $pdo->prepare("SELECT id FROM lansia WHERE nik = ?");
        $cek->execute([$nik]);
        if ($cek->fetch()) {
            $error = "NIK <strong>$nik</strong> sudah terdaftar dalam sistem!";
        } else {
            $umur = hitungUmur($tgl_lahir);
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO lansia 
                    (nik, nama, tgl_lahir, umur, jk, alamat, rt_rw, kelurahan, kecamatan, no_hp, kondisi, penyakit, alergi_obat, golongan_darah, bpjs_number, catatan)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$nik,$nama,$tgl_lahir,$umur,$jk,$alamat,$rt_rw,$kelurahan,$kecamatan,$no_hp,$kondisi,$penyakit,$alergi_obat,$golongan_darah,$bpjs_number,$catatan]);
                $lansia_id = $pdo->lastInsertId();

                // Simpan kontak darurat
                if (!empty($kd_nama) && !empty($kd_hp)) {
                    $sk = $pdo->prepare("INSERT INTO kontak_darurat (lansia_id,nama,hubungan,no_hp,prioritas) VALUES (?,?,?,?,1)");
                    $sk->execute([$lansia_id,$kd_nama,$kd_hubungan,$kd_hp]);
                }
                if (!empty($kd2_nama) && !empty($kd2_hp)) {
                    $sk2 = $pdo->prepare("INSERT INTO kontak_darurat (lansia_id,nama,hubungan,no_hp,prioritas) VALUES (?,?,?,?,2)");
                    $sk2->execute([$lansia_id,$kd2_nama,$kd2_hubungan,$kd2_hp]);
                }
                $pdo->commit();
                $success = "Data warga <strong>$nama</strong> berhasil disimpan!";
                $_POST = [];
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Gagal menyimpan data: " . $e->getMessage();
            }
        }
    }
}

$page_title  = 'Input Data';
$active_page = 'input';
include 'navbar.php';
?>
<style>
.main-content{max-width:900px}
.page-header{margin-bottom:28px}
.page-header h2{font-family:'Playfair Display',serif;font-size:26px;color:var(--text-dark);margin-bottom:4px}
.page-header p{color:var(--text-muted);font-size:14px}
.alert{padding:14px 18px;border-radius:10px;font-size:14px;margin-bottom:22px;display:flex;align-items:center;gap:10px}
.alert-success{background:#EAF4EB;border-left:4px solid var(--sage);color:#2D7A37}
.alert-error{background:#FFF0EE;border-left:4px solid var(--soft-orange);color:#B84040}
.form-card{background:#fff;border-radius:16px;border:1px solid #F0EAE2;overflow:hidden;box-shadow:0 2px 14px rgba(0,0,0,.05);margin-bottom:20px}
.form-card-header{padding:20px 26px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown))}
.form-card-header h3{font-family:'Playfair Display',serif;font-size:18px;color:#fff}
.form-card-header p{font-size:13px;color:rgba(255,255,255,.65);margin-top:3px}
.form-card-header.darurat{background:linear-gradient(135deg,#E74C3C,#C0392B)}
.form-body{padding:28px 26px}
.form-section{margin-bottom:24px}
.form-section-title{font-size:11.5px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.7px;margin-bottom:14px;padding-bottom:8px;border-bottom:1px solid #F0EAE2}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-grid.three{grid-template-columns:1fr 1fr 1fr}
.form-grid.full{grid-template-columns:1fr}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group label{font-size:12.5px;font-weight:500;color:var(--text-dark)}
.required{color:var(--soft-orange)}
.form-control{padding:11px 14px;border:1.5px solid #E8E0D8;border-radius:9px;font-family:'DM Sans',sans-serif;font-size:14px;color:var(--text-dark);background:#FDFAF7;transition:all .2s;outline:none}
.form-control:focus{border-color:var(--gold);background:#fff;box-shadow:0 0 0 3px rgba(201,168,76,.12)}
.form-control::placeholder{color:#C0B0A0}
select.form-control{cursor:pointer}
textarea.form-control{resize:vertical;min-height:80px}
.kondisi-group{display:flex;gap:10px;flex-wrap:wrap}
.kondisi-btn input[type="radio"]{display:none}
.kondisi-btn label{display:flex;align-items:center;gap:8px;padding:9px 16px;border-radius:9px;cursor:pointer;border:1.5px solid #E8E0D8;font-size:13.5px;transition:all .2s;background:#FDFAF7}
.kondisi-btn.sehat input:checked+label{border-color:var(--sage);background:#EAF4EB;color:#2D7A37;font-weight:500}
.kondisi-btn.perlu input:checked+label{border-color:var(--gold);background:#FDF6E3;color:#9A7020;font-weight:500}
.kondisi-btn.kritis input:checked+label{border-color:#E74C3C;background:#FFEAEA;color:#C0392B;font-weight:500}
.form-actions{display:flex;gap:12px;padding:0 26px 26px}
.btn-submit{padding:13px 32px;background:linear-gradient(135deg,var(--warm-brown),var(--deep-brown));color:#fff;border:none;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14.5px;font-weight:500;cursor:pointer;transition:all .2s}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(74,46,26,.25)}
.btn-reset{padding:13px 24px;background:transparent;color:var(--text-muted);border:1.5px solid #E8E0D8;border-radius:10px;font-family:'DM Sans',sans-serif;font-size:14.5px;cursor:pointer;transition:all .2s}
.btn-reset:hover{background:#F8F0E8}
.info-box{background:#EAF0FB;border-left:4px solid #5B8DD9;padding:12px 16px;border-radius:8px;font-size:13px;color:#2C52A0;margin-bottom:16px}
@media(max-width:700px){.form-grid,.form-grid.three{grid-template-columns:1fr}.main-content{padding-left:16px;padding-right:16px}}
</style>

<main class="main-content">
  <div class="page-header">
    <h2>Input Data Warga Lansia</h2>
    <p>Formulir pendataan warga lanjut usia — isi dengan lengkap dan benar</p>
  </div>

  <?php if ($success): ?>
  <div class="alert alert-success">✅ <?= $success ?> <a href="monitoring.php" style="margin-left:10px;color:var(--sage);font-weight:600">Lihat di Monitoring →</a></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error">⚠️ <?= $error ?></div>
  <?php endif; ?>

  <form method="POST">
    <!-- Data Pribadi -->
    <div class="form-card">
      <div class="form-card-header">
        <h3>📋 Data Pribadi</h3>
        <p>Informasi identitas warga lanjut usia</p>
      </div>
      <div class="form-body">
        <div class="form-grid">
          <div class="form-group">
            <label>NIK <span class="required">*</span></label>
            <input type="text" name="nik" class="form-control" placeholder="16 digit NIK" maxlength="16" pattern="\d{16}" value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Nama Lengkap <span class="required">*</span></label>
            <input type="text" name="nama" class="form-control" placeholder="Nama sesuai KTP" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Tanggal Lahir <span class="required">*</span></label>
            <input type="date" name="tgl_lahir" class="form-control" value="<?= htmlspecialchars($_POST['tgl_lahir'] ?? '') ?>" max="<?= date('Y-m-d', strtotime('-60 years')) ?>">
          </div>
          <div class="form-group">
            <label>Jenis Kelamin <span class="required">*</span></label>
            <select name="jk" class="form-control">
              <option value="">-- Pilih --</option>
              <option value="Laki-laki" <?= (($_POST['jk']??'')==='Laki-laki')?'selected':'' ?>>Laki-laki</option>
              <option value="Perempuan" <?= (($_POST['jk']??'')==='Perempuan')?'selected':'' ?>>Perempuan</option>
            </select>
          </div>
          <div class="form-group">
            <label>No. Handphone</label>
            <input type="tel" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>No. BPJS Kesehatan</label>
            <input type="text" name="bpjs_number" class="form-control" placeholder="13 digit nomor BPJS" maxlength="13" value="<?= htmlspecialchars($_POST['bpjs_number'] ?? '') ?>">
          </div>
        </div>
        <div class="form-grid three" style="margin-top:16px">
          <div class="form-group">
            <label>Alamat Lengkap <span class="required">*</span></label>
            <textarea name="alamat" class="form-control" placeholder="Jalan, No. Rumah..."><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>RT/RW</label>
            <input type="text" name="rt_rw" class="form-control" placeholder="RT 01/RW 02" value="<?= htmlspecialchars($_POST['rt_rw'] ?? '') ?>">
            <label style="margin-top:10px">Kelurahan</label>
            <input type="text" name="kelurahan" class="form-control" placeholder="Nama kelurahan" value="<?= htmlspecialchars($_POST['kelurahan'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Kecamatan</label>
            <input type="text" name="kecamatan" class="form-control" placeholder="Nama kecamatan" value="<?= htmlspecialchars($_POST['kecamatan'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- Data Kesehatan -->
    <div class="form-card">
      <div class="form-card-header">
        <h3>❤️ Data Kesehatan</h3>
        <p>Kondisi dan riwayat kesehatan warga</p>
      </div>
      <div class="form-body">
        <div class="form-group" style="margin-bottom:18px">
          <label>Status Kondisi <span class="required">*</span></label>
          <div class="kondisi-group">
            <div class="kondisi-btn sehat">
              <input type="radio" name="kondisi" id="k1" value="Sehat" <?= (($_POST['kondisi']??'')==='Sehat')?'checked':'' ?>>
              <label for="k1">💚 Sehat</label>
            </div>
            <div class="kondisi-btn perlu">
              <input type="radio" name="kondisi" id="k2" value="Perlu Perhatian" <?= (($_POST['kondisi']??'')==='Perlu Perhatian')?'checked':'' ?>>
              <label for="k2">⚠️ Perlu Perhatian</label>
            </div>
            <div class="kondisi-btn kritis">
              <input type="radio" name="kondisi" id="k3" value="Kritis" <?= (($_POST['kondisi']??'')==='Kritis')?'checked':'' ?>>
              <label for="k3">🔴 Kritis</label>
            </div>
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>Golongan Darah</label>
            <select name="golongan_darah" class="form-control">
              <?php foreach(['Tidak Diketahui','A','B','AB','O'] as $gb): ?>
              <option value="<?= $gb ?>" <?= (($_POST['golongan_darah']??'Tidak Diketahui')===$gb)?'selected':'' ?>><?= $gb ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Alergi Obat</label>
            <input type="text" name="alergi_obat" class="form-control" placeholder="Penisilin, Sulfa, dll. / Tidak Ada" value="<?= htmlspecialchars($_POST['alergi_obat'] ?? '') ?>">
          </div>
        </div>
        <div class="form-grid full" style="margin-top:14px">
          <div class="form-group">
            <label>Riwayat Penyakit</label>
            <input type="text" name="penyakit" class="form-control" placeholder="Diabetes, Hipertensi, Jantung, dll." value="<?= htmlspecialchars($_POST['penyakit'] ?? '') ?>">
          </div>
          <div class="form-group" style="margin-top:14px">
            <label>Catatan Tambahan</label>
            <textarea name="catatan" class="form-control" placeholder="Informasi tambahan kondisi warga..."><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- Kontak Darurat -->
    <div class="form-card">
      <div class="form-card-header darurat">
        <h3>🚨 Kontak Darurat</h3>
        <p>Pihak yang dihubungi jika terjadi kedaruratan</p>
      </div>
      <div class="form-body">
        <div class="info-box">ℹ️ Kontak utama akan dihubungi pertama kali saat terjadi kondisi darurat.</div>
        <div class="form-section-title">Kontak Utama</div>
        <div class="form-grid three">
          <div class="form-group">
            <label>Nama Kontak</label>
            <input type="text" name="kd_nama" class="form-control" placeholder="Nama lengkap" value="<?= htmlspecialchars($_POST['kd_nama'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Hubungan</label>
            <select name="kd_hubungan" class="form-control">
              <option value="">-- Pilih --</option>
              <?php foreach(['Anak Kandung','Suami','Istri','Menantu','Cucu','Saudara','Tetangga','Lainnya'] as $h): ?>
              <option value="<?= $h ?>" <?= (($_POST['kd_hubungan']??'')===$h)?'selected':'' ?>><?= $h ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>No. Handphone</label>
            <input type="tel" name="kd_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['kd_hp'] ?? '') ?>">
          </div>
        </div>
        <div class="form-section-title" style="margin-top:18px">Kontak Cadangan (Opsional)</div>
        <div class="form-grid three">
          <div class="form-group">
            <label>Nama Kontak</label>
            <input type="text" name="kd2_nama" class="form-control" placeholder="Nama lengkap" value="<?= htmlspecialchars($_POST['kd2_nama'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label>Hubungan</label>
            <select name="kd2_hubungan" class="form-control">
              <option value="">-- Pilih --</option>
              <?php foreach(['Anak Kandung','Suami','Istri','Menantu','Cucu','Saudara','Tetangga','Puskesmas','Lainnya'] as $h): ?>
              <option value="<?= $h ?>" <?= (($_POST['kd2_hubungan']??'')===$h)?'selected':'' ?>><?= $h ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>No. Handphone</label>
            <input type="tel" name="kd2_hp" class="form-control" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['kd2_hp'] ?? '') ?>">
          </div>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn-submit">💾 Simpan Data</button>
        <button type="reset" class="btn-reset">↺ Reset Form</button>
      </div>
    </div>
  </form>
</main>
</body>
</html>