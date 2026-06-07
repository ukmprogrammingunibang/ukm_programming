<?php
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
// Tambahkan kolom kapasitas jika belum ada
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kapasitas INT DEFAULT 30");
// ------------------ 1. Setup Tabel & Kolom ------------------
$conn->query("CREATE TABLE IF NOT EXISTS cek_ruangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_ruangan VARCHAR(100) NOT NULL,
    lantai INT NOT NULL,
    tempat VARCHAR(100) NOT NULL,
    penanggung_jawab VARCHAR(100) NOT NULL,
    file_surat VARCHAR(255) NOT NULL,
    hari VARCHAR(100) NOT NULL,
    waktu_buka TIME NOT NULL,
    waktu_tutup TIME NOT NULL,
    rutin VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$statusEnum = "'Tersedia','Check Out','Sedang Digunakan','Dipesan','Dibatalkan','Ditutup Operasional','Terkunci','Melebihi Waktu','Buka Umum','Kuota Penuh','Jangan Diganggu','Dihentikan Paksa'";
$conn->query("ALTER TABLE cek_ruangan MODIFY status ENUM($statusEnum) DEFAULT 'Tersedia'");

$kondisiEnum = "'Normal','Sebelum Pakai','Setelah Pakai','Pemeliharaan','Perbaikan','Renovasi','Bersih','Kotor','Sedang Dibersihkan','Sterilisasi','Siap Digunakan'";
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kondisi ENUM($kondisiEnum) DEFAULT 'Normal'");
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS previous_status ENUM($statusEnum) NULL");
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS previous_kondisi ENUM($kondisiEnum) NULL");
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");

$conn->query("CREATE TABLE IF NOT EXISTS jadwal_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    waktu_mulai TIME NOT NULL,
    waktu_selesai TIME NOT NULL,
    status_kegiatan ENUM('Akan Datang','Berlangsung','Selesai','Dibatalkan') DEFAULT 'Akan Datang',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$conn->query("CREATE TABLE IF NOT EXISTS sampah_ruangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_ruangan VARCHAR(100) NOT NULL,
    lantai INT NOT NULL,
    tempat VARCHAR(100) NOT NULL,
    penanggung_jawab VARCHAR(100) NOT NULL,
    file_surat VARCHAR(255) NOT NULL,
    hari VARCHAR(100) NOT NULL,
    waktu_buka TIME NOT NULL,
    waktu_tutup TIME NOT NULL,
    rutin VARCHAR(50) NOT NULL,
    status ENUM($statusEnum) DEFAULT 'Tersedia',
    kondisi ENUM($kondisiEnum) DEFAULT 'Normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// ------------------ 2. Sinkronisasi Status Otomatis ------------------
function sinkronisasiStatusRuangan($conn) {
    $ruangan = $conn->query("SELECT * FROM cek_ruangan WHERE status != 'Dihentikan Paksa'");
    $today = date('Y-m-d');
    $timeNow = date('H:i:s');
    while ($r = $ruangan->fetch_assoc()) {
        $kode = $r['kode_ruangan'];
        $kondisi = $r['kondisi'];
        if (in_array($kondisi, ['Perbaikan','Renovasi','Sterilisasi','Pemeliharaan'])) {
            $newStatus = 'Ditutup Operasional';
        } else {
            $jadwal = $conn->query("SELECT * FROM jadwal_kegiatan 
                WHERE kode_ruangan = '$kode' 
                AND status_kegiatan IN ('Akan Datang','Berlangsung')
                AND tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'
                ORDER BY waktu_mulai ASC");
            if ($jadwal->num_rows > 0) {
                $isUsed = false; $isReserved = false;
                while ($j = $jadwal->fetch_assoc()) {
                    if ($timeNow >= $j['waktu_mulai'] && $timeNow <= $j['waktu_selesai']) {
                        $isUsed = true; break;
                    }
                    if ($timeNow < $j['waktu_mulai']) $isReserved = true;
                }
                if ($isUsed) $newStatus = 'Sedang Digunakan';
                elseif ($isReserved) $newStatus = 'Dipesan';
                else $newStatus = 'Tersedia';
            } else {
                $newStatus = 'Tersedia';
            }
        }
        if ($r['status'] != $newStatus) {
            $conn->query("UPDATE cek_ruangan SET status = '$newStatus' WHERE kode_ruangan = '$kode'");
        }
    }
}
sinkronisasiStatusRuangan($conn);
// ------------------ Notifikasi Flash Message ------------------
$flashMessage = '';
if (isset($_SESSION['flash_message'])) {
    $flashMessage = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
// ------------------ 3. Handle POST Actions ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Soft delete single
    if (isset($_POST['action']) && $_POST['action'] == 'delete' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
        if ($row) {
            $status = $row['status'];
            $kondisi = $row['kondisi'];
            $forbidden = false;
            if (in_array($status, ['Dipesan','Sedang Digunakan','Check Out','Dihentikan Paksa','Terkunci'])) {
                $forbidden = true;
            } elseif ($status == 'Ditutup Operasional' && in_array($kondisi, ['Perbaikan','Renovasi','Sterilisasi','Pemeliharaan'])) {
                $forbidden = true;
            }
            if (!$forbidden) {
                $stmt = $conn->prepare("INSERT INTO sampah_ruangan 
                    (kode_ruangan, nama_ruangan, lantai, tempat, penanggung_jawab, file_surat, hari, waktu_buka, waktu_tutup, rutin, status, kondisi, deleted_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?, NOW())");
                $stmt->bind_param("ssisssssssss", 
                    $row['kode_ruangan'], $row['nama_ruangan'], $row['lantai'], $row['tempat'],
                    $row['penanggung_jawab'], $row['file_surat'], $row['hari'],
                    $row['waktu_buka'], $row['waktu_tutup'], $row['rutin'],
                    $row['status'], $row['kondisi']);
                $stmt->execute();
                $stmt->close();
                $conn->query("DELETE FROM cek_ruangan WHERE id = $id");
                header('Location: cek_ruangan.php?msg=deleted');
                exit;
            } else {
                header('Location: cek_ruangan.php?msg=delete_forbidden');
                exit;
            }
        }
    }

    // Batch delete
    if (isset($_POST['action']) && $_POST['action'] == 'multidelete' && !empty($_POST['selected_ids'])) {
        $ids = explode(',', $_POST['selected_ids']);
        $forbiddenIds = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            $row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
            if ($row) {
                $status = $row['status'];
                $kondisi = $row['kondisi'];
                $forbidden = false;
                if (in_array($status, ['Dipesan','Sedang Digunakan','Check Out','Dihentikan Paksa','Terkunci'])) {
                    $forbidden = true;
                } elseif ($status == 'Ditutup Operasional' && in_array($kondisi, ['Perbaikan','Renovasi','Sterilisasi','Pemeliharaan'])) {
                    $forbidden = true;
                }
                if ($forbidden) {
                    $forbiddenIds[] = $id;
                }
            }
        }
        if (empty($forbiddenIds)) {
            foreach ($ids as $id) {
                $id = (int)$id;
                $row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
                if ($row) {
                    $stmt = $conn->prepare("INSERT INTO sampah_ruangan 
                        (kode_ruangan, nama_ruangan, lantai, tempat, penanggung_jawab, file_surat, hari, waktu_buka, waktu_tutup, rutin, status, kondisi, deleted_at)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?, NOW())");
                    $stmt->bind_param("ssisssssssss", 
                        $row['kode_ruangan'], $row['nama_ruangan'], $row['lantai'], $row['tempat'],
                        $row['penanggung_jawab'], $row['file_surat'], $row['hari'],
                        $row['waktu_buka'], $row['waktu_tutup'], $row['rutin'],
                        $row['status'], $row['kondisi']);
                    $stmt->execute();
                    $stmt->close();
                    $conn->query("DELETE FROM cek_ruangan WHERE id = $id");
                }
            }
            header('Location: cek_ruangan.php?msg=multideleted');
            exit;
        } else {
            header('Location: cek_ruangan.php?msg=batch_forbidden&ids='.implode(',', $forbiddenIds));
            exit;
        }
    }

    // Download Excel (Desain Profesional)
    if (isset($_POST['action']) && $_POST['action'] == 'download_excel' && !empty($_POST['selected_ids'])) {
        $ids = explode(',', $_POST['selected_ids']);
        $ids = array_map('intval', $ids);
        $idList = implode(',', $ids);
        $result = $conn->query("SELECT * FROM cek_ruangan WHERE id IN ($idList) ORDER BY created_at DESC");
        
        // Set header untuk download Excel
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="UKM_Pemrograman_Cek_Ruangan_' . date('Ymd_His') . '.xls"');
        
        // Mulai output HTML untuk Excel
        echo '<!DOCTYPE html>';
        echo '<html>';
        echo '<head><meta charset="UTF-8"></head>';
        echo '<body>';
        
        // ---- STYLE EXCEL PROFESIONAL ----
        echo '<style>
            body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; }
            .header-table { width: 100%; margin-bottom: 10px; }
            .logo { font-size: 20px; font-weight: bold; color: #0d6efd; }
            .title { font-size: 18px; font-weight: bold; color: #1a1a2e; text-align: center; }
            .subtitle { font-size: 14px; color: #555; text-align: center; }
            .date { font-size: 12px; color: #888; text-align: right; }
            .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            .data-table th { 
                background-color: #0d6efd; 
                color: #ffffff; 
                padding: 10px 5px; 
                border: 1px solid #0b5ed7; 
                font-size: 12px; 
            }
            .data-table td { 
                padding: 8px 5px; 
                border: 1px solid #dee2e6; 
                font-size: 11px; 
            }
            .data-table tr:nth-child(even) td { background-color: #f2f7ff; }
            .data-table tr:nth-child(odd) td { background-color: #ffffff; }
            .footer { margin-top: 15px; font-size: 10px; color: #aaa; text-align: center; }
        </style>';
        
        // ---- HEADER DENGAN LOGO, JUDUL, TANGGAL ----
        echo '<table class="header-table">';
        echo '<tr>';
        echo '<td style="width: 20%; text-align: left;"><span class="logo">⚡ UKM PEMOGRAMAN</span></td>';
        echo '<td style="width: 55%; text-align: center;"><span class="title">Data Ruangan</span><br><span class="subtitle">Unit Kegiatan Mahasiswa Pemrograman UNICODE UNIBANG</span></td>';
        echo '<td style="width: 25%; text-align: right;"><span class="date">Dibuat: ' . date('d-m-Y H:i:s') . '</span></td>';
        echo '</tr>';
        echo '</table>';
        
        // ---- TABEL DATA ----
        echo '<table class="data-table">';
        echo '<tr>
            <th>Kode</th>
            <th>Nama Ruangan</th>
            <th>Lantai</th>
            <th>Tempat</th>
            <th>Penanggung Jawab</th>
            <th>Hari</th>
            <th>Buka</th>
            <th>Tutup</th>
            <th>Rutin</th>
            <th>Kapasitas</th>   <!-- Tambahan -->
            <th>Status</th>
            <th>Kondisi</th>
            <th>Kondisi Before</th>
            <th>Kondisi After</th>
        </tr>';
        
        while ($row = $result->fetch_assoc()) {
            $prevKondisi = $row['previous_kondisi'] ?? '-';
            $prevStatus = $row['previous_status'];
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['kode_ruangan']) . '</td>';
            echo '<td>' . htmlspecialchars($row['nama_ruangan']) . '</td>';
            echo '<td>' . $row['lantai'] . '</td>';
            echo '<td>' . htmlspecialchars($row['tempat']) . '</td>';
            echo '<td>' . htmlspecialchars($row['penanggung_jawab']) . '</td>';
            echo '<td>' . htmlspecialchars($row['hari']) . '</td>';
            echo '<td>' . substr($row['waktu_buka'], 0, 5) . '</td>';
            echo '<td>' . substr($row['waktu_tutup'], 0, 5) . '</td>';
            echo '<td>' . htmlspecialchars($row['rutin']) . '</td>';
            echo '<td>' . $row['status'] . '</td>';
            echo '<td>' . $row['kondisi'] . '</td>';
            echo '<td>' . $prevKondisi . '</td>';
            echo '<td>' . ($prevStatus ? $row['kondisi'] : '-') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        
        // ---- FOOTER ----
        echo '<div class="footer">© ' . date('Y') . ' UKM Pemrograman UNICODE UNIBANG | Dokumen ini dibuat otomatis oleh sistem</div>';
        
        echo '</body></html>';
        exit;
    }

    // --- STOP (BERHENTI) ---
    if (isset($_POST['action']) && $_POST['action'] == 'stop_operasional' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $alasan = $_POST['alasan'];
        $row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
        if ($row) {
            $prevStatus = $row['status'];
            $prevKondisi = $row['kondisi'];
            $kondisiBaru = 'Normal';
            switch ($alasan) {
                case 'Perbaikan': $kondisiBaru = 'Perbaikan'; break;
                case 'Pemeliharaan': $kondisiBaru = 'Pemeliharaan'; break;
                case 'Sterilisasi': $kondisiBaru = 'Sterilisasi'; break;
                case 'Renovasi': $kondisiBaru = 'Renovasi'; break;
                default: $kondisiBaru = 'Normal';
            }
            $conn->query("UPDATE cek_ruangan SET 
                status = 'Dihentikan Paksa', 
                kondisi = '$kondisiBaru',
                previous_status = '$prevStatus',
                previous_kondisi = '$prevKondisi'
                WHERE id = $id");
        }
        header('Location: cek_ruangan.php?msg=stopped');
        exit;
    }

    // --- LANJUTKAN (RESUME) ---
    if (isset($_POST['action']) && $_POST['action'] == 'resume_operasional' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $kondisiAfter = $_POST['kondisi_after'];
        $row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
        if ($row && $row['status'] == 'Dihentikan Paksa') {
            $prevStatus = $row['previous_status'];
            $newStatus = $prevStatus;
            if ($prevStatus == 'Sedang Digunakan') {
                $today = date('Y-m-d');
                $timeNow = date('H:i:s');
                $jadwalAktif = $conn->query("SELECT * FROM jadwal_kegiatan 
                    WHERE kode_ruangan = '{$row['kode_ruangan']}' 
                    AND status_kegiatan IN ('Akan Datang','Berlangsung')
                    AND tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'
                    AND waktu_mulai <= '$timeNow' AND waktu_selesai >= '$timeNow'
                    LIMIT 1");
                if ($jadwalAktif->num_rows == 0) {
                    header('Location: cek_ruangan.php?msg=resume_fail&detail='.urlencode('Tidak ada kegiatan berlangsung.'));
                    exit;
                }
                $newStatus = 'Sedang Digunakan';
            }
            $kondisiFinal = 'Normal';
            switch ($kondisiAfter) {
                case 'Sudah Diperbaiki': $kondisiFinal = 'Normal'; break;
                case 'Sudah Direnovasi': $kondisiFinal = 'Normal'; break;
                case 'Sudah Dibersihkan': $kondisiFinal = 'Bersih'; break;
                case 'Sudah Dipelihara': $kondisiFinal = 'Normal'; break;
                case 'Tamu Selesai': $kondisiFinal = 'Bersih'; break;
                default: $kondisiFinal = 'Normal';
            }
            $conn->query("UPDATE cek_ruangan SET 
                status = '$newStatus',
                kondisi = '$kondisiFinal',
                previous_status = NULL,
                previous_kondisi = NULL
                WHERE id = $id");
        }
        header('Location: cek_ruangan.php?msg=resumed');
        exit;
    }
}

// ------------------ 4. Pencarian & Filter ------------------
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$filterHari = isset($_GET['hari']) ? $conn->real_escape_string($_GET['hari']) : '';
$filterBulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : 0;
$filterTahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 0;

$sql = "SELECT * FROM cek_ruangan WHERE 1=1";
if (!empty($search)) {
    $sql .= " AND (nama_ruangan LIKE '%$search%' OR tempat LIKE '%$search%' OR penanggung_jawab LIKE '%$search%' OR kode_ruangan LIKE '%$search%')";
}
if (!empty($filterHari)) {
    $sql .= " AND FIND_IN_SET('$filterHari', REPLACE(hari, ', ', ',')) > 0";
}
if ($filterBulan > 0 && $filterBulan <= 12) {
    $sql .= " AND MONTH(created_at) = $filterBulan";
}
if ($filterTahun > 0) {
    $sql .= " AND YEAR(created_at) = $filterTahun";
}
$sql .= " ORDER BY kode_ruangan ASC";
// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$start = ($page - 1) * $limit;
$countResult = $conn->query($sql);
$totalRows = $countResult->num_rows;
$totalPages = ceil($totalRows / $limit);
$sql .= " LIMIT $start, $limit";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Ruangan - UKM Pemrograman UNICODE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0a0a; --surface: #141414; --border: #2a2a2a;
            --accent: #00d4ff; --accent2: #7b2ff7; --text: #e0e0e0; --text2: #aaaaaa;
            --glow: 0 0 15px rgba(0,212,255,0.3);
        }
        body.light-mode {
            --bg: #f8f9fa; --surface: #ffffff; --border: #dee2e6;
            --accent: #0d6efd; --accent2: #6610f2; --text: #212529; --text2: #495057;
            --glow: 0 0 10px rgba(13,110,253,0.2);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg); color: var(--text);
            margin: 0; padding: 0; transition: background 0.3s, color 0.3s;
            overflow-x: hidden;
        }
        .navbar {
            background-color: var(--surface) !important;
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(15px);
        }
        .navbar-brand {
            font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 1.2rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .nav-link { color: var(--text2) !important; }
        .nav-link:hover { color: var(--accent) !important; }
        .card-custom {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 20px; padding: 25px; box-shadow: var(--glow);
        }
        .table { color: var(--text); width: 100%; margin-bottom: 0; }
        .table thead th {
            background: var(--surface); border-bottom: 2px solid var(--accent);
            color: var(--accent); white-space: nowrap;
        }
        .table td, .table th {
            background: var(--surface); border-color: var(--border);
            vertical-align: middle; padding: 12px 8px;
        }
        .form-control, .form-select {
            background: var(--surface); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 12px 15px;
        }
        .btn-neon {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none; color: #fff; padding: 10px 25px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s;
        }
        .btn-neon:hover { box-shadow: 0 0 20px var(--accent); transform: translateY(-2px); }
        .btn-outline-neon {
            border: 2px solid var(--accent); color: var(--accent);
            background: transparent; padding: 10px 25px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s;
        }
        .btn-outline-neon:hover { background: var(--accent); color: #000; }
        .pagination .page-link {
            background: var(--surface); border: 1px solid var(--border);
            color: var(--accent);
        }
        .pagination .page-item.active .page-link {
            background: var(--accent); border-color: var(--accent); color: #000;
        }
        .mode-toggle {
            cursor: pointer; background: transparent; border: 2px solid var(--accent);
            color: var(--accent); padding: 8px 20px; border-radius: 30px;
            font-weight: 600; display: flex; align-items: center; gap: 8px;
        }
        .mode-toggle:hover { background: var(--accent); color: #000; }
        #liveClock {
            font-family: 'Orbitron', sans-serif;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            font-size: 1.3rem;
        }
        .status-badge {
            padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem;
            display: inline-block;
        }
        .aksi-btn { padding: 5px 10px; margin: 2px; }
        .full-width-container {
            width: 100%; padding-left: 15px; padding-right: 15px;
        }
        /* Paksa warna teks di semua sel tabel mengikuti variabel mode */
body .table td {
    color: var(--text) !important;
}
/* Pastikan badge ‘Rutin’ tetap terbaca */
body .badge.bg-info.text-dark {
    color: #000 !important; /* tetap hitam di semua mode agar kontras di atas bg-info */
}
/* Status badge sudah inline, biarkan apa adanya */
        .checkbox-col, .batch-actions { display: none; }
        .modal-content { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
    </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="full-width-container d-flex justify-content-between align-items-center">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-code"></i> UKM PEMOGRAMAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_ruangan.php"><i class="fas fa-plus-circle"></i> Tambah</a></li>
                <li class="nav-item"><a class="nav-link active" href="cek_ruangan.php"><i class="fas fa-list"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link" href="hapus_ruangan.php"><i class="fas fa-trash-alt"></i> Hapus</a></li>
                <li class="nav-item"><a class="nav-link" href="testing_ruangan.php"><i class="fas fa-trash-alt"></i> tetsing ruangan</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_jadwal_kegiatan.php"><i class="fas fa-trash-alt"></i> tambahk jadwal kegiatan</a></li>
                <li class="nav-item"><a class="nav-link" href="jadwal_kegiatan.php"><i class="fas fa-trash-alt"></i> jadwal kegiatan</a></li>


            </ul>
            <div class="d-flex align-items-center">
                <span id="liveClock" class="me-3"></span>
                <button id="modeToggle" class="mode-toggle">
                    <i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span>
                </button>
            </div>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="full-width-container" style="padding-top: 100px; padding-bottom: 50px;">
    <?php if (!empty($flashMessage)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= $flashMessage ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
    <h2 class="mb-4 fw-bold"><i class="fas fa-list-alt" style="color: var(--accent);"></i> Daftar Ruangan</h2>

    <!-- Search & Filter -->
    <div class="card-custom mb-4">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Cari ruangan, tempat, penanggung jawab..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="hari" class="form-select">
                    <option value="">Semua Hari</option>
                    <?php
                    $days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                    foreach ($days as $d) {
                        $sel = ($filterHari == $d) ? 'selected' : '';
                        echo "<option value=\"$d\" $sel>$d</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bulan" class="form-select">
                    <option value="">Semua Bulan</option>
                    <?php
                    $bulanNama = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                    foreach ($bulanNama as $num => $nama) {
                        $sel = ($filterBulan == $num) ? 'selected' : '';
                        echo "<option value=\"$num\" $sel>$nama</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="tahun" class="form-control" placeholder="Tahun" value="<?= $filterTahun ?: '' ?>" min="2000" max="2100">
            </div>
            <div class="col-md-2 d-flex">
                <button type="submit" class="btn btn-neon me-2"><i class="fas fa-search"></i> Cari</button>
                <a href="cek_ruangan.php" class="btn btn-outline-neon"><i class="fas fa-redo"></i></a>
            </div>
        </form>
    </div>

    <!-- Batch Actions (hidden, muncul dengan Ctrl+Shift+Q) -->
    <div class="batch-actions mb-3" id="batchActions">
        <button class="btn btn-outline-neon" onclick="submitBatchDelete()"><i class="fas fa-trash"></i> Hapus Terpilih</button>
        <button class="btn btn-outline-neon ms-2" onclick="submitBatchExcel()"><i class="fas fa-file-excel"></i> Download Excel</button>
    </div>

    <!-- Tabel Data -->
     <div class="card-custom" style="overflow-x: auto;">
        <form id="batchForm" method="POST">
            <input type="hidden" name="action" id="batchActionInput">
            <input type="hidden" name="selected_ids" id="selectedIdsInput">
        </form>
        <table class="table table-hover align-middle" style="min-width: 1500px;">
            <thead>
                <tr>
                    <th class="checkbox-col"><input type="checkbox" id="selectAll"></th>
                    <th>No</th>  
                    <th>Kode</th>
                    <th>Nama Ruangan</th>
                    <th>Lantai</th>
                    <th>Tempat</th>
                    <th>PJ</th>
                    <th>Hari</th>
                    <th>Buka</th>
                    <th>Tutup</th>
                    <th>Rutin</th>
                    <th>Status</th>
                       <th>Kapasitas</th>
        <th>Waktu Dibuat</th>                        <!-- ⬅️ baru -->
        <th>Waktu Diubah</th>
                    <th>Kondisi</th>
                    <th>Kondisi Before</th>
                    <th>Kondisi After</th>
                    <th>File</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0):
                    $no = $start + 1;
                     ?>
                    <?php while ($row = $result->fetch_assoc()): 
                        $status = $row['status'];
                        $kondisi = $row['kondisi'];
                        $prevKondisi = $row['previous_kondisi'];
                        $prevStatus = $row['previous_status'];
$allowDelete = true;
if (in_array($status, ['Dipesan', 'Sedang Digunakan', 'Check Out', 'Dihentikan Paksa', 'Terkunci'])) {
    $allowDelete = false;
} elseif ($status == 'Ditutup Operasional' && in_array($kondisi, ['Perbaikan', 'Renovasi', 'Sterilisasi', 'Pemeliharaan'])) {
    $allowDelete = false;
}
                        $colorMap = [
                            'Tersedia' => '#00ff88',
                            'Dipesan' => '#ffaa00',
                            'Sedang Digunakan' => '#ff3860',
                            'Check Out' => '#17a2b8',
                            'Dibatalkan' => '#6c757d',
                            'Ditutup Operasional' => '#343a40',
                            'Dihentikan Paksa' => '#ff073a',
                            'Terkunci' => '#ff073a',
                            'Melebihi Waktu' => '#ff8c00',
                            'Buka Umum' => '#00d4ff',
                            'Kuota Penuh' => '#dc3545',
                            'Jangan Diganggu' => '#6610f2'
                        ];
                        $color = $colorMap[$status] ?? '#00d4ff';
                    ?>
                        <tr id="row-<?= $row['id'] ?>">
                           <td class="checkbox-col">
    <input type="checkbox" class="row-checkbox" value="<?= $row['id'] ?>" data-allow="<?= $allowDelete ? '1' : '0' ?>"></td>
    <td><?= $no++ ?></td>                                  <!-- No urut -->

                            <td><strong><?= htmlspecialchars($row['kode_ruangan']) ?></strong></td>
                            <td><?= htmlspecialchars($row['nama_ruangan']) ?></td>
                            <td><?= $row['lantai'] ?></td>
                            <td><?= htmlspecialchars($row['tempat']) ?></td>
                            <td><?= htmlspecialchars($row['penanggung_jawab']) ?></td>
                            <td><?= htmlspecialchars($row['hari']) ?></td>
                            <td><?= substr($row['waktu_buka'], 0, 5) ?></td>
                            <td><?= substr($row['waktu_tutup'], 0, 5) ?></td>
                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($row['rutin']) ?></span></td>
                            <td><?= (int)$row['kapasitas'] ?> orang</td>   <!-- Tambahan -->
                            <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>   <!-- Waktu Dibuat -->
<td>
    <?php 
    if ($row['updated_at']) {
        echo date('d-m-Y H:i', strtotime($row['updated_at']));
    } else {
        echo '<span class="text-muted">Belum Diedit</span>';
    }
    ?>
</td>
                            <td><span class="status-badge" style="background: <?= $color ?>20; color: <?= $color ?>; border: 1px solid <?= $color ?>;"><?= $status ?></span></td>
                            <td><span class="badge bg-secondary"><?= $kondisi ?></span></td>
                            <td><?= $prevKondisi ?? '-' ?></td>
                            <td><?= ($prevStatus ? $kondisi : '-') ?></td>
                            <td>
                                <a href="<?= htmlspecialchars($row['file_surat']) ?>" target="_blank" class="btn btn-sm btn-outline-neon" title="Lihat Surat">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </td>
                            <td>
                              
                                <a href="edit_ruangan.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-neon aksi-btn" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                   <div class="btn-group">
        <button class="btn btn-sm btn-outline-neon aksi-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Lainnya">
            <i class="fas fa-ellipsis-v"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
             <li>
                               <button class="btn btn-sm btn-outline-neon aksi-btn delete-btn"
    data-id="<?= $row['id'] ?>"
    data-allow="<?= $allowDelete ? '1' : '0' ?>"
    title="<?= $allowDelete ? 'Hapus' : 'Tidak dapat menghapus (ruangan sedang digunakan/dalam perbaikan)' ?>">
    <i class="fas fa-trash"></i>          

</button>            </li>
<li>
                                 <!-- Tombol Berhenti (STOP) -->
                                <?php if ($status != 'Dihentikan Paksa'): ?>
                                <button class="btn btn-sm btn-outline-warning stop-btn"
                                    data-id="<?= $row['id'] ?>"
                                    data-kode="<?= $row['kode_ruangan'] ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_ruangan']) ?>"
                                    data-status="<?= $status ?>"
                                    data-kondisi="<?= $kondisi ?>"
                                    title="Hentikan Operasional">
                                    <i class="fas fa-stop-circle"></i>
                                </button>            </li>
<li>
                                  <button class="btn btn-sm btn-outline-neon aksi-btn show-btn"
                                    data-kode="<?= htmlspecialchars($row['kode_ruangan']) ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_ruangan']) ?>"
                                    data-lantai="<?= $row['lantai'] ?>"
                                    data-tempat="<?= htmlspecialchars($row['tempat']) ?>"
                                    data-pj="<?= htmlspecialchars($row['penanggung_jawab']) ?>"
                                    data-hari="<?= htmlspecialchars($row['hari']) ?>"
                                    data-buka="<?= substr($row['waktu_buka'], 0, 5) ?>"
                                    data-tutup="<?= substr($row['waktu_tutup'], 0, 5) ?>"
                                    data-rutin="<?= htmlspecialchars($row['rutin']) ?>"
    data-kapasitas="<?= $row['kapasitas'] ?>"  
      data-created="<?= date('d-m-Y H:i', strtotime($row['created_at'])) ?>"
    data-edited="<?= $row['updated_at'] ? date('d-m-Y H:i', strtotime($row['updated_at'])) : 'Belum Diedit' ?>"
                                    data-status="<?= $status ?>"
                                    data-kondisi="<?= $kondisi ?>"
                                    data-file="<?= htmlspecialchars($row['file_surat']) ?>"
                                    title="Show">
                                    <i class="fas fa-eye"></i>
                                </button>
                                            </li>
<li>
                                <?php else: ?>
                                <!-- Tombol Lanjutkan (RESUME) -->
                                <button class="btn btn-sm btn-outline-success resume-btn"
                                    data-id="<?= $row['id'] ?>"
                                    data-kode="<?= $row['kode_ruangan'] ?>"
                                    data-nama="<?= htmlspecialchars($row['nama_ruangan']) ?>"
                                    data-prevstatus="<?= $row['previous_status'] ?>"
                                    data-prevkondisi="<?= $row['previous_kondisi'] ?>"
                                    title="Lanjutkan Operasional">
                                    <i class="fas fa-play-circle"></i>
                                </button>            </li>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="19" class="text-center text-muted">Belum ada data ruangan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">‹</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">›</a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

   <!-- Modal STOP -->
    <div class="modal fade" id="stopModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="stopForm">
                <input type="hidden" name="action" value="stop_operasional">
                <input type="hidden" name="id" id="stopId">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Hentikan Operasional</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Kode:</strong> <span id="stopKode"></span></p>
                        <p><strong>Nama:</strong> <span id="stopNama"></span></p>
                        <p><strong>Status Saat Ini:</strong> <span id="stopStatus"></span></p>
                        <p><strong>Kondisi:</strong> <span id="stopKondisi"></span></p>
                        <div class="mb-3">
                            <label class="form-label">Alasan Penghentian *</label>
                            <select name="alasan" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="Perbaikan">Perbaikan</option>
                                <option value="Pemeliharaan">Pemeliharaan</option>
                                <option value="Sterilisasi">Sterilisasi</option>
                                <option value="Renovasi">Renovasi</option>
                                <option value="Tamu Penting">Ada Tamu Penting</option>
                                <option value="Pengecekan">Pengecekan</option>
                                <option value="Lainnya">Lainnya (penting)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Hentikan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal RESUME -->
    <div class="modal fade" id="resumeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="resumeForm">
                <input type="hidden" name="action" value="resume_operasional">
                <input type="hidden" name="id" id="resumeId">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Lanjutkan Operasional</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Kode:</strong> <span id="resumeKode"></span></p>
                        <p><strong>Nama:</strong> <span id="resumeNama"></span></p>
                        <p><strong>Status Sebelumnya:</strong> <span id="resumePrevStatus"></span></p>
                        <p><strong>Kondisi Sebelumnya:</strong> <span id="resumePrevKondisi"></span></p>
                        <div class="mb-3">
                            <label class="form-label">Kondisi Setelah Dilanjutkan *</label>
                            <select name="kondisi_after" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="Sudah Diperbaiki">Sudah Diperbaiki</option>
                                <option value="Sudah Direnovasi">Sudah Direnovasi</option>
                                <option value="Sudah Dibersihkan">Sudah Dibersihkan</option>
                                <option value="Sudah Dipelihara">Sudah Dipelihara</option>
                                <option value="Tamu Selesai">Tamu Sudah Selesai</option>
                                <option value="Normal">Kondisi Normal</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tidak</button>
                        <button type="submit" class="btn btn-success">Lanjutkan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Show Detail -->
<div class="modal fade" id="showModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Ruangan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="showModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Delete -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="deleteForm">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteId">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi Hapus</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Apakah Anda yakin ingin menghapus ruangan ini?</p>
          <p class="text-muted small">Data akan dipindahkan ke sampah dan dapat dipulihkan oleh admin.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Dark/Light Mode
const body = document.body;
const modeToggle = document.getElementById('modeToggle');
const modeIcon = document.getElementById('modeIcon');
const modeText = document.getElementById('modeText');
function setTheme(t) {
    if (t === 'light') {
        body.classList.add('light-mode');
        modeIcon.className = 'fas fa-sun';
        modeText.textContent = 'Light';
        localStorage.setItem('theme', 'light');
    } else {
        body.classList.remove('light-mode');
        modeIcon.className = 'fas fa-moon';
        modeText.textContent = 'Dark';
        localStorage.setItem('theme', 'dark');
    }
}
modeToggle.addEventListener('click', () => setTheme(body.classList.contains('light-mode') ? 'dark' : 'light'));
setTheme(localStorage.getItem('theme') === 'light' ? 'light' : 'dark');

// Real-time clock
function updateClock() {
    const now = new Date();
    document.getElementById('liveClock').textContent = now.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
}
setInterval(updateClock, 1000);
updateClock();

// Anti inspect & offline detection
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', function(e) {
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key==='I'||e.key==='J')) || (e.ctrlKey && e.key==='U')) {
        e.preventDefault();
        return false;
    }
});
document.addEventListener('dragstart', e => e.preventDefault());
setInterval(function() {
    const before = new Date().getTime();
    debugger;
    const after = new Date().getTime();
    if (after - before > 100) console.clear();
}, 1000);
function checkOffline() {
    if (!navigator.onLine) window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php';
}
window.addEventListener('offline', checkOffline);
window.addEventListener('load', checkOffline);
setInterval(checkOffline, 4000);

// ============= SHOW MODAL =============
document.querySelectorAll('.show-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const d = this.dataset;
        const body = document.getElementById('showModalBody');
        body.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Kode Ruangan:</strong> ${d.kode}</p>
                    <p><strong>Nama:</strong> ${d.nama}</p>
                    <p><strong>Lantai:</strong> ${d.lantai}</p>
                    <p><strong>Tempat:</strong> ${d.tempat}</p>
                    <p><strong>Penanggung Jawab:</strong> ${d.pj}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>Hari:</strong> ${d.hari}</p>
                    <p><strong>Jam Buka:</strong> ${d.buka}</p>
                    <p><strong>Jam Tutup:</strong> ${d.tutup}</p>
                    <p><strong>Rutin:</strong> ${d.rutin}</p>
                    <p><strong>Kapasitas:</strong> ${d.kapasitas} orang</p>
                    <p><strong>Waktu Dibuat:</strong> ${d.created}</p>
                    <p><strong>Waktu Diubah:</strong> ${d.edited}</p>
                    <p><strong>Status:</strong> ${d.status}</p>
                    <p><strong>Kondisi:</strong> ${d.kondisi}</p>
                </div>
            </div>
            <hr>
            <p><strong>File Surat Izin:</strong><br>
                <a href="${d.file}" target="_blank" class="btn btn-sm btn-outline-neon mt-1">
                    <i class="fas fa-file-pdf me-1"></i> Lihat Dokumen
                </a>
            </p>
        `;
        new bootstrap.Modal(document.getElementById('showModal')).show();
    });
});
// ============= STOP & RESUME MODAL =============
document.querySelectorAll('.stop-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('stopId').value = this.dataset.id;
        document.getElementById('stopKode').textContent = this.dataset.kode;
        document.getElementById('stopNama').textContent = this.dataset.nama;
        document.getElementById('stopStatus').textContent = this.dataset.status;
        document.getElementById('stopKondisi').textContent = this.dataset.kondisi;
        new bootstrap.Modal(document.getElementById('stopModal')).show();
    });
});

document.querySelectorAll('.resume-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('resumeId').value = this.dataset.id;
        document.getElementById('resumeKode').textContent = this.dataset.kode;
        document.getElementById('resumeNama').textContent = this.dataset.nama;
        document.getElementById('resumePrevStatus').textContent = this.dataset.prevstatus;
        document.getElementById('resumePrevKondisi').textContent = this.dataset.prevkondisi;
        new bootstrap.Modal(document.getElementById('resumeModal')).show();
    });
});
// ============= DELETE SINGLE (dengan validasi) =============
document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const allow = this.dataset.allow === '1';
        const id = this.dataset.id;
        if (!allow) {
            alert('❌ Penghapusan tidak diizinkan.\nRuangan sedang memiliki kegiatan atau dalam kondisi perbaikan/renovasi.');
            return;
        }
        document.getElementById('deleteId').value = id;
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
});

// ============= BATCH MODE (Ctrl+Shift+Q) =============
let batchMode = false;
const checkboxCols = document.querySelectorAll('.checkbox-col');
const batchActionsDiv = document.getElementById('batchActions');
const selectAllCheckbox = document.getElementById('selectAll');
const rowCheckboxes = document.querySelectorAll('.row-checkbox');

function toggleBatchMode(enable) {
    batchMode = enable;
    const display = enable ? 'table-cell' : 'none';
    checkboxCols.forEach(col => col.style.display = display);
    batchActionsDiv.style.display = enable ? 'block' : 'none';
    if (!enable) {
        selectAllCheckbox.checked = false;
        rowCheckboxes.forEach(cb => cb.checked = false);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && (e.key === 'q' || e.key === 'Q')) {
        e.preventDefault();
        toggleBatchMode(!batchMode);
    }
});

selectAllCheckbox.addEventListener('change', function() {
    const isChecked = this.checked;
    rowCheckboxes.forEach(cb => cb.checked = isChecked);
});

function getSelectedIds() {
    return Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
}

// ============= BATCH DELETE (dengan validasi) =============
function submitBatchDelete() {
    const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
    if (checkedBoxes.length === 0) {
        alert('Pilih minimal satu ruangan.');
        return;
    }
    // Cek apakah semua yang dipilih boleh dihapus
    let notAllowed = [];
    checkedBoxes.forEach(cb => {
        if (cb.dataset.allow === '0') {
            notAllowed.push(cb.value);
        }
    });
    if (notAllowed.length > 0) {
        alert('❌ Beberapa ruangan tidak dapat dihapus karena sedang digunakan/dalam perbaikan.\nID: ' + notAllowed.join(', '));
        return;
    }
    if (!confirm('Hapus ' + checkedBoxes.length + ' ruangan terpilih? Data akan dipindahkan ke sampah.')) return;
    const ids = Array.from(checkedBoxes).map(cb => cb.value).join(',');
    document.getElementById('selectedIdsInput').value = ids;
    document.getElementById('batchActionInput').value = 'multidelete';
    document.getElementById('batchForm').submit();
}

function submitBatchExcel() {
    const ids = getSelectedIds();
    if (ids.length === 0) { alert('Pilih minimal satu ruangan.'); return; }
    document.getElementById('selectedIdsInput').value = ids.join(',');
    document.getElementById('batchActionInput').value = 'download_excel';
    document.getElementById('batchForm').submit();
}
</script>
</body>
</html>