<?php
// laporan_kegiatan.php - UKM Pemrograman UNICODE
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id_jadwal = isset($_GET['id_jadwal']) ? (int)$_GET['id_jadwal'] : 0;
$jadwal = $conn->query("SELECT * FROM jadwal_kegiatan WHERE id = $id_jadwal")->fetch_assoc();
if (!$jadwal) die("Jadwal tidak ditemukan.");

// Ambil kondisi ruangan saat ini (sebelum laporan) untuk dicatat sebagai kondisi_sebelum
$ruangan = $conn->query("SELECT * FROM cek_ruangan WHERE kode_ruangan = '{$jadwal['kode_ruangan']}'")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kondisi_sesudah = $_POST['kondisi_sesudah'];
    $catatan = $_POST['catatan'];
    $user_id = $_SESSION['user_id'];

    // Simpan laporan
    $stmt = $conn->prepare("INSERT INTO laporan_kegiatan (id_jadwal, user_id, kondisi_sebelum, kondisi_sesudah, catatan) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $id_jadwal, $user_id, $ruangan['kondisi'], $kondisi_sesudah, $catatan);
    $stmt->execute();

    // Update kondisi ruangan langsung jika laporan menyatakan kotor/belum bersih
    if (in_array($kondisi_sesudah, ['Kotor','Sedang Dibersihkan'])) {
        $conn->query("UPDATE cek_ruangan SET kondisi = 'Setelah Pakai' WHERE kode_ruangan = '{$jadwal['kode_ruangan']}'");
    }

    header("Location: cek_ruangan.php?msg=reported");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Laporan Kegiatan - UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
    <h2>Laporan Kegiatan</h2>
    <p>Kegiatan: <?= htmlspecialchars($jadwal['nama_kegiatan']) ?></p>
    <p>Tanggal: <?= $jadwal['tanggal_mulai'] ?> s/d <?= $jadwal['tanggal_selesai'] ?></p>
    <p>Kondisi Ruangan Sebelum: <strong><?= $ruangan['kondisi'] ?></strong></p>
    
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Kondisi Sesudah Kegiatan *</label>
            <select name="kondisi_sesudah" class="form-select" required>
                <option value="">Pilih</option>
                <option value="Bersih">Bersih</option>
                <option value="Kotor">Kotor</option>
                <option value="Sedang Dibersihkan">Sedang Dibersihkan</option>
                <option value="Siap Digunakan">Siap Digunakan</option>
                <option value="Normal">Normal</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Catatan</label>
            <textarea name="catatan" class="form-control"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kirim Laporan</button>
    </form>
</div>
</body>
</html>