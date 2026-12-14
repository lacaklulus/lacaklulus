<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/otp_mailer.php';

if (empty($_SESSION['pending_registration']) || !is_array($_SESSION['pending_registration'])) {
    flash('Silakan isi formulir pendaftaran terlebih dahulu.');
    redirect('register.php');
}

$error = '';
$sukses = '';
$pending = &$_SESSION['pending_registration'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'verifikasi') {
        $otp = trim((string)($_POST['otp'] ?? ''));

        if (!preg_match('/^\d{6}$/', $otp)) {
            $error = 'Masukkan 6 digit kode OTP.';
        } elseif (time() > (int)$pending['otp_expires_at']) {
            $error = 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang.';
        } elseif ((int)$pending['otp_attempts'] >= 5) {
            $error = 'Terlalu banyak percobaan. Silakan kirim ulang kode OTP.';
        } elseif (!password_verify($otp, $pending['otp_hash'])) {
            $pending['otp_attempts']++;
            $error = 'Kode OTP salah. Silakan periksa email.';
        } else {
            try {
                // Periksa ulang karena data mungkin sudah didaftarkan oleh proses lain.
                $cek = $pdo->prepare('SELECT 1 FROM users WHERE nisn = ? OR email = ? LIMIT 1');
                $cek->execute([$pending['nisn'], $pending['email']]);

                if ($cek->fetch()) {
                    unset($_SESSION['pending_registration']);
                    $error = 'NISN atau email sudah digunakan. Silakan daftar ulang.';
                } else {
                    $sql = "INSERT INTO users
                            (nama, nisn, email, kontak, jurusan, tahun_lulus, password, role, email_verified_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'alumni', NOW())";
                    $pdo->prepare($sql)->execute([
                        $pending['nama'],
                        $pending['nisn'],
                        $pending['email'],
                        $pending['kontak'],
                        $pending['jurusan'],
                        $pending['tahun_lulus'],
                        $pending['password_hash'],
                    ]);

                    unset($_SESSION['pending_registration']);
                    flash('Email berhasil diverifikasi. Registrasi berhasil, silakan masuk.');
                    redirect('login.php');
                }
            } catch (PDOException $e) {
                error_log('Gagal menyimpan alumni setelah OTP: ' . $e->getMessage());
                $error = 'Akun belum dapat disimpan. Periksa database atau coba lagi.';
            }
        }
    } elseif ($aksi === 'kirim_ulang') {
        $selisih = time() - (int)($_SESSION['otp_last_sent_at'] ?? 0);
        if ($selisih < 60) {
            $error = 'Tunggu ' . (60 - $selisih) . ' detik sebelum meminta OTP lagi.';
        } else {
            $otpBaru = (string)random_int(100000, 999999);
            try {
                kirim_email_otp($pending['email'], $pending['nama'], $otpBaru);
                $pending['otp_hash'] = password_hash($otpBaru, PASSWORD_DEFAULT);
                $pending['otp_expires_at'] = time() + 600;
                $pending['otp_attempts'] = 0;
                $_SESSION['otp_last_sent_at'] = time();
                $sukses = 'Kode OTP baru sudah dikirim ke email.';
            } catch (Throwable $e) {
                error_log('Gagal kirim ulang OTP LacakLulus: ' . $e->getMessage());
                $error = 'Kode OTP belum dapat dikirim ulang. Coba lagi nanti.';
            }
        }
    } else {
        $error = 'Tindakan tidak dikenali.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verifikasi Email - LacakLulus</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css">
  <?= head_ui() ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-container">
  <div class="logo-box">
    <div class="logo-icon"><i class="fas fa-envelope-open-text"></i></div>
    <h1 class="logo-title">Verifikasi <span>Email</span></h1>
    <p class="logo-subtitle">Kami telah mengirim kode OTP ke <strong><?= e($pending['email'] ?? '') ?></strong></p>
  </div>
  <?php if ($error): ?><div class="alert alert-err"><span><?= e($error) ?></span></div><?php endif; ?>
  <?php if ($sukses): ?><div class="alert"><span><?= e($sukses) ?></span></div><?php endif; ?>
  <p class="hint" style="margin-bottom:1rem">Masukkan 6 digit kode OTP dari email. Kode berlaku selama 10 menit. Periksa folder Spam jika belum terlihat.</p>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="verifikasi">
    <div class="form-group">
      <label for="otp">Kode OTP</label>
      <input class="form-control" id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Masukkan 6 angka" required autofocus>
    </div>
    <button class="btn-login" type="submit">Verifikasi &amp; Buat Akun</button>
  </form>
  <form method="post" style="margin-top:1rem">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="kirim_ulang">
    <button type="submit" class="btn-login" style="background:#475569">Kirim Ulang OTP</button>
  </form>
  <div class="register-box" style="margin-top:1.2rem"><a href="register.php" class="register-link">Ganti email / ulangi pendaftaran</a></div>
  <div class="page-footer">&copy; LacakLulus &middot; SMA Negeri 1 Majene</div>
</div>
</body>
</html>
