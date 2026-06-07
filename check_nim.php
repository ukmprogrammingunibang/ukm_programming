<?php
session_start();
require 'koneksi.php';

// Rate limit: maks 5 request dalam 2 menit
$max_requests = 5;
$window = 120;
if (!isset($_SESSION['nim_check_count'], $_SESSION['nim_check_time'])) {
    $_SESSION['nim_check_count'] = 0;
    $_SESSION['nim_check_time'] = time();
}

// Reset jika jendela waktu habis
if (time() - $_SESSION['nim_check_time'] > $window) {
    $_SESSION['nim_check_count'] = 0;
    $_SESSION['nim_check_time'] = time();
}

if ($_SESSION['nim_check_count'] >= $max_requests) {
    echo json_encode(['status' => 'rate_limited']);
    exit();
}

if (isset($_POST['nim'])) {
    $nim = mysqli_real_escape_string($conn, $_POST['nim']);
    $result = mysqli_query($conn, "SELECT * FROM akun WHERE nim = '$nim'");
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        echo json_encode([
            'status' => 'found',
            'tingkat' => (int)$user['tingkat_status'],
            'nama' => $user['nama']
        ]);
    } else {
        echo json_encode(['status' => 'not_found']);
    }
    // Tambah hitungan
    $_SESSION['nim_check_count']++;
} else {
    echo json_encode(['status' => 'invalid']);
}
?>