<?php
// =====================================================
// tambah_ruangan.php - UKM Pemrograman UNICODE
// Fitur: form profesional, auto‑fill, validasi waktu,
// preview kode & tabel, kapitalisasi, kapasitas ruangan
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle AJAX check nama ruangan & saran kapasitas
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'check_nama_ruangan') {
        $nama = $_GET['nama'] ?? '';
        if (!empty($nama)) {
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cek_ruangan WHERE nama_ruangan = ?");
            $stmt->bind_param("s", $nama);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            header('Content-Type: application/json');
            echo json_encode(['exists' => $result['total'] > 0]);
        } else {
            echo json_encode(['exists' => false]);
        }
        exit;
    }

    if ($_GET['action'] == 'get_kapasitas_saran') {
        $keyword = $_GET['keyword'] ?? '';
        $saran = ['avg' => 30, 'count' => 0]; // default
        if (!empty($keyword)) {
            // cari ruangan yang namanya mengandung keyword (LIKE)
            $escaped = $conn->real_escape_string($keyword);
            $res = $conn->query("SELECT AVG(kapasitas) as avg_kap, COUNT(*) as cnt FROM cek_ruangan WHERE nama_ruangan LIKE '%$escaped%'");
            $row = $res->fetch_assoc();
            if ($row['cnt'] > 0) {
                $saran = ['avg' => round($row['avg_kap']), 'count' => $row['cnt']];
            }
        }
        header('Content-Type: application/json');
        echo json_encode($saran);
        exit;
    }
}

// Hitung kode ruangan selanjutnya (untuk preview)
$maxResult = $conn->query("SELECT MAX(id) as max_id FROM cek_ruangan");
$maxRow = $maxResult->fetch_assoc();
$nextId = $maxRow['max_id'] + 1;
$nextKode = 'R' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

// Setup tabel, pastikan kolom kapasitas ada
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
    kapasitas INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kapasitas INT DEFAULT 30");

$statusEnum = "'Tersedia','Check Out','Sedang Digunakan','Dipesan','Dibatalkan','Ditutup Operasional','Terkunci','Melebihi Waktu','Buka Umum','Kuota Penuh','Jangan Diganggu','Dihentikan Paksa'";
$conn->query("ALTER TABLE cek_ruangan MODIFY status ENUM($statusEnum) DEFAULT 'Tersedia'");

$kondisiEnum = "'Normal','Sebelum Pakai','Setelah Pakai','Pemeliharaan','Perbaikan','Renovasi','Bersih','Kotor','Sedang Dibersihkan','Sterilisasi','Siap Digunakan'";
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kondisi ENUM($kondisiEnum) DEFAULT 'Normal'");
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS previous_status ENUM($statusEnum) NULL");
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS previous_kondisi ENUM($kondisiEnum) NULL");

$userName = $_SESSION['nama'] ?? '';
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_ruangan = $_POST['nama_ruangan'] ?? '';
    $lantai = (int)($_POST['lantai'] ?? 0);
    $tempat = $_POST['tempat'] ?? '';
    $penanggung_jawab = $_POST['penanggung_jawab'] ?? '';
    $hari = isset($_POST['hari']) ? implode(', ', $_POST['hari']) : '';
    $waktu_buka = $_POST['waktu_buka'] . ':00';
    $waktu_tutup = $_POST['waktu_tutup'] . ':00';
    $rutin = $_POST['rutin'] ?? '';
    $status_input = $_POST['status'] ?? 'Tersedia';
    $kondisi_input = $_POST['kondisi'] ?? 'Normal';
    $kapasitas = (int)($_POST['kapasitas'] ?? 30);

    if (empty($nama_ruangan) || empty($hari) || empty($rutin) || $lantai <= 0) {
        $message = "Nama ruangan, lantai, hari, dan rutin harus diisi.";
        $messageType = 'danger';
    } else {
        $targetDir = "uploads/surat_izin/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
        $file_surat = '';
        if (!empty($_FILES['file_surat']['name'])) {
            $fileName = time() . '_' . basename($_FILES['file_surat']['name']);
            $targetFile = $targetDir . $fileName;
            if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $targetFile)) {
                $file_surat = $targetFile;
            } else {
                $message = "Gagal mengupload file.";
                $messageType = 'danger';
            }
        }

        if (empty($message)) {
            $result = $conn->query("SELECT MAX(id) as max_id FROM cek_ruangan");
            $row = $result->fetch_assoc();
            $nextId = $row['max_id'] + 1;
            $kode = 'R' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

            if (in_array($status_input, ['Tersedia','Dipesan','Dibatalkan']) === false) {
                $status_input = 'Tersedia';
            }
            if (in_array($kondisi_input, ['Perbaikan','Renovasi','Sterilisasi','Pemeliharaan'])) {
                $status_final = 'Ditutup Operasional';
            } else {
                $status_final = $status_input;
            }
            if (in_array($kondisi_input, ['Sebelum Pakai','Setelah Pakai'])) {
                $kondisi_input = 'Normal';
            }

            $stmt = $conn->prepare("INSERT INTO cek_ruangan 
                (kode_ruangan, nama_ruangan, lantai, tempat, penanggung_jawab, file_surat, hari, waktu_buka, waktu_tutup, rutin, status, kondisi, kapasitas, previous_status, previous_kondisi) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)");
            $stmt->bind_param("ssisssssssssi", $kode, $nama_ruangan, $lantai, $tempat, $penanggung_jawab, $file_surat, $hari, $waktu_buka, $waktu_tutup, $rutin, $status_final, $kondisi_input, $kapasitas);
         if ($stmt->execute()) {
    $_SESSION['flash_message'] = "✅ Ruangan $kode berhasil ditambahkan!";
    header('Location: cek_ruangan.php');
    exit;
} else {
                $message = "Gagal menyimpan data: " . $conn->error;
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Ruangan - UKM Pemrograman UNICODE</title>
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
            border-radius: 24px; padding: 30px; box-shadow: var(--glow);
            position: relative; overflow: hidden;
        }
        .form-control, .form-select {
            background: var(--surface); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 12px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent); box-shadow: 0 0 12px rgba(0,212,255,0.4);
        }
        .btn-neon {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none; color: #fff; padding: 12px 30px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s;
        }
        .btn-neon:hover { box-shadow: 0 0 20px var(--accent); transform: translateY(-2px); }
        .btn-outline-neon {
            border: 2px solid var(--accent); color: var(--accent);
            background: transparent; padding: 12px 30px; border-radius: 50px;
            font-weight: 600; transition: all 0.3s;
        }
        .btn-outline-neon:hover { background: var(--accent); color: #000; }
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
        .nama-status, .waktu-warning, .kapasitas-info { font-size: 0.9rem; margin-top: 0.5rem; }
        .preview-table { width: 100%; border-collapse: collapse; }
        .preview-table th, .preview-table td { padding: 8px; border-bottom: 1px solid var(--border); }
        .preview-table th { color: var(--accent); text-align: left; width: 40%; }
        .valid { color: #28a745; }
        .invalid { color: #dc3545; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-code"></i> UKM PEMOGRAMAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="tambah_ruangan.php"><i class="fas fa-plus-circle"></i> Tambah</a></li>
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-list"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link" href="hapus_ruangan.php"><i class="fas fa-trash-alt"></i> Hapus</a></li>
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
    <h2 class="mb-4 fw-bold"><i class="fas fa-plus-circle" style="color: var(--accent);"></i> Tambah Ruangan Baru</h2>
    <?php if (!empty($message)): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card-custom">
        <form method="POST" enctype="multipart/form-data" id="formRuangan" onsubmit="return validateSubmit()">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Nama Ruangan *</label>
                    <input type="text" name="nama_ruangan" id="nama_ruangan" class="form-control" placeholder="Contoh: Lab A" required maxlength="100" oninput="capitalizeWords(this); updateKapasitasKeyword()">
                    <div id="namaStatus" class="nama-status"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lantai *</label>
                    <input type="number" name="lantai" id="lantai" class="form-control" min="1" placeholder="1" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tempat *</label>
                    <input type="text" name="tempat" id="tempat" class="form-control" placeholder="Gedung, Kampus" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Penanggung Jawab *</label>
                    <input type="text" name="penanggung_jawab" id="penanggung_jawab" class="form-control" placeholder="Nama dosen/mahasiswa" value="<?= htmlspecialchars($userName) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Upload Surat Izin (Dekan/Biro)</label>
                    <input type="file" name="file_surat" id="file_surat" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <!-- Hari -->
                <div class="col-12">
                    <label class="form-label">Hari Penggunaan *</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php $days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                        foreach ($days as $day): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input hari-check" type="checkbox" name="hari[]" value="<?= $day ?>" id="hari<?= $day ?>">
                            <label class="form-check-label" for="hari<?= $day ?>"><?= $day ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="rutinDetector" class="mt-2 small"></div>
                </div>
                <!-- Waktu Buka/Tutup -->
                <div class="col-md-6">
                    <label class="form-label">Jam Buka *</label>
                    <input type="time" name="waktu_buka" id="waktu_buka" class="form-control" required onchange="validateWaktu()">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam Tutup *</label>
                    <input type="time" name="waktu_tutup" id="waktu_tutup" class="form-control" required onchange="validateWaktu()">
                    <div id="waktuWarning" class="waktu-warning"></div>
                </div>
                <!-- Kapasitas Ruangan (3 fitur realtime) -->
                <div class="col-md-4">
                    <label class="form-label">Kapasitas (Orang) *</label>
                    <input type="number" name="kapasitas" id="kapasitas" class="form-control" min="1" max="1000" value="30" required oninput="validateKapasitas()">
                    <div id="kapasitasInfo" class="kapasitas-info"></div>
                </div>
                <!-- Rutin, Status, Kondisi -->
                <div class="col-md-4">
                    <label class="form-label">Rutin *</label>
                    <select name="rutin" id="rutin" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <option value="Setiap hari">Setiap hari</option>
                        <option value="Tiap minggu">Tiap minggu</option>
                        <option value="Tiap bulan">Tiap bulan</option>
                        <option value="Tiap tahun">Tiap tahun</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status Ruangan</label>
                    <select name="status" id="status" class="form-select">
                        <option value="Tersedia" selected>Tersedia</option>
                        <option value="Dipesan">Dipesan</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                    </select>
                    <small class="text-muted">Status lainnya diatur otomatis.</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kondisi Ruangan</label>
                    <select name="kondisi" id="kondisi" class="form-select">
                        <?php
                        $kondisiList = ['Normal','Pemeliharaan','Perbaikan','Renovasi','Bersih','Kotor','Sedang Dibersihkan','Sterilisasi','Siap Digunakan'];
                        foreach ($kondisiList as $kon) {
                            echo "<option value=\"$kon\">$kon</option>";
                        }
                        ?>
                    </select>
                    <small class="text-muted">Kondisi "Sebelum/Sesudah Pakai" otomatis.</small>
                </div>
            </div>
            <!-- Tombol aksi -->
            <div class="d-flex flex-wrap justify-content-center gap-3 mt-5">
                <button type="submit" class="btn btn-neon btn-lg"><i class="fas fa-save"></i> Simpan Ruangan</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="generateRandom()"><i class="fas fa-random"></i> Isi Acak</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="resetForm()"><i class="fas fa-undo-alt"></i> Reset</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="showPreview()"><i class="fas fa-eye"></i> Pratinjau</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="background: var(--surface); color: var(--text); border: 1px solid var(--border);">
      <div class="modal-header">
        <h5 class="modal-title">Pratinjau Data Ruangan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="previewBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const nextKode = "<?= $nextKode ?>";

// ==================== DARK/LIGHT MODE ====================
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

// ==================== REAL-TIME CLOCK ====================
function updateClock() {
    const now = new Date();
    document.getElementById('liveClock').textContent = now.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
}
setInterval(updateClock, 1000);
updateClock();

// ==================== DETEKSI RUTIN ====================
const hariChecks = document.querySelectorAll('.hari-check');
const rutinDetector = document.getElementById('rutinDetector');
const rutinSelect = document.getElementById('rutin');
function updateRutin() {
    const checked = document.querySelectorAll('.hari-check:checked').length;
    if (checked === 7) {
        rutinDetector.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Setiap hari</span>';
        rutinSelect.value = 'Setiap hari';
    } else if (checked > 0) {
        rutinDetector.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle"></i> Pilih rutin</span>';
        if (rutinSelect.value === 'Setiap hari') rutinSelect.value = '';
    } else {
        rutinDetector.innerHTML = '';
    }
}
hariChecks.forEach(cb => cb.addEventListener('change', updateRutin));

// ==================== VALIDASI NAMA REALTIME (AJAX) ====================
const namaInput = document.getElementById('nama_ruangan');
const namaStatus = document.getElementById('namaStatus');
let checkTimeout;
namaInput.addEventListener('input', function() {
    clearTimeout(checkTimeout);
    const nama = this.value.trim();
    if (nama.length < 2) { namaStatus.innerHTML = ''; return; }
    checkTimeout = setTimeout(() => {
        fetch('tambah_ruangan.php?action=check_nama_ruangan&nama=' + encodeURIComponent(nama))
        .then(res => res.json())
        .then(data => {
            if (data.exists) {
                namaStatus.innerHTML = '<span class="invalid"><i class="fas fa-times-circle"></i> Nama sudah digunakan</span>';
            } else {
                namaStatus.innerHTML = '<span class="valid"><i class="fas fa-check-circle"></i> Nama tersedia</span>';
            }
        });
    }, 600);
});

// ==================== KAPITALISASI OTOMATIS ====================
function capitalizeWords(input) {
    input.value = input.value.replace(/\b\w/g, char => char.toUpperCase());
}

// ==================== VALIDASI WAKTU REALTIME ====================
function validateWaktu() {
    const buka = document.getElementById('waktu_buka').value;
    const tutup = document.getElementById('waktu_tutup').value;
    const warning = document.getElementById('waktuWarning');
    if (buka && tutup && tutup <= buka) {
        warning.innerHTML = '<span class="invalid"><i class="fas fa-exclamation-circle"></i> Jam tutup harus lebih besar dari jam buka</span>';
    } else {
        warning.innerHTML = '';
    }
}

// ==================== FITUR 1: AUTO-FILL KAPASITAS BERDASARKAN NAMA ====================
function updateKapasitasKeyword() {
    const nama = namaInput.value.toLowerCase();
    let suggested = 30; // default
    if (nama.includes('lab') || nama.includes('laboratorium')) suggested = 30;
    else if (nama.includes('aula') || nama.includes('auditorium')) suggested = 120;
    else if (nama.includes('seminar') || nama.includes('ruang seminar')) suggested = 50;
    else if (nama.includes('kelas') || nama.includes('ruang kelas')) suggested = 40;
    else if (nama.includes('studio')) suggested = 20;
    else if (nama.includes('workshop')) suggested = 25;
    // hanya isi otomatis jika belum diubah manual
    const kapasitasField = document.getElementById('kapasitas');
    if (kapasitasField.dataset.manual !== 'true') {
        kapasitasField.value = suggested;
    }
}

// Tandai jika user mengubah kapasitas secara manual
document.getElementById('kapasitas').addEventListener('input', function() {
    this.dataset.manual = 'true';
});

// ==================== FITUR 2: VALIDASI KAPASITAS REALTIME ====================
function validateKapasitas() {
    const val = parseInt(document.getElementById('kapasitas').value);
    const info = document.getElementById('kapasitasInfo');
    if (isNaN(val) || val < 1) {
        info.innerHTML = '<span class="invalid"><i class="fas fa-times-circle"></i> Kapasitas minimal 1</span>';
    } else if (val > 1000) {
        info.innerHTML = '<span class="invalid"><i class="fas fa-times-circle"></i> Maksimal 1000</span>';
    } else {
        info.innerHTML = '<span class="valid"><i class="fas fa-check-circle"></i> Valid</span>';
        // Setelah valid, panggil saran dari database (fitur 3)
        fetchKapasitasSaran(namaInput.value);
    }
}

// ==================== FITUR 3: SARAN RATA-RATA KAPASITAS (AJAX) ====================
async function fetchKapasitasSaran(keyword) {
    if (!keyword || keyword.trim().length < 3) {
        const info = document.getElementById('kapasitasInfo');
        // jangan overwrite info validasi
        return;
    }
    try {
        const res = await fetch('tambah_ruangan.php?action=get_kapasitas_saran&keyword=' + encodeURIComponent(keyword));
        const data = await res.json();
        const info = document.getElementById('kapasitasInfo');
        if (data.count > 0) {
            info.innerHTML += `<br><small class="text-muted">Rata-rata ruangan sejenis: <strong>${data.avg} orang</strong> (dari ${data.count} ruangan)</small>`;
        }
    } catch (e) {
        console.error('Gagal fetch saran kapasitas', e);
    }
}

// Panggil validasi kapasitas saat halaman dimuat
window.addEventListener('load', () => {
    validateKapasitas();
});

// ==================== AUTO-SAVE DRAFT ====================
const form = document.getElementById('formRuangan');
const formFields = form.querySelectorAll('input, select, textarea');
function saveDraft() {
    const data = {};
    formFields.forEach(field => {
        if (field.type === 'checkbox') {
            if (field.name === 'hari[]') {
                const checked = Array.from(document.querySelectorAll('.hari-check:checked')).map(cb => cb.value);
                data['hari'] = checked;
            } else {
                data[field.name] = field.checked;
            }
        } else if (field.type !== 'file') {
            data[field.name] = field.value;
        }
    });
    localStorage.setItem('draft_tambah_ruangan', JSON.stringify(data));
}
formFields.forEach(f => {
    f.addEventListener('change', saveDraft);
    f.addEventListener('keyup', saveDraft);
});

window.addEventListener('load', () => {
    const draft = localStorage.getItem('draft_tambah_ruangan');
    if (draft) {
        const data = JSON.parse(draft);
        Object.keys(data).forEach(key => {
            if (key === 'hari') {
                data.hari.forEach(day => {
                    const cb = document.getElementById('hari' + day);
                    if (cb) cb.checked = true;
                });
                updateRutin();
            } else {
                const el = document.querySelector(`[name="${key}"]`);
                if (el && el.type !== 'file') {
                    el.value = data[key];
                }
            }
        });
        validateWaktu();
        validateKapasitas();
    }
});

// ==================== GENERATE RANDOM ====================
function generateRandom() {
    const namaList = ['Lab A', 'Lab B', 'Ruang Seminar', 'Aula', 'Studio', 'Workshop', 'Ruang 101'];
    const tempatList = ['Gedung A', 'Gedung B', 'Kampus 1', 'Kampus 2', 'Gedung Pusat'];
    const pjList = ['Dr. Andi', 'Budi S.Kom', 'Citra M.T.', 'Dedi', 'Eka'];
    document.getElementById('nama_ruangan').value = namaList[Math.floor(Math.random() * namaList.length)];
    document.getElementById('lantai').value = Math.floor(Math.random() * 5) + 1;
    document.getElementById('tempat').value = tempatList[Math.floor(Math.random() * tempatList.length)];
    document.getElementById('penanggung_jawab').value = pjList[Math.floor(Math.random() * pjList.length)];
    document.querySelectorAll('.hari-check').forEach(cb => cb.checked = Math.random() > 0.5);
    updateRutin();
    const jamBuka = `${String(Math.floor(Math.random() * 10) + 7).padStart(2,'0')}:00`;
    const jamTutup = `${String(Math.floor(Math.random() * 8) + 15).padStart(2,'0')}:00`;
    document.getElementById('waktu_buka').value = jamBuka;
    document.getElementById('waktu_tutup').value = jamTutup;
    validateWaktu();
    if (rutinSelect.value === '') rutinSelect.value = 'Tiap minggu';
    document.getElementById('kapasitas').value = Math.floor(Math.random() * 100) + 10;
    document.getElementById('kapasitas').dataset.manual = 'true'; // tandai manual
    namaInput.dispatchEvent(new Event('input'));
    saveDraft();
}

// ==================== RESET ====================
function resetForm() {
    form.reset();
    localStorage.removeItem('draft_tambah_ruangan');
    namaStatus.innerHTML = '';
    rutinDetector.innerHTML = '';
    document.getElementById('waktuWarning').innerHTML = '';
    document.getElementById('kapasitasInfo').innerHTML = '';
    document.getElementById('kapasitas').dataset.manual = 'false';
    document.getElementById('kapasitas').value = 30;
}

// ==================== PREVIEW ====================
function showPreview() {
    const nama = document.getElementById('nama_ruangan').value || '-';
    const lantai = document.getElementById('lantai').value || '-';
    const tempat = document.getElementById('tempat').value || '-';
    const pj = document.getElementById('penanggung_jawab').value || '-';
    const hari = Array.from(document.querySelectorAll('.hari-check:checked')).map(cb => cb.value).join(', ') || '-';
    const buka = document.getElementById('waktu_buka').value || '-';
    const tutup = document.getElementById('waktu_tutup').value || '-';
    const rutin = document.getElementById('rutin').value || '-';
    const status = document.getElementById('status').value || '-';
    const kondisi = document.getElementById('kondisi').value || '-';
    const kapasitas = document.getElementById('kapasitas').value || '-';

    const previewHTML = `
        <table class="preview-table">
            <tr><th>Kode Ruangan</th><td><strong>${nextKode}</strong> <small class="text-muted">(otomatis)</small></td></tr>
            <tr><th>Nama Ruangan</th><td>${nama}</td></tr>
            <tr><th>Lantai</th><td>${lantai}</td></tr>
            <tr><th>Tempat</th><td>${tempat}</td></tr>
            <tr><th>Penanggung Jawab</th><td>${pj}</td></tr>
            <tr><th>Hari</th><td>${hari}</td></tr>
            <tr><th>Jam Buka</th><td>${buka}</td></tr>
            <tr><th>Jam Tutup</th><td>${tutup}</td></tr>
            <tr><th>Rutin</th><td>${rutin}</td></tr>
            <tr><th>Status</th><td>${status}</td></tr>
            <tr><th>Kondisi</th><td>${kondisi}</td></tr>
            <tr><th>Kapasitas</th><td>${kapasitas} orang</td></tr>
        </table>
    `;
    document.getElementById('previewBody').innerHTML = previewHTML;
    new bootstrap.Modal(document.getElementById('previewModal')).show();
}

// ==================== VALIDASI SUBMIT ====================
function validateSubmit() {
    const nama = document.getElementById('nama_ruangan').value.trim();
    if (nama.length < 2) { alert('Nama ruangan minimal 2 karakter.'); return false; }
    const hariChecked = document.querySelectorAll('.hari-check:checked');
    if (hariChecked.length === 0) { alert('Pilih minimal satu hari penggunaan.'); return false; }
    const buka = document.getElementById('waktu_buka').value;
    const tutup = document.getElementById('waktu_tutup').value;
    if (buka && tutup && tutup <= buka) { alert('Jam tutup harus lebih besar dari jam buka.'); return false; }
    const kapasitas = parseInt(document.getElementById('kapasitas').value);
    if (isNaN(kapasitas) || kapasitas < 1 || kapasitas > 1000) {
        alert('Kapasitas harus antara 1-1000.');
        return false;
    }
    localStorage.removeItem('draft_tambah_ruangan');
    return true;
}

// Anti inspect & offline
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', function(e) {
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key==='I'||e.key==='J')) || (e.ctrlKey && e.key==='U')) {
        e.preventDefault(); return false;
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
</script>
</body>
</html>