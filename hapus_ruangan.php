<?php
// =====================================================
// hapus_ruangan.php - UKM Pemrograman UNICODE
// Tempat Sampah (Trash) : restore & hapus permanen
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Pastikan tabel sampah_ruangan ada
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
    status ENUM('Tersedia','Check Out','Sedang Digunakan','Dipesan','Dibatalkan','Ditutup Operasional','Terkunci','Melebihi Waktu','Buka Umum','Kuota Penuh','Jangan Diganggu','Dihentikan Paksa') DEFAULT 'Tersedia',
    kondisi ENUM('Normal','Sebelum Pakai','Setelah Pakai','Pemeliharaan','Perbaikan','Renovasi','Bersih','Kotor','Sedang Dibersihkan','Sterilisasi','Siap Digunakan') DEFAULT 'Normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Restore single
    if (isset($_POST['action']) && $_POST['action'] == 'restore' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $conn->query("SELECT * FROM sampah_ruangan WHERE id = $id")->fetch_assoc();
        if ($row) {
            // Cek apakah kode ruangan sudah ada di cek_ruangan (hindari duplikat)
            $exist = $conn->query("SELECT id FROM cek_ruangan WHERE kode_ruangan = '{$row['kode_ruangan']}'");
            if ($exist->num_rows > 0) {
                header('Location: hapus_ruangan.php?msg=duplicate&kode=' . urlencode($row['kode_ruangan']));
                exit;
            }
            // Pindahkan kembali ke cek_ruangan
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
            // Hapus dari sampah
            $conn->query("DELETE FROM sampah_ruangan WHERE id = $id");
        }
        header('Location: hapus_ruangan.php?msg=restored');
        exit;
    }

    // Hapus permanen single
    if (isset($_POST['action']) && $_POST['action'] == 'delete_permanent' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $row = $conn->query("SELECT * FROM sampah_ruangan WHERE id = $id")->fetch_assoc();
        if ($row) {
            // Hapus file surat jika ada
            if (!empty($row['file_surat']) && file_exists($row['file_surat'])) {
                unlink($row['file_surat']);
            }
            $conn->query("DELETE FROM sampah_ruangan WHERE id = $id");
        }
        header('Location: hapus_ruangan.php?msg=permanent_deleted');
        exit;
    }

    // Batch restore
    if (isset($_POST['action']) && $_POST['action'] == 'multirestore' && !empty($_POST['selected_ids'])) {
        $ids = explode(',', $_POST['selected_ids']);
        $duplicates = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            $row = $conn->query("SELECT * FROM sampah_ruangan WHERE id = $id")->fetch_assoc();
            if ($row) {
                $exist = $conn->query("SELECT id FROM cek_ruangan WHERE kode_ruangan = '{$row['kode_ruangan']}'");
                if ($exist->num_rows > 0) {
                    $duplicates[] = $row['kode_ruangan'];
                    continue;
                }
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
                $conn->query("DELETE FROM sampah_ruangan WHERE id = $id");
            }
        }
        if (!empty($duplicates)) {
            $msg = 'restored_partial&duplicates=' . urlencode(implode(',', $duplicates));
        } else {
            $msg = 'multirestored';
        }
        header('Location: hapus_ruangan.php?msg=' . $msg);
        exit;
    }

    // Batch hapus permanen
    if (isset($_POST['action']) && $_POST['action'] == 'multipermanent' && !empty($_POST['selected_ids'])) {
        $ids = explode(',', $_POST['selected_ids']);
        foreach ($ids as $id) {
            $id = (int)$id;
            $row = $conn->query("SELECT * FROM sampah_ruangan WHERE id = $id")->fetch_assoc();
            if ($row) {
                if (!empty($row['file_surat']) && file_exists($row['file_surat'])) {
                    unlink($row['file_surat']);
                }
                $conn->query("DELETE FROM sampah_ruangan WHERE id = $id");
            }
        }
        header('Location: hapus_ruangan.php?msg=multipermanent');
        exit;
    }
}

// Pencarian & filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$filterHari = isset($_GET['hari']) ? $conn->real_escape_string($_GET['hari']) : '';

$sql = "SELECT * FROM sampah_ruangan WHERE 1=1";
if (!empty($search)) {
    $sql .= " AND (nama_ruangan LIKE '%$search%' OR kode_ruangan LIKE '%$search%' OR penanggung_jawab LIKE '%$search%')";
}
if (!empty($filterHari)) {
    $sql .= " AND FIND_IN_SET('$filterHari', REPLACE(hari, ', ', ',')) > 0";
}
$sql .= " ORDER BY deleted_at DESC";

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
    <title>Tempat Sampah - UKM Pemrograman UNICODE</title>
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
        .aksi-btn { padding: 5px 10px; margin: 2px; }
        .full-width-container { width: 100%; padding-left: 15px; padding-right: 15px; }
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
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-list"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link active" href="hapus_ruangan.php"><i class="fas fa-trash-alt"></i> Sampah</a></li>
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
    <h2 class="mb-4 fw-bold"><i class="fas fa-trash-alt" style="color: var(--accent);"></i> Tempat Sampah</h2>

    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <?php
        $msg = $_GET['msg'];
        if ($msg == 'restored') echo "✅ Ruangan berhasil dipulihkan.";
        elseif ($msg == 'permanent_deleted') echo "🗑️ Ruangan dihapus permanen.";
        elseif ($msg == 'multirestored') echo "✅ Ruangan terpilih berhasil dipulihkan.";
        elseif ($msg == 'restored_partial') echo "⚠️ Beberapa ruangan tidak bisa dipulihkan karena kode sudah ada: " . ($_GET['duplicates'] ?? '');
        elseif ($msg == 'multipermanent') echo "🗑️ Ruangan terpilih dihapus permanen.";
        elseif ($msg == 'duplicate') echo "⚠️ Gagal memulihkan: kode ruangan " . ($_GET['kode'] ?? '') . " sudah ada di daftar aktif.";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Search & Filter -->
    <div class="card-custom mb-4">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, penanggung jawab..." value="<?= htmlspecialchars($search) ?>">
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
            <div class="col-md-2 d-flex">
                <button type="submit" class="btn btn-neon me-2"><i class="fas fa-search"></i> Cari</button>
                <a href="hapus_ruangan.php" class="btn btn-outline-neon"><i class="fas fa-redo"></i></a>
            </div>
        </form>
    </div>

    <!-- Batch Actions -->
    <div class="batch-actions mb-3" id="batchActions">
        <button class="btn btn-outline-neon" onclick="submitBatchRestore()"><i class="fas fa-trash-restore"></i> Pulihkan Terpilih</button>
        <button class="btn btn-outline-danger ms-2" onclick="submitBatchPermanent()"><i class="fas fa-skull"></i> Hapus Permanen</button>
    </div>

    <!-- Tabel Data Sampah -->
    <div class="card-custom" style="overflow-x: auto;">
        <form id="batchForm" method="POST">
            <input type="hidden" name="action" id="batchActionInput">
            <input type="hidden" name="selected_ids" id="selectedIdsInput">
        </form>
        <table class="table table-hover align-middle" style="min-width: 1200px;">
            <thead>
                <tr>
                    <th class="checkbox-col"><input type="checkbox" id="selectAll"></th>
                    <th>Kode</th>
                    <th>Nama Ruangan</th>
                    <th>Lantai</th>
                    <th>Tempat</th>
                    <th>PJ</th>
                    <th>Hari</th>
                    <th>Buka</th>
                    <th>Tutup</th>
                    <th>Status</th>
                    <th>Kondisi</th>
                    <th>Dihapus Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td class="checkbox-col"><input type="checkbox" class="row-checkbox" value="<?= $row['id'] ?>"></td>
                            <td><strong><?= htmlspecialchars($row['kode_ruangan']) ?></strong></td>
                            <td><?= htmlspecialchars($row['nama_ruangan']) ?></td>
                            <td><?= $row['lantai'] ?></td>
                            <td><?= htmlspecialchars($row['tempat']) ?></td>
                            <td><?= htmlspecialchars($row['penanggung_jawab']) ?></td>
                            <td><?= htmlspecialchars($row['hari']) ?></td>
                            <td><?= substr($row['waktu_buka'],0,5) ?></td>
                            <td><?= substr($row['waktu_tutup'],0,5) ?></td>
                            <td><?= $row['status'] ?></td>
                            <td><?= $row['kondisi'] ?></td>
                            <td><?= date('d-m-Y H:i', strtotime($row['deleted_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-neon aksi-btn restore-btn" data-id="<?= $row['id'] ?>" title="Pulihkan"><i class="fas fa-trash-restore"></i></button>
                                <button class="btn btn-sm btn-outline-danger aksi-btn permanent-btn" data-id="<?= $row['id'] ?>" title="Hapus Permanen"><i class="fas fa-skull"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="13" class="text-center text-muted">Tempat sampah kosong.</td></tr>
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

<!-- Modal Konfirmasi Restore & Hapus Permanen -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="confirmForm">
      <input type="hidden" name="action" id="confirmAction">
      <input type="hidden" name="id" id="confirmId">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="confirmTitle">Konfirmasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="confirmBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger" id="confirmSubmit">Ya</button>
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

// ============= SINGLE ACTION MODAL =============
const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
const confirmForm = document.getElementById('confirmForm');
const confirmAction = document.getElementById('confirmAction');
const confirmId = document.getElementById('confirmId');
const confirmTitle = document.getElementById('confirmTitle');
const confirmBody = document.getElementById('confirmBody');
const confirmSubmit = document.getElementById('confirmSubmit');

function setConfirm(action, id, title, body, btnText, btnClass) {
    confirmAction.value = action;
    confirmId.value = id;
    confirmTitle.textContent = title;
    confirmBody.textContent = body;
    confirmSubmit.textContent = btnText;
    confirmSubmit.className = 'btn ' + btnClass;
}

document.querySelectorAll('.restore-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        setConfirm('restore', this.dataset.id, 'Pulihkan Ruangan', 'Anda yakin ingin memulihkan ruangan ini ke daftar aktif?', 'Pulihkan', 'btn-success');
        confirmModal.show();
    });
});

document.querySelectorAll('.permanent-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        setConfirm('delete_permanent', this.dataset.id, 'Hapus Permanen', 'Data dan file surat akan dihapus total dan tidak bisa dikembalikan. Lanjutkan?', 'Hapus Permanen', 'btn-danger');
        confirmModal.show();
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
    rowCheckboxes.forEach(cb => cb.checked = this.checked);
});

function getSelectedIds() {
    return Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
}

function submitBatchRestore() {
    const ids = getSelectedIds();
    if (ids.length === 0) { alert('Pilih minimal satu ruangan.'); return; }
    document.getElementById('selectedIdsInput').value = ids.join(',');
    document.getElementById('batchActionInput').value = 'multirestore';
    document.getElementById('batchForm').submit();
}

function submitBatchPermanent() {
    const ids = getSelectedIds();
    if (ids.length === 0) { alert('Pilih minimal satu ruangan.'); return; }
    if (!confirm('Hapus permanen ' + ids.length + ' ruangan terpilih? File surat juga akan dihapus.')) return;
    document.getElementById('selectedIdsInput').value = ids.join(',');
    document.getElementById('batchActionInput').value = 'multipermanent';
    document.getElementById('batchForm').submit();
}
</script>
</body>
</html>