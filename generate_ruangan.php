<?php
session_start();
require_once 'koneksi.php';
ob_start();

// ========== BATASI AKSES HANYA LEVEL 0 & 1 ==========
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ((int)$_SESSION['tingkat'] !== 0 && (int)$_SESSION['tingkat'] !== 1) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Akses Ditolak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="bg-dark text-white d-flex align-items-center justify-content-center" style="height:100vh;">
    <div class="text-center"><h1 class="text-danger"><i class="fas fa-ban"></i> Akses Ditolak</h1>
    <p>Halaman ini hanya untuk akun dengan level <strong>0 (VVIP)</strong> atau <strong>1 (Super Admin)</strong>.</p>
    <a href="dashboard.php" class="btn btn-warning mt-3">Kembali ke Dashboard</a></div></body></html>';
    exit;
}

// Buat tabel data_barcode_ruangan jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS data_barcode_ruangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_ruangan VARCHAR(100) NOT NULL,
    tempat VARCHAR(100) NOT NULL,
    lantai INT NOT NULL,
    penanggung_jawab VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Proses penyimpanan (Simpan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $kode = $_POST['kode_ruangan'] ?? '';
    $nama = $_POST['nama_ruangan'] ?? '';
    $tempat = $_POST['tempat'] ?? '';
    $lantai = (int)($_POST['lantai'] ?? 1);
    $pj = $_POST['penanggung_jawab'] ?? '';

    if (!empty($kode) && !empty($nama)) {
        $stmt = $conn->prepare("INSERT INTO data_barcode_ruangan (kode_ruangan, nama_ruangan, tempat, lantai, penanggung_jawab, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssis", $kode, $nama, $tempat, $lantai, $pj);
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = '✅ Barcode berhasil disimpan!';
            header('Location: data_barcode_ruangan.php');
            exit;
        } else {
            $error = "Gagal menyimpan data.";
        }
        $stmt->close();
    } else {
        $error = "Kode dan Nama ruangan wajib diisi.";
    }
}

// Ambil daftar ruangan untuk dropdown
$roomList = [];
$query = $conn->query("SELECT kode_ruangan, nama_ruangan, lantai, tempat, penanggung_jawab FROM cek_ruangan ORDER BY kode_ruangan");
if ($query) {
    while ($row = $query->fetch_assoc()) {
        $roomList[] = $row;
    }
}

// Proses generasi (tampilkan barcode & detail)
$selectedRoom = null;
$generateMode = false;
if (isset($_GET['generate']) && $_GET['generate'] == '1') {
    $kodeInput = $_GET['kode_ruangan'] ?? '';
    if (!empty($kodeInput)) {
        $stmt = $conn->prepare("SELECT * FROM cek_ruangan WHERE kode_ruangan = ?");
        $stmt->bind_param("s", $kodeInput);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $selectedRoom = $res->fetch_assoc();
            $generateMode = true;
        }
        $stmt->close();
    }
    // Jika tidak ditemukan dan input manual diisi, gunakan data dari input manual
    if (!$selectedRoom && isset($_GET['nama_manual']) && !empty($_GET['nama_manual'])) {
        $selectedRoom = [
            'kode_ruangan' => $_GET['kode_ruangan'],
            'nama_ruangan' => $_GET['nama_manual'],
            'tempat' => $_GET['tempat'] ?? '',
            'lantai' => (int)($_GET['lantai'] ?? 1),
            'penanggung_jawab' => $_GET['penanggung_jawab'] ?? '',
            'hari' => '',
            'waktu_buka' => '',
            'waktu_tutup' => '',
            'rutin' => '',
            'status' => '-',
            'kapasitas' => 0,
            'kondisi' => '-',
            'previous_kondisi' => null,
            'previous_status' => null,
            'created_at' => '',
            'updated_at' => null,
        ];
        $generateMode = true;
    }
}

// Base URL untuk tautan publik (absolut)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
// URL publik untuk ruangan yang digenerate (akan diisi jika ada)
$public_url = '';
if ($generateMode && $selectedRoom) {
    $public_url = $base_url . '/room_detail.php?kode=' . urlencode($selectedRoom['kode_ruangan']);
}

// Default tema
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Barcode Ruangan - UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        :root {
            --bg: #0a0a0a; --surface: #141414; --border: #2a2a2a;
            --accent: #00d4ff; --accent2: #7b2ff7; --text: #e0e0e0; --text2: #aaaaaa;
            --glow: 0 0 15px rgba(0,212,255,0.3);
        }
        [data-theme="light"] {
            --bg: #f8f9fa; --surface: #ffffff; --border: #dee2e6;
            --accent: #0d6efd; --accent2: #6610f2; --text: #212529; --text2: #495057;
            --glow: 0 0 10px rgba(13,110,253,0.2);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg); color: var(--text);
            margin: 0; padding-top: 80px;
            transition: background 0.3s, color 0.3s;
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
            display: flex; align-items: center; gap: 8px;
        }
        .navbar-brand img { height: 32px; border-radius: 6px; }
        .nav-link { color: var(--text2) !important; }
        .nav-link:hover { color: var(--accent) !important; }
        .card-custom {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 20px; padding: 25px; box-shadow: var(--glow);
            transition: all 0.3s ease;
            height: 100%;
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
        .btn-reset {
            border: 2px solid #ff3860; color: #ff3860;
            background: transparent; padding: 8px 20px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s;
        }
        .btn-reset:hover { background: #ff3860; color: #fff; }
        .form-control, .form-select {
            background: var(--surface); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 12px 15px;
        }
        .mode-toggle {
            cursor: pointer; background: transparent; border: 2px solid var(--accent);
            color: var(--accent); padding: 8px 20px; border-radius: 30px;
            font-weight: 600; display: flex; align-items: center; gap: 8px;
        }
        .mode-toggle:hover { background: var(--accent); color: #000; }
        #qrcode canvas, #qrcode img { border-radius: 12px; }
        .barcode-card { text-align: center; }
        .info-card p { margin-bottom: 8px; }

        .public-link-box {
            background: rgba(0,212,255,0.05);
            border: 1px dashed var(--accent);
            border-radius: 12px;
            padding: 12px;
            word-break: break-all;
            font-size: 0.9rem;
            color: var(--accent);
            margin-top: 15px;
        }

        .table-detail {
            width: 100%;
            border-collapse: collapse;
        }
        .table-detail td {
            padding: 8px 12px;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
        }
        .table-detail td:first-child {
            font-weight: 600;
            width: 40%;
            color: var(--accent);
        }
        .footer {
            text-align: center;
            padding: 30px 0 15px;
            color: var(--text2);
            font-size: 0.85rem;
            border-top: 1px solid var(--border);
            margin-top: 40px;
        }
        .footer a { color: var(--accent); text-decoration: none; }
    </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <img src="uploads/logo_ukm.png" alt="Logo UKM" onerror="this.style.display='none'">
            UKM PEMOGRAMAN
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-arrow-left"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-list"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_ruangan.php"><i class="fas fa-plus"></i> Tambah Ruangan</a></li>
                <li class="nav-item"><a class="nav-link" href="testing_ruangan.php"><i class="fas fa-vial"></i> Testing</a></li>
                <li class="nav-item"><a class="nav-link" href="data_barcode_ruangan.php"><i class="fas fa-database"></i> Data Barcode</a></li>
            </ul>
            <button id="modeToggle" class="mode-toggle">
                <i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span>
            </button>
        </div>
    </div>
</nav>

<div class="container mt-2">
    <h2 class="mb-4 fw-bold"><i class="fas fa-qrcode" style="color: var(--accent);"></i> Generate Barcode Ruangan</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Card Pemilihan Ruangan -->
    <div class="card-custom mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Pilih Ruangan</h5>
            <button class="btn btn-reset btn-sm" onclick="resetGenerate()" title="Reset hasil generate">
                <i class="fas fa-undo-alt"></i> Reset
            </button>
        </div>
        <ul class="nav nav-tabs mb-3" id="inputTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="db-tab" data-bs-toggle="tab" data-bs-target="#db-panel" type="button" role="tab">📋 Pilih dari Database</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual-panel" type="button" role="tab">✏️ Input Manual</button>
            </li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="db-panel" role="tabpanel">
                <form method="GET" action="" id="formDb">
                    <input type="hidden" name="generate" value="1">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label">Pilih Ruangan</label>
                            <select class="form-select" name="kode_ruangan" id="roomSelect" required>
                                <option value="">-- Pilih Ruangan --</option>
                                <?php foreach ($roomList as $r): ?>
                                    <option value="<?= htmlspecialchars($r['kode_ruangan']) ?>">
                                        <?= htmlspecialchars($r['kode_ruangan'] . ' - ' . $r['nama_ruangan']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-neon w-100"><i class="fas fa-sync-alt"></i> Generate Now</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="tab-pane fade" id="manual-panel" role="tabpanel">
                <form method="GET" action="" id="formManual">
                    <input type="hidden" name="generate" value="1">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode Ruangan</label>
                            <input type="text" class="form-control" name="kode_ruangan" placeholder="R001" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nama Ruangan</label>
                            <input type="text" class="form-control" name="nama_manual" placeholder="Lab A" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Penanggung Jawab</label>
                            <input type="text" class="form-control" name="penanggung_jawab" placeholder="Nama">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tempat</label>
                            <input type="text" class="form-control" name="tempat" placeholder="Gedung, Lantai">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Lantai</label>
                            <input type="number" class="form-control" name="lantai" min="1" value="1">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-neon w-100"><i class="fas fa-sync-alt"></i> Generate Now</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hasil Generate -->
    <?php if ($generateMode && $selectedRoom): ?>
    <div id="resultSection">
        <div class="row">
            <!-- Card Barcode -->
            <div class="col-lg-6 mb-4">
                <div class="card-custom barcode-card">
                    <h5 class="mb-2">QR Code Ruangan</h5>
                    <p class="text-muted mb-3"><?= htmlspecialchars($selectedRoom['kode_ruangan']) ?></p>
                    <div id="qrcode" style="display: inline-block; margin: 0 auto;"></div>
                    <p class="mt-3 text-muted fst-italic"><i class="fas fa-qrcode me-1"></i> Scan untuk melihat detail publik</p>

                    <?php if (!empty($public_url)): ?>
                    <div class="public-link-box">
                        <i class="fas fa-link me-2"></i> <strong>Link Publik:</strong><br>
                        <a href="<?= htmlspecialchars($public_url) ?>" target="_blank" style="color: var(--accent);">
                            <?= htmlspecialchars($public_url) ?>
                        </a>
                        <button class="btn btn-sm btn-outline-neon mt-2 w-100" onclick="window.open('<?= htmlspecialchars($public_url) ?>','_blank')">
                            <i class="fas fa-external-link-alt"></i> Buka Halaman Publik
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card Informasi -->
            <div class="col-lg-6 mb-4">
                <div class="card-custom info-card">
                    <h5 class="mb-3">Informasi Ruangan</h5>
                    <table class="table-detail">
                        <tr><td>Kode</td><td><?= htmlspecialchars($selectedRoom['kode_ruangan']) ?></td></tr>
                        <tr><td>Nama</td><td><?= htmlspecialchars($selectedRoom['nama_ruangan']) ?></td></tr>
                        <tr><td>Tempat</td><td><?= htmlspecialchars($selectedRoom['tempat']) ?></td></tr>
                        <tr><td>Lantai</td><td><?= $selectedRoom['lantai'] ?></td></tr>
                        <tr><td>Penanggung Jawab</td><td><?= htmlspecialchars($selectedRoom['penanggung_jawab']) ?></td></tr>
                        <?php if (!empty($selectedRoom['hari'])): ?>
                        <tr><td>Hari</td><td><?= htmlspecialchars($selectedRoom['hari']) ?></td></tr>
                        <tr><td>Buka</td><td><?= substr($selectedRoom['waktu_buka'], 0, 5) ?></td></tr>
                        <tr><td>Tutup</td><td><?= substr($selectedRoom['waktu_tutup'], 0, 5) ?></td></tr>
                        <tr><td>Rutin</td><td><?= htmlspecialchars($selectedRoom['rutin']) ?></td></tr>
                        <?php endif; ?>
                        <tr><td>Status</td><td><span class="badge bg-<?= ($selectedRoom['status'] ?? '') == 'Tersedia' ? 'success' : 'warning' ?>"><?= htmlspecialchars($selectedRoom['status'] ?? '-') ?></span></td></tr>
                        <tr><td>Kapasitas</td><td><?= (int)($selectedRoom['kapasitas'] ?? 0) ?> orang</td></tr>
                        <tr><td>Kondisi</td><td><?= htmlspecialchars($selectedRoom['kondisi'] ?? '-') ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tombol Simpan -->
        <div class="text-center mt-2 mb-5">
            <form method="POST" id="saveForm">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="kode_ruangan" value="<?= htmlspecialchars($selectedRoom['kode_ruangan']) ?>">
                <input type="hidden" name="nama_ruangan" value="<?= htmlspecialchars($selectedRoom['nama_ruangan']) ?>">
                <input type="hidden" name="tempat" value="<?= htmlspecialchars($selectedRoom['tempat']) ?>">
                <input type="hidden" name="lantai" value="<?= $selectedRoom['lantai'] ?>">
                <input type="hidden" name="penanggung_jawab" value="<?= htmlspecialchars($selectedRoom['penanggung_jawab']) ?>">
                <button type="submit" class="btn btn-success btn-lg px-5 shadow"><i class="fas fa-save me-2"></i>Simpan ke Data Barcode</button>
            </form>
        </div>
    </div>
    <?php elseif ($generateMode && !$selectedRoom): ?>
        <div class="alert alert-warning">Ruangan dengan kode tersebut tidak ditemukan.</div>
    <?php endif; ?>
</div>

<!-- Footer -->
<div class="footer">
    <div class="container">
        <p class="mb-1">&copy; <?= date('Y') ?> UKM Pemrograman UNICODE UNIBANG. All rights reserved.</p>
        <p class="mb-0">
            <a href="dashboard.php">Dashboard</a> |
            <a href="cek_ruangan.php">Cek Ruangan</a> |
            <a href="data_barcode_ruangan.php">Data Barcode</a>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Dark/Light Mode
const body = document.body;
const html = document.documentElement;
const modeToggle = document.getElementById('modeToggle');
const modeIcon = document.getElementById('modeIcon');
const modeText = document.getElementById('modeText');
function setTheme(theme) {
    html.setAttribute('data-theme', theme);
    if (theme === 'light') {
        modeIcon.className = 'fas fa-sun';
        modeText.textContent = 'Light';
    } else {
        modeIcon.className = 'fas fa-moon';
        modeText.textContent = 'Dark';
    }
    document.cookie = "theme=" + theme + ";path=/;max-age=31536000";
}
modeToggle.addEventListener('click', () => {
    const current = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    setTheme(current);
});
setTheme(html.getAttribute('data-theme') || 'dark');

// Generate QR Code dengan URL publik
<?php if ($generateMode && $selectedRoom && !empty($public_url)): ?>
document.addEventListener('DOMContentLoaded', function() {
    const qrText = "<?= htmlspecialchars($public_url) ?>";
    new QRCode(document.getElementById('qrcode'), {
        text: qrText,
        width: 280,
        height: 280,
        colorDark: "#000000",
        colorLight: "#ffffff"
    });
});
<?php endif; ?>

function resetGenerate() {
    const url = new URL(window.location.href);
    url.searchParams.delete('generate');
    url.searchParams.delete('kode_ruangan');
    url.searchParams.delete('nama_manual');
    url.searchParams.delete('tempat');
    url.searchParams.delete('lantai');
    url.searchParams.delete('penanggung_jawab');
    window.location.href = url.toString();
}

// Anti inspect
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', function(e) {
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key==='I'||e.key==='J')) || (e.ctrlKey && e.key==='U')) {
        e.preventDefault();
        return false;
    }
});
</script>
</body>
</html>
<?php ob_end_flush(); ?>