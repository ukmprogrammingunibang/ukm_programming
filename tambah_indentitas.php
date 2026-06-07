<?php
session_start();
require_once 'koneksi.php';

// ========== KEAMANAN HEADER ==========
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:; frame-ancestors 'none';");

// ========== CSRF TOKEN ==========
if (empty($_SESSION['csrf_token_identitas'])) {
    $_SESSION['csrf_token_identitas'] = bin2hex(random_bytes(32));
}

// ========== RATE LIMITING ==========
$max_submit = 5;
$window_time = 600;
if (!isset($_SESSION['identitas_submit_count'])) {
    $_SESSION['identitas_submit_count'] = 0;
    $_SESSION['identitas_first_submit'] = time();
}
if (time() - $_SESSION['identitas_first_submit'] > $window_time) {
    $_SESSION['identitas_submit_count'] = 0;
    $_SESSION['identitas_first_submit'] = time();
}

// ========== MAPPING JABATAN KE LEVEL ==========
$jabatan_to_level = [
    'Ketua' => 0,
    'Divisi Pengembang' => 1,
    'Ketua Divisi Pengembang' => 1,
];

$daftar_jabatan = [
    'Ketua', 'Wakil Ketua', 'Bendahara', 'Sekretaris',
    'Koordinator PJ Kelompok 1', 'Koordinator PJ Kelompok 2', 'Koordinator PJ Kelompok 3',
    'Koordinator PJ Kelompok 4', 'Koordinator PJ Kelompok 5', 'Koordinator PJ Kelompok 6',
    'Koordinator PJ Kelompok 7', 'Koordinator PJ Kelompok 8', 'Koordinator PJ Kelompok 9',
    'Koordinator PJ Kelompok 10', 'Koordinator PJ Kelompok 11', 'Koordinator PJ Kelompok 12',
    'Asisten PJ Kelompok 1', 'Asisten PJ Kelompok 2', 'Asisten PJ Kelompok 3',
    'Asisten PJ Kelompok 4', 'Asisten PJ Kelompok 5', 'Asisten PJ Kelompok 6',
    'Asisten PJ Kelompok 7', 'Asisten PJ Kelompok 8', 'Asisten PJ Kelompok 9',
    'Asisten PJ Kelompok 10', 'Asisten PJ Kelompok 11', 'Asisten PJ Kelompok 12',
    'Divisi Pengembang', 'Ketua Divisi Pengembang', 'Ketua Komunikasi Digital',
    'Divisi Komunikasi Digital', 'Divisi Humas', 'Divisi PSDM', 'Divisi Pengmas', 'Divisi Acara'
];

$error = '';

// ========== PROSES FORM ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['identitas_submit_count'] >= $max_submit) {
        $error = "Batas pengiriman tercapai. Coba lagi nanti.";
    } elseif (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token_identitas'], $_POST['csrf_token'])) {
        $error = "Token keamanan tidak valid.";
    } else {
        // Ambil & bersihkan input
        $nim        = trim(strip_tags($_POST['nim'] ?? ''));
        $nama       = trim(strip_tags($_POST['nama'] ?? ''));
        $email      = trim(strip_tags($_POST['email'] ?? ''));
        $telepon    = trim(strip_tags($_POST['telepon'] ?? ''));
        $jurusan    = $_POST['jurusan'] ?? '';
        $semester   = $_POST['semester'] ?? '';
        $kelompok   = $_POST['kelompok'] ?? '';
        $status     = $_POST['status_jabatan'] ?? '';
        $password   = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';
        $pw_tingkat0 = $_POST['pw_tingkat0'] ?? '';
        $pin        = $_POST['pin'] ?? '';
        $jabatan_arr = $_POST['jabatan'] ?? [];

        // Validasi dasar
        if (empty($nim) || empty($nama) || empty($email) || empty($telepon) || empty($jurusan) || empty($semester) || empty($kelompok) || empty($status) || empty($password) || empty($konfirmasi)) {
            $error = "Lengkapi semua field wajib.";
        } elseif (!preg_match('/^[0-9]{5,20}$/', $nim)) {
            $error = "NIM harus berupa angka dengan panjang 5-20 digit.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
        } elseif (!preg_match('/^[0-9+]{10,15}$/', $telepon)) {
            $error = "Nomor telepon tidak valid.";
        } elseif ($password !== $konfirmasi) {
            $error = "Password dan konfirmasi tidak cocok.";
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = "Password minimal 8 karakter, mengandung huruf besar, huruf kecil, dan angka.";
        } elseif ($status === 'pengurus' && empty($jabatan_arr)) {
            $error = "Pilih minimal satu jabatan.";
        } elseif ($status === 'pengurus' && count($jabatan_arr) > 5) {
            $error = "Maksimal 5 jabatan.";
        } else {
            // Cek NIM duplikat
            $cek = $conn->prepare("SELECT id FROM indentitas_lengkap WHERE nim = ?");
            $cek->bind_param("s", $nim);
            $cek->execute();
            $cek->store_result();
            if ($cek->num_rows > 0) {
                $error = "NIM sudah terdaftar. Gunakan NIM lain.";
            }
            $cek->close();

            // Cek email duplikat
            if (empty($error)) {
                $cek = $conn->prepare("SELECT id FROM indentitas_lengkap WHERE email = ?");
                $cek->bind_param("s", $email);
                $cek->execute();
                $cek->store_result();
                if ($cek->num_rows > 0) {
                    $error = "Email sudah digunakan oleh anggota lain.";
                }
                $cek->close();
            }

            // Deteksi level otomatis
            if (empty($error)) {
                $tingkat_status = 3;
                if ($status === 'pengurus') {
                    $levels = [];
                    foreach ($jabatan_arr as $jab) {
                        if (isset($jabatan_to_level[$jab])) {
                            $levels[] = $jabatan_to_level[$jab];
                        } else {
                            $levels[] = 2;
                        }
                    }
                    $tingkat_status = min($levels);
                    if ($tingkat_status === 0 && (empty($pw_tingkat0) || empty($pin))) {
                        $error = "Password Tingkat 0 dan PIN wajib diisi untuk Ketua.";
                    }
                } else {
                    if (!empty($pw_tingkat0) || !empty($pin)) {
                        $error = "Anggota tidak boleh mengisi Password Tingkat 0 atau PIN.";
                    }
                }
            }

            // Upload foto
            $foto = null;
            if (empty($error) && isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/gif'];
                $file_type = mime_content_type($_FILES['foto']['tmp_name']);
                $file_size = $_FILES['foto']['size'];
                if (!in_array($file_type, $allowed)) {
                    $error = "Format foto tidak didukung.";
                } elseif ($file_size > 2 * 1024 * 1024) {
                    $error = "Ukuran foto maksimal 2MB.";
                } else {
                    $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                    $new_name = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $target_dir = __DIR__ . '/uploads/';
                    if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
                    $target_file = $target_dir . $new_name;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                        $foto = 'uploads/' . $new_name;
                    } else {
                        $error = "Gagal mengunggah foto.";
                    }
                }
            }

            // ========== SIMPAN KE DATABASE ==========
            if (empty($error)) {
                $_SESSION['identitas_submit_count']++;

                $nama_jabatan_str = ($status === 'pengurus') ? implode(',', $jabatan_arr) : null;
                $pw_tingkat0_save = ($tingkat_status === 0) ? $pw_tingkat0 : null;
                $pin_save = ($tingkat_status === 0) ? $pin : null;

                // 1. INSERT KE indentitas_lengkap
                $stmt = $conn->prepare("INSERT INTO indentitas_lengkap 
                    (nim, nama_lengkap, email, telepon, jurusan, semester, kelompok, status_jabatan, nama_jabatan, tingkat_status, password, konfirmasi_password, pw_tingkat0, pin, foto, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0)");
                $stmt->bind_param("sssssiiisssssss", 
                    $nim, $nama, $email, $telepon, $jurusan, $semester, $kelompok, 
                    $status, $nama_jabatan_str, $tingkat_status, $password, $konfirmasi, 
                    $pw_tingkat0_save, $pin_save, $foto);

                if ($stmt->execute()) {
                    $id_lengkap = $stmt->insert_id;

                    // 2. INSERT KE indentitas_singkat (ringkasan)
                    $stmt2 = $conn->prepare("INSERT INTO indentitas_singkat 
                        (nim, nama_lengkap, status_jabatan, nama_jabatan, tingkat_status, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus, total_poin, id_lengkap) 
                        VALUES (?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, ?)");
                  $stmt2->bind_param("ssssii", $nim, $nama, $status, $nama_jabatan_str, $tingkat_status, $id_lengkap);
                    
                    if ($stmt2->execute()) {
                        // Logging
                        $log_msg = date('Y-m-d H:i:s') . " | INSERT | NIM: $nim | Nama: $nama | IP: {$_SERVER['REMOTE_ADDR']}\n";
                        file_put_contents('identitas.log', $log_msg, FILE_APPEND);

                        // ** TENTUKAN REDIRECT BERDASARKAN SESI LOGIN YANG SEDANG AKTIF **
                        if (isset($_SESSION['user_id'])) {
                            // Sudah login, arahkan ke dashboard pengguna yang sedang login
                            $redirect = '';
                            switch ($_SESSION['tingkat']) {
                                case 0: $redirect = "dasboard_superadmin_tingkat0_vvip.php?token=" . $_SESSION['dashboard_token']; break;
                                case 1: $redirect = "dasbord_superadmin.php?token=" . $_SESSION['dashboard_token']; break;
                                case 2: $redirect = "dasbord_admin.php?token=" . $_SESSION['dashboard_token']; break;
                                default: $redirect = "dashboard.php?token=" . $_SESSION['dashboard_token']; break;
                            }
                        } else {
                            // Belum login, otomatis login sebagai identitas yang baru dibuat
                            $_SESSION['user_id'] = $id_lengkap;
                            $_SESSION['nim'] = $nim;
                            $_SESSION['nama'] = $nama;
                            $_SESSION['tingkat'] = $tingkat_status;
                            $token = bin2hex(random_bytes(16));
                            $_SESSION['dashboard_token'] = $token;

                            switch ($tingkat_status) {
                                case 0: $redirect = "dasboard_superadmin_tingkat0_vvip.php?token={$token}"; break;
                                case 1: $redirect = "dasbord_superadmin.php?token={$token}"; break;
                                case 2: $redirect = "dasbord_admin.php?token={$token}"; break;
                                default: $redirect = "dashboard.php?token={$token}"; break;
                            }
                        }
                        header("Location: {$redirect}");
                        exit();
                    } else {
                        $conn->query("DELETE FROM indentitas_lengkap WHERE id = $id_lengkap");
                        $error = "Gagal menyimpan ringkasan: " . $stmt2->error;
                    }
                    $stmt2->close();
                } else {
                    $error = "Gagal menyimpan data: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Identitas - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0a0a0a; --card-bg: #141414; --border-color: #2a2a2a;
            --accent: #00d4ff; --accent2: #7b2ff7; --text-primary: #e0e0e0; --text-secondary: #aaaaaa;
        }
        [data-bs-theme="light"] {
            --bg-color: #f8f9fa; --card-bg: #ffffff; --border-color: #dee2e6;
            --accent: #0d6efd; --accent2: #6f42c1; --text-primary: #212529; --text-secondary: #6c757d;
        }
        body {
            font-family: 'Poppins', sans-serif; background-color: var(--bg-color); color: var(--text-primary);
            display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; margin: 0;
            transition: background-color 0.3s, color 0.3s;
        }
        .card {
            background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 20px;
            padding: 2rem; width: 100%; max-width: 700px; color: var(--text-primary); position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .theme-toggle, .reset-btn {
            position: absolute; top: 15px; background: transparent; border: 1px solid var(--border-color);
            color: var(--text-primary); border-radius: 50%; width: 40px; height: 40px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; transition: 0.3s;
        }
        .theme-toggle { right: 20px; }
        .reset-btn { left: 20px; }
        .theme-toggle:hover, .reset-btn:hover { background: var(--accent); color: #000; }
        .form-label { font-weight: 500; margin-bottom: 5px; }
        .form-control, .form-select {
            background-color: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: var(--text-primary);
            border-radius: 10px; padding: 10px 15px; transition: 0.3s;
        }
        [data-bs-theme="light"] .form-control, [data-bs-theme="light"] .form-select { background-color: #f8f9fa; color: #212529; }
        .form-control:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 0.2rem rgba(0,212,255,0.25); }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none; border-radius: 30px;
            padding: 12px; font-weight: 600; color: white; transition: 0.3s;
        }
        .btn-primary:hover { box-shadow: 0 0 25px rgba(0,212,255,0.7); transform: translateY(-2px); }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .btn-outline-accent {
            border: 1px solid var(--accent); color: var(--accent); background: transparent;
            border-radius: 30px; padding: 8px 15px; transition: 0.3s; font-size: 0.85rem;
        }
        .btn-outline-accent:hover { background: var(--accent); color: #000; }
        .jabatan-container {
            max-height: 200px; overflow-y: auto; border: 1px solid var(--border-color);
            border-radius: 10px; padding: 10px; background: rgba(255,255,255,0.03);
        }
        .form-check-label { cursor: pointer; }
        .password-strength { height: 5px; border-radius: 3px; margin-top: 5px; transition: width 0.3s; }
        .strength-weak { background: #dc3545; width: 30%; }
        .strength-medium { background: #ffc107; width: 60%; }
        .strength-strong { background: #28a745; width: 100%; }
        .toggle-password { border: 1px solid var(--border-color); border-radius: 0 10px 10px 0; }
        .toggle-password:hover { background-color: rgba(0,212,255,0.1); }
        .progress { height: 6px; margin-bottom: 15px; border-radius: 3px; }
        .tooltip-icon { margin-left: 5px; color: var(--accent); cursor: help; font-size: 0.9rem; }
        .required-star { color: #ff6b6b; }
    </style>
</head>
<body>
<div class="card">
    <button class="reset-btn" id="resetBtn" title="Reset Form"><i class="fas fa-redo-alt"></i></button>
    <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>

    <h3 class="text-center mb-2" style="font-weight: 600;">Tambah Identitas Anggota</h3>
    <p class="text-center text-secondary mb-3"><small><span class="required-star">*</span> Wajib diisi</small></p>

    <div class="progress">
        <div class="progress-bar bg-info" id="formProgressBar" style="width: 0%"></div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="identitasForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token_identitas'] ?>">

        <!-- NIM -->
        <div class="mb-3">
            <label class="form-label">NIM <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-id-card"></i></span>
                <input type="text" name="nim" id="nim" class="form-control" required maxlength="20" placeholder="Masukkan NIM" autocomplete="off" pattern="[0-9]{5,20}">
                <button class="btn btn-outline-accent" type="button" id="btnAmbilData"><i class="fas fa-download me-1"></i> Ambil Data</button>
            </div>
            <div id="nimFeedback" class="small mt-1"></div>
            <div id="nimHistory" class="small mt-1"></div>
        </div>

        <!-- Nama Lengkap -->
        <div class="mb-3">
            <label class="form-label">Nama Lengkap <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-user"></i></span>
                <input type="text" name="nama" id="nama" class="form-control" required placeholder="Nama lengkap">
            </div>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label class="form-label">Email <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" id="email" class="form-control" required placeholder="email@example.com">
            </div>
        </div>

        <!-- Telepon -->
        <div class="mb-3">
            <label class="form-label">Telepon <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-phone"></i></span>
                <input type="text" name="telepon" id="telepon" class="form-control" required placeholder="08xxxxxx" pattern="[0-9+]{10,15}">
            </div>
        </div>

        <!-- Jurusan -->
        <div class="mb-3">
            <label class="form-label">Jurusan <span class="required-star">*</span></label>
            <select name="jurusan" id="jurusan" class="form-select" required>
                <option value="">-- Pilih --</option>
                <option>Arsitektur</option><option>Manajemen</option><option>Pelayaran</option>
                <option>Informatika</option><option>Hukum</option><option>Keperawatan</option><option>Kebidanan</option>
            </select>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Semester <span class="required-star">*</span></label>
                <select name="semester" id="semester" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <?php for($i=1;$i<=12;$i++): ?><option value="<?=$i?>">Semester <?=$i?></option><?php endfor; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Kelompok <span class="required-star">*</span></label>
                <select name="kelompok" id="kelompok" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <?php for($i=1;$i<=12;$i++): ?><option value="<?=$i?>">Kelompok <?=$i?></option><?php endfor; ?>
                </select>
            </div>
        </div>

        <!-- Status Jabatan -->
        <div class="mb-3">
            <label class="form-label">Status Jabatan <span class="required-star">*</span></label>
            <select name="status_jabatan" id="status_jabatan" class="form-select" required>
                <option value="">-- Pilih --</option>
                <option value="anggota">Anggota</option>
                <option value="pengurus">Pengurus</option>
            </select>
        </div>

        <!-- Jabatan -->
        <div id="div_jabatan" style="display:none;" class="mb-3">
            <label class="form-label">Pilih Jabatan (maks.5) <span class="required-star">*</span></label>
            <div class="jabatan-container">
                <?php foreach($daftar_jabatan as $jab): ?>
                <div class="form-check">
                    <input class="form-check-input jabatan-check" type="checkbox" name="jabatan[]" value="<?=$jab?>" id="jab_<?=str_replace(' ','_',$jab)?>">
                    <label class="form-check-label" for="jab_<?=str_replace(' ','_',$jab)?>"><?=$jab?></label>
                </div>
                <?php endforeach; ?>
            </div>
            <small class="text-secondary">Maksimal 5 jabatan.</small>
            <div class="mt-2"><small>Level terdeteksi: <strong id="detectedLevel" class="text-info">-</strong> <span id="levelBadge" class="badge"></span></small></div>
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label">Password <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" id="password" class="form-control" required minlength="8">
                <button type="button" class="btn btn-outline-accent toggle-password" data-target="password"><i class="fas fa-eye"></i></button>
                <button type="button" class="btn btn-outline-accent" id="btnGenPass"><i class="fas fa-magic"></i></button>
            </div>
            <div class="password-strength" id="passwordStrength"></div>
        </div>
        <div class="mb-3">
            <label class="form-label">Konfirmasi Password <span class="required-star">*</span></label>
            <div class="input-group">
                <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-lock"></i></span>
                <input type="password" name="konfirmasi_password" id="konfirmasi_password" class="form-control" required minlength="8">
                <button type="button" class="btn btn-outline-accent toggle-password" data-target="konfirmasi_password"><i class="fas fa-eye"></i></button>
            </div>
        </div>

        <!-- Khusus Ketua -->
        <div id="div_ketua" style="display:none;">
            <div class="mb-3">
                <label class="form-label">Password Tingkat 0 <span class="required-star">*</span></label>
                <div class="input-group">
                    <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-shield-alt"></i></span>
                    <input type="password" name="pw_tingkat0" class="form-control">
                    <button type="button" class="btn btn-outline-accent toggle-password" data-target="pw_tingkat0"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">PIN Khusus <span class="required-star">*</span></label>
                <div class="input-group">
                    <span class="input-group-text" style="background:transparent;border:1px solid var(--border-color);color:var(--text-primary)"><i class="fas fa-key"></i></span>
                    <input type="password" name="pin" class="form-control">
                    <button type="button" class="btn btn-outline-accent toggle-password" data-target="pin"><i class="fas fa-eye"></i></button>
                </div>
            </div>
        </div>

        <!-- Upload Foto -->
        <div class="mb-3">
            <label class="form-label">Foto Profil <small class="text-secondary">(PNG/JPG/SVG/GIF, maks 2MB)</small></label>
            <input type="file" name="foto" id="fotoInput" class="form-control" accept="image/png,image/jpeg,image/svg+xml,image/gif">
            <div id="fotoPreview" class="mt-2 text-center"></div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                <i class="fas fa-save me-2"></i>Simpan Identitas
            </button>
        </div>
    </form>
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
    function updateThemeIcon(theme) { themeToggle.querySelector('i').className = theme==='dark' ? 'fas fa-sun' : 'fas fa-moon'; }

    // Toggle password
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            if (target.type === 'password') { target.type = 'text'; icon.classList.replace('fa-eye','fa-eye-slash'); }
            else { target.type = 'password'; icon.classList.replace('fa-eye-slash','fa-eye'); }
        });
    });

    // Level detection
    const levelMapping = { 'Ketua':0, 'Divisi Pengembang':1, 'Ketua Divisi Pengembang':1 };
    const levelNames = {0:'VVIP',1:'Super Admin',2:'Admin',3:'Anggota'};
    const statusSelect = document.getElementById('status_jabatan');
    const divJabatan = document.getElementById('div_jabatan');
    const divKetua = document.getElementById('div_ketua');
    const jabatanChecks = document.querySelectorAll('.jabatan-check');
    const detectedLevelSpan = document.getElementById('detectedLevel');
    const levelBadge = document.getElementById('levelBadge');

    function updateLevelDetection() {
        if (statusSelect.value !== 'pengurus') { detectedLevelSpan.textContent='-'; levelBadge.textContent=''; return; }
        const checked = document.querySelectorAll('.jabatan-check:checked');
        if (checked.length === 0) { detectedLevelSpan.textContent='Pilih jabatan'; levelBadge.textContent=''; return; }
        let minLevel = 3;
        checked.forEach(cb => { const lvl = levelMapping[cb.value] !== undefined ? levelMapping[cb.value] : 2; if (lvl < minLevel) minLevel = lvl; });
        detectedLevelSpan.textContent = minLevel;
        levelBadge.textContent = levelNames[minLevel];
        levelBadge.className = 'badge bg-' + (minLevel===0?'warning':(minLevel===1?'info':(minLevel===2?'secondary':'light')));
        if (minLevel === 0) {
            divKetua.style.display = 'block';
            document.querySelector('input[name="pw_tingkat0"]').required = true;
            document.querySelector('input[name="pin"]').required = true;
        } else {
            divKetua.style.display = 'none';
            document.querySelector('input[name="pw_tingkat0"]').required = false;
            document.querySelector('input[name="pin"]').required = false;
        }
    }
    statusSelect.addEventListener('change', function() {
        if (this.value === 'pengurus') divJabatan.style.display = 'block';
        else { divJabatan.style.display = 'none'; divKetua.style.display = 'none'; jabatanChecks.forEach(cb=>cb.checked=false); updateLevelDetection(); }
    });
    jabatanChecks.forEach(cb => cb.addEventListener('change', function() {
        if (document.querySelectorAll('.jabatan-check:checked').length > 5) { this.checked = false; alert('Maksimal 5 jabatan.'); }
        updateLevelDetection();
    }));

    // Password strength
    document.getElementById('password').addEventListener('input', function() {
        const val = this.value;
        const strengthDiv = document.getElementById('passwordStrength');
        let strength = 0;
        if (val.length >= 8) strength++;
        if (val.match(/[a-z]/) && val.match(/[A-Z]/)) strength++;
        if (val.match(/\d/)) strength++;
        if (val.match(/[^a-zA-Z\d]/)) strength++;
        strengthDiv.className = 'password-strength';
        if (strength <= 1) strengthDiv.classList.add('strength-weak');
        else if (strength === 2 || strength === 3) strengthDiv.classList.add('strength-medium');
        else strengthDiv.classList.add('strength-strong');
        updateProgress();
    });

    // Progress bar
    function updateProgress() {
        const fields = ['nim','nama','email','telepon','jurusan','semester','kelompok','password','konfirmasi_password'];
        let filled = fields.filter(id => document.getElementById(id)?.value.trim() !== '').length;
        document.getElementById('formProgressBar').style.width = Math.round((filled/fields.length)*100) + '%';
    }
    document.querySelectorAll('input, select').forEach(el => el.addEventListener('input', updateProgress));

    // Auto-save draft
    const formFields = ['nim','nama','email','telepon','password','konfirmasi_password','pw_tingkat0','pin'];
    function saveDraft() {
        const draft = {};
        formFields.forEach(id => { if(document.getElementById(id)) draft[id] = document.getElementById(id).value; });
        draft['jurusan'] = document.getElementById('jurusan').value;
        draft['semester'] = document.getElementById('semester').value;
        draft['kelompok'] = document.getElementById('kelompok').value;
        draft['status_jabatan'] = document.getElementById('status_jabatan').value;
        localStorage.setItem('identitas_draft', JSON.stringify(draft));
    }
    window.addEventListener('beforeunload', saveDraft);
    const draft = JSON.parse(localStorage.getItem('identitas_draft') || '{}');
    Object.keys(draft).forEach(key => { if(document.getElementById(key)) document.getElementById(key).value = draft[key]; });
    updateProgress();

    // Riwayat NIM
    function saveNimHistory(nim) {
        if (!nim || nim.length<5) return;
        let history = JSON.parse(localStorage.getItem('nim_history') || '[]');
        history = history.filter(h => h !== nim);
        history.unshift(nim);
        history = history.slice(0,5);
        localStorage.setItem('nim_history', JSON.stringify(history));
        displayNimHistory();
    }
    function displayNimHistory() {
        const history = JSON.parse(localStorage.getItem('nim_history') || '[]');
        const div = document.getElementById('nimHistory');
        if (history.length) {
            div.innerHTML = '<small>Riwayat: ' + history.map(h => `<a href="#" class="nim-history-link" data-nim="${h}">${h}</a>`).join(', ') + '</small>';
            document.querySelectorAll('.nim-history-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('nim').value = this.dataset.nim;
                    document.getElementById('nim').dispatchEvent(new Event('input'));
                });
            });
        }
    }
    displayNimHistory();

    // Validasi NIM realtime
    let nimCheckTimeout;
    const nimInput = document.getElementById('nim');
    const nimFeedback = document.getElementById('nimFeedback');
    const submitBtn = document.getElementById('submitBtn');
    let nimAvailable = true;
    nimInput.addEventListener('input', function() {
        clearTimeout(nimCheckTimeout);
        const nim = this.value.trim();
        if (nim.length < 5) { nimFeedback.innerHTML=''; submitBtn.disabled=false; nimAvailable=true; return; }
        nimCheckTimeout = setTimeout(() => {
            fetch('check_nim_identitas.php?nim=' + encodeURIComponent(nim))
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'exists') {
                        nimFeedback.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> NIM sudah terdaftar!</span>';
                        submitBtn.disabled = true; nimAvailable = false;
                    } else if (data.status === 'rate_limited') {
                        nimFeedback.innerHTML = '<span class="text-warning">Terlalu banyak permintaan.</span>';
                        submitBtn.disabled = false;
                    } else {
                        nimFeedback.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> NIM tersedia.</span>';
                        submitBtn.disabled = false; nimAvailable = true;
                    }
                }).catch(()=>{});
        }, 800);
    });
    nimInput.addEventListener('blur', function() {
        if (this.value.trim().length>=5 && nimAvailable) saveNimHistory(this.value.trim());
    });

    // Ambil data dari akun
    document.getElementById('btnAmbilData').addEventListener('click', function() {
        const nim = nimInput.value.trim();
        if (!nim) { alert('Masukkan NIM terlebih dahulu.'); return; }
        fetch('get_akun_by_nim.php?nim=' + encodeURIComponent(nim))
            .then(res => res.json())
            .then(data => {
                if (data.status === 'found') {
                    document.getElementById('nama').value = data.nama || '';
                    document.getElementById('email').value = data.email || '';
                    document.getElementById('telepon').value = data.telepon || '';
                    document.getElementById('jurusan').value = data.jurusan || '';
                    document.getElementById('semester').value = data.semester || '';
                    updateProgress(); saveDraft();
                } else { alert('NIM tidak ditemukan di database akun.'); }
            }).catch(() => alert('Gagal menghubungi server.'));
    });

    // Preview foto
    document.getElementById('fotoInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const preview = document.getElementById('fotoPreview');
        preview.innerHTML = '';
        if (file) {
            if (file.size > 2*1024*1024) { alert('Ukuran file terlalu besar. Maks 2MB.'); this.value=''; return; }
            const reader = new FileReader();
            reader.onload = e => preview.innerHTML = `<img src="${e.target.result}" style="max-width:150px;border-radius:10px;margin-top:10px;border:2px solid var(--accent);">`;
            reader.readAsDataURL(file);
        }
    });

    // Double submit prevention
    const form = document.getElementById('identitasForm');
    form.addEventListener('submit', function(e) {
        if (submitBtn.disabled) { e.preventDefault(); return; }
        if (!nimAvailable) { e.preventDefault(); alert('NIM sudah terdaftar. Gunakan NIM lain.'); return; }
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
        localStorage.removeItem('identitas_draft');
    });

    // Reset form
    document.getElementById('resetBtn').addEventListener('click', function() {
        if (confirm('Reset seluruh form?')) {
            form.reset();
            jabatanChecks.forEach(cb=>cb.checked=false);
            divJabatan.style.display='none'; divKetua.style.display='none';
            updateLevelDetection(); updateProgress();
            nimFeedback.innerHTML=''; document.getElementById('fotoPreview').innerHTML='';
            localStorage.removeItem('identitas_draft');
            submitBtn.disabled=false; submitBtn.innerHTML='<i class="fas fa-save me-2"></i>Simpan Identitas';
        }
    });

    if (document.querySelector('.alert-danger')) document.querySelector('.alert-danger').scrollIntoView({behavior:'smooth'});
    updateProgress();
</script>
</body>
</html>