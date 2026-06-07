<?php
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

function response($status, $message = '', $extra = []) {
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

require_once 'koneksi.php';
if (!isset($conn) || $conn->connect_error) {
    response('error', 'Gagal terhubung ke database.');
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!$input) {
    response('error', 'Data tidak valid (JSON kosong atau salah format).');
}

if (empty($input['nama']) || empty($input['nim'])) {
    response('error', 'Nama dan NIM wajib diisi.');
}

$serial_number     = $input['serial_number'] ?? '';
$kode_barcode      = $input['kode_barcode'] ?? '';
$nama              = trim($input['nama']);
$nim               = trim($input['nim']);
$jurusan           = $input['jurusan'] ?? '';
$status_jabatan    = $input['status_jabatan'] ?? 'anggota';
$tingkat_status    = (int)($input['tingkat_status'] ?? 3);
$nama_jabatan      = $input['nama_jabatan_tertinggi'] ?? '';
$foto_profil       = $input['foto_profil'] ?? '';

if (!in_array($status_jabatan, ['anggota', 'pengurus'])) {
    $status_jabatan = 'anggota';
}

$stmt = $conn->prepare("INSERT INTO data_barcode 
    (serial_number, kode_barcode, nama, nim, jurusan, status_jabatan, tingkat_status, nama_jabatan_tertinggi, foto_profil) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    response('error', 'Gagal menyiapkan statement: ' . $conn->error);
}

$stmt->bind_param("sssssssss",
    $serial_number,
    $kode_barcode,
    $nama,
    $nim,
    $jurusan,
    $status_jabatan,
    $tingkat_status,
    $nama_jabatan,
    $foto_profil
);

if ($stmt->execute()) {
    response('success', 'Data barcode berhasil disimpan.', ['id' => $stmt->insert_id]);
} else {
    response('error', 'Gagal menyimpan: ' . $stmt->error);
}

$stmt->close();