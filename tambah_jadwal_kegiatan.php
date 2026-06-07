<?php
// =====================================================
// tambah_jadwal_kegiatan.php - UKM Pemrograman UNICODE
// Versi Final - Durasi otomatis dari jam (tanpa tanggal)
// =====================================================
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
// Tambahkan kolom kapasitas jika belum ada
$conn->query("ALTER TABLE cek_ruangan ADD COLUMN IF NOT EXISTS kapasitas INT DEFAULT 30");
// ------------------ Setup Tabel & Kolom ------------------
$conn->query("CREATE TABLE IF NOT EXISTS jadwal_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_jadwal VARCHAR(10) NOT NULL,
    kode_ruangan VARCHAR(10) NOT NULL,
    nama_kegiatan VARCHAR(150) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    waktu_mulai TIME NOT NULL,
    waktu_selesai TIME NOT NULL,
    status_kegiatan ENUM('Akan Datang','Berlangsung','Selesai','Dibatalkan') DEFAULT 'Akan Datang',
    dosen_pembimbing VARCHAR(100) NULL,
    peminjam VARCHAR(100) NULL,
    alasan TEXT NULL,
    link_meeting VARCHAR(255) NULL,
    batas_anggota INT NULL,
    durasi INT NULL,
    notifikasi_menit_sebelum INT NULL,
    waktu_cadangan_menit INT NULL,
    file_upload VARCHAR(255) NULL,
    prioritas ENUM('Tinggi','Sedang','Rendah') DEFAULT 'Sedang',
    eisenhower ENUM('Penting & Mendesak','Penting & Tidak Mendesak','Tidak Penting & Mendesak','Tidak Penting & Tidak Mendesak') DEFAULT 'Penting & Tidak Mendesak',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$conn->query("ALTER TABLE jadwal_kegiatan ADD COLUMN IF NOT EXISTS prioritas ENUM('Tinggi','Sedang','Rendah') DEFAULT 'Sedang'");
$conn->query("ALTER TABLE jadwal_kegiatan ADD COLUMN IF NOT EXISTS eisenhower ENUM('Penting & Mendesak','Penting & Tidak Mendesak','Tidak Penting & Mendesak','Tidak Penting & Tidak Mendesak') DEFAULT 'Penting & Tidak Mendesak'");

$ruanganList = $conn->query("SELECT *, COALESCE(kapasitas, 30) AS kapasitas FROM cek_ruangan ORDER BY kode_ruangan ASC");
$lastKodeRuangan = $_SESSION['last_ruangan'] ?? '';

// ------------------ Handle AJAX ------------------
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'get_ruangan_detail') {
        $kode = $_GET['kode'] ?? '';
        $row = $conn->query("SELECT * FROM cek_ruangan WHERE kode_ruangan = '$kode'")->fetch_assoc();
        if ($row) {
            echo json_encode([
                'nama' => $row['nama_ruangan'], 'lantai' => $row['lantai'], 'tempat' => $row['tempat'],
                'status' => $row['status'], 'kondisi' => $row['kondisi'], 'hari' => $row['hari'],
                'pj' => $row['penanggung_jawab'], 'file_surat' => $row['file_surat'],
                'waktu_buka' => substr($row['waktu_buka'], 0, 5),
                'waktu_tutup' => substr($row['waktu_tutup'], 0, 5),
                'kapasitas' => $row['kapasitas'] ?? 30,
            ]);
        } else {
            echo json_encode(null);
        }
        exit;
    }
    if ($_GET['action'] == 'check_availability') {
        $kode = $_GET['kode'] ?? ''; $tglMulai = $_GET['tgl_mulai'] ?? ''; $tglSelesai = $_GET['tgl_selesai'] ?? '';
        $waktuMulai = $_GET['waktu_mulai'] ?? ''; $waktuSelesai = $_GET['waktu_selesai'] ?? '';
        if ($kode && $tglMulai && $tglSelesai && $waktuMulai && $waktuSelesai) {
            $conflict = $conn->query("SELECT * FROM jadwal_kegiatan 
                WHERE kode_ruangan = '$kode' AND status_kegiatan IN ('Akan Datang','Berlangsung')
                AND ((tanggal_mulai <= '$tglSelesai' AND tanggal_selesai >= '$tglMulai')
                    OR (tanggal_mulai BETWEEN '$tglMulai' AND '$tglSelesai')
                    OR (tanggal_selesai BETWEEN '$tglMulai' AND '$tglSelesai'))
                AND (waktu_mulai < '$waktuSelesai' AND waktu_selesai > '$waktuMulai') LIMIT 1");
            echo json_encode(['conflict' => $conflict->num_rows > 0]);
        } else {
            echo json_encode(['conflict' => false]);
        }
        exit;
    }
}

// ------------------ PROSES SUBMIT ------------------
$message = ''; $messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_jadwal'])) {
    $nama_kegiatan = $_POST['nama_kegiatan'] ?? '';
    $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
    $waktu_mulai = $_POST['waktu_mulai'] ?? '';
    $waktu_selesai = $_POST['waktu_selesai'] ?? '';
    $kode_ruangan = $_POST['kode_ruangan'] ?? '';
    $dosen_pembimbing = $_POST['dosen_pembimbing'] ?? '';
    $peminjam = $_POST['peminjam'] ?? '';
    $alasan = $_POST['alasan'] ?? '';
    $link_meeting = $_POST['link_meeting'] ?? '';
    $batas_anggota = (int)($_POST['batas_anggota'] ?? 0);
    $ruangan = $conn->query("SELECT * FROM cek_ruangan WHERE kode_ruangan = '$kode_ruangan'")->fetch_assoc();
$kapasitas = $ruangan['kapasitas'] ?? 30;
if ($batas_anggota > $kapasitas) {
    $message = "Batas anggota ($batas_anggota) melebihi kapasitas ruangan ($kapasitas).";
    $messageType = 'danger';
}
    $notifikasi_menit_sebelum = (int)($_POST['notifikasi_menit_sebelum'] ?? 0);
    $waktu_cadangan_menit = (int)($_POST['waktu_cadangan_menit'] ?? 0);
    $rutin = $_POST['rutin'] ?? '';
    $prioritas = $_POST['prioritas'] ?? 'Sedang';
    $eisenhower = $_POST['eisenhower'] ?? 'Penting & Tidak Mendesak';
    $hariDipilih = $_POST['hari'] ?? [];

    if (empty($nama_kegiatan) || empty($tanggal_mulai) || empty($tanggal_selesai) ||
        empty($waktu_mulai) || empty($waktu_selesai) || empty($kode_ruangan) || empty($rutin)) {
        $message = "Semua field wajib diisi.";
        $messageType = 'danger';
    } else {
        $todayDate = date('Y-m-d');
        $nowTime = date('H:i:s');
        $startDateTime = strtotime("$tanggal_mulai $waktu_mulai"); // untuk validasi mundur
        $endDateTime = strtotime("$tanggal_selesai $waktu_selesai");

        // Validasi mundur tanggal/waktu
        if ($tanggal_mulai < $todayDate) {
            $message = "Tanggal mulai tidak boleh kurang dari hari ini ($todayDate).";
            $messageType = 'danger';
        } elseif ($tanggal_mulai == $todayDate && $waktu_mulai < $nowTime) {
            $message = "Waktu mulai tidak boleh kurang dari waktu sekarang ($nowTime).";
            $messageType = 'danger';
        } elseif ($tanggal_selesai < $todayDate) {
            $message = "Tanggal selesai tidak boleh kurang dari hari ini ($todayDate).";
            $messageType = 'danger';
        } elseif ($tanggal_selesai < $tanggal_mulai) {
            $message = "Tanggal selesai tidak boleh kurang dari tanggal mulai.";
            $messageType = 'danger';
        } elseif ($tanggal_selesai == $tanggal_mulai && $waktu_selesai <= $waktu_mulai) {
            $message = "Waktu selesai harus lebih besar dari waktu mulai.";
            $messageType = 'danger';
        } else {
            // ------------------ HITUNG DURASI MURNI DARI JAM ------------------
            list($h1, $m1) = explode(':', $waktu_mulai);
            list($h2, $m2) = explode(':', $waktu_selesai);
            $h1 = (int)$h1; $m1 = (int)$m1;
            $h2 = (int)$h2; $m2 = (int)$m2;
            $durasi = ($h2 * 60 + $m2) - ($h1 * 60 + $m1);
            // Tambahan waktu cadangan (opsional)
            $totalDurasi = $durasi + $waktu_cadangan_menit;

            if ($durasi < 30) {
                $message = "Durasi minimal 30 menit."; $messageType = 'danger';
            } elseif ($durasi > 480) {
                $message = "Durasi maksimal 8 jam."; $messageType = 'danger';
            } else {
                $ruangan = $conn->query("SELECT * FROM cek_ruangan WHERE kode_ruangan = '$kode_ruangan'")->fetch_assoc();
                if (!$ruangan) {
                    $message = "Ruangan tidak ditemukan."; $messageType = 'danger';
                } else {
                    $hariOperasional = explode(', ', $ruangan['hari']);
                    $hariDiluar = array_diff($hariDipilih, $hariOperasional);
                    if (!empty($hariDiluar)) {
                        $message = "Hari yang dipilih (" . implode(', ', $hariDiluar) . ") tidak sesuai dengan hari operasional ruangan (" . implode(', ', $hariOperasional) . ").";
                        $messageType = 'danger';
                    } elseif ($rutin == 'Setiap hari' && count($hariOperasional) != 7) {
                        $message = "Rutin 'Setiap hari' tidak dapat dipilih karena ruangan hanya beroperasi pada " . implode(', ', $hariOperasional) . ".";
                        $messageType = 'danger';
                    } else {
                        $buka = $ruangan['waktu_buka']; $tutup = $ruangan['waktu_tutup'];
                        $bukaTime = strtotime($buka); $tutupTime = strtotime($tutup);
                        $startTime = strtotime($waktu_mulai); $endTime = strtotime($waktu_selesai);

                        if ($startTime < $bukaTime || $endTime > $tutupTime) {
                            $message = "Waktu kegiatan di luar jam operasional ($buka - $tutup)."; $messageType = 'danger';
                        } elseif ($totalDurasi > ($tutupTime - $bukaTime) / 60) {
                            $message = "Total durasi (kegiatan + cadangan) melebihi jam operasional."; $messageType = 'danger';
                        } else {
                            $conflict = $conn->query("SELECT * FROM jadwal_kegiatan 
                                WHERE kode_ruangan = '$kode_ruangan' 
                                AND status_kegiatan IN ('Akan Datang','Berlangsung')
                                AND ((tanggal_mulai <= '$tanggal_selesai' AND tanggal_selesai >= '$tanggal_mulai')
                                    OR (tanggal_mulai BETWEEN '$tanggal_mulai' AND '$tanggal_selesai')
                                    OR (tanggal_selesai BETWEEN '$tanggal_mulai' AND '$tanggal_selesai'))
                                AND (waktu_mulai < '$waktu_selesai' AND waktu_selesai > '$waktu_mulai') LIMIT 1");
                            $status_kegiatan = ($conflict->num_rows > 0) ? 'Dipesan' : 'Akan Datang';
                            if ($conflict->num_rows > 0) {
                                $message = "Ruangan sudah ada jadwal. Jadwal Anda akan dibuat dengan status 'Dipesan'."; $messageType = 'warning';
                            }

                            $_SESSION['last_ruangan'] = $kode_ruangan;

                            // Upload file
                            $file_upload = '';
                            if (!empty($_FILES['file_upload']['name'])) {
                                $targetDir = "uploads/jadwal/";
                                if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
                                $fileName = time() . '_' . basename($_FILES['file_upload']['name']);
                                $targetFile = $targetDir . $fileName;
                                if (move_uploaded_file($_FILES['file_upload']['tmp_name'], $targetFile)) $file_upload = $targetFile;
                            }

                            $res = $conn->query("SELECT MAX(id) as max_id FROM jadwal_kegiatan");
                            $row = $res->fetch_assoc(); $nextId = $row['max_id'] + 1;
                            $kode_jadwal = 'JWK' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

                            $stmt = $conn->prepare("INSERT INTO jadwal_kegiatan 
                                (kode_jadwal, kode_ruangan, nama_kegiatan, tanggal_mulai, tanggal_selesai, waktu_mulai, waktu_selesai, status_kegiatan, dosen_pembimbing, peminjam, alasan, link_meeting, batas_anggota, durasi, notifikasi_menit_sebelum, waktu_cadangan_menit, file_upload, prioritas, eisenhower) 
                                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                            $stmt->bind_param("ssssssssssssiiissss", 
                                $kode_jadwal, $kode_ruangan, $nama_kegiatan, $tanggal_mulai, $tanggal_selesai, 
                                $waktu_mulai, $waktu_selesai, $status_kegiatan, $dosen_pembimbing, $peminjam, 
                                $alasan, $link_meeting, $batas_anggota, $durasi, $notifikasi_menit_sebelum, 
                                $waktu_cadangan_menit, $file_upload, $prioritas, $eisenhower);
                            if ($stmt->execute()) {
                                $message = "✅ Jadwal $kode_jadwal berhasil ditambahkan!"; $messageType = 'success'; $_POST = [];
                            } else {
                                $message = "Gagal menyimpan: " . $conn->error; $messageType = 'danger';
                            }
                            $stmt->close();
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Jadwal Kegiatan - UKM Pemrograman UNICODE</title>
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
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0; transition: background 0.3s, color 0.3s; }
        .navbar { background-color: var(--surface) !important; border-bottom: 1px solid var(--border); backdrop-filter: blur(15px); }
        .navbar-brand { font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 1.2rem; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-link { color: var(--text2) !important; } .nav-link:hover { color: var(--accent) !important; }
        .card-custom { background: var(--surface); border: 1px solid var(--border); border-radius: 24px; padding: 30px; box-shadow: var(--glow); position: relative; overflow: hidden; }
        .form-control, .form-select { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 12px; padding: 12px 15px; }
        .btn-neon { background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none; color: #fff; padding: 12px 30px; border-radius: 50px; font-weight: 600; transition: all 0.3s; }
        .btn-neon:hover { box-shadow: 0 0 20px var(--accent); transform: translateY(-2px); }
        .btn-outline-neon { border: 2px solid var(--accent); color: var(--accent); background: transparent; padding: 12px 30px; border-radius: 50px; font-weight: 600; transition: all 0.3s; }
        .btn-outline-neon:hover { background: var(--accent); color: #000; }
        .mode-toggle { cursor: pointer; background: transparent; border: 2px solid var(--accent); color: var(--accent); padding: 8px 20px; border-radius: 30px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .mode-toggle:hover { background: var(--accent); color: #000; }
        #liveClock { font-family: 'Orbitron', sans-serif; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 1.3rem; }
        .auto-fill { background: rgba(0,212,255,0.05); }
        .check-day { margin: 3px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-code"></i> UKM PEMOGRAMAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="cek_ruangan.php"><i class="fas fa-door-open"></i> Cek Ruangan</a></li>
                <li class="nav-item"><a class="nav-link active" href="jadwal_kegiatan.php"><i class="fas fa-calendar-alt"></i> Jadwal Kegiatan</a></li>
                <li class="nav-item"><a class="nav-link" href="hapus_jadwal.php"><i class="fas fa-trash-alt"></i> Hapus Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="testing_jadwal.php"><i class="fas fa-vial"></i> Testing Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            </ul>
            <div class="d-flex align-items-center">
                <span id="liveClock" class="me-3"></span>
                <button id="modeToggle" class="mode-toggle"><i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span></button>
            </div>
        </div>
    </div>
</nav>

<div class="container" style="padding-top: 100px; padding-bottom: 50px;">
    <h2 class="mb-4 fw-bold"><i class="fas fa-calendar-plus" style="color: var(--accent);"></i> Tambah Jadwal Kegiatan</h2>
    <?php if (!empty($message)): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert"><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <div class="card-custom">
        <form method="POST" enctype="multipart/form-data" id="formJadwal" onsubmit="return validateSubmit()">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Nama Kegiatan *</label>
                    <input type="text" name="nama_kegiatan" id="nama_kegiatan" class="form-control" placeholder="Contoh: Workshop Laravel" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pilih Ruangan *</label>
                    <select name="kode_ruangan" id="kode_ruangan" class="form-select" required onchange="loadRuanganDetail()">
                        <option value="">-- Pilih Ruangan --</option>
                        <?php while($r = $ruanganList->fetch_assoc()): ?>
                        <option value="<?= $r['kode_ruangan'] ?>" <?= ($lastKodeRuangan == $r['kode_ruangan']) ? 'selected' : '' ?>><?= $r['kode_ruangan'] ?> - <?= $r['nama_ruangan'] ?> (Lt.<?= $r['lantai'] ?> <?= $r['tempat'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Detail Ruangan (auto fill) -->
                <div class="col-md-6"><label class="form-label">Tipe / Nama Ruangan</label><input type="text" id="detail_nama" class="form-control auto-fill" readonly></div>
                <div class="col-md-3"><label class="form-label">Lantai</label><input type="text" id="detail_lantai" class="form-control auto-fill" readonly></div>
                <div class="col-md-3"><label class="form-label">Tempat</label><input type="text" id="detail_tempat" class="form-control auto-fill" readonly></div>
                <div class="col-md-4"><label class="form-label">Status Ruangan</label><input type="text" id="detail_status" class="form-control auto-fill" readonly></div>
                <div class="col-md-4"><label class="form-label">Kondisi</label><input type="text" id="detail_kondisi" class="form-control auto-fill" readonly></div>
                <div class="col-md-4"><label class="form-label">Hari Operasional</label><input type="text" id="detail_hari" class="form-control auto-fill" readonly></div>
                <div class="col-md-6"><label class="form-label">Penanggung Jawab Ruangan</label><input type="text" id="detail_pj" class="form-control auto-fill" readonly></div>
                <div class="col-md-6"><label class="form-label">File Surat Ruangan</label><div id="detail_file"></div></div>
<div class="col-md-4"><label class="form-label">Kapasitas Ruangan</label><input type="text" id="detail_kapasitas" class="form-control auto-fill" readonly></div>
                <!-- Tanggal & Waktu -->
                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control" required onchange="updateHariOtomatis(); validateTanggalMulai(); setMinSelesai();">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Selesai *</label>
                    <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control" required onchange="updateHariOtomatis(); validateTanggalSelesai();">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Waktu Mulai *</label>
                    <input type="time" name="waktu_mulai" id="waktu_mulai" class="form-control" required onchange="hitungDurasi(); validateWaktuMulai();">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Waktu Selesai *</label>
                    <input type="time" name="waktu_selesai" id="waktu_selesai" class="form-control" required onchange="hitungDurasi(); validateWaktuSelesai();">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Durasi (menit)</label>
                    <input type="text" id="durasi" class="form-control auto-fill" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Waktu Cadangan (menit)</label>
                    <input type="number" name="waktu_cadangan_menit" id="waktu_cadangan_menit" class="form-control" min="0" value="0" onchange="hitungDurasi()">
                </div>

                <!-- Hari (checkbox otomatis, disabled) -->
                <div class="col-12">
                    <label class="form-label">Hari Kegiatan (otomatis dari tanggal) *</label>
                    <div class="d-flex flex-wrap" id="hariContainer">
                        <?php $days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                        foreach ($days as $day): ?>
                        <div class="form-check check-day">
                            <input class="form-check-input hari-check" type="checkbox" name="hari[]" value="<?= $day ?>" id="hari<?= $day ?>" disabled>
                            <label class="form-check-label" for="hari<?= $day ?>"><?= $day ?></label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="hariWarning" class="text-warning small mt-1"></div>
                </div>
<div class="col-md-3">
    <label class="form-label">Batas Anggota</label>
    <input type="number" name="batas_anggota" id="batas_anggota" class="form-control" min="1" value="10" oninput="validateBatasAnggota()">
    <div id="batasAnggotaWarning" class="text-danger small mt-1" style="display:none;"></div>
</div>
                <!-- Rutin -->
                <div class="col-md-4">
                    <label class="form-label">Rutin Kegiatan *</label>
                    <select name="rutin" id="rutin" class="form-select" required onchange="updateRutinDariHari()">
                        <option value="">-- Pilih --</option>
                        <option value="Setiap hari">Setiap hari</option>
                        <option value="Tiap minggu">Tiap minggu</option>
                        <option value="Tiap bulan">Tiap bulan</option>
                        <option value="Tiap tahun">Tiap tahun</option>
                    </select>
                </div>

                <!-- Prioritas & Eisenhower -->
                <div class="col-md-4">
                    <label class="form-label">Prioritas</label>
                    <select name="prioritas" id="prioritas" class="form-select" onchange="syncEisenhowerFromPrioritas()">
                        <option value="Tinggi">Tinggi</option>
                        <option value="Sedang" selected>Sedang</option>
                        <option value="Rendah">Rendah</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Eisenhower Matrix</label>
                    <select name="eisenhower" id="eisenhower" class="form-select" onchange="syncPrioritasFromEisenhower()">
                        <option value="Penting & Mendesak">Penting & Mendesak</option>
                        <option value="Penting & Tidak Mendesak" selected>Penting & Tidak Mendesak</option>
                        <option value="Tidak Penting & Mendesak">Tidak Penting & Mendesak</option>
                        <option value="Tidak Penting & Tidak Mendesak">Tidak Penting & Tidak Mendesak</option>
                    </select>
                </div>

                <!-- Dosen, Peminjam, dll -->
                <div class="col-md-6"><label class="form-label">Dosen Pembimbing</label><input type="text" name="dosen_pembimbing" id="dosen_pembimbing" class="form-control" placeholder="Nama dosen"></div>
                <div class="col-md-6"><label class="form-label">Peminjam / PJ Kegiatan</label><input type="text" name="peminjam" id="peminjam" class="form-control" placeholder="Nama peminjam"></div>
                <div class="col-md-6"><label class="form-label">Alasan Peminjaman</label><textarea name="alasan" id="alasan" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label">Link Meeting</label><input type="text" name="link_meeting" id="link_meeting" class="form-control" placeholder="Zoom / Google Meet"></div>
                <div class="col-md-3"><label class="form-label">Batas Anggota</label><input type="number" name="batas_anggota" id="batas_anggota" class="form-control" min="1" value="10"></div>
                <div class="col-md-3"><label class="form-label">Notif Sebelum Selesai (menit)</label><input type="number" name="notifikasi_menit_sebelum" id="notifikasi_menit_sebelum" class="form-control" min="0" value="10"></div>
                <div class="col-md-6"><label class="form-label">Upload File (Presentasi, dll)</label><input type="file" name="file_upload" class="form-control" accept=".pdf,.ppt,.pptx,.doc,.docx"></div>
            </div>

            <div class="d-flex flex-wrap justify-content-center gap-3 mt-5">
                <button type="submit" name="submit_jadwal" class="btn btn-neon btn-lg"><i class="fas fa-save"></i> Buat Jadwal Kegiatan</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="generateRandom()"><i class="fas fa-random"></i> Isi Acak</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="showPreview()"><i class="fas fa-eye"></i> Pratinjau</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="resetForm()"><i class="fas fa-undo-alt"></i> Reset</button>
                <button type="button" class="btn btn-outline-neon btn-lg" onclick="checkAvailability()"><i class="fas fa-check-circle"></i> Cek Ketersediaan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview -->
<div class="modal fade" id="previewModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content" style="background: var(--surface); color: var(--text); border: 1px solid var(--border);">
      <div class="modal-header"><h5 class="modal-title">Pratinjau Jadwal Kegiatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="previewBody"></div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Dark/Light Mode
const body = document.body;
const modeToggle = document.getElementById('modeToggle'); const modeIcon = document.getElementById('modeIcon'); const modeText = document.getElementById('modeText');
function setTheme(t) {
    if (t === 'light') { body.classList.add('light-mode'); modeIcon.className = 'fas fa-sun'; modeText.textContent = 'Light'; localStorage.setItem('theme', 'light'); }
    else { body.classList.remove('light-mode'); modeIcon.className = 'fas fa-moon'; modeText.textContent = 'Dark'; localStorage.setItem('theme', 'dark'); }
}
modeToggle.addEventListener('click', () => setTheme(body.classList.contains('light-mode') ? 'dark' : 'light'));
setTheme(localStorage.getItem('theme') === 'light' ? 'light' : 'dark');

// Real-time clock
function updateClock() { const now = new Date(); document.getElementById('liveClock').textContent = now.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'}); }
setInterval(updateClock, 1000); updateClock();

// Anti inspect & offline
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('keydown', function(e) { if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key==='I'||e.key==='J')) || (e.ctrlKey && e.key==='U')) { e.preventDefault(); return false; } });
document.addEventListener('dragstart', e => e.preventDefault());
setInterval(function() { const before = new Date().getTime(); debugger; const after = new Date().getTime(); if (after - before > 100) console.clear(); }, 1000);
function checkOffline() { if (!navigator.onLine) window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php'; }
window.addEventListener('offline', checkOffline); window.addEventListener('load', checkOffline); setInterval(checkOffline, 4000);

// Sync Prioritas & Eisenhower
function syncPrioritasFromEisenhower() {
    const eis = document.getElementById('eisenhower').value;
    const prio = document.getElementById('prioritas');
    if (eis === 'Penting & Mendesak') prio.value = 'Tinggi';
    else if (eis === 'Penting & Tidak Mendesak') prio.value = 'Sedang';
    else if (eis === 'Tidak Penting & Mendesak') prio.value = 'Sedang';
    else if (eis === 'Tidak Penting & Tidak Mendesak') prio.value = 'Rendah';
}
function syncEisenhowerFromPrioritas() {
    const prio = document.getElementById('prioritas').value;
    const eis = document.getElementById('eisenhower');
    if (prio === 'Tinggi') eis.value = 'Penting & Mendesak';
    else if (prio === 'Sedang') eis.value = 'Penting & Tidak Mendesak';
    else if (prio === 'Rendah') eis.value = 'Tidak Penting & Tidak Mendesak';
}

// ============= LOAD RUANGAN DETAIL =============
async function loadRuanganDetail() {
    const kode = document.getElementById('kode_ruangan').value;
    if (!kode) { clearRuanganDetail(); return; }
    try {
        const res = await fetch('tambah_jadwal_kegiatan.php?action=get_ruangan_detail&kode=' + kode);
        const data = await res.json();
        if (data) {
            document.getElementById('detail_nama').value = data.nama;
            document.getElementById('detail_lantai').value = data.lantai;
            document.getElementById('detail_tempat').value = data.tempat;
            document.getElementById('detail_status').value = data.status;
            document.getElementById('detail_kondisi').value = data.kondisi;
            document.getElementById('detail_hari').value = data.hari;
            document.getElementById('detail_pj').value = data.pj;
            document.getElementById('detail_kapasitas').value = data.kapasitas ?? 30;
validateBatasAnggota(); // panggil validasi
            if (data.file_surat) {
                document.getElementById('detail_file').innerHTML = `<a href="${data.file_surat}" target="_blank" class="btn btn-sm btn-outline-neon">Lihat Surat</a>`;
            } else {
                document.getElementById('detail_file').innerHTML = '-';
            }
            document.getElementById('detail_buka').value = data.waktu_buka;
            document.getElementById('detail_tutup').value = data.waktu_tutup;
            updateHariOtomatis();
            hitungDurasi();
        }
    } catch (err) { console.error(err); }
}

function clearRuanganDetail() {
    ['detail_nama','detail_lantai','detail_tempat','detail_status','detail_kondisi','detail_hari','detail_pj'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('detail_file').innerHTML = '';
    document.getElementById('detail_kapasitas').value = '';
}

// Hidden inputs
const bukaHidden = document.createElement('input'); bukaHidden.type = 'hidden'; bukaHidden.id = 'detail_buka';
const tutupHidden = document.createElement('input'); tutupHidden.type = 'hidden'; tutupHidden.id = 'detail_tutup';
document.getElementById('formJadwal').appendChild(bukaHidden);
document.getElementById('formJadwal').appendChild(tutupHidden);

// ============= UPDATE HARI OTOMATIS =============
const hariMap = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
function updateHariOtomatis() {
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    const hariChecks = document.querySelectorAll('.hari-check');
    hariChecks.forEach(cb => { cb.checked = false; });
    if (!tglMulai || !tglSelesai) return;
    const start = new Date(tglMulai);
    const end = new Date(tglSelesai);
    const hariSet = new Set();
    while (start <= end) {
        hariSet.add(hariMap[start.getDay()]);
        start.setDate(start.getDate() + 1);
    }
    hariChecks.forEach(cb => {
        if (hariSet.has(cb.value)) cb.checked = true;
    });
    updateRutinDariHari();
    validateHariOperasional();
}
function validateBatasAnggota() {
    const batas = parseInt(document.getElementById('batas_anggota').value) || 0;
    const kapasitas = parseInt(document.getElementById('detail_kapasitas').value) || 30;
    const warningEl = document.getElementById('batasAnggotaWarning');
    if (!warningEl) return;
    if (batas > kapasitas) {
        warningEl.innerHTML = `<i class="fas fa-exclamation-triangle text-danger"></i> Melebihi kapasitas ruangan (${kapasitas}).`;
        warningEl.style.display = 'block';
        return false;
    } else {
        warningEl.style.display = 'none';
        return true;
    }
}
function updateRutinDariHari() {
    const checked = document.querySelectorAll('.hari-check:checked').length;
    const rutinSelect = document.getElementById('rutin');
    if (checked === 7) {
        rutinSelect.value = 'Setiap hari';
    } else if (rutinSelect.value === 'Setiap hari') {
        rutinSelect.value = '';
    }
}

function validateHariOperasional() {
    const hariOperasionalStr = document.getElementById('detail_hari').value;
    if (!hariOperasionalStr) return;
    const hariOperasional = hariOperasionalStr.split(', ');
    const hariChecks = document.querySelectorAll('.hari-check:checked');
    const hariDipilih = Array.from(hariChecks).map(cb => cb.value);
    const hariDiluar = hariDipilih.filter(h => !hariOperasional.includes(h));
    const warningDiv = document.getElementById('hariWarning');
    if (hariDiluar.length > 0) {
        warningDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Hari di luar operasional: ${hariDiluar.join(', ')}. Silakan sesuaikan rentang tanggal.`;
    } else {
        warningDiv.innerHTML = '';
    }
}

// ============= VALIDASI TANGGAL & WAKTU REAL-TIME =============
function getCurrentDateTime() {
    const now = new Date();
    return {
        date: now.toISOString().split('T')[0],
        time: now.toTimeString().split(' ')[0].substring(0,5)
    };
}

function setMinSelesai() {
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai');
    if (!tglMulai) {
        tglSelesai.min = getCurrentDateTime().date;
    } else {
        tglSelesai.min = tglMulai;
    }
}

function validateTanggalMulai() {
    const today = getCurrentDateTime().date;
    const tglMulai = document.getElementById('tanggal_mulai').value;
    if (tglMulai && tglMulai < today) {
        alert('Tanggal mulai tidak boleh kurang dari hari ini (' + today + ').');
        document.getElementById('tanggal_mulai').value = '';
    }
    setMinSelesai();
}

function validateTanggalSelesai() {
    const today = getCurrentDateTime().date;
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    if (!tglSelesai) return;
    if (tglSelesai < today) {
        alert('Tanggal selesai tidak boleh kurang dari hari ini (' + today + ').');
        document.getElementById('tanggal_selesai').value = '';
        return;
    }
    if (tglMulai && tglSelesai < tglMulai) {
        alert('Tanggal selesai tidak boleh mundur dari tanggal mulai (' + tglMulai + ').');
        document.getElementById('tanggal_selesai').value = '';
    }
}

function validateWaktuMulai() {
    const today = getCurrentDateTime();
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const wMulai = document.getElementById('waktu_mulai').value;
    if (!tglMulai || !wMulai) return;
    if (tglMulai === today.date && wMulai < today.time) {
        alert('Waktu mulai tidak boleh kurang dari waktu sekarang (' + today.time + ').');
        document.getElementById('waktu_mulai').value = '';
        return;
    }
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    const wSelesai = document.getElementById('waktu_selesai').value;
    if (tglMulai === tglSelesai && wSelesai && wSelesai <= wMulai) {
        alert('Waktu selesai harus lebih besar dari waktu mulai.');
        document.getElementById('waktu_selesai').value = '';
    }
}

function validateWaktuSelesai() {
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const wMulai = document.getElementById('waktu_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    const wSelesai = document.getElementById('waktu_selesai').value;
    if (!tglSelesai || !wSelesai) return;
    if (tglMulai === tglSelesai && wMulai && wSelesai <= wMulai) {
        alert('Waktu selesai harus lebih besar dari waktu mulai.');
        document.getElementById('waktu_selesai').value = '';
    }
}

// ============= VALIDASI SUBMIT =============
function validateSubmit() {
    const today = getCurrentDateTime();
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    const wMulai = document.getElementById('waktu_mulai').value;
    const wSelesai = document.getElementById('waktu_selesai').value;

    if (!tglMulai || !tglSelesai || !wMulai || !wSelesai) {
        alert('Lengkapi semua field wajib.');
        return false;
    }
    if (tglMulai < today.date) {
        alert('Tanggal mulai tidak boleh kurang dari hari ini.');
        return false;
    }
    if (tglMulai === today.date && wMulai < today.time) {
        alert('Waktu mulai tidak boleh kurang dari waktu sekarang.');
        return false;
    }
    if (tglSelesai < today.date) {
        alert('Tanggal selesai tidak boleh kurang dari hari ini.');
        return false;
    }
    if (tglSelesai < tglMulai) {
        alert('Tanggal selesai tidak boleh kurang dari tanggal mulai.');
        return false;
    }
    if (tglMulai === tglSelesai && wSelesai <= wMulai) {
        alert('Waktu selesai harus lebih besar dari waktu mulai.');
        return false;
    }
    const rutin = document.getElementById('rutin').value;
    const hariOperasionalStr = document.getElementById('detail_hari').value;
    if (!rutin || !hariOperasionalStr) return false;
    const hariOperasional = hariOperasionalStr.split(', ');
    if (rutin === 'Setiap hari' && hariOperasional.length != 7) {
        alert('Rutin "Setiap hari" tidak sesuai dengan hari operasional ruangan yang hanya: ' + hariOperasional.join(', '));
        return false;
    }
    const durasi = document.getElementById('durasi').value;
    if (parseInt(durasi) < 30) { alert('Durasi minimal 30 menit.'); return false; }
    if (parseInt(durasi) > 480) { alert('Durasi maksimal 8 jam.'); return false; }
    return true;
}

// ============= CEK KETERSEDIAAN =============
async function checkAvailability() {
    const kode = document.getElementById('kode_ruangan').value;
    const tglMulai = document.getElementById('tanggal_mulai').value;
    const tglSelesai = document.getElementById('tanggal_selesai').value;
    const wMulai = document.getElementById('waktu_mulai').value;
    const wSelesai = document.getElementById('waktu_selesai').value;
    if (!kode || !tglMulai || !tglSelesai || !wMulai || !wSelesai) {
        alert('Lengkapi ruangan, tanggal, dan waktu terlebih dahulu.');
        return;
    }
    const params = new URLSearchParams({ action: 'check_availability', kode, tgl_mulai: tglMulai, tgl_selesai: tglSelesai, waktu_mulai: wMulai, waktu_selesai: wSelesai });
    const res = await fetch('tambah_jadwal_kegiatan.php?' + params);
    const data = await res.json();
    if (data.conflict) {
        alert('Ruangan sudah ada jadwal pada rentang tersebut. Jika tetap dibuat, jadwal akan berstatus "Dipesan".');
    } else {
        alert('Ruangan tersedia untuk rentang waktu yang dipilih!');
    }
}

// ============= HITUNG DURASI (MURNI DARI JAM) =============
function hitungDurasi() {
    const mulai = document.getElementById('waktu_mulai').value;
    const selesai = document.getElementById('waktu_selesai').value;
    const cadangan = parseInt(document.getElementById('waktu_cadangan_menit').value) || 0;
    if (mulai && selesai) {
        const [h1, m1] = mulai.split(':').map(Number);
        const [h2, m2] = selesai.split(':').map(Number);
        const durasi = ((h2*60+m2) - (h1*60+m1)) + cadangan;
        document.getElementById('durasi').value = durasi > 0 ? durasi : 0;
    }
}

// ============= GENERATE RANDOM =============
function generateRandom() {
    const namaList = ['Workshop', 'Seminar', 'Rapat Koordinasi', 'Pelatihan', 'Diskusi Panel', 'Sidang Skripsi', 'Presentasi Proyek', 'Bootcamp', 'Webinar', 'Focus Group Discussion'];
    document.getElementById('nama_kegiatan').value = namaList[Math.floor(Math.random()*namaList.length)] + ' ' + Math.floor(Math.random()*100);
    const dosenList = ['Dr. Andi Wijaya', 'Prof. Budi Santoso', 'Dr. Citra Dewi', 'Dedi Kurniawan, S.Kom', 'Eka Putri, M.T.', 'Fajar Nugroho', 'Gita Amelia', 'Hadi Pranoto, M.Sc.'];
    document.getElementById('dosen_pembimbing').value = dosenList[Math.floor(Math.random()*dosenList.length)];
    const peminjamList = ['Tim Mahasiswa', 'Himpunan Teknik', 'BEM Fakultas', 'UKM Lain', 'Kelompok Studi', 'Dosen', 'Staff'];
    document.getElementById('peminjam').value = peminjamList[Math.floor(Math.random()*peminjamList.length)];
    document.getElementById('alasan').value = ['Belajar bersama', 'Rapat organisasi', 'Pelatihan skill', 'Seminar', 'Diskusi'][Math.floor(Math.random()*5)];
    document.getElementById('link_meeting').value = 'https://meet.google.com/' + Math.random().toString(36).substr(2,8);
    document.getElementById('batas_anggota').value = Math.floor(Math.random()*40)+5;
    document.getElementById('notifikasi_menit_sebelum').value = [5,10,15,30][Math.floor(Math.random()*4)];
    document.getElementById('waktu_cadangan_menit').value = [0,5,10,15,20][Math.floor(Math.random()*5)];
    const prioritasList = ['Tinggi','Sedang','Rendah'];
    const randPrio = prioritasList[Math.floor(Math.random()*3)];
    document.getElementById('prioritas').value = randPrio;
    syncEisenhowerFromPrioritas();
    const select = document.getElementById('kode_ruangan');
    if (select.options.length > 1) {
        select.selectedIndex = Math.floor(Math.random()*(select.options.length-1))+1;
        loadRuanganDetail().then(() => { generateTanggalWaktu(); });
    } else { generateTanggalWaktu(); }
}
function generateTanggalWaktu() {
    const now = new Date();
    const start = new Date(now); start.setDate(now.getDate() + Math.floor(Math.random()*14));
    const end = new Date(start); end.setDate(start.getDate() + Math.floor(Math.random()*3));
    document.getElementById('tanggal_mulai').value = start.toISOString().split('T')[0];
    document.getElementById('tanggal_selesai').value = end.toISOString().split('T')[0];
    const buka = document.getElementById('detail_buka')?.value || '08:00';
    const tutup = document.getElementById('detail_tutup')?.value || '16:00';
    const [bh,bm] = buka.split(':').map(Number); const [th,tm] = tutup.split(':').map(Number);
    const maxStart = th*60+tm - 60;
    const startMinutes = bh*60+bm + Math.floor(Math.random()*(maxStart-(bh*60+bm)-30));
    const endMinutes = startMinutes + 30 + Math.floor(Math.random()*90);
    const toTime = mins => String(Math.floor(mins/60)).padStart(2,'0')+':'+String(mins%60).padStart(2,'0');
    document.getElementById('waktu_mulai').value = toTime(startMinutes);
    document.getElementById('waktu_selesai').value = toTime(Math.min(endMinutes, th*60+tm));
    hitungDurasi(); updateHariOtomatis();
}

// ============= PREVIEW =============
function showPreview() {
    const fields = {
        'Nama Kegiatan': document.getElementById('nama_kegiatan').value,
        'Ruangan': document.getElementById('kode_ruangan').selectedOptions[0]?.text || '-',
        'Tanggal': (document.getElementById('tanggal_mulai').value||'-') + ' s/d ' + (document.getElementById('tanggal_selesai').value||'-'),
        'Waktu': (document.getElementById('waktu_mulai').value||'-') + ' - ' + (document.getElementById('waktu_selesai').value||'-'),
        'Durasi': document.getElementById('durasi').value+' menit',
        'Hari': Array.from(document.querySelectorAll('.hari-check:checked')).map(cb=>cb.value).join(', ') || '-',
        'Rutin': document.getElementById('rutin').value||'-',
        'Prioritas': document.getElementById('prioritas').value,
        'Eisenhower': document.getElementById('eisenhower').value,
        'Dosen': document.getElementById('dosen_pembimbing').value||'-',
        'Peminjam': document.getElementById('peminjam').value||'-',
        'Alasan': document.getElementById('alasan').value||'-',
        'Link': document.getElementById('link_meeting').value||'-',
        'Batas Anggota': document.getElementById('batas_anggota').value||'-',
        'Notifikasi': (document.getElementById('notifikasi_menit_sebelum').value||'0')+' menit',
        'Cadangan': (document.getElementById('waktu_cadangan_menit').value||'0')+' menit',
        'Kapasitas Ruangan': document.getElementById('detail_kapasitas').value || '30',
'Batas Anggota': document.getElementById('batas_anggota').value + ' orang',
    };
    let html = '<table class="table table-bordered" style="border-color: var(--border); color: var(--text);">';
    for(const [k,v] of Object.entries(fields)) html += `<tr><td style="width:40%"><strong>${k}</strong></td><td>${v}</td></tr>`;
    html += '</table>';
    document.getElementById('previewBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('previewModal')).show();
}

// ============= RESET =============
function resetForm() {
    document.getElementById('formJadwal').reset();
    clearRuanganDetail();
    document.getElementById('durasi').value = '';
    document.querySelectorAll('.hari-check').forEach(cb => cb.checked = false);
}

// Init
window.addEventListener('DOMContentLoaded', () => {
    const today = getCurrentDateTime().date;
    document.getElementById('tanggal_mulai').min = today;
    setMinSelesai();
});
</script>
</body>
</html>