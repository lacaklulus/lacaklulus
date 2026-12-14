<?php
// Fungsi khusus mengirim kode OTP lewat SMTP.
// Instal dependensi terlebih dahulu: composer require phpmailer/phpmailer
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

function kirim_email_otp(string $email, string $nama, string $otp): void
{
    $pengaturan = require __DIR__ . '/smtp_config.php';

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $pengaturan['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $pengaturan['username'];
    $mail->Password = $pengaturan['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)$pengaturan['port'];
    $mail->CharSet = 'UTF-8';

    $mail->setFrom($pengaturan['from_email'], $pengaturan['from_name']);
    $mail->addAddress($email, $nama);
    $mail->isHTML(true);
    $mail->Subject = 'Kode OTP Verifikasi Email LacakLulus';

    $namaAman = htmlspecialchars($nama, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mail->Body = '<p>Halo, ' . $namaAman . '!</p>'
        . '<p>Gunakan kode berikut untuk memverifikasi email LacakLulus:</p>'
        . '<p style="font-size:28px;font-weight:bold;letter-spacing:5px">' . $otp . '</p>'
        . '<p>Kode berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.</p>'
        . '<p>Jika kamu tidak mendaftar, abaikan email ini.</p>';
    $mail->AltBody = "Halo, {$nama}!\nKode OTP LacakLulus: {$otp}\n"
        . "Kode berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.\n"
        . 'Jika kamu tidak mendaftar, abaikan email ini.';

    $mail->send(); // Jika gagal, PHPMailer melempar exception.
}
