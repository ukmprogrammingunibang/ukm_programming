<?php
// guard.php
session_start();
if (!isset($_SESSION['nim']) || !isset($_SESSION['tingkat'])) {
    header('Location: index.php');
    exit;
}

// Daftar hak akses halaman => tingkat yang diizinkan
$page_access = [
    'dashboard_superadmin_tingkat0_vvip.php' => 0,
    'dasboard_superadmin.php' => 1,
    'dasbord_admin.php' => 2,
    'dasbord.php' => 3
];

$current_page = basename($_SERVER['PHP_SELF']);

if (isset($page_access[$current_page])) {
    $allowed_level = $page_access[$current_page];
    if ($_SESSION['tingkat'] != $allowed_level) {
        // Akses ilegal
        if (!isset($_SESSION['illegal_count'])) {
            $_SESSION['illegal_count'] = 1;
        } else {
            $_SESSION['illegal_count']++;
        }

        if ($_SESSION['illegal_count'] >= 2) {
            // Hancurkan sesi, redirect ke index
            session_unset();
            session_destroy();
            header('Location: index.php?msg=logout_illegal');
            exit;
        } else {
            // Redirect ke dashboard yang benar sesuai tingkat
            $redirect_pages = [
                0 => 'dashboard_superadmin_tingkat0_vvip.php',
                1 => 'dasboard_superadmin.php',
                2 => 'dasbord_admin.php',
                3 => 'dasbord.php'
            ];
            $correct_page = $redirect_pages[$_SESSION['tingkat']] ?? 'index.php';
            header("Location: $correct_page");
            exit;
        }
    }
} else {
    // Halaman tidak dikenal, redirect ke index
    header('Location: index.php');
    exit;
}
?>