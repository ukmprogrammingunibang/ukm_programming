<?php
session_start();
require_once 'koneksi.php';

// ========== VALIDASI TOKEN ==========
if (!isset($_SESSION['user_id'], $_GET['token']) || $_GET['token'] !== $_SESSION['dashboard_token']) {
    session_destroy();
    header('Location: login.php?error=token_invalid');
    exit();
}

// ========== MODE FALLBACK? ==========
$is_fallback = (isset($_GET['fallback']) && $_GET['fallback'] === '1');

if (!$is_fallback) {
    // Mode normal: hanya level 3 yang boleh
    if ((int)$_SESSION['tingkat'] !== 3) {
        header('Location: emergency.php?reason=akses_ilegal');
        exit();
    }
}

// ========== AMBIL DATA USER ==========
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM akun WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$nama = htmlspecialchars($user['nama']);
$nim  = $user['nim'];
$level = (int)$user['tingkat_status'];

// Pesan fallback
$fallback_message = '';
if ($is_fallback && isset($_SESSION['fallback_reason'])) {
    $fallback_message = $_SESSION['fallback_reason'];
    unset($_SESSION['fallback_reason']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard <?= $nama ?> - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f6f9; margin: 0; }
        .topbar { background: white; padding: 15px 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .content { padding: 20px; }
        .card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .footer { text-align: center; padding: 15px; color: #6c757d; }
    </style>
</head>
<body>
    <div class="topbar">
        <h4>Dashboard UKM Pemograman</h4>
        <div>
            <span><?= $nama ?> (<?= $nim ?>)</span>
            <a href="logout.php" class="btn btn-sm btn-outline-danger ms-3">Logout</a>
        </div>
    </div>
    <div class="content">
        <?php if ($fallback_message): ?>
            <div class="alert alert-warning">⚠️ <?= htmlspecialchars($fallback_message) ?></div>
            <p>Jika masalah berlanjut, hubungi administrator atau <a href="buat_akun_ukm_pemograman.php">buat akun baru</a>.</p>
        <?php endif; ?>

        <div class="card">
            <h5>👤 Informasi Pribadi</h5>
            <table class="table">
                <tr><td>NIM</td><td>: <?= $nim ?></td></tr>
                <tr><td>Nama</td><td>: <?= $nama ?></td></tr>
                <tr><td>Email</td><td>: <?= htmlspecialchars($user['email']) ?></td></tr>
                <tr><td>Telepon</td><td>: <?= htmlspecialchars($user['telepon']) ?></td></tr>
                <tr><td>Jurusan</td><td>: <?= htmlspecialchars($user['jurusan']) ?></td></tr>
                <tr><td>Semester</td><td>: <?= $user['semester'] ?></td></tr>
                <tr><td>Jabatan</td><td>: <?= htmlspecialchars($user['nama_jabatan'] ?: 'Anggota') ?></td></tr>
            </table>
        </div>

        <?php if (!$is_fallback): ?>
            <!-- Konten khusus anggota (level 3) -->
            <div class="row">
                <div class="col-md-4"><div class="card text-center"><h6>Poin Keaktifan</h6><h3>120</h3></div></div>
                <div class="col-md-4"><div class="card text-center"><h6>Pertemuan</h6><h3>8</h3></div></div>
                <div class="col-md-4"><div class="card text-center"><h6>Proyek Selesai</h6><h3>2</h3></div></div>
            </div>
            <div class="card mt-3">
                <h5>Pengumuman Terbaru</h5>
                <ul>
                    <li>📌 Pendaftaran lomba coding</li>
                    <li>📌 Jadwal mentoring pekan ini</li>
                </ul>
            </div>
        <?php else: ?>
            <p>Dashboard ini adalah versi universal. Fitur lengkap mungkin tersedia di dashboard khusus level Anda.</p>
        <?php endif; ?>
    </div>
    <div class="footer">&copy; 2025 UKM Pemograman Unibang</div>
</body>
</html>