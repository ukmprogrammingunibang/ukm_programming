<?php
session_start();
require_once 'koneksi.php';

// Pastikan kolom updated_at ada
$conn->query("ALTER TABLE jurusan ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");

// --- PROSES POST (Batch Delete & Download) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'delete_selected' && !empty($_POST['ids'])) {
        $ids = array_map('intval', explode(',', $_POST['ids']));
        $conn->query("DELETE FROM jurusan WHERE id IN (" . implode(',', $ids) . ")");
        header('Location: data_jurusan.php?msg=deleted');
        exit;
    }
    if (isset($_POST['action']) && $_POST['action'] === 'download_selected' && !empty($_POST['ids'])) {
        $ids = array_map('intval', explode(',', $_POST['ids']));
        $res = $conn->query("SELECT * FROM jurusan WHERE id IN (" . implode(',', $ids) . ")");
        exportCSV($res);
        exit;
    }
}

// --- EKSPOR SEMUA (CSV) ---
if (isset($_GET['export']) && $_GET['export'] === 'all') {
    $sqlExport = buildBaseQuery();
    $resExport = $conn->query($sqlExport);
    exportCSV($resExport);
    exit;
}

// Fungsi untuk membangun query dasar (digunakan ulang)
function buildBaseQuery() {
    global $conn;
    $search = $_GET['search'] ?? '';
    $filterFakultas = $_GET['fakultas'] ?? '';
    $filterJenjang = $_GET['jenjang'] ?? '';
    $filterStatus = $_GET['status'] ?? '';

    $sql = "SELECT * FROM jurusan WHERE 1=1";
    if (!empty($search)) {
        $searchEsc = $conn->real_escape_string($search);
        $sql .= " AND (nama_jurusan LIKE '%$searchEsc%' OR kode_jurusan LIKE '%$searchEsc%' OR fakultas LIKE '%$searchEsc%')";
    }
    if (!empty($filterFakultas)) {
        $filterFakultasEsc = $conn->real_escape_string($filterFakultas);
        $sql .= " AND fakultas = '$filterFakultasEsc'";
    }
    if (!empty($filterJenjang)) {
        $filterJenjangEsc = $conn->real_escape_string($filterJenjang);
        $sql .= " AND jenjang = '$filterJenjangEsc'";
    }
    if (!empty($filterStatus)) {
        $filterStatusEsc = $conn->real_escape_string($filterStatus);
        $sql .= " AND status = '$filterStatusEsc'";
    }
    return $sql;
}

function exportCSV($res) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="jurusan_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode','Nama','Jenjang','Fakultas','Akreditasi','Penanggung Jawab','Deskripsi','Status','Dibuat','Diedit']);
    while ($r = $res->fetch_assoc()) {
        fputcsv($out, [
            $r['kode_jurusan'], $r['nama_jurusan'], $r['jenjang'], $r['fakultas'],
            $r['akreditasi'], $r['penanggung_jawab'], $r['deskripsi'], $r['status'],
            $r['created_at'], $r['updated_at'] ?? 'Belum Diedit'
        ]);
    }
    fclose($out);
    exit;
}

// --- Parameter Filter & Search ---
$search = $_GET['search'] ?? '';
$filterFakultas = $_GET['fakultas'] ?? '';
$filterJenjang = $_GET['jenjang'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$allowedSort = ['kode_jurusan', 'nama_jurusan', 'fakultas', 'jenjang', 'akreditasi', 'created_at', 'updated_at'];
if (!in_array($sort, $allowedSort)) $sort = 'created_at';
if (!in_array(strtoupper($order), ['ASC', 'DESC'])) $order = 'DESC';

$baseSql = buildBaseQuery();
$sql = $baseSql . " ORDER BY $sort $order LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
$totalResult = $conn->query("SELECT COUNT(*) AS total FROM ($baseSql) AS t");
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// --- AJAX Live Search ---
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    $ajaxLimit = 50;
    $sqlAjax = $baseSql . " ORDER BY $sort $order LIMIT $ajaxLimit";
    $resAjax = $conn->query($sqlAjax);
    $no = $offset + 1;
    while ($row = $resAjax->fetch_assoc()) {
        $created = date('d-m-Y H:i', strtotime($row['created_at']));
        $edited = $row['updated_at'] ? date('d-m-Y H:i', strtotime($row['updated_at'])) : null;
        $rowClass = $row['status'] == 'Nonaktif' ? 'table-danger' : '';
        ?>
        <tr class="<?= $rowClass ?> clickable-row" data-id="<?= $row['id'] ?>"
            data-kode="<?= htmlspecialchars($row['kode_jurusan']) ?>"
            data-nama="<?= htmlspecialchars($row['nama_jurusan']) ?>"
            data-jenjang="<?= $row['jenjang'] ?>"
            data-fakultas="<?= htmlspecialchars($row['fakultas']) ?>"
            data-akreditasi="<?= $row['akreditasi'] ?>"
            data-pj="<?= htmlspecialchars($row['penanggung_jawab']) ?>"
            data-deskripsi="<?= htmlspecialchars($row['deskripsi'] ?? '-') ?>"
            data-status="<?= $row['status'] ?>"
            data-created="<?= $created ?>"
            data-edited="<?= $edited ? $edited : 'Belum Diedit' ?>">
            <td class="no-batch"><?= $no++ ?></td>
            <td><span data-bs-toggle="tooltip" title="Kode Jurusan"><?= htmlspecialchars($row['kode_jurusan']) ?></span></td>
            <td><span data-bs-toggle="tooltip" title="Nama Jurusan"><?= htmlspecialchars($row['nama_jurusan']) ?></span></td>
            <td><?= $row['jenjang'] ?></td>
            <td><?= htmlspecialchars($row['fakultas']) ?></td>
            <td><?= $row['akreditasi'] ?: '-' ?></td>
            <td><?= htmlspecialchars($row['penanggung_jawab']) ?></td>
            <td><?= $created ?></td>
            <td><?= $edited ? "<span class='text-success'>$edited</span>" : '<span class="text-muted">Belum</span>' ?></td>
            <td class="no-batch">
                <button class="btn btn-sm btn-warning edit-btn" title="Edit" data-id="<?= $row['id'] ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                <button class="btn btn-sm btn-danger delete-btn" title="Hapus" data-id="<?= $row['id'] ?>" data-nama="<?= htmlspecialchars($row['nama_jurusan']) ?>"><i class="fa-solid fa-trash"></i></button>
                <button class="btn btn-sm btn-info detail-btn" title="Detail"><i class="fa-solid fa-eye"></i></button>
            </td>
        </tr>
        <?php
    }
    exit;
}

// Statistik & Validasi
$stats = [];
$statRes = $conn->query("SELECT fakultas, COUNT(*) AS jumlah FROM jurusan GROUP BY fakultas");
while ($s = $statRes->fetch_assoc()) $stats[$s['fakultas']] = $s['jumlah'];

$warnings = [];
$allData = $conn->query("SELECT * FROM jurusan");
while ($row = $allData->fetch_assoc()) {
    if ($conn->query("SELECT COUNT(*) AS cnt FROM jurusan WHERE kode_jurusan = '{$row['kode_jurusan']}'")->fetch_assoc()['cnt'] > 1)
        $warnings[] = "Kode duplikat: <b>{$row['kode_jurusan']}</b>";
    if ($row['status'] == 'Aktif' && empty($row['akreditasi']))
        $warnings[] = "Jurusan Aktif tanpa Akreditasi: <b>{$row['kode_jurusan']}</b>";
}
$warnings = array_unique($warnings);

$fakultasList = $conn->query("SELECT DISTINCT fakultas FROM jurusan ORDER BY fakultas");
$jenjangList = $conn->query("SELECT DISTINCT jenjang FROM jurusan ORDER BY jenjang");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Jurusan - Sistem Akademik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --text-color: #212529;
            --text-muted: #6c757d;
            --table-stripe: rgba(0,0,0,0.05);
            --hover-bg: #e2e6ea;
            --border-color: #dee2e6;
        }
        body.dark-mode {
            --bg-color: #1a1a2e;
            --card-bg: #16213e;
            --text-color: #f0f0f0;
            --text-muted: #adb5bd;
            --table-stripe: rgba(255,255,255,0.05);
            --hover-bg: #0f3460;
            --border-color: #2a2a4a;
        }
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
        }
        .card {
            background: var(--card-bg);
            border-color: var(--border-color);
        }
        .table {
            color: var(--text-color);
        }
        .table thead th {
            border-bottom-color: var(--border-color);
            color: white;
        }
        .table td, .table th {
            border-color: var(--border-color);
        }
        .table-hover tbody tr:hover {
            background-color: var(--hover-bg);
        }
        .text-muted {
            color: var(--text-muted) !important;
        }
        .modal-content {
            background-color: var(--card-bg);
            color: var(--text-color);
        }
        .form-control, .form-select {
            background-color: var(--card-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        .form-control::placeholder {
            color: var(--text-muted);
        }
        .sort-link { text-decoration: none; color: inherit; }
        .sort-link:hover { text-decoration: underline; }
        .marquee-container {
            background: linear-gradient(135deg, #0d6efd, #6610f2);
            color: white;
            padding: 0.5rem 0;
            overflow: hidden;
            white-space: nowrap;
        }
        .marquee-text {
            display: inline-block;
            animation: marquee 20s linear infinite;
        }
        @keyframes marquee {
            0% { transform: translateX(100vw); }
            100% { transform: translateX(-100%); }
        }
        .batch-actions { display: none; }
        .checkbox-col { display: none; }
        #loadingSpinner { display: none; }
        .mode-toggle {
            cursor: pointer;
            background: transparent;
            border: 2px solid var(--text-color);
            color: var(--text-color);
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mode-toggle:hover {
            background: var(--text-color);
            color: var(--bg-color);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#"><i class="fa-solid fa-graduation-cap me-2"></i>Sistem Akademik</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="data_jurusan.php">Data Jurusan</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_jurusan.php">Tambah Jurusan</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="#">Logout</a></li>
                <li class="nav-item ms-2">
                    <button id="modeToggle" class="mode-toggle">
                        <i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="marquee-container">
    <div class="marquee-text">
        🎓 Selamat datang di Sistem Informasi Akademik | Kelola data jurusan dengan mudah dan cepat | Smart Data Management | UKM Pemrograman UNICODE
    </div>
</div>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fa-solid fa-table-list me-2 text-primary"></i>Data Jurusan</h2>
        <div>
            <button id="autoRefreshBtn" class="btn btn-outline-info me-2" onclick="toggleAutoRefresh()" title="Auto-refresh setiap 30 detik">
                <i class="fa-solid fa-rotate"></i> Auto-Refresh: <span id="refreshStatus">OFF</span>
            </button>
            <a href="tambah_jurusan.php" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i>Tambah Baru</a>
        </div>
    </div>

    <!-- Notifikasi -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
    <div class="alert alert-success alert-dismissible fade show">✅ Data jurusan berhasil ditambahkan!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success alert-dismissible fade show">🗑️ Data berhasil dihapus!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if (!empty($warnings)): ?>
    <div class="alert alert-warning alert-dismissible fade show">
        <h5><i class="fa-solid fa-triangle-exclamation"></i> Peringatan Data:</h5>
        <ul class="mb-0"><?php foreach ($warnings as $w) echo "<li>$w</li>"; ?></ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card text-center"><h4><?= $totalRows ?></h4><small>Total Jurusan</small></div>
        </div>
        <?php foreach ($stats as $fak => $jumlah): ?>
        <div class="col-md-3">
            <div class="stat-card text-center"><h4><?= $jumlah ?></h4><small><?= htmlspecialchars($fak) ?></small></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form id="filterForm" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" id="searchInput" class="form-control" placeholder="Cari..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2">
                    <select name="fakultas" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Fakultas</option>
                        <?php while($f = $fakultasList->fetch_assoc()): ?>
                            <option value="<?= $f['fakultas'] ?>" <?= $filterFakultas == $f['fakultas'] ? 'selected' : '' ?>><?= $f['fakultas'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="jenjang" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Jenjang</option>
                        <?php while($j = $jenjangList->fetch_assoc()): ?>
                            <option value="<?= $j['jenjang'] ?>" <?= $filterJenjang == $j['jenjang'] ? 'selected' : '' ?>><?= $j['jenjang'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="Aktif" <?= $filterStatus == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= $filterStatus == 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-search"></i></button>
                    <a href="data_jurusan.php" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-right"></i></a>
                    <a href="?export=all&<?= http_build_query($_GET) ?>" class="btn btn-outline-success"><i class="fa-solid fa-file-csv"></i> Ekspor Semua</a>
                    <span id="loadingSpinner" class="spinner-border spinner-border-sm text-primary ms-2" role="status"></span>
                </div>
            </form>
        </div>
    </div>

    <div class="batch-actions mb-3" id="batchActions">
        <button class="btn btn-outline-danger btn-sm" onclick="showBatchDeleteModal()"><i class="fa-solid fa-trash-can"></i> Hapus Terpilih</button>
        <button class="btn btn-outline-success btn-sm" onclick="submitBatch('download_selected')"><i class="fa-solid fa-file-csv"></i> Download CSV Terpilih</button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle w-100" id="dataTable">
            <thead class="table-dark">
                <tr>
                    <th class="checkbox-col"><input type="checkbox" id="selectAll"></th>
                    <th>No</th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'kode_jurusan', 'order'=>$sort=='kode_jurusan' && $order=='ASC' ? 'DESC' : 'ASC'])) ?>" class="sort-link">Kode</a></th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'nama_jurusan', 'order'=>$sort=='nama_jurusan' && $order=='ASC' ? 'DESC' : 'ASC'])) ?>" class="sort-link">Nama Jurusan</a></th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'jenjang', 'order'=>$sort=='jenjang' && $order=='ASC' ? 'DESC' : 'ASC'])) ?>" class="sort-link">Jenjang</a></th>
                    <th><a href="?<?= http_build_query(array_merge($_GET, ['sort'=>'fakultas', 'order'=>$sort=='fakultas' && $order=='ASC' ? 'DESC' : 'ASC'])) ?>" class="sort-link">Fakultas</a></th>
                    <th>Akreditasi</th>
                    <th>Penanggung Jawab</th>
                    <th>Waktu Pembuatan</th>
                    <th>Status Edit</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if ($result->num_rows > 0): $no = $offset + 1; while ($row = $result->fetch_assoc()): 
                    $created = date('d-m-Y H:i', strtotime($row['created_at']));
                    $edited = $row['updated_at'] ? date('d-m-Y H:i', strtotime($row['updated_at'])) : null;
                    $rowClass = $row['status'] == 'Nonaktif' ? 'table-danger' : '';
                ?>
                <tr class="<?= $rowClass ?> clickable-row" data-id="<?= $row['id'] ?>"
                    data-kode="<?= htmlspecialchars($row['kode_jurusan']) ?>"
                    data-nama="<?= htmlspecialchars($row['nama_jurusan']) ?>"
                    data-jenjang="<?= $row['jenjang'] ?>"
                    data-fakultas="<?= htmlspecialchars($row['fakultas']) ?>"
                    data-akreditasi="<?= $row['akreditasi'] ?>"
                    data-pj="<?= htmlspecialchars($row['penanggung_jawab']) ?>"
                    data-deskripsi="<?= htmlspecialchars($row['deskripsi'] ?? '-') ?>"
                    data-status="<?= $row['status'] ?>"
                    data-created="<?= $created ?>"
                    data-edited="<?= $edited ? $edited : 'Belum Diedit' ?>">
                    <td class="checkbox-col"><input type="checkbox" class="row-checkbox" value="<?= $row['id'] ?>"></td>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['kode_jurusan']) ?></td>
                    <td><?= htmlspecialchars($row['nama_jurusan']) ?></td>
                    <td><?= $row['jenjang'] ?></td>
                    <td><?= htmlspecialchars($row['fakultas']) ?></td>
                    <td><?= $row['akreditasi'] ?: '-' ?></td>
                    <td><?= htmlspecialchars($row['penanggung_jawab']) ?></td>
                    <td><?= $created ?></td>
                    <td><?= $edited ? "<span class='text-success'>$edited</span>" : '<span class="text-muted">Belum</span>' ?></td>
                    <td class="no-batch">
                        <button class="btn btn-sm btn-warning edit-btn" title="Edit" data-id="<?= $row['id'] ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button class="btn btn-sm btn-danger delete-btn" title="Hapus" data-id="<?= $row['id'] ?>" data-nama="<?= htmlspecialchars($row['nama_jurusan']) ?>"><i class="fa-solid fa-trash"></i></button>
                        <button class="btn btn-sm btn-info detail-btn" title="Detail"><i class="fa-solid fa-eye"></i></button>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="11" class="text-center text-muted">Belum ada data jurusan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<!-- Modal Detail (tanpa email, telepon, website) -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Detail Jurusan</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detailContent"></div>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus (card) -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i>Konfirmasi Hapus</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="confirmDeleteMessage">
        <!-- Diisi dinamis -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<!-- Form Batch (diarahkan ke hapus_jurusan.php untuk delete batch) -->
<form id="batchForm" method="POST" action="hapus_jurusan.php" style="display:none;">
    <input type="hidden" name="action" id="batchAction">
    <input type="hidden" name="ids" id="batchIds">
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ========== DARK/LIGHT MODE ==========
const body = document.body;
const modeToggle = document.getElementById('modeToggle');
const modeIcon = document.getElementById('modeIcon');
const modeText = document.getElementById('modeText');

function setTheme(mode) {
    if (mode === 'dark') {
        body.classList.add('dark-mode');
        modeIcon.className = 'fas fa-sun';
        modeText.textContent = 'Light';
        localStorage.setItem('theme', 'dark');
    } else {
        body.classList.remove('dark-mode');
        modeIcon.className = 'fas fa-moon';
        modeText.textContent = 'Dark';
        localStorage.setItem('theme', 'light');
    }
}

modeToggle.addEventListener('click', () => {
    const isDark = body.classList.contains('dark-mode');
    setTheme(isDark ? 'light' : 'dark');
});

// Init
const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'dark') setTheme('dark');
else setTheme('light');

// ========== AUTO REFRESH ==========
let autoRefreshInterval = null;
let isAutoRefreshOn = false;

function toggleAutoRefresh() {
    const btn = document.getElementById('autoRefreshBtn');
    const statusSpan = document.getElementById('refreshStatus');
    if (isAutoRefreshOn) {
        clearInterval(autoRefreshInterval);
        isAutoRefreshOn = false;
        statusSpan.textContent = 'OFF';
        btn.classList.remove('btn-info');
        btn.classList.add('btn-outline-info');
    } else {
        autoRefreshInterval = setInterval(() => {
            document.getElementById('filterForm').submit();
        }, 30000);
        isAutoRefreshOn = true;
        statusSpan.textContent = 'ON';
        btn.classList.remove('btn-outline-info');
        btn.classList.add('btn-info');
    }
}

// ========== TOOLTIP ==========
const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });

// ========== BATCH MODE ==========
let batchMode = false;
const batchActionsDiv = document.getElementById('batchActions');
const checkboxCols = document.querySelectorAll('.checkbox-col');
const selectAll = document.getElementById('selectAll');

function toggleBatchMode(enable) {
    batchMode = enable;
    const display = enable ? 'table-cell' : 'none';
    checkboxCols.forEach(col => col.style.display = display);
    batchActionsDiv.style.display = enable ? 'block' : 'none';
    if (!enable) {
        selectAll.checked = false;
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.shiftKey && (e.key === 'q' || e.key === 'Q')) {
        e.preventDefault();
        toggleBatchMode(!batchMode);
    }
});

selectAll.addEventListener('change', function() {
    const isChecked = this.checked;
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = isChecked);
});

// ========== MODAL KONFIRMASI HAPUS ==========
const confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
const confirmDeleteMessage = document.getElementById('confirmDeleteMessage');
const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
let deleteActionCallback = null; // menyimpan fungsi yang akan dijalankan setelah konfirmasi

// Single delete: dari tombol delete di setiap baris
document.getElementById('tableBody').addEventListener('click', function(e) {
    const deleteBtn = e.target.closest('.delete-btn');
    if (!deleteBtn) return;
    e.stopPropagation(); // cegah klik baris memicu detail
    const id = deleteBtn.getAttribute('data-id');
    const nama = deleteBtn.getAttribute('data-nama') || '';
    confirmDeleteMessage.innerHTML = `Anda yakin ingin menghapus jurusan <strong>"${nama}"</strong>?<br><small class="text-muted">Data yang dihapus tidak dapat dikembalikan.</small>`;
    deleteActionCallback = function() {
        window.location.href = 'hapus_jurusan.php?id=' + id;
    };
    confirmDeleteModal.show();
});

// Batch delete: tombol Hapus Terpilih
function showBatchDeleteModal() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    if (checked.length === 0) {
        alert('Pilih minimal satu data.');
        return;
    }
    confirmDeleteMessage.innerHTML = `Anda akan menghapus <strong>${checked.length} jurusan</strong> terpilih.<br><small class="text-muted">Data yang dihapus tidak dapat dikembalikan.</small>`;
    deleteActionCallback = function() {
        executeBatchDelete();
    };
    confirmDeleteModal.show();
}

function executeBatchDelete() {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    if (checked.length === 0) return;
    const ids = Array.from(checked).map(cb => cb.value).join(',');
    document.getElementById('batchAction').value = 'delete_selected';
    document.getElementById('batchIds').value = ids;
    document.getElementById('batchForm').submit();
}

// Tombol "Ya, Hapus" di modal
confirmDeleteBtn.addEventListener('click', function() {
    if (deleteActionCallback) {
        deleteActionCallback();
        deleteActionCallback = null;
        confirmDeleteModal.hide();
    }
});

// Bersihkan callback saat modal ditutup tanpa konfirmasi
document.getElementById('confirmDeleteModal').addEventListener('hidden.bs.modal', function () {
    deleteActionCallback = null;
});

// ========== TOMBOL EDIT ==========
// Event delegation untuk tombol edit (agar tetap berfungsi setelah live search)
document.getElementById('tableBody').addEventListener('click', function(e) {
    const editBtn = e.target.closest('.edit-btn');
    if (!editBtn) return;
    e.stopPropagation(); // cegah baris terklik detail
    const id = editBtn.getAttribute('data-id');
    if (id) {
        window.location.href = 'edit_jurusan.php?id=' + id;
    }
});

// ========== SUBMIT BATCH (DOWNLOAD) ==========
function submitBatch(action) {
    if (action === 'download_selected') {
        const checked = document.querySelectorAll('.row-checkbox:checked');
        if (checked.length === 0) { alert('Pilih minimal satu data.'); return; }
        const ids = Array.from(checked).map(cb => cb.value).join(',');
        document.getElementById('batchAction').value = action;
        document.getElementById('batchIds').value = ids;
        document.getElementById('batchForm').submit();
    }
}

// ========== LIVE SEARCH ==========
const searchInput = document.getElementById('searchInput');
const tableBodyEl = document.getElementById('tableBody');
const loadingSpinner = document.getElementById('loadingSpinner');
let debounceTimer;

function loadTable(queryString) {
    loadingSpinner.style.display = 'inline-block';
    fetch('data_jurusan.php?ajax=1&' + queryString)
        .then(response => response.text())
        .then(html => {
            tableBodyEl.innerHTML = html;
            attachRowClickEvents();
            // Setelah load, pastikan event delegation tetap berfungsi (sudah pakai tableBody listener)
            loadingSpinner.style.display = 'none';
        })
        .catch(() => { loadingSpinner.style.display = 'none'; });
}

searchInput.addEventListener('input', function() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        const formData = new FormData(document.getElementById('filterForm'));
        const params = new URLSearchParams(formData).toString();
        loadTable(params);
    }, 400);
});

// ========== KLIK BARIS DETAIL ==========
function attachRowClickEvents() {
    document.querySelectorAll('.clickable-row').forEach(row => {
        row.addEventListener('click', function(e) {
            if (e.target.closest('button') || e.target.closest('input[type="checkbox"]')) return;
            const d = this.dataset;
            const html = `
                <table class="table table-bordered">
                    <tr><td width="40%"><strong>Kode</strong></td><td>${d.kode}</td></tr>
                    <tr><td><strong>Nama</strong></td><td>${d.nama}</td></tr>
                    <tr><td><strong>Jenjang</strong></td><td>${d.jenjang}</td></tr>
                    <tr><td><strong>Fakultas</strong></td><td>${d.fakultas}</td></tr>
                    <tr><td><strong>Akreditasi</strong></td><td>${d.akreditasi || '-'}</td></tr>
                    <tr><td><strong>Penanggung Jawab</strong></td><td>${d.pj}</td></tr>
                    <tr><td><strong>Deskripsi</strong></td><td>${d.deskripsi}</td></tr>
                    <tr><td><strong>Status</strong></td><td>${d.status}</td></tr>
                    <tr><td><strong>Dibuat</strong></td><td>${d.created}</td></tr>
                    <tr><td><strong>Diedit</strong></td><td>${d.edited}</td></tr>
                </table>`;
            document.getElementById('detailContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('detailModal')).show();
        });
    });
}
attachRowClickEvents();

// Agar tombol detail (mata) tetap memicu modal
document.querySelectorAll('.detail-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const row = this.closest('tr');
        row.click();
    });
});
</script>
</body>
</html>