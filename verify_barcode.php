<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['encryption_key'])) {
    $_SESSION['encryption_key'] = bin2hex(random_bytes(32));
}
$key = $_SESSION['encryption_key'];

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['ciphertext'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
    exit;
}

$ciphertext = $input['ciphertext'];

// Pisahkan IV, ciphertext, HMAC
$parts = explode(':', $ciphertext);
if (count($parts) !== 3) {
    echo json_encode(['status' => 'invalid', 'message' => 'Format ciphertext salah']);
    exit;
}
[$iv, $ct, $hmac_received] = $parts;

// Verifikasi HMAC
$hmac_calculated = hash_hmac('sha256', $ct, $key);
if (!hash_equals($hmac_calculated, $hmac_received)) {
    echo json_encode(['status' => 'tampered', 'message' => 'Data telah dimodifikasi']);
    exit;
}

// Dekripsi
$cipher = hex2bin($ct);
$ivBin = hex2bin($iv);
$plaintext = openssl_decrypt($cipher, 'aes-256-cbc', hex2bin($key), OPENSSL_RAW_DATA, $ivBin);

if ($plaintext === false) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal mendekripsi']);
    exit;
}

$data = json_decode($plaintext, true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Data JSON tidak valid']);
    exit;
}

echo json_encode(['status' => 'valid', 'data' => $data]);