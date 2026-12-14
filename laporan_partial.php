
<?php
/*
 * LACAKLULUS - LAPORAN PENELUSURAN
 *
 * File ini digunakan oleh:
 * - admin/dashboard.php
 * - kepsek/dashboard.php
 *
 * Variabel yang dibutuhkan:
 * $pdo, $f, dan $lapor
 */

// Siapkan filter jika belum tersedia.
if (!isset($f) || !is_array($f)) {
    $f = [];
}

$f += [
    'q'       => '',
    'tahun'   => '',
    'jurusan' => '',
    'kondisi' => ''
];

// Ambil data apabila $lapor belum tersedia.
if (!isset($lapor) || !is_array($lapor)) {
    $lapor = data_alumni($pdo, $f);
}
?>

<!-- KOP SURAT -->
<div class="kop-surat">

    <h3>PEMERINTAH PROVINSI SULAWESI BARAT</h3>

    <h2>SMA NEGERI 1 MAJENE</h2>

    <p style="font-size:.9rem">
        Jl. Pendidikan No. 1, Majene,
        Sulawesi Barat. Kode Pos: 91412
    </p>

    <hr style="border:1px solid black;margin-top:10px">

    <h3 style="margin-top:15px">
        LAPORAN PENELUSURAN LULUSAN (TRACER STUDY)
    </h3>

    <p style="margin-top:5px">
        Tahun Lulusan:
        <?= e($f['tahun'] ?: 'Semua') ?>

        | Jurusan:
        <?= e($f['jurusan'] ?: 'Semua') ?>
    </p>

</div>

<!-- TABEL LAPORAN -->
<div class="table-wrap">

    <table>

        <thead>
            <tr>
                <th>No</th>
                <th>Nama Lengkap</th>
                <th>NISN</th>
                <th>Kondisi Saat Ini</th>
                <th>Keterangan / Rincian</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($lapor as $i => $r): ?>

                <tr>

                    <td style="text-align:center">
                        <?= $i + 1 ?>
                    </td>

                    <td>
                        <?= e($r['nama']) ?>
                    </td>

                    <td style="text-align:center">
                        <?= e($r['nisn']) ?>
                    </td>

                    <td>
                        <?= e(KONDISI[$r['kondisi']] ?? '-') ?>
                    </td>

                    <td>
                        <?= keterangan($r) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (!$lapor): ?>

                <tr>
                    <td colspan="5" style="text-align:center">
                        Tidak ada data.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>
