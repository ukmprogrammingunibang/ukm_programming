<?php
session_start();
require_once 'koneksi.php';

// ===================== KONFIGURASI KEAMANAN =====================
$max_attempts = 3;
$cooldown_seconds = 30;

$attempt_key = 'login_attempts';
$last_attempt_key = 'last_attempt_time';
$csrf_token_key = 'csrf_token';

// ===================== 1. PROTEKSI BRUTE-FORCE =====================
$cooldown_error = null;
if (isset($_SESSION[$last_attempt_key], $_SESSION[$attempt_key]) && $_SESSION[$attempt_key] >= $max_attempts) {
    $time_left = $cooldown_seconds - (time() - $_SESSION[$last_attempt_key]);
    if ($time_left > 0) {
        $cooldown_error = "Terlalu banyak percobaan. Silakan coba lagi dalam <span id='countdown'>{$time_left}</span> detik.";
    } else {
        unset($_SESSION[$attempt_key], $_SESSION[$last_attempt_key]);
    }
}

// ===================== 2. CSRF TOKEN =====================
if (empty($_SESSION[$csrf_token_key])) {
    $_SESSION[$csrf_token_key] = bin2hex(random_bytes(32));
}

// ===================== 3. TOMBOL MASUK DASHBOARD (SESI AKTIF) =====================
$show_dashboard_button = false;
$dashboard_url = '';
if (isset($_SESSION['user_id'], $_SESSION['dashboard_token'])) {
    $show_dashboard_button = true;
    $level = $_SESSION['tingkat'] ?? 3;
    switch ($level) {
        case 0: $target = 'dasboard_superadmin_tingkat0_vvip.php'; break;
        case 1: $target = 'dasbord_superadmin.php'; break;
        case 2: $target = 'dasbord_admin.php'; break;
        default: $target = 'dashboard.php'; break;
    }
    $dashboard_url = $target . '?token=' . $_SESSION['dashboard_token'];
}

// ===================== 4. COOKIE REMEMBER ME =====================
$remembered_nim = '';
if (isset($_COOKIE['remember_nim'])) {
    $remembered_nim = htmlspecialchars($_COOKIE['remember_nim']);
}

$error = '';

// ===================== 5. PROSES LOGIN =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- 5a. Validasi CSRF ---
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION[$csrf_token_key], $_POST['csrf_token'])) {
        $error = "Token keamanan tidak valid. Silakan muat ulang halaman.";
    } elseif ($cooldown_error) {
        $error = $cooldown_error;
    } else {
        $nim = $_POST['nim'] ?? '';

        $stmt = $conn->prepare("SELECT * FROM akun WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $error = "NIM tidak terdaftar.";
        } else {
            $user = $result->fetch_assoc();
            $level = (int)$user['tingkat_status'];

            $pw = $_POST['password'] ?? '';
            $konfirmasi = $_POST['konfirmasi_password'] ?? '';

            if ($pw !== $konfirmasi) {
                $error = "Password dan konfirmasi tidak cocok.";
            } elseif ($user['pw'] !== $pw) {
                $error = "Password salah.";
            } else {
                if ($level === 0) {
                    $pw0 = $_POST['password_tingkat0'] ?? '';
                    $pin = $_POST['pin'] ?? '';
                    if ($user['pw_tingkat0'] !== $pw0 || $user['pin'] !== $pin) {
                        $error = "Password tingkat 0 atau PIN salah.";
                    }
                }
            }

            if (!empty($error) && $error !== $cooldown_error) {
                $_SESSION[$attempt_key] = ($_SESSION[$attempt_key] ?? 0) + 1;
                $_SESSION[$last_attempt_key] = time();
            }

            if (empty($error)) {
                // --- LOGIN SUKSES ---
                unset($_SESSION[$attempt_key], $_SESSION[$last_attempt_key]);
                session_regenerate_id(true);

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['nim']       = $user['nim'];
                $_SESSION['nama']      = $user['nama'];
                $_SESSION['username']  = $user['nama'];
                $_SESSION['tingkat']   = $level;
                $_SESSION['illegal_attempts'] = 0;

                // Token abadi (tidak expired)
                $personal_token = bin2hex(random_bytes(32));
                // Simpan ke database (token_expired = NULL, berlaku selamanya)
                $update_stmt = $conn->prepare("UPDATE akun SET personal_token = ?, token_expired = NULL WHERE id = ?");
                $update_stmt->bind_param("si", $personal_token, $user['id']);
                $update_stmt->execute();
                $update_stmt->close();

                // Simpan token di session → dashboard akan membandingkan ini
                $_SESSION['dashboard_token'] = $personal_token;
                $token = $personal_token;   // untuk dikirim ke URL

                $_SESSION[$csrf_token_key] = bin2hex(random_bytes(32));

                if (isset($_POST['remember'])) {
                    setcookie('remember_nim', $user['nim'], time() + (86400 * 30), "/", "", false, true);
                } else {
                    setcookie('remember_nim', '', time() - 3600, "/");
                }

                // Logging
                $log = date('Y-m-d H:i:s') . " | SUKSES | NIM: {$user['nim']} | IP: {$_SERVER['REMOTE_ADDR']}\n";
                file_put_contents('login.log', $log, FILE_APPEND);

                // Arahkan ke dashboard sesuai level
                $target_file = '';
                switch ($level) {
                    case 0: $target_file = 'dasboard_superadmin_tingkat0_vvip.php'; break;
                    case 1: $target_file = 'dasbord_superadmin.php'; break;
                    case 2: $target_file = 'dasbord_admin.php'; break;
                    default: $target_file = 'dashboard.php'; break;
                }

                if (file_exists(__DIR__ . '/' . $target_file)) {
                    $redirect = "{$target_file}?token={$token}";
                } else {
                    $_SESSION['fallback_reason'] = "Dashboard khusus tidak tersedia, dialihkan ke dashboard umum.";
                    $redirect = "dashboard.php?token={$token}&fallback=1";
                }

                header("Location: {$redirect}");
                exit();
            } else {
                $log = date('Y-m-d H:i:s') . " | GAGAL | NIM: {$nim} | Alasan: {$error} | IP: {$_SERVER['REMOTE_ADDR']}\n";
                file_put_contents('login.log', $log, FILE_APPEND);
            }
        }
        $stmt->close();
    }
}

// Pesan sukses dari registrasi
$success_message = '';
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success_message = "Akun berhasil dibuat! Silakan login.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - UKM Pemograman</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh; margin: 0; padding: 20px;
        }
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .login-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border-radius: 24px; padding: 2.5rem; width: 100%; max-width: 460px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.3); color: #fff;
            animation: fadeInUp 0.8s ease;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-card h3 { font-weight: 700; margin-bottom: 1.5rem; text-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .step { display: none; }
        .step.active { display: block; animation: fadeStep 0.4s ease; }
        @keyframes fadeStep {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .form-control {
            background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.5);
            color: #fff; border-radius: 12px; padding: 12px 16px;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.7); }
        .form-control:focus {
            background: rgba(255,255,255,0.3); border-color: #fff;
            box-shadow: 0 0 0 0.25rem rgba(255,255,255,0.25); color: #fff;
        }
        .input-group-text {
            background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.5);
            color: #fff; cursor: pointer; border-radius: 0 12px 12px 0;
        }
        .input-group .form-control { border-radius: 12px 0 0 12px; }
        .btn {
            border-radius: 12px; padding: 12px; font-weight: 600;
            transition: all 0.3s; letter-spacing: 0.5px;
        }
        .btn-primary {
            background: rgba(255,255,255,0.25); border: 1px solid rgba(255,255,255,0.6);
        }
        .btn-primary:hover {
            background: rgba(255,255,255,0.4); transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .btn-success {
            background: linear-gradient(135deg, #00b4db, #0083b0); border: none;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #0083b0, #00b4db);
            transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }
        .btn-dashboard {
            background: linear-gradient(135deg, #ffd700, #ff8c00);
            border: none;
            color: #000;
            font-weight: 700;
            padding: 14px;
            border-radius: 12px;
            text-align: center;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
            margin-bottom: 15px;
        }
        .btn-dashboard:hover {
            box-shadow: 0 0 20px rgba(255,215,0,0.7);
            transform: scale(1.02);
            color: #000;
        }
        .alert { border-radius: 12px; font-size: 0.9rem; }
        .toggle-password { cursor: pointer; }
        .spinner-border { width: 1.2rem; height: 1.2rem; vertical-align: middle; }
        .login-illustration { width: 80px; margin-bottom: 1rem; }
        @media (max-width: 500px) { .login-card { padding: 1.5rem; } }
    </style>
</head>
<body>
<div class="login-card">
    <div class="text-center">
        <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4'%3E%3C/path%3E%3Cpolyline points='10 17 15 12 10 7'%3E%3C/polyline%3E%3Cline x1='15' y1='12' x2='3' y2='12'%3E%3C/line%3E%3C/svg%3E" alt="Login" class="login-illustration">
    </div>
    <h3 class="text-center">Login UKM Pemograman</h3>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?= $success_message ?></div>
    <?php endif; ?>

    <!-- TOMBOL MASUK DASHBOARD (MUNCUL HANYA JIKA SESI AKTIF) -->
    <?php if ($show_dashboard_button): ?>
        <a href="<?= $dashboard_url ?>" class="btn-dashboard">
            🚀 Masuk ke Dashboard Anda
        </a>
        <a href="logout.php" class="btn btn-sm btn-outline-light w-100 mb-3">Logout</a>
        <hr style="border-color: rgba(255,255,255,0.3);">
        <p class="text-center text-white-50">atau login dengan akun lain</p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" id="errorBox"><?= $error ?></div>
    <?php endif; ?>

    <!-- Step 1: NIM -->
    <div id="step1" class="step active">
        <div class="mb-3">
            <label class="form-label">NIM</label>
            <input type="text" class="form-control" id="nim_input" placeholder="Masukkan NIM" value="<?= $remembered_nim ?>" autofocus>
        </div>
        <button class="btn btn-primary w-100" id="btn_cek_nim">
            <span id="btn_text">Cek NIM</span>
            <span id="btn_spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
        </button>
        <div id="nim_feedback" class="mt-3"></div>
        <div class="mt-3 text-center">
            <a href="index.php" class="text-white">← Kembali ke Beranda</a>
        </div>
    </div>

    <!-- Step 2: Form Login -->
    <div id="step2" class="step">
        <form method="POST" action="login.php" id="loginForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION[$csrf_token_key] ?>">
            <input type="hidden" name="nim" id="hidden_nim">
            <input type="hidden" name="tingkat_status" id="tingkat_status">

            <div class="mb-3" id="welcome_message" style="display:none;">
                <div class="alert alert-light text-dark">👋 Selamat datang, <strong id="nama_user"></strong></div>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" name="password" id="password" placeholder="Password" required>
                    <span class="input-group-text toggle-password" data-target="password">👁️</span>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" name="konfirmasi_password" id="konfirmasi_password" placeholder="Ulangi Password" required>
                    <span class="input-group-text toggle-password" data-target="konfirmasi_password">👁️</span>
                </div>
            </div>

            <div id="tingkat0_fields" style="display:none;">
                <div class="mb-3">
                    <label class="form-label">Password Tingkat 0</label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="password_tingkat0" id="password_tingkat0">
                        <span class="input-group-text toggle-password" data-target="password_tingkat0">👁️</span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">PIN Khusus</label>
                    <div class="input-group">
                        <input type="password" class="form-control" name="pin" id="pin">
                        <span class="input-group-text toggle-password" data-target="pin">👁️</span>
                    </div>
                </div>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" <?= $remembered_nim ? 'checked' : '' ?>>
                <label class="form-check-label" for="remember">Ingat NIM saya</label>
            </div>

            <button type="submit" class="btn btn-success w-100" id="submit_btn">
                <span id="submit_text">Masuk 🚀</span>
                <span id="submit_spinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
            </button>
        </form>
        <div class="mt-3 text-center">
            <a href="#" onclick="resetForm()" class="text-white">← Ganti NIM</a>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.toggle-password').forEach(el => {
        el.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (input.type === 'password') { input.type = 'text'; this.textContent = '🙈'; }
            else { input.type = 'password'; this.textContent = '👁️'; }
        });
    });

    <?php if (isset($cooldown_error) && isset($time_left) && $time_left > 0): ?>
    let countdown = <?= $time_left ?>;
    const countdownEl = document.getElementById('countdown');
    const interval = setInterval(() => {
        countdown--;
        if (countdown <= 0) { clearInterval(interval); location.reload(); }
        else { countdownEl.textContent = countdown; }
    }, 1000);
    document.getElementById('step1').style.display = 'none';
    <?php endif; ?>

    document.getElementById('btn_cek_nim').addEventListener('click', function() {
        const nim = document.getElementById('nim_input').value.trim();
        if (!nim) {
            document.getElementById('nim_feedback').innerHTML = '<div class="alert alert-warning">Masukkan NIM dulu ya!</div>';
            return;
        }
        document.getElementById('btn_text').classList.add('d-none');
        document.getElementById('btn_spinner').classList.remove('d-none');
        this.disabled = true;

        fetch('check_nim.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'nim=' + encodeURIComponent(nim)
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById('btn_text').classList.remove('d-none');
            document.getElementById('btn_spinner').classList.add('d-none');
            this.disabled = false;

            if (data.status === 'found') {
                document.getElementById('step1').classList.remove('active');
                document.getElementById('step2').classList.add('active');
                document.getElementById('hidden_nim').value = nim;
                document.getElementById('tingkat_status').value = data.tingkat;
                if (data.nama) {
                    document.getElementById('welcome_message').style.display = 'block';
                    document.getElementById('nama_user').textContent = data.nama;
                }
                if (data.tingkat == 0) {
                    document.getElementById('tingkat0_fields').style.display = 'block';
                    document.getElementById('password_tingkat0').required = true;
                    document.getElementById('pin').required = true;
                } else {
                    document.getElementById('tingkat0_fields').style.display = 'none';
                    document.getElementById('password_tingkat0').required = false;
                    document.getElementById('pin').required = false;
                }
            } else if (data.status === 'rate_limited') {
                document.getElementById('nim_feedback').innerHTML = '<div class="alert alert-warning">Terlalu banyak percobaan. Silakan tunggu sebentar.</div>';
            } else {
                document.getElementById('nim_feedback').innerHTML = '<div class="alert alert-danger">NIM tidak ditemukan! Coba lagi.</div>';
            }
        })
        .catch(() => {
            document.getElementById('btn_text').classList.remove('d-none');
            document.getElementById('btn_spinner').classList.add('d-none');
            this.disabled = false;
            document.getElementById('nim_feedback').innerHTML = '<div class="alert alert-danger">Gagal terhubung ke server.</div>';
        });
    });

    function resetForm() {
        document.getElementById('step2').classList.remove('active');
        document.getElementById('step1').classList.add('active');
        document.getElementById('nim_feedback').innerHTML = '';
    }

    document.getElementById('loginForm').addEventListener('submit', function() {
        document.getElementById('submit_text').classList.add('d-none');
        document.getElementById('submit_spinner').classList.remove('d-none');
        document.getElementById('submit_btn').disabled = true;
    });
</script>
</body>
</html>