<?php
session_start();
require_once 'koneksi.php';

// ========== KEAMANAN HEADER ==========
header("Content-Type: application/json; charset=UTF-8");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'");

// ========== RATE LIMITING (5 request / 60 detik) ==========
$max_requests = 5;
$window = 60;
if (!isset($_SESSION['akun_lookup_count'])) {
    $_SESSION['akun_lookup_count'] = 0;
    $_SESSION['akun_lookup_time'] = time();
}
if (time() - $_SESSION['akun_lookup_time'] > $window) {
    $_SESSION['akun_lookup_count'] = 0;
    $_SESSION['akun_lookup_time'] = time();
}
if ($_SESSION['akun_lookup_count'] >= $max_requests) {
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
if (!preg_match('/^[0-9]{5,20}$/', $nim)) {
    echo json_encode(['status' => 'invalid', 'message' => 'Format NIM tidak valid.']);
    exit;
}

// ========== AMBIL DATA (hanya kolom tertentu) ==========
try {
    $stmt = $conn->prepare("SELECT nama, email, telepon, jurusan, semester FROM akun WHERE nim = ?");
    if (!$stmt) {
        throw new Exception("Prepare statement gagal.");
    }
    $stmt->bind_param("s", $nim);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $_SESSION['akun_lookup_count']++;
        echo json_encode([
            'status' => 'found',
            'nama' => $row['nama'],
            'email' => $row['email'],
            'telepon' => $row['telepon'],
            'jurusan' => $row['jurusan'],
            'semester' => $row['semester']
        ]);
    } else {
        echo json_encode(['status' => 'not_found', 'message' => 'NIM tidak ditemukan di database akun.']);
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("get_akun_by_nim.php error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan server.']);
}