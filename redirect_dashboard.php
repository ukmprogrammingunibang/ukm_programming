<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$level = $_SESSION['tingkat'];
$redirect = '';
switch ($level) {
    case 0: $redirect = 'dasboard_superadmin_tingkat0_vvip.php'; break;
    case 1: $redirect = 'dasboard_superadmin.php'; break;
    case 2: $redirect = 'dasbord_admin.php'; break;
    case 3: $redirect = 'dasbord.php'; break;
    default: $redirect = 'emergency.php?reason=level_tidak_valid';
}
// Cek apakah file dashboard tujuan ada
if (!file_exists($redirect)) {
    $redirect = 'emergency.php?reason=file_hilang&tujuan=' . urlencode($redirect);
}
header('Location: ' . $redirect);
exit();