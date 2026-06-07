<?php
session_start();
require_once 'koneksi.php';

// Hanya pengguna yang sudah login yang bisa mengakses gerbang ini
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Pastikan parameter ID diberikan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID identitas tidak ditemukan.'); window.location='indentitas_lengkap.php';</script>";
    exit;
}

$id_identitas = (int)$_GET['id'];

// Cek apakah data identitas ada
$stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
$stmt->bind_param("i", $id_identitas);
$stmt->execute();
$identitas = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$identitas) {
    echo "<script>alert('Data tidak ditemukan.'); window.location='indentitas_lengkap.php';</script>";
    exit;
}

$error = '';
$show_data = false;

// Proses form jika disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw_vvip = $_POST['pw_vvip'] ?? '';
    $konf_pw_vvip = $_POST['konfirmasi_pw_vvip'] ?? '';
    $pin_vvip = $_POST['pin_vvip'] ?? '';

    if (empty($pw_vvip) || empty($konf_pw_vvip) || empty($pin_vvip)) {
        $error = "Semua field wajib diisi.";
    } elseif ($pw_vvip !== $konf_pw_vvip) {
        $error = "Password VVIP dan konfirmasi tidak cocok.";
    } else {
        // Cocokkan dengan database show_vvip
        $stmt = $conn->prepare("SELECT * FROM show_vvip WHERE password_vvip = ? AND pin_vvip = ?");
        $stmt->bind_param("ss", $pw_vvip, $pin_vvip);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            // Akses diberikan
            $show_data = true;

            // Catat log akses
            $id_pengguna = $_SESSION['user_id'] ?? null;
            $nama_pengguna = $_SESSION['nama'] ?? 'Tidak diketahui';
            $nim_pengguna = $_SESSION['nim'] ?? '-';

            $stmt_log = $conn->prepare("INSERT INTO pengguna_show_vvip 
                (id_identitas, id_pengguna, nama_pengguna, nim_pengguna, foto_profil, nim, nama, jurusan, status_jabatan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_log->bind_param("iisssssss",
                $id_identitas,
                $id_pengguna,
                $nama_pengguna,
                $nim_pengguna,
                $identitas['foto'],
                $identitas['nim'],
                $identitas['nama_lengkap'],
                $identitas['jurusan'],
                $identitas['status_jabatan']
            );
            $stmt_log->execute();
            $stmt_log->close();
        } else {
            $error = "Password VVIP atau PIN salah.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Akses VVIP - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0a0a0a;
            --card-bg: #141414;
            --border-color: #2a2a2a;
            --accent: #00d4ff;
            --accent2: #7b2ff7;
            --text-primary: #e0e0e0;
            --text-secondary: #aaaaaa;
        }
        [data-bs-theme="light"] {
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --border-color: #dee2e6;
            --accent: #0d6efd;
            --accent2: #6f42c1;
            --text-primary: #212529;
            --text-secondary: #6c757d;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            margin: 0;
        }
        .card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            width: 100%;
            max-width: 550px;
            color: var(--text-primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .form-control {
            background-color: rgba(255,255,255,0.05);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 10px;
            padding: 10px 15px;
        }
        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.2rem rgba(0,212,255,0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none;
            border-radius: 30px;
            padding: 10px;
            font-weight: 600;
            color: white;
        }
        .btn-primary:hover { box-shadow: 0 0 20px rgba(0,212,255,0.6); color: white; }
        .sensitive-table td, .sensitive-table th { padding: 10px; border-color: var(--border-color); }
        .sensitive-table th { color: var(--accent); }
        .alert { border-radius: 10px; }
    </style>
</head>
<body>
<div class="card">
    <?php if (!$show_data): ?>
        <h3 class="text-center mb-4"><i class="fas fa-lock me-2"></i>Akses Data VVIP</h3>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Password VVIP</label>
                <input type="password" name="pw_vvip" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password VVIP</label>
                <input type="password" name="konfirmasi_pw_vvip" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">PIN VVIP</label>
                <input type="password" name="pin_vvip" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Buka Akses</button>
        </form>
        <div class="text-center mt-3">
            <a href="indentitas_lengkap.php" class="text-secondary">← Kembali</a>
        </div>
    <?php else: ?>
        <h3 class="text-center mb-4"><i class="fas fa-check-circle text-success me-2"></i>Data VVIP Terbuka</h3>
        <div class="text-center mb-3">
            <?php if ($identitas['foto']): ?>
                <img src="<?= htmlspecialchars($identitas['foto']) ?>" alt="Foto" style="width:80px; height:80px; border-radius:50%; object-fit:cover; border: 3px solid var(--accent);">
            <?php else: ?>
                <img src="https://via.placeholder.com/80" alt="No Foto" style="width:80px; height:80px; border-radius:50%;">
            <?php endif; ?>
            <h5 class="mt-2"><?= htmlspecialchars($identitas['nama_lengkap']) ?></h5>
            <span class="badge bg-<?= $identitas['tingkat_status']==0?'warning':($identitas['tingkat_status']==1?'info':'secondary') ?>">Level <?= $identitas['tingkat_status'] ?></span>
        </div>
        <table class="table table-bordered sensitive-table">
            <tr><th>NIM</th><td><?= htmlspecialchars($identitas['nim']) ?></td></tr>
            <tr><th>Nama</th><td><?= htmlspecialchars($identitas['nama_lengkap']) ?></td></tr>
            <tr><th>Email</th><td><?= htmlspecialchars($identitas['email']) ?></td></tr>
            <tr><th>Telepon</th><td><?= htmlspecialchars($identitas['telepon']) ?></td></tr>
            <tr><th>Jurusan</th><td><?= htmlspecialchars($identitas['jurusan']) ?></td></tr>
            <tr><th>Semester</th><td><?= $identitas['semester'] ?></td></tr>
            <tr><th>Kelompok</th><td><?= $identitas['kelompok'] ?></td></tr>
            <tr><th>Status</th><td><?= ucfirst($identitas['status_jabatan']) ?></td></tr>
            <tr><th>Jabatan</th><td><?= htmlspecialchars($identitas['nama_jabatan'] ?: '-') ?></td></tr>
            <tr><th>Password</th><td><?= htmlspecialchars($identitas['password']) ?></td></tr>
            <tr><th>Konfirmasi Password</th><td><?= htmlspecialchars($identitas['konfirmasi_password']) ?></td></tr>
            <?php if ($identitas['tingkat_status'] == 0): ?>
                <tr><th>Password Tingkat 0</th><td><?= htmlspecialchars($identitas['pw_tingkat0']) ?></td></tr>
                <tr><th>PIN</th><td><?= htmlspecialchars($identitas['pin']) ?></td></tr>
            <?php endif; ?>
        </table>
        <div class="text-center mt-3">
            <a href="indentitas_lengkap.php" class="btn btn-outline-accent">← Kembali ke Daftar</a>
        </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>