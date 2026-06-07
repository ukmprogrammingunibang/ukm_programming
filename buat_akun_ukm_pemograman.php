<?php
session_start();
require_once 'koneksi.php';

// ===================== KONFIGURASI =====================
$csrf_token_key = 'csrf_token';
if (empty($_SESSION[$csrf_token_key])) {
    $_SESSION[$csrf_token_key] = bin2hex(random_bytes(32));
}

// Mapping jabatan ke tingkat_status
$jabatan_to_level = [
    'Owner' => 0,
    'Ketua' => 0,
    'VVIP' => 0,
    'Dekan' => 0,
    'Divisi Pengembang' => 1,
    'Wakil Ketua' => 2,
    'Sekretaris' => 2,
    'Bendahara' => 2,
    'Koordinator Kelompok' => 2,
    'PJ Kelompok' => 2,
    'Asisten PJ' => 2,
    'Divisi Humas' => 2,
    'Divisi Komunikasi Digital' => 2,
    'Divisi PSDM' => 2,
    'Divisi Pengmas' => 2
];

$error = '';
$success = '';

// ===================== PROSES FORM =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Validasi CSRF ---
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION[$csrf_token_key], $_POST['csrf_token'])) {
        $error = "Token keamanan tidak valid. Muat ulang halaman.";
    } else {
        // --- Ambil & bersihkan input ---
        $nama           = trim($_POST['nama'] ?? '');
        $nim            = trim($_POST['nim'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $telepon        = trim($_POST['telepon'] ?? '');
        $jurusan        = trim($_POST['jurusan'] ?? '');
        $semester       = trim($_POST['semester'] ?? '');
        $status_jabatan = $_POST['status_jabatan'] ?? '';
        $pw             = $_POST['pw'] ?? '';
        $konfirmasi_pw  = $_POST['konfirmasi_pw'] ?? '';
        $pw_tingkat0    = $_POST['pw_tingkat0'] ?? '';
        $pin            = $_POST['pin'] ?? '';
        $jabatan_list   = $_POST['jabatan'] ?? [];

        // Validasi wajib
        if (empty($nama) || empty($nim) || empty($email) || empty($pw) || empty($konfirmasi_pw)) {
            $error = "Mohon lengkapi semua data wajib (Nama, NIM, Email, Password, Konfirmasi).";
        } elseif ($pw !== $konfirmasi_pw) {
            $error = "Password dan konfirmasi tidak cocok.";
        } elseif (!in_array($status_jabatan, ['anggota', 'pengurus'])) {
            $error = "Pilih status jabatan yang valid.";
        } else {
            // --- Tentukan tingkat & nama_jabatan ---
            $tingkat = 3; // default
            $nama_jabatan_simpan = '';

            if ($status_jabatan === 'anggota') {
                $tingkat = 3;
                $nama_jabatan_simpan = 'Anggota';
                if (!empty($pw_tingkat0) || !empty($pin)) {
                    $error = "Anggota tidak boleh mengisi Password Tingkat 0 atau PIN.";
                }
            } else { // pengurus
                if (empty($jabatan_list)) {
                    $error = "Pilih minimal satu jabatan untuk pengurus.";
                } else {
                    $valid = true;
                    $levels = [];
                    foreach ($jabatan_list as $jab) {
                        if (!array_key_exists($jab, $jabatan_to_level)) {
                            $error = "Jabatan '$jab' tidak dikenali.";
                            $valid = false;
                            break;
                        }
                        $levels[] = $jabatan_to_level[$jab];
                    }
                    if ($valid) {
                        $tingkat = min($levels);
                        $nama_jabatan_simpan = implode(',', $jabatan_list);
                    }
                }

                if ($tingkat === 0) {
                    if (empty($pw_tingkat0) || empty($pin)) {
                        $error = "Untuk jabatan level VVIP, Password Tingkat 0 dan PIN wajib diisi.";
                    }
                } else {
                    if (!empty($pw_tingkat0) || !empty($pin)) {
                        $error = "Hanya level VVIP yang boleh mengisi Password Tingkat 0 dan PIN.";
                    }
                }
            }
        }

        // --- Validasi NIM unik ---
        if (empty($error)) {
            $stmt = $conn->prepare("SELECT id FROM akun WHERE nim = ?");
            $stmt->bind_param("s", $nim);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = "NIM sudah terdaftar. Gunakan NIM lain.";
            }
            $stmt->close();
        }

        // --- Upload Foto Profil (opsional) ---
        $foto_profil = null;
        if (empty($error) && isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/svg+xml', 'image/gif'];
            $file_tmp = $_FILES['foto']['tmp_name'];
            $file_type = mime_content_type($file_tmp); // cek MIME asli
            $file_size = $_FILES['foto']['size'];
            $max_size = 2 * 1024 * 1024; // 2MB

            if (!in_array($file_type, $allowed_types)) {
                $error = "Format foto tidak didukung (hanya JPG, PNG, SVG, GIF).";
            } elseif ($file_size > $max_size) {
                $error = "Ukuran foto maksimal 2MB.";
            } else {
                $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                $new_name = $nim . '_' . time() . '.' . $ext;
                $target_dir = __DIR__ . '/uploads/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $target_file = $target_dir . $new_name;
                if (move_uploaded_file($file_tmp, $target_file)) {
                    $foto_profil = 'uploads/' . $new_name;
                } else {
                    $error = "Gagal mengunggah foto.";
                }
            }
        }

        // --- Simpan ke database ---
        if (empty($error)) {
            // Siapkan data dengan tipe yang tepat
            $semester_int = $semester !== '' ? (int)$semester : null;
            $pw_tingkat0_save = ($tingkat === 0) ? $pw_tingkat0 : null;
            $pin_save = ($tingkat === 0) ? $pin : null;

            $stmt = $conn->prepare(
                "INSERT INTO akun (nim, nama, email, telepon, jurusan, semester, status_jabatan, nama_jabatan, tingkat_status, pw, konfirmasi_pw, pw_tingkat0, pin, foto_profil) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param("ssssssssisssss",
                $nim, $nama, $email, $telepon, $jurusan, $semester_int,
                $status_jabatan, $nama_jabatan_simpan, $tingkat,
                $pw, $konfirmasi_pw,
                $pw_tingkat0_save, $pin_save,
                $foto_profil
            );

            try {
                if ($stmt->execute()) {
                    // ** Langsung redirect ke login.php dengan pesan sukses **
                    $_SESSION[$csrf_token_key] = bin2hex(random_bytes(32));
                    header("Location: login.php?success=1");
                    exit();
                } else {
                    $error = "Gagal menyimpan akun: " . $stmt->error;
                }
            } catch (mysqli_sql_exception $e) {
                $error = "Terjadi kesalahan database: " . $e->getMessage();
            }

            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat Akun UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Poppins', sans-serif; padding: 40px 20px; }
        .card { max-width: 700px; margin: auto; border-radius: 20px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .card-header { background: #1e293b; color: white; border-radius: 20px 20px 0 0; }
        .btn-primary { border-radius: 10px; }
        .jabatan-checkboxes { max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 10px; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header text-center py-3">
        <h4>Buat Akun UKM Pemograman</h4>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" action="buat_akun_ukm_pemograman.php" id="registerForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION[$csrf_token_key] ?>">

            <div class="mb-3">
                <label class="form-label">Nama Lengkap *</label>
                <input type="text" name="nama" class="form-control" required maxlength="100">
            </div>
            <div class="mb-3">
                <label class="form-label">NIM *</label>
                <input type="text" name="nim" class="form-control" required maxlength="20">
            </div>
            <div class="mb-3">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control" required maxlength="100">
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="telepon" class="form-control" maxlength="20">
            </div>
            <div class="mb-3">
                <label class="form-label">Jurusan</label>
                <input type="text" name="jurusan" class="form-control" maxlength="50">
            </div>
            <div class="mb-3">
                <label class="form-label">Semester</label>
                <input type="number" name="semester" class="form-control" min="1" max="14">
            </div>
            <div class="mb-3">
                <label class="form-label">Status Jabatan *</label>
                <select name="status_jabatan" id="status_jabatan" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <option value="anggota">Anggota</option>
                    <option value="pengurus">Pengurus</option>
                </select>
            </div>

            <!-- Pilihan Jabatan (khusus pengurus) -->
            <div class="mb-3" id="div_jabatan" style="display:none;">
                <label class="form-label">Pilih Jabatan (bisa lebih dari satu)</label>
                <div class="jabatan-checkboxes">
                    <?php
                    $all_jabatan = [
                        'Owner', 'VVIP', 'Dekan', 'Ketua',
                        'Divisi Pengembang',
                        'Wakil Ketua', 'Sekretaris', 'Bendahara',
                        'Koordinator Kelompok', 'PJ Kelompok', 'Asisten PJ',
                        'Divisi Humas', 'Divisi Komunikasi Digital',
                        'Divisi PSDM', 'Divisi Pengmas'
                    ];
                    foreach ($all_jabatan as $jab): ?>
                        <div class="form-check">
                            <input class="form-check-input jabatan-check" type="checkbox" name="jabatan[]" value="<?= $jab ?>" id="jab_<?= str_replace(' ', '_', $jab) ?>">
                            <label class="form-check-label" for="jab_<?= str_replace(' ', '_', $jab) ?>"><?= $jab ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <small class="text-muted">Centang semua jabatan yang dipegang.</small>
            </div>

            <!-- Password Umum -->
            <div class="mb-3">
                <label class="form-label">Password *</label>
                <input type="password" name="pw" id="pw" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password *</label>
                <input type="password" name="konfirmasi_pw" class="form-control" required>
            </div>

            <!-- Khusus Level 0 -->
            <div id="div_tingkat0" style="display:none;">
                <div class="alert alert-warning">Untuk jabatan VVIP, isi tambahan berikut:</div>
                <div class="mb-3">
                    <label class="form-label">Password Tingkat 0 *</label>
                    <input type="password" name="pw_tingkat0" class="form-control" id="pw_tingkat0">
                </div>
                <div class="mb-3">
                    <label class="form-label">PIN Khusus *</label>
                    <input type="password" name="pin" class="form-control" id="pin">
                </div>
            </div>

            <!-- Upload Foto -->
            <div class="mb-3">
                <label class="form-label">Foto Profil (opsional, max 2MB, JPG/PNG/SVG/GIF)</label>
                <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/svg+xml,image/gif">
            </div>

            <button type="submit" class="btn btn-primary w-100" id="submit_btn">Buat Akun</button>
        </form>
        <div class="mt-3 text-center">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</div>

<script>
    // ========================
    // Fungsi Show/Hide Jabatan
    // ========================
    const statusSelect = document.getElementById('status_jabatan');
    const divJabatan = document.getElementById('div_jabatan');
    const divTingkat0 = document.getElementById('div_tingkat0');
    const pwTingkat0 = document.getElementById('pw_tingkat0');
    const pin = document.getElementById('pin');
    const jabatanChecks = document.querySelectorAll('.jabatan-check');

    function isVvipSelected() {
        let vvip = false;
        document.querySelectorAll('.jabatan-check:checked').forEach(cb => {
            if (['Owner', 'VVIP', 'Dekan', 'Ketua'].includes(cb.value)) {
                vvip = true;
            }
        });
        return vvip;
    }

    function toggleFields() {
        if (statusSelect.value === 'pengurus') {
            divJabatan.style.display = 'block';
            if (isVvipSelected()) {
                divTingkat0.style.display = 'block';
                pwTingkat0.required = true;
                pin.required = true;
            } else {
                divTingkat0.style.display = 'none';
                pwTingkat0.required = false;
                pin.required = false;
            }
        } else {
            divJabatan.style.display = 'none';
            divTingkat0.style.display = 'none';
            pwTingkat0.required = false;
            pin.required = false;
            jabatanChecks.forEach(cb => cb.checked = false);
        }
    }

    statusSelect.addEventListener('change', toggleFields);
    jabatanChecks.forEach(cb => {
        cb.addEventListener('change', function() {
            if (statusSelect.value === 'pengurus') {
                toggleFields();
            }
        });
    });

    // Validasi client-side tambahan
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const status = statusSelect.value;
        if (status === 'pengurus') {
            const checked = document.querySelectorAll('.jabatan-check:checked');
            if (checked.length === 0) {
                alert('Anda harus memilih minimal satu jabatan sebagai pengurus.');
                e.preventDefault();
            }
        }
    });

    // ========================
    // INACTIVITY TIMER (10 detik)
    // ========================
    let inactivityTimer;

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(function() {
            // Redirect ke login.php setelah 10 detik tanpa aktivitas
            window.location.href = 'login.php';
        }, 10000); // 10.000 ms = 10 detik
    }

    // Event yang menandakan aktivitas pengguna
    ['mousemove', 'keydown', 'scroll', 'click', 'touchstart'].forEach(event => {
        window.addEventListener(event, resetInactivityTimer);
    });

    // Mulai timer saat halaman dimuat
    resetInactivityTimer();
</script>
</body>
</html>