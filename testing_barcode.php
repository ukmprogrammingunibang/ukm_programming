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

// Handler AJAX
if (isset($_GET['action'])) {
    ob_clean();
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Aksi tidak dikenali'];

    try {
        if ($_GET['action'] === 'scan_barcode') {
            $barcode = trim($_POST['barcode'] ?? '');
            if (empty($barcode)) {
                $response['message'] = 'Data QR tidak ditemukan.';
            } else {
                $parts = explode('|', $barcode);
                if (count($parts) !== 3) {
                    $response['message'] = 'Format QR tidak valid.';
                } else {
                    $stmt = $conn->prepare("SELECT db.*, il.jurusan, il.nama_lengkap 
                                            FROM data_barcode db 
                                            JOIN indentitas_lengkap il ON db.id_identitas = il.id 
                                            WHERE db.kode_barcode = ?");
                    $stmt->bind_param("s", $barcode);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $response = [
                            'success' => true,
                            'message' => 'Data terdaftar di UKM Pemrograman.',
                            'data' => [
                                'kode_series'   => $row['kode_series'],
                                'kode_barcode'  => $row['kode_barcode'],
                                'kode_number'   => $row['kode_number'],
                                'nama'          => $row['nama_lengkap'],
                                'nim'           => $row['nim'],
                                'jurusan'       => $row['jurusan'],
                                'tingkat_status'=> $row['tingkat_status'],
                                'status_jabatan'=> $row['status_jabatan'],
                                'nama_jabatan'  => $row['nama_jabatan'],
                                'created_at'    => date('d-m-Y H:i:s', strtotime($row['created_at']))
                            ]
                        ];
                    } else {
                        $response['message'] = 'QR Code tidak terdaftar dalam database UKM.';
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
    <title>Testing Barcode | UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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

        /* NAVBAR - diperbaiki kontras light mode */
        .navbar-custom {
            width: 100%;
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 2px solid;
            border-image-slice: 1;
            border-image-source: linear-gradient(90deg, var(--accent), var(--accent2));
            padding: 12px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: var(--glow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .navbar-custom .logo {
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 2px;
        }
        .nav-link-custom {
            color: var(--text) !important;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 20px;
            transition: all 0.3s;
        }
        .nav-link-custom:hover {
            background: rgba(128,128,128,0.1);
            color: var(--accent) !important;
            text-shadow: 0 0 8px var(--accent);
        }
        .btn-outline-accent {
            border: 1px solid var(--accent);
            color: var(--accent) !important;
            background: transparent;
            border-radius: 30px;
            font-weight: 500;
            transition: 0.3s;
        }
        .btn-outline-accent:hover {
            background: var(--accent);
            color: #fff !important;
            box-shadow: 0 0 20px var(--accent);
        }

        .main-content {
            position: relative;
            z-index: 5;
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .card {
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: '';
            position: absolute;
            top: -1px; left: -1px; right: -1px; bottom: -1px;
            border-radius: 24px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            z-index: -1;
            opacity: 0;
            transition: opacity 0.5s;
        }
        .card:hover::before { opacity: 0.1; }

        .btn-accent {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none;
            color: white;
            border-radius: 30px;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
        }
        .btn-accent:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,212,255,0.4);
        }
        .btn-accent:disabled {
            opacity: 0.6;
            transform: none;
            box-shadow: none;
        }

        /* SCANNER WRAPPER */
        .scanner-wrapper {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            border: 2px solid var(--accent);
            box-shadow: 0 0 25px rgba(0,212,255,0.3);
            transition: all 0.3s;
            background: #000;
        }
        .scanner-wrapper.scanning {
            border-color: #ff4444;
            box-shadow: 0 0 30px rgba(255,68,68,0.6);
            animation: pulse-border 1.5s infinite;
        }
        @keyframes pulse-border {
            0% { box-shadow: 0 0 20px rgba(255,68,68,0.3); }
            50% { box-shadow: 0 0 40px rgba(255,68,68,0.8); }
            100% { box-shadow: 0 0 20px rgba(255,68,68,0.3); }
        }
        #reader {
            width: 100%;
            aspect-ratio: 4/3;
        }
        .scan-line {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, transparent, #ff4444, transparent);
            box-shadow: 0 0 20px #ff0000, 0 0 40px #ff0000;
            animation: scan 2s linear infinite;
            pointer-events: none;
            z-index: 10;
            display: none;
        }
        .scanner-wrapper.scanning .scan-line {
            display: block;
        }
        @keyframes scan {
            0% { top: 0; }
            50% { top: calc(100% - 3px); }
            100% { top: 0; }
        }
        /* decorative corners */
        .corner-decoration {
            position: absolute;
            width: 25px;
            height: 25px;
            border: 2px solid var(--accent);
            z-index: 5;
            pointer-events: none;
            opacity: 0.8;
        }
        .corner-decoration.top-left { top: 10px; left: 10px; border-right: 0; border-bottom: 0; border-radius: 8px 0 0 0; }
        .corner-decoration.top-right { top: 10px; right: 10px; border-left: 0; border-bottom: 0; border-radius: 0 8px 0 0; }
        .corner-decoration.bottom-left { bottom: 10px; left: 10px; border-right: 0; border-top: 0; border-radius: 0 0 0 8px; }
        .corner-decoration.bottom-right { bottom: 10px; right: 10px; border-left: 0; border-top: 0; border-radius: 0 0 8px 0; }

        /* OVERLAY */
        .overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.8); backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.3s;
        }
        .overlay.show {
            opacity: 1; pointer-events: auto;
        }
        .overlay-card {
            background: var(--card-bg); border: 1px solid var(--accent);
            border-radius: 24px; padding: 30px; max-width: 600px; width: 90%;
            box-shadow: 0 0 50px rgba(0,212,255,0.5);
            animation: slideUp 0.4s ease;
            position: relative;
            max-height: 90vh; overflow-y: auto;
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

        .result-card { border: 2px solid var(--border); border-radius: 20px; padding: 25px; }
        .result-card.terdaftar { border-color: #28a745; box-shadow: 0 0 25px rgba(40,167,69,0.4); }
        .result-card.tidak-terdaftar { border-color: #dc3545; box-shadow: 0 0 25px rgba(220,53,69,0.4); }

        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
    </style>
</head>
<body>
<div class="toast-container" id="toastContainer"></div>

<!-- Navbar Profesional - kontras terjamin -->
<nav class="navbar-custom">
    <div class="d-flex align-items-center gap-2">
        <img src="logo-ukm.png" alt="Logo UKM" style="height:45px; border-radius:10px;" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2245%22 height=%2245%22><rect width=%2245%22 height=%2245%22 fill=%22%2300d4ff%22 rx=%2210%22/><text x=%225%22 y=%2230%22 fill=%22white%22 font-size=%2220%22>UKM</text></svg>'">
        <span class="logo">UKM PEMROGRAMAN</span>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <a href="<?= htmlspecialchars($dashboard_link) ?>" class="nav-link-custom"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        <a href="data_barcode.php" class="nav-link-custom"><i class="fas fa-barcode me-1"></i>Data QR</a>
        <a href="sampah_data_barcode.php" class="nav-link-custom"><i class="fas fa-trash me-1"></i>Sampah</a>
        <a href="testing_input_manual.php" class="nav-link-custom fw-bold"><i class="fas fa-vial me-1"></i>Testing Input Manual</a>
        
        <button class="btn btn-outline-accent btn-sm" id="btnSoundSettings"><i class="fas fa-volume-up me-1"></i>Suara</button>
        <button class="btn btn-outline-accent btn-sm" id="themeToggle"><i class="fas fa-moon"></i></button>
    </div>
</nav>

<!-- Main Content -->
<div class="main-content">
    <div class="card" id="scannerCard">
        <h3 class="mb-3 text-center"><i class="fas fa-camera me-2"></i>Scanner QR Code</h3>
        <p class="text-center text-secondary">Arahkan kamera ke QR Code – deteksi super cepat (dekat / jauh / sebagian kode)</p>
        
        <!-- Area kamera dengan dekorasi sudut -->
        <div class="scanner-wrapper" id="scannerWrapper">
            <div id="reader"></div>
            <div class="scan-line"></div>
            <div class="corner-decoration top-left"></div>
            <div class="corner-decoration top-right"></div>
            <div class="corner-decoration bottom-left"></div>
            <div class="corner-decoration bottom-right"></div>
        </div>
        
        <!-- Tombol kontrol -->
        <div class="d-flex justify-content-center gap-3 flex-wrap mt-3">
            <button class="btn btn-accent" id="startBtn"><i class="fas fa-play me-2"></i>Nyalakan Kamera</button>
            <button class="btn btn-outline-accent" id="stopBtn" disabled><i class="fas fa-stop me-2"></i>Matikan Kamera</button>
        </div>
    </div>
</div>

<!-- Overlay hasil scan -->
<div id="resultOverlay" class="overlay hidden">
    <div class="overlay-card" id="resultOverlayCard">
    </div>
</div>

<!-- Overlay pengaturan suara -->
<div id="soundOverlay" class="overlay hidden">
    <div class="overlay-card">
        <button class="close-btn" id="closeSoundOverlay">&times;</button>
        <h5 class="mb-3 text-center"><i class="fas fa-volume-up me-2"></i>Pengaturan Suara Notifikasi</h5>
        <p class="text-secondary text-center">Masukkan URL suara atau unggah file suara (MP3, WAV, OGG)</p>
        <div class="mb-3">
            <label class="form-label">Link/URL Suara</label>
            <input type="url" class="form-control" id="soundUrl" placeholder="https://example.com/notif.mp3">
        </div>
        <div class="mb-3 text-center"><span class="text-secondary">atau</span></div>
        <div class="mb-3">
            <label class="form-label">Upload File Suara</label>
            <input type="file" class="form-control" id="soundFile" accept="audio/*">
        </div>
        <div class="d-flex justify-content-center gap-3 mt-4">
            <button class="btn btn-accent" id="saveSoundBtn"><i class="fas fa-save me-1"></i>Simpan</button>
            <button class="btn btn-outline-accent" id="cancelSoundBtn">Batal</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ===== Theme =====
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

    // ===== Toast =====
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

    // ===== Scanner =====
    const startBtn = document.getElementById('startBtn');
    const stopBtn = document.getElementById('stopBtn');
    const readerDiv = document.getElementById('reader');
    const scannerWrapper = document.getElementById('scannerWrapper');
    let html5QrCode = null;

    // ===== Overlay =====
    const resultOverlay = document.getElementById('resultOverlay');
    const resultOverlayCard = document.getElementById('resultOverlayCard');

    // ===== Suara =====
    const btnSoundSettings = document.getElementById('btnSoundSettings');
    const soundOverlay = document.getElementById('soundOverlay');
    const closeSoundOverlay = document.getElementById('closeSoundOverlay');
    const cancelSoundBtn = document.getElementById('cancelSoundBtn');
    const saveSoundBtn = document.getElementById('saveSoundBtn');
    const soundUrl = document.getElementById('soundUrl');
    const soundFile = document.getElementById('soundFile');
    let notificationAudio = null;

    // Load suara
    (function loadStoredSound() {
        const stored = localStorage.getItem('notificationSound');
        if (stored) {
            try {
                const data = JSON.parse(stored);
                if (data.type === 'url') notificationAudio = new Audio(data.src);
                else if (data.type === 'base64') notificationAudio = new Audio(data.src);
            } catch(e) {}
        }
    })();

    function saveNotificationSound(type, src) {
        localStorage.setItem('notificationSound', JSON.stringify({type, src}));
        notificationAudio = new Audio(src);
        showToast('Suara notifikasi berhasil disimpan.', 'success');
        closeOverlay(soundOverlay);
    }

    function playNotificationSound() {
        if (notificationAudio) {
            notificationAudio.currentTime = 0;
            notificationAudio.play().catch(() => {});
        }
    }

    function openOverlay(el) {
        el.classList.remove('hidden');
        el.classList.add('show');
    }
    function closeOverlay(el) {
        el.classList.add('hidden');
        el.classList.remove('show');
    }

    btnSoundSettings.addEventListener('click', () => {
        soundUrl.value = '';
        soundFile.value = '';
        openOverlay(soundOverlay);
    });
    closeSoundOverlay.addEventListener('click', () => closeOverlay(soundOverlay));
    cancelSoundBtn.addEventListener('click', () => closeOverlay(soundOverlay));
    soundOverlay.addEventListener('click', (e) => { if(e.target === soundOverlay) closeOverlay(soundOverlay); });

    saveSoundBtn.addEventListener('click', () => {
        const url = soundUrl.value.trim();
        const file = soundFile.files[0];
        if (url) {
            try { new URL(url); saveNotificationSound('url', url); }
            catch { showToast('URL tidak valid.', 'danger'); }
        } else if (file) {
            const reader = new FileReader();
            reader.onload = (e) => saveNotificationSound('base64', e.target.result);
            reader.readAsDataURL(file);
        } else {
            showToast('Masukkan URL atau pilih file suara.', 'warning');
        }
    });

    // ===== Kontrol Scanner =====
    function stopScanner() {
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                readerDiv.innerHTML = '';
                html5QrCode = null;
                startBtn.disabled = false;
                stopBtn.disabled = true;
                scannerWrapper.classList.remove('scanning');
            }).catch(err => console.log(err));
        }
    }

    function startScanner() {
        if (html5QrCode) stopScanner();
        html5QrCode = new Html5Qrcode("reader");
        const config = {
            fps: 30,                                    // Lebih cepat
            qrbox: { width: 350, height: 350 },         // Lebih besar, tangkap dari jarak jauh/dekat
            aspectRatio: 1.0
        };

        html5QrCode.start(
            { facingMode: "environment" },
            config,
            onScanSuccess,
            onScanError
        ).then(() => {
            startBtn.disabled = true;
            stopBtn.disabled = false;
            scannerWrapper.classList.add('scanning');
        }).catch(err => {
            showToast('Gagal mengakses kamera: ' + err.message, 'danger');
            startBtn.disabled = false;
        });
    }

    startBtn.addEventListener('click', startScanner);
    stopBtn.addEventListener('click', stopScanner);

    // ===== Scan Success (Auto-lock) =====
    async function onScanSuccess(decodedText) {
        stopScanner();

        try {
            const formData = new FormData();
            formData.append('barcode', decodedText);
            const resp = await fetch('testing_barcode.php?action=scan_barcode', {
                method: 'POST',
                body: formData
            });
            const result = await resp.json();

            let html = '';
            if (result.success) {
                const d = result.data;
                const statusJabatan = d.tingkat_status <= 2 ? 'Pengurus' : 'Anggota';
                html = `
                <div class="result-card terdaftar">
                    <h4 class="text-success mb-3"><i class="fas fa-check-circle me-2"></i>Terdaftar di UKM Pemrograman</h4>
                    <table class="table table-borderless">
                     
                        <tr><td class="fw-bold" style="width:40%;">Nomor Serial</td><td>: ${d.kode_series}</td></tr>
                        <tr><td class="fw-bold">Kode Barcode</td><td>: ${d.kode_barcode}</td></tr>
                        <tr><td class="fw-bold">Nomor</td><td>: ${d.kode_number}</td></tr>
                        <tr><td class="fw-bold">Nama</td><td>: ${d.nama}</td></tr>
                        <tr><td class="fw-bold">NIM</td><td>: ${d.nim}</td></tr>
                        <tr><td class="fw-bold">Jurusan</td><td>: ${d.jurusan || '-'}</td></tr>
                        <tr><td class="fw-bold">Tingkat Status</td><td>: ${d.tingkat_status}</td></tr>
                        <tr><td class="fw-bold">Status Jabatan</td><td>: ${statusJabatan}</td></tr>
                        <tr><td class="fw-bold">Jabatan Tertinggi</td><td>: ${d.nama_jabatan || '-'}</td></tr>
                        <tr><td class="fw-bold">Tanggal Dibuat</td><td>: ${d.created_at}</td></tr>
                    </table>
                    <div class="d-flex justify-content-center gap-3 mt-3">
                        <button class="btn btn-accent" onclick="scanAgain()"><i class="fas fa-redo me-2"></i>Scan Ulang</button>
                        <button class="btn btn-outline-accent" onclick="closeResultOnly()"><i class="fas fa-check me-2"></i>OK</button>
                    </div>
                </div>`;
            } else {
                html = `
                <div class="result-card tidak-terdaftar">
                    <h4 class="text-danger mb-3"><i class="fas fa-times-circle me-2"></i>Data Tidak Ditemukan</h4>
                    <p>${result.message}</p>
                    <p class="text-secondary">QR: <code>${decodedText}</code></p>
                    <div class="d-flex justify-content-center gap-3 mt-3">
                        <button class="btn btn-accent" onclick="scanAgain()"><i class="fas fa-redo me-2"></i>Scan Ulang</button>
                        <button class="btn btn-outline-accent" onclick="closeResultOnly()"><i class="fas fa-check me-2"></i>OK</button>
                    </div>
                </div>`;
            }

            resultOverlayCard.innerHTML = html;
            openOverlay(resultOverlay);
            playNotificationSound();
            showToast(result.success ? result.message : result.message, result.success ? 'success' : 'danger');

        } catch (error) {
            showToast('Kesalahan: ' + error.message, 'danger');
            const html = `
            <div class="result-card tidak-terdaftar">
                <h4 class="text-danger">Kesalahan</h4>
                <p>${error.message}</p>
                <div class="d-flex justify-content-center gap-3 mt-3">
                    <button class="btn btn-accent" onclick="scanAgain()"><i class="fas fa-redo me-2"></i>Scan Ulang</button>
                    <button class="btn btn-outline-accent" onclick="closeResultOnly()"><i class="fas fa-check me-2"></i>OK</button>
                </div>
            </div>`;
            resultOverlayCard.innerHTML = html;
            openOverlay(resultOverlay);
            playNotificationSound();
        }
    }

    function onScanError(errorMessage) {
        // Tidak menampilkan error minor
    }

    // Global functions untuk tombol di overlay
    window.scanAgain = function() {
        closeOverlay(resultOverlay);
        startScanner();
    };
    window.closeResultOnly = function() {
        closeOverlay(resultOverlay);
    };

    // Bersihkan saat halaman ditutup
    window.addEventListener('beforeunload', () => {
        if (html5QrCode) html5QrCode.stop();
    });
</script>
</body>
</html>