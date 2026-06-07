<?php
require_once 'koneksi.php';

// Ambil kode ruangan dari parameter
$kode = isset($_GET['kode']) ? trim($_GET['kode']) : '';

if (empty($kode)) {
    die("<h2 style='text-align:center;margin-top:50px;'>Kode ruangan tidak diberikan.</h2>");
}

// Query data ruangan
$stmt = $conn->prepare("SELECT * FROM cek_ruangan WHERE kode_ruangan = ?");
$stmt->bind_param("s", $kode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("<h2 style='text-align:center;margin-top:50px;'>Ruangan dengan kode <strong>" . htmlspecialchars($kode) . "</strong> tidak ditemukan.</h2>");
}

$room = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Ruangan <?= htmlspecialchars($room['kode_ruangan']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            padding: 30px;
            max-width: 800px;
            width: 100%;
        }
        .card h3 {
            margin-bottom: 25px;
            font-weight: 700;
            color: #0d6efd;
            border-bottom: 2px solid #0d6efd;
            padding-bottom: 10px;
            text-align: center;
        }
        .table-detail {
            width: 100%;
            border-collapse: collapse;
        }
        .table-detail td {
            padding: 10px 15px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .table-detail td:first-child {
            font-weight: 600;
            width: 40%;
            background: #f8f9fa;
            color: #495057;
        }
        .badge-status {
            font-size: 0.9rem;
            padding: 5px 12px;
            border-radius: 20px;
        }
        .qr-code-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #6c757d;
        }
        .qr-code-link a {
            color: #0d6efd;
            text-decoration: none;
        }
        @media print {
            body { background: #fff; }
            .card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="card">
        <h3>📋 Detail Ruangan <?= htmlspecialchars($room['kode_ruangan']) ?></h3>
        <table class="table-detail">
            <tr>
                <td>Kode Ruangan</td>
                <td><?= htmlspecialchars($room['kode_ruangan']) ?></td>
            </tr>
            <tr>
                <td>Nama Ruangan</td>
                <td><?= htmlspecialchars($room['nama_ruangan']) ?></td>
            </tr>
            <tr>
                <td>Tempat</td>
                <td><?= htmlspecialchars($room['tempat']) ?></td>
            </tr>
            <tr>
                <td>Lantai</td>
                <td><?= (int)$room['lantai'] ?></td>
            </tr>
            <tr>
                <td>Penanggung Jawab</td>
                <td><?= htmlspecialchars($room['penanggung_jawab']) ?></td>
            </tr>
            <?php if (!empty($room['hari'])): ?>
            <tr>
                <td>Hari</td>
                <td><?= htmlspecialchars($room['hari']) ?></td>
            </tr>
            <tr>
                <td>Waktu Buka</td>
                <td><?= substr($room['waktu_buka'], 0, 5) ?></td>
            </tr>
            <tr>
                <td>Waktu Tutup</td>
                <td><?= substr($room['waktu_tutup'], 0, 5) ?></td>
            </tr>
            <tr>
                <td>Rutin</td>
                <td><?= htmlspecialchars($room['rutin']) ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td>Status</td>
                <td>
                    <span class="badge badge-status bg-<?= $room['status'] == 'Tersedia' ? 'success' : 'warning' ?>">
                        <?= htmlspecialchars($room['status'] ?? '-') ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td>Kapasitas</td>
                <td><?= (int)($room['kapasitas'] ?? 0) ?> orang</td>
            </tr>
            <tr>
                <td>Kondisi</td>
                <td><?= htmlspecialchars($room['kondisi'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Kondisi Sebelumnya</td>
                <td><?= htmlspecialchars($room['previous_kondisi'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>Waktu Dibuat</td>
                <td><?= !empty($room['created_at']) ? date('d-m-Y H:i', strtotime($room['created_at'])) : '-' ?></td>
            </tr>
            <tr>
                <td>Waktu Diubah</td>
                <td><?= !empty($room['updated_at']) ? date('d-m-Y H:i', strtotime($room['updated_at'])) : '-' ?></td>
            </tr>
        </table>
        <div class="qr-code-link">
            <small>Data diambil dari sistem UKM Pemrograman UNIBANG</small>
        </div>
    </div>
</body>
</html>