<?php
session_start();
require_once 'koneksi.php';

// Pastikan tabel sampah ada
$conn->query("CREATE TABLE IF NOT EXISTS sampah_data_barcode LIKE data_barcode");
$conn->query("ALTER TABLE sampah_data_barcode ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// ========== PULIHKAN DATA ==========
if (isset($_GET['pulihkan']) && !empty($_GET['pulihkan'])) {
    $id_pulih = (int)$_GET['pulihkan'];

    // Ambil data dari sampah
    $stmt = $conn->prepare("SELECT * FROM sampah_data_barcode WHERE id = ?");
    $stmt->bind_param("i", $id_pulih);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        // Cek apakah serial_number sudah ada di data_barcode
        $cek = $conn->prepare("SELECT id FROM data_barcode WHERE serial_number = ?");
        $cek->bind_param("s", $data['serial_number']);
        $cek->execute();
        $cek->store_result();
        if ($cek->num_rows > 0) {
            $_SESSION['pesan'] = "Gagal memulihkan: Serial number sudah ada di tabel utama.";
            $cek->close();
            header("Location: delete_data_barcode.php");
            exit;
        }
        $cek->close();

        // Masukkan kembali ke tabel utama
        $stmt2 = $conn->prepare("INSERT INTO data_barcode (serial_number, kode_barcode, nama, nim, jurusan, status_jabatan, tingkat_status, nama_jabatan_tertinggi, foto_profil) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt2->bind_param("sssssssss",
            $data['serial_number'],
            $data['kode_barcode'],
            $data['nama'],
            $data['nim'],
            $data['jurusan'],
            $data['status_jabatan'],
            $data['tingkat_status'],
            $data['nama_jabatan_tertinggi'],
            $data['foto_profil']
        );
        if ($stmt2->execute()) {
            // Hapus dari sampah
            $conn->query("DELETE FROM sampah_data_barcode WHERE id = $id_pulih");
            $_SESSION['pesan'] = "Data berhasil dipulihkan.";
        } else {
            $_SESSION['pesan'] = "Gagal memulihkan data: " . $stmt2->error;
        }
        $stmt2->close();
    } else {
        $_SESSION['pesan'] = "Data tidak ditemukan di sampah.";
    }
    header("Location: delete_data_barcode.php");
    exit;
}

// ========== HAPUS PERMANEN ==========
if (isset($_GET['hapus_permanen']) && !empty($_GET['hapus_permanen'])) {
    $id_hapus = (int)$_GET['hapus_permanen'];
    $conn->query("DELETE FROM sampah_data_barcode WHERE id = $id_hapus");
    $_SESSION['pesan'] = "Data dihapus permanen.";
    header("Location: delete_data_barcode.php");
    exit;
}

// ========== AMBIL SEMUA DATA SAMPAH ==========
$query = "SELECT * FROM sampah_data_barcode ORDER BY deleted_at DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Sampah Data Barcode - UKM Pemograman</title>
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
            margin: 0; padding: 30px 20px;
        }
        .navbar-custom {
            background-color: var(--card-bg); border-bottom: 1px solid var(--border-color);
            padding: 12px 20px; display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 30px; border-radius: 12px; flex-wrap: wrap; gap: 15px;
        }
        .navbar-custom a { color: var(--text-primary); text-decoration: none; font-weight: 500; }
        .navbar-custom a:hover { color: var(--accent); }
        .card {
            background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 20px;
            padding: 20px; color: var(--text-primary); overflow-x: auto;
        }
        .table { color: var(--text-primary); }
        .table th { color: var(--accent); }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; }
        .btn-outline-accent {
            border: 1px solid var(--accent); color: var(--accent); background: transparent;
            border-radius: 20px; padding: 5px 10px; font-size: 0.8rem;
        }
        .btn-outline-accent:hover { background: var(--accent); color: #000; }
        .btn-outline-success {
            border: 1px solid #28a745; color: #28a745; background: transparent;
            border-radius: 20px; padding: 5px 10px; font-size: 0.8rem;
        }
        .btn-outline-success:hover { background: #28a745; color: white; }
        .btn-outline-danger {
            border: 1px solid #dc3545; color: #dc3545; background: transparent;
            border-radius: 20px; padding: 5px 10px; font-size: 0.8rem;
        }
        .btn-outline-danger:hover { background: #dc3545; color: white; }
        .serial-font {
            font-family: 'Orbitron', sans-serif;
            color: var(--accent);
            letter-spacing: 1px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
<div class="navbar-custom">
    <div>
        <a href="data_barcode.php"><i class="fas fa-arrow-left me-2"></i>Kembali ke Data Barcode</a>
        <strong>Sampah Data Barcode</strong>
    </div>
</div>

<?php if (isset($_SESSION['pesan'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <h3 class="mb-4">🗑️ Sampah Data Barcode</h3>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Seri</th>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Jurusan</th>
                    <th>Status</th>
                    <th>Level</th>
                    <th>Jabatan</th>
                    <th>Tanggal Dihapus</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><span class="serial-font"><?= htmlspecialchars($row['serial_number'] ?? '-') ?></span></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['nim']) ?></td>
                    <td><?= htmlspecialchars($row['jurusan']) ?></td>
                    <td><?= ucfirst($row['status_jabatan']) ?></td>
                    <td><span class="badge bg-<?= $row['tingkat_status']==0?'warning':($row['tingkat_status']==1?'info':'secondary') ?>"><?= $row['tingkat_status'] ?></span></td>
                    <td><?= htmlspecialchars($row['nama_jabatan_tertinggi'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($row['deleted_at'] ?? 'Baru saja') ?></td>
                    <td>
                        <a href="delete_data_barcode.php?pulihkan=<?= $row['id'] ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Pulihkan data ini?')"><i class="fas fa-undo-alt"></i></a>
                        <a href="delete_data_barcode.php?hapus_permanen=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus permanen? Data tidak bisa dikembalikan.')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="10" class="text-center text-secondary">Tidak ada data di tempat sampah.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>