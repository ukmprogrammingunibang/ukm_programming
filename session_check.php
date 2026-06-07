<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// $allowed_level harus didefinisikan di file pemanggil
if (!isset($allowed_level)) {
    // Jika tidak terdefinisi, fallback ke emergency
    header('Location: emergency.php?reason=level_tidak_didefinisikan');
    exit();
}

if ((int)$_SESSION['tingkat'] !== $allowed_level) {
    if (!isset($_SESSION['illegal_attempts'])) {
        $_SESSION['illegal_attempts'] = 1;
    } else {
        $_SESSION['illegal_attempts']++;
    }

    if ($_SESSION['illegal_attempts'] >= 2) {
        session_destroy();
        header('Location: login.php?error=blokir');
        exit();
    } else {
        // Redirect ke dashboard yang benar (gunakan redirect_dashboard.php biar aman)
        header('Location: redirect_dashboard.php?error=akses_ilegal');
        exit();
    }
}

// Reset counter jika akses sah
$_SESSION['illegal_attempts'] = 0;

// Setelah lolos proteksi, pastikan file dashboard ini sendiri ada (karena kita ada di dalamnya)
// Tidak perlu pengecekan lagi, karena kalau file tidak ada, kode ini tak akan dijalankan.
?>