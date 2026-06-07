<?php
// Aktifkan error reporting untuk development (opsional)
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'koneksi.php';          // Pastikan koneksi database berhasil
header('Content-Type: application/json');

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'ID tidak diberikan']);
    exit;
}

$id = (int)$_GET['id'];

// Ambil data dari database menggunakan prepared statement
$stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Jika data tidak ditemukan
if (!$data) {
    echo json_encode(['status' => 'not_found']);
    exit;
}

// ========== MENENTUKAN JABATAN TERTINGGI ==========
// Mapping jabatan ke level (nilai terkecil = level tertinggi)
$jabatan_to_level = [
    'Ketua' => 0,
    'Divisi Pengembang' => 1,
    'Ketua Divisi Pengembang' => 1,
];

// Pecah nama_jabatan menjadi array
$jabatan_list = array_filter(explode(',', $data['nama_jabatan'] ?? ''));
$jabatan_tertinggi = '';
$level_tertinggi = 3; // Default level terendah

// Cari jabatan dengan level paling kecil (tertinggi)
foreach ($jabatan_list as $jab) {
    $jab = trim($jab);
    if (isset($jabatan_to_level[$jab]) && $jabatan_to_level[$jab] < $level_tertinggi) {
        $level_tertinggi = $jabatan_to_level[$jab];
        $jabatan_tertinggi = $jab;
    }
}

// Jika tidak ada yang terdeteksi, ambil jabatan pertama
if (empty($jabatan_tertinggi) && !empty($jabatan_list)) {
    $jabatan_tertinggi = $jabatan_list[0];
}

// ========== KIRIM DATA ==========
echo json_encode([
    'status' => 'found',
    'nama' => $data['nama_lengkap'],
    'nim' => $data['nim'],
    'jurusan' => $data['jurusan'],
    'status_jabatan' => $data['status_jabatan'] ?? 'anggota',
    'tingkat_status' => $data['tingkat_status'],
    'nama_jabatan_tertinggi' => $jabatan_tertinggi ?: '-',
    'foto' => $data['foto']
]);