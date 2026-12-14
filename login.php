
<?php
require __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Jika pengguna sudah login, arahkan ke dashboard berdasarkan role.
if (
    !empty($_SESSION['user']['role']) &&
    isset(DASHBOARD[$_SESSION['user']['role']])
) {
    redirect(DASHBOARD[$_SESSION['user']['role']]);
}

$error = '';
$username = '';
$identifierError = '';
$passwordError = '';

// Batasi percobaan login maksimal 5 kali dalam 15 menit per sesi.
$now = time();

$_SESSION['login_failed_attempts'] = array_values(
    array_filter(
        $_SESSION['login_failed_attempts'] ?? [],
        static fn($timestamp) => (int) $timestamp > $now - 900
    )
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Periksa CSRF token.
    csrf_check();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // Periksa batas percobaan login.
    if (count($_SESSION['login_failed_attempts']) >= 5) {

        $error = 'Terlalu banyak percobaan login. Coba lagi setelah 15 menit.';

    }

    // Jika kedua kolom kosong.
    elseif ($username === '' && $password === '') {

        $identifierError = 'Email/NISN/NIP wajib diisi.';
        $passwordError = 'Password wajib diisi.';

        $error = 'Email/NISN/NIP dan password belum diisi.';

    }

    // Jika identitas kosong.
    elseif ($username === '') {

        $identifierError = 'Email/NISN/NIP wajib diisi.';

        $error = 'Email/NISN/NIP belum diisi.';

    }

    // Jika password kosong.
    elseif ($password === '') {

        $passwordError = 'Password wajib diisi.';

        $error = 'Password belum diisi.';

    }

    else {

        // Cari akun berdasarkan email, NISN, atau NIP.
        // Berlaku untuk Alumni, Admin BKK, dan Kepala Sekolah.
        $st = $pdo->prepare(
            "SELECT id, nama, email, nisn, nip, password, role
             FROM users
             WHERE email = ? OR nisn = ? OR nip = ?
             LIMIT 1"
        );

        $st->execute([
            $username,
            $username,
            $username
        ]);

        $user = $st->fetch();

        // ==========================================
        // KONDISI 1: EMAIL / NISN / NIP TIDAK DITEMUKAN
        // ==========================================
        if (!$user) {

            // Hanya tandai identitas yang salah.
            // Password tidak dapat diperiksa tanpa akun.
            $identifierError = 'Email/NISN/NIP yang dimasukkan salah.';

            $passwordError = '';

            $error = 'Email/NISN/NIP yang dimasukkan salah.';

        }

        // ==========================================
        // KONDISI 2: IDENTITAS BENAR, PASSWORD SALAH
        // ==========================================
        elseif (!password_verify($password, $user['password'])) {

            // Identitas ditemukan, tetapi password tidak cocok.
            $identifierError = '';

            $passwordError = 'Password yang dimasukkan salah.';

            $error = 'Password yang dimasukkan salah.';

        }

        // ==========================================
        // KONDISI 3: IDENTITAS DAN PASSWORD BENAR
        // ==========================================
        else {

            // Pastikan role memiliki dashboard.
            if (!isset(DASHBOARD[$user['role']])) {

                $error = 'Role akun tidak valid. Hubungi administrator.';

            } else {

                // Regenerasi session untuk keamanan.
                session_regenerate_id(true);

                // Simpan informasi pengguna ke session.
                $_SESSION['user'] = [
                    'id'   => (int) $user['id'],
                    'nama' => $user['nama'],
                    'role' => $user['role'],
                ];

                // Hapus riwayat kegagalan login.
                unset($_SESSION['login_failed_attempts']);

                // Proses fitur Ingat Saya.
                if (!empty($_POST['ingat'])) {
                    remember_login($pdo, (int) $user['id']);
                }

                // Arahkan ke dashboard sesuai role.
                redirect(DASHBOARD[$user['role']]);
            }
        }
    }

    // Catat kegagalan login.
    if (
        $error !== '' &&
        count($_SESSION['login_failed_attempts']) < 5
    ) {
        $_SESSION['login_failed_attempts'][] = $now;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - LacakLulus</title>

    <?= head_ui() ?>

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>assets/css/login.css?v=login-unified-2"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >
</head>

<body>

<div class="background">
    <div class="circle circle-one"></div>
    <div class="circle circle-two"></div>
</div>

<div class="login-container">

    <div class="logo-box">

        <div class="logo-icon">
            <i class="fas fa-graduation-cap"></i>
        </div>

        <h1 class="logo-title">
            Lacak<span>Lulus</span>
        </h1>

        <p class="logo-subtitle">
            Sistem Informasi Penelusuran Lulusan
        </p>

    </div>

    <div class="welcome">

        <h2>Selamat Datang!</h2>

        <p>
            Masuk sebagai Alumni, Admin BKK, atau Kepala Sekolah.
        </p>

    </div>

    <?= flash() ?>

    <?php if ($error !== ''): ?>

        <div class="alert alert-err" role="alert">

            <i class="fas fa-circle-exclamation"></i>

            <span><?= e($error) ?></span>

            <button
                type="button"
                class="x"
                aria-label="Tutup pesan"
            >
                &times;
            </button>

        </div>

    <?php endif; ?>

    <form method="post" novalidate>

        <?= csrf_field() ?>

        <!-- EMAIL / NISN / NIP -->
        <div class="form-group">

            <label for="username">
                Email / NISN / NIP
            </label>

            <div class="input-wrapper <?= $identifierError !== '' ? 'input-invalid' : '' ?>">

                <i class="fas fa-user"></i>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan Email, NISN, atau NIP"
                    autocomplete="username"
                    value="<?= e($username) ?>"
                    aria-invalid="<?= $identifierError !== '' ? 'true' : 'false' ?>"
                    required
                >

            </div>

            <?php if ($identifierError !== ''): ?>

                <small class="field-error">
                    <?= e($identifierError) ?>
                </small>

            <?php endif; ?>

        </div>

        <!-- PASSWORD -->
        <div class="form-group">

            <label for="password">
                Kata Sandi
            </label>

            <div class="input-wrapper <?= $passwordError !== '' ? 'input-invalid' : '' ?>">

                <i class="fas fa-lock"></i>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    aria-invalid="<?= $passwordError !== '' ? 'true' : 'false' ?>"
                    required
                >

                <button
                    type="button"
                    class="login-eye-button"
                    id="togglePassword"
                    aria-label="Lihat atau sembunyikan password"
                >

                    <i class="fas fa-eye"></i>

                </button>

            </div>

            <?php if ($passwordError !== ''): ?>

                <small class="field-error">
                    <?= e($passwordError) ?>
                </small>

            <?php endif; ?>

        </div>

        <!-- PASSWORD UTILITIES -->
        <div class="password-utils">

            <label class="remember-me">

                <input
                    type="checkbox"
                    name="ingat"
                    value="1"
                    <?= !empty($_POST['ingat']) ? 'checked' : '' ?>
                >

                <span>Ingat Saya</span>

            </label>

            <a href="<?= BASE_URL ?>lupa.php">
                Lupa Kata Sandi?
            </a>

        </div>

        <!-- LOGIN BUTTON -->
        <button type="submit" class="btn-login">

            Masuk ke Sistem

            <i class="fas fa-arrow-right"></i>

        </button>

    </form>

    <!-- REGISTER -->
    <div class="register-box" style="margin-top:20px">

        Belum memiliki akun?

        <a href="<?= BASE_URL ?>register.php">
            Registrasi Akun
        </a>

    </div>

    <!-- INFORMASI ROLE -->
    <?php if (TAMPILKAN_INFO_MOCKUP): ?>

        <div class="mockup-notice">

            <div class="notice-title">

                <i class="fas fa-circle-info"></i>

                Informasi Sistem

            </div>

            <p>
                Seluruh pengguna masuk melalui satu halaman login.
                Sistem akan mengarahkan pengguna ke dashboard
                sesuai perannya.
            </p>

            <div class="role-list">

                <span class="role alumni">
                    Alumni
                </span>

                <span class="role admin">
                    Admin BKK
                </span>

                <span class="role kepsek">
                    Kepala Sekolah
                </span>

            </div>

        </div>

    <?php endif; ?>

    <!-- FOOTER -->
    <div class="page-footer">

        &copy; <?= date('Y') ?> LacakLulus

        <span>•</span>

        SMA Negeri 1 Majene

    </div>

</div>

<script>

// Tampilkan atau sembunyikan password.
document.getElementById('togglePassword').addEventListener('click', function () {

    const password = document.getElementById('password');

    const icon = this.querySelector('i');

    const showing = password.type === 'password';

    password.type = showing ? 'text' : 'password';

    icon.classList.toggle('fa-eye', !showing);

    icon.classList.toggle('fa-eye-slash', showing);

});

// Tombol tutup notifikasi.
document.querySelectorAll('.alert .x').forEach(function (button) {

    button.addEventListener('click', function () {

        const alert = this.closest('.alert');

        if (alert) {
            alert.remove();
        }

    });

});

</script>

</body>
</html>
