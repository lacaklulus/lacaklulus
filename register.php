<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/otp_mailer.php';

$error = '';
$v = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach (['nama', 'nisn', 'email', 'kontak', 'jurusan', 'tahun_lulus'] as $k) {
        $v[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');

    if (!$v['nama'] || !$v['nisn'] || !$v['email'] || !$v['jurusan'] || !$v['tahun_lulus']) {
        $error = 'Nama, NISN, email, jurusan, dan tahun lulus wajib diisi.';
    } elseif (!preg_match('/^\d{10}$/', $v['nisn'])) {
        $error = 'NISN harus 10 digit angka.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!in_array($v['jurusan'], ['IPA', 'IPS', 'Bahasa'], true)) {
        $error = 'Pilihan jurusan tidak valid.';
    } elseif (!ctype_digit($v['tahun_lulus']) || (int)$v['tahun_lulus'] < 2000 || (int)$v['tahun_lulus'] > 2100) {
        $error = 'Tahun lulus harus antara 2000 sampai 2100.';
    } elseif (strlen($pw) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';
    } elseif ($pw !== $pw2) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = $pdo->prepare('SELECT 1 FROM users WHERE nisn = ? OR email = ? LIMIT 1');
        $cek->execute([$v['nisn'], $v['email']]);

        if ($cek->fetch()) {
            $error = 'NISN atau email sudah terdaftar.';
        } elseif (time() - (int)($_SESSION['otp_last_sent_at'] ?? 0) < 60) {
            $error = 'Tunggu 60 detik sejak pengiriman OTP sebelumnya sebelum meminta kode baru.';
        } else {
            $otp = (string)random_int(100000, 999999);

            try {
                // Akun BELUM dibuat. Data hanya disimpan sementara di session.
                kirim_email_otp($v['email'], $v['nama'], $otp);

                $_SESSION['pending_registration'] = [
                    'nama' => $v['nama'],
                    'nisn' => $v['nisn'],
                    'email' => $v['email'],
                    'kontak' => $v['kontak'],
                    'jurusan' => $v['jurusan'],
                    'tahun_lulus' => (int)$v['tahun_lulus'],
                    'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                    'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                    'otp_expires_at' => time() + 600, // 10 menit
                    'otp_attempts' => 0,
                ];
                $_SESSION['otp_last_sent_at'] = time();

                redirect('verifikasi_otp.php');
            } catch (Throwable $e) {
                error_log('Gagal mengirim email OTP LacakLulus: ' . $e->getMessage());
                $error = 'Kode OTP gagal dikirim. Periksa konfigurasi SMTP atau coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrasi Alumni - LacakLulus</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css">
  <?= head_ui() ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-container page-wide">
  <div class="logo-box"><div class="logo-icon"><i class="fas fa-graduation-cap"></i></div><h1 class="logo-title">Lacak<span>Lulus</span></h1><p class="logo-subtitle">Buat Akun Alumni LacakLulus</p></div>
  <?php if ($error): ?><div class="alert alert-err"><span><?= e($error) ?></span><button type="button" class="x">&times;</button></div><?php endif; ?>
  <div class="hint" style="margin-bottom:1rem">Setelah mengisi formulir, kami mengirim kode OTP ke email untuk memastikan alamat email aktif.</div>
  <form method="post"><?= csrf_field() ?>
    <div class="form-group"><label>Nama Lengkap</label><input class="form-control" name="nama" value="<?= e($v['nama'] ?? '') ?>" autocomplete="name" required></div>
    <div class="form-grid">
      <div class="form-group"><label>NISN</label><input class="form-control" name="nisn" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" value="<?= e($v['nisn'] ?? '') ?>" required><div class="hint">10 digit angka</div></div>
      <div class="form-group"><label>No. HP</label><input class="form-control" name="kontak" inputmode="tel" value="<?= e($v['kontak'] ?? '') ?>"></div>
    </div>
    <div class="form-group"><label>Email Aktif</label><input class="form-control" type="email" name="email" value="<?= e($v['email'] ?? '') ?>" autocomplete="email" required></div>
    <div class="form-grid">
      <div class="form-group"><label>Jurusan</label>
        <select class="form-control" name="jurusan" required><?= opsi_select(['IPA','IPS','Bahasa'], $v['jurusan'] ?? '') ?></select></div>
      <div class="form-group"><label>Tahun Lulus</label><input class="form-control" type="number" name="tahun_lulus" min="2000" max="2100" value="<?= e($v['tahun_lulus'] ?? date('Y')) ?>" required></div>
    </div>
    <div class="form-grid">
      <div class="form-group"><label>Kata Sandi</label>
        <div class="pw-wrap"><input class="form-control" type="password" name="password" data-meter="#meter" autocomplete="new-password" required><button type="button" class="pw-toggle">Lihat</button></div>
        <div class="pw-meter" id="meter"><span></span></div><div class="hint">Minimal 8 karakter</div></div>
      <div class="form-group"><label>Ulangi Kata Sandi</label>
        <div class="pw-wrap"><input class="form-control" type="password" name="password2" autocomplete="new-password" required><button type="button" class="pw-toggle">Lihat</button></div></div>
    </div>
    <button type="submit" class="btn-login">Daftar &amp; Kirim OTP</button>
  </form>
  <div class="register-box" style="margin-top:1.2rem">Sudah punya akun? <a href="login.php" class="register-link">Masuk</a></div>
  <div class="page-footer">&copy; LacakLulus &middot; SMA Negeri 1 Majene</div>
</div>
</body>
</html>
