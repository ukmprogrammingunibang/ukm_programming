<?php
session_start();
require_once 'koneksi.php';

// ========== KEAMANAN HEADER ==========
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: https://via.placeholder.com;");

// ========== VALIDASI AKSES ==========
if (!isset($_SESSION['user_id'], $_GET['token']) || $_GET['token'] !== $_SESSION['dashboard_token']) {
    session_destroy();
    header('Location: login.php?error=token_invalid');
    exit();
}

if ((int)$_SESSION['tingkat'] !== 1) {
    header('Location: emergency.php?reason=akses_ilegal');
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM akun WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$nama = htmlspecialchars($user['nama']);
$nim  = $user['nim'];

// ========== STATISTIK ==========
$total_all = $conn->query("SELECT COUNT(*) as total FROM akun")->fetch_assoc()['total'];
$total_0 = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=0")->fetch_assoc()['total'];
$total_1 = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=1")->fetch_assoc()['total'];
$total_2 = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=2")->fetch_assoc()['total'];
$total_3 = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=3")->fetch_assoc()['total'];
$total_pengurus = $conn->query("SELECT COUNT(*) as total FROM akun WHERE status_jabatan='pengurus'")->fetch_assoc()['total'];
$total_identitas = $conn->query("SELECT COUNT(*) as total FROM indentitas_lengkap")->fetch_assoc()['total'] ?? 0;

// ========== Log Aktivitas ==========
$log_entries = [];
$log_file = __DIR__ . '/login.log';
if (file_exists($log_file)) {
    $lines = file($log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $lines = array_reverse($lines);
    $log_entries = array_slice($lines, 0, 5);
}

// ========== Semua User ==========
$all_users = $conn->query("SELECT * FROM akun ORDER BY tingkat_status, nim");
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard | <?= $nama ?> - UKM Pemograman</title>
    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --bg-primary: #eef2f7;
            --glass-bg: rgba(255,255,255,0.7);
            --glass-border: rgba(255,255,255,0.3);
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --sidebar-bg: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            --sidebar-link: #94a3b8;
            --sidebar-hover-bg: #334155;
            --sidebar-hover-text: #facc15;
            --card-shadow: 0 8px 32px rgba(0,0,0,0.1);
            --topbar-bg: rgba(255,255,255,0.8);
            --table-bg: transparent;
            --input-bg: #fff;
            --border-color: rgba(0,0,0,0.1);
            --footer-text: #6c757d;
        }

        [data-bs-theme="dark"] {
            --bg-primary: #0f172a;
            --glass-bg: rgba(30,41,59,0.7);
            --glass-border: rgba(255,255,255,0.1);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --sidebar-bg: linear-gradient(135deg, #020617 0%, #0f172a 100%);
            --sidebar-link: #64748b;
            --sidebar-hover-bg: #1e293b;
            --sidebar-hover-text: #fbbf24;
            --card-shadow: 0 8px 32px rgba(0,0,0,0.5);
            --topbar-bg: rgba(15,23,42,0.8);
            --table-bg: transparent;
            --input-bg: #1e293b;
            --border-color: rgba(255,255,255,0.15);
            --footer-text: #64748b;
        }

        * { transition: background-color 0.3s, color 0.3s, border-color 0.3s; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            margin: 0;
            overflow-x: hidden;
        }

        /* ========== SIDEBAR FUTURISTIK ========== */
        .sidebar {
            height: 100vh;
            width: 300px;
            position: fixed;
            background: var(--sidebar-bg);
            color: white;
            padding: 20px 0;
            left: 0;
            top: 0;
            box-shadow: 5px 0 25px rgba(0,0,0,0.4);
            z-index: 1040;
            overflow-y: auto;
            overflow-x: hidden;
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar.closed { left: -300px; }
        .sidebar .profile-section {
            text-align: center;
            padding: 10px 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 10px;
        }
        .sidebar img.profile-pic {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #facc15;
            box-shadow: 0 0 20px rgba(250,204,21,0.5);
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%,100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
        .sidebar .badge-super {
            background: linear-gradient(45deg, #facc15, #f59e0b);
            color: #0f172a;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            display: inline-block;
            margin-top: 6px;
        }
        .sidebar .nav-menu {
            list-style: none;
            padding: 0 15px;
            margin: 0;
        }
        .sidebar .nav-item {
            margin-bottom: 5px;
        }
        .sidebar .nav-link {
            color: var(--sidebar-link);
            padding: 12px 15px;
            display: flex;
            align-items: center;
            text-decoration: none;
            border-radius: 10px;
            position: relative;
            font-weight: 500;
            transition: all 0.3s ease;
            background: transparent;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }
        .sidebar .nav-link i {
            width: 24px;
            margin-right: 12px;
            font-size: 1.1rem;
            transition: transform 0.3s;
        }
        .sidebar .nav-link:hover {
            background: var(--sidebar-hover-bg);
            color: var(--sidebar-hover-text);
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .sidebar .nav-link:hover i {
            transform: rotate(10deg) scale(1.1);
            color: var(--sidebar-hover-text);
        }
        .sidebar .nav-link.active {
            background: var(--sidebar-hover-bg);
            color: var(--sidebar-hover-text);
            font-weight: 600;
            box-shadow: 0 0 15px rgba(250,204,21,0.3);
        }
        .sidebar .submenu {
            list-style: none;
            padding-left: 20px;
            margin: 5px 0;
            display: none;
            animation: slideDown 0.3s ease;
        }
        .sidebar .submenu.show { display: block; }
        @keyframes slideDown {
            from { opacity: 0; max-height: 0; }
            to { opacity: 1; max-height: 500px; }
        }
        .sidebar .submenu .nav-link {
            font-size: 0.9rem;
            padding: 8px 15px 8px 30px;
            border-radius: 8px;
        }
        .sidebar .submenu .nav-link i {
            font-size: 0.9rem;
        }
        .sidebar .has-submenu > .nav-link::after {
            content: "\f078";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            margin-left: auto;
            transition: transform 0.3s;
        }
        .sidebar .has-submenu.open > .nav-link::after {
            transform: rotate(180deg);
        }

        /* ========== CONTENT ========== */
        .content {
            margin-left: 300px;
            padding: 20px;
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .content.shift { margin-left: 0; }

        /* ========== HEADER ANIMASI ========== */
        .animated-header {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--glass-border);
            overflow: hidden;
            position: relative;
        }
        .marquee-container {
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            position: relative;
        }
        .marquee-text {
            display: inline-block;
            padding-left: 100%;
            animation: marquee 12s linear infinite;
            font-weight: 700;
            font-size: 1.4rem;
            background: linear-gradient(90deg, #facc15, #f59e0b, #3b82f6, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        @keyframes marquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
        .header-subtitle {
            font-size: 0.9rem;
            color: var(--text-secondary);
            text-align: center;
            margin-top: 5px;
            letter-spacing: 1px;
        }

        /* ========== TOPBAR ========== */
        .topbar {
            background: var(--topbar-bg);
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 15px rgba(0,0,0,0.15);
            border-radius: 16px;
            margin-bottom: 20px;
            border: 1px solid var(--glass-border);
        }
        .toggle-btn {
            font-size: 26px;
            cursor: pointer;
            color: var(--text-primary);
            transition: transform 0.2s;
        }
        .toggle-btn:hover { transform: scale(1.1); }
        .theme-toggle {
            background: transparent;
            border: 1px solid var(--border-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-primary);
            transition: 0.3s;
        }
        .theme-toggle:hover {
            background: var(--sidebar-hover-bg);
            color: var(--sidebar-hover-text);
            transform: rotate(30deg);
        }

        /* ========== CARDS ========== */
        .card-glass {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--glass-border);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 25px;
        }
        .card-glass:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        .stat-card {
            text-align: center;
            padding: 20px 10px;
            border-radius: 20px;
        }
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #facc15, #f59e0b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .stat-card h6 { font-weight: 600; color: var(--text-secondary); }
        .stat-card h2 { font-weight: 700; color: var(--text-primary); }

        /* ========== TABLES ========== */
        .table {
            color: var(--text-primary);
            border-color: var(--border-color);
        }
        .table thead th {
            background: rgba(0,0,0,0.05);
            border-bottom: 2px solid var(--border-color);
        }
        [data-bs-theme="dark"] .table thead th {
            background: rgba(255,255,255,0.05);
        }
        .search-input {
            border-radius: 30px;
            padding: 8px 20px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-primary);
            transition: 0.3s;
        }
        .search-input:focus {
            border-color: #facc15;
            box-shadow: 0 0 10px rgba(250,204,21,0.3);
            outline: none;
        }

        /* ========== FOOTER ========== */
        .footer {
            margin-top: auto;
            text-align: center;
            padding: 20px;
            color: var(--footer-text);
            border-top: 1px solid var(--border-color);
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-radius: 16px 16px 0 0;
            margin-top: 30px;
        }
        .footer a {
            color: var(--sidebar-hover-text);
            text-decoration: none;
            margin: 0 8px;
            font-size: 1.2rem;
        }
        .footer a:hover { transform: scale(1.2); }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { width: 280px; left: -280px; }
            .sidebar.closed { left: 0; }
            .content { margin-left: 0; }
            .content.shift { margin-left: 280px; }
        }
    </style>
</head>
<body>
    <!-- ==================== SIDEBAR ==================== -->
    <div class="sidebar" id="sidebar">
        <div class="profile-section">
            <img src="<?= $user['foto_profil'] ?: 'https://via.placeholder.com/80' ?>" alt="Foto Profil" class="profile-pic">
            <h5 class="mt-2 fw-bold text-light"><?= $nama ?></h5>
            <span class="badge-super"><i class="fas fa-crown me-1"></i>Super Admin</span>
        </div>

        <ul class="nav-menu">
            <!-- Dashboard -->
            <li class="nav-item">
                <a href="#" class="nav-link active"><i class="fas fa-th-large"></i> Dashboard</a>
            </li>

            <!-- Manajemen User (submenu) -->
            <li class="nav-item has-submenu">
                <a href="#" class="nav-link" onclick="toggleSubmenu(event, 'subUser')">
                    <i class="fas fa-users-cog"></i> Manajemen User
                </a>
                <ul class="submenu" id="subUser">
                    <li><a href="#" class="nav-link"><i class="fas fa-list"></i> Daftar User</a></li>
                    <li><a href="#" class="nav-link"><i class="fas fa-user-plus"></i> Tambah User</a></li>
                    <li><a href="#" class="nav-link"><i class="fas fa-key"></i> Reset Password</a></li>
                </ul>
            </li>

            <!-- Konfigurasi Sistem -->
            <li class="nav-item">
                <a href="#" class="nav-link"><i class="fas fa-sliders-h"></i> Konfigurasi Sistem</a>
            </li>

            <!-- Log Aktivitas -->
            <li class="nav-item">
                <a href="#" class="nav-link"><i class="fas fa-history"></i> Log Aktivitas</a>
            </li>

            <!-- Divider -->
            <li><hr style="border-color: rgba(255,255,255,0.15); margin: 15px 10px;"></li>

            <!-- Master Data Identitas (submenu) -->
            <li class="nav-item has-submenu open">
                <a href="#" class="nav-link" onclick="toggleSubmenu(event, 'subIdentitas')">
                    <i class="fas fa-id-card"></i> Master Identitas
                </a>
                <ul class="submenu show" id="subIdentitas">
                    <li><a href="tambah_indentitas.php" class="nav-link"><i class="fas fa-plus-circle"></i> Tambah Identitas</a></li>
                    <li><a href="cek_ruangan.php" class="nav-link"><i class="fas fa-plus-circle"></i>cek ruangan</a></li>
                    <li><a href="tambah_jadwal_kegiatan.php" class="nav-link"><i class="fas fa-plus-circle"></i> Tambah Jadwal</a></li>
                    <li><a href="data_jurusan.php" class="nav-link"><i class="fas fa-plus-circle"></i> Data Jurusan</a></li>
                    <li><a href="indentitas_lengkap.php" class="nav-link"><i class="fas fa-address-card"></i> Identitas Lengkap</a></li>
                    <li><a href="indentitas_ringkas.php" class="nav-link"><i class="fas fa-list-ul"></i> Identitas Ringkas</a></li>
                    <li><a href="indetitas_barcode.php" class="nav-link"><i class="fas fa-qrcode"></i> Generate Barcode</a></li>
                    <li><a href="generate_ruangan.php" class="nav-link"><i class="fas fa-qrcode"></i> Generate Ruangan</a></li>
                    <li><a href="data_barcode.php" class="nav-link"><i class="fas fa-database"></i> Data Barcode</a></li>
                    <li><a href="sampah_indentitas.php" class="nav-link"><i class="fas fa-trash-restore"></i> Sampah Identitas</a></li>
                </ul>
            </li>

            <!-- Divider -->
            <li><hr style="border-color: rgba(255,255,255,0.15); margin: 15px 10px;"></li>

            <!-- Logout -->
            <li class="nav-item">
                <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </li>
        </ul>
    </div>

    <!-- ==================== MAIN CONTENT ==================== -->
    <div class="content" id="content">
        <!-- HEADER ANIMASI BARU -->
        <div class="animated-header">
            <div class="marquee-container">
                <span class="marquee-text">
                    🚀 SUPER ADMIN DASHBOARD UKM PEMOGRAMAN UNIVERSITAS BANGKA BELITUNG ✨ | SELAMAT DATANG, <?= strtoupper($nama) ?> | KENDALIKAN SISTEM DENGAN BIJAK ⚡
                </span>
            </div>
            <div class="header-subtitle">✦ Panel Kontrol Tertinggi ✦</div>
        </div>

        <!-- TOPBAR -->
        <div class="topbar">
            <span class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></span>
            <div class="d-flex align-items-center gap-3">
                <span id="liveClock" class="fw-semibold"></span>
                <button class="theme-toggle" id="themeToggle" title="Ganti Tema">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>

        <!-- STATISTIK UTAMA -->
        <div class="row g-3 mb-4">
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-users"></i><h6>Total User</h6><h2><?= $total_all ?></h2></div></div>
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-crown text-warning"></i><h6>VVIP</h6><h2><?= $total_0 ?></h2></div></div>
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-shield-haltered text-primary"></i><h6>Super Admin</h6><h2><?= $total_1 ?></h2></div></div>
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-user-shield text-success"></i><h6>Admin</h6><h2><?= $total_2 ?></h2></div></div>
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-user text-secondary"></i><h6>Anggota</h6><h2><?= $total_3 ?></h2></div></div>
            <div class="col-md-2"><div class="card-glass stat-card"><i class="fas fa-circle text-success"></i><h6>Online</h6><h2>12</h2></div></div>
        </div>

        <!-- STATISTIK TAMBAHAN -->
        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="card-glass stat-card"><i class="fas fa-user-tie"></i><h6>Total Pengurus</h6><h2><?= $total_pengurus ?></h2></div></div>
            <div class="col-md-3"><div class="card-glass stat-card"><i class="fas fa-id-badge"></i><h6>Identitas Tersimpan</h6><h2><?= $total_identitas ?></h2></div></div>
            <div class="col-md-3"><div class="card-glass stat-card"><i class="fas fa-project-diagram"></i><h6>Proyek Berjalan</h6><h2>5</h2></div></div>
            <div class="col-md-3"><div class="card-glass stat-card"><i class="fas fa-file-alt"></i><h6>Laporan Bulanan</h6><h2>12</h2></div></div>
        </div>

        <!-- KONTEN UTAMA: TABEL & PANEL KANAN -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card-glass">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                        <h5><i class="fas fa-table me-2"></i>Daftar Semua Pengguna</h5>
                        <input type="text" class="search-input" id="searchUser" placeholder="🔍 Cari Nama / NIM...">
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover" id="userTable">
                            <thead><tr><th>NIM</th><th>Nama</th><th>Level</th><th>Jabatan</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($all_users as $u): 
                                    $level_badge = $u['tingkat_status']==0 ? 'warning' : ($u['tingkat_status']==1 ? 'info' : 'secondary');
                                    $level_text = $u['tingkat_status']==0 ? 'VVIP' : ($u['tingkat_status']==1 ? 'Super Admin' : ($u['tingkat_status']==2 ? 'Admin' : 'Anggota'));
                                ?>
                                <tr>
                                    <td><?= $u['nim'] ?></td>
                                    <td class="user-name"><?= htmlspecialchars($u['nama']) ?></td>
                                    <td><span class="badge bg-<?= $level_badge ?>"><?= $level_text ?></span></td>
                                    <td><?= htmlspecialchars($u['nama_jabatan'] ?? '-') ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary edit-btn" data-nim="<?= $u['nim'] ?>" title="Edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-sm btn-outline-danger hapus-btn" data-nim="<?= $u['nim'] ?>" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Log Aktivitas -->
                <div class="card-glass">
                    <h5><i class="fas fa-clock me-2"></i>Log Aktivitas Terkini</h5>
                    <ul class="list-group list-group-flush">
                        <?php if ($log_entries): ?>
                            <?php foreach ($log_entries as $log): ?>
                                <li class="list-group-item bg-transparent small text-secondary-emphasis"><i class="fas fa-circle-notch fa-spin me-1"></i><?= htmlspecialchars($log) ?></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="list-group-item bg-transparent text-secondary">Belum ada aktivitas tercatat.</li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Aksi Cepat -->
                <div class="card-glass">
                    <h5><i class="fas fa-bolt me-2"></i>Aksi Cepat</h5>
                    <button class="btn btn-primary w-100 mb-2" onclick="alert('Fitur tambah user akan segera hadir.')"><i class="fas fa-user-plus me-1"></i> Tambah User</button>
                    <button class="btn btn-warning w-100 mb-2" onclick="alert('Reset password dalam pengembangan.')"><i class="fas fa-key me-1"></i> Reset Password</button>
                    <button class="btn btn-danger w-100 mb-2" onclick="alert('Fitur hapus user belum aktif.')"><i class="fas fa-trash-alt me-1"></i> Hapus User</button>
                    <button class="btn btn-outline-secondary w-100" onclick="exportTable()"><i class="fas fa-download me-1"></i> Ekspor Data</button>
                </div>

                <!-- Chart Distribusi -->
                <div class="card-glass">
                    <h5><i class="fas fa-chart-pie me-2"></i>Distribusi Level</h5>
                    <canvas id="levelChart" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- FOOTER BARU -->
        <div class="footer">
            <div class="mb-2">
                <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
                <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" title="GitHub"><i class="fab fa-github"></i></a>
                <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
            </div>
            <p class="mb-0">&copy; 2025 <strong>UKM Pemograman Universitas Bangka Belitung</strong>. All rights reserved. | Super Admin Panel v2.0</p>
            <small>Dibangun dengan <i class="fas fa-heart text-danger"></i> oleh Tim Developer UKM</small>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // ========== SIDEBAR TOGGLE ==========
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('closed');
            document.getElementById('content').classList.toggle('shift');
        }

        // ========== SUBMENU TOGGLE ==========
        function toggleSubmenu(event, submenuId) {
            event.preventDefault();
            const parent = event.currentTarget.parentElement;
            const submenu = document.getElementById(submenuId);
            parent.classList.toggle('open');
            submenu.classList.toggle('show');
        }

        // ========== CLOCK ==========
        function updateClock() {
            const now = new Date();
            const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            document.getElementById('liveClock').innerText = now.toLocaleString('id-ID', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // ========== DARK/LIGHT MODE TOGGLE ==========
        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;
        const savedTheme = localStorage.getItem('theme') || 'light';
        html.setAttribute('data-bs-theme', savedTheme);
        updateThemeIcon(savedTheme);

        themeToggle.addEventListener('click', () => {
            const current = html.getAttribute('data-bs-theme');
            const next = current === 'light' ? 'dark' : 'light';
            html.setAttribute('data-bs-theme', next);
            localStorage.setItem('theme', next);
            updateThemeIcon(next);
        });

        function updateThemeIcon(theme) {
            const icon = themeToggle.querySelector('i');
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                themeToggle.title = 'Mode Terang';
            } else {
                icon.className = 'fas fa-moon';
                themeToggle.title = 'Mode Gelap';
            }
        }

        // ========== CHART LEVEL ==========
        new Chart(document.getElementById('levelChart'), {
            type: 'doughnut',
            data: {
                labels: ['VVIP', 'Super Admin', 'Admin', 'Anggota'],
                datasets: [{
                    data: [<?= $total_0 ?>, <?= $total_1 ?>, <?= $total_2 ?>, <?= $total_3 ?>],
                    backgroundColor: ['#facc15', '#3b82f6', '#10b981', '#6b7280'],
                    borderColor: 'rgba(255,255,255,0.3)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // ========== REAL-TIME SEARCH ==========
        document.getElementById('searchUser').addEventListener('keyup', function() {
            const filter = this.value.toUpperCase();
            const rows = document.querySelectorAll('#userTable tbody tr');
            rows.forEach(row => {
                const nim = row.cells[0].textContent;
                const nama = row.cells[1].textContent;
                row.style.display = (nim.toUpperCase().indexOf(filter) > -1 || nama.toUpperCase().indexOf(filter) > -1) ? '' : 'none';
            });
        });

        // ========== KONFIRMASI HAPUS ==========
        document.querySelectorAll('.hapus-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (confirm(`Yakin hapus user dengan NIM ${this.dataset.nim}?`)) {
                    alert('Fitur hapus masih dalam pengembangan.');
                }
            });
        });

        // ========== EXPORT ==========
        function exportTable() {
            alert('Fitur ekspor akan segera tersedia.');
        }

        // ========== KEAMANAN EKSTRA ==========
        document.addEventListener('contextmenu', event => event.preventDefault());

        // ========== Responsive Sidebar Auto Close (opsional) ==========
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                document.getElementById('sidebar').classList.remove('closed');
                document.getElementById('content').classList.remove('shift');
            }
        });
    </script>
</body>
</html>