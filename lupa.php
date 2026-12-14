<?php
require 'config.php'; require_once __DIR__.'/functions.php';
$error = '';
$_SESSION['lupa_coba'] = $_SESSION['lupa_coba'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  if ($_SESSION['lupa_coba'] >= 5) $error = 'Terlalu banyak percobaan. Tutup browser lalu coba lagi nanti.';
  else {
    $nisn = trim($_POST['nisn'] ?? ''); $email = trim($_POST['email'] ?? ''); $thn = trim($_POST['tahun_lulus'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if (strlen($pw) < 8)       $error = 'Kata sandi baru minimal 8 karakter.';
    elseif ($pw !== $pw2)      $error = 'Konfirmasi kata sandi tidak cocok.';
    else {
      $st = $pdo->prepare("SELECT id FROM users WHERE role='alumni' AND nisn=? AND email=? AND tahun_lulus=?");
      $st->execute([$nisn, $email, $thn]);
      if ($u = $st->fetch()) {
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")->execute([$u['id']]);
        $_SESSION['lupa_coba'] = 0;
        flash('Kata sandi berhasil diubah. Silakan masuk.');
        redirect('login.php');
      }
      $_SESSION['lupa_coba']++;
      $error = 'Data tidak cocok dengan akun mana pun.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Kata Sandi - LacakLulus</title>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css">
<?= head_ui() ?><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body><div class="login-container page-wide">
  <div class="logo-box"><div class="logo-icon"><i class="fas fa-graduation-cap"></i></div><h1 class="logo-title">Lacak<span>Lulus</span></h1><p class="logo-subtitle">Pemulihan Akun LacakLulus</p></div>
  <p style="text-align:left;color:#5f6368;font-size:.9rem;margin-top:-1rem">Masukkan data yang Anda gunakan saat registrasi untuk membuktikan kepemilikan akun.</p>
  <?php if ($error): ?><div class="alert alert-err"><span><?= e($error) ?></span><button type="button" class="x">&times;</button></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>NISN</label><input class="form-control" name="nisn" inputmode="numeric" required></div>
      <div class="form-group"><label>Tahun Lulus</label><input class="form-control" type="number" name="tahun_lulus" required></div>
    </div>
    <div class="form-group"><label>Email terdaftar</label><input class="form-control" type="email" name="email" required></div>
    <div class="form-grid">
      <div class="form-group"><label>Kata Sandi Baru</label>
        <div class="pw-wrap"><input class="form-control" type="password" name="password" data-meter="#meter" required><button type="button" class="pw-toggle">Lihat</button></div>
        <div class="pw-meter" id="meter"><span></span></div></div>
      <div class="form-group"><label>Ulangi Kata Sandi</label>
        <div class="pw-wrap"><input class="form-control" type="password" name="password2" required><button type="button" class="pw-toggle">Lihat</button></div></div>
    </div>
    <button type="submit" class="btn-login">Ubah Kata Sandi</button>
  </form>
  <div class="register-box" style="margin-top:1.2rem"><a href="login.php" class="register-link">&larr; Kembali ke Login</a></div>
  <p class="hint" style="margin-top:1rem">Akun Admin/BKK dan Kepala Sekolah: hubungi administrator sistem.</p>
  <div class="page-footer">&copy; LacakLulus &middot; SMA Negeri 1 Majene</div>
</div></body></html>
