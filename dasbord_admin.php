<?php
session_start();
require_once 'koneksi.php';

// ========== VALIDASI AKSES ==========
if (!isset($_SESSION['user_id'], $_GET['token']) || $_GET['token'] !== $_SESSION['dashboard_token']) {
    session_destroy();
    header('Location: login.php?error=token_invalid');
    exit();
}

if ((int)$_SESSION['tingkat'] !== 2) {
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

$total_anggota = $conn->query("SELECT COUNT(*) as total FROM akun WHERE tingkat_status = 3")->fetch_assoc()['total'];
$total_pengurus = $conn->query("SELECT COUNT(*) as total FROM akun WHERE status_jabatan = 'pengurus'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | <?= $nama ?> - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; margin: 0; }
        .sidebar {
            height: 100vh; width: 260px; position: fixed;
            background: linear-gradient(180deg, #1e293b 0%, #334155 100%);
            color: white; padding-top: 20px; transition: 0.3s; left: 0; box-shadow: 2px 0 10px rgba(0,0,0,0.2);
        }
        .sidebar.closed { left: -260px; }
        .sidebar a { color: #cbd5e1; padding: 12px 20px; display: block; text-decoration: none; border-left: 3px solid transparent; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: #38bdf8; border-left-color: #38bdf8; }
        .content { margin-left: 260px; padding: 20px; transition: 0.3s; }
        .content.shift { margin-left: 0; }
        .topbar {
            background: white; padding: 15px 20px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-radius: 12px; margin-bottom: 20px;
        }
        .card-stat {
            background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        .card-stat:hover { transform: translateY(-4px); }
        .footer { text-align: center; padding: 15px; color: #6c757d; margin-top: 30px; }
        .toggle-btn { font-size: 24px; cursor: pointer; }
        .badge-admin { background: #38bdf8; color: #0f172a; }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="<?= $user['foto_profil'] ?: 'https://via.placeholder.com/80' ?>" class="rounded-circle border border-info" width="80" height="80" alt="Foto">
            <h5 class="mt-2"><?= $nama ?></h5>
            <span class="badge badge-admin">Admin</span>
        </div>
        <a href="#" class="active">📊 Dashboard</a>
        <a href="#">👥 Manajemen Anggota</a>
        <a href="#">💰 Keuangan</a>
        <a href="#">📅 Agenda</a>
        <a href="#">📋 Laporan</a>
        <a href="logout.php">🚪 Logout</a>
    </div>

    <div class="content" id="content">
        <div class="topbar">
            <span class="toggle-btn" onclick="toggleSidebar()">☰</span>
            <span>Admin Panel | <?= $nama ?></span>
            <span id="liveClock"></span>
        </div>

        <div class="row mb-4">
            <div class="col-md-3"><div class="card-stat text-center"><h6>👥 Anggota</h6><h2><?= $total_anggota ?></h2></div></div>
            <div class="col-md-3"><div class="card-stat text-center"><h6>🧑‍💼 Pengurus</h6><h2><?= $total_pengurus ?></h2></div></div>
            <div class="col-md-3"><div class="card-stat text-center"><h6>📌 Proyek Aktif</h6><h2>3</h2></div></div>
            <div class="col-md-3"><div class="card-stat text-center"><h6>💰 Dana Tersedia</h6><h2>Rp 2.5M</h2></div></div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card-stat">
                    <h5>Daftar Anggota Terkini</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light"><tr><th>NIM</th><th>Nama</th><th>Jurusan</th><th>Semester</th></tr></thead>
                            <tbody>
                                <?php
                                $anggota = $conn->query("SELECT nim, nama, jurusan, semester FROM akun WHERE tingkat_status = 3 ORDER BY id DESC LIMIT 8");
                                while($a = $anggota->fetch_assoc()):
                                ?>
                                <tr><td><?= $a['nim'] ?></td><td><?= htmlspecialchars($a['nama']) ?></td><td><?= $a['jurusan'] ?></td><td><?= $a['semester'] ?></td></tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-stat mb-4">
                    <h5>Statistik Kehadiran</h5>
                    <canvas id="attendanceChart" height="200"></canvas>
                </div>
                <div class="card-stat">
                    <h5>Informasi Pribadi</h5>
                    <ul class="list-unstyled">
                        <li><strong>NIM:</strong> <?= $nim ?></li>
                        <li><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></li>
                        <li><strong>Telepon:</strong> <?= htmlspecialchars($user['telepon']) ?></li>
                        <li><strong>Jurusan:</strong> <?= htmlspecialchars($user['jurusan']) ?></li>
                        <li><strong>Semester:</strong> <?= $user['semester'] ?></li>
                        <li><strong>Jabatan:</strong> <?= htmlspecialchars($user['nama_jabatan'] ?: 'Admin') ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="footer">&copy; 2025 UKM Pemograman Unibang - Admin Dashboard</div>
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

        new Chart(document.getElementById('attendanceChart'), {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Izin', 'Alpa'],
                datasets: [{ data: [75, 15, 10], backgroundColor: ['#10b981', '#f59e0b', '#ef4444'] }]
            }
        });
    </script>
</body>
</html>