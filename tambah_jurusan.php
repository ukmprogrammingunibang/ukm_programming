<?php
session_start();
require_once 'koneksi.php'; // pastikan $conn tersedia

// Proses penyimpanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data
    $kode       = $_POST['kode_jurusan'] ?? '';
    $nama       = $_POST['nama_jurusan'] ?? '';
    $pj         = $_POST['penanggung_jawab'] ?? '';
    $fakultas   = $_POST['fakultas'] ?? '';
    $jenjang    = $_POST['jenjang'] ?? '';
    $akreditasi = $_POST['akreditasi'] ?? null;
    $deskripsi  = $_POST['deskripsi'] ?? '';
    $gelar_depan = $_POST['gelar_depan'] ?? '';
    $gelar_belakang = $_POST['gelar_belakang'] ?? '';
    $status     = $_POST['status'] ?? 'Aktif';
    $website    = $_POST['website'] ?? '';
    $email      = $_POST['email_jurusan'] ?? '';
    $no_telp    = $_POST['no_telp'] ?? '';

    // Validasi server
    if (empty($kode) || empty($nama) || empty($pj) || empty($fakultas) || empty($jenjang)) {
        $error = "Semua field bertanda * wajib diisi.";
    } else {
        // Cek apakah kode jurusan sudah ada
        $cekKode = $conn->query("SELECT id FROM jurusan WHERE kode_jurusan = '$kode'");
        if ($cekKode->num_rows > 0) {
            $error = "Kode jurusan sudah digunakan. Silakan gunakan kode lain.";
        } else {
            // Cek kombinasi nama + jenjang (duplikat)
            $cekNamaJenjang = $conn->query("SELECT id FROM jurusan WHERE nama_jurusan = '$nama' AND jenjang = '$jenjang'");
            if ($cekNamaJenjang->num_rows > 0) {
                $error = "Kombinasi nama jurusan dan jenjang sudah ada. Tidak boleh duplikat.";
            } else {
                $stmt = $conn->prepare("INSERT INTO jurusan (kode_jurusan, nama_jurusan, penanggung_jawab, fakultas, jenjang, akreditasi, deskripsi, gelar_depan, gelar_belakang, status, website, email_jurusan, no_telp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssssssssss", $kode, $nama, $pj, $fakultas, $jenjang, $akreditasi, $deskripsi, $gelar_depan, $gelar_belakang, $status, $website, $email, $no_telp);
                if ($stmt->execute()) {
                    header("Location: data_jurusan.php?msg=added");
                    exit;
                } else {
                    $error = "Gagal menyimpan data: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// AJAX cek duplikasi (dipanggil dari JavaScript)
if (isset($_GET['check'])) {
    $nama = $_GET['nama'] ?? '';
    $jenjang = $_GET['jenjang'] ?? '';
    if ($nama && $jenjang) {
        $sql = "SELECT COUNT(*) AS total FROM jurusan WHERE nama_jurusan = '$nama' AND jenjang = '$jenjang'";
        $res = $conn->query($sql);
        $row = $res->fetch_assoc();
        echo $row['total'] > 0 ? 'duplicate' : 'ok';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Jurusan Baru - Sistem Akademik</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body { background: #f8f9fa; display: flex; flex-direction: column; min-height: 100vh; }
    .content-wrap { flex: 1; }
    .card-form { border: none; border-radius: 1rem; }
    .card-form .card-header {
      background: linear-gradient(135deg, #0d6efd, #6610f2);
      color: white; border-radius: 1rem 1rem 0 0 !important;
    }
    .footer { background: #212529; color: #adb5bd; padding: 1rem 0; text-align: center; }
    .required::after { content: " *"; color: red; }
    #previewContent table td:first-child { font-weight: 600; width: 40%; }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#"><i class="fa-solid fa-graduation-cap me-2"></i>Sistem Akademik</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fa-solid fa-house me-1"></i>Dashboard</a></li>
        <li class="nav-item"><a class="nav-link active" href="data_jurusan.php"><i class="fa-solid fa-table-list me-1"></i>Data Jurusan</a></li>
        <li class="nav-item"><a class="nav-link" href="tambah_jurusan.php"><i class="fa-solid fa-plus-circle me-1"></i>Tambah Jurusan</a></li>
        <li class="nav-item"><a class="nav-link text-danger" href="#"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- CONTENT -->
<div class="content-wrap">
  <div class="container py-3">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Home</a></li><li class="breadcrumb-item active">Tambah Jurusan</li></ol>
    </nav>
    <h2 class="mb-4 fw-bold"><i class="fa-solid fa-building-columns me-2 text-primary"></i>Tambah Jurusan Baru</h2>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card card-form shadow-lg">
          <div class="card-header"><h5 class="mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Form Data Jurusan</h5></div>
          <div class="card-body p-4">
            <form method="post" id="formJurusan" novalidate>
              <!-- Kode Jurusan -->
              <div class="mb-3">
                <label for="kode_jurusan" class="form-label required">Kode Jurusan</label>
                <input type="text" class="form-control" id="kode_jurusan" name="kode_jurusan" placeholder="Misal: TI, SI" required>
              </div>

              <!-- Nama Jurusan -->
              <div class="mb-3">
                <label for="nama_jurusan" class="form-label required">Nama Jurusan</label>
                <input type="text" class="form-control" id="nama_jurusan" name="nama_jurusan" placeholder="Contoh: Teknik Informatika" required oninput="checkDuplicate()">
                <div id="namaFeedback" class="form-text"></div>
              </div>

              <!-- Penanggung Jawab -->
              <div class="mb-3">
                <label for="penanggung_jawab" class="form-label required">Penanggung Jawab</label>
                <input type="text" class="form-control" id="penanggung_jawab" name="penanggung_jawab" placeholder="Nama Ketua Jurusan" required>
              </div>

              <!-- Fakultas + Jenjang dalam satu baris -->
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="fakultas" class="form-label required">Fakultas</label>
                  <select class="form-select" id="fakultas" name="fakultas" required onchange="checkDuplicate()">
                    <option value="" selected disabled>-- Pilih --</option>
                    <option>Fakultas Teknik</option>
                    <option>Fakultas Ilmu Komputer</option>
                    <option>Fakultas Ekonomi dan Bisnis</option>
                    <option>Fakultas Keguruan dan Ilmu Pendidikan</option>
                    <option>Fakultas Hukum</option>
                    <option>Fakultas Kedokteran</option>
                    <option>Fakultas Sains</option>
                    <option>Fakultas Kesehatan</option>
                    <option>Fakultas Pertanian</option>
                    <option>Fakultas Perikanan dan Ilmu Kelautan</option>
                    <option>Fakultas Ilmu Sosial dan Ilmu Politik</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="jenjang" class="form-label required">Jenjang</label>
                  <select class="form-select" id="jenjang" name="jenjang" required onchange="checkDuplicate()">
                    <option value="" selected disabled>-- Pilih --</option>
                    <option value="D3">D3</option>
                    <option value="D4">D4</option>
                    <option value="S1">S1</option>
                    <option value="S2">S2</option>
                    <option value="S3">S3</option>
                  </select>
                </div>
              </div>

              <!-- Akreditasi + Status -->
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="akreditasi" class="form-label">Akreditasi</label>
                  <select class="form-select" id="akreditasi" name="akreditasi">
                    <option value="">-- Pilih --</option>
                    <option>Unggul</option><option>Baik Sekali</option><option>Baik</option><option>B</option><option>C</option><option>Belum Terakreditasi</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="status" class="form-label">Status</label>
                  <select class="form-select" id="status" name="status">
                    <option value="Aktif">Aktif</option><option value="Nonaktif">Nonaktif</option>
                  </select>
                </div>
              </div>

              <!-- Gelar Depan & Belakang -->
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="gelar_depan" class="form-label">Gelar Depan</label>
                  <input type="text" class="form-control" id="gelar_depan" name="gelar_depan" placeholder="Contoh: S.Kom.">
                </div>
                <div class="col-md-6 mb-3">
                  <label for="gelar_belakang" class="form-label">Gelar Belakang</label>
                  <input type="text" class="form-control" id="gelar_belakang" name="gelar_belakang" placeholder="Contoh: M.T.">
                </div>
              </div>

              <!-- Deskripsi -->
              <div class="mb-3">
                <label for="deskripsi" class="form-label">Deskripsi</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi singkat jurusan..."></textarea>
              </div>

              <!-- Kontak & Website -->
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="email_jurusan" class="form-label">Email Jurusan</label>
                  <input type="email" class="form-control" id="email_jurusan" name="email_jurusan" placeholder="jurusan@unibang.ac.id">
                </div>
                <div class="col-md-6 mb-3">
                  <label for="no_telp" class="form-label">No. Telepon</label>
                  <input type="text" class="form-control" id="no_telp" name="no_telp" placeholder="(0778) ...">
                </div>
              </div>
              <div class="mb-3">
                <label for="website" class="form-label">Website</label>
                <input type="url" class="form-control" id="website" name="website" placeholder="https://...">
              </div>

              <!-- TOMBOL AKSI -->
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a href="data_jurusan.php" class="btn btn-outline-secondary btn-lg"><i class="fa-solid fa-arrow-left me-2"></i>Kembali</a>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-warning" onclick="generateRandom()"><i class="fa-solid fa-dice me-2"></i>Acak</button>
                  <button type="button" class="btn btn-info" onclick="resetForm()"><i class="fa-solid fa-rotate-left me-2"></i>Reset</button>
                  <button type="button" class="btn btn-secondary" onclick="showPreview()"><i class="fa-solid fa-eye me-2"></i>Pratinjau</button>
                  <button type="submit" class="btn btn-primary px-5"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Pratinjau -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Pratinjau Data Jurusan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="previewContent"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<footer class="footer mt-auto">
  <div class="container"><span>&copy; <?= date('Y') ?> Sistem Akademik Unibang. Hak Cipta Dilindungi.</span></div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi cek duplikat nama + jenjang via AJAX
async function checkDuplicate() {
  const nama = document.getElementById('nama_jurusan').value.trim();
  const jenjang = document.getElementById('jenjang').value;
  const feedback = document.getElementById('namaFeedback');
  if (!nama || !jenjang) return;
  try {
    const res = await fetch('tambah_jurusan.php?check=1&nama=' + encodeURIComponent(nama) + '&jenjang=' + jenjang);
    const result = await res.text();
    if (result === 'duplicate') {
      feedback.innerHTML = '<span class="text-danger"><i class="fa-solid fa-triangle-exclamation"></i> Kombinasi nama & jenjang sudah ada!</span>';
    } else {
      feedback.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check"></i> Tersedia</span>';
    }
  } catch (err) {
    console.error(err);
  }
}

// Generate data acak
function generateRandom() {
  const kodeList = ['TI','SI','AKT','MJ','HK','KP'];
  const namaList = ['Teknik Informatika','Sistem Informasi','Akuntansi','Manajemen','Ilmu Hukum','Keperawatan'];
  const pjList = ['Dr. Andi Wijaya','Prof. Budi Santoso','Dr. Citra Dewi','Dedi Kurniawan, M.Kom'];
  const idx = Math.floor(Math.random() * namaList.length);
  document.getElementById('kode_jurusan').value = kodeList[idx] + Math.floor(Math.random()*100);
  document.getElementById('nama_jurusan').value = namaList[idx];
  document.getElementById('penanggung_jawab').value = pjList[Math.floor(Math.random()*pjList.length)];
  document.getElementById('fakultas').value = document.getElementById('fakultas').options[Math.floor(Math.random()*(document.getElementById('fakultas').options.length-1))+1].value;
  document.getElementById('jenjang').value = ['D3','D4','S1','S2','S3'][Math.floor(Math.random()*5)];
  document.getElementById('akreditasi').value = ['Unggul','Baik Sekali','Baik'][Math.floor(Math.random()*3)];
  document.getElementById('status').value = 'Aktif';
  document.getElementById('deskripsi').value = 'Jurusan unggulan di bidangnya.';
  document.getElementById('email_jurusan').value = namaList[idx].toLowerCase().replace(/ /g,'_') + '@unibang.ac.id';
  document.getElementById('no_telp').value = '0778-21' + Math.floor(Math.random()*9000+1000);
  checkDuplicate();
}

// Reset form
function resetForm() {
  document.getElementById('formJurusan').reset();
  document.getElementById('namaFeedback').innerHTML = '';
}

// Pratinjau
function showPreview() {
  const data = {
    'Kode Jurusan': document.getElementById('kode_jurusan').value,
    'Nama Jurusan': document.getElementById('nama_jurusan').value,
    'Penanggung Jawab': document.getElementById('penanggung_jawab').value,
    'Fakultas': document.getElementById('fakultas').value,
    'Jenjang': document.getElementById('jenjang').value,
    'Akreditasi': document.getElementById('akreditasi').value || '-',
    'Status': document.getElementById('status').value,
    'Gelar Depan': document.getElementById('gelar_depan').value || '-',
    'Gelar Belakang': document.getElementById('gelar_belakang').value || '-',
    'Deskripsi': document.getElementById('deskripsi').value || '-',
    'Email': document.getElementById('email_jurusan').value || '-',
    'Telepon': document.getElementById('no_telp').value || '-',
    'Website': document.getElementById('website').value || '-'
  };
  let html = '<table class="table table-bordered">';
  for (const [key, val] of Object.entries(data)) {
    html += `<tr><td>${key}</td><td>${val}</td></tr>`;
  }
  html += '</table>';
  document.getElementById('previewContent').innerHTML = html;
  new bootstrap.Modal(document.getElementById('previewModal')).show();
}
</script>
</body>
</html>