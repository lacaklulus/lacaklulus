<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../functions.php';
require_role('bkk');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $id = (int)($_POST['id'] ?? 0);
  if (($_POST['aksi'] ?? '') === 'setujui') {
    $pdo->prepare("UPDATE penelusuran SET status='disetujui',catatan_admin=NULL,diverifikasi_at=NOW() WHERE id=?")->execute([$id]);
    flash('Data disetujui.');
  } elseif (($_POST['aksi'] ?? '') === 'tolak') {
    $cat = trim($_POST['catatan'] ?? '');
    if ($cat === '') flash('Catatan penolakan wajib diisi.', 'err');
    else {
      $pdo->prepare("UPDATE penelusuran SET status='ditolak',catatan_admin=?,diverifikasi_at=NOW() WHERE id=?")->execute([$cat, $id]);
      flash('Pengajuan ditolak.');
    }
  }
  redirect('admin/dashboard.php?tab=antrean');
}

$tab = $_GET['tab'] ?? 'antrean';
$sc = hitung_status($pdo);
$antrean = $pdo->query("SELECT u.nama,u.nisn,u.tahun_lulus,u.jurusan,p.* FROM penelusuran p JOIN users u ON u.id=p.user_id
                        WHERE p.status='menunggu' ORDER BY p.diajukan_at")->fetchAll();
$opsi = daftar_filter($pdo);
$f = ['q' => trim($_GET['q'] ?? ''), 'tahun' => $_GET['tahun'] ?? '', 'jurusan' => $_GET['jurusan'] ?? '', 'kondisi' => $_GET['kondisi'] ?? ''];
$hasil = $tab === 'cari' ? data_alumni($pdo, $f) : [];
$total_hasil = count($hasil);
$per = 15;
$hal = max(1, (int)($_GET['hal'] ?? 1));
$hasil = array_slice($hasil, ($hal - 1) * $per, $per);
$qs = http_build_query(['tab' => 'cari', 'q' => $f['q'], 'tahun' => $f['tahun'], 'jurusan' => $f['jurusan']]);
$stat  = $tab === 'statistik' ? statistik($pdo, $f) : null;
$lapor = $tab === 'cetak' ? data_alumni($pdo, $f) : [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport"
    content="width=device-width, initial-scale=1.0">

  <title>Dashboard Admin/BKK</title>

  <?= head_ui() ?>

  <link rel="stylesheet"
    href="<?= BASE_URL ?>assets/css/admin.css?v=4">
</head>

<body>
  <input type="checkbox" id="sidebar-toggle" hidden>
  <label for="sidebar-toggle" class="sidebar-overlay"></label>
  <input type="checkbox" id="modal-reject" hidden>

  <!-- Modal tolak: 1 form, id diisi lewat JS pada tombol Tolak -->
  <div class="modal">
    <form method="post" class="modal-content"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tolak"><input type="hidden" name="id" id="reject-id">
      <h3 style="margin-top:0">Tolak Pengajuan Alumni</h3>
      <textarea name="catatan" rows="4" required placeholder="Tuliskan alasan penolakan..."></textarea>
      <div style="margin-top:1rem;display:flex;gap:.5rem;justify-content:flex-end">
        <label for="modal-reject" class="btn" style="background:#ccc;color:#000">Batal</label>
        <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
      </div>
    </form>
  </div>

  <nav class="navbar"><label for="sidebar-toggle" class="hamburger">☰</label>
    <div class="navbar-brand">LacakLulus <span style="font-size:1rem;font-weight:normal;color:#202124">| Panel Admin</span></div>
    <div class="user-info"><span><?= e($_SESSION['user']['nama']) ?></span> <a href="<?= BASE_URL ?>logout.php" class="btn-outline" style="border-radius:4px">Keluar</a></div>
  </nav>

  <div class="container">
    <?php foreach (['antrean', 'cari', 'statistik', 'cetak'] as $t): ?>
      <input type="radio" name="tabs" id="tab-<?= $t ?>" hidden <?= $tab === $t ? 'checked' : '' ?>>
    <?php endforeach; ?>
    <aside class="sidebar">
      <label for="tab-antrean" class="menu-item menu-antrean">Antrean Verifikasi (<?= count($antrean) ?>)</label>
      <label for="tab-cari" class="menu-item menu-cari">Cari & Data Alumni</label>
      <label for="tab-statistik" class="menu-item menu-statistik">Statistik Lulusan</label>
      <label for="tab-cetak" class="menu-item menu-cetak">Cetak Laporan</label>
    </aside>

    <main class="main-content">
      <?= flash() ?>

      <div id="antrean" class="card tab-content">
        <h2 class="card-header">Verifikasi Data Alumni</h2>
        <p style="color:#5f6368;margin:-1rem 0 1.5rem">Periksa kewajaran data sebelum masuk ke statistik sekolah.</p>
        <div class="stats-grid" style="margin-bottom:2rem">
          <div class="stat-card" style="background:#fef7e0;border-top:4px solid #fbbc04">
            <h3 style="margin:0;font-size:2rem;color:#b06000"><?= $sc['menunggu'] ?></h3>
            <p style="margin:.4rem 0 0;color:#5f6368">Menunggu</p>
          </div>
          <div class="stat-card" style="background:#e6f4ea;border-top:4px solid #34a853">
            <h3 style="margin:0;font-size:2rem;color:#188038"><?= $sc['disetujui'] ?></h3>
            <p style="margin:.4rem 0 0;color:#5f6368">Disetujui</p>
          </div>
          <div class="stat-card" style="background:#fce8e6;border-top:4px solid #ea4335">
            <h3 style="margin:0;font-size:2rem;color:#c5221f"><?= $sc['ditolak'] ?></h3>
            <p style="margin:.4rem 0 0;color:#5f6368">Ditolak</p>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nama Alumni</th>
                <th>Lulusan</th>
                <th>Kondisi Pengajuan</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($antrean as $r): ?>
                <tr>
                  <td><strong><?= e($r['nama']) ?></strong><br><span style="font-size:.85rem;color:#666">NISN: <?= e($r['nisn']) ?></span></td>
                  <td style="text-align:center"><?= e($r['tahun_lulus']) ?> - <?= e($r['jurusan']) ?></td>
                  <td style="text-align:center"><strong><?= e(KONDISI[$r['kondisi']]) ?></strong><br><span style="font-size:.85rem;color:#666"><?= keterangan($r) ?></span></td>
                  <td style="text-align:center"><span class="badge bg-warning">Menunggu</span></td>
                  <td style="text-align:center">
                    <form method="post" style="display:inline" data-confirm="Setujui data <?= e($r['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="setujui"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                      <button class="btn btn-sm btn-success">Setujui</button>
                    </form>
                    <label for="modal-reject" class="btn btn-sm btn-danger" onclick="document.getElementById('reject-id').value=<?= (int)$r['id'] ?>">Tolak</label>
                  </td>
                </tr>
              <?php endforeach;
              if (!$antrean): ?><tr>
                  <td colspan="5">
                    <div class="empty"><span class="ico">✅</span>Semua pengajuan sudah diverifikasi.</div>
                  </td>
                </tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div id="cari" class="card tab-content">
        <h2 class="card-header">Pencarian Data (Sudah Verifikasi)</h2>
        <form method="get" class="filter-bar"><input type="hidden" name="tab" value="cari">
          <input type="text" name="q" placeholder="Cari nama/NISN..." value="<?= e($f['q']) ?>" style="flex-grow:1">
          <select name="tahun">
            <option value="">Semua Tahun</option><?= opsi_select($opsi['tahun'], $f['tahun']) ?>
          </select>
          <select name="jurusan">
            <option value="">Semua Jurusan</option><?= opsi_select($opsi['jurusan'], $f['jurusan']) ?>
          </select>
          <button class="btn btn-primary" style="padding:.6rem 1.5rem">Cari</button>
        </form>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nama</th>
                <th>Jurusan / Tahun</th>
                <th>Kondisi Saat Ini</th>
                <th>Kontak</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($hasil as $r): ?>
                <tr>
                  <td><strong><?= e($r['nama']) ?></strong></td>
                  <td style="text-align:center"><?= e($r['jurusan']) ?> / <?= e($r['tahun_lulus']) ?></td>
                  <td><span class="badge bg-success"><?= e(KONDISI[$r['kondisi']]) ?></span><br><span style="font-size:.85rem;color:#666"><?= e($r['instansi']) ?></span></td>
                  <td style="text-align:center"><?= e($r['kontak']) ?></td>
                </tr>
              <?php endforeach;
              if (!$hasil): ?><tr>
                  <td colspan="4">
                    <div class="empty"><span class="ico">🔍</span>Tidak ada data yang cocok.</div>
                  </td>
                </tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <p class="hint"><?= $total_hasil ?> data ditemukan.</p><?= paginasi($total_hasil, $hal, $per, $qs) ?>
      </div>

      <div id="statistik" class="card tab-content">
        <h2 class="card-header">Statistik Penyerapan Lulusan</h2>
        <form method="get" class="filter-bar"><input type="hidden" name="tab" value="statistik">
          <select name="tahun" onchange="this.form.submit()">
            <option value="">Semua Tahun</option><?= opsi_select($opsi['tahun'], $f['tahun']) ?>
          </select>
          <select name="jurusan" onchange="this.form.submit()">
            <option value="">Semua Jurusan</option><?= opsi_select($opsi['jurusan'], $f['jurusan']) ?>
          </select>
        </form>
        <?php if ($stat): ?>
          <p class="hint" style="margin-bottom:1rem">Total data terverifikasi: <strong><?= $stat['total'] ?></strong></p>
          <?= kartu_statistik($stat) ?>
          <h3 style="color:var(--text-dark);margin-bottom:1.5rem;border-bottom:1px solid #eee;padding-bottom:.5rem">Visualisasi Persentase</h3>
          <?= bar_statistik($stat) ?>
        <?php endif; ?>
      </div>

      <div id="cetak" class="card tab-content">
        <h2 class="card-header">Cetak Laporan Penelusuran</h2>
        <form method="get" class="filter-bar no-print"><input type="hidden" name="tab" value="cetak">
          <select name="tahun">
            <option value="">Semua Tahun</option><?= opsi_select($opsi['tahun'], $f['tahun']) ?>
          </select>
          <select name="jurusan">
            <option value="">Semua Jurusan</option><?= opsi_select($opsi['jurusan'], $f['jurusan']) ?>
          </select>
          <select name="kondisi">
            <option value="Semua">Semua Kondisi</option>
            <?php foreach (KONDISI as $k => $l) echo '<option value="' . $k . '"' . ($f['kondisi'] === $k ? ' selected' : '') . '>' . e($l) . '</option>'; ?>
          </select>
          <button class="btn btn-primary">Tampilkan</button>
          <button type="button" class="btn btn-primary btn-print" onclick="window.print()" style="margin-left:auto">🖨️ Cetak PDF</button>
        </form>
        <?php include __DIR__ . '/../laporan_partial.php'; ?>
      </div>
    </main>
  </div>
</body>

</html>