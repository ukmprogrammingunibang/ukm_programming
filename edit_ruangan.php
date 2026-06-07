<?php
// =====================================================
// edit_ruangan.php - UKM Pemrograman UNICODE
// Fitur super cerdas: integrasi jadwal, absensi,
// rekomendasi otomatis, riwayat, ringkasan lengkap,
// kapasitas ruangan (auto‑fill, validasi, saran)
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// ------------------ Setup Tabel Tambahan ------------------
$conn->query("CREATE TABLE IF NOT EXISTS log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    aksi ENUM('tambah','edit','delete','hapus_permanen') NOT NULL,
    kode_ruangan VARCHAR(10) NOT NULL,
    detail TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$conn->query("CREATE TABLE IF NOT EXISTS absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_jadwal INT NOT NULL,
    user_id INT NOT NULL,
    waktu_absen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    kehadiran ENUM('Hadir','Izin','Sakit','Alpha') DEFAULT 'Hadir',
    FOREIGN KEY (id_jadwal) REFERENCES jadwal_kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB");

// Pastikan kolom kapasitas ada
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kapasitas INT DEFAULT 30");

// ------------------ Ambil ID Ruangan ------------------
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("ID ruangan tidak valid.");

$row = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id")->fetch_assoc();
if (!$row) die("Ruangan tidak ditemukan.");

$kode_ruangan = $row['kode_ruangan'];

// ==================== AJAX: Saran Kapasitas ====================
if (isset($_GET['action']) && $_GET['action'] == 'get_kapasitas_saran') {
    $keyword = $_GET['keyword'] ?? '';
    $saran = ['avg' => 30, 'count' => 0];
    if (!empty($keyword)) {
        $escaped = $conn->real_escape_string($keyword);
        $res = $conn->query("SELECT AVG(kapasitas) as avg_kap, COUNT(*) as cnt FROM cek_ruangan WHERE nama_ruangan LIKE '%$escaped%'");
        $r = $res->fetch_assoc();
        if ($r['cnt'] > 0) {
            $saran = ['avg' => round($r['avg_kap']), 'count' => $r['cnt']];
        }
    }
    header('Content-Type: application/json');
    echo json_encode($saran);
    exit;
}

$message = '';
$messageType = '';

// ------------------ Proses Update Form ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_edit'])) {
    $nama_ruangan = $_POST['nama_ruangan'];
    $lantai = (int)$_POST['lantai'];
    $tempat = $_POST['tempat'];
    $penanggung_jawab = $_POST['penanggung_jawab'];
    $hari = isset($_POST['hari']) ? implode(', ', $_POST['hari']) : '';
    $waktu_buka = $_POST['waktu_buka'] . ':00';
    $waktu_tutup = $_POST['waktu_tutup'] . ':00';
    $rutin = $_POST['rutin'];
    $status_input = $_POST['status'];
    $kondisi = $_POST['kondisi'];
    $kapasitas = (int)($_POST['kapasitas'] ?? 30);   // <-- KAPASITAS

    if (empty($nama_ruangan) || empty($hari) || empty($rutin)) {
        $message = "Nama ruangan, hari, dan rutin harus diisi.";
        $messageType = 'danger';
    } elseif ($kapasitas < 1 || $kapasitas > 1000) {
        $message = "Kapasitas harus antara 1-1000.";
        $messageType = 'danger';
    } else {
        $allowedManualStatus = ['Tersedia', 'Dipesan', 'Dibatalkan'];
        if (!in_array($status_input, $allowedManualStatus)) {
            $message = "Status hanya boleh Tersedia, Dipesan, atau Dibatalkan.";
            $messageType = 'danger';
        } else {
            // Cek jadwal jika ingin Dipesan
            if ($status_input == 'Dipesan') {
                $today = date('Y-m-d');
                $check = $conn->query("SELECT * FROM jadwal_kegiatan 
                    WHERE kode_ruangan = '$kode_ruangan' 
                    AND status_kegiatan IN ('Akan Datang','Berlangsung')
                    AND tanggal_mulai <= '$today' AND tanggal_selesai >= '$today'");
                if ($check->num_rows == 0) {
                    $message = "Tidak bisa ubah ke Dipesan karena tidak ada jadwal kegiatan aktif.";
                    $messageType = 'danger';
                }
            }
        }

        // Status final berdasarkan kondisi
        if (in_array($kondisi, ['Perbaikan','Renovasi','Sterilisasi','Pemeliharaan'])) {
            $status_final = 'Ditutup Operasional';
        } else {
            $status_final = $status_input;
        }

        if (empty($message)) {
            // Upload file
            $file_surat = $row['file_surat'];
            if (!empty($_FILES['file_surat']['name'])) {
                $targetDir = "uploads/surat_izin/";
                if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
                $fileName = time() . '_' . basename($_FILES['file_surat']['name']);
                $targetFile = $targetDir . $fileName;
                if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $targetFile)) {
                    if ($row['file_surat'] && file_exists($row['file_surat']) && $row['file_surat'] != $targetFile) {
                        unlink($row['file_surat']);
                    }
                    $file_surat = $targetFile;
                }
            }

            $stmt = $conn->prepare("UPDATE cek_ruangan SET 
                nama_ruangan=?, lantai=?, tempat=?, penanggung_jawab=?, 
                file_surat=?, hari=?, waktu_buka=?, waktu_tutup=?, 
                rutin=?, status=?, kondisi=?, kapasitas=?, updated_at = NOW() WHERE id=?");
            $stmt->bind_param("sisssssssssii", 
                $nama_ruangan, $lantai, $tempat, $penanggung_jawab,
                $file_surat, $hari, $waktu_buka, $waktu_tutup,
                $rutin, $status_final, $kondisi, $kapasitas, $id);
                
            $stmt->execute();
            $stmt->close();

            // Log aktivitas
            $detail = json_encode([
                'old_status' => $row['status'],
                'new_status' => $status_final,
                'old_kondisi' => $row['kondisi'],
                'new_kondisi' => $kondisi,
                'old_kapasitas' => $row['kapasitas'],
                'new_kapasitas' => $kapasitas,
                'editor_id' => $user_id
            ]);
            $conn->query("INSERT INTO log_aktivitas (user_id, aksi, kode_ruangan, detail) 
                          VALUES ($user_id, 'edit', '$kode_ruangan', '$detail')");

            // SET FLASH MESSAGE & REDIRECT
            $_SESSION['flash_message'] = "✅ Data ruangan $kode_ruangan berhasil diperbarui.";
            header('Location: cek_ruangan.php');
            exit;
        }
    }
}

// ------------------ Ambil Data Pendukung ------------------
// (Jadwal, Riwayat, Absensi, Rekomendasi...)
$jadwalList = $conn->query("SELECT * FROM jadwal_kegiatan 
    WHERE kode_ruangan = '$kode_ruangan' 
    AND status_kegiatan IN ('Akan Datang','Berlangsung') 
    ORDER BY tanggal_mulai ASC LIMIT 10");

$riwayat = $conn->query("SELECT * FROM log_aktivitas 
    WHERE kode_ruangan = '$kode_ruangan' AND aksi = 'edit' 
    ORDER BY created_at DESC LIMIT 10");

$absensiHadir = 0;
$absensiTotal = 0;
$jadwalAktif = $conn->query("SELECT id FROM jadwal_kegiatan 
    WHERE kode_ruangan = '$kode_ruangan' AND status_kegiatan = 'Berlangsung' LIMIT 1")->fetch_assoc();
if ($jadwalAktif) {
    $idJadwal = $jadwalAktif['id'];
    $absensiHadir = $conn->query("SELECT COUNT(*) AS jml FROM absensi WHERE id_jadwal = $idJadwal AND kehadiran = 'Hadir'")->fetch_assoc()['jml'];
    $absensiTotal = $conn->query("SELECT COUNT(*) AS jml FROM absensi WHERE id_jadwal = $idJadwal")->fetch_assoc()['jml'];
}

$rekomendasi = '';
if ($row['kondisi'] == 'Bersih' || $row['kondisi'] == 'Siap Digunakan') {
    if ($row['status'] != 'Tersedia' && !in_array($row['status'], ['Dipesan','Sedang Digunakan'])) {
        $rekomendasi = '💡 Disarankan mengubah status menjadi <strong>Tersedia</strong> karena ruangan siap digunakan.';
    }
} elseif (in_array($row['kondisi'], ['Perbaikan','Renovasi','Sterilisasi'])) {
    $rekomendasi = '⚠️ Ruangan dalam perbaikan, status otomatis <strong>Ditutup Operasional</strong>.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Ruangan - UKM Pemrograman UNICODE</title>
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
            border-radius: 20px; padding: 25px; box-shadow: var(--glow);
            margin-bottom: 20px;
        }
        .form-control, .form-select {
            background: var(--surface); border: 1px solid var(--border);
            color: var(--text); border-radius: 12px; padding: 12px 15px;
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
        .status-badge { padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.8rem; }
        .kapasitas-info { font-size: 0.9rem; margin-top: 0.5rem; }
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
                <li class="nav-item"><a class="nav-link" href="tambah_ruangan.php"><i class="fas fa-plus-circle"></i> Tambah</a></li>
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
    <h2 class="mb-4 fw-bold"><i class="fas fa-edit" style="color: var(--accent);"></i> Edit Ruangan</h2>

    <?php if (!empty($message)): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($rekomendasi)): ?>
    <div class="alert alert-info"><?= $rekomendasi ?></div>
    <?php endif; ?>

    <!-- Ringkasan Cerdas -->
    <div class="card-custom">
        <h5><i class="fas fa-info-circle"></i> Ringkasan Ruangan</h5>
        <div class="row">
            <div class="col-md-4">
                <p><strong>Kode:</strong> <?= $row['kode_ruangan'] ?></p>
                <p><strong>Status Saat Ini:</strong> 
                    <span class="status-badge" style="background: rgba(0,212,255,0.1); color: var(--accent);"><?= $row['status'] ?></span>
                </p>
                <p><strong>Kapasitas Saat Ini:</strong> <?= (int)$row['kapasitas'] ?> orang</p>
            </div>
            <div class="col-md-4">
                <p><strong>Kondisi:</strong> <?= $row['kondisi'] ?></p>
                <p><strong>Jadwal Aktif:</strong> <?= $jadwalList->num_rows ?> kegiatan</p>
            </div>
            <div class="col-md-4">
                <?php if ($jadwalAktif): ?>
                <p><strong>Absensi Saat Ini:</strong> <?= $absensiHadir ?>/<?= $absensiTotal ?> hadir</p>
                <?php else: ?>
                <p><strong>Absensi:</strong> Tidak ada kegiatan berlangsung</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Form Edit -->
    <div class="card-custom">
        <form method="POST" enctype="multipart/form-data" id="formEdit">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Nama Ruangan *</label>
                    <input type="text" name="nama_ruangan" id="nama_ruangan" class="form-control" value="<?= htmlspecialchars($row['nama_ruangan']) ?>" required oninput="capitalizeWords(this); updateKapasitasKeyword()">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lantai *</label>
                    <input type="number" name="lantai" class="form-control" value="<?= $row['lantai'] ?>" required min="1">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tempat *</label>
                    <input type="text" name="tempat" class="form-control" value="<?= htmlspecialchars($row['tempat']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Penanggung Jawab *</label>
                    <input type="text" name="penanggung_jawab" class="form-control" value="<?= htmlspecialchars($row['penanggung_jawab']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Upload Surat Izin (biarkan jika tidak diganti)</label>
                    <input type="file" name="file_surat" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <?php if (!empty($row['file_surat'])): ?>
                    <small class="text-muted">File saat ini: <a href="<?= $row['file_surat'] ?>" target="_blank">Lihat</a></small>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label">Hari Penggunaan *</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php
                        $days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                        $selectedDays = explode(', ', $row['hari']);
                        foreach ($days as $day): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="hari[]" value="<?= $day ?>"
                                <?= in_array($day, $selectedDays) ? 'checked' : '' ?>>
                            <label class="form-check-label"><?= $day ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam Buka *</label>
                    <input type="time" name="waktu_buka" class="form-control" value="<?= substr($row['waktu_buka'], 0, 5) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam Tutup *</label>
                    <input type="time" name="waktu_tutup" class="form-control" value="<?= substr($row['waktu_tutup'], 0, 5) ?>" required>
                </div>
                <!-- Kapasitas Ruangan (dengan 3 fitur) -->
                <div class="col-md-4">
                    <label class="form-label">Kapasitas (Orang) *</label>
                    <input type="number" name="kapasitas" id="kapasitas" class="form-control" min="1" max="1000" value="<?= (int)$row['kapasitas'] ?>" required oninput="validateKapasitas()">
                    <div id="kapasitasInfo" class="kapasitas-info"></div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Rutin *</label>
                    <select name="rutin" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <?php
                        $rutinOpt = ['Setiap hari','Tiap minggu','Tiap bulan','Tiap tahun'];
                        foreach ($rutinOpt as $opt) {
                            $sel = ($row['rutin'] == $opt) ? 'selected' : '';
                            echo "<option value=\"$opt\" $sel>$opt</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status Ruangan</label>
                    <select name="status" class="form-select">
                        <?php
                        $allowedStatus = ['Tersedia', 'Dipesan', 'Dibatalkan'];
                        foreach ($allowedStatus as $st) {
                            $sel = ($row['status'] == $st) ? 'selected' : '';
                            echo "<option value=\"$st\" $sel>$st</option>";
                        }
                        if (!in_array($row['status'], $allowedStatus)) {
                            echo "<option value=\"{$row['status']}\" selected disabled>{$row['status']} (otomatis)</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kondisi Ruangan</label>
                    <select name="kondisi" class="form-select">
                        <?php
                        $kondisiList = ['Normal','Pemeliharaan','Perbaikan','Renovasi','Bersih','Kotor','Sedang Dibersihkan','Sterilisasi','Siap Digunakan'];
                        foreach ($kondisiList as $kon) {
                            $sel = ($row['kondisi'] == $kon) ? 'selected' : '';
                            echo "<option value=\"$kon\" $sel>$kon</option>";
                        }
                        if (in_array($row['kondisi'], ['Sebelum Pakai', 'Setelah Pakai'])) {
                            echo "<option value=\"{$row['kondisi']}\" selected disabled>{$row['kondisi']} (otomatis)</option>";
                        }
                        ?>
                    </select>
                    <small class="text-muted">Kondisi "Sebelum/Sesudah Pakai" diatur otomatis oleh sistem.</small>
                </div>
            </div>
            <div class="d-flex justify-content-between mt-5">
                <a href="cek_ruangan.php" class="btn btn-outline-neon"><i class="fas fa-arrow-left"></i> Kembali</a>
                <button type="submit" name="submit_edit" class="btn btn-neon"><i class="fas fa-save"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <!-- Jadwal Kegiatan -->
    <div class="card-custom">
        <h5><i class="fas fa-calendar-alt"></i> Jadwal Kegiatan Mendatang</h5>
        <?php if ($jadwalList->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-sm table-dark table-striped">
                <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr></thead>
                <tbody>
                <?php while($j = $jadwalList->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($j['nama_kegiatan']) ?></td>
                        <td><?= $j['tanggal_mulai'] ?> s/d <?= $j['tanggal_selesai'] ?></td>
                        <td><?= substr($j['waktu_mulai'],0,5) ?> - <?= substr($j['waktu_selesai'],0,5) ?></td>
                        <td><?= $j['status_kegiatan'] ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted">Belum ada jadwal kegiatan untuk ruangan ini.</p>
        <?php endif; ?>
    </div>

    <!-- Riwayat Perubahan -->
    <div class="card-custom">
        <h5><i class="fas fa-history"></i> Riwayat Perubahan</h5>
        <?php if ($riwayat->num_rows > 0): ?>
        <ul class="list-group list-group-flush">
            <?php while($log = $riwayat->fetch_assoc()): 
                $detail = json_decode($log['detail'], true);
            ?>
            <li class="list-group-item bg-transparent text-light">
                <strong><?= $log['created_at'] ?></strong> oleh User ID <?= $log['user_id'] ?><br>
                <?php if($detail): ?>
                    Status: <?= $detail['old_status'] ?> → <?= $detail['new_status'] ?>,
                    Kondisi: <?= $detail['old_kondisi'] ?> → <?= $detail['new_kondisi'] ?>,
                    Kapasitas: <?= $detail['old_kapasitas'] ?? '-' ?> → <?= $detail['new_kapasitas'] ?? '-' ?>
                <?php endif; ?>
            </li>
            <?php endwhile; ?>
        </ul>
        <?php else: ?>
        <p class="text-muted">Belum ada riwayat perubahan.</p>
        <?php endif; ?>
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

// ==================== KAPASITAS: 3 FITUR ====================
const namaInput = document.getElementById('nama_ruangan');
const kapasitasField = document.getElementById('kapasitas');

// Fitur 1: Auto-fill kapasitas berdasarkan kata kunci nama ruangan
function updateKapasitasKeyword() {
    const nama = namaInput.value.toLowerCase();
    let suggested = 30;
    if (nama.includes('lab') || nama.includes('laboratorium')) suggested = 30;
    else if (nama.includes('aula') || nama.includes('auditorium')) suggested = 120;
    else if (nama.includes('seminar') || nama.includes('ruang seminar')) suggested = 50;
    else if (nama.includes('kelas') || nama.includes('ruang kelas')) suggested = 40;
    else if (nama.includes('studio')) suggested = 20;
    else if (nama.includes('workshop')) suggested = 25;
    if (kapasitasField.dataset.manual !== 'true') {
        kapasitasField.value = suggested;
        validateKapasitas();
    }
}
// Tandai jika user mengubah kapasitas secara manual
kapasitasField.addEventListener('input', function() {
    this.dataset.manual = 'true';
    validateKapasitas();
});

// Fitur 2: Validasi realtime
function validateKapasitas() {
    const val = parseInt(kapasitasField.value);
    const info = document.getElementById('kapasitasInfo');
    if (isNaN(val) || val < 1) {
        info.innerHTML = '<span class="invalid"><i class="fas fa-times-circle"></i> Kapasitas minimal 1</span>';
    } else if (val > 1000) {
        info.innerHTML = '<span class="invalid"><i class="fas fa-times-circle"></i> Maksimal 1000</span>';
    } else {
        info.innerHTML = '<span class="valid"><i class="fas fa-check-circle"></i> Valid</span>';
        fetchKapasitasSaran(namaInput.value); // Fitur 3
    }
}

// Fitur 3: Saran rata-rata kapasitas dari database (AJAX)
async function fetchKapasitasSaran(keyword) {
    if (!keyword || keyword.trim().length < 3) return;
    try {
        const res = await fetch('edit_ruangan.php?id=<?= $id ?>&action=get_kapasitas_saran&keyword=' + encodeURIComponent(keyword));
        const data = await res.json();
        const info = document.getElementById('kapasitasInfo');
        if (data.count > 0) {
            info.innerHTML += `<br><small class="text-muted">Rata-rata ruangan sejenis: <strong>${data.avg} orang</strong> (dari ${data.count} ruangan)</small>`;
        }
    } catch (e) {
        console.error('Gagal fetch saran', e);
    }
}

// Inisialisasi saat load
window.addEventListener('load', () => {
    // Jika kapasitas sudah diisi, set manual true agar tidak ditimpa auto-fill
    if (kapasitasField.value != 30) kapasitasField.dataset.manual = 'true';
    validateKapasitas();
});

// Kapitalisasi
function capitalizeWords(input) {
    input.value = input.value.replace(/\b\w/g, char => char.toUpperCase());
}
</script>
</body>
</html>