<?php
session_start();
require_once 'koneksi.php';

// ========== INISIALISASI TABEL ==========
// Pastikan tabel data_barcode ada
$conn->query("CREATE TABLE IF NOT EXISTS data_barcode (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_identitas INT NOT NULL,
    kode_series VARCHAR(50) NOT NULL,
    kode_barcode VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) NOT NULL,
    kode_number VARCHAR(50) NOT NULL,
    tingkat_status INT DEFAULT 3,
    status_jabatan VARCHAR(20) DEFAULT 'anggota',
    nama_jabatan VARCHAR(100) DEFAULT '-',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Buat tabel sampah
$conn->query("CREATE TABLE IF NOT EXISTS sampah_data_barcode LIKE data_barcode");
$conn->query("ALTER TABLE sampah_data_barcode ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// ========== PROSES HAPUS SATU DATA (PINDAH KE SAMPAH) ==========
if (isset($_GET['hapus']) && !empty($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    $stmt = $conn->prepare("SELECT * FROM data_barcode WHERE id = ?");
    $stmt->bind_param("i", $id_hapus);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $stmt = $conn->prepare("INSERT INTO sampah_data_barcode (id_identitas, kode_series, kode_barcode, nama, nim, kode_number, tingkat_status, status_jabatan, nama_jabatan) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssssiss", $data['id_identitas'], $data['kode_series'], $data['kode_barcode'], $data['nama'], $data['nim'], $data['kode_number'], $data['tingkat_status'], $data['status_jabatan'], $data['nama_jabatan']);
        $stmt->execute();
        $stmt->close();

        $conn->query("DELETE FROM data_barcode WHERE id = $id_hapus");
        $_SESSION['pesan'] = "Data barcode berhasil dipindahkan ke sampah.";
    } else {
        $_SESSION['error'] = "Data tidak ditemukan.";
    }
    header("Location: data_barcode.php");
    exit;
}

// ========== PROSES HAPUS TERPILIH (BULK) ==========
if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete' && !empty($_POST['ids'])) {
    $ids = $_POST['ids'];
    $success = 0;
    foreach ($ids as $id) {
        $id = (int)$id;
        $stmt = $conn->prepare("SELECT * FROM data_barcode WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($data) {
            $stmt = $conn->prepare("INSERT INTO sampah_data_barcode (id_identitas, kode_series, kode_barcode, nama, nim, kode_number, tingkat_status, status_jabatan, nama_jabatan) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("isssssiss", $data['id_identitas'], $data['kode_series'], $data['kode_barcode'], $data['nama'], $data['nim'], $data['kode_number'], $data['tingkat_status'], $data['status_jabatan'], $data['nama_jabatan']);
            $stmt->execute();
            $stmt->close();
            $conn->query("DELETE FROM data_barcode WHERE id = $id");
            $success++;
        }
    }
    $_SESSION['pesan'] = "$success data berhasil dipindahkan ke sampah.";
    header("Location: data_barcode.php");
    exit;
}

// ========== AMBIL SEMUA DATA ==========
$result = $conn->query("SELECT * FROM data_barcode ORDER BY id DESC");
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
    <title>Data Barcode - UKM Pemograman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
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
        .modal-content {
            background-color: var(--card-bg); border: 1px solid var(--accent); color: var(--text-primary);
        }
        .modal-header { border-bottom: 1px solid var(--border-color); }
        .modal-footer { border-top: 1px solid var(--border-color); }
        .barcode-img {
            max-width: 100%; border: 2px solid var(--accent); border-radius: 12px; padding: 10px;
            background: white;
        }
        @media print {
            .no-print { display: none; }
            body { background: white !important; color: black !important; }
            .table th { background: #0d6efd !important; color: white !important; border: 1px solid #000; }
            .table td { border: 1px solid #000; background: white; }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar-custom no-print">
    <div class="d-flex align-items-center gap-2">
        <img src="logo-ukm.png" alt="Logo UKM" style="height:40px; border-radius:8px;">
        <span class="fw-bold" style="font-family: 'Orbitron', sans-serif;">UKM PEMOGRAMAN</span>
    </div>
    <div class="d-flex gap-3">
        <a href="<?= $dashboard_link ?>"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        <a href="indentitas_barcode.php"><i class="fas fa-qrcode me-1"></i>Generate</a>
        <a href="data_barcode.php" class="fw-bold text-info"><i class="fas fa-barcode me-1"></i>Data Barcode</a>
        <a href="sampah_data_barcode.php"><i class="fas fa-trash me-1"></i>Sampah Barcode</a>
        <a href="testing_barcode.php"><i class="fas fa-vial me-1"></i>Testing</a>
    </div>
    <div class="d-flex align-items-center gap-3">
        <a href="indentitas_barcode.php" class="btn btn-outline-accent btn-sm"><i class="fas fa-plus me-1"></i>Barcode Baru</a>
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
        <h3 class="mb-0">📋 Data Barcode Anggota</h3>
        <div class="d-flex gap-2">
            <input type="text" id="searchInput" class="search-box" placeholder="Cari Nama / NIM / Kode Series...">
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
                    <th>Kode Series</th>
                    <th>Kode Barcode</th>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Kode Number</th>
                    <th>Level</th>
                    <th>Status</th>
                    <th>Jabatan Tertinggi</th>
                    <th>Dibuat</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = $result->fetch_assoc()): 
                    $levelBadge = $row['tingkat_status'] == 0 ? 'warning' : ($row['tingkat_status'] == 1 ? 'info' : 'secondary');
                    $statusBadge = $row['status_jabatan'] == 'pengurus' ? 'info' : 'secondary';
                ?>
                <tr data-id="<?= $row['id'] ?>">
                    <td class="check-column"><input type="checkbox" class="row-checkbox" data-id="<?= $row['id'] ?>"></td>
                    <td><?= $no++ ?></td>
                    <td><span class="badge bg-dark"><?= htmlspecialchars($row['kode_series']) ?></span></td>
                    <td style="max-width:150px; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($row['kode_barcode']) ?>"><?= htmlspecialchars($row['kode_barcode']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['nim']) ?></td>
                    <td><?= htmlspecialchars($row['kode_number']) ?></td>
                    <td><span class="badge bg-<?= $levelBadge ?>"><?= $row['tingkat_status'] ?></span></td>
                    <td><span class="badge bg-<?= $statusBadge ?>"><?= ucfirst($row['status_jabatan']) ?></span></td>
                    <td><?= htmlspecialchars($row['nama_jabatan']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                    <td class="no-print">
                        <button class="btn btn-sm btn-outline-accent btn-lihat" data-id="<?= $row['id'] ?>" data-barcode="<?= htmlspecialchars($row['kode_barcode']) ?>" title="Lihat Barcode"><i class="fas fa-eye"></i></button>
                        <a href="data_barcode.php?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger btn-hapus" onclick="return confirm('Pindahkan ke sampah?')" title="Hapus"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($no === 1): ?>
                <tr><td colspan="12" class="text-center text-secondary py-3">Belum ada data barcode.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Lihat Barcode -->
<div class="modal fade" id="lihatBarcodeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kode Barcode</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <canvas id="modalCanvas" style="display:none;"></canvas>
                <img id="modalBarcodeImg" src="" class="barcode-img" style="height:150px;">
                <p class="mt-2" id="modalBarcodeText"></p>
                <button class="btn btn-outline-accent btn-sm mt-2" onclick="downloadModalBarcode()"><i class="fas fa-download me-1"></i>Download PNG</button>
            </div>
        </div>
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
                <p>Apakah Anda yakin ingin memindahkan data barcode ini ke sampah?</p>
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

<!-- Form Bulk Delete -->
<form id="bulkDeleteForm" method="POST" action="data_barcode.php">
    <input type="hidden" name="action" value="bulk_delete">
    <div id="bulkDeleteInputs"></div>
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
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

    // Lihat barcode modal
    const lihatModal = new bootstrap.Modal(document.getElementById('lihatBarcodeModal'));
    const modalCanvas = document.getElementById('modalCanvas');
    const modalImg = document.getElementById('modalBarcodeImg');
    const modalText = document.getElementById('modalBarcodeText');
    let currentBarcodeValue = '';

    document.querySelectorAll('.btn-lihat').forEach(btn => {
        btn.addEventListener('click', function() {
            const barcodeValue = this.dataset.barcode;
            currentBarcodeValue = barcodeValue;
            JsBarcode(modalCanvas, barcodeValue, {
                format: "CODE128",
                displayValue: false,
                width: 2,
                height: 100,
                margin: 10
            });
            modalImg.src = modalCanvas.toDataURL('image/png');
            modalText.textContent = barcodeValue;
            lihatModal.show();
        });
    });

    function downloadModalBarcode() {
        if (currentBarcodeValue) {
            modalCanvas.toBlob(blob => {
                saveAs(blob, `barcode-${Date.now()}.png`);
            });
        }
    }

    // Hapus satu data (konfirmasi tambahan)
    const confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
    document.querySelectorAll('.btn-hapus').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            const row = this.closest('tr');
            const nama = row.cells[4].textContent;  // kolom Nama (index 4)
            const nim = row.cells[5].textContent;   // kolom NIM (index 5)
            document.getElementById('hapusNama').textContent = nama;
            document.getElementById('hapusNim').textContent = nim;
            document.getElementById('btnHapusConfirm').href = href;
            confirmDeleteModal.show();
        });
    });

    // Bulk delete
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

    // Ctrl+Shift+Q untuk tampilkan checkbox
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

    // Download semua
    document.getElementById('downloadBtn').addEventListener('click', () => {
        const format = prompt('Pilih format (pdf, word, excel):', 'excel');
        if (format) downloadTable(format.toLowerCase(), false);
    });

    function downloadSelected() {
        const checked = document.querySelectorAll('.row-checkbox:checked');
        if (checked.length === 0) { alert('Pilih data terlebih dahulu.'); return; }
        const format = prompt('Pilih format (pdf, word, excel):', 'excel');
        if (format) downloadTable(format.toLowerCase(), true);
    }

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

        if (format === 'pdf') {
            const style = document.createElement('style');
            style.innerHTML = `@media print { body * { visibility: hidden; } #dataTable, #dataTable * { visibility: visible; } #dataTable { position: absolute; left: 0; top: 0; width: 100%; border-collapse: collapse; } .no-print, .check-column { display: none !important; } th { background: #0d6efd !important; color: white !important; } td { background: white; } }`;
            document.head.appendChild(style);
            window.print();
            setTimeout(() => document.head.removeChild(style), 500);
            return;
        }

        // Word & Excel menggunakan Blob
        let htmlContent = '<table border="1">';
        const headerRow = table.querySelector('thead tr');
        htmlContent += '<tr>';
        headerRow.querySelectorAll('th').forEach((th, i) => {
            if (i === headerRow.querySelectorAll('th').length - 1) return; // skip aksi
            htmlContent += `<th>${th.innerText}</th>`;
        });
        htmlContent += '</tr>';

        const dataRows = onlySelected ? rows : table.querySelectorAll('tbody tr');
        dataRows.forEach(row => {
            if (row.querySelector('th')) return;
            htmlContent += '<tr>';
            row.querySelectorAll('td').forEach((td, i) => {
                if (i === row.querySelectorAll('td').length - 1) return;
                htmlContent += `<td>${td.innerText}</td>`;
            });
            htmlContent += '</tr>';
        });
        htmlContent += '</table>';

        const mime = format === 'word' ? 'application/msword' : 'application/vnd.ms-excel';
        const extension = format === 'word' ? '.doc' : '.xls';
        const blob = new Blob(['\ufeff' + htmlContent], { type: mime });
        saveAs(blob, `Data_Barcode${extension}`);
    }
</script>
</body>
</html>