<?php
session_start();
require_once 'koneksi.php';

// Ambil pesan error dari parameter
$error_msg = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'token_invalid':
            $error_msg = "Token akses dashboard Anda tidak valid atau rusak. Silakan laporkan keluhan di bawah ini.";
            break;
        case 'token_expired':
            $error_msg = "Token akses dashboard Anda telah kedaluwarsa. Silakan laporkan keluhan.";
            break;
        default:
            $error_msg = "Terjadi kesalahan pada token Anda. Silakan laporkan.";
    }
}

$success = '';
$errors = [];
$form_submitted = false;

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_submitted = true;
    $nama = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $pw = $_POST['pw'] ?? '';
    $konfirmasi_pw = $_POST['konfirmasi_pw'] ?? '';
    $keluhan = trim($_POST['keluhan'] ?? '');

    // Validasi
    if (empty($nama) || empty($nim) || empty($pw) || empty($konfirmasi_pw) || empty($keluhan)) {
        $errors[] = "Semua field wajib diisi.";
    } elseif ($pw !== $konfirmasi_pw) {
        $errors[] = "Password dan konfirmasi password tidak cocok.";
    } else {
        // Verifikasi NIM dan password ke database
        $stmt = $conn->prepare("SELECT pw FROM akun WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $errors[] = "NIM tidak terdaftar.";
        } else {
            $user = $result->fetch_assoc();
            if ($user['pw'] !== $pw) {
                $errors[] = "Password salah.";
            } else {
                // Valid, simpan keluhan ke database
                $insert = $conn->prepare("INSERT INTO keluhan_akun (nama, nim, keluhan, created_at) VALUES (?, ?, ?, NOW())");
                $insert->bind_param("sss", $nama, $nim, $keluhan);
                if ($insert->execute()) {
                    $success = "✅ Keluhan Anda berhasil dikirim. Tim kami akan segera menindaklanjuti.";
                } else {
                    $errors[] = "Gagal menyimpan keluhan. Silakan coba lagi.";
                }
                $insert->close();
            }
        }
        $stmt->close();
    }
}

// Buat tabel jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS keluhan_akun (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    keluhan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Keluhan Token - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Poppins', sans-serif; padding: 40px 20px; }
        .card { max-width: 600px; margin: auto; border-radius: 20px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .card-header { background: #1e293b; color: white; border-radius: 20px 20px 0 0; font-weight: 600; }
        .btn-primary { border-radius: 10px; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header text-center py-3">
        <h4>Form Pengaduan Token Dashboard</h4>
    </div>
    <div class="card-body">
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-warning"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php elseif ($form_submitted && !empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap *</label>
                <input type="text" name="nama" class="form-control" required maxlength="100">
            </div>
            <div class="mb-3">
                <label class="form-label">NIM *</label>
                <input type="text" name="nim" class="form-control" required maxlength="20">
            </div>
            <div class="mb-3">
                <label class="form-label">Password *</label>
                <input type="password" name="pw" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password *</label>
                <input type="password" name="konfirmasi_pw" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Keluhan Anda *</label>
                <textarea name="keluhan" class="form-control" rows="5" required placeholder="Jelaskan masalah token Anda..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary w-100">Kirim Keluhan</button>
        </form>
        <?php endif; ?>
        <div class="mt-3 text-center">
            <a href="login.php">← Kembali ke Login</a>
        </div>
    </div>
</div>
</body>
</html>