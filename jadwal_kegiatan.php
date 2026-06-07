<?php
// =====================================================
// jadwal_kegiatan.php - UKM Pemrograman UNICODE
// Fitur Lengkap: jadwal, filter, show, cancel, edit,
// start, stop, duplicate, batch actions, export CSV,
// statistik, sorting kolom, log aktivitas, notifikasi,
// copy detail, print, dan keamanan ekstra.
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --------------- Setup Tabel ---------------
$conn->query("CREATE TABLE IF NOT EXISTS jadwal_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_jadwal VARCHAR(10) NOT NULL,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    waktu_mulai TIME NOT NULL,
    waktu_selesai TIME NOT NULL,
    status_kegiatan ENUM('Akan Datang','Berlangsung','Selesai','Dibatalkan') DEFAULT 'Akan Datang',
    dosen_pembimbing VARCHAR(100) NULL,
    peminjam VARCHAR(100) NULL,
    alasan TEXT NULL,
    link_meeting VARCHAR(255) NULL,
    batas_anggota INT NULL,
    durasi INT NULL,
    notifikasi_menit_sebelum INT NULL,
    waktu_cadangan_menit INT NULL,
    file_upload VARCHAR(255) NULL,
    prioritas ENUM('Tinggi','Sedang','Rendah') DEFAULT 'Sedang',
    eisenhower ENUM('Penting & Mendesak','Penting & Tidak Mendesak','Tidak Penting & Mendesak','Tidak Penting & Tidak Mendesak') DEFAULT 'Penting & Tidak Mendesak',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Tabel log aktivitas
$conn->query("CREATE TABLE IF NOT EXISTS schedule_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jadwal_id INT NOT NULL,
    status_sebelum VARCHAR(30),
    status_sesudah VARCHAR(30),
    user_id INT,
    action VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal_kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// ---------------- Fungsi bantu ----------------
function logActivity($conn, $jadwal_id, $status_sebelum, $status_sesudah, $action = 'update') {
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $stmt = $conn->prepare("INSERT INTO schedule_log (jadwal_id, status_sebelum, status_sesudah, user_id, action) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issis", $jadwal_id, $status_sebelum, $status_sesudah, $uid, $action);
    $stmt->execute();
    $stmt->close();
}

function generateKodeJadwal($conn) {
    $result = $conn->query("SELECT MAX(id) AS max_id FROM jadwal_kegiatan");
    $row = $result->fetch_assoc();
    $num = $row['max_id'] ? $row['max_id'] + 1 : 1;
    return 'JDW' . str_pad($num, 4, '0', STR_PAD_LEFT);
}

// --------------- Tangani aksi POST ---------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Single cancel ---
    if (isset($_POST['action']) && $_POST['action'] == 'cancel' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $res = $conn->query("SELECT status_kegiatan FROM jadwal_kegiatan WHERE id = $id");
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $oldStatus = $row['status_kegiatan'];
            if (!in_array($oldStatus, ['Selesai', 'Dibatalkan'])) {
                $conn->query("UPDATE jadwal_kegiatan SET status_kegiatan = 'Dibatalkan' WHERE id = $id");
                logActivity($conn, $id, $oldStatus, 'Dibatalkan', 'cancel');
            }
        }
        header('Location: jadwal_kegiatan.php?msg=cancelled');
        exit;
    }

    // --- Multicancel ---
    if (isset($_POST['action']) && $_POST['action'] == 'multicancel' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', explode(',', $_POST['selected_ids']));
        $idList = implode(',', $ids);
        $conn->query("UPDATE jadwal_kegiatan SET status_kegiatan = 'Dibatalkan' WHERE id IN ($idList) AND status_kegiatan NOT IN ('Selesai','Dibatalkan')");
        // Log setiap id
        foreach ($ids as $id) {
            $res = $conn->query("SELECT status_kegiatan FROM jadwal_kegiatan WHERE id = $id");
            if ($res->num_rows > 0) {
                $old = $res->fetch_assoc()['status_kegiatan'];
                if (!in_array($old, ['Selesai', 'Dibatalkan'])) {
                    logActivity($conn, $id, $old, 'Dibatalkan', 'multicancel');
                }
            }
        }
        header('Location: jadwal_kegiatan.php?msg=multicancelled');
        exit;
    }

    // --- Multidelete (hapus permanen) ---
    if (isset($_POST['action']) && $_POST['action'] == 'multidelete' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', explode(',', $_POST['selected_ids']));
        $idList = implode(',', $ids);
        $conn->query("DELETE FROM jadwal_kegiatan WHERE id IN ($idList)");
        header('Location: jadwal_kegiatan.php?msg=multideleted');
        exit;
    }

    // --- Multidownload (CSV) ---
    if (isset($_POST['action']) && $_POST['action'] == 'multidownload' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', explode(',', $_POST['selected_ids']));
        $idList = implode(',', $ids);
        $res = $conn->query("SELECT * FROM jadwal_kegiatan WHERE id IN ($idList) ORDER BY tanggal_mulai DESC, waktu_mulai DESC");
        ob_end_clean();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jadwal_terpilih_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Kode', 'Ruangan', 'Kegiatan', 'Peminjam', 'Tgl Mulai', 'Tgl Selesai', 'Waktu Mulai', 'Waktu Selesai', 'Durasi', 'Prioritas', 'Eisenhower', 'Status']);
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [
                $row['kode_jadwal'], $row['kode_ruangan'], $row['nama_kegiatan'], $row['peminjam'],
                $row['tanggal_mulai'], $row['tanggal_selesai'], $row['waktu_mulai'], $row['waktu_selesai'],
                $row['durasi'], $row['prioritas'], $row['eisenhower'], $row['status_kegiatan']
            ]);
        }
        fclose($out);
        exit;
    }

    // --- Start Now (Mulai Sekarang) ---
    if (isset($_POST['action']) && $_POST['action'] == 'start' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $res = $conn->query("SELECT status_kegiatan FROM jadwal_kegiatan WHERE id = $id");
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if ($row['status_kegiatan'] == 'Akan Datang') {
                $conn->query("UPDATE jadwal_kegiatan SET status_kegiatan = 'Berlangsung' WHERE id = $id");
                logActivity($conn, $id, 'Akan Datang', 'Berlangsung', 'start');
            }
        }
        header('Location: jadwal_kegiatan.php?msg=started');
        exit;
    }

    // --- Stop Now (Hentikan / Selesai Sekarang) ---
    if (isset($_POST['action']) && $_POST['action'] == 'stop' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $res = $conn->query("SELECT status_kegiatan FROM jadwal_kegiatan WHERE id = $id");
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if ($row['status_kegiatan'] == 'Berlangsung') {
                $conn->query("UPDATE jadwal_kegiatan SET status_kegiatan = 'Selesai' WHERE id = $id");
                logActivity($conn, $id, 'Berlangsung', 'Selesai', 'stop');
            }
        }
        header('Location: jadwal_kegiatan.php?msg=stopped');
        exit;
    }

    // --- Duplicate jadwal ---
    if (isset($_POST['action']) && $_POST['action'] == 'duplicate' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $res = $conn->query("SELECT * FROM jadwal_kegiatan WHERE id = $id");
        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            // Generate new kode jadwal
            $newKode = generateKodeJadwal($conn);
            $stmt = $conn->prepare("INSERT INTO jadwal_kegiatan (kode_jadwal, kode_ruangan, nama_kegiatan, tanggal_mulai, tanggal_selesai, waktu_mulai, waktu_selesai, status_kegiatan, dosen_pembimbing, peminjam, alasan, link_meeting, batas_anggota, durasi, notifikasi_menit_sebelum, waktu_cadangan_menit, file_upload, prioritas, eisenhower) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $status = 'Akan Datang'; // duplikat selalu akan datang
            $stmt->bind_param("ssssssssssssiiisss", $newKode, $row['kode_ruangan'], $row['nama_kegiatan'], $row['tanggal_mulai'], $row['tanggal_selesai'], $row['waktu_mulai'], $row['waktu_selesai'], $status, $row['dosen_pembimbing'], $row['peminjam'], $row['alasan'], $row['link_meeting'], $row['batas_anggota'], $row['durasi'], $row['notifikasi_menit_sebelum'], $row['waktu_cadangan_menit'], $row['file_upload'], $row['prioritas'], $row['eisenhower']);
            $stmt->execute();
            $newId = $conn->insert_id;
            logActivity($conn, $newId, '', $status, 'duplicate');
        }
        header('Location: jadwal_kegiatan.php?msg=duplicated');
        exit;
    }
}

// ------------------ Parameter filter & sorting ------------------
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$filterStatus = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$filterPrioritas = isset($_GET['prioritas']) ? $conn->real_escape_string($_GET['prioritas']) : '';
$filterEisenhower = isset($_GET['eisenhower']) ? $conn->real_escape_string($_GET['eisenhower']) : '';

// Sorting
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_mulai';
$order = isset($_GET['order']) ? (strtolower($_GET['order']) === 'asc' ? 'ASC' : 'DESC') : 'DESC';
$allowedSorts = ['kode_jadwal', 'nama_kegiatan', 'tanggal_mulai', 'waktu_mulai', 'prioritas', 'status_kegiatan', 'durasi'];
if (!in_array($sort, $allowedSorts)) $sort = 'tanggal_mulai';

$sql = "SELECT j.*, r.nama_ruangan, r.lantai, r.tempat, r.status AS status_ruangan, r.kondisi, r.penanggung_jawab, r.file_surat AS file_surat_ruangan
        FROM jadwal_kegiatan j
        LEFT JOIN cek_ruangan r ON j.kode_ruangan = r.kode_ruangan
        WHERE 1=1";
if (!empty($search)) {
    $sql .= " AND (j.nama_kegiatan LIKE '%$search%' OR j.kode_ruangan LIKE '%$search%' OR j.kode_jadwal LIKE '%$search%' OR j.peminjam LIKE '%$search%')";
}
if (!empty($filterStatus)) {
    $sql .= " AND j.status_kegiatan = '$filterStatus'";
}
if (!empty($filterPrioritas)) {
    $sql .= " AND j.prioritas = '$filterPrioritas'";
}
if (!empty($filterEisenhower)) {
    $sql .= " AND j.eisenhower = '$filterEisenhower'";
}
$sql .= " ORDER BY $sort $order";

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$start = ($page - 1) * $limit;
$countResult = $conn->query($sql);
$totalRows = $countResult->num_rows;
$totalPages = ceil($totalRows / $limit);
$sqlPaged = $sql . " LIMIT $start, $limit";
$result = $conn->query($sqlPaged);

// --- Statistik per status ---
$stats = ['Akan Datang' => 0, 'Berlangsung' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];
$statRes = $conn->query("SELECT status_kegiatan, COUNT(*) AS jumlah FROM jadwal_kegiatan GROUP BY status_kegiatan");
while ($s = $statRes->fetch_assoc()) {
    if (isset($stats[$s['status_kegiatan']])) $stats[$s['status_kegiatan']] = $s['jumlah'];
}

// --- URL helper untuk sorting ---
function sortUrl($field, $currentSort, $currentOrder) {
    $query = $_GET;
    $query['sort'] = $field;
    $query['order'] = ($currentSort === $field && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    return '?' . http_build_query($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Kegiatan - UKM Pemrograman UNICODE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0a0a; --surface: #141414; --border: #2a2a2a;
            --accent: #00d4ff; --accent2: #7b2ff7; --text: #e0e0e0; --text2: #aaaaaa;
            --glow: 0 0 15px rgba(0,212,255,0.3);
            --table-stripe: rgba(255,255,255,0.03);
            --text-on-accent: #000;
                --text: #e0e0e0;   /* putih terang saat dark */

            --danger: #dc3545; --success: #28a745; --warning: #ffc107; --info: #17a2b8; --secondary: #6c757d;
        }
        /* Warna teks otomatis mode */
body .table td {
    color: var(--text) !important;
}
body .table td small.text-muted {
    color: var(--text2) !important; /* var(--text2) juga mengikuti mode */
}
body .table td span.status-badge {
    color: inherit; /* sudah inline, tapi kita pastikan tidak terganggu */
}

        body.light-mode {
            --bg: #f8f9fa; --surface: #ffffff; --border: #dee2e6;
            --accent: #0d6efd; --accent2: #6610f2; --text: #212529; --text2: #495057;
            --glow: 0 0 10px rgba(13,110,253,0.2);
            --table-stripe: rgba(0,0,0,0.03);
            --text-on-accent: #fff;
                --text: #212529;   /* hitam gelap saat light */

        }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0; transition: background 0.3s, color 0.3s; }
        .navbar { background-color: var(--surface) !important; border-bottom: 1px solid var(--border); backdrop-filter: blur(15px); }
        .navbar-brand { font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 1.2rem; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-link { color: var(--text2) !important; } .nav-link:hover { color: var(--accent) !important; }
        .card-custom { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 25px; box-shadow: var(--glow); margin-bottom: 20px; }
        .table { color: var(--text); width: 100%; margin-bottom: 0; }
        .table thead th { background: var(--surface); border-bottom: 2px solid var(--accent); color: var(--accent); white-space: nowrap; cursor: default; }
        .table thead th.sortable { cursor: pointer; user-select: none; }
        .table thead th.sortable:hover { background: var(--accent); color: var(--text-on-accent); }
        .table td, .table th { background: var(--surface); border-color: var(--border); vertical-align: middle; padding: 12px 8px; }
        .table tbody tr:nth-child(even) td { background: var(--table-stripe); }
        .form-control, .form-select { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 12px; padding: 12px 15px; }
        .form-control:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 8px var(--accent); color: var(--text); background: var(--surface); }
        .btn-neon { background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none; color: #fff; padding: 10px 25px; border-radius: 50px; font-weight: 600; transition: all 0.3s; }
        .btn-neon:hover { box-shadow: 0 0 20px var(--accent); transform: translateY(-2px); }
        .btn-outline-neon { border: 2px solid var(--accent); color: var(--accent); background: transparent; padding: 10px 25px; border-radius: 50px; font-weight: 600; transition: all 0.3s; }
        .btn-outline-neon:hover { background: var(--accent); color: var(--text-on-accent); }
        .pagination .page-link { background: var(--surface); border: 1px solid var(--border); color: var(--accent); }
        .pagination .page-item.active .page-link { background: var(--accent); border-color: var(--accent); color: var(--text-on-accent); }
        .mode-toggle { cursor: pointer; background: transparent; border: 2px solid var(--accent); color: var(--accent); padding: 8px 20px; border-radius: 30px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .mode-toggle:hover { background: var(--accent); color: var(--text-on-accent); }
        #liveClock { font-family: 'Orbitron', sans-serif; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 1.3rem; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem; display: inline-block; }
        .aksi-btn { padding: 5px 8px; margin: 2px; font-size: 0.85rem; }
        .checkbox-col, .batch-actions { display: none; }
        .modal-content { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
        .detail-table td { padding: 6px 10px; border-color: var(--border); }
        .detail-table td:first-child { font-weight: 600; color: var(--accent); }
        .stats-card { background: var(--surface); border: 1px solid var(--border); border-radius: 15px; padding: 15px; text-align: center; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-code"></i> UKM PEMOGRAMAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-door-open"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link active" href="jadwal_kegiatan.php"><i class="fas fa-calendar-alt"></i> Jadwal Kegiatan</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_jadwal_kegiatan.php"><i class="fas fa-plus-circle"></i> Tambah Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="testing_jadwal_kegiatan.php"><i class="fas fa-vial"></i> Testing Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            </ul>
            <div class="d-flex align-items-center">
                <span id="liveClock" class="me-3"></span>
                <button id="modeToggle" class="mode-toggle"><i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span></button>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4" style="padding-top: 100px; padding-bottom: 50px;">
    <h2 class="mb-4 fw-bold"><i class="fas fa-calendar-alt" style="color: var(--accent);"></i> Manajemen Jadwal Kegiatan</h2>

    <?php
    $messages = [
        'cancelled' => '✅ Jadwal berhasil dibatalkan.',
        'multicancelled' => '✅ Beberapa jadwal dibatalkan.',
        'multideleted' => '🗑️ Jadwal terpilih dihapus permanen.',
        'started' => '▶️ Jadwal dimulai sekarang.',
        'stopped' => '⏹️ Jadwal dihentikan / selesai.',
        'duplicated' => '📋 Jadwal berhasil diduplikasi.',
    ];
    if (isset($_GET['msg']) && isset($messages[$_GET['msg']])) {
        echo '<div class="alert alert-info alert-dismissible fade show" role="alert">' . $messages[$_GET['msg']] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    ?>

    <!-- Statistik -->
    <div class="row g-3 mb-4">
        <?php foreach ($stats as $statusName => $jumlah): 
            $icon = ['Akan Datang'=>'fa-calendar-plus','Berlangsung'=>'fa-play-circle','Selesai'=>'fa-check-circle','Dibatalkan'=>'fa-ban'];
            $bg = ['Akan Datang'=>'#17a2b8','Berlangsung'=>'#ffc107','Selesai'=>'#28a745','Dibatalkan'=>'#6c757d'];
        ?>
        <div class="col-6 col-md-3">
            <div class="stats-card">
                <i class="fas <?= $icon[$statusName] ?> fa-2x" style="color:<?= $bg[$statusName] ?>"></i>
                <h5 class="mt-2"><?= $jumlah ?></h5>
                <small><?= $statusName ?></small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter & Search -->
    <div class="card-custom">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Cari kegiatan, ruangan..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <?php foreach (['Akan Datang','Berlangsung','Selesai','Dibatalkan'] as $s): ?>
                        <option value="<?= $s ?>" <?= $filterStatus == $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="prioritas" class="form-select">
                    <option value="">Semua Prioritas</option>
                    <?php foreach (['Tinggi','Sedang','Rendah'] as $p): ?>
                        <option value="<?= $p ?>" <?= $filterPrioritas == $p ? 'selected' : '' ?>><?= $p ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="eisenhower" class="form-select">
                    <option value="">Semua Eisenhower</option>
                    <?php foreach (['Penting & Mendesak','Penting & Tidak Mendesak','Tidak Penting & Mendesak','Tidak Penting & Tidak Mendesak'] as $e): ?>
                        <option value="<?= $e ?>" <?= $filterEisenhower == $e ? 'selected' : '' ?>><?= $e ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-flex">
                <button type="submit" class="btn btn-neon me-2"><i class="fas fa-search"></i></button>
                <a href="jadwal_kegiatan.php" class="btn btn-outline-neon"><i class="fas fa-redo"></i></a>
            </div>
        </form>
    </div>

    <!-- Tombol aksi batch & ekspor -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="batch-actions" id="batchActions">
            <button class="btn btn-outline-warning btn-sm" onclick="submitBatch('multicancel')"><i class="fas fa-ban"></i> Batalkan</button>
            <button class="btn btn-outline-danger btn-sm" onclick="submitBatch('multidelete')"><i class="fas fa-trash"></i> Hapus</button>
            <button class="btn btn-outline-info btn-sm" onclick="submitBatch('multidownload')"><i class="fas fa-download"></i> Download CSV</button>
        </div>
        <div>
            <button class="btn btn-outline-neon btn-sm" onclick="exportAllCSV()"><i class="fas fa-file-csv"></i> Ekspor Semua CSV</button>
            <button class="btn btn-outline-neon btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
        </div>
    </div>

    <!-- Tabel Data -->
    <div class="card-custom" style="overflow-x: auto;">
        <form id="batchForm" method="POST">
            <input type="hidden" name="action" id="batchActionInput">
            <input type="hidden" name="selected_ids" id="selectedIdsInput">
        </form>
        <table class="table table-hover align-middle" style="min-width: 1800px;">
            <thead>
                <tr>
                    <th class="checkbox-col"><input type="checkbox" id="selectAll"></th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('kode_jadwal', $sort, $order) ?>'">Kode <i class="fas fa-sort"></i></th>
                    <th>Ruangan</th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('nama_kegiatan', $sort, $order) ?>'">Kegiatan <i class="fas fa-sort"></i></th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('tanggal_mulai', $sort, $order) ?>'">Tanggal <i class="fas fa-sort"></i></th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('waktu_mulai', $sort, $order) ?>'">Waktu <i class="fas fa-sort"></i></th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('durasi', $sort, $order) ?>'">Durasi</th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('prioritas', $sort, $order) ?>'">Prioritas</th>
                    <th class="sortable" onclick="window.location='<?= sortUrl('status_kegiatan', $sort, $order) ?>'">Status <i class="fas fa-sort"></i></th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): 
                        $status = $row['status_kegiatan'];
                        $colorMap = ['Akan Datang'=>'#17a2b8','Berlangsung'=>'#ffc107','Selesai'=>'#28a745','Dibatalkan'=>'#6c757d'];
                        $color = $colorMap[$status] ?? '#00d4ff';
                    ?>
                        <tr>
                            <td class="checkbox-col">
                                <input type="checkbox" class="row-checkbox" value="<?= $row['id'] ?>">
                            </td>
                            <td><strong><?= htmlspecialchars($row['kode_jadwal']) ?></strong></td>
                            <td>
                                <span class="d-block"><?= htmlspecialchars($row['nama_ruangan']) ?></span>
                                <small class="text-muted">Lt.<?= $row['lantai'] ?> - <?= htmlspecialchars($row['tempat']) ?></small>
                            </td>
                            <td>
                                <span class="d-block"><?= htmlspecialchars($row['nama_kegiatan']) ?></span>
                                <small class="text-muted"><?= htmlspecialchars($row['peminjam'] ?? '-') ?></small>
                            </td>
                            <td><?= $row['tanggal_mulai'] ?> <br> s/d <?= $row['tanggal_selesai'] ?></td>
                            <td><?= substr($row['waktu_mulai'], 0, 5) ?> - <?= substr($row['waktu_selesai'], 0, 5) ?></td>
                            <td><?= $row['durasi'] ?> menit</td>
                            <td><span class="badge bg-<?= $row['prioritas']=='Tinggi'?'danger':($row['prioritas']=='Sedang'?'warning':'secondary') ?>"><?= $row['prioritas'] ?></span></td>
                            <td><span class="status-badge" style="background: <?= $color ?>20; color: <?= $color ?>; border: 1px solid <?= $color ?>;"><?= $status ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-neon aksi-btn show-btn"
                                    data-kode="<?= htmlspecialchars($row['kode_jadwal']) ?>"
                                    data-ruangan="<?= htmlspecialchars($row['nama_ruangan']) ?>"
                                    data-lantai="<?= $row['lantai'] ?>"
                                    data-tempat="<?= htmlspecialchars($row['tempat']) ?>"
                                    data-status-ruangan="<?= $row['status_ruangan'] ?>"
                                    data-kondisi-ruangan="<?= $row['kondisi'] ?>"
                                    data-pj-ruangan="<?= htmlspecialchars($row['penanggung_jawab']) ?>"
                                    data-file-ruangan="<?= htmlspecialchars($row['file_surat_ruangan'] ?? '') ?>"
                                    data-kegiatan="<?= htmlspecialchars($row['nama_kegiatan']) ?>"
                                    data-peminjam="<?= htmlspecialchars($row['peminjam'] ?? '-') ?>"
                                    data-dosen="<?= htmlspecialchars($row['dosen_pembimbing'] ?? '-') ?>"
                                    data-tanggal="<?= $row['tanggal_mulai'] ?> s/d <?= $row['tanggal_selesai'] ?>"
                                    data-waktu="<?= substr($row['waktu_mulai'],0,5) ?> - <?= substr($row['waktu_selesai'],0,5) ?>"
                                    data-durasi="<?= $row['durasi'] ?> menit"
                                    data-prioritas="<?= $row['prioritas'] ?>"
                                    data-eisenhower="<?= $row['eisenhower'] ?>"
                                    data-alasan="<?= htmlspecialchars($row['alasan'] ?? '-') ?>"
                                    data-link="<?= htmlspecialchars($row['link_meeting'] ?? '-') ?>"
                                    data-batas-anggota="<?= $row['batas_anggota'] ?>"
                                    data-notifikasi="<?= $row['notifikasi_menit_sebelum'] ?> menit"
                                    data-cadangan="<?= $row['waktu_cadangan_menit'] ?> menit"
                                    data-status="<?= $status ?>"
                                    data-file="<?= htmlspecialchars($row['file_upload'] ?? '') ?>"
                                    title="Lihat Detail"><i class="fas fa-eye"></i></button>

                                <!-- Edit -->
                                <a href="edit_jadwal_kegiatan.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary aksi-btn" title="Edit"><i class="fas fa-edit"></i></a>

                                <!-- Start Now -->
                                <?php if ($status == 'Akan Datang'): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="start">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success aksi-btn" title="Mulai Sekarang"><i class="fas fa-play"></i></button>
                                </form>
                                <?php endif; ?>

                                <!-- Stop Now -->
                                <?php if ($status == 'Berlangsung'): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="stop">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger aksi-btn" title="Hentikan / Selesai"><i class="fas fa-stop"></i></button>
                                </form>
                                <?php endif; ?>

                                <!-- Duplicate -->
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="action" value="duplicate">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-info aksi-btn" title="Duplikasi"><i class="fas fa-copy"></i></button>
                                </form>

                                <!-- Cancel (Batalkan) hanya jika bukan Selesai/Dibatalkan -->
                                <?php if (!in_array($status, ['Selesai', 'Dibatalkan'])): ?>
                                <button class="btn btn-sm btn-outline-warning aksi-btn cancel-btn"
                                    data-id="<?= $row['id'] ?>"
                                    data-kode="<?= htmlspecialchars($row['kode_jadwal']) ?>"
                                    data-kegiatan="<?= htmlspecialchars($row['nama_kegiatan']) ?>"
                                    title="Batalkan"><i class="fas fa-ban"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center text-muted">Belum ada jadwal kegiatan.</td></tr>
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

<!-- Modal Show Detail -->
<div class="modal fade" id="showModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Jadwal Kegiatan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="showModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-outline-neon" onclick="copyDetailToClipboard()"><i class="fas fa-copy"></i> Salin</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Batalkan -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="cancelForm">
      <input type="hidden" name="action" value="cancel">
      <input type="hidden" name="id" id="cancelId">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi Pembatalan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Apakah Anda yakin ingin membatalkan jadwal <strong id="cancelKegiatan"></strong>?</p>
          <small class="text-muted">Status akan berubah menjadi "Dibatalkan".</small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tidak</button>
          <button type="submit" class="btn btn-warning">Ya, Batalkan</button>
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
function updateClock() { const now = new Date(); document.getElementById('liveClock').textContent = now.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'}); }
setInterval(updateClock, 1000); updateClock();

// Anti inspect & offline
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', function(e) { if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key==='I'||e.key==='J')) || (e.ctrlKey && e.key==='U')) { e.preventDefault(); return false; } });
document.addEventListener('dragstart', e => e.preventDefault());
setInterval(function() { const before = new Date().getTime(); debugger; const after = new Date().getTime(); if (after - before > 100) console.clear(); }, 1000);
function checkOffline() { if (!navigator.onLine) window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php'; }
window.addEventListener('offline', checkOffline); window.addEventListener('load', checkOffline); setInterval(checkOffline, 4000);

// ============= SHOW MODAL (LENGKAP) =============
document.querySelectorAll('.show-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const d = this.dataset;
        let html = '<div class="table-responsive"><table class="table table-sm detail-table" id="detailContent">';
        const rows = [
            ['Kode Jadwal', d.kode],
            ['Ruangan', `${d.ruangan} (Lt.${d.lantai} - ${d.tempat})`],
            ['Status Ruangan', d.statusRuangan || '-'],
            ['Kondisi Ruangan', d.kondisiRuangan || '-'],
            ['Penanggung Jawab Ruangan', d.pjRuangan || '-'],
            ['File Surat Ruangan', d.fileRuangan ? `<a href="${d.fileRuangan}" target="_blank" class="btn btn-sm btn-outline-neon"><i class="fas fa-file-pdf"></i> Lihat</a>` : '-'],
            ['Nama Kegiatan', d.kegiatan],
            ['Peminjam', d.peminjam],
            ['Dosen Pembimbing', d.dosen],
            ['Tanggal', d.tanggal],
            ['Waktu', d.waktu],
            ['Durasi', d.durasi],
            ['Prioritas', d.prioritas],
            ['Eisenhower', d.eisenhower],
            ['Alasan', d.alasan],
            ['Link Meeting', d.link],
            ['Batas Anggota', d.batasAnggota || '-'],
            ['Notifikasi Sebelum Selesai', d.notifikasi || '-'],
            ['Waktu Cadangan', d.cadangan || '-'],
            ['Status Kegiatan', d.status],
            ['File Kegiatan', d.file ? `<a href="${d.file}" target="_blank" class="btn btn-sm btn-outline-neon"><i class="fas fa-file-pdf"></i> Lihat</a>` : '-']
        ];
        rows.forEach(([label, value]) => { html += `<tr><td>${label}</td><td>${value}</td></tr>`; });
        html += '</table></div>';
        document.getElementById('showModalBody').innerHTML = html;
        new bootstrap.Modal(document.getElementById('showModal')).show();
    });
});

function copyDetailToClipboard() {
    const table = document.getElementById('detailContent');
    if (!table) return;
    let text = '';
    table.querySelectorAll('tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        if (cells.length >= 2) text += `${cells[0].innerText}: ${cells[1].innerText}\n`;
    });
    navigator.clipboard.writeText(text).then(() => alert('Detail disalin ke clipboard!'));
}

// ============= CANCEL MODAL =============
document.querySelectorAll('.cancel-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('cancelId').value = this.dataset.id;
        document.getElementById('cancelKegiatan').textContent = this.dataset.kegiatan + ' (' + this.dataset.kode + ')';
        new bootstrap.Modal(document.getElementById('cancelModal')).show();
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
    batchActionsDiv.style.display = enable ? 'flex' : 'none';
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

function submitBatch(action) {
    const ids = getSelectedIds();
    if (ids.length === 0) { alert('Pilih minimal satu jadwal.'); return; }
    if (action === 'multidelete' && !confirm('Hapus permanen jadwal terpilih?')) return;
    document.getElementById('selectedIdsInput').value = ids.join(',');
    document.getElementById('batchActionInput').value = action;
    document.getElementById('batchForm').submit();
}

// ============= EKSPOR SEMUA CSV =============
function exportAllCSV() {
    window.location.href = 'export_jadwal_csv.php';
}

// ============= NOTIFIKASI BROWSER =============
function checkNotifications() {
    if (!("Notification" in window)) return;
    if (Notification.permission === "default") {
        Notification.requestPermission();
    }
    if (Notification.permission === "granted") {
        // Cek jadwal yang akan dimulai dalam waktu dekat (misal 5 menit)
        fetch('get_upcoming_schedule.php')
            .then(res => res.json())
            .then(data => {
                data.forEach(item => {
                    new Notification(`⏰ ${item.nama_kegiatan}`, {
                        body: `Dimulai pukul ${item.waktu_mulai} di ${item.ruangan}`,
                        icon: 'logo.png'
                    });
                });
            })
            .catch(() => {});
    }
}
setInterval(checkNotifications, 60000); // setiap menit
checkNotifications();
</script>
</body>
</html>