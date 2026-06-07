<?php
session_start();
require_once 'koneksi.php';

// Kunci enkripsi sama persis
define('SECRET_KEY', 'ukm_unicode_unibang_2024_!@#');
define('SECRET_IV', '1234567890abcdef');

function encryptIdentity($data) {
    $key = hash('sha256', SECRET_KEY);
    $iv = substr(hash('sha256', SECRET_IV), 0, 16);
    $plaintext = json_encode($data);
    $encrypted = openssl_encrypt($plaintext, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($encrypted);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) die("ID tidak valid.");

$stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) die("Data tidak ditemukan.");

$data = [
    'sn'   => 'SN-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT),
    'nama' => $row['nama_lengkap'],
    'nim'  => $row['nim'],
    'jurusan' => $row['jurusan'],
    'level'   => (int)$row['tingkat_status'],
    'jabatan' => $row['status_jabatan'],
];

$ciphertext = encryptIdentity($data);
// Tidak lagi generate PNG di server
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>QR Code Identitas (JS) - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        body { background: #0a0a0a; color: #e0e0e0; font-family: 'Poppins', sans-serif; padding: 30px; }
        .card { background: #141414; border: 1px solid #2a2a2a; border-radius: 20px; max-width: 550px; margin: 0 auto; }
        #qrCanvas { display: inline-block; border-radius: 12px; background: white; padding: 10px; box-shadow: 0 0 25px rgba(0,212,255,0.4); }
        .btn-accent { background: transparent; border: 1px solid #00d4ff; color: #00d4ff; border-radius: 25px; padding: 8px 20px; transition: 0.3s; cursor: pointer; font-size: 0.9rem; }
        .btn-accent:hover { background: #00d4ff; color: #000; }
        .btn-group-custom { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        .data-preview { background: #1a1a1a; border: 1px solid #333; border-radius: 10px; padding: 12px; margin-top: 15px; display: none; }
        .data-preview pre { color: #aaa; font-size: 0.85rem; margin: 0; white-space: pre-wrap; word-break: break-all; }
    </style>
</head>
<body>
<div class="card p-4 text-center">
    <h3><i class="fas fa-qrcode me-2"></i>QR Code Identitas</h3>
    <p class="mb-2"><strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong> (<?= $row['nim'] ?>)</p>

    <!-- Tempat QR akan dirender oleh JS -->
    <div id="qrCanvas"></div>

    <!-- Tombol Aksi -->
    <div class="btn-group-custom">
        <button class="btn btn-accent" onclick="downloadQR()"><i class="fas fa-download"></i> Unduh</button>
        <button class="btn btn-accent" onclick="printQR()"><i class="fas fa-print"></i> Cetak</button>
        <button class="btn btn-accent" onclick="togglePreview()"><i class="fas fa-eye"></i> Data</button>
    </div>

    <!-- Pratinjau Data -->
    <div class="data-preview" id="dataPreview">
        <strong>Ciphertext (terenkripsi):</strong>
        <pre id="cipherDisplay"></pre>
        <strong>Data Asli:</strong>
        <pre id="dataDisplay"></pre>
    </div>

    <hr>
    <a href="indentitas_lengkap.php" class="btn btn-outline-info">Kembali ke Daftar</a>
</div>

<script>
    // Data dari server
    const ciphertext = <?= json_encode($ciphertext) ?>;
    const rawData = <?= json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?>;

    // Generate QR Code secara instan di client
    new QRCode(document.getElementById("qrCanvas"), {
        text: ciphertext,
        width: 280,
        height: 280,
        colorDark: "#0a0a0a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.L  // level koreksi error rendah agar lebih kecil
    });

    // Fitur 1: Unduh QR sebagai PNG (dari canvas yang dibuat oleh qrcodejs)
    function downloadQR() {
        const canvas = document.querySelector("#qrCanvas canvas");
        if (!canvas) {
            alert("QR belum selesai dirender.");
            return;
        }
        const link = document.createElement('a');
        link.download = 'qr_identitas_<?= $row['nim'] ?>.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    }

    // Fitur 2: Cetak QR (buka window baru hanya dengan canvas)
    function printQR() {
        const canvas = document.querySelector("#qrCanvas canvas");
        if (!canvas) return;
        const printWindow = window.open('', '', 'width=600,height=600');
        printWindow.document.write(`
            <html>
            <head><title>Cetak QR Code</title>
            <style>
                body { display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: white; }
                img { max-width: 90%; }
            </style></head>
            <body><img src="${canvas.toDataURL('image/png')}" onload="window.print();window.close();"></body>
            </html>
        `);
        printWindow.document.close();
    }

    // Fitur 3: Pratinjau data
    function togglePreview() {
        const preview = document.getElementById('dataPreview');
        if (preview.style.display === 'none' || preview.style.display === '') {
            document.getElementById('cipherDisplay').textContent = ciphertext;
            document.getElementById('dataDisplay').textContent = JSON.stringify(rawData, null, 2);
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
    }
</script>
</body>
</html>