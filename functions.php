<?php
const KONDISI = [
  'bekerja' => 'Bekerja', 'kuliah' => 'Melanjutkan Pendidikan',
  'wirausaha' => 'Berwirausaha', 'mencari' => 'Mencari Pekerjaan',
];

function keterangan(array $r): string {
  switch ($r['kondisi']) {
    case 'kuliah':    return e($r['instansi']) . '<br>' . e($r['fakultas']) . ' - ' . e($r['prodi']);
    case 'bekerja':   return e($r['instansi']) . '<br>' . e($r['posisi']);
    case 'wirausaha': return e($r['instansi']) . '<br>Bidang: ' . e($r['bidang_usaha']);
    default:          return '-';
  }
}

// Membangun WHERE dinamis dari filter tahun/jurusan/kondisi/keyword
function filter_sql(array $f): array {
  $w = ["p.status = 'disetujui'"]; $p = [];
  if (!empty($f['tahun']))   { $w[] = 'u.tahun_lulus = ?'; $p[] = $f['tahun']; }
  if (!empty($f['jurusan'])) { $w[] = 'u.jurusan = ?';     $p[] = $f['jurusan']; }
  if (!empty($f['kondisi']) && $f['kondisi'] !== 'Semua') { $w[] = 'p.kondisi = ?'; $p[] = $f['kondisi']; }
  if (!empty($f['q'])) { $w[] = '(u.nama LIKE ? OR u.nisn LIKE ?)'; $p[] = '%'.$f['q'].'%'; $p[] = '%'.$f['q'].'%'; }
  return [implode(' AND ', $w), $p];
}

function data_alumni(PDO $pdo, array $f): array {
  [$w, $p] = filter_sql($f);
  $st = $pdo->prepare("SELECT u.nama,u.nisn,u.kontak,u.jurusan,u.tahun_lulus,p.*
                       FROM penelusuran p JOIN users u ON u.id = p.user_id
                       WHERE $w ORDER BY u.nama");
  $st->execute($p);
  return $st->fetchAll();
}

function statistik(PDO $pdo, array $f): array {
  [$w, $p] = filter_sql($f);
  $st = $pdo->prepare("SELECT p.kondisi, COUNT(*) n FROM penelusuran p
                       JOIN users u ON u.id = p.user_id WHERE $w GROUP BY p.kondisi");
  $st->execute($p);
  $hasil = array_fill_keys(array_keys(KONDISI), 0);
  foreach ($st->fetchAll() as $r) $hasil[$r['kondisi']] = (int)$r['n'];
  $total = array_sum($hasil);
  $persen = [];
  foreach ($hasil as $k => $n) $persen[$k] = $total ? round($n / $total * 100) : 0;
  return ['jumlah' => $hasil, 'persen' => $persen, 'total' => $total];
}

function daftar_filter(PDO $pdo): array {
  return [
    'tahun'   => $pdo->query("SELECT DISTINCT tahun_lulus FROM users WHERE role='alumni' AND tahun_lulus IS NOT NULL ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN),
    'jurusan' => $pdo->query("SELECT DISTINCT jurusan FROM users WHERE role='alumni' AND jurusan IS NOT NULL ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN),
  ];
}

function opsi_select(array $items, $dipilih = ''): string {
  $o = '';
  foreach ($items as $v) $o .= '<option value="'.e($v).'"'.($v == $dipilih ? ' selected' : '').'>'.e($v).'</option>';
  return $o;
}

const WARNA = [ // [latar, garis, teks]
  'kuliah'    => ['#e8f0fe', '#1a73e8', '#1a73e8'],
  'bekerja'   => ['#e6f4ea', '#34a853', '#188038'],
  'wirausaha' => ['#fef7e0', '#fbbc04', '#b06000'],
  'mencari'   => ['#fce8e6', '#ea4335', '#c5221f'],
];
function kartu_statistik(array $s): string {
  $o = '<div class="stats-grid">';
  foreach (['kuliah','bekerja','wirausaha','mencari'] as $k) {
    [$bg,$bd,$tx] = WARNA[$k];
    $o .= '<div class="stat-card" style="background:'.$bg.';border-top:4px solid '.$bd.'">'
        . '<h3 style="margin:0;font-size:2.5rem;color:'.$tx.'">'.$s['jumlah'][$k].'</h3>'
        . '<p style="margin:.5rem 0 0;color:#5f6368;font-weight:500">'.e(KONDISI[$k]).' ('.$s['persen'][$k].'%)</p></div>';
  }
  return $o . '</div>';
}
function bar_statistik(array $s): string {
  $o = '';
  foreach (['kuliah','bekerja','wirausaha','mencari'] as $k) {
    $o .= '<div style="margin-bottom:1.2rem"><div style="display:flex;justify-content:space-between;margin-bottom:.4rem;font-size:.95rem">'
        . '<strong>'.e(KONDISI[$k]).'</strong><span style="color:#5f6368;font-weight:bold">'.$s['persen'][$k].'% ('.$s['jumlah'][$k].')</span></div>'
        . '<div style="width:100%;background:#f1f3f4;border-radius:6px;height:16px"><div style="width:'.$s['persen'][$k].'%;background:'.WARNA[$k][1].';height:100%;border-radius:6px"></div></div></div>';
  }
  return $o;
}
function hitung_status(PDO $pdo): array {
  $h = ['menunggu'=>0,'disetujui'=>0,'ditolak'=>0];
  foreach ($pdo->query("SELECT status, COUNT(*) n FROM penelusuran GROUP BY status") as $r) $h[$r['status']] = (int)$r['n'];
  return $h;
}
function paginasi(int $total, int $hal, int $per, string $qs): string {
  $n = (int)ceil($total / $per); if ($n <= 1) return '';
  $o = '<div class="pager no-print">';
  for ($i = 1; $i <= $n; $i++) $o .= $i === $hal ? "<b>$i</b>" : '<a href="?'.e($qs).'&hal='.$i.'">'.$i.'</a>';
  return $o . '</div>';
}
function head_ui(): string {
  return '<link rel="stylesheet" href="'.BASE_URL.'assets/css/ui.css"><script src="'.BASE_URL.'assets/js/ui.js" defer></script>';
}
