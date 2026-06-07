    <?php
    session_start();
    require_once 'koneksi.php';

    // ========== INISIALISASI TABEL SAMPAH ==========
    $conn->query("CREATE TABLE IF NOT EXISTS sampah_indentitas LIKE indentitas_lengkap");
    $conn->query("ALTER TABLE sampah_indentitas ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

    // ========== PROSES HAPUS SATU DATA (PINDAH KE SAMPAH) ==========
    if (isset($_GET['hapus']) && !empty($_GET['hapus'])) {
        $id_hapus = (int)$_GET['hapus'];
        $stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
        $stmt->bind_param("i", $id_hapus);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($data) {
            $stmt = $conn->prepare("INSERT INTO sampah_indentitas (nim, nama_lengkap, email, telepon, jurusan, semester, kelompok, status_jabatan, nama_jabatan, tingkat_status, password, konfirmasi_password, pw_tingkat0, pin, foto, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus, total_poin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssiissssssssiiiiii", $data['nim'], $data['nama_lengkap'], $data['email'], $data['telepon'], $data['jurusan'], $data['semester'], $data['kelompok'], $data['status_jabatan'], $data['nama_jabatan'], $data['tingkat_status'], $data['password'], $data['konfirmasi_password'], $data['pw_tingkat0'], $data['pin'], $data['foto'], $data['poin_kehadiran'], $data['poin_kontribusi'], $data['poin_prestasi'], $data['poin_kas'], $data['poin_tugas_khusus'], $data['total_poin']);
            $stmt->execute();
            $stmt->close();

            $conn->query("DELETE FROM indentitas_lengkap WHERE id = $id_hapus");
            $conn->query("DELETE FROM indentitas_singkat WHERE id_lengkap = $id_hapus");
            $_SESSION['pesan'] = "Data berhasil dipindahkan ke sampah.";
        } else {
            $_SESSION['error'] = "Data tidak ditemukan.";
        }
        header("Location: indentitas_lengkap.php");
        exit;
    }

    // ========== PROSES HAPUS TERPILIH (BULK) ==========
    if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete' && !empty($_POST['ids'])) {
        $ids = $_POST['ids'];
        $success = 0;
        foreach ($ids as $id) {
            $id = (int)$id;
            $stmt = $conn->prepare("SELECT * FROM indentitas_lengkap WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($data) {
                $stmt = $conn->prepare("INSERT INTO sampah_indentitas (nim, nama_lengkap, email, telepon, jurusan, semester, kelompok, status_jabatan, nama_jabatan, tingkat_status, password, konfirmasi_password, pw_tingkat0, pin, foto, poin_kehadiran, poin_kontribusi, poin_prestasi, poin_kas, poin_tugas_khusus, total_poin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssiissssssssiiiiii", $data['nim'], $data['nama_lengkap'], $data['email'], $data['telepon'], $data['jurusan'], $data['semester'], $data['kelompok'], $data['status_jabatan'], $data['nama_jabatan'], $data['tingkat_status'], $data['password'], $data['konfirmasi_password'], $data['pw_tingkat0'], $data['pin'], $data['foto'], $data['poin_kehadiran'], $data['poin_kontribusi'], $data['poin_prestasi'], $data['poin_kas'], $data['poin_tugas_khusus'], $data['total_poin']);
                $stmt->execute();
                $stmt->close();
                $conn->query("DELETE FROM indentitas_lengkap WHERE id = $id");
                $conn->query("DELETE FROM indentitas_singkat WHERE id_lengkap = $id");
                $success++;
            }
        }
        $_SESSION['pesan'] = "$success data berhasil dipindahkan ke sampah.";
        header("Location: indentitas_lengkap.php");
        exit;
    }

    // ========== AMBIL SEMUA DATA ==========
    $result = $conn->query("SELECT * FROM indentitas_lengkap ORDER BY id DESC");
    if (!$result) {
        die("Query error: " . $conn->error);
    }

    // Tentukan dashboard pribadi
    $dashboard_link = 'dashboard.php?token=' . ($_SESSION['dashboard_token'] ?? '');
    if (isset($_SESSION['tingkat'])) {
        switch ($_SESSION['tingkat']) {
            case 0: $dashboard_link = 'dasboard_superadmin_tingkat0_vvip.php?token=' . $_SESSION['dashboard_token']; break;
            case 1: $dashboard_link = 'dasbord_superadmin.php?token=' . $_SESSION['dashboard_token']; break;
            case 2: $dashboard_link = 'dasbord_admin.php?token=' . $_SESSION['dashboard_token']; break;
            default: $dashboard_link = 'dashboard.php?token=' . $_SESSION['dashboard_token'];
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="id" data-bs-theme="dark">
    <head>
        <meta charset="UTF-8">
        <title>Daftar Identitas Lengkap - UKM Pemograman</title>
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
            .navbar-custom a, .navbar-custom button { color: var(--text-primary); text-decoration: none; font-weight: 500; }
            .navbar-custom a:hover, .navbar-custom button:hover { color: var(--accent); }
            .card {
                background-color: var(--card-bg); border: 1px solid var(--border-color); border-radius: 20px;
                padding: 20px; color: var(--text-primary); overflow-x: auto;
            }
            .table {
                color: var(--text-primary); margin-bottom: 0; border-collapse: separate; border-spacing: 0;
            }
            .table th {
                color: var(--accent); white-space: nowrap; font-weight: 600;
                background-color: var(--bs-table-bg); border-bottom: 2px solid var(--accent);
            }
            .table td, .table th {
                vertical-align: middle; padding: 12px 10px; border-color: var(--border-color);
            }
            .table-dark {
                --bs-table-bg: #0d0d0d; --bs-table-color: var(--text-primary); --bs-table-hover-bg: #1a1a1a;
            }
            [data-bs-theme="light"] .table-dark {
                --bs-table-bg: #ffffff; --bs-table-color: #212529; --bs-table-hover-bg: #f1f3f5;
            }
            .table-striped > tbody > tr:nth-of-type(odd) {
                background-color: rgba(255,255,255,0.03);
            }
            [data-bs-theme="light"] .table-striped > tbody > tr:nth-of-type(odd) {
                background-color: rgba(0,0,0,0.02);
            }
            .btn-sm { padding: 5px 10px; font-size: 0.8rem; }
            .btn-outline-accent {
                border: 1px solid var(--accent); color: var(--accent); background: transparent;
                border-radius: 20px; transition: 0.3s;
            }
            .btn-outline-accent:hover { background: var(--accent); color: #000; }
            [data-bs-theme="light"] .btn-outline-accent:hover { color: #fff; }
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
            .action-bar { display: none; margin-bottom: 10px; }
            .check-column { display: none; }
            .check-column.show { display: table-cell; }
            .jabatan-more { cursor: pointer; color: var(--accent); margin-left: 5px; font-size: 0.9rem; }
            .jabatan-more:hover { text-decoration: underline; }
            .modal-content {
                background-color: var(--card-bg); border: 1px solid var(--accent); color: var(--text-primary);
            }
            .modal-header { border-bottom: 1px solid var(--border-color); }
            .modal-footer { border-top: 1px solid var(--border-color); }
            /* Popover styling */
            .popover {
                background-color: var(--card-bg);
                border: 1px solid var(--accent);
                border-radius: 12px;
                max-width: 300px;
            }
            .popover-header {
                background-color: transparent;
                color: var(--accent);
                font-weight: 600;
                border-bottom: 1px solid var(--border-color);
            }
            .popover-body {
                color: var(--text-primary);
                padding: 10px;
            }
            .popover-body .badge {
                font-size: 0.7rem;
                margin-right: 5px;
            }
            @media print {
                .no-print { display: none; }
                body { background: white !important; color: black !important; }
                .table th { background: #0d6efd !important; color: white !important; border: 1px solid #000; }
                .table td { border: 1px solid #000; background: white; }
            }
            /* Hover kontras */
    .table-hover tbody tr:hover {
        background-color: var(--table-hover-bg) !important;
        color: var(--table-hover-text) !important;
        transition: all 0.2s ease;
    }
    .table-hover tbody tr:hover td {
        color: var(--table-hover-text) !important;
    }

    /* Modal Lebar */
    .modal-wide .modal-dialog {
        max-width: 700px;
    }

    /* Tombol more */
    .btn-more {
        background: transparent;
        border: 1px solid var(--accent);
        color: var(--accent);
        border-radius: 50%;
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: 0.3s;
    }
    .btn-more:hover {
        background: var(--accent);
        color: #000;
    }

    /* Card di dalam modal */
    .modal-identity-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 20px;
    }
        </style>
    </head>
    <body>

    <!-- Navbar -->
    <div class="navbar-custom no-print">
        <div>
            <a href="<?= $dashboard_link ?>"><i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard</a>
            <strong>Daftar Identitas Lengkap</strong>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="tambah_indentitas.php" class="btn btn-outline-accent btn-sm"><i class="fas fa-plus me-1"></i>Tambah Baru</a>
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
            <h3 class="mb-0">📊 Semua Identitas Anggota</h3>
            <div class="d-flex gap-2">
                <input type="text" id="searchInput" class="search-box" placeholder="Cari NIM / Nama / Jurusan...">
                <button class="btn btn-outline-accent btn-sm" id="downloadBtn"><i class="fas fa-download me-1"></i>Download</button>
            </div>
        </div>

        <div class="action-bar" id="actionBar">
            <button class="btn btn-sm btn-outline-danger me-2" onclick="deleteSelected()"><i class="fas fa-trash"></i> Hapus Terpilih</button>
            <button class="btn btn-sm btn-outline-accent" onclick="downloadSelected()"><i class="fas fa-download"></i> Download Terpilih</button>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-striped table-hover align-middle" id="dataTable">
                <thead>
                    <tr>
                        <th class="check-column">✓</th>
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
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($row = $result->fetch_assoc()): 
                        $isVvip = ($row['tingkat_status'] == 0);
                        $jabatan_list = array_filter(explode(',', $row['nama_jabatan'] ?? ''));
                        $jabatan_tertinggi = !empty($jabatan_list) ? $jabatan_list[0] : '-';
                        // Mapping level to badge class
                        $levelBadge = $isVvip ? 'warning' : ($row['tingkat_status'] == 1 ? 'info' : 'secondary');
                    ?>
                    <tr data-id="<?= $row['id'] ?>">
                        <td class="check-column"><input type="checkbox" class="row-checkbox" data-id="<?= $row['id'] ?>"></td>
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
                    <td>
    <?php
        // Otomatis: level 0,1,2 = pengurus, lainnya = anggota
        $status_display = ($row['tingkat_status'] <= 2) ? 'pengurus' : 'anggota';
        $badge_color = $status_display == 'pengurus' ? 'info' : 'secondary';
    ?>
    <span class="badge bg-<?= $badge_color ?>">
        <?= ucfirst($status_display) ?>
    </span>
    </td>
                        <td><span class="badge bg-<?= $levelBadge ?>"><?= $row['tingkat_status'] ?></span></td>
                        <td>
                            <?= htmlspecialchars($jabatan_tertinggi) ?>
                            <?php if (count($jabatan_list) > 1): ?>
                                <span class="jabatan-more" data-bs-toggle="popover" data-bs-html="true" title="Semua Jabatan"
                                    data-bs-content="<div class='d-flex flex-column gap-1'>
                                        <?php foreach ($jabatan_list as $jab): 
                                            $lvl = $jabatan_to_level[$jab] ?? 2;
                                            $badge = $lvl == 0 ? 'warning' : ($lvl == 1 ? 'info' : 'secondary');
                                        ?>
                                            <div><span class='badge bg-<?= $badge ?>'><?= $lvl ?></span> <?= htmlspecialchars($jab) ?></div>
                                        <?php endforeach; ?>
                                    </div>">
                                    <i class="fas fa-info-circle"></i>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['poin_kehadiran'] ?></td>
                        <td><?= $row['poin_kontribusi'] ?></td>
                        <td><?= $row['poin_prestasi'] ?></td>
                        <td><?= $row['poin_tugas_khusus'] ?></td>
                        <td><?= $row['poin_kas'] ?></td>
                        <td class="fw-bold text-info"><?= $row['total_poin'] ?></td>
                        <td class="no-print">
        <button type="button" class="btn-more btn-action-more"
            data-id="<?= $row['id'] ?>"
            data-nama="<?= htmlspecialchars($row['nama_lengkap']) ?>"
            data-nim="<?= htmlspecialchars($row['nim']) ?>"
            data-email="<?= htmlspecialchars($row['email']) ?>"
            data-telepon="<?= htmlspecialchars($row['telepon']) ?>"
            data-jurusan="<?= htmlspecialchars($row['jurusan']) ?>"
            data-semester="<?= $row['semester'] ?>"
            data-kelompok="<?= $row['kelompok'] ?>"
            data-status="<?= ($row['tingkat_status'] <= 2) ? 'Pengurus' : 'Anggota' ?>"
            data-level="<?= $row['tingkat_status'] ?>"
            data-jabatan="<?= htmlspecialchars($jabatan_tertinggi) ?>"
            data-foto="<?= htmlspecialchars($row['foto'] ?? '') ?>"
            title="Aksi Lainnya">
            <i class="fas fa-ellipsis-h"></i>
        </button>
    </td>
    <!-- Modal Aksi (More) - Lebih Lebar & Lengkap -->
    <div class="modal fade modal-wide" id="actionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, var(--accent), var(--accent2));">
                    <h5 class="modal-title"><i class="fas fa-cog me-2"></i>Aksi Identitas</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Kartu Informasi Lengkap -->
                    <div class="modal-identity-card p-3 rounded-4" style="background-color: var(--bs-table-bg); border: 1px solid var(--border-color);">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <img id="actionFoto" src="https://via.placeholder.com/80" alt="Foto" 
                                    style="width:80px; height:80px; border-radius:50%; object-fit:cover; border: 3px solid var(--accent);">
                            </div>
                            <div class="col">
                                <h5 id="actionNama" class="mb-1 fw-bold"></h5>
                                <small id="actionNim" class="text-secondary d-block"></small>
                                <span id="actionLevel" class="badge mt-1"></span>
                            </div>
                        </div>
                        <hr style="border-color: var(--border-color);">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <small class="text-secondary"><i class="fas fa-envelope me-1"></i> Email:</small>
                                <div id="actionEmail" class="text-primary small"></div>
                            </div>
                            <div class="col-md-6">
                                <small class="text-secondary"><i class="fas fa-phone me-1"></i> Telepon:</small>
                                <div id="actionTelepon" class="text-primary small"></div>
                            </div>
                            <div class="col-md-6">
                                <small class="text-secondary"><i class="fas fa-graduation-cap me-1"></i> Jurusan:</small>
                                <div id="actionJurusan" class="text-primary small"></div>
                            </div>
                            <div class="col-md-6">
                                <small class="text-secondary"><i class="fas fa-layer-group me-1"></i> Level:</small>
                                <div id="actionLevelText" class="text-primary small"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
                        <a href="#" id="actionShow" class="btn btn-outline-accent"><i class="fas fa-eye me-1"></i>Show</a>
                        <a href="#" id="actionEdit" class="btn btn-outline-accent"><i class="fas fa-edit me-1"></i>Edit</a>
                        <button type="button" class="btn btn-outline-danger" id="actionDelete"><i class="fas fa-trash me-1"></i>Delete</button>
                        <a href="#" id="actionVvip" class="btn btn-outline-accent"><i class="fas fa-star me-1"></i>Show VVIP</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                    <tr><td colspan="23" class="text-center text-secondary py-3">Belum ada data identitas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Satu Data -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin memindahkan data ini ke sampah?</p>
                    <p><strong>Nama:</strong> <span id="hapusNama"></span></p>
                    <p><strong>NIM:</strong> <span id="hapusNim"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-accent" data-bs-dismiss="modal">Batal</button>
                    <a href="#" class="btn btn-outline-danger" id="btnHapusConfirm">Ya, Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Terpilih -->
    <div class="modal fade" id="confirmBulkDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Terpilih</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin memindahkan <strong id="bulkCount">0</strong> data terpilih ke sampah?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-accent" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-outline-danger" id="btnBulkHapusConfirm">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Download -->
    <div class="modal fade" id="downloadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pilih Format Download</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <p>Apakah Anda yakin ingin mendownload seluruh isi tabel?</p>
                    <button class="btn btn-outline-accent m-2 download-option" data-format="pdf"><i class="fas fa-file-pdf fa-2x"></i><br>PDF</button>
                    <button class="btn btn-outline-accent m-2 download-option" data-format="word"><i class="fas fa-file-word fa-2x"></i><br>Word</button>
                    <button class="btn btn-outline-accent m-2 download-option" data-format="excel"><i class="fas fa-file-excel fa-2x"></i><br>Excel</button>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-accent" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-accent" id="downloadNow" disabled>Download Sekarang</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Download Terpilih -->
    <div class="modal fade" id="downloadSelectedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Download Data Terpilih</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <p>Pilih format untuk <strong id="selectedCount">0</strong> data yang dicentang.</p>
                    <button class="btn btn-outline-accent m-2 download-selected-option" data-format="pdf"><i class="fas fa-file-pdf fa-2x"></i><br>PDF</button>
                    <button class="btn btn-outline-accent m-2 download-selected-option" data-format="word"><i class="fas fa-file-word fa-2x"></i><br>Word</button>
                    <button class="btn btn-outline-accent m-2 download-selected-option" data-format="excel"><i class="fas fa-file-excel fa-2x"></i><br>Excel</button>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-accent" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-accent" id="downloadSelectedNow" disabled>Download Sekarang</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Bulk Delete -->
    <form id="bulkDeleteForm" method="POST" action="indentitas_lengkap.php">
        <input type="hidden" name="action" value="bulk_delete">
        <div id="bulkDeleteInputs"></div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Theme toggle
        const actionModal = new bootstrap.Modal(document.getElementById('actionModal'));
    let currentActionId = null;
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

        // Popovers (initialize manually for dynamic content)
        var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
        popoverTriggerList.map(function (el) {
            return new bootstrap.Popover(el, {
                trigger: 'click',
                html: true,
                customClass: 'custom-popover'
            });
        });
    document.querySelectorAll('.btn-action-more').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            currentActionId = id;

            // Isi data di modal
            document.getElementById('actionFoto').src = this.dataset.foto || 'https://via.placeholder.com/60';
            document.getElementById('actionNama').textContent = this.dataset.nama;
            document.getElementById('actionNim').textContent = this.dataset.nim;
            const levelBadge = document.getElementById('actionLevel');
            const level = parseInt(this.dataset.level);
            levelBadge.textContent = level;
            levelBadge.className = 'badge bg-' + (level === 0 ? 'warning' : (level === 1 ? 'info' : 'secondary'));

            // Set link aksi
            document.getElementById('actionShow').href = 'show_indentitas_lengkap.php?id=' + id;
            document.getElementById('actionEdit').href = 'edit_indentitas_lengkap.php?id=' + id;
            document.getElementById('actionVvip').href = 'show_vvip.php?id=' + id;

            // Hapus (panggil modal konfirmasi yang sudah ada)
            document.getElementById('actionDelete').onclick = function() {
                // Tutup modal more dulu
                actionModal.hide();
                // Buka modal konfirmasi hapus (gunakan fungsi yang sudah ada)
                document.getElementById('hapusNama').textContent = document.getElementById('actionNama').textContent;
                document.getElementById('hapusNim').textContent = document.getElementById('actionNim').textContent;
                document.getElementById('btnHapusConfirm').href = 'indentitas_lengkap.php?hapus=' + id;
                confirmDeleteModal.show();
            };

            actionModal.show();
        });
    });
        // Search
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const filter = this.value.toUpperCase();
            const rows = document.querySelectorAll('#dataTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toUpperCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });

        // Download semua
        let selectedFormat = '';
        const downloadModal = new bootstrap.Modal(document.getElementById('downloadModal'));
        document.getElementById('downloadBtn').addEventListener('click', () => downloadModal.show());
        document.querySelectorAll('.download-option').forEach(btn => {
            btn.addEventListener('click', function() {
                selectedFormat = this.dataset.format;
                document.getElementById('downloadNow').disabled = false;
            });
        });
        document.getElementById('downloadNow').addEventListener('click', function() {
            downloadTable(selectedFormat, false);
            downloadModal.hide();
        });

        // Download terpilih
        let selectedDownloadFormat = '';
        const downloadSelectedModal = new bootstrap.Modal(document.getElementById('downloadSelectedModal'));
        document.querySelectorAll('.download-selected-option').forEach(btn => {
            btn.addEventListener('click', function() {
                selectedDownloadFormat = this.dataset.format;
                document.getElementById('downloadSelectedNow').disabled = false;
            });
        });
        document.getElementById('downloadSelectedNow').addEventListener('click', function() {
            downloadTable(selectedDownloadFormat, true);
            downloadSelectedModal.hide();
        });

    function downloadTable(format, onlySelected) {
        const table = document.getElementById('dataTable');
        let rows;
        if (onlySelected) {
            const ids = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.dataset.id);
            rows = [];
            table.querySelectorAll('tbody tr').forEach(row => {
                const cb = row.querySelector('.row-checkbox input');
                if (cb && ids.includes(cb.dataset.id)) rows.push(row);
            });
        } else {
            rows = Array.from(table.querySelectorAll('tr'));
        }

        // ================== 1. PDF ==================
        if (format === 'pdf') {
            const style = document.createElement('style');
            style.id = 'print-style';
            style.innerHTML = `
                @media print {
                    body * { visibility: hidden; }
                    #dataTable, #dataTable * { visibility: visible; }
                    #dataTable {
                        position: absolute; left: 0; top: 0; width: 100%;
                        border-collapse: collapse;
                        font-family: 'Poppins', sans-serif;
                    }
                    .no-print, .check-column, .btn, .action-bar { display: none !important; }
                    th {
                        background: linear-gradient(135deg, #00d4ff, #7b2ff7) !important;
                        color: white !important;
                        font-weight: 700;
                        padding: 12px 10px;
                        border: 2px solid #2a2a2a;
                        text-transform: uppercase;
                        letter-spacing: 0.5px;
                    }
                    td {
                        padding: 10px;
                        border: 1px solid #2a2a2a;
                        background: white;
                        color: #0a0a0a;
                    }
                    tr:nth-child(even) td { background: #f0f4ff; }
                    tr:nth-child(odd) td { background: #ffffff; }
                    .total-poin { font-weight: 700; color: #00d4ff; }
                    body::before {
                        content: "UKM PEMOGRAMAN UNICODE UNIBANG";
                        position: fixed;
                        top: 50%; left: 50%;
                        transform: translate(-50%, -50%) rotate(-30deg);
                        font-size: 5rem;
                        color: rgba(0,212,255,0.1);
                        white-space: nowrap;
                        pointer-events: none;
                        z-index: 9999;
                        visibility: visible;
                    }
                }
            `;
            document.head.appendChild(style);
            window.print();
            setTimeout(() => document.head.removeChild(document.getElementById('print-style')), 500);
            return;
        }

        // ================== 2. Word ==================
        if (format === 'word') {
            let htmlContent = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office"
                xmlns:w="urn:schemas-microsoft-com:office:word"
                xmlns="http://www.w3.org/TR/REC-html40">
            <head><meta charset="UTF-8"><title>Identitas UKM</title>
            <style>
                body { font-family: 'Poppins', Arial, sans-serif; margin: 20px; }
                .header {
                    text-align: center;
                    margin-bottom: 20px;
                }
                .header h2 {
                    font-size: 24px;
                    background: linear-gradient(135deg, #00d4ff, #7b2ff7);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                    margin-bottom: 0;
                }
                .header p {
                    font-size: 14px;
                    color: #666;
                    margin-top: 5px;
                }
                table {
                    border-collapse: collapse; width: 100%;
                    box-shadow: 0 4px 20px rgba(0,212,255,0.2);
                    border-radius: 12px; overflow: hidden;
                }
                th {
                    background: linear-gradient(135deg, #00d4ff, #7b2ff7);
                    color: white;
                    font-weight: 700;
                    padding: 14px 12px;
                    border: 2px solid #2a2a2a;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    font-size: 14px;
                }
                td {
                    padding: 12px;
                    border: 1px solid #2a2a2a;
                    color: #0a0a0a;
                }
                tr:nth-child(even) td { background: #f0f4ff; }
                tr:nth-child(odd) td { background: #ffffff; }
                .total-poin { font-weight: 700; color: #00d4ff; }
                .watermark {
                    position: fixed;
                    top: 50%; left: 50%;
                    transform: translate(-50%, -50%) rotate(-30deg);
                    font-size: 5rem;
                    color: rgba(0,212,255,0.1);
                    white-space: nowrap;
                    pointer-events: none;
                    z-index: -1;
                }
            </style>
            </head>
            <body>
                <div class="header">
                    <h2>✨ UKM PEMOGRAMAN UNICODE UNIBANG ✨</h2>
                    <p>Data Identitas Anggota</p>
                </div>
                <div class="watermark">UKM PEMOGRAMAN</div>
                <table>`;

            const headerRow = table.querySelector('thead tr');
            htmlContent += '<tr>';
            headerRow.querySelectorAll('th').forEach((th, i) => {
                if (i === headerRow.querySelectorAll('th').length - 1) return; // skip aksi
                htmlContent += `<th>${th.innerText}</th>`;
            });
            htmlContent += '</tr>';

            const dataRows = onlySelected ? rows : table.querySelectorAll('tbody tr');
            dataRows.forEach((row) => {
                if (row.querySelector('th')) return;
                htmlContent += '<tr>';
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, i) => {
                    if (i === cells.length - 1) return;
                    let text = cell.innerText;
                    if (i === 18) text = `<span class="total-poin">${text}</span>`;
                    htmlContent += `<td>${text}</td>`;
                });
                htmlContent += '</tr>';
            });

            htmlContent += '</table></body></html>';

            const blob = new Blob(['\ufeff' + htmlContent], { type: 'application/msword' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = 'Identitas_UKM.doc';
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            URL.revokeObjectURL(url);
            return;
        }

        // ================== 3. Excel ==================
        if (format === 'excel') {
            // Siapkan data untuk rumus
            const dataRows = onlySelected ? rows : table.querySelectorAll('tbody tr');
            let totalPoins = 0;
            let countData = 0;

            let htmlContent = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office"
                xmlns:x="urn:schemas-microsoft-com:office:excel"
                xmlns="http://www.w3.org/TR/REC-html40">
            <head><meta charset="UTF-8">
            <!--[if gte mso 9]><xml>
            <x:ExcelWorkbook>
            <x:ExcelWorksheets>
            <x:ExcelWorksheet>
                <x:Name>Identitas</x:Name>
                <x:WorksheetOptions>
                <x:DisplayGridlines/>
                </x:WorksheetOptions>
            </x:ExcelWorksheet>
            </x:ExcelWorksheets>
            </x:ExcelWorkbook>
            </xml><![endif]-->
            <style>
                body { font-family: 'Poppins', Arial, sans-serif; }
                .header {
                    text-align: center;
                    font-size: 20px;
                    font-weight: bold;
                    color: #0d6efd;
                    margin: 10px 0;
                }
                .subheader {
                    text-align: center;
                    font-size: 14px;
                    color: #666;
                    margin: 5px 0 15px 0;
                }
                table {
                    border-collapse: collapse;
                    width: 100%;
                }
                th {
                    background: #0d6efd;
                    color: white;
                    font-weight: 700;
                    padding: 14px 12px;
                    border: 2px solid #2a2a2a;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    font-size: 14px;
                }
                td {
                    padding: 12px;
                    border: 1px solid #2a2a2a;
                    color: #0a0a0a;
                }
                tr:nth-child(even) td { background: #f0f4ff; }
                tr:nth-child(odd) td { background: #ffffff; }
                .total-poin { font-weight: 700; color: #00d4ff; }
                .grand-total td {
                    font-weight: 700;
                    background: #e0e7ff !important;
                    border-top: 3px double #2a2a2a;
                }
                @media screen {
                    table { border: 2px solid #00d4ff; }
                }
            </style>
            </head>
            <body>
                <div class="header">✨ UKM PEMOGRAMAN UNICODE UNIBANG ✨</div>
                <div class="subheader">Data Identitas Anggota</div>
                <table>`;

            // Header
            const headerRow = table.querySelector('thead tr');
            htmlContent += '<tr>';
            const headerCols = [];
            headerRow.querySelectorAll('th').forEach((th, i) => {
                if (i === headerRow.querySelectorAll('th').length - 1) return;
                headerCols.push(th.innerText);
                htmlContent += `<th>${th.innerText}</th>`;
            });
            htmlContent += '</tr>';

            // Data rows
            dataRows.forEach((row) => {
                if (row.querySelector('th')) return;
                htmlContent += '<tr>';
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, i) => {
                    if (i === cells.length - 1) return;
                    let text = cell.innerText;
                    // Kolom total poin (indeks 18) -> hitung untuk rumus
                    if (i === 18) {
                        totalPoins += parseInt(text.replace(/[^\d]/g, '')) || 0;
                        text = `<span class="total-poin">${text}</span>`;
                    }
                    htmlContent += `<td>${text}</td>`;
                });
                htmlContent += '</tr>';
                countData++;
            });

            // Baris Grand Total dengan rumus Excel
            // Asumsikan kolom Total Poin adalah kolom ke-19 (indeks 18 setelah skip aksi), 
            // kita tulis rumus =SUM(J2:J100) tapi lebih aman =SUBTOTAL(109,J:J) atau =SUM(J2:J1000)
            // Karena posisi kolom bisa berbeda, kita gunakan pendekatan: tulis rumus langsung di sel Total Poin
            const lastDataRow = countData + 1; // +1 karena header di baris 1
            htmlContent += '<tr class="grand-total">';
            headerCols.forEach((col, i) => {
                if (i === 0) {
                    htmlContent += `<td></td>`; // kolom checkbox/no, kosong
                } else if (i === headerCols.length - 1) {
                    // Kolom Total Poin
                    htmlContent += `<td><b>=SUM(J2:J${lastDataRow})</b></td>`;
                } else if (i === 1) {
                    htmlContent += `<td><b>TOTAL</b></td>`; // kolom No
                } else if (i === 2) {
                    htmlContent += `<td><b>=COUNTA(C2:C${lastDataRow})</b></td>`; // kolom Nama / NIM (tergantung)
                } else {
                    htmlContent += `<td></td>`;
                }
            });
            htmlContent += '</tr>';

            htmlContent += '</table></body></html>';

            const blob = new Blob(['\ufeff' + htmlContent], { type: 'application/vnd.ms-excel' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = 'Identitas_UKM.xls';
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
            URL.revokeObjectURL(url);
            return;
        }
    }

        function downloadSelected() {
            const checked = document.querySelectorAll('.row-checkbox:checked');
            if (checked.length === 0) { alert('Pilih data terlebih dahulu.'); return; }
            document.getElementById('selectedCount').textContent = checked.length;
            downloadSelectedModal.show();
        }

        // Hapus satu data
        const confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
        document.querySelectorAll('.btn-hapus').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('hapusNama').textContent = this.dataset.nama;
                document.getElementById('hapusNim').textContent = this.dataset.nim;
                document.getElementById('btnHapusConfirm').href = 'indentitas_lengkap.php?hapus=' + this.dataset.id;
                confirmDeleteModal.show();
            });
        });

        // Hapus terpilih
        const confirmBulkDeleteModal = new bootstrap.Modal(document.getElementById('confirmBulkDeleteModal'));
        function deleteSelected() {
            const checkboxes = document.querySelectorAll('.row-checkbox:checked');
            if (checkboxes.length === 0) { alert('Pilih data terlebih dahulu.'); return; }
            document.getElementById('bulkCount').textContent = checkboxes.length;
            confirmBulkDeleteModal.show();
        }
        document.getElementById('btnBulkHapusConfirm').addEventListener('click', function() {
            const checkboxes = document.querySelectorAll('.row-checkbox:checked');
            const container = document.getElementById('bulkDeleteInputs');
            container.innerHTML = '';
            checkboxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden'; input.name = 'ids[]'; input.value = cb.dataset.id;
                container.appendChild(input);
            });
            document.getElementById('bulkDeleteForm').submit();
        });

        // Ctrl+Shift+Q
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.shiftKey && e.key === 'Q') {
                e.preventDefault();
                const checkCols = document.querySelectorAll('.check-column');
                const actionBar = document.getElementById('actionBar');
                const visible = checkCols[0].style.display === 'table-cell';
                checkCols.forEach(col => col.style.display = visible ? 'none' : 'table-cell');
                actionBar.style.display = visible ? 'none' : 'flex';
            }
        });
    </script>
    </body>
    </html>