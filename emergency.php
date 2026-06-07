<?php
session_start();
$reason = $_GET['reason'] ?? 'tidak_diketahui';
$pesan = 'Terjadi kesalahan.';
if ($reason === 'token_invalid') $pesan = 'Token akses tidak valid. Silakan login kembali.';
if (isset($_SESSION['user_id'])) {
    $pesan .= '<br>Anda masih login sebagai ' . htmlspecialchars($_SESSION['nama']) . '.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Darurat - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex justify-content-center align-items-center" style="min-height:100vh; background:#f8f9fa;">
    <div class="card p-4 shadow text-center" style="max-width:500px;">
        <h3 class="text-danger">⚠️ Keadaan Darurat</h3>
        <p><?= $pesan ?></p>
        <a href="login.php" class="btn btn-primary">Kembali ke Login</a>
    </div>
</body>
</html>