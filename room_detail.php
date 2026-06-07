<?php
require_once 'koneksi.php';
// Halaman ini dapat diakses oleh siapapun (publik)

$kode = $_GET['kode'] ?? '';

// Jika request AJAX (realtime), return JSON
if (isset($_GET['ajax']) && !empty($kode)) {
    header('Content-Type: application/json');
    $stmt = $conn->prepare("SELECT * FROM cek_ruangan WHERE kode_ruangan = ?");
    $stmt->bind_param("s", $kode);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        http_response_code(404);
        echo json_encode(["error" => "Ruangan tidak ditemukan"]);
    }
    $stmt->close();
    exit;
}

// Tampilan normal
$room = null;
if (!empty($kode)) {
    $stmt = $conn->prepare("SELECT * FROM cek_ruangan WHERE kode_ruangan = ?");
    $stmt->bind_param("s", $kode);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $room = $res->fetch_assoc();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Ruangan <?= htmlspecialchars($kode) ?> - UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #050510;
            --surface: rgba(20,20,40,0.95);
            --border: #2a2a4a;
            --accent: #00e5ff;
            --accent2: #b92eff;
            --text: #e0e0f0;
            --text2: #9090b0;
            --glow: 0 0 30px rgba(0,229,255,0.4);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            background-image: radial-gradient(circle at 50% 0%, #0a0a2e, #000010);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            backdrop-filter: blur(5px);
            margin: 0;
        }
        .card-futuristic {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 40px 30px;
            max-width: 700px;
            width: 100%;
            box-shadow: var(--glow), inset 0 0 20px rgba(0,229,255,0.05);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .card-futuristic::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, var(--accent), transparent, var(--accent2), transparent);
            animation: rotate 10s linear infinite;
            opacity: 0.1;
            z-index: -1;
        }
        @keyframes rotate {
            100% { transform: rotate(360deg); }
        }
        .title {
            font-family: 'Orbitron', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 30px;
            letter-spacing: 2px;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .detail-table td {
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-size: 1rem;
        }
        .detail-table td:first-child {
            font-weight: 600;
            color: var(--accent);
            width: 40%;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }
        .detail-table tr:last-child td {
            border-bottom: none;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 20px;
            border-radius: 50px;
            font-weight: 600;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }
        .status-tersedia {
            background: rgba(0,200,100,0.15);
            color: #00e676;
            border: 1px solid #00e676;
        }
        .status-tidak {
            background: rgba(255,100,100,0.15);
            color: #ff5252;
            border: 1px solid #ff5252;
        }
        .realtime-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.85rem;
            color: var(--text2);
            margin-bottom: 20px;
        }
        .pulse-dot {
            width: 10px;
            height: 10px;
            background: #00e676;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0,230,118,0.7); }
            70% { box-shadow: 0 0 0 10px rgba(0,230,118,0); }
            100% { box-shadow: 0 0 0 0 rgba(0,230,118,0); }
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 30px;
            border-radius: 50px;
            border: 2px solid var(--accent);
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-back:hover {
            background: var(--accent);
            color: #000;
            box-shadow: 0 0 20px var(--accent);
        }
        .footer-text {
            text-align: center;
            margin-top: 20px;
            font-size: 0.8rem;
            color: var(--text2);
        }
        .error-box {
            text-align: center;
            padding: 50px;
        }
        .error-box i {
            font-size: 4rem;
            color: #ff5252;
            margin-bottom: 20px;
            display: block;
        }
    </style>
</head>
<body>

<?php if ($room): ?>
<div class="card-futuristic">
    <h1 class="title"><?= htmlspecialchars($room['nama_ruangan']) ?></h1>
    <div class="realtime-indicator">
        <span class="pulse-dot"></span> Data diperbarui otomatis setiap 5 detik
    </div>
    <table class="detail-table" id="roomData">
        <tr><td>Kode</td><td><?= htmlspecialchars($room['kode_ruangan']) ?></td></tr>
        <tr><td>Nama</td><td><?= htmlspecialchars($room['nama_ruangan']) ?></td></tr>
        <tr><td>Tempat</td><td><?= htmlspecialchars($room['tempat']) ?></td></tr>
        <tr><td>Lantai</td><td><?= $room['lantai'] ?></td></tr>
        <tr><td>Penanggung Jawab</td><td><?= htmlspecialchars($room['penanggung_jawab']) ?></td></tr>
        <?php if (!empty($room['hari'])): ?>
        <tr><td>Hari Operasional</td><td><?= htmlspecialchars($room['hari']) ?></td></tr>
        <tr><td>Jam Buka</td><td><?= substr($room['waktu_buka'], 0, 5) ?></td></tr>
        <tr><td>Jam Tutup</td><td><?= substr($room['waktu_tutup'], 0, 5) ?></td></tr>
        <tr><td>Rutinitas</td><td><?= htmlspecialchars($room['rutin']) ?></td></tr>
        <?php endif; ?>
        <tr><td>Status</td><td><span id="statusDisplay" class="status-badge <?= $room['status'] == 'Tersedia' ? 'status-tersedia' : 'status-tidak' ?>"><?= htmlspecialchars($room['status']) ?></span></td></tr>
        <tr><td>Kapasitas</td><td><span id="kapasitasDisplay"><?= (int)$room['kapasitas'] ?></span> orang</td></tr>
        <tr><td>Kondisi</td><td><span id="kondisiDisplay"><?= htmlspecialchars($room['kondisi']) ?></span></td></tr>
        <tr><td>Terakhir Diperbarui</td><td><?= !empty($room['updated_at']) ? date('d M Y H:i', strtotime($room['updated_at'])) : 'Belum pernah' ?></td></tr>
    </table>
    <div class="text-center mt-4">
        <a href="javascript:history.back()" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
    <div class="footer-text">
        &copy; <?= date('Y') ?> UKM Pemrograman UNICODE UNIBANG
    </div>
</div>

<script>
// Realtime update setiap 5 detik
setInterval(async () => {
    try {
        const res = await fetch('room_detail.php?kode=<?= urlencode($room['kode_ruangan']) ?>&ajax=1');
        if (!res.ok) throw new Error('Gagal fetch');
        const data = await res.json();
        // Update elemen
        document.getElementById('statusDisplay').textContent = data.status || '-';
        const statusEl = document.getElementById('statusDisplay');
        statusEl.className = 'status-badge ' + (data.status === 'Tersedia' ? 'status-tersedia' : 'status-tidak');
        document.getElementById('kapasitasDisplay').textContent = data.kapasitas || '0';
        document.getElementById('kondisiDisplay').textContent = data.kondisi || '-';
    } catch (e) {
        console.error('Realtime update error:', e);
    }
}, 5000);
</script>

<?php else: ?>
<div class="card-futuristic error-box">
    <i class="fas fa-exclamation-triangle"></i>
    <h2>Ruangan tidak ditemukan</h2>
    <p class="mt-3">Kode ruangan <strong><?= htmlspecialchars($kode) ?></strong> tidak terdaftar dalam sistem.</p>
    <a href="javascript:history.back()" class="btn-back mt-4"><i class="fas fa-arrow-left"></i> Kembali</a>
</div>
<?php endif; ?>

</body>
</html>