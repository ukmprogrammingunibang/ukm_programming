<?php
// ========== JANGAN ADA OUTPUT SEBELUM JSON ==========
ob_start();
session_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'koneksi.php';

if ($conn->connect_error) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal.']);
    exit;
}

// Buat tabel data_barcode jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS data_barcode (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_identitas INT NOT NULL,
    kode_series VARCHAR(50) NOT NULL,
    kode_barcode VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    kode_number VARCHAR(50) NOT NULL,
    tingkat_status INT DEFAULT 3,
    status_jabatan VARCHAR(20) DEFAULT 'anggota',
    nama_jabatan VARCHAR(100) DEFAULT '-',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

function generateSeries() {
    return 'UKM-' . date('YmdHis') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
}
function generateKodeNumber() {
    return 'UNICODE-' . rand(1000,9999) . '-UKMP';
}

// Handler AJAX
if (isset($_GET['action'])) {
    ob_clean();
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Aksi tidak dikenali'];

    try {
        if ($_GET['action'] === 'get_member') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            if ($data) {
                $response = ['success' => true, 'data' => $data];
            } else {
                $response['message'] = 'Data anggota tidak ditemukan.';
            }
        }
        elseif ($_GET['action'] === 'save_barcode') {
            $id_identitas = (int)($_POST['id_identitas'] ?? 0);
            $kode_series  = trim($_POST['kode_series'] ?? '');
            $kode_barcode = trim($_POST['kode_barcode'] ?? '');
            $nama         = trim($_POST['nama'] ?? '');
            $nim          = trim($_POST['nim'] ?? '');
            $kode_number  = trim($_POST['kode_number'] ?? '');
            $tingkat_status = (int)($_POST['tingkat_status'] ?? 3);
            $status_jabatan = trim($_POST['status_jabatan'] ?? 'anggota');
            $nama_jabatan = trim($_POST['nama_jabatan'] ?? '');

            if (empty($id_identitas) || empty($kode_series) || empty($kode_barcode) || empty($nama) || empty($nim) || empty($kode_number)) {
                $response['message'] = 'Data tidak lengkap.';
            } else {
                $check = $conn->prepare("SELECT id FROM data_barcode WHERE id_identitas = ? AND kode_barcode = ?");
                $check->bind_param("is", $id_identitas, $kode_barcode);
                $check->execute();
                if ($check->get_result()->num_rows > 0) {
                    $response['message'] = 'QR Code ini sudah tersimpan sebelumnya.';
                } else {
                    $stmt = $conn->prepare("INSERT INTO data_barcode (id_identitas, kode_series, kode_barcode, nama, nim, kode_number, tingkat_status, status_jabatan, nama_jabatan) VALUES (?,?,?,?,?,?,?,?,?)");
                    $stmt->bind_param("isssssiss", $id_identitas, $kode_series, $kode_barcode, $nama, $nim, $kode_number, $tingkat_status, $status_jabatan, $nama_jabatan);
                    if ($stmt->execute()) {
                        $response = ['success' => true, 'message' => 'QR Code berhasil disimpan dan siap diunduh.', 'id_barcode' => $conn->insert_id];
                    } else {
                        $response['message'] = 'Gagal menyimpan: ' . $conn->error;
                    }
                }
            }
        }
    } catch (Exception $e) {
        $response['message'] = 'Kesalahan server: ' . $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

$members = $conn->query("SELECT id, nama_lengkap, nim FROM indentitas_lengkap ORDER BY nama_lengkap");

$dashboard_link = 'dashboard.php?token=' . ($_SESSION['dashboard_token'] ?? '');
if (isset($_SESSION['tingkat'])) {
    switch ($_SESSION['tingkat']) {
        case 0: $dashboard_link = 'dasboard_superadmin_tingkat0_vvip.php?token=' . $_SESSION['dashboard_token']; break;
        case 1: $dashboard_link = 'dasbord_superadmin.php?token=' . $_SESSION['dashboard_token']; break;
        case 2: $dashboard_link = 'dasbord_admin.php?token=' . $_SESSION['dashboard_token']; break;
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Generate QR Code | UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- Plugin jsPDF AutoTable (PERBAIKAN UTAMA) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    <style>
        :root {
            --bg: #0a0a0a;
            --card-bg: rgba(20,20,20,0.95);
            --border: #2a2a2a;
            --accent: #00d4ff;
            --accent2: #7b2ff7;
            --text: #e0e0e0;
            --text-secondary: #aaaaaa;
            --glow: 0 0 15px rgba(0,212,255,0.4);
        }
        [data-bs-theme="light"] {
            --bg: #f0f2f5;
            --card-bg: rgba(255,255,255,0.95);
            --border: #dee2e6;
            --accent: #0d6efd;
            --accent2: #6f42c1;
            --text: #212529;
            --text-secondary: #6c757d;
            --glow: 0 0 15px rgba(13,110,253,0.3);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0; padding: 0;
            min-height: 100vh;
            background-image: radial-gradient(circle at 10% 20%, rgba(0,212,255,0.05) 0%, transparent 50%),
                              radial-gradient(circle at 90% 80%, rgba(123,47,247,0.05) 0%, transparent 50%);
        }
        body::before {
            content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="10" cy="10" r="1" fill="%2300d4ff" opacity="0.3"/><circle cx="80" cy="30" r="0.8" fill="%237b2ff7" opacity="0.2"/><circle cx="40" cy="70" r="1.2" fill="%2300d4ff" opacity="0.25"/></svg>') repeat;
            pointer-events: none; z-index: 0;
        }

        .navbar-custom {
            position: relative; z-index: 10;
            background: var(--card-bg); backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            padding: 12px 30px; display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 15px; box-shadow: var(--glow);
        }
        .navbar-custom .logo {
            font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 1.4rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; letter-spacing: 2px;
        }
        .navbar-custom a, .navbar-custom button { color: var(--text); text-decoration: none; font-weight: 500; transition: 0.3s; }
        .navbar-custom a:hover, .navbar-custom button:hover { color: var(--accent); text-shadow: 0 0 8px var(--accent); }

        .main-content { position: relative; z-index: 5; max-width: 1100px; margin: 0 auto; padding: 30px 20px; }

        .card {
            background: var(--card-bg); backdrop-filter: blur(15px);
            border: 1px solid var(--border); border-radius: 24px; padding: 30px;
            margin-bottom: 25px; box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            position: relative; overflow: hidden;
        }
        .card::before {
            content: ''; position: absolute; top: -1px; left: -1px; right: -1px; bottom: -1px;
            border-radius: 24px; background: linear-gradient(135deg, var(--accent), var(--accent2), var(--accent));
            z-index: -1; opacity: 0; transition: opacity 0.5s;
        }
        .card:hover::before { opacity: 0.15; }

        .btn-accent {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none; color: white; border-radius: 30px; font-weight: 600; padding: 10px 20px;
            transition: all 0.3s ease; letter-spacing: 0.5px;
        }
        .btn-accent:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,212,255,0.4); }

        .btn-outline-accent {
            border: 1px solid var(--accent); color: var(--accent); background: transparent; border-radius: 30px; transition: 0.3s;
        }
        .btn-outline-accent:hover { background: var(--accent); color: #000; box-shadow: 0 0 15px var(--accent); }

        .form-select {
            background-color: rgba(255,255,255,0.05); border: 1px solid var(--border); color: var(--text);
            border-radius: 12px; backdrop-filter: blur(5px);
        }
        .form-select:focus { border-color: var(--accent); box-shadow: 0 0 10px var(--accent); }

        .qr-code-img {
            max-width: 100%; border: 2px solid var(--accent); border-radius: 20px; padding: 15px;
            background: white; box-shadow: 0 0 20px rgba(0,212,255,0.2);
        }

        /* Overlay untuk kartu pilih metode */
        .overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.7); backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.3s;
        }
        .overlay.show {
            opacity: 1; pointer-events: auto;
        }
        .overlay-card {
            background: var(--card-bg); border: 1px solid var(--accent);
            border-radius: 24px; padding: 30px; max-width: 500px; width: 90%;
            box-shadow: 0 0 40px rgba(0,212,255,0.3);
            animation: slideUp 0.4s ease;
            position: relative;
        }
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .close-btn {
            position: absolute; top: 15px; right: 20px;
            background: transparent; border: none; color: var(--text-secondary);
            font-size: 1.5rem; cursor: pointer; transition: 0.2s;
        }
        .close-btn:hover { color: var(--accent); }

        .download-btn {
            width: 100px; height: 100px; display: flex; flex-direction: column;
            align-items: center; justify-content: center; margin: 10px; border-radius: 20px;
            background: rgba(255,255,255,0.05); border: 2px solid var(--border);
            color: var(--accent); transition: all 0.3s ease; cursor: pointer;
            backdrop-filter: blur(5px); position: relative;
        }
        .download-btn i { font-size: 2rem; margin-bottom: 6px; }
        .download-btn span { font-size: 0.8rem; font-weight: 600; }
        .download-btn:hover {
            background: rgba(0,212,255,0.1); border-color: var(--accent);
            transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,212,255,0.3);
        }
        .download-btn.active {
            background: var(--accent); color: #000; border-color: var(--accent);
            transform: scale(1.05); box-shadow: 0 0 30px var(--accent);
        }
        .download-btn.active i, .download-btn.active span { color: #000; }

        .hidden { display: none !important; }
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }

        @media (max-width: 768px) {
            .navbar-custom { padding: 12px 15px; }
            .main-content { padding: 20px 10px; }
            .download-btn { width: 80px; height: 80px; }
            .download-btn i { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
<div class="toast-container" id="toastContainer"></div>

<!-- Navbar Full Width -->
<div class="navbar-custom">
    <div class="d-flex align-items-center gap-2">
        <img src="logo-ukm.png" alt="Logo UKM" style="height:45px; border-radius:10px;" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2245%22 height=%2245%22><rect width=%2245%22 height=%2245%22 fill=%22%2300d4ff%22 rx=%2210%22/><text x=%225%22 y=%2230%22 fill=%22white%22 font-size=%2220%22>UKM</text></svg>'">
        <span class="logo">UKM PEMROGRAMAN</span>
    </div>
    <div class="d-flex gap-3">
        <a href="<?= htmlspecialchars($dashboard_link) ?>"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        <a href="data_barcode.php"><i class="fas fa-barcode me-1"></i>Data QR</a>
        <a href="sampah_data_barcode.php"><i class="fas fa-trash me-1"></i>Sampah</a>
        <a href="testing_barcode.php"><i class="fas fa-vial me-1"></i>Testing</a>
    </div>
    <button class="btn btn-outline-accent btn-sm" id="themeToggle"><i class="fas fa-moon"></i></button>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Card Generate -->
    <div class="card" id="generateCard">
        <h3 class="mb-3"><i class="fas fa-qrcode me-2"></i>Generate QR Code Identitas</h3>
        <p class="text-secondary">Pilih anggota, lalu klik Generate untuk membuat QR Code khusus UKM.</p>
        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label">Pilih Anggota (Nama - NIM)</label>
                <select class="form-select" id="memberSelect">
                    <option value="">-- Silakan pilih --</option>
                    <?php while($m = $members->fetch_assoc()): ?>
                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_lengkap']) ?> (<?= $m['nim'] ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-accent w-100" id="generateBtn">
                    <i class="fas fa-magic me-1"></i> Generate
                </button>
            </div>
        </div>
    </div>

    <!-- Preview -->
    <div id="previewArea" class="row g-4 hidden">
        <div class="col-lg-5">
            <div class="card text-center h-100 d-flex flex-column justify-content-center">
                <h5 class="mb-3">QR Code Anggota</h5>
                <div class="d-flex justify-content-center">
                    <img id="qrImage" src="" class="qr-code-img" style="width:220px; height:220px;">
                </div>
                <canvas id="qrCanvas" class="hidden"></canvas>
                <canvas id="qrCanvasHD" class="hidden"></canvas>
                <div class="mt-3"><small id="qrText" class="text-break"></small></div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card info-barcode h-100">
                <h5>Informasi QR <i class="fas fa-check-circle text-success ms-2" id="savedIcon" style="display:none;"></i></h5>
                <hr>
                <p><strong>Kode Series:</strong> <span id="infoSeries"></span></p>
                <p><strong>Data QR:</strong> <span id="infoBarcode"></span></p>
                <p><strong>Nama:</strong> <span id="infoNama"></span></p>
                <p><strong>NIM:</strong> <span id="infoNim"></span></p>
                <p><strong>Kode Number:</strong> <span id="infoNumber"></span></p>
                <p><strong>Tingkat Status:</strong> <span id="infoTingkat"></span></p>
                <p><strong>Status Jabatan:</strong> <span id="infoStatus"></span></p>
                <p><strong>Jabatan Tertinggi:</strong> <span id="infoJabatan"></span></p>
                <div id="statusMessage" class="mt-3"></div>
                <!-- Tombol Pilih Metode Simpan -->
                <div id="saveDownloadArea" class="mt-3">
                    <button class="btn btn-accent" id="btnChooseMethod"><i class="fas fa-download me-1"></i> Pilih Metode Simpan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Overlay untuk Kartu Pilih Metode Simpan & Download -->
<div id="downloadOverlay" class="overlay hidden">
    <div class="overlay-card">
        <button class="close-btn" id="closeOverlay">&times;</button>
        <h5 class="text-center mb-3"><i class="fas fa-cloud-download-alt me-2"></i>Metode Simpan & Download</h5>
        <p class="text-center text-secondary">Pilih format unduhan yang diinginkan:</p>
        <div class="d-flex flex-wrap justify-content-center gap-3" id="formatButtonsInline">
            <div class="download-btn" data-format="png"><i class="fas fa-file-image"></i><span>PNG</span></div>
            <div class="download-btn" data-format="jpg"><i class="fas fa-file-image"></i><span>JPG</span></div>
            <div class="download-btn" data-format="svg"><i class="fas fa-file-code"></i><span>SVG</span></div>
            <div class="download-btn" data-format="pdf"><i class="fas fa-file-pdf"></i><span>PDF</span></div>
        </div>
        <div class="text-center mt-4">
            <button class="btn btn-accent hidden" id="btnDownloadSave">
                <i class="fas fa-cloud-download-alt me-2"></i>Download & Save Data Ini
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('theme') || 'dark';
    html.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);
    themeToggle.addEventListener('click', () => {
        const newTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeIcon(newTheme);
    });
    function updateThemeIcon(theme) {
        themeToggle.querySelector('i').className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }

    // Toast
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0 show`;
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 5000);
    }

    // Global vars
    let currentMember = null;
    let currentQRText = '';
    const canvas = document.getElementById('qrCanvas');
    const canvasHD = document.getElementById('qrCanvasHD');
    const generateBtn = document.getElementById('generateBtn');
    const btnChooseMethod = document.getElementById('btnChooseMethod');
    const overlay = document.getElementById('downloadOverlay');
    const closeOverlayBtn = document.getElementById('closeOverlay');
    const formatButtons = document.querySelectorAll('#formatButtonsInline .download-btn');
    const btnDownloadSave = document.getElementById('btnDownloadSave');
    let selectedFormat = null;

    // Generator kode
    function generateSeries() {
        return 'UKM-' + new Date().toISOString().replace(/[-:T.]/g, '').slice(0,14) + '-' +
               Math.random().toString(36).substring(2, 8).toUpperCase();
    }
    function generateKodeNumber() {
        return 'UNICODE-' + Math.floor(1000 + Math.random() * 9000) + '-UKMP';
    }

    // Overlay control
    function openOverlay() {
        overlay.classList.remove('hidden');
        overlay.classList.add('show');
        resetOverlaySelection();
    }
    function closeOverlay() {
        overlay.classList.add('hidden');
        overlay.classList.remove('show');
    }
    function resetOverlaySelection() {
        selectedFormat = null;
        formatButtons.forEach(b => b.classList.remove('active'));
        btnDownloadSave.classList.add('hidden');
    }

    // Event close overlay
    closeOverlayBtn.addEventListener('click', closeOverlay);
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) closeOverlay();
    });

    // Generate QR
    generateBtn.addEventListener('click', async () => {
        const id = document.getElementById('memberSelect').value;
        if (!id) { showToast('Silakan pilih anggota.', 'warning'); return; }

        const origHTML = generateBtn.innerHTML;
        generateBtn.disabled = true;
        generateBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Generate...';

        try {
            const resp = await fetch(`indentitas_barcode.php?action=get_member&id=${id}`);
            if (!resp.ok) throw new Error('Server error ' + resp.status);
            const result = await resp.json();
            if (!result.success) throw new Error(result.message);
            currentMember = result.data;

            const series = generateSeries();
            const kodeNumber = generateKodeNumber();
            currentQRText = `${series}|${currentMember.nim}|${kodeNumber}`;

            document.getElementById('infoSeries').textContent = series;
            document.getElementById('infoBarcode').textContent = currentQRText;
            document.getElementById('infoNama').textContent = currentMember.nama_lengkap;
            document.getElementById('infoNim').textContent = currentMember.nim;
            document.getElementById('infoNumber').textContent = kodeNumber;
            document.getElementById('infoTingkat').textContent = currentMember.tingkat_status;
            const status = currentMember.tingkat_status <= 2 ? 'Pengurus' : 'Anggota';
            document.getElementById('infoStatus').textContent = status;

            const jabatanList = currentMember.nama_jabatan ? currentMember.nama_jabatan.split(',').filter(j=>j.trim()) : [];
            let highestJabatan = '-';
            if (jabatanList.length > 0) highestJabatan = jabatanList[0].trim();
            document.getElementById('infoJabatan').textContent = highestJabatan;

            // Generate QR untuk preview (canvas)
            await QRCode.toCanvas(canvas, currentQRText, {
                width: 250,
                margin: 2,
                color: { dark: '#000000', light: '#ffffff' }
            });
            document.getElementById('qrImage').src = canvas.toDataURL('image/png');
            document.getElementById('qrText').textContent = currentQRText;

            // Siapkan canvas HD untuk PDF
            await QRCode.toCanvas(canvasHD, currentQRText, {
                width: 800,
                margin: 4,
                color: { dark: '#000000', light: '#ffffff' }
            });

            document.getElementById('previewArea').classList.remove('hidden');
            document.getElementById('savedIcon').style.display = 'none';
            document.getElementById('statusMessage').innerHTML = '';

            // Reset overlay
            closeOverlay(); // tutup jika terbuka
            resetOverlaySelection();

        } catch (error) {
            showToast('Kesalahan: ' + error.message, 'danger');
        } finally {
            generateBtn.disabled = false;
            generateBtn.innerHTML = origHTML;
        }
    });

    // Buka overlay
    btnChooseMethod.addEventListener('click', () => {
        if (!currentMember || !currentQRText) {
            showToast('Silakan generate QR Code terlebih dahulu.', 'warning');
            return;
        }
        openOverlay();
    });

    // Pilih format dalam overlay
    formatButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            formatButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            selectedFormat = this.dataset.format;
            btnDownloadSave.classList.remove('hidden');
        });
    });

    // Fungsi simpan data ke server (mengembalikan Promise)
    function saveBarcodeData() {
        const formData = new FormData();
        formData.append('id_identitas', currentMember.id);
        formData.append('kode_series', document.getElementById('infoSeries').textContent);
        formData.append('kode_barcode', currentQRText);
        formData.append('nama', currentMember.nama_lengkap);
        formData.append('nim', currentMember.nim);
        formData.append('kode_number', document.getElementById('infoNumber').textContent);
        formData.append('tingkat_status', currentMember.tingkat_status);
        formData.append('status_jabatan', document.getElementById('infoStatus').textContent.toLowerCase());
        formData.append('nama_jabatan', document.getElementById('infoJabatan').textContent);

        return fetch('indentitas_barcode.php?action=save_barcode', {
            method: 'POST',
            body: formData
        }).then(resp => {
            if (!resp.ok) throw new Error('Server error ' + resp.status);
            return resp.json();
        });
    }

    // Fungsi download QR (menggunakan format yang dipilih)
    function downloadQR(format) {
        if (!currentMember || !currentQRText) {
            showToast('QR Code belum dihasilkan.', 'warning');
            return;
        }

        if (format === 'png' || format === 'jpg') {
            const mime = format === 'jpg' ? 'image/jpeg' : 'image/png';
            canvas.toBlob(blob => {
                if (blob) saveAs(blob, `qrcode-${currentMember.nim}.${format}`);
                else showToast('Gagal membuat file.', 'danger');
            }, mime, 0.95);
        } else if (format === 'svg') {
            const qr = qrcode(0, 'M');
            qr.addData(currentQRText);
            qr.make();
            const svg = qr.createSvgTag(4, 0);
            const blob = new Blob([svg], {type: 'image/svg+xml'});
            saveAs(blob, `qrcode-${currentMember.nim}.svg`);
        } else if (format === 'pdf') {
            if (!canvasHD || canvasHD.width === 0) {
                showToast('Canvas HD belum siap. Silakan generate ulang.', 'danger');
                return;
            }
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF('p', 'mm', 'a4');

            // Halaman 1: Informasi
            pdf.setFontSize(20);
            pdf.setTextColor(0, 212, 255);
            pdf.setFont('helvetica', 'bold');
            pdf.text('INFORMASI DATA QR CODE UKM PEMOGRAMAN', pdf.internal.pageSize.getWidth()/2, 25, { align: 'center' });
            pdf.setFontSize(11);
            pdf.setTextColor(100);
            pdf.setFont('helvetica', 'normal');
            pdf.text('Dibuat pada: ' + new Date().toLocaleString('id-ID'), pdf.internal.pageSize.getWidth()/2, 35, { align: 'center' });
            pdf.setDrawColor(0, 212, 255);
            pdf.line(15, 40, 195, 40);

            const rows = [
                ['Nomor Serial', document.getElementById('infoSeries').textContent],
                ['Kode Barcode', currentQRText],
                ['Nama', document.getElementById('infoNama').textContent],
                ['NIM', document.getElementById('infoNim').textContent],
                ['Tingkat Status', document.getElementById('infoTingkat').textContent],
                ['Status Jabatan', document.getElementById('infoStatus').textContent],
                ['Jabatan Tertinggi', document.getElementById('infoJabatan').textContent],
                ['Kode Number', document.getElementById('infoNumber').textContent],
                ['Tanggal Dibuat', new Date().toLocaleString('id-ID')]
            ];

            // Sekarang aman karena plugin autoTable sudah dimuat
            pdf.autoTable({
                startY: 45,
                head: [['Field', 'Value']],
                body: rows,
                theme: 'grid',
                headStyles: { fillColor: [0, 212, 255], textColor: 255, fontStyle: 'bold' },
                styles: { cellPadding: 4, fontSize: 11 },
                columnStyles: { 0: { cellWidth: 45, fontStyle: 'bold' }, 1: { cellWidth: 'auto' } }
            });

            const finalY = pdf.lastAutoTable.finalY + 10;
            pdf.setFontSize(9);
            pdf.setTextColor(150);
            pdf.text('QR Code ini adalah identitas resmi anggota UKM Pemrograman UNIBANG.', 15, finalY);

            // Halaman 2: QR besar
            pdf.addPage();
            pdf.setFontSize(18);
            pdf.setTextColor(0, 212, 255);
            pdf.setFont('helvetica', 'bold');
            pdf.text('KODE QR CODE ANDA', pdf.internal.pageSize.getWidth()/2, 20, { align: 'center' });

            const imgData = canvasHD.toDataURL('image/png');
            const pageWidth = pdf.internal.pageSize.getWidth();
            const pageHeight = pdf.internal.pageSize.getHeight();
            const qrSize = pageWidth * 0.85;
            const x = (pageWidth - qrSize) / 2;
            const y = 25 + (pageHeight - qrSize) / 2;
            pdf.addImage(imgData, 'PNG', x, y, qrSize, qrSize);

            const pdfBlob = pdf.output('blob');
            saveAs(pdfBlob, `QRCode_${currentMember.nim}.pdf`);
        }
    }

    // Tombol Download & Save di overlay
    btnDownloadSave.addEventListener('click', async function() {
        if (!selectedFormat) {
            showToast('Silakan pilih format unduhan terlebih dahulu.', 'warning');
            return;
        }
        if (!currentMember || !currentQRText) {
            showToast('QR Code belum dihasilkan.', 'warning');
            return;
        }

        const origHTML = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan & Mengunduh...';

        try {
            const saveResult = await saveBarcodeData();
            if (!saveResult.success) throw new Error(saveResult.message);

            // Simpan berhasil -> tampilkan ikon sukses dan pesan
            document.getElementById('savedIcon').style.display = 'inline';
            document.getElementById('statusMessage').innerHTML = '<div class="alert alert-success py-2">Data QR berhasil disimpan.</div>';

            // Download file
            downloadQR(selectedFormat);

            // Tutup overlay
            closeOverlay();
            showToast('QR Code berhasil disimpan dan diunduh.');
        } catch (error) {
            showToast('Gagal: ' + error.message, 'danger');
            document.getElementById('statusMessage').innerHTML = `<div class="alert alert-danger py-2">${error.message}</div>`;
        } finally {
            this.disabled = false;
            this.innerHTML = origHTML;
        }
    });
</script>
</body>
</html>