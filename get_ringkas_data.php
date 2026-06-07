<?php
require_once 'koneksi.php';
header('Content-Type: application/json');

$query = "SELECT 
    s.id, s.nim, s.nama_lengkap, s.status_jabatan, s.nama_jabatan, s.tingkat_status,
    s.poin_kehadiran, s.poin_kontribusi, s.poin_prestasi, s.poin_kas, s.poin_tugas_khusus, s.total_poin, s.id_lengkap,
    l.foto, l.email, l.telepon, l.jurusan
FROM indentitas_singkat s
LEFT JOIN indentitas_lengkap l ON s.id_lengkap = l.id
ORDER BY s.nim ASC";

$result = $conn->query($query);
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);