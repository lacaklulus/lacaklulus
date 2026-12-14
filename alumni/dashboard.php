<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../functions.php';
require_role('alumni');
$uid = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $aksi = $_POST['aksi'] ?? '';

  if ($aksi === 'profil') {
    $nama = trim($_POST['nama'] ?? '');
    if ($nama === '') {
      flash('Nama tidak boleh kosong.', 'err');
    } else {
      $pdo->prepare("UPDATE users SET nama=?, kontak=? WHERE id=?")->execute([$nama, trim($_POST['kontak'] ?? ''), $uid]);
      $_SESSION['user']['nama'] = $nama;
      flash('Profil disimpan.');
    }
    redirect('alumni/dashboard.php?tab=profil');
  }

  if ($aksi === 'penelusuran') {
    $k = $_POST['kondisi'] ?? '';
    $f = fn($n) => trim($_POST[$n] ?? '');
    $err = '';
    if (!isset(KONDISI[$k])) $err = 'Pilih kondisi saat ini.';
    elseif ($k === 'kuliah'    && (!$f('universitas') || !$f('prodi')))  $err = 'Nama universitas dan program studi wajib diisi.';
    elseif ($k === 'bekerja'   && (!$f('perusahaan')  || !$f('posisi'))) $err = 'Nama perusahaan dan posisi wajib diisi.';
    elseif ($k === 'wirausaha' && !$f('nama_usaha'))                     $err = 'Nama usaha wajib diisi.';

    if ($err) {
      flash($err, 'err');
      redirect('alumni/dashboard.php?tab=penelusuran');
    }

    $d = ['instansi' => null, 'fakultas' => null, 'prodi' => null, 'semester' => null, 'posisi' => null, 'tahun_mulai' => null, 'bidang_usaha' => null, 'alamat_usaha' => null];
    if ($k === 'kuliah')    $d = array_merge($d, ['instansi' => $f('universitas'), 'fakultas' => $f('fakultas'), 'prodi' => $f('prodi'), 'semester' => $f('semester')]);
    if ($k === 'bekerja')   $d = array_merge($d, ['instansi' => $f('perusahaan'), 'posisi' => $f('posisi'), 'tahun_mulai' => $f('tahun_mulai')]);
    if ($k === 'wirausaha') $d = array_merge($d, ['instansi' => $f('nama_usaha'), 'bidang_usaha' => $f('bidang_usaha'), 'alamat_usaha' => $f('alamat_usaha')]);

    // Upsert: kirim ulang = status kembali "menunggu"
    $pdo->prepare("INSERT INTO penelusuran (user_id,kondisi,instansi,fakultas,prodi,semester,posisi,tahun_mulai,bidang_usaha,alamat_usaha,status,catatan_admin,diajukan_at)
      VALUES (:u,:k,:instansi,:fakultas,:prodi,:semester,:posisi,:tahun_mulai,:bidang_usaha,:alamat_usaha,'menunggu',NULL,NOW())
      ON DUPLICATE KEY UPDATE kondisi=VALUES(kondisi),instansi=VALUES(instansi),fakultas=VALUES(fakultas),prodi=VALUES(prodi),
        semester=VALUES(semester),posisi=VALUES(posisi),tahun_mulai=VALUES(tahun_mulai),bidang_usaha=VALUES(bidang_usaha),
        alamat_usaha=VALUES(alamat_usaha),status='menunggu',catatan_admin=NULL,diajukan_at=NOW()")
      ->execute($d + ['u' => $uid, 'k' => $k]);
    flash('Data terkirim, menunggu verifikasi admin.');
    redirect('alumni/dashboard.php?tab=status');
  }
}

$me = $pdo->prepare("SELECT * FROM users WHERE id=?");
$me->execute([$uid]);
$me = $me->fetch();
$p  = $pdo->prepare("SELECT * FROM penelusuran WHERE user_id=?");
$p->execute([$uid]);
$p = $p->fetch() ?: [];
$tab = $_GET['tab'] ?? ($p ? 'status' : 'penelusuran');
$kondisi = $p['kondisi'] ?? 'kuliah';
$val = fn($k) => e($p[$k] ?? '');
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport"
    content="width=device-width, initial-scale=1.0">

  <title>Dashboard Alumni</title>

  <?= head_ui() ?>

  <link rel="stylesheet"
    href="<?= BASE_URL ?>assets/css/alumni.css?v=4">
</head>

<body>
  <input type="checkbox" id="sidebar-toggle" hidden>
  <label for="sidebar-toggle" class="sidebar-overlay"></label>
  <nav class="navbar">
    <label for="sidebar-toggle" class="hamburger">☰</label>
    <div class="navbar-brand">LacakLulus</div>
    <div class="user-info"><span>Halo, <?= e($_SESSION['user']['nama']) ?></span>
      <a href="<?= BASE_URL ?>logout.php" class="btn-outline" style="border-radius:4px">Keluar</a>
    </div>
  </nav>
  <div class="container">
    <input type="radio" name="tabs" id="tab-status" hidden <?= $tab === 'status' ? 'checked' : '' ?>>
    <input type="radio" name="tabs" id="tab-profil" hidden <?= $tab === 'profil' ? 'checked' : '' ?>>
    <input type="radio" name="tabs" id="tab-penelusuran" hidden <?= $tab === 'penelusuran' ? 'checked' : '' ?>>
    <aside class="sidebar">
      <label for="tab-status" class="menu-item menu-status">Status Verifikasi</label>
      <label for="tab-profil" class="menu-item menu-profil">Profil Saya</label>
      <label for="tab-penelusuran" class="menu-item menu-penelusuran">Data Penelusuran</label>
    </aside>
    <main class="main-content">
      <?= flash() ?>

      <div id="profil" class="card tab-content">
        <h2 class="card-header">Kelola Profil Alumni</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
          <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama" value="<?= e($me['nama']) ?>" required></div>
          <div class="form-group"><label>NISN</label><input type="text" value="<?= e($me['nisn']) ?>" readonly style="background:#f1f3f4"></div>
          <div class="form-group"><label>Email</label><input type="text" value="<?= e($me['email']) ?>" readonly style="background:#f1f3f4"></div>
          <div class="form-group"><label>Jurusan / Tahun Lulus</label><input type="text" value="<?= e($me['jurusan']) ?> / <?= e($me['tahun_lulus']) ?>" readonly style="background:#f1f3f4"></div>
          <div class="form-group"><label>No. HP</label><input type="text" name="kontak" value="<?= e($me['kontak']) ?>"></div>
          <button type="submit" class="btn">Simpan Perubahan</button>
        </form>
      </div>

      <div id="penelusuran" class="card tab-content">
        <h2 class="card-header">Isi/Perbarui Data Penelusuran</h2>
        <?php if (($p['status'] ?? '') === 'ditolak'): ?>
          <div style="background:#fce8e6;border-left:4px solid var(--danger);padding:1rem;margin-bottom:1.5rem;border-radius:0 4px 4px 0">
            <strong style="color:#c5221f">Catatan Admin (Verifikasi Ditolak):</strong><br><?= e($p['catatan_admin']) ?>
          </div>
        <?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="penelusuran">
          <?php foreach (['bekerja', 'kuliah', 'wirausaha', 'mencari'] as $k): ?>
            <input type="radio" name="kondisi" value="<?= $k ?>" id="kondisi-<?= $k ?>" hidden <?= $kondisi === $k ? 'checked' : '' ?>>
          <?php endforeach; ?>
          <label style="font-size:1.1rem;margin-bottom:1rem">Pilih Kondisi Saat Ini:</label>
          <div class="radio-group">
            <?php foreach (KONDISI as $k => $lbl): ?><label for="kondisi-<?= $k ?>" class="radio-card"><?= e($lbl) ?></label><?php endforeach; ?>
          </div>

          <div class="detail-box" id="box-kuliah">
            <h4>Rincian Pendidikan Tinggi</h4>
            <div class="form-group"><label>Nama Universitas / Perguruan Tinggi</label><input type="text" name="universitas" value="<?= $kondisi === 'kuliah' ? $val('instansi') : '' ?>"></div>
            <div class="form-group"><label>Fakultas</label><input type="text" name="fakultas" value="<?= $val('fakultas') ?>"></div>
            <div class="form-group"><label>Program Studi</label><input type="text" name="prodi" value="<?= $val('prodi') ?>"></div>
            <div class="form-group" style="margin-bottom:0"><label>Semester Saat Ini</label>
              <select name="semester"><?= opsi_select(['Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5+'], $p['semester'] ?? '') ?></select>
            </div>
          </div>

          <div class="detail-box" id="box-bekerja">
            <h4>Rincian Pekerjaan</h4>
            <div class="form-group"><label>Nama Perusahaan / Instansi</label><input type="text" name="perusahaan" value="<?= $kondisi === 'bekerja' ? $val('instansi') : '' ?>"></div>
            <div class="form-group"><label>Posisi / Jabatan</label><input type="text" name="posisi" value="<?= $val('posisi') ?>"></div>
            <div class="form-group" style="margin-bottom:0"><label>Tahun Mulai Bekerja</label><input type="text" name="tahun_mulai" maxlength="4" value="<?= $val('tahun_mulai') ?>"></div>
          </div>

          <div class="detail-box" id="box-wirausaha">
            <h4>Rincian Usaha Mandiri</h4>
            <div class="form-group"><label>Nama Usaha / Toko</label><input type="text" name="nama_usaha" value="<?= $kondisi === 'wirausaha' ? $val('instansi') : '' ?>"></div>
            <div class="form-group"><label>Bidang Usaha</label>
              <select name="bidang_usaha"><?= opsi_select(['Kuliner / Makanan', 'Jasa / Pelayanan', 'Perdagangan / Retail', 'Teknologi / Kreatif', 'Lainnya'], $p['bidang_usaha'] ?? '') ?></select>
            </div>
            <div class="form-group" style="margin-bottom:0"><label>Alamat Usaha (Opsional)</label><textarea name="alamat_usaha" rows="2"><?= $val('alamat_usaha') ?></textarea></div>
          </div>

          <button type="submit" class="btn" style="margin-top:1rem">Kirim Pembaruan Data</button>
        </form>
      </div>

      <div id="status" class="card tab-content">
        <h2 class="card-header">Status Verifikasi Data</h2>
        <div style="text-align:center;padding:1rem 0">
          <?php if (!$p): ?>
            <div class="steps"><span class="step on">1 Isi data</span><span class="step">2 Diverifikasi</span><span class="step">3 Masuk statistik</span></div>
            <p>Anda belum mengisi data penelusuran.</p>
            <label for="tab-penelusuran" class="btn" style="color:#fff;width:auto">Isi Data Sekarang</label>
          <?php else:
            $st = $p['status'];
            $badge = ['menunggu' => ['#fef7e0', '#b06000', 'MENUNGGU'], 'disetujui' => ['#e6f4ea', '#137333', 'DISETUJUI'], 'ditolak' => ['#fce8e6', '#c5221f', 'DITOLAK']][$st];
            $c2 = ['menunggu' => 'on', 'disetujui' => 'ok', 'ditolak' => 'bad'][$st]; ?>
            <div class="steps"><span class="step ok">1 Data diisi</span><span class="step <?= $c2 ?>">2 Diverifikasi</span><span class="step <?= $st === 'disetujui' ? 'ok' : '' ?>">3 Masuk statistik</span></div>
            <h3>Pengajuan Terakhir:<br><?= date('d M Y', strtotime($p['diajukan_at'])) ?></h3>
            <div style="background:<?= $badge[0] ?>;color:<?= $badge[1] ?>;padding:.5rem 1rem;border-radius:20px;display:inline-block;font-weight:bold;margin-bottom:1.5rem"><?= $badge[2] ?></div>
            <div class="info-list">
              <div><span>Kondisi</span><strong><?= e(KONDISI[$p['kondisi']]) ?></strong></div>
              <div><span>Rincian</span><strong style="text-align:right"><?= keterangan($p) ?></strong></div>
            </div>
            <?php if ($st === 'menunggu'): ?><p class="hint">Data Anda sedang diperiksa admin BKK.</p><?php endif; ?>
            <?php if ($st === 'ditolak'): ?>
              <p style="margin-bottom:2rem">Catatan Admin: "<?= e($p['catatan_admin']) ?>"</p>
              <label for="tab-penelusuran" class="btn" style="color:#fff;width:auto">Perbaiki Data Sekarang</label>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</body>

</html>