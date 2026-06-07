<?php
session_start();
require_once 'koneksi.php';

// ========== KEAMANAN HEADER ==========
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'");

// ========== RATE LIMITING (10 request / 60 detik) ==========
$max_requests = 10;
$window = 60;
if (!isset($_SESSION['nim_check_count'])) {
    $_SESSION['nim_check_count'] = 0;
    $_SESSION['nim_check_time'] = time();
}
if (time() - $_SESSION['nim_check_time'] > $window) {
    $_SESSION['nim_check_count'] = 0;
    $_SESSION['nim_check_time'] = time();
}
if ($_SESSION['nim_check_count'] >= $max_requests) {
    http_response_code(429);
    echo json_encode(['status' => 'rate_limited', 'message' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
    exit;
}

// ========== VALIDASI INPUT ==========
if (!isset($_GET['nim']) || trim($_GET['nim']) === '') {
    echo json_encode(['status' => 'invalid', 'message' => 'Parameter NIM diperlukan.']);
    exit;
}

$nim = trim($_GET['nim']);

// Validasi format: hanya angka, panjang 5-20
if (!preg_match('/^[0-9]{5,20}$/', $nim)) {
    echo json_encode(['status' => 'invalid', 'message' => 'Format NIM tidak valid. Harus angka 5-20 digit.']);
    exit;
}

// ========== CEK DATABASE ==========
try {
    $stmt = $conn->prepare("SELECT id FROM indentitas_lengkap WHERE nim = ?");
    if (!$stmt) {
        throw new Exception("Prepare statement gagal.");
    }
    $stmt->bind_param("s", $nim);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();

    $_SESSION['nim_check_count']++;

    echo json_encode([
        'status' => $exists ? 'exists' : 'available',
        'nim' => $nim
    ]);
} catch (Exception $e) {
    // Jangan tampilkan detail error ke client
    error_log("check_nim_identitas.php error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan server.']);
}