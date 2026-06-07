<?php
session_start();
require_once 'koneksi.php';

// ============ PROSES HAPUS (POST) ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Hapus satu data
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $conn->query("DELETE FROM jurusan WHERE id = $id");
        $_SESSION['message'] = 'Data jurusan berhasil dihapus.';
        header('Location: data_jurusan.php');
        exit;
    }

    // Hapus banyak data (batch)
    if (isset($_POST['action']) && $_POST['action'] === 'delete_selected' && !empty($_POST['ids'])) {
        $ids = array_map('intval', explode(',', $_POST['ids']));
        $conn->query("DELETE FROM jurusan WHERE id IN (" . implode(',', $ids) . ")");
        $_SESSION['message'] = 'Data jurusan terpilih berhasil dihapus.';
        header('Location: data_jurusan.php');
        exit;
    }
}

// ============ TAMPILAN KONFIRMASI (GET) ============
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0) {
    header('Location: data_jurusan.php');
    exit;
}

// Ambil data jurusan
$result = $conn->query("SELECT * FROM jurusan WHERE id = $id");
if ($result->num_rows === 0) {
    $_SESSION['message'] = 'Data tidak ditemukan.';
    header('Location: data_jurusan.php');
    exit;
}
$row = $result->fetch_assoc();

// Tentukan judul dan pesan
$nama = htmlspecialchars($row['nama_jurusan']);
$kode = htmlspecialchars($row['kode_jurusan']);
$fakultas = htmlspecialchars($row['fakultas']);
$jenjang = $row['jenjang'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hapus Jurusan - <?= $nama ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --text-color: #212529;
            --text-muted: #6c757d;
            --border-color: #dee2e6;
        }
        body.dark-mode {
            --bg-color: #1a1a2e;
            --card-bg: #16213e;
            --text-color: #f0f0f0;
            --text-muted: #adb5bd;
            --border-color: #2a2a4a;
        }
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Segoe UI', sans-serif;
            transition: background-color 0.3s, color 0.3s;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
        }
        .card-header {
            border-radius: 20px 20px 0 0 !important;
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            font-weight: 600;
            padding: 20px;
            text-align: center;
        }
        .card-header i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .detail-label {
            font-weight: 600;
            color: var(--text-muted);
        }
        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            padding: 10px 24px;
            border-radius: 30px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-danger:hover {
            box-shadow: 0 0 15px rgba(220,53,69,0.5);
            transform: translateY(-1px);
        }
        .btn-outline-light {
            border-radius: 30px;
            padding: 10px 24px;
            font-weight: 600;
        }
        .mode-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background: transparent;
            border: 2px solid var(--text-color);
            color: var(--text-color);
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .mode-toggle:hover {
            background: var(--text-color);
            color: var(--bg-color);
        }
    </style>
</head>
<body>

<button id="modeToggle" class="mode-toggle">
    <i class="fas fa-moon" id="modeIcon"></i> <span id="modeText">Dark</span>
</button>

<div class="card animate__animated animate__fadeInDown">
    <div class="card-header">
        <i class="fas fa-exclamation-triangle"></i>
        <h4 class="mb-1">Konfirmasi Penghapusan</h4>
        <p class="mb-0 small">Data yang dihapus tidak dapat dikembalikan!</p>
    </div>
    <div class="card-body p-4">
        <div class="detail-row">
            <span class="detail-label">Kode</span>
            <span><?= $kode ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Nama Jurusan</span>
            <span class="fw-bold"><?= $nama ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Jenjang</span>
            <span><?= $jenjang ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Fakultas</span>
            <span><?= $fakultas ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Akreditasi</span>
            <span><?= $row['akreditasi'] ?: '-' ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Status</span>
            <span class="badge <?= $row['status'] == 'Aktif' ? 'bg-success' : 'bg-danger' ?>">
                <?= $row['status'] ?>
            </span>
        </div>

        <form method="POST" class="mt-4 text-center">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $id ?>">
            <a href="data_jurusan.php" class="btn btn-outline-light me-2">
                <i class="fas fa-arrow-left"></i> Batal
            </a>
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash-alt"></i> Ya, Hapus Sekarang
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Dark/Light mode
const body = document.body;
const modeToggle = document.getElementById('modeToggle');
const modeIcon = document.getElementById('modeIcon');
const modeText = document.getElementById('modeText');

function setTheme(mode) {
    if (mode === 'dark') {
        body.classList.add('dark-mode');
        modeIcon.className = 'fas fa-sun';
        modeText.textContent = 'Light';
        localStorage.setItem('theme', 'dark');
    } else {
        body.classList.remove('dark-mode');
        modeIcon.className = 'fas fa-moon';
        modeText.textContent = 'Dark';
        localStorage.setItem('theme', 'light');
    }
}

modeToggle.addEventListener('click', () => {
    const isDark = body.classList.contains('dark-mode');
    setTheme(isDark ? 'light' : 'dark');
});

// Inisialisasi tema
const savedTheme = localStorage.getItem('theme') || 'light';
setTheme(savedTheme);

// Animasi tambahan
document.querySelector('.card').classList.add('animate__animated', 'animate__fadeInUp');
</script>

<!-- Animate.css untuk efek ringan -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
</body>
</html>