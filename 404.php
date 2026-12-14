<?php require 'config.php'; require_once __DIR__.'/functions.php'; http_response_code(404); ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Halaman Tidak Ditemukan - LacakLulus</title>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css"><?= head_ui() ?></head>
<body style="display:block;background:#f0f2f5">
<div class="state-box">
  <h1>404</h1>
  <h2 style="margin:.5rem 0">Halaman tidak ditemukan</h2>
  <p style="color:#5f6368">Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
  <a href="<?= BASE_URL ?>index.php" class="btn-login" style="display:inline-block;width:auto;padding:.8rem 2rem;text-decoration:none">Kembali ke Beranda</a>
</div></body></html>
