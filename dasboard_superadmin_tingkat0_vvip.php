<?php
session_start();
require_once 'koneksi.php';

// ========== VALIDASI AKSES ==========
if (!isset($_SESSION['user_id'], $_GET['token']) || $_GET['token'] !== $_SESSION['dashboard_token']) {
    session_destroy();
    header('Location: login.php?error=token_invalid');
    exit();
}

if ((int)$_SESSION['tingkat'] !== 0) {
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

// Data statistik (dummy & dari database)
$total_all = $conn->query("SELECT COUNT(*) as total FROM akun")->fetch_assoc()['total'];
$total_pengurus = $conn->query("SELECT COUNT(*) as total FROM akun WHERE status_jabatan='pengurus'")->fetch_assoc()['total'];
$total_anggota = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=3")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>VVIP Dashboard | <?= $nama ?> - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: radial-gradient(circle at 10% 20%, #1a1a2e, #16213e);
            color: white; margin: 0;
        }
        .sidebar {
            height: 100vh; width: 280px; position: fixed;
            background: rgba(0,0,0,0.6); backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255,215,0,0.5); color: white;
            padding-top: 20px; transition: 0.3s; left: 0; box-shadow: 0 0 30px rgba(255,215,0,0.2);
        }
        .sidebar.closed { left: -280px; }
        .sidebar a { color: #cbd5e1; padding: 12px 20px; display: block; text-decoration: none; margin: 0 10px; border-radius: 8px; }
        .sidebar a:hover { background: rgba(255,215,0,0.15); color: #ffd700; }
        .content { margin-left: 280px; padding: 20px; transition: 0.3s; }
        .content.shift { margin-left: 0; }
        .topbar {
            background: rgba(255,255,255,0.1); backdrop-filter: blur(15px);
            padding: 15px 20px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.5); border-radius: 20px; margin-bottom: 25px;
            border: 1px solid rgba(255,215,0,0.2);
        }
        .card-vvip {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(20px);
            border-radius: 24px; padding: 25px; box-shadow: 0 10px 40px rgba(0,0,0,0.4);
            border: 1px solid rgba(255,215,0,0.4); transition: transform 0.3s;
        }
        .card-vvip:hover { transform: translateY(-7px); box-shadow: 0 15px 50px rgba(255,215,0,0.3); }
        .footer { text-align: center; padding: 15px; color: #aaa; margin-top: 30px; }
        .toggle-btn { font-size: 24px; cursor: pointer; }
        .badge-vvip { background: linear-gradient(45deg, #ffd700, #ffb300); color: #000; font-weight: bold; }
        .gold-text { color: #ffd700; }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="<?= $user['foto_profil'] ?: 'https://via.placeholder.com/80' ?>" class="rounded-circle border border-warning" width="80" height="80" alt="Foto">
            <h5 class="mt-2"><?= $nama ?></h5>
            <span class="badge badge-vvip">VVIP</span>
        </div>
        <a href="#" class="active">🏛️ Executive Dashboard</a>
        <a href="#">👑 Manajemen Pengurus</a>
        <a href="#">📜 Log Rahasia</a>
        <a href="#">⚙️ Pengaturan Sistem</a>
        <a href="#">🛡️ Keamanan</a>
        <a href="#">🔐 Akses Spesial</a>
        <a href="logout.php">🚪 Logout</a>
    </div>

    <div class="content" id="content">
        <div class="topbar">
            <span class="toggle-btn" onclick="toggleSidebar()">☰</span>
            <span class="gold-text" style="font-size:1.2rem;">✨ Executive VVIP Panel</span>
            <span id="liveClock"></span>
        </div>

        <!-- Ringkasan Utama -->
        <div class="row mb-5">
            <div class="col-md-3"><div class="card-vvip text-center"><h6>Total Anggota</h6><h2 class="gold-text"><?= $total_all ?></h2></div></div>
            <div class="col-md-3"><div class="card-vvip text-center"><h6>Pengurus</h6><h2 class="gold-text"><?= $total_pengurus ?></h2></div></div>
            <div class="col-md-3"><div class="card-vvip text-center"><h6>Proyek Aktif</h6><h2 class="gold-text">5</h2></div></div>
            <div class="col-md-3"><div class="card-vvip text-center"><h6>Dana Organisasi</h6><h2 class="gold-text">Rp 12M</h2></div></div>
        </div>

        <div class="row">
            <!-- Grafik & Log -->
            <div class="col-lg-7">
                <div class="card-vvip mb-4">
                    <h5>Distribusi Pengguna</h5>
                    <canvas id="userChart" height="100"></canvas>
                </div>
                <div class="card-vvip">
                    <h5>Log Aktivitas Sistem</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item bg-transparent text-white">🔐 Login VVIP - <?= date('d/m/Y H:i') ?></li>
                        <li class="list-group-item bg-transparent text-white">➕ User baru ditambahkan oleh Super Admin</li>
                        <li class="list-group-item bg-transparent text-white">📊 Laporan keuangan diunduh</li>
                        <li class="list-group-item bg-transparent text-white">🛡️ Percobaan akses ilegal diblokir</li>
                        <li class="list-group-item bg-transparent text-white">⚙️ Perubahan konfigurasi sistem</li>
                    </ul>
                </div>
            </div>

            <!-- Info Pribadi & Kontrol -->
            <div class="col-lg-5">
                <div class="card-vvip mb-4">
                    <h5>Informasi Pribadi</h5>
                    <ul class="list-unstyled">
                        <li><strong>NIM:</strong> <?= $nim ?></li>
                        <li><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></li>
                        <li><strong>Telepon:</strong> <?= htmlspecialchars($user['telepon']) ?></li>
                        <li><strong>Jabatan:</strong> <?= htmlspecialchars($user['nama_jabatan']) ?></li>
                    </ul>
                </div>
                <div class="card-vvip mb-4">
                    <h5>Kontrol Cepat</h5>
                    <button class="btn btn-outline-warning w-100 mb-2">➕ Tambah Owner Baru</button>
                    <button class="btn btn-outline-light w-100 mb-2">🔄 Reset Semua Sesi</button>
                    <button class="btn btn-outline-danger w-100">🚨 Mode Darurat</button>
                </div>
                <div class="card-vvip">
                    <h5>Keamanan Sistem</h5>
                    <p>🛡️ Firewall: <span class="badge bg-success">Aktif</span></p>
                    <p>🔒 Enkripsi: <span class="badge bg-success">AES-256</span></p>
                    <p>📅 Backup Terakhir: <?= date('d/m/Y') ?></p>
                </div>
            </div>
        </div>

        <div class="footer">&copy; 2025 UKM Pemograman Unibang - VVIP Executive Dashboard</div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('closed');
            document.getElementById('content').classList.toggle('shift');
        }
        function updateClock() {
            const now = new Date();
            document.getElementById('liveClock').innerText = now.toLocaleString('id-ID', {
                weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
        }
        setInterval(updateClock, 1000); updateClock();

        new Chart(document.getElementById('userChart'), {
            type: 'bar',
            data: {
                labels: ['VVIP', 'Super Admin', 'Admin', 'Anggota'],
                datasets: [{
                    label: 'Jumlah',
                    data: [
                        <?= $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=0")->fetch_assoc()['total'] ?>,
                        <?= $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=1")->fetch_assoc()['total'] ?>,
                        <?= $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status=2")->fetch_assoc()['total'] ?>,
                        <?= $total_anggota ?>
                    ],
                    backgroundColor: ['#ffd700', '#3b82f6', '#10b981', '#6b7280']
                }]
            }
        });
    </script>
</body>
</html>