<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);

// ========== DATA STRUKTUR ORGANISASI (DUMMY) ==========
$struktur = [
    'Ketua' => [
        ['nama' => 'Dr. Andi', 'email' => 'andi@unibang.ac.id', 'telepon' => '08123456789', 'status' => 'pengurus', 'jurusan' => 'Teknik Informatika', 'jabatan' => 'Ketua', 'tingkat' => 0, 'foto' => 'https://i.pravatar.cc/100?img=1']
    ],
    'Wakil Ketua' => [
        ['nama' => 'Sari Indah', 'email' => 'sari@unibang.ac.id', 'telepon' => '08234567890', 'status' => 'pengurus', 'jurusan' => 'Sistem Informasi', 'jabatan' => 'Wakil Ketua', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=5']
    ],
    'Sekretaris' => [
        ['nama' => 'Bima Sakti', 'email' => 'bima@unibang.ac.id', 'telepon' => '08345678901', 'status' => 'pengurus', 'jurusan' => 'Informatika', 'jabatan' => 'Sekretaris', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=3']
    ],
    'Bendahara' => [
        ['nama' => 'Dina Lestari', 'email' => 'dina@unibang.ac.id', 'telepon' => '08456789012', 'status' => 'pengurus', 'jurusan' => 'Manajemen Informatika', 'jabatan' => 'Bendahara', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=9']
    ],
    'Divisi Pengembang' => [
        ['nama' => 'Cahyo Adi', 'email' => 'cahyo@unibang.ac.id', 'telepon' => '08567890123', 'status' => 'pengurus', 'jurusan' => 'Teknik Komputer', 'jabatan' => 'Divisi Pengembang', 'tingkat' => 1, 'foto' => 'https://i.pravatar.cc/100?img=7'],
        ['nama' => 'Eka Putri', 'email' => 'eka@unibang.ac.id', 'telepon' => '08678901234', 'status' => 'pengurus', 'jurusan' => 'Informatika', 'jabatan' => 'Divisi Pengembang', 'tingkat' => 1, 'foto' => 'https://i.pravatar.cc/100?img=10']
    ],
    'Divisi Komunikasi Digital' => [
        ['nama' => 'Rian Maulana', 'email' => 'rian@unibang.ac.id', 'telepon' => '08789012345', 'status' => 'pengurus', 'jurusan' => 'Ilmu Komunikasi', 'jabatan' => 'Divisi Komunikasi Digital', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=11']
    ],
    'Divisi Humas' => [
        ['nama' => 'Ayu Wulandari', 'email' => 'ayu@unibang.ac.id', 'telepon' => '08890123456', 'status' => 'pengurus', 'jurusan' => 'Hubungan Masyarakat', 'jabatan' => 'Divisi Humas', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=12']
    ],
    'Divisi PSDM' => [
        ['nama' => 'Fajar Nugroho', 'email' => 'fajar@unibang.ac.id', 'telepon' => '08901234567', 'status' => 'pengurus', 'jurusan' => 'Psikologi', 'jabatan' => 'Divisi PSDM', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=13']
    ],
    'Divisi Acara' => [
        ['nama' => 'Gita Permata', 'email' => 'gita@unibang.ac.id', 'telepon' => '08012345678', 'status' => 'pengurus', 'jurusan' => 'Desain Komunikasi Visual', 'jabatan' => 'Divisi Acara', 'tingkat' => 2, 'foto' => 'https://i.pravatar.cc/100?img=14']
    ],
];

// Koordinator dan Asisten Kelompok 1-12 (dipisah)
$koordinator_kelompok = [];
$asisten_kelompok = [];
for ($i = 1; $i <= 12; $i++) {
    $koordinator_kelompok[] = [
        'kelompok' => $i,
        'nama' => 'Koordinator ' . $i,
        'email' => 'korlap' . $i . '@unibang.ac.id',
        'telepon' => '0800000000' . $i,
        'status' => 'pengurus',
        'jurusan' => 'Informatika',
        'jabatan' => "Koordinator Kelompok $i",
        'tingkat' => 2,
        'foto' => 'https://i.pravatar.cc/100?img=' . (15 + $i)
    ];
    $asisten_kelompok[] = [
        'kelompok' => $i,
        'nama' => 'Asisten ' . $i,
        'email' => 'asisten' . $i . '@unibang.ac.id',
        'telepon' => '0800000001' . $i,
        'status' => 'pengurus',
        'jurusan' => 'Sistem Informasi',
        'jabatan' => "Asisten PJ Kelompok $i",
        'tingkat' => 2,
        'foto' => 'https://i.pravatar.cc/100?img=' . (27 + $i)
    ];
}

// Prestasi dummy
$prestasi = [
    ['tahun' => 2022, 'juara' => 'Juara 2', 'kejuaraan' => 'Hackathon Nasional', 'tingkat' => 'Nasional', 'nama' => 'Tim Alpha', 'foto' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=400'],
    ['tahun' => 2023, 'juara' => 'Juara 1', 'kejuaraan' => 'Lomba Web Design', 'tingkat' => 'Regional', 'nama' => 'Tim Beta', 'foto' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400'],
    ['tahun' => 2024, 'juara' => 'Harapan 1', 'kejuaraan' => 'Kompetisi AI', 'tingkat' => 'Nasional', 'nama' => 'Tim Gamma', 'foto' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=400'],
];

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tentang Kami - UKM Pemograman UNICODE UNIBANG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --dark-bg: #0a0a0a;
            --card-bg: #141414;
            --border-color: #2a2a2a;
            --accent: #00d4ff;
            --accent2: #7b2ff7;
            --text-primary: #e0e0e0;
            --text-secondary: #aaaaaa;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-primary);
            margin: 0;
            padding-top: 76px;
        }
        .navbar {
            background-color: rgba(10, 10, 10, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
        }
        .navbar-brand {
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .nav-link { color: var(--text-secondary) !important; transition: 0.3s; }
        .nav-link:hover { color: var(--accent) !important; }
        .btn-outline-neon {
            border: 1px solid var(--accent); color: var(--accent); background: transparent;
            padding: 8px 20px; border-radius: 30px; font-weight: 600; transition: all 0.3s;
        }
        .btn-outline-neon:hover { background: var(--accent); color: #000; box-shadow: 0 0 15px rgba(0,212,255,0.4); }
        .btn-neon {
            background: linear-gradient(135deg, var(--accent), var(--accent2)); border: none;
            color: #fff; padding: 10px 30px; border-radius: 30px; font-weight: 600; transition: all 0.3s;
        }
        .btn-neon:hover { box-shadow: 0 0 20px rgba(0,212,255,0.6); transform: translateY(-2px); color: #fff; }
        .section-title {
            font-weight: 700; margin-bottom: 40px; position: relative; display: inline-block;
        }
        .section-title::after {
            content: ''; position: absolute; bottom: -10px; left: 0; width: 60px; height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent2)); border-radius: 2px;
        }
        .card-custom {
            background-color: var(--card-bg); border: 1px solid var(--border-color);
            border-radius: 16px; padding: 25px; transition: all 0.3s; height: 100%;
            color: var(--text-primary);
        }
        .card-custom:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,212,255,0.1); border-color: var(--accent); }
        .footer {
            background-color: #000; border-top: 1px solid var(--border-color);
            padding: 40px 0 20px; margin-top: 80px;
        }
        .footer a { color: var(--text-secondary); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--accent); }
        .footer .social-icons a {
            display: inline-block; width: 40px; height: 40px; line-height: 40px;
            text-align: center; border-radius: 50%; background-color: #1a1a1a;
            color: var(--accent); margin-right: 8px; transition: 0.3s;
        }
        .footer .social-icons a:hover { background-color: var(--accent); color: #000; }
        .timeline {
            position: relative; padding-left: 30px; border-left: 2px solid var(--accent); margin-left: 15px;
        }
        .timeline-item { margin-bottom: 30px; position: relative; }
        .timeline-item::before {
            content: ''; position: absolute; left: -39px; top: 5px; width: 12px; height: 12px;
            background: var(--accent); border-radius: 50%; border: 2px solid #000;
        }
        #particles-js {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.3;
        }
        .breadcrumb-custom {
            background: transparent;
            padding: 10px 0;
            font-size: 0.9rem;
        }
        .breadcrumb-custom a {
            color: var(--accent);
            text-decoration: none;
        }
        .breadcrumb-custom .active {
            color: var(--text-secondary);
        }
        .tree ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        .tree li {
            list-style: none;
            position: relative;
            padding-left: 25px;
            margin-bottom: 8px;
        }
        .tree li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 8px;
            width: 12px;
            height: 12px;
            background: var(--accent);
            border-radius: 50%;
        }
        .tree li::after {
            content: '';
            position: absolute;
            left: 5px;
            top: 20px;
            height: calc(100% - 8px);
            border-left: 1px solid var(--accent);
        }
        .tree li:last-child::after { display: none; }
        .scroll-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            z-index: 9999;
        }
        .back-to-top {
            position: fixed; bottom: 30px; right: 30px; background: var(--accent); color: #000;
            border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 20px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            transition: 0.3s; z-index: 999; display: none;
        }
        .back-to-top:hover { box-shadow: 0 0 20px rgba(0,212,255,0.8); }
        /* Disable selection untuk keamanan */
        body {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
    </style>
</head>
<body>

<!-- Particle Background -->
<div id="particles-js"></div>
<!-- Scroll Progress Bar -->
<div class="scroll-progress" id="scrollProgress"></div>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">UKM PEMOGRAMAN UNICODE UNIBANG</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="border-color: var(--accent);">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link active" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="image.php">Gallery</a></li>
                <li class="nav-item"><a class="nav-link" href="prestasi.php">Prestasi</a></li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if ($is_logged_in): ?>
                    <li class="nav-item">
                        <a href="dashboard.php?token=<?= $_SESSION['dashboard_token'] ?? '' ?>" class="btn btn-neon">Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a href="login.php" class="btn btn-outline-neon me-2">Login</a></li>
                    <li class="nav-item"><a href="buat_akun_ukm_pemograman.php" class="btn btn-neon">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Breadcrumb -->
<div class="container mt-3">
    <nav class="breadcrumb-custom">
        <a href="index.php">Beranda</a> <span class="text-secondary">/</span>
        <span class="active">About</span>
    </nav>
</div>

<!-- Hero with Typewriter -->
<section class="py-5" style="background: radial-gradient(circle at 10% 20%, #1a1a2e, #0a0a0a);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7" data-aos="fade-right">
                <h1 class="fw-bold" style="font-size: 2.8rem; background: linear-gradient(to right, #fff, #00d4ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Tentang Kami</h1>
                <div class="typewriter lead text-secondary mt-3" style="display: inline-block; max-width: 100%;">
                    Komunitas Pengembang Teknologi Masa Depan
                </div>
                <p class="mt-3 text-secondary">UKM Pemograman UNICODE UNIBANG – wadah kreatif, inovatif, dan kolaboratif bagi mahasiswa untuk menguasai dunia pemrograman dan teknologi digital.</p>
            </div>
            <div class="col-lg-5 text-center" data-aos="fade-left">
                <i class="fas fa-code" style="font-size: 8rem; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; opacity: 0.6;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Logo & Identitas Card -->
<section class="py-5">
    <div class="container" data-aos="zoom-in">
        <div class="card-custom text-center p-5">
            <img src="https://via.placeholder.com/150x150.png?text=UKM+LOGO" alt="Logo UKM" style="width: 150px; border-radius: 20px; border: 2px solid var(--accent);">
            <h1 class="mt-3" style="font-family: 'Orbitron'; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">UKM PEMOGRAMAN<br>UNICODE UNIBANG</h1>
            <p class="lead text-secondary mt-2">"Coding Today, Leading Tomorrow"</p>
            <p class="text-secondary"><i class="fas fa-envelope me-2"></i>ukm.pemograman@unibang.ac.id | <i class="fas fa-phone me-2"></i>+62 812 3456 7890</p>
            <p class="text-secondary"><i class="fas fa-map-marker-alt me-2"></i>Lab Komputer Lt.3, Kampus Unibang</p>
            <div class="mt-4">
                <h5>Program Kerja Unggulan</h5>
                <div class="row mt-3">
                    <div class="col-md-4"><i class="fas fa-laptop-code"></i><br>Pelatihan Coding Rutin</div>
                    <div class="col-md-4"><i class="fas fa-trophy"></i><br>Kompetisi Internal</div>
                    <div class="col-md-4"><i class="fas fa-handshake"></i><br>Kolaborasi Industri</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Visi & Misi -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Visi & Misi</h2>
        <div class="row g-4">
            <div class="col-md-6" data-aos="fade-right">
                <div class="card-custom">
                    <h4><i class="fas fa-eye me-2" style="color: var(--accent);"></i>Visi</h4>
                    <p class="text-secondary">Menjadi wadah unggulan dalam pengembangan keterampilan pemrograman yang inovatif, kompetitif, dan berdaya saing nasional.</p>
                </div>
            </div>
            <div class="col-md-6" data-aos="fade-left">
                <div class="card-custom">
                    <h4><i class="fas fa-bullseye me-2" style="color: var(--accent2);"></i>Misi</h4>
                    <ul class="text-secondary">
                        <li>Menyelenggarakan pelatihan pemrograman rutin bagi anggota.</li>
                        <li>Mengikuti kompetisi di bidang teknologi informasi.</li>
                        <li>Membangun proyek kolaboratif yang bermanfaat bagi masyarakat.</li>
                        <li>Menjalin kemitraan dengan industri dan alumni.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Sistem Poin -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Sistem Poin Anggota</h2>
        <div class="row">
            <div class="col-md-6">
                <p class="text-secondary">Setiap anggota UKM Pemograman mengumpulkan poin melalui kegiatan:</p>
                <ul class="text-secondary">
                    <li>Hadir mentoring: +10 poin</li>
                    <li>Menyelesaikan tugas: +20 poin</li>
                    <li>Menjadi pemateri: +50 poin</li>
                    <li>Memenangkan kompetisi: +100 poin</li>
                </ul>
            </div>
            <div class="col-md-6">
                <div class="card-custom">
                    <h5>Level Poin</h5>
                    <p class="text-secondary">0-100: Pemula | 101-500: Menengah | 501-1000: Mahir | >1000: Master</p>
                    <div class="progress mt-2">
                        <div class="progress-bar bg-info" style="width: 65%">650 poin (contoh)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Program Kerja Cards -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Program Kerja</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-week fa-2x" style="color: var(--accent);"></i>
                    <h5 class="mt-2">Mingguan</h5>
                    <ul class="text-secondary text-start">
                        <li>Mentoring rutin tiap Sabtu</li>
                        <li>Diskusi kelompok</li>
                        <li>Review kode</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-alt fa-2x" style="color: var(--accent2);"></i>
                    <h5 class="mt-2">Bulanan</h5>
                    <ul class="text-secondary text-start">
                        <li>Workshop eksternal</li>
                        <li>Lomba internal</li>
                        <li>Evaluasi proyek</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-check fa-2x" style="color: #10b981;"></i>
                    <h5 class="mt-2">Tahunan</h5>
                    <ul class="text-secondary text-start">
                        <li>Hackathon besar</li>
                        <li>Rapat Anggota Tahunan</li>
                        <li>Pemilihan pengurus baru</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pohon Akar UKM (Tree) -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Peta Organisasi</h2>
        <div class="card-custom">
            <div class="tree">
                <h5 style="color: var(--accent);">Struktur Utama</h5>
                <ul>
                    <li><strong>Ketua</strong> – Dr. Andi (VVIP)
                        <ul>
                            <li><strong>Wakil Ketua</strong> – Sari Indah</li>
                            <li><strong>Sekretaris</strong> – Bima Sakti</li>
                            <li><strong>Bendahara</strong> – Dina Lestari</li>
                            <li><strong>Divisi Pengembang</strong> (Super Admin) – Cahyo Adi, Eka Putri</li>
                            <li><strong>Divisi Komunikasi Digital</strong> – Rian Maulana</li>
                            <li><strong>Divisi Humas</strong> – Ayu Wulandari</li>
                            <li><strong>Divisi PSDM</strong> – Fajar Nugroho</li>
                            <li><strong>Divisi Acara</strong> – Gita Permata</li>
                            <li><strong>Koordinator Kelompok 1-12</strong>
                                <ul>
                                    <li>12 Koordinator</li>
                                    <li>12 Asisten PJ</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Struktur Organisasi Lengkap (tanpa kelompok) -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Struktur Organisasi</h2>
        <?php foreach ($struktur as $divisi => $anggotas): ?>
        <div class="mb-5" data-aos="fade-up">
            <h4 class="mb-3" style="color: var(--accent);"><?= $divisi ?></h4>
            <div class="row g-4">
                <?php foreach ($anggotas as $orang): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card-custom d-flex align-items-center">
                        <img src="<?= $orang['foto'] ?>" class="rounded-circle me-3" style="width: 80px; height: 80px; object-fit: cover; border: 2px solid var(--accent);">
                        <div>
                            <h6 class="mb-1"><?= $orang['nama'] ?></h6>
                            <small class="text-secondary"><?= $orang['jabatan'] ?> (Level <?= $orang['tingkat'] ?>)</small><br>
                            <small class="text-secondary"><?= $orang['email'] ?> | <?= $orang['telepon'] ?></small><br>
                            <small class="text-secondary"><?= $orang['jurusan'] ?> | <?= ucfirst($orang['status']) ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Koordinator Kelompok -->
        <h4 class="mb-3 mt-5" style="color: var(--accent);" data-aos="fade-up">Koordinator Kelompok 1-12</h4>
        <div class="row g-4">
            <?php foreach ($koordinator_kelompok as $k): ?>
            <div class="col-md-4 col-lg-3" data-aos="zoom-in">
                <div class="card-custom text-center">
                    <img src="<?= $k['foto'] ?>" class="rounded-circle mx-auto mb-2" style="width: 70px; height: 70px; object-fit: cover; border: 2px solid var(--accent);">
                    <h6><?= $k['nama'] ?></h6>
                    <small class="text-secondary"><?= $k['jabatan'] ?></small><br>
                    <small class="text-secondary">Kelompok <?= $k['kelompok'] ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Asisten PJ -->
        <h4 class="mb-3 mt-5" style="color: var(--accent2);" data-aos="fade-up">Asisten PJ Kelompok 1-12</h4>
        <div class="row g-4">
            <?php foreach ($asisten_kelompok as $a): ?>
            <div class="col-md-4 col-lg-3" data-aos="zoom-in">
                <div class="card-custom text-center">
                    <img src="<?= $a['foto'] ?>" class="rounded-circle mx-auto mb-2" style="width: 70px; height: 70px; object-fit: cover; border: 2px solid var(--accent2);">
                    <h6><?= $a['nama'] ?></h6>
                    <small class="text-secondary"><?= $a['jabatan'] ?></small><br>
                    <small class="text-secondary">Kelompok <?= $a['kelompok'] ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Video Card -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Video Profil UKM</h2>
        <div class="card-custom">
            <div class="ratio ratio-16x9">
                <iframe width="560" height="315" src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video Profil UKM" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        </div>
    </div>
</section>

<!-- Progress Perjalanan UKM -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Progress Perjalanan UKM</h2>
        <div class="timeline">
            <div class="timeline-item">
                <h5>2020 – Berdiri</h5>
                <p class="text-secondary">Berawal dari grup diskusi kecil, UKM Pemograman resmi dibentuk.</p>
            </div>
            <div class="timeline-item">
                <h5>2022 – Juara Nasional</h5>
                <p class="text-secondary">Tim meraih Juara 2 Hackathon Nasional.</p>
            </div>
            <div class="timeline-item">
                <h5>2024 – Ekspansi Divisi</h5>
                <p class="text-secondary">Penambahan Divisi Komunikasi Digital & Pengmas.</p>
            </div>
            <div class="timeline-item">
                <h5>2025 – Portal Digital</h5>
                <p class="text-secondary">Website dan sistem manajemen anggota modern diluncurkan.</p>
            </div>
        </div>
    </div>
</section>

<!-- Galeri Prestasi -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Prestasi & Penghargaan</h2>
        <div class="row g-4">
            <?php foreach ($prestasi as $p): ?>
            <div class="col-md-4">
                <div class="card-custom">
                    <img src="<?= $p['foto'] ?>" class="img-fluid rounded mb-3" style="height: 180px; object-fit: cover;">
                    <h5><?= $p['juara'] ?> - <?= $p['kejuaraan'] ?></h5>
                    <p class="text-secondary">Tahun <?= $p['tahun'] ?> | Tingkat <?= $p['tingkat'] ?><br>Oleh: <?= $p['nama'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Dokumen Download -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Dokumen Resmi</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <a href="files/AD_ART_UKM.pdf" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <div class="card-custom text-center">
                        <i class="far fa-file-pdf fa-3x" style="color: var(--accent);"></i>
                        <h5 class="mt-2">AD/ART UKM</h5>
                        <p class="text-secondary">Unduh PDF</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="files/Proposal_Kerja.docx" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <div class="card-custom text-center">
                        <i class="far fa-file-word fa-3x" style="color: var(--accent2);"></i>
                        <h5 class="mt-2">Proposal Kerja</h5>
                        <p class="text-secondary">Unduh DOCX</p>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="files/Laporan_Keuangan.xlsx" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <div class="card-custom text-center">
                        <i class="far fa-file-excel fa-3x" style="color: #10b981;"></i>
                        <h5 class="mt-2">Laporan Keuangan</h5>
                        <p class="text-secondary">Unduh XLSX</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5 style="font-family: 'Orbitron'; background: linear-gradient(135deg, var(--accent), var(--accent2)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">UKM PEMOGRAMAN</h5>
                <p class="text-secondary mt-2">Komunitas pengembang teknologi Universitas Bangka Belitung. Berkarya, berinovasi, berprestasi.</p>
            </div>
            <div class="col-md-2 mb-3">
                <h6>Menu</h6>
                <ul class="list-unstyled">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-3">
                <h6>Kontak</h6>
                <ul class="list-unstyled text-secondary">
                    <li><i class="fas fa-envelope me-2"></i>ukm.pemograman@unibang.ac.id</li>
                    <li><i class="fas fa-phone me-2"></i>+62 812 3456 7890</li>
                </ul>
            </div>
            <div class="col-md-3 mb-3">
                <h6>Ikuti Kami</h6>
                <div class="social-icons">
                    <a href="https://instagram.com/ukmpemograman" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                    <a href="https://github.com/ukmpemograman" target="_blank" rel="noopener"><i class="fab fa-github"></i></a>
                    <a href="https://youtube.com/@ukmpemograman" target="_blank" rel="noopener"><i class="fab fa-youtube"></i></a>
                    <a href="https://linkedin.com/company/ukmpemograman" target="_blank" rel="noopener"><i class="fab fa-linkedin"></i></a>
                </div>
            </div>
        </div>
        <hr style="border-color: var(--border-color);">
        <p class="text-center text-secondary mb-0">&copy; 2025 UKM Pemograman UNICODE UNIBANG. All rights reserved.</p>
    </div>
</footer>

<!-- Back to Top Button -->
<button class="back-to-top" id="backToTop" title="Kembali ke atas"><i class="fas fa-arrow-up"></i></button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<script>
    AOS.init({ duration: 800, once: false });

    // Particles
    particlesJS("particles-js", {
        "particles": {
            "number": { "value": 80, "density": { "enable": true, "value_area": 800 } },
            "color": { "value": "#00d4ff" },
            "shape": { "type": "circle" },
            "opacity": { "value": 0.5, "random": false },
            "size": { "value": 3, "random": true },
            "line_linked": { "enable": true, "distance": 150, "color": "#00d4ff", "opacity": 0.4, "width": 1 },
            "move": { "enable": true, "speed": 2, "direction": "none", "random": false, "straight": false, "out_mode": "out", "bounce": false }
        },
        "interactivity": {
            "detect_on": "canvas",
            "events": { "onhover": { "enable": true, "mode": "repulse" }, "onclick": { "enable": true, "mode": "push" }, "resize": true },
            "modes": { "repulse": { "distance": 100, "duration": 0.4 }, "push": { "particles_nb": 4 } }
        },
        "retina_detect": true
    });

    // Scroll Progress
    window.addEventListener('scroll', () => {
        const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrolled = (winScroll / height) * 100;
        document.getElementById('scrollProgress').style.width = scrolled + '%';
    });

    // Back to Top
    window.addEventListener('scroll', function() {
        const btn = document.getElementById('backToTop');
        btn.style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
    document.getElementById('backToTop').addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // ========== KEAMANAN EXTRA + ANTI INSPECT ==========
    // Disable right-click context menu
    document.addEventListener('contextmenu', event => event.preventDefault());

    // Disable F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
    document.onkeydown = function(e) {
        if (e.keyCode == 123 || // F12
            (e.ctrlKey && e.shiftKey && (e.keyCode == 73 || e.keyCode == 74)) || // Ctrl+Shift+I/J
            (e.ctrlKey && e.keyCode == 85)) { // Ctrl+U
            return false;
        }
    };

    // Smooth reveal saat scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('aos-animate');
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('[data-aos]').forEach(el => observer.observe(el));
</script>
</body>
</html>