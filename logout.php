
<?php
require 'config.php';

// Simpan peran sebelum session dihapus.
$wasAdmin = (
    ($_SESSION['user']['role'] ?? '') === 'bkk'
);

// Hapus token Ingat Saya.
remember_forget($pdo);

// Hapus session.
$_SESSION = [];
session_destroy();

// Arahkan ke halaman login yang sesuai.
redirect(
    $wasAdmin
        ? 'admin-login.php'
        : 'login.php'
);
