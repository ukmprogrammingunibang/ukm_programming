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

// Handler AJAX untuk pencarian manual
if (isset($_GET['action']) && $_GET['action'] === 'search_manual') {
    ob_clean();
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Data tidak ditemukan.'];

    $query = trim($_POST['query'] ?? '');
    if ($query === '') {
        $response['message'] = 'Masukkan kata kunci terlebih dahulu.';
    } else {
        // Cari di data_barcode (kode_barcode, kode_series, kode_number, nim, nama)
        $stmt = $conn->prepare("
            SELECT db.*, il.foto, il.jurusan, il.nama_lengkap
            FROM data_barcode db
            JOIN indentitas_lengkap il ON db.id_identitas = il.id
            WHERE db.kode_barcode = ?
               OR db.kode_series = ?
               OR db.kode_number = ?
               OR db.nim = ?
               OR db.nama = ?
            LIMIT 1
        ");
        $stmt->bind_param("sssss", $query, $query, $query, $query, $query);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $statusJabatan = $row['tingkat_status'] <= 2 ? 'Pengurus' : 'Anggota';
            $jabatanTertinggi = $row['tingkat_status'] <= 2 ? $row['nama_jabatan'] : 'Anggota UKM Pemrograman';

            $response = [
                'success' => true,
                'message' => 'Data terdaftar di UKM Pemrograman.',
                'data' => [
                    'foto'          => $row['foto'],
                    'kode_series'   => $row['kode_series'],
                    'kode_barcode'  => $row['kode_barcode'],
                    'kode_number'   => $row['kode_number'],
                    'nama'          => $row['nama_lengkap'],
                    'nim'           => $row['nim'],
                    'jurusan'       => $row['jurusan'],
                    'tingkat_status'=> $row['tingkat_status'],
                    'status_jabatan'=> $statusJabatan,
                    'jabatan_tertinggi' => $jabatanTertinggi,
                    'created_at'    => date('d-m-Y H:i:s', strtotime($row['created_at']))
                ]
            ];
        } else {
            // Cari nama dengan LIKE untuk memberikan saran
            $likeQuery = '%' . $query . '%';
            $stmt2 = $conn->prepare("
                SELECT DISTINCT il.nama_lengkap
                FROM data_barcode db
                JOIN indentitas_lengkap il ON db.id_identitas = il.id
                WHERE il.nama_lengkap LIKE ?
                LIMIT 5
            ");
            $stmt2->bind_param("s", $likeQuery);
            $stmt2->execute();
            $res2 = $stmt2->get_result();
            $suggestions = [];
            while ($r = $res2->fetch_assoc()) {
                $suggestions[] = $r['nama_lengkap'];
            }
            if (!empty($suggestions)) {
                $response['message'] = 'Nama tidak ditemukan secara persis. Apakah yang Anda maksud:';
                $response['suggestions'] = $suggestions;
            } else {
                $response['message'] = 'QR Code / data tidak terdaftar dalam database UKM.';
            }
        }
    }

    echo json_encode($response);
    exit;
}

// Halaman utama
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
    <title>Testing Input Manual | UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            display: flex;
            flex-direction: column;
            background-image: radial-gradient(circle at 10% 20%, rgba(0,212,255,0.05) 0%, transparent 50%),
                              radial-gradient(circle at 90% 80%, rgba(123,47,247,0.05) 0%, transparent 50%);
        }

        /* Navbar */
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
        .navbar-custom .logo-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar-custom .logo-img {
            height: 45px;
            border-radius: 10px;
        }
        .navbar-custom .logo-text {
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
            color: var(--accent) !important;
            background: rgba(0,212,255,0.1);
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
            flex: 1;
            position: relative;
            z-index: 5;
            max-width: 800px;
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
        }

        .btn-accent {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none;
            color: white;
            border-radius: 30px;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        .btn-accent:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,212,255,0.4);
        }

        /* Overlay */
        .overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.8); backdrop-filter: blur(8px);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999; opacity: 0; pointer-events: none; transition: opacity 0.3s;
        }
        .overlay.show { opacity: 1; pointer-events: auto; }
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
            font-size: 1.5rem; cursor: pointer;
        }
        .close-btn:hover { color: var(--accent); }

        .result-card { border: 2px solid var(--border); border-radius: 20px; padding: 25px; }
        .result-card.terdaftar { border-color: #28a745; box-shadow: 0 0 25px rgba(40,167,69,0.4); }
        .result-card.tidak-terdaftar { border-color: #dc3545; box-shadow: 0 0 25px rgba(220,53,69,0.4); }

        .profile-photo {
            width: 110px; height: 110px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--accent);
            box-shadow: 0 0 25px rgba(0,212,255,0.6);
            margin: 0 auto 20px;
            display: block;
            background: #222;
        }

        /* Saran nama */
        .suggestion-list {
            list-style: none;
            padding: 0;
        }
        .suggestion-list li {
            margin-bottom: 8px;
        }
        .suggestion-btn {
            background: rgba(0,212,255,0.1);
            border: 1px solid var(--accent);
            color: var(--accent);
            padding: 8px 15px;
            border-radius: 20px;
            width: 100%;
            text-align: left;
            transition: 0.2s;
        }
        .suggestion-btn:hover {
            background: var(--accent);
            color: #000;
        }

        /* Footer */
        .footer {
            background: var(--card-bg);
            border-top: 1px solid var(--border);
            padding: 20px 30px;
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-top: auto;
        }
        .footer a {
            color: var(--accent);
            text-decoration: none;
            margin: 0 10px;
        }
        .footer a:hover {
            text-decoration: underline;
        }
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
    </style>
</head>
<body>
<div class="toast-container" id="toastContainer"></div>

<!-- Navbar -->
<nav class="navbar-custom">
    <div class="logo-group">
        <img src="logo-ukm.png" alt="Logo UKM" class="logo-img" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2245%22 height=%2245%22><rect width=%2245%22 height=%2245%22 fill=%22%2300d4ff%22 rx=%2210%22/><text x=%225%22 y=%2230%22 fill=%22white%22 font-size=%2220%22>UKM</text></svg>'">
        <span class="logo-text">UKM PEMROGRAMAN</span>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <a href="<?= htmlspecialchars($dashboard_link) ?>" class="nav-link-custom"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        <a href="testing_barcode.php" class="nav-link-custom"><i class="fas fa-vial me-1"></i>Testing Barcode</a>
        <a href="data_barcode.php" class="nav-link-custom"><i class="fas fa-barcode me-1"></i>Data Barcode</a>
        <button class="btn btn-outline-accent btn-sm" id="themeToggle"><i class="fas fa-moon"></i></button>
    </div>
</nav>

<!-- Main content -->
<div class="main-content">
    <div class="card">
        <h2 class="mb-3 text-center"><i class="fas fa-id-card me-2"></i>Testing Input Manual</h2>
        <p class="text-center text-secondary mb-4">Verifikasi Data UKM Pemrograman Anda</p>

        <div class="mb-4">
            <label for="searchInput" class="form-label">Masukkan Kode Number / Kode Barcode / Kode Series / NIM / Nama Anda</label>
            <input type="text" class="form-control form-control-lg" id="searchInput" placeholder="Cth: UNICODE-1234-UKMP atau 20010001 atau Muhammad Ibni">
        </div>
        <div class="text-center">
            <button class="btn btn-accent btn-lg" id="searchBtn"><i class="fas fa-search me-2"></i>Cari Sekarang</button>
        </div>
        <div id="searchFeedback" class="text-center mt-3"></div>
    </div>
</div>

<!-- Overlay hasil pencarian -->
<div id="resultOverlay" class="overlay hidden">
    <div class="overlay-card" id="resultOverlayCard"></div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="mb-2">
        <a href="https://instagram.com/ukm_pemograman_unibang" target="_blank"><i class="fab fa-instagram me-1"></i>@ukm_pemograman_unibang</a>
        <span>|</span>
        <span><i class="fas fa-phone-alt me-1"></i>0987654321</span>
    </div>
    <div>
        <span>Ketua UKM Pemrograman: <strong>Muhammad Ibni Iffat Jatmiko</strong></span>
    </div>
    <div class="mt-1">
        <small>&copy; <?= date('Y') ?> UKM Pemrograman UNIBANG. All rights reserved.</small>
    </div>
</footer>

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

    // ===== Overlay =====
    const resultOverlay = document.getElementById('resultOverlay');
    const resultOverlayCard = document.getElementById('resultOverlayCard');
    let autoCloseTimer = null;

    function openOverlay() {
        resultOverlay.classList.remove('hidden');
        resultOverlay.classList.add('show');
        autoCloseTimer = setTimeout(closeOverlay, 10000);
    }
    function closeOverlay() {
        resultOverlay.classList.add('hidden');
        resultOverlay.classList.remove('show');
        if (autoCloseTimer) clearTimeout(autoCloseTimer);
    }
    resultOverlay.addEventListener('click', function(e) {
        if (e.target === resultOverlay) closeOverlay();
    });

    // ===== Pencarian =====
    function doSearch(query) {
        document.getElementById('searchInput').value = query; // set input field
        document.getElementById('searchBtn').click();         // trigger search
    }

    document.getElementById('searchBtn').addEventListener('click', async () => {
        const query = document.getElementById('searchInput').value.trim();
        const feedback = document.getElementById('searchFeedback');
        if (!query) {
            feedback.innerHTML = '<span class="text-warning">Masukkan kata kunci.</span>';
            return;
        }
        feedback.innerHTML = '<span class="text-info"><i class="fas fa-spinner fa-spin me-1"></i>Mencari...</span>';

        try {
            const formData = new FormData();
            formData.append('query', query);
            const resp = await fetch('testing_input_manual.php?action=search_manual', {
                method: 'POST',
                body: formData
            });
            const result = await resp.json();

            if (result.success) {
                const d = result.data;
                const fotoSrc = d.foto ? d.foto : 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="110" height="110"><rect width="110" height="110" fill="%23333"/><text x="20" y="70" fill="white" font-size="50">?</text></svg>';
                
                const html = `
                <div class="result-card terdaftar">
                    <img src="${fotoSrc}" class="profile-photo" onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22110%22 height=%22110%22><rect width=%22110%22 height=%22110%22 fill=%22%23333%22/><text x=%2220%22 y=%2275%22 fill=%22white%22 font-size=%2250%22>?</text></svg>';">
                    <h4 class="text-success mb-3"><i class="fas fa-check-circle me-2"></i>Terdaftar di UKM Pemrograman</h4>
                    <table class="table table-borderless">
                        <tr><td class="fw-bold" style="width: 40%;">Nama</td><td>: ${d.nama}</td></tr>
                        <tr><td class="fw-bold">NIM</td><td>: ${d.nim}</td></tr>
                        <tr><td class="fw-bold">Jurusan</td><td>: ${d.jurusan || '-'}</td></tr>
                        <tr><td class="fw-bold">Tingkat Status</td><td>: ${d.tingkat_status}</td></tr>
                        <tr><td class="fw-bold">Status Jabatan</td><td>: ${d.status_jabatan}</td></tr>
                        <tr><td class="fw-bold">Jabatan Tertinggi</td><td>: ${d.jabatan_tertinggi}</td></tr>
                        <tr><td class="fw-bold">Kode Series</td><td>: ${d.kode_series}</td></tr>
                        <tr><td class="fw-bold">Kode Barcode</td><td>: ${d.kode_barcode}</td></tr>
                        <tr><td class="fw-bold">Kode Number</td><td>: ${d.kode_number}</td></tr>
                        <tr><td class="fw-bold">Tanggal Dibuat</td><td>: ${d.created_at}</td></tr>
                    </table>
                    <div class="text-center mt-3">
                        <button class="btn btn-accent" id="okBtn"><i class="fas fa-check me-2"></i>OK</button>
                    </div>
                </div>`;
                
                resultOverlayCard.innerHTML = html;
                document.getElementById('okBtn').addEventListener('click', closeOverlay);
                openOverlay();
                feedback.innerHTML = '';
            } else {
                if (result.suggestions && result.suggestions.length > 0) {
                    // Tampilkan saran
                    let sugHtml = '<ul class="suggestion-list">';
                    result.suggestions.forEach(name => {
                        sugHtml += `<li><button class="suggestion-btn" onclick="doSearch('${name}')"><i class="fas fa-user me-2"></i>${name}</button></li>`;
                    });
                    sugHtml += '</ul>';
                    feedback.innerHTML = `
                        <div class="alert alert-info mt-3">
                            <strong>Nama yang Anda cari memiliki kemiripan.</strong> Apakah yang Anda maksud:
                            ${sugHtml}
                            <small class="text-muted">Atau masukkan nama lengkap untuk pencarian lebih akurat.</small>
                        </div>`;
                } else {
                    feedback.innerHTML = `<span class="text-danger">${result.message}</span>`;
                    showToast(result.message, 'danger');
                }
            }
        } catch (error) {
            feedback.innerHTML = '<span class="text-danger">Gagal mencari: ' + error.message + '</span>';
            showToast('Kesalahan: ' + error.message, 'danger');
        }
    });

    // Tekan Enter juga cari
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') document.getElementById('searchBtn').click();
    });
</script>
</body>
</html>