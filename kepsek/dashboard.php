<?php
require __DIR__.'/../config.php'; require __DIR__.'/../functions.php';
require_role('kepsek');
$tab  = $_GET['tab'] ?? 'statistik';
$opsi = daftar_filter($pdo);
$f = ['tahun'=>$_GET['tahun'] ?? '', 'jurusan'=>$_GET['jurusan'] ?? '', 'kondisi'=>$_GET['kondisi'] ?? ''];
$stat  = statistik($pdo, $f);
$lapor = $tab === 'laporan' ? data_alumni($pdo, $f) : [];
?>
<!DOCTYPE html>
<html lang="id">
 
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Kepala Sekolah</title>

    <?= head_ui() ?>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/kepsek.css?v=4">
</head>

<body>
<input type="checkbox" id="sidebar-toggle" hidden>
<label for="sidebar-toggle" class="sidebar-overlay"></label>
<nav class="navbar"><label for="sidebar-toggle" class="hamburger">☰</label>
  <div class="navbar-brand">LacakLulus <span style="font-size:.85rem;font-weight:600;color:#bfdbfe">| Panel Pimpinan</span></div>
  <div class="user-info"><span><?= e($_SESSION['user']['nama']) ?></span>
    <a href="<?= BASE_URL ?>logout.php" class="btn-outline" style="border-radius:4px">Keluar</a></div></nav>
<div class="container">
  <input type="radio" name="tabs" id="tab-statistik" hidden <?= $tab==='statistik'?'checked':'' ?>>
  <input type="radio" name="tabs" id="tab-laporan"   hidden <?= $tab==='laporan'?'checked':'' ?>>
  <aside class="sidebar">
    <label for="tab-statistik" class="menu-item menu-statistik">📊 Dashboard Statistik</label>
    <label for="tab-laporan" class="menu-item menu-laporan">🖨️ Laporan Penelusuran</label>
  </aside>
  <main class="main-content">
    <div id="statistik" class="card tab-content">
      <h2 class="card-header">Ringkasan Kondisi Lulusan (Data Terverifikasi)</h2>
      <form method="get" class="filter-bar" style="margin-bottom:1.5rem"><input type="hidden" name="tab" value="statistik">
        <strong style="margin-right:1rem">Filter Data:</strong>
        <select name="tahun" onchange="this.form.submit()"><option value="">Tahun Kelulusan: Semua</option><?= opsi_select($opsi['tahun'], $f['tahun']) ?></select>
        <select name="jurusan" onchange="this.form.submit()"><option value="">Jurusan: Semua</option><?= opsi_select($opsi['jurusan'], $f['jurusan']) ?></select>
      </form>
      <?php if ($stat['total'] === 0): ?>
        <div class="empty"><span class="ico">📭</span>Belum ada data terverifikasi untuk filter ini.</div>
      <?php else: ?>
        <p class="hint" style="margin-bottom:1rem">Total data terverifikasi: <strong><?= $stat['total'] ?></strong></p>
        <?= kartu_statistik($stat) ?>
        <h3 style="margin-top:2rem;color:var(--text-dark)">Visualisasi Persentase</h3>
        <?= bar_statistik($stat) ?>
      <?php endif; ?>
    </div>

    <div id="laporan" class="card tab-content">
      <h2 class="card-header">Laporan Penelusuran Lulusan</h2>
      <form method="get" class="filter-bar no-print"><input type="hidden" name="tab" value="laporan">
        <select name="tahun"><option value="">Semua Tahun</option><?= opsi_select($opsi['tahun'], $f['tahun']) ?></select>
        <select name="jurusan"><option value="">Semua Jurusan</option><?= opsi_select($opsi['jurusan'], $f['jurusan']) ?></select>
        <select name="kondisi"><option value="Semua">Semua Kondisi</option>
          <?php foreach (KONDISI as $k=>$l) echo '<option value="'.$k.'"'.($f['kondisi']===$k?' selected':'').'>'.e($l).'</option>'; ?></select>
        <button class="btn btn-primary">Tampilkan</button>
        <button type="button" class="btn btn-primary" onclick="window.print()" style="margin-left:auto">🖨️ Cetak PDF</button>
      </form>
      <?php include __DIR__.'/../laporan_partial.php'; ?>
    </div>
  </main>
</div>
</body></html>
