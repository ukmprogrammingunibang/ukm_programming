<?php
// testing_jadwal_kegiatan.php - Ultimate Professional Testing Suite v2.0
ob_start();
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$resultData = null;
$errorMsg = '';
$kode = '';
$testResults = [];          // hasil pengujian
$smartRecommendations = []; // rekomendasi cerdas
$logAktivitas = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['kode_jadwal'])) {
    $kode = $conn->real_escape_string($_POST['kode_jadwal']);
    
    // Ambil data utama
    $sql = "SELECT j.*, r.nama_ruangan, r.lantai, r.tempat, r.status AS status_ruangan, r.kondisi, r.penanggung_jawab, r.file_surat
            FROM jadwal_kegiatan j
            LEFT JOIN cek_ruangan r ON j.kode_ruangan = r.kode_ruangan
            WHERE j.kode_jadwal = '$kode'";
    $res = $conn->query($sql);
    
    if ($res && $res->num_rows > 0) {
        $resultData = $res->fetch_assoc();
        
        $currentDateTime = date('Y-m-d H:i:s');
        $mulai = $resultData['tanggal_mulai'] . ' ' . $resultData['waktu_mulai'];
        $selesai = $resultData['tanggal_selesai'] . ' ' . $resultData['waktu_selesai'];
        
        // ---------- PENGUJIAN REAL-TIME (10 Parameter) ----------
        
        // 1. Validasi Waktu vs Status
        if ($currentDateTime < $mulai) {
            $expectedStatus = 'Akan Datang';
        } elseif ($currentDateTime >= $mulai && $currentDateTime <= $selesai) {
            $expectedStatus = 'Berlangsung';
        } else {
            $expectedStatus = 'Selesai';
        }
        $testResults['waktu'] = [
            'label' => 'Validasi Waktu vs Status',
            'status' => ($resultData['status_kegiatan'] == $expectedStatus || $resultData['status_kegiatan'] == 'Dibatalkan') ? 'success' : 'warning',
            'pesan' => $resultData['status_kegiatan'] == 'Dibatalkan' ? 'Jadwal telah dibatalkan.' : 
                       (($resultData['status_kegiatan'] == $expectedStatus) ? 
                        "Status sesuai dengan waktu aktual ($expectedStatus)" : 
                        "Status saat ini '{$resultData['status_kegiatan']}' tidak sesuai dengan waktu aktual (seharusnya '$expectedStatus').")
        ];
        
        // 2. Cek Bentrok Ruangan
        $conflictQuery = "SELECT COUNT(*) as jumlah FROM jadwal_kegiatan 
                          WHERE kode_ruangan = '{$resultData['kode_ruangan']}' 
                          AND id != {$resultData['id']}
                          AND status_kegiatan NOT IN ('Selesai','Dibatalkan')
                          AND ((tanggal_mulai <= '{$resultData['tanggal_selesai']}' AND tanggal_selesai >= '{$resultData['tanggal_mulai']}')
                          AND (waktu_mulai < '{$resultData['waktu_selesai']}' AND waktu_selesai > '{$resultData['waktu_mulai']}'))";
        $conflictRes = $conn->query($conflictQuery);
        $conflictCount = $conflictRes->fetch_assoc()['jumlah'];
        $testResults['bentrok'] = [
            'label' => 'Cek Bentrok Ruangan',
            'status' => $conflictCount > 0 ? 'danger' : 'success',
            'pesan' => $conflictCount > 0 ? "Ditemukan $conflictCount jadwal lain yang bentrok di ruangan yang sama." : "Tidak ada bentrok jadwal di ruangan ini."
        ];
        
        // 3. Kelengkapan Data Penting
        $missingFields = [];
        if (empty($resultData['link_meeting'])) $missingFields[] = 'Link Meeting';
        if (empty($resultData['dosen_pembimbing'])) $missingFields[] = 'Dosen Pembimbing';
        if (empty($resultData['file_upload'])) $missingFields[] = 'File Pendukung';
        $testResults['kelengkapan'] = [
            'label' => 'Kelengkapan Data',
            'status' => count($missingFields) > 0 ? 'warning' : 'success',
            'pesan' => count($missingFields) > 0 ? 'Data kurang lengkap: ' . implode(', ', $missingFields) : 'Semua data penting terisi lengkap.'
        ];
        
        // 4. Status Ruangan
        $testResults['ruangan'] = [
            'label' => 'Status Ruangan',
            'status' => ($resultData['status_ruangan'] == 'Tersedia' || $resultData['status_ruangan'] == 'Aktif') ? 'success' : 'danger',
            'pesan' => "Ruangan {$resultData['nama_ruangan']} berstatus: {$resultData['status_ruangan']}. " . 
                       (in_array($resultData['status_ruangan'], ['Tersedia','Aktif']) ? 'Layak digunakan.' : 'Ruangan tidak tersedia!')
        ];
        
        // 5. Validasi Format Link Meeting
        $link = $resultData['link_meeting'];
        $validLink = !empty($link) && (filter_var($link, FILTER_VALIDATE_URL) !== false);
        $testResults['link'] = [
            'label' => 'Validasi Link Meeting',
            'status' => $validLink || empty($link) ? 'success' : 'danger',
            'pesan' => $validLink ? 'Format URL valid.' : (empty($link) ? 'Tidak ada link meeting.' : 'Format URL tidak valid!')
        ];
        
        // 6. Skor Kelayakan Jadwal (Schedule Score)
        $score = 100;
        if ($conflictCount > 0) $score -= 30;
        if (count($missingFields) > 0) $score -= count($missingFields) * 10;
        if ($resultData['status_ruangan'] != 'Tersedia' && $resultData['status_ruangan'] != 'Aktif') $score -= 25;
        if ($resultData['prioritas'] == 'Rendah') $score -= 5;
        if ($resultData['status_kegiatan'] == 'Dibatalkan') $score = 0;
        $score = max(0, $score);
        $testResults['score'] = [
            'label' => 'Skor Kelayakan',
            'status' => $score >= 70 ? 'success' : ($score >= 40 ? 'warning' : 'danger'),
            'pesan' => "Skor: $score/100. " . ($score >= 70 ? 'Jadwal sangat layak.' : ($score >= 40 ? 'Perlu perbaikan.' : 'Jadwal tidak layak!'))
        ];
        
        // 7. Deteksi Pengingat Otomatis
        $notifMenit = (int)$resultData['notifikasi_menit_sebelum'];
        $waktuSelesaiTimestamp = strtotime($selesai);
        $waktuNotifTimestamp = $waktuSelesaiTimestamp - ($notifMenit * 60);
        $waktuNotif = date('Y-m-d H:i:s', $waktuNotifTimestamp);
        $notifTerlewat = $currentDateTime > $waktuNotif;
        $testResults['notifikasi'] = [
            'label' => 'Status Pengingat',
            'status' => $resultData['status_kegiatan'] == 'Dibatalkan' ? 'secondary' : ($notifTerlewat ? 'warning' : 'success'),
            'pesan' => $resultData['status_kegiatan'] == 'Dibatalkan' ? 'Tidak berlaku.' : 
                       "Pengingat akan dikirim pada " . date('d M Y H:i', $waktuNotifTimestamp) . 
                       ($notifTerlewat ? ' (sudah terkirim/terlewat).' : ' (belum terkirim).')
        ];
        
        // 8. Integrasi Kalender (Generate Link)
        $kalenderLink = generateGoogleCalendarLink($resultData);
        $testResults['calendar'] = [
            'label' => 'Kalender Eksternal',
            'status' => 'success',
            'pesan' => '<a href="' . $kalenderLink . '" target="_blank" class="btn btn-sm btn-outline-neon">Tambah ke Google Calendar</a>'
        ];
        
        // 9. Validasi Urutan Waktu
        $waktuMulai = strtotime($resultData['waktu_mulai']);
        $waktuSelesai = strtotime($resultData['waktu_selesai']);
        $testResults['urutan_waktu'] = [
            'label' => 'Validasi Urutan Waktu',
            'status' => ($waktuSelesai > $waktuMulai) ? 'success' : 'danger',
            'pesan' => ($waktuSelesai > $waktuMulai) ? 'Waktu selesai setelah waktu mulai.' : 'Waktu selesai tidak valid (sebelum atau sama dengan waktu mulai)!'
        ];
        
        // 10. Kesesuaian Prioritas & Eisenhower
        $prioritas = $resultData['prioritas'];
        $eisenhower = $resultData['eisenhower'];
        $sesuai = true;
        if ($prioritas == 'Tinggi' && strpos($eisenhower, 'Penting & Mendesak') === false) $sesuai = false;
        if ($prioritas == 'Rendah' && strpos($eisenhower, 'Penting & Mendesak') !== false) $sesuai = false;
        $testResults['prioritas_eisenhower'] = [
            'label' => 'Kesesuaian Prioritas & Eisenhower',
            'status' => $sesuai ? 'success' : 'warning',
            'pesan' => $sesuai ? 'Prioritas sesuai dengan kuadran Eisenhower.' : 'Prioritas tidak konsisten dengan kuadran Eisenhower. Periksa kembali.'
        ];
        
        // ---------- FITUR OTOMATIS SMART (3 fitur + 1 baru) ----------
        // Smart 1: Rekomendasi Ruangan Alternatif
        if ($conflictCount > 0) {
            $altQuery = "SELECT kode_ruangan, nama_ruangan FROM cek_ruangan 
                         WHERE status IN ('Tersedia','Aktif') 
                         AND kode_ruangan != '{$resultData['kode_ruangan']}'
                         AND kode_ruangan NOT IN (
                             SELECT kode_ruangan FROM jadwal_kegiatan 
                             WHERE status_kegiatan NOT IN ('Selesai','Dibatalkan') 
                             AND ((tanggal_mulai <= '{$resultData['tanggal_selesai']}' AND tanggal_selesai >= '{$resultData['tanggal_mulai']}')
                             AND (waktu_mulai < '{$resultData['waktu_selesai']}' AND waktu_selesai > '{$resultData['waktu_mulai']}'))
                         ) LIMIT 3";
            $altRes = $conn->query($altQuery);
            $alternatives = [];
            while ($row = $altRes->fetch_assoc()) {
                $alternatives[] = "{$row['nama_ruangan']} ({$row['kode_ruangan']})";
            }
            if (!empty($alternatives)) {
                $smartRecommendations[] = "Rekomendasi ruangan alternatif: " . implode(', ', $alternatives);
            }
        }
        
        // Smart 2: Log Aktivitas Terakhir
        $logQuery = "SELECT status_sebelum, status_sesudah, action, created_at 
                     FROM schedule_log WHERE jadwal_id = {$resultData['id']} 
                     ORDER BY created_at DESC LIMIT 1";
        $logRes = $conn->query($logQuery);
        if ($logRes->num_rows > 0) {
            $logAktivitas = $logRes->fetch_assoc();
            $smartRecommendations[] = "Aktivitas terakhir: {$logAktivitas['action']} dari '{$logAktivitas['status_sebelum']}' ke '{$logAktivitas['status_sesudah']}' pada {$logAktivitas['created_at']}";
        }
        
        // Smart 3: Saran Tindakan Cerdas
        $saran = '';
        if ($resultData['status_kegiatan'] == 'Akan Datang') {
            $saran = "Jadwal masih akan datang. Anda dapat <a href='edit_jadwal_kegiatan.php?id={$resultData['id']}' class='text-decoration-underline'>mengedit</a> atau membatalkannya.";
        } elseif ($resultData['status_kegiatan'] == 'Berlangsung') {
            $saran = "Jadwal sedang berlangsung. Pastikan semua peserta hadir. <a href='#' onclick='stopJadwal({$resultData['id']})'>Hentikan</a> jika selesai lebih awal.";
        } elseif ($resultData['status_kegiatan'] == 'Selesai') {
            $saran = "Jadwal sudah selesai. Anda dapat <a href='#' onclick='duplikasiJadwal({$resultData['id']})'>menduplikasi</a> untuk jadwal serupa.";
        }
        if ($saran) $smartRecommendations[] = $saran;
        
        // Smart 4: Deteksi Waktu Mendesak (Early Warning)
        $timeToStart = strtotime($mulai) - time();
        if ($timeToStart > 0 && $timeToStart < 1800 && $resultData['status_kegiatan'] == 'Akan Datang') {
            $smartRecommendations[] = "<span class='text-warning'><i class='fas fa-exclamation-circle'></i> Perhatian! Jadwal akan dimulai dalam " . ceil($timeToStart/60) . " menit.</span>";
        }
        
    } else {
        $errorMsg = 'Kode jadwal tidak ditemukan. Mungkin jadwal telah dihapus atau belum dibuat.';
    }
}

// Fungsi menghasilkan link Google Calendar
function generateGoogleCalendarLink($data) {
    $judul = urlencode($data['nama_kegiatan'] . ' (' . $data['kode_jadwal'] . ')');
    $start = date('Ymd\THis', strtotime($data['tanggal_mulai'] . ' ' . $data['waktu_mulai']));
    $end = date('Ymd\THis', strtotime($data['tanggal_selesai'] . ' ' . $data['waktu_selesai']));
    $details = urlencode("Ruangan: {$data['nama_ruangan']} Lt.{$data['lantai']} - {$data['tempat']}\nLink: {$data['link_meeting']}");
    $location = urlencode("{$data['nama_ruangan']}, {$data['tempat']}");
    return "https://www.google.com/calendar/render?action=TEMPLATE&text={$judul}&dates={$start}/{$end}&details={$details}&location={$location}";
}

// Fungsi icon status pengujian
function testIcon($status) {
    switch ($status) {
        case 'success': return '<i class="fas fa-check-circle text-success"></i>';
        case 'warning': return '<i class="fas fa-exclamation-triangle text-warning"></i>';
        case 'danger': return '<i class="fas fa-times-circle text-danger"></i>';
        default: return '<i class="fas fa-info-circle text-secondary"></i>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing Jadwal Kegiatan - UKM Pemrograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a0a0a; --surface: #141414; --border: #2a2a2a;
            --accent: #00d4ff; --accent2: #7b2ff7; --text: #e0e0e0; --text2: #aaaaaa;
            --glow: 0 0 15px rgba(0,212,255,0.3);
            --table-stripe: rgba(255,255,255,0.03);
            --text-on-accent: #000;
        }
        body.light-mode {
            --bg: #f8f9fa; --surface: #ffffff; --border: #dee2e6;
            --accent: #0d6efd; --accent2: #6610f2; --text: #212529; --text2: #495057;
            --glow: 0 0 10px rgba(13,110,253,0.2);
            --table-stripe: rgba(0,0,0,0.03);
            --text-on-accent: #fff;
        }
        body { font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0; transition: background 0.3s, color 0.3s; }
        .navbar { background-color: var(--surface) !important; border-bottom: 1px solid var(--border); backdrop-filter: blur(15px); }
        .navbar-brand { font-family: 'Orbitron', sans-serif; font-weight: 700; font-size: 1.2rem; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: flex; align-items: center; gap: 10px; }
        .navbar-brand img { height: 35px; }
        .nav-link { color: var(--text2) !important; } .nav-link:hover, .nav-link.active { color: var(--accent) !important; }
        .card-custom { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 30px; box-shadow: var(--glow); margin-bottom: 30px; }
        .form-control { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 12px; padding: 15px 20px; font-size: 1rem; }
        .form-control:focus { border-color: var(--accent); box-shadow: 0 0 10px var(--accent); }
        .btn-neon { background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none; color: #fff; padding: 12px 30px; border-radius: 50px; font-weight: 600; }
        .btn-neon:hover { box-shadow: 0 0 20px var(--accent); transform: translateY(-2px); }
        .mode-toggle { cursor: pointer; background: transparent; border: 2px solid var(--accent); color: var(--accent); padding: 8px 20px; border-radius: 30px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .mode-toggle:hover { background: var(--accent); color: var(--text-on-accent); }
        .result-card { border-left: 5px solid var(--accent); }
        .detail-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .detail-table td { padding: 10px 0; border-bottom: 1px solid var(--border); }
        .detail-table td:first-child { font-weight: 600; color: var(--accent); width: 200px; }
        .test-item { padding: 15px; border-radius: 12px; background: var(--table-stripe); height: 100%; display: flex; flex-direction: column; justify-content: center; }
        .test-item .icon { font-size: 1.5rem; margin-bottom: 8px; }
        .smart-recommendation { background: rgba(0,212,255,0.05); border-left: 4px solid var(--accent); padding: 15px; border-radius: 10px; margin-top: 10px; color: var(--text); }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .animate-results { animation: fadeInUp 0.5s ease; }
        .badge-status { font-size: 0.9rem; }
        .btn-close-white { filter: invert(1) grayscale(100%) brightness(200%); } /* Untuk dark mode */
        body.light-mode .btn-close-white { filter: none; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="dashboard.php">
            <img src="logo.png" alt="Logo"> UKM Pemrograman
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-user"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="jadwal_kegiatan.php"><i class="fas fa-calendar-alt"></i> Jadwal</a></li>
                <li class="nav-item"><a class="nav-link" href="tambah_jadwal_kegiatan.php"><i class="fas fa-plus-circle"></i> Buat</a></li>
                <li class="nav-item"><a class="nav-link" href="hapus_jadwal_kegiatan.php"><i class="fas fa-trash-alt"></i> Hapus</a></li>
                <li class="nav-item"><a class="nav-link active" href="testing_jadwal_kegiatan.php"><i class="fas fa-vial"></i> Testing</a></li>
            </ul>
            <div class="d-flex align-items-center">
                <button id="modeToggle" class="mode-toggle"><i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span></button>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4" style="padding-top: 100px; padding-bottom: 50px;">
    <h2 class="mb-4 fw-bold"><i class="fas fa-flask" style="color: var(--accent);"></i> Testing & Validasi Jadwal Professional</h2>

    <!-- Card Form -->
    <div class="card-custom">
        <h4><i class="fas fa-search"></i> Masukkan Kode Jadwal</h4>
        <p class="text-muted">Kode jadwal (contoh: JDW0001) untuk menjalankan analisis menyeluruh dan cerdas.</p>
        <form method="POST" action="#hasil" id="testForm">
            <div class="row g-3 align-items-end">
                <div class="col-md-8">
                    <input type="text" name="kode_jadwal" class="form-control" placeholder="Masukkan kode jadwal..." value="<?= htmlspecialchars($kode) ?>" required autofocus>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-neon w-100"><i class="fas fa-check-circle"></i> Analisis Sekarang</button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger alert-dismissible fade show animate-results" role="alert">
            <i class="fas fa-exclamation-triangle"></i> <?= $errorMsg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($resultData): ?>
    <div id="hasil" class="animate-results position-relative">
        <!-- Tombol Close Manual -->
        <button type="button" id="closeHasil" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" aria-label="Close" style="z-index:10;"></button>

        <!-- Notifikasi Ditemukan -->
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
            <i class="fas fa-check-circle me-2 fs-4"></i>
            <div>
                <strong>Kode <span class="text-uppercase"><?= htmlspecialchars($resultData['kode_jadwal']) ?></span> ditemukan & tersimpan.</strong>
                Status: <span class="badge bg-<?= $resultData['status_kegiatan']=='Akan Datang'?'info':($resultData['status_kegiatan']=='Berlangsung'?'warning':($resultData['status_kegiatan']=='Selesai'?'success':'secondary')) ?>"><?= $resultData['status_kegiatan'] ?></span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <!-- Detail Lengkap -->
        <div class="card-custom result-card">
            <h5 class="mb-3"><i class="fas fa-clipboard-list"></i> Detail Lengkap Jadwal & Ruangan</h5>
            <div class="row">
                <div class="col-lg-6">
                    <table class="detail-table">
                        <tr><td>Kode Jadwal</td><td><?= htmlspecialchars($resultData['kode_jadwal']) ?></td></tr>
                        <tr><td>Nama Kegiatan</td><td><?= htmlspecialchars($resultData['nama_kegiatan']) ?></td></tr>
                        <tr><td>Peminjam</td><td><?= htmlspecialchars($resultData['peminjam'] ?? '-') ?></td></tr>
                        <tr><td>Dosen Pembimbing</td><td><?= htmlspecialchars($resultData['dosen_pembimbing'] ?? '-') ?></td></tr>
                        <tr><td>Tanggal</td><td><?= $resultData['tanggal_mulai'] ?> s/d <?= $resultData['tanggal_selesai'] ?></td></tr>
                        <tr><td>Waktu</td><td><?= substr($resultData['waktu_mulai'],0,5) ?> - <?= substr($resultData['waktu_selesai'],0,5) ?></td></tr>
                        <tr><td>Durasi</td><td><?= $resultData['durasi'] ?> menit</td></tr>
                        <tr><td>Prioritas</td><td><?= $resultData['prioritas'] ?></td></tr>
                        <tr><td>Eisenhower</td><td><?= $resultData['eisenhower'] ?></td></tr>
                        <tr><td>Batas Anggota</td><td><?= $resultData['batas_anggota'] ?? '-' ?></td></tr>
                        <tr><td>Notifikasi</td><td><?= $resultData['notifikasi_menit_sebelum'] ?> menit sebelum selesai</td></tr>
                        <tr><td>Waktu Cadangan</td><td><?= $resultData['waktu_cadangan_menit'] ?> menit</td></tr>
                    </table>
                </div>
                <div class="col-lg-6">
                    <table class="detail-table">
                        <tr><td>Ruangan</td><td><?= htmlspecialchars($resultData['nama_ruangan']) ?> (Lt.<?= $resultData['lantai'] ?>)</td></tr>
                        <tr><td>Lokasi</td><td><?= htmlspecialchars($resultData['tempat']) ?></td></tr>
                        <tr><td>Status Ruangan</td><td><?= $resultData['status_ruangan'] ?? '-' ?></td></tr>
                        <tr><td>Kondisi</td><td><?= $resultData['kondisi'] ?? '-' ?></td></tr>
                        <tr><td>Penanggung Jawab</td><td><?= htmlspecialchars($resultData['penanggung_jawab'] ?? '-') ?></td></tr>
                        <tr><td>File Surat</td><td><?= $resultData['file_surat'] ? '<a href="'.htmlspecialchars($resultData['file_surat']).'" target="_blank" class="btn btn-sm btn-outline-neon"><i class="fas fa-file-pdf"></i> Lihat</a>' : '-' ?></td></tr>
                        <tr><td>Link Meeting</td><td><?= htmlspecialchars($resultData['link_meeting'] ?? '-') ?></td></tr>
                        <tr><td>File Kegiatan</td><td><?= $resultData['file_upload'] ? '<a href="'.htmlspecialchars($resultData['file_upload']).'" target="_blank" class="btn btn-sm btn-outline-neon"><i class="fas fa-file-pdf"></i> Lihat</a>' : '-' ?></td></tr>
                        <tr><td>Alasan</td><td><?= htmlspecialchars($resultData['alasan'] ?? '-') ?></td></tr>
                        <tr><td>Status Kegiatan</td><td><span class="badge bg-<?= $resultData['status_kegiatan']=='Akan Datang'?'info':($resultData['status_kegiatan']=='Berlangsung'?'warning':($resultData['status_kegiatan']=='Selesai'?'success':'secondary')) ?>"><?= $resultData['status_kegiatan'] ?></span></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Hasil Pengujian Real-Time (10 Parameter) -->
        <div class="card-custom">
            <h5><i class="fas fa-microscope"></i> Hasil Pengujian & Analisis (10 Parameter)</h5>
            <div class="row g-4 mt-2">
                <?php foreach ($testResults as $test): ?>
                <div class="col-md-4 col-sm-6">
                    <div class="test-item">
                        <div class="icon"><?= testIcon($test['status']) ?></div>
                        <strong><?= $test['label'] ?></strong>
                        <small class="mt-1"><?= $test['pesan'] ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Rekomendasi Cerdas -->
        <?php if (!empty($smartRecommendations)): ?>
        <div class="card-custom">
            <h5><i class="fas fa-lightbulb"></i> Rekomendasi & Insight Cerdas</h5>
            <?php foreach ($smartRecommendations as $rec): ?>
                <div class="smart-recommendation mb-2"><?= $rec ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="edit_jadwal_kegiatan.php?id=<?= $resultData['id'] ?>" class="btn btn-outline-neon"><i class="fas fa-edit"></i> Edit</a>
            <?php if (!in_array($resultData['status_kegiatan'], ['Selesai','Dibatalkan'])): ?>
            <a href="jadwal_kegiatan.php?action=cancel&id=<?= $resultData['id'] ?>" class="btn btn-outline-warning"><i class="fas fa-ban"></i> Batalkan</a>
            <?php endif; ?>
            <button onclick="duplikasiJadwal(<?= $resultData['id'] ?>)" class="btn btn-outline-info"><i class="fas fa-copy"></i> Duplikasi</button>
            <a href="<?= $kalenderLink ?>" target="_blank" class="btn btn-outline-success"><i class="fas fa-calendar-plus"></i> Google Calendar</a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Mode gelap/terang
    const body = document.body;
    const modeToggle = document.getElementById('modeToggle');
    const modeIcon = document.getElementById('modeIcon');
    const modeText = document.getElementById('modeText');
    function setTheme(t) {
        if (t === 'light') {
            body.classList.add('light-mode');
            modeIcon.className = 'fas fa-sun'; modeText.textContent = 'Light';
            localStorage.setItem('theme', 'light');
        } else {
            body.classList.remove('light-mode');
            modeIcon.className = 'fas fa-moon'; modeText.textContent = 'Dark';
            localStorage.setItem('theme', 'dark');
        }
    }
    modeToggle.addEventListener('click', () => setTheme(body.classList.contains('light-mode') ? 'dark' : 'light'));
    setTheme(localStorage.getItem('theme') === 'light' ? 'light' : 'dark');

    // Duplikasi (via POST form)
    function duplikasiJadwal(id) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'jadwal_kegiatan.php';
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'action';
        input.value = 'duplicate';
        form.appendChild(input);
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }

    // Auto-close hasil setelah 25 detik + tombol manual
    document.addEventListener('DOMContentLoaded', function() {
        const hasilDiv = document.getElementById('hasil');
        if (hasilDiv) {
            let timer = setTimeout(function() {
                hasilDiv.style.display = 'none';
            }, 25000); // 25 detik

            const closeBtn = document.getElementById('closeHasil');
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    clearTimeout(timer);
                    hasilDiv.style.display = 'none';
                });
            }
        }
    });
</script>
</body>
</html>