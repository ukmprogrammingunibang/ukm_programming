<?php
// =====================================================
// testing_ruangan.php - UKM Pemrograman UNICODE
// Fitur: deteksi ruangan di cek_ruangan / sampah,
// real-time AJAX, history, quick restore/edit
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle AJAX search
if (isset($_GET['action']) && $_GET['action'] == 'search') {
    $keyword = $_GET['q'] ?? '';
    $response = ['found_active' => null, 'found_trash' => null, 'in_use' => false];

    if (!empty($keyword)) {
        // Cek di cek_ruangan
        $stmt = $conn->prepare("SELECT * FROM cek_ruangan WHERE kode_ruangan = ? OR nama_ruangan LIKE ? OR penanggung_jawab LIKE ? LIMIT 1");
        $like = "%$keyword%";
        $stmt->bind_param("sss", $keyword, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            // Cek apakah sedang digunakan
            $today = date('Y-m-d');
            $timeNow = date('H:i:s');
            $kode = $row['kode_ruangan'];
            $jadwal = $conn->query("SELECT id FROM jadwal_kegiatan 
                WHERE kode_ruangan = '$kode' 
                AND status_kegiatan = 'Berlangsung'
                AND tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'
                AND waktu_mulai <= '$timeNow' AND waktu_selesai >= '$timeNow' LIMIT 1");
            $in_use = $jadwal->num_rows > 0;
            $response['found_active'] = [
                'id' => $row['id'],
                'kode' => $row['kode_ruangan'],
                'nama' => $row['nama_ruangan'],
                'lantai' => $row['lantai'],
                'tempat' => $row['tempat'],
                'pj' => $row['penanggung_jawab'],
                'hari' => $row['hari'],
                'buka' => substr($row['waktu_buka'], 0, 5),
                'tutup' => substr($row['waktu_tutup'], 0, 5),
                'rutin' => $row['rutin'],
                'status' => $row['status'],
                'kondisi' => $row['kondisi'],
                'in_use' => $in_use
            ];
        } else {
            // Cek di sampah
            $stmt = $conn->prepare("SELECT * FROM sampah_ruangan WHERE kode_ruangan = ? OR nama_ruangan LIKE ? OR penanggung_jawab LIKE ? LIMIT 1");
            $stmt->bind_param("sss", $keyword, $like, $like);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $response['found_trash'] = [
                    'id' => $row['id'],
                    'kode' => $row['kode_ruangan'],
                    'nama' => $row['nama_ruangan'],
                    'lantai' => $row['lantai'],
                    'tempat' => $row['tempat'],
                    'pj' => $row['penanggung_jawab'],
                    'hari' => $row['hari'],
                    'buka' => substr($row['waktu_buka'], 0, 5),
                    'tutup' => substr($row['waktu_tutup'], 0, 5),
                    'rutin' => $row['rutin'],
                    'status' => $row['status'],
                    'kondisi' => $row['kondisi'],
                    'deleted_at' => $row['deleted_at']
                ];
            }
        }
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Handle restore langsung (mini POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'restore' && !empty($_POST['trash_id'])) {
    $trashId = (int)$_POST['trash_id'];
    $row = $conn->query("SELECT * FROM sampah_ruangan WHERE id = $trashId")->fetch_assoc();
    if ($row) {
        // Cek duplikat di aktif
        $exist = $conn->query("SELECT id FROM cek_ruangan WHERE kode_ruangan = '{$row['kode_ruangan']}'");
        if ($exist->num_rows > 0) {
            $message = 'Kode ruangan sudah ada di daftar aktif.';
        } else {
            $stmt = $conn->prepare("INSERT INTO cek_ruangan 
                (kode_ruangan, nama_ruangan, lantai, tempat, penanggung_jawab, file_surat, hari, waktu_buka, waktu_tutup, rutin, status, kondisi, created_at) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssissssssssss", 
                $row['kode_ruangan'], $row['nama_ruangan'], $row['lantai'], $row['tempat'],
                $row['penanggung_jawab'], $row['file_surat'], $row['hari'],
                $row['waktu_buka'], $row['waktu_tutup'], $row['rutin'],
                $row['status'], $row['kondisi'], $row['created_at']);
            $stmt->execute();
            $stmt->close();
            $conn->query("DELETE FROM sampah_ruangan WHERE id = $trashId");
            $message = 'Ruangan berhasil dipulihkan.';
        }
    } else {
        $message = 'Data tidak ditemukan.';
    }
    header('Location: testing_ruangan.php?msg=' . urlencode($message ?? ''));
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing Ruangan - UKM Pemrograman UNICODE</title>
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
            margin-bottom: 20px;
        }
        .search-box {
            display: flex; gap: 10px;
        }
        .result-card {
            transition: all 0.3s; padding: 20px;
        }
        .status-active { border-left: 5px solid #00ff88; }
        .status-trash { border-left: 5px solid #ffaa00; }
        .status-notfound { border-left: 5px solid #ff3860; }
        #liveClock {
            font-family: 'Orbitron', sans-serif;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            font-size: 1.3rem;
        }
        .mode-toggle {
            cursor: pointer; background: transparent; border: 2px solid var(--accent);
            color: var(--accent); padding: 8px 20px; border-radius: 30px;
            font-weight: 600; display: flex; align-items: center; gap: 8px;
        }
        .mode-toggle:hover { background: var(--accent); color: #000; }
        .history-item {
            cursor: pointer; padding: 5px 10px; border-radius: 20px; background: rgba(0,212,255,0.1); margin: 2px;
            display: inline-block; font-size: 0.9rem;
        }
        .history-item:hover { background: rgba(0,212,255,0.3); }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-code"></i> UKM PEMOGRAMAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_ruangan.php"><i class="fas fa-plus-circle"></i> Tambah</a></li>
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-list"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link active" href="testing_ruangan.php"><i class="fas fa-search-location"></i> Testing</a></li>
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

<div class="container" style="padding-top: 100px; padding-bottom: 50px;">
    <h2 class="mb-4 fw-bold"><i class="fas fa-search-location" style="color: var(--accent);"></i> Cek Keberadaan Ruangan</h2>

    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Kotak Pencarian -->
    <div class="card-custom">
        <div class="search-box">
            <input type="text" id="searchInput" class="form-control" placeholder="Masukkan kode, nama, atau penanggung jawab..." autocomplete="off">
            <button class="btn btn-neon" onclick="searchRoom()"><i class="fas fa-search"></i> Cari</button>
        </div>
        <!-- Riwayat Pencarian -->
        <div class="mt-3" id="historyContainer">
            <small class="text-muted">Riwayat:</small>
            <div id="historyTags"></div>
        </div>
    </div>

    <!-- Hasil Pencarian -->
    <div id="resultArea"></div>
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

// Anti inspect & offline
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

// ============= Riwayat Pencarian (localStorage) =============
let history = JSON.parse(localStorage.getItem('search_history') || '[]');
function renderHistory() {
    const container = document.getElementById('historyTags');
    container.innerHTML = history.map((item, idx) => 
        `<span class="history-item" onclick="document.getElementById('searchInput').value='${item}';searchRoom();">${item}</span>`
    ).join('');
}
renderHistory();
function addToHistory(keyword) {
    if (!keyword) return;
    history = history.filter(h => h !== keyword);
    history.unshift(keyword);
    if (history.length > 5) history.pop();
    localStorage.setItem('search_history', JSON.stringify(history));
    renderHistory();
}

// ============= Pencarian AJAX =============
async function searchRoom() {
    const keyword = document.getElementById('searchInput').value.trim();
    if (keyword.length < 2) {
        document.getElementById('resultArea').innerHTML = '<div class="alert alert-warning">Masukkan minimal 2 karakter.</div>';
        return;
    }
    addToHistory(keyword);
    document.getElementById('resultArea').innerHTML = '<div class="text-center"><div class="spinner-border text-info" role="status"></div></div>';
    try {
        const response = await fetch('testing_ruangan.php?action=search&q=' + encodeURIComponent(keyword));
        const data = await response.json();
        displayResult(data);
    } catch (err) {
        document.getElementById('resultArea').innerHTML = '<div class="alert alert-danger">Gagal menghubungi server.</div>';
    }
}
// Enter key trigger
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchRoom();
});

function displayResult(data) {
    let html = '';
    if (data.found_active) {
        const r = data.found_active;
        html = `
        <div class="card-custom result-card status-active">
            <h5><i class="fas fa-check-circle text-success"></i> Ruangan Ditemukan (Aktif)</h5>
            <table class="table table-sm table-borderless mb-3" style="color: var(--text);">
                <tr><td style="width:40%">Kode</td><td><strong>${r.kode}</strong></td></tr>
                <tr><td>Nama</td><td>${r.nama}</td></tr>
                <tr><td>Lantai</td><td>${r.lantai}</td></tr>
                <tr><td>Tempat</td><td>${r.tempat}</td></tr>
                <tr><td>Penanggung Jawab</td><td>${r.pj}</td></tr>
                <tr><td>Hari</td><td>${r.hari}</td></tr>
                <tr><td>Jam</td><td>${r.buka} - ${r.tutup}</td></tr>
                <tr><td>Status</td><td><span class="badge bg-primary">${r.status}</span></td></tr>
                <tr><td>Kondisi</td><td>${r.kondisi}</td></tr>
                <tr><td>Sedang Digunakan?</td><td>${r.in_use ? '<span class="badge bg-danger">Ya, sedang dipakai</span>' : '<span class="badge bg-success">Tidak</span>'}</td></tr>
            </table>
            <a href="edit_ruangan.php?id=${r.id}" class="btn btn-sm btn-outline-neon"><i class="fas fa-edit"></i> Edit</a>
        </div>`;
    } else if (data.found_trash) {
        const r = data.found_trash;
        html = `
        <div class="card-custom result-card status-trash">
            <h5><i class="fas fa-trash-alt text-warning"></i> Ruangan di Tempat Sampah</h5>
            <table class="table table-sm table-borderless mb-3" style="color: var(--text);">
                <tr><td style="width:40%">Kode</td><td><strong>${r.kode}</strong></td></tr>
                <tr><td>Nama</td><td>${r.nama}</td></tr>
                <tr><td>Lantai</td><td>${r.lantai}</td></tr>
                <tr><td>Tempat</td><td>${r.tempat}</td></tr>
                <tr><td>Penanggung Jawab</td><td>${r.pj}</td></tr>
                <tr><td>Dihapus Tanggal</td><td>${r.deleted_at ? r.deleted_at.substring(0,10) : '-'}</td></tr>
                <tr><td>Status Sebelum Dihapus</td><td>${r.status}</td></tr>
            </table>
            <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="restore">
                <input type="hidden" name="trash_id" value="${r.id}">
                <button type="submit" class="btn btn-sm btn-outline-neon"><i class="fas fa-trash-restore"></i> Pulihkan</button>
            </form>
        </div>`;
    } else {
        html = `
        <div class="card-custom result-card status-notfound">
            <h5><i class="fas fa-times-circle text-danger"></i> Ruangan Tidak Ditemukan</h5>
            <p>Data tidak ada di daftar aktif maupun tempat sampah.</p>
        </div>`;
    }
    document.getElementById('resultArea').innerHTML = html;
}
</script>
</body>
</html>