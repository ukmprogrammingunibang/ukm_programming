<?php
session_start();
require_once 'koneksi.php';
if (!isset($_SESSION['user_id'])) { echo 'Unauthorized'; exit; }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = $conn->query("SELECT * FROM cek_ruangan WHERE id = $id");
if ($res->num_rows == 0) {
    echo '<div class="alert alert-danger text-center">Data tidak ditemukan.</div>';
    exit;
}
$row = $res->fetch_assoc();
?>
<div class="row">
    <div class="col-md-6">
        <table class="table table-borderless">
            <tr><td><strong>Kode Ruangan</strong></td><td>: <?= htmlspecialchars($row['kode_ruangan']) ?></td></tr>
            <tr><td><strong>Nama Ruangan</strong></td><td>: <?= htmlspecialchars($row['nama_ruangan']) ?></td></tr>
            <tr><td><strong>Lantai</strong></td><td>: <?= $row['lantai'] ?></td></tr>
            <tr><td><strong>Tempat</strong></td><td>: <?= htmlspecialchars($row['tempat']) ?></td></tr>
            <tr><td><strong>Penanggung Jawab</strong></td><td>: <?= htmlspecialchars($row['penanggung_jawab']) ?></td></tr>
            <tr><td><strong>Hari</strong></td><td>: <?= htmlspecialchars($row['hari']) ?></td></tr>
        </table>
    </div>
    <div class="col-md-6">
        <table class="table table-borderless">
            <tr><td><strong>Jam Buka</strong></td><td>: <?= substr($row['waktu_buka'],0,5) ?></td></tr>
            <tr><td><strong>Jam Tutup</strong></td><td>: <?= substr($row['waktu_tutup'],0,5) ?></td></tr>
            <tr><td><strong>Rutin</strong></td><td>: <?= htmlspecialchars($row['rutin']) ?></td></tr>
            <tr><td><strong>Status</strong></td><td>: <?= htmlspecialchars($row['status']) ?></td></tr>
            <tr><td><strong>Kondisi</strong></td><td>: <?= htmlspecialchars($row['kondisi']) ?></td></tr>
            <tr><td><strong>File Surat</strong></td><td>: <a href="<?= htmlspecialchars($row['file_surat']) ?>" target="_blank" class="btn btn-sm btn-outline-neon">Lihat</a></td></tr>
        </table>
    </div>
</div>