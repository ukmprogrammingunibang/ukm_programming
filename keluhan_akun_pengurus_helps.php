<?php
session_start();
require_once 'koneksi.php';

// Hanya level 0 atau 1 yang boleh mengakses
if (!isset($_SESSION['tingkat']) || ($_SESSION['tingkat'] !== 0 && $_SESSION['tingkat'] !== 1)) {
    header('Location: login.php?error=forbidden');
    exit;
}

// Buat tabel jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS keluhan_akun (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    keluhan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Ambil semua keluhan
$result = $conn->query("SELECT * FROM keluhan_akun ORDER BY created_at DESC");
$keluhan_list = [];
while ($row = $result->fetch_assoc()) {
    $keluhan_list[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Keluhan Akun - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: 'Poppins', sans-serif; padding: 40px 20px; }
        .card { border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); height: 100%; }
        .card-header { background: #0d6efd; color: white; font-weight: 600; border-radius: 16px 16px 0 0; }
        .keluhan-text { font-size: 0.95rem; }
        h1 { font-weight: 700; margin-bottom: 30px; color: #1e293b; }
        .row-cols-1 { --bs-gutter-y: 1.5rem; }
    </style>
</head>
<body>
<div class="container">
    <h1>📋 Daftar Keluhan Akun Token</h1>

    <?php if (count($keluhan_list) > 0): ?>
    <div class="row row-cols-1 row-cols-md-4 g-4">
        <?php foreach ($keluhan_list as $k): ?>
        <div class="col">
            <div class="card h-100">
                <div class="card-header">
                    <?= htmlspecialchars($k['nama']) ?>
                </div>
                <div class="card-body">
                    <p><strong>NIM:</strong> <?= htmlspecialchars($k['nim']) ?></p>
                    <p class="keluhan-text"><?= nl2br(htmlspecialchars($k['keluhan'])) ?></p>
                </div>
                <div class="card-footer text-muted">
                    <?= date('d M Y H:i', strtotime($k['created_at'])) ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="alert alert-info">Belum ada keluhan masuk.</div>
    <?php endif; ?>

    <div class="mt-4 text-center">
        <a href="dasbord_superadmin.php?token=<?= $_SESSION['dashboard_token'] ?? '' ?>" class="btn btn-secondary">Kembali ke Dashboard</a>
    </div>
</div>
</body>
</html>