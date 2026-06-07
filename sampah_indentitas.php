<?php
session_start();
require_once 'koneksi.php';

// ========== PROSES PULIHKAN (RESTORE) ==========
if (isset($_GET['restore']) && !empty($_GET['restore'])) {
    $id_restore = (int)$_GET['restore'];
    
    // Ambil data dari sampah
    $stmt = $conn->prepare("SELECT * FROM sampah_indentitas WHERE id = ?");
    $stmt->bind_param("i", $id_restore);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        // Masukkan kembali ke indentitas_lengkap (tanpa id, agar auto-increment)
        $stmt = $conn->prepare("INSERT INTO indentitas_lengkap (nim, nama_lengkap, email, telepon, jurusan, semester, kelompok, status_jabatan, nama_jabatan, tingkat_status, password, konfirmasi_password, pw_tingkat0, pin, foto, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus, total_poin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssiissssssssiiiiii", $data['nim'], $data['nama_lengkap'], $data['email'], $data['telepon'], $data['jurusan'], $data['semester'], $data['kelompok'], $data['status_jabatan'], $data['nama_jabatan'], $data['tingkat_status'], $data['password'], $data['konfirmasi_password'], $data['pw_tingkat0'], $data['pin'], $data['foto'], $data['poin_kehadiran'], $data['poin_kontribusi'], $data['poin_prestasi'], $data['poin_kas'], $data['poin_tugas_khusus'], $data['total_poin']);
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            // Buat ringkasan baru
            $stmt2 = $conn->prepare("INSERT INTO indentitas_singkat (nim, nama_lengkap, status_jabatan, nama_jabatan, tingkat_status, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus, total_poin, id_lengkap) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("ssssiiiiiiii", $data['nim'], $data['nama_lengkap'], $data['status_jabatan'], $data['nama_jabatan'], $data['tingkat_status'], $data['poin_kehadiran'], $data['poin_kontribusi'], $data['poin_prestasi'], $data['poin_kas'], $data['poin_tugas_khusus'], $data['total_poin'], $new_id);
            $stmt2->execute();
            $stmt2->close();
            
            // Hapus dari sampah
            $conn->query("DELETE FROM sampah_indentitas WHERE id = $id_restore");
            $_SESSION['pesan'] = "Data berhasil dipulihkan.";
        } else {
            $_SESSION['error'] = "Gagal memulihkan data.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Data tidak ditemukan.";
    }
    header("Location: sampah_indentitas.php");
    exit;
}

// ========== PROSES HAPUS PERMANEN ==========
if (isset($_GET['hapus_permanen']) && !empty($_GET['hapus_permanen'])) {
    $id_hapus = (int)$_GET['hapus_permanen'];
    $stmt = $conn->prepare("DELETE FROM sampah_indentitas WHERE id = ?");
    $stmt->bind_param("i", $id_hapus);
    if ($stmt->execute()) {
        $_SESSION['pesan'] = "Data dihapus permanen.";
    } else {
        $_SESSION['error'] = "Gagal menghapus data.";
    }
    $stmt->close();
    header("Location: sampah_indentitas.php");
    exit;
}

// ========== AMBIL SEMUA DATA SAMPAH ==========
$result = $conn->query("SELECT * FROM sampah_indentitas ORDER BY deleted_at DESC");
if (!$result) {
    die("Query error: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Sampah Identitas - UKM Pemograman</title>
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
            margin: 0; padding: 30px 20px; transition: background-color 0.3s, color 0.3s;
        }
        .navbar-custom {
            background-color: var(--card-bg); border-bottom: 1px solid var(--border-color);
            padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; border-radius: 10px; flex-wrap: wrap; gap: 10px;
        }
        .navbar-custom a { color: var(--text-primary); text-decoration: none; font-weight: 500; }
        .navbar-custom a:hover { color: var(--accent); }
        .card {
            background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 20px;
            padding: 20px; color: var(--text-primary); overflow-x: auto;
        }
        .table {
            color: var(--text-primary); margin-bottom: 0; border-collapse: separate; border-spacing: 0;
        }
        .table th {
            color: var(--accent); white-space: nowrap; font-weight: 600;
            background-color: #1a1a1a; border-bottom: 2px solid var(--accent);
        }
        .table td, .table th {
            vertical-align: middle; padding: 12px 10px; border-color: var(--border-color);
        }
        .table-dark {
            --bs-table-bg: #0d0d0d; --bs-table-color: var(--text-primary); --bs-table-hover-bg: #1a1a1a;
        }
        .table-striped > tbody > tr:nth-of-type(odd) { background-color: rgba(255,255,255,0.03); }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; }
        .btn-outline-accent {
            border: 1px solid var(--accent); color: var(--accent); background: transparent;
            border-radius: 20px; transition: 0.3s;
        }
        .btn-outline-accent:hover { background: var(--accent); color: #000; }
        .btn-outline-success {
            border: 1px solid #28a745; color: #28a745; background: transparent;
            border-radius: 20px; transition: 0.3s;
        }
        .btn-outline-success:hover { background: #28a745; color: white; }
        .btn-outline-danger {
            border: 1px solid #dc3545; color: #dc3545; background: transparent;
            border-radius: 20px; transition: 0.3s;
        }
        .btn-outline-danger:hover { background: #dc3545; color: white; }
        .search-box {
            background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary);
            border-radius: 20px; padding: 10px 20px; width: 300px; margin-bottom: 15px;
        }
        .search-box:focus { border-color: var(--accent); box-shadow: 0 0 10px rgba(0,212,255,0.3); outline: none; }
        .modal-content {
            background-color: var(--card-bg);
            border: 1px solid var(--accent);
            color: var(--text-primary);
        }
        .modal-header { border-bottom: 1px solid var(--border-color); }
        .modal-footer { border-top: 1px solid var(--border-color); }
        @media print {
            .no-print { display: none; }
            body { background: white !important; color: black !important; }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar-custom no-print">
    <div>
        <a href="indentitas_lengkap.php"><i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar</a>
        <strong>Sampah Identitas</strong>
    </div>
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-accent btn-sm" id="themeToggle" title="Ganti tema"><i class="fas fa-moon"></i></button>
    </div>
</div>

<?php if (isset($_SESSION['pesan'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h3 class="mb-0">🗑️ Sampah Identitas</h3>
        <input type="text" id="searchInput" class="search-box" placeholder="Cari NIM / Nama / Jurusan...">
    </div>

    <div class="table-responsive">
        <table class="table table-dark table-striped table-hover align-middle" id="dataTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Jurusan</th>
                    <th>Semester</th>
                    <th>Kelompok</th>
                    <th>Status</th>
                    <th>Level</th>
                    <th>Jabatan</th>
                    <th>Kehadiran</th>
                    <th>Kontribusi</th>
                    <th>Prestasi</th>
                    <th>Tugas Khusus</th>
                    <th>Kas</th>
                    <th>Total Poin</th>
                    <th>Tanggal Dihapus</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <?php if ($row['foto']): ?>
                            <img src="<?= htmlspecialchars($row['foto']) ?>" alt="Foto" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border: 2px solid var(--accent);">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/40" alt="No Foto" style="width:40px; height:40px; border-radius:50%;">
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                    <td><?= htmlspecialchars($row['nim']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['telepon']) ?></td>
                    <td><?= htmlspecialchars($row['jurusan']) ?></td>
                    <td><?= $row['semester'] ?></td>
                    <td><?= $row['kelompok'] ?></td>
                    <td><?= ucfirst($row['status_jabatan']) ?></td>
                    <td><span class="badge bg-<?= $row['tingkat_status']==0?'warning':($row['tingkat_status']==1?'info':'secondary') ?>"><?= $row['tingkat_status'] ?></span></td>
                    <td><?= htmlspecialchars($row['nama_jabatan'] ?: '-') ?></td>
                    <td><?= $row['poin_kehadiran'] ?></td>
                    <td><?= $row['poin_kontribusi'] ?></td>
                    <td><?= $row['poin_prestasi'] ?></td>
                    <td><?= $row['poin_tugas_khusus'] ?></td>
                    <td><?= $row['poin_kas'] ?></td>
                    <td class="fw-bold text-info"><?= $row['total_poin'] ?></td>
                    <td><?= htmlspecialchars($row['deleted_at']) ?></td>
                    <td class="no-print">
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="sampah_indentitas.php?restore=<?= $row['id'] ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Pulihkan data ini?')"><i class="fas fa-undo-alt"></i> Pulihkan</a>
                            <a href="sampah_indentitas.php?hapus_permanen=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus permanen? Data tidak bisa dikembalikan.')"><i class="fas fa-trash"></i> Hapus Permanen</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="20" class="text-center text-secondary py-3">Tidak ada data di tempat sampah.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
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

    // Search
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const filter = this.value.toUpperCase();
        const rows = document.querySelectorAll('#dataTable tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toUpperCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
</script>
</body>
</html>