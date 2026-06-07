<?php
session_start();
require 'koneksi.php';

$nim = mysqli_real_escape_string($conn, $_POST['nim']);

$query = mysqli_query($conn, "SELECT * FROM akun WHERE nim = '$nim'");
if (mysqli_num_rows($query) == 0) {
    $_SESSION['error'] = "NIM tidak terdaftar.";
    header('Location: index.php');
    exit();
}

$user = mysqli_fetch_assoc($query);
$level = (int)$user['tingkat_status'];

if ($level === 0) {
    // Level 0: cek pw + konfirmasi + pw_tingkat0 + pin
    $pw = mysqli_real_escape_string($conn, $_POST['pw']);
    $konfirmasi = mysqli_real_escape_string($conn, $_POST['konfirmasi_pw']);
    $pw0 = mysqli_real_escape_string($conn, $_POST['pw_tingkat0']);
    $pin = mysqli_real_escape_string($conn, $_POST['pin']);

    if ($pw !== $konfirmasi) {
        $_SESSION['error'] = "Password dan konfirmasi password tidak cocok.";
        header('Location: index.php');
        exit();
    }
    if ($user['pw'] !== $pw) {
        $_SESSION['error'] = "Password biasa salah.";
        header('Location: index.php');
        exit();
    }
    if ($user['pw_tingkat0'] !== $pw0 || $user['pin'] !== $pin) {
        $_SESSION['error'] = "Password tingkat 0 atau PIN salah.";
        header('Location: index.php');
        exit();
    }
    // sukses
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['nim'] = $user['nim'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['tingkat'] = $level;
    header('Location: dasboard_superadmin_tingkat0_vvip.php');
    exit();

} else {
    // Level 1,2,3: cek pw dan konfirmasi saja
    $pw = mysqli_real_escape_string($conn, $_POST['pw']);
    $konfirmasi = mysqli_real_escape_string($conn, $_POST['konfirmasi_pw']);

    if ($pw !== $konfirmasi) {
        $_SESSION['error'] = "Password dan konfirmasi password tidak cocok.";
        header('Location: index.php');
        exit();
    }
    if ($user['pw'] !== $pw) {
        $_SESSION['error'] = "Password salah.";
        header('Location: index.php');
        exit();
    }
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['nim'] = $user['nim'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['tingkat'] = $level;
    if ($level === 1) {
        header('Location: dasboard_superadmin.php');
    } elseif ($level === 2) {
        header('Location: dasbord_admin.php');
    } else {
        header('Location: dasbord.php');
    }
    exit();
}
?>