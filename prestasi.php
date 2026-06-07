<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);

// ========== DATA PRESTASI (DUMMY) ==========
$prestasi = [
    [
        'id' => 1,
        'nama' => 'Tim Alpha',
        'anggota' => 'Andi, Sari, Bima',
        'kategori' => 'Lomba',
        'juara' => 'Juara 2',
        'kejuaraan' => 'Hackathon Nasional 2024',
        'tingkat' => 'Nasional',
        'tahun' => 2024,
        'deskripsi' => 'Tim Alpha berhasil mengembangkan aplikasi manajemen sampah berbasis AI yang memukau dewan juri. Solusi inovatif ini berhasil menyisihkan 150 tim dari seluruh Indonesia.',
        'pengalaman' => 'Mendapatkan mentoring langsung dari praktisi industri, belajar bekerja di bawah tekanan, dan membangun jaringan dengan developer nasional.',
        'foto' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=500',
        'link' => '#'
    ],
    [
        'id' => 2,
        'nama' => 'Tim Beta',
        'anggota' => 'Cahyo, Eka, Rian',
        'kategori' => 'Lomba',
        'juara' => 'Juara 1',
        'kejuaraan' => 'Kompetisi Web Design Regional',
        'tingkat' => 'Regional',
        'tahun' => 2024,
        'deskripsi' => 'Membangun website profil UKM dengan teknologi React dan Bootstrap dalam waktu 24 jam. Desain responsif dan performa tinggi menjadi kunci kemenangan.',
        'pengalaman' => 'Mengasah keterampilan frontend, bekerja dalam tim, dan memahami prinsip UI/UX yang baik.',
        'foto' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=500',
        'link' => '#'
    ],
    [
        'id' => 3,
        'nama' => 'Tim Gamma',
        'anggota' => 'Dina, Fajar, Gita',
        'kategori' => 'Lomba',
        'juara' => 'Harapan 1',
        'kejuaraan' => 'Kompetisi AI Tingkat Nasional',
        'tingkat' => 'Nasional',
        'tahun' => 2023,
        'deskripsi' => 'Membuat model machine learning untuk prediksi stok barang UMKM. Akurasi tinggi dan implementasi sederhana menjadi daya tarik.',
        'pengalaman' => 'Belajar data science, kolaborasi riset, dan presentasi di depan akademisi.',
        'foto' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=500',
        'link' => '#'
    ],
    [
        'id' => 4,
        'nama' => 'Tim Delta',
        'anggota' => 'Ayu, Rian, Cahyo',
        'kategori' => 'Akademik',
        'juara' => 'Best Paper',
        'kejuaraan' => 'Seminar Nasional Informatika',
        'tingkat' => 'Nasional',
        'tahun' => 2023,
        'deskripsi' => 'Mempresentasikan paper tentang implementasi IoT di sektor pertanian. Paper diterbitkan di jurnal terindeks.',
        'pengalaman' => 'Menulis karya ilmiah, presentasi akademik, dan diskusi dengan profesor.',
        'foto' => 'https://images.unsplash.com/photo-1551288049-b5e8a3a9e0ba?w=500',
        'link' => '#'
    ],
    [
        'id' => 5,
        'nama' => 'Tim Epsilon',
        'anggota' => 'Eka, Dina, Sari',
        'kategori' => 'Sosial',
        'juara' => 'Penghargaan Inovasi',
        'kejuaraan' => 'Pengmas Award 2024',
        'tingkat' => 'Universitas',
        'tahun' => 2024,
        'deskripsi' => 'Mengajar coding di desa binaan dan menciptakan aplikasi sederhana untuk UMKM lokal.',
        'pengalaman' => 'Berkontribusi langsung ke masyarakat, mengajar, dan memahami kebutuhan pengguna.',
        'foto' => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=500',
        'link' => '#'
    ],
    [
        'id' => 6,
        'nama' => 'Tim Zeta',
        'anggota' => 'Bima, Fajar, Gita',
        'kategori' => 'Lomba',
        'juara' => 'Juara 3',
        'kejuaraan' => 'Game Development Jam',
        'tingkat' => 'Nasional',
        'tahun' => 2024,
        'deskripsi' => 'Membuat game edukasi anak dalam waktu 48 jam menggunakan Unity. Kreativitas dan edukasi menjadi nilai tambah.',
        'pengalaman' => 'Game development, manajemen waktu, dan pitching produk.',
        'foto' => 'https://images.unsplash.com/photo-1552820728-8b83bb6b2b25?w=500',
        'link' => '#'
    ],
];

$kategori_list = ['All', 'Lomba', 'Akademik', 'Sosial'];
$tahun_list = array_unique(array_column($prestasi, 'tahun'));
rsort($tahun_list);

// Security Headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://images.unsplash.com;");
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Prestasi - UKM Pemograman UNICODE UNIBANG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --dark-bg: #0a0a0a;
            --card-bg: #141414;
            --border-color: #2a2a2a;
            --accent: #00d4ff;
            --accent2: #7b2ff7;
            --gold: #ffd700;
            --text-primary: #e0e0e0;
            --text-secondary: #aaaaaa;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-primary);
            margin: 0;
            padding-top: 76px;
            overflow-x: hidden;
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
        .card-prestasi {
            background: var(--card-bg); border: 1px solid var(--border-color);
            border-radius: 20px; overflow: hidden; transition: all 0.3s;
        }
        .card-prestasi:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0,212,255,0.2);
            border-color: var(--accent);
        }
        .card-prestasi img {
            width: 100%; height: 200px; object-fit: cover;
            transition: transform 0.5s;
        }
        .card-prestasi:hover img { transform: scale(1.1); }
        .badge-juara {
            position: absolute; top: 15px; right: 15px;
            background: var(--gold); color: #000; font-weight: 700;
            padding: 5px 15px; border-radius: 20px; font-size: 0.8rem;
        }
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
        .breadcrumb-custom { background: transparent; padding: 10px 0; font-size: 0.9rem; }
        .breadcrumb-custom a { color: var(--accent); text-decoration: none; }
        .breadcrumb-custom .active { color: var(--text-secondary); }

        /* Filter */
        .filter-btn {
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--text-primary);
            padding: 8px 20px;
            border-radius: 30px;
            margin: 0 5px;
            cursor: pointer;
            transition: 0.3s;
        }
        .filter-btn.active, .filter-btn:hover {
            background: var(--accent);
            color: #000;
            border-color: var(--accent);
        }

        /* Chart containers */
        .chart-container {
            position: relative;
            margin: auto;
            max-width: 600px;
        }

        /* Stat cards */
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            transition: 0.3s;
        }
        .stat-card:hover { border-color: var(--accent); }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Modal Detail */
        .modal-detail {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        .modal-detail.active { display: flex; }
        .modal-detail-content {
            background: var(--card-bg);
            border: 1px solid var(--accent);
            border-radius: 24px;
            padding: 30px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            color: var(--text-primary);
            position: relative;
            animation: modalIn 0.3s ease;
        }
        @keyframes modalIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--accent);
        }

        /* Back to top */
        .back-to-top {
            position: fixed; bottom: 30px; right: 30px; background: var(--accent); color: #000;
            border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 20px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            transition: 0.3s; z-index: 999; display: none;
        }
        .back-to-top:hover { box-shadow: 0 0 20px rgba(0,212,255,0.8); }

        #particles-js { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.3; }
    </style>
</head>
<body>

<div id="particles-js"></div>
<button class="back-to-top" id="backToTop"><i class="fas fa-arrow-up"></i></button>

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
                <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="gallery.php">Gallery</a></li>
                <li class="nav-item"><a class="nav-link active" href="prestasi.php">Prestasi</a></li>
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
        <span class="active">Prestasi</span>
    </nav>
</div>

<!-- Hero Section -->
<section class="py-5" style="background: radial-gradient(circle at 10% 20%, #1a1a2e, #0a0a0a);">
    <div class="container text-center" data-aos="fade-up">
        <h1 class="fw-bold" style="font-size: 2.8rem; background: linear-gradient(to right, #fff, #00d4ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">🏆 Prestasi UKM</h1>
        <p class="lead text-secondary">Bukti nyata dedikasi dan kerja keras anggota dalam mengharumkan nama UKM Pemograman.</p>
    </div>
</section>

<!-- Statistik Angka Otomatis -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <div class="row g-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="fas fa-trophy fa-2x" style="color: var(--gold);"></i>
                    <div class="stat-number mt-2" id="totalJuara">0</div>
                    <p class="text-secondary">Total Prestasi</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="fas fa-medal fa-2x" style="color: var(--accent);"></i>
                    <div class="stat-number mt-2" id="juara1">0</div>
                    <p class="text-secondary">Juara 1</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="fas fa-globe-asia fa-2x" style="color: var(--accent2);"></i>
                    <div class="stat-number mt-2" id="tingkatNasional">0</div>
                    <p class="text-secondary">Tingkat Nasional</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <i class="fas fa-users fa-2x" style="color: #10b981;"></i>
                    <div class="stat-number mt-2" id="totalAnggotaTerlibat">0</div>
                    <p class="text-secondary">Anggota Terlibat</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Grafik Batang & Pie -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Visualisasi Prestasi</h2>
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Filter & Card Prestasi -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Daftar Prestasi</h2>
        <div class="text-center mb-4" data-aos="fade-up" id="filterButtons">
            <?php foreach ($kategori_list as $kat): ?>
                <button class="filter-btn <?= $kat=='All'?'active':'' ?>" data-cat="<?= $kat ?>"><?= $kat ?></button>
            <?php endforeach; ?>
            <select id="tahunFilter" class="filter-btn" style="margin-left:10px;">
                <option value="All">Semua Tahun</option>
                <?php foreach ($tahun_list as $th): ?>
                    <option value="<?= $th ?>"><?= $th ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row g-4" id="prestasiGrid" data-aos="fade-up">
            <?php foreach ($prestasi as $p): ?>
            <div class="col-md-6 col-lg-4 prestasi-item" data-cat="<?= $p['kategori'] ?>" data-tahun="<?= $p['tahun'] ?>" data-id="<?= $p['id'] ?>">
                <div class="card-prestasi position-relative">
                    <img src="<?= $p['foto'] ?>" alt="<?= htmlspecialchars($p['kejuaraan']) ?>">
                    <span class="badge-juara"><?= $p['juara'] ?></span>
                    <div class="p-3">
                        <h5><?= htmlspecialchars($p['kejuaraan']) ?></h5>
                        <p class="text-secondary mb-1"><i class="fas fa-calendar-alt me-1"></i> <?= $p['tahun'] ?> | <i class="fas fa-flag me-1"></i> <?= $p['tingkat'] ?></p>
                        <p class="text-secondary mb-2">Oleh: <?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['anggota']) ?>)</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-sm btn-outline-info detail-btn" data-id="<?= $p['id'] ?>"><i class="fas fa-info-circle"></i> Detail</button>
                            <div>
                                <button class="btn btn-sm btn-outline-light share-btn" title="Bagikan"><i class="fas fa-share-alt"></i></button>
                                <button class="btn btn-sm btn-outline-light download-btn" title="Download"><i class="fas fa-download"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Modal Detail Prestasi -->
<div class="modal-detail" id="detailModal">
    <div class="modal-detail-content">
        <span class="modal-close" id="modalClose">&times;</span>
        <img id="modalFoto" src="" alt="" style="width:100%; border-radius:12px; margin-bottom:20px;">
        <h4 id="modalJuara"></h4>
        <h5 id="modalKejuaraan" style="color: var(--accent);"></h5>
        <p id="modalAnggota" class="text-secondary"></p>
        <p id="modalDeskripsi" class="text-secondary"></p>
        <div id="modalPengalaman" class="card-custom mt-3">
            <h6>🧠 Pengalaman Berharga</h6>
            <p id="modalPengalamanText" class="mb-0"></p>
        </div>
    </div>
</div>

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
                    <li><a href="prestasi.php">Prestasi</a></li>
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
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-github"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
        </div>
        <hr style="border-color: var(--border-color);">
        <p class="text-center text-secondary mb-0">&copy; 2025 UKM Pemograman UNICODE UNIBANG.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<script>
    AOS.init({ duration: 800, once: false });
    particlesJS("particles-js", {
        "particles": {
            "number": { "value": 60, "density": { "enable": true, "value_area": 800 } },
            "color": { "value": "#00d4ff" },
            "shape": { "type": "circle" },
            "opacity": { "value": 0.5 },
            "size": { "value": 3, "random": true },
            "line_linked": { "enable": true, "distance": 150, "color": "#00d4ff", "opacity": 0.4, "width": 1 },
            "move": { "enable": true, "speed": 2 }
        },
        "interactivity": {
            "detect_on": "canvas",
            "events": { "onhover": { "enable": true, "mode": "repulse" }, "onclick": { "enable": true, "mode": "push" } },
            "modes": { "repulse": { "distance": 100 } }
        }
    });

    // Back to top
    window.addEventListener('scroll', () => {
        document.getElementById('backToTop').style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
    document.getElementById('backToTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // ========== DATA ==========
    const prestasiData = <?= json_encode($prestasi) ?>;

    // ========== STATISTIK OTOMATIS ==========
    const totalJuara = prestasiData.length;
    const juara1 = prestasiData.filter(p => p.juara.includes('1')).length;
    const tingkatNasional = prestasiData.filter(p => p.tingkat === 'Nasional').length;
    const totalAnggotaTerlibat = [...new Set(prestasiData.flatMap(p => p.anggota.split(', ')))].length;

    document.getElementById('totalJuara').textContent = totalJuara;
    document.getElementById('juara1').textContent = juara1;
    document.getElementById('tingkatNasional').textContent = tingkatNasional;
    document.getElementById('totalAnggotaTerlibat').textContent = totalAnggotaTerlibat;

    // ========== GRAFIK BATANG (JUMLAH PER TAHUN) ==========
    const tahunCount = {};
    prestasiData.forEach(p => {
        tahunCount[p.tahun] = (tahunCount[p.tahun] || 0) + 1;
    });
    const labelsBar = Object.keys(tahunCount).sort();
    const dataBar = labelsBar.map(t => tahunCount[t]);

    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: labelsBar,
            datasets: [{
                label: 'Jumlah Prestasi',
                data: dataBar,
                backgroundColor: ['#00d4ff', '#7b2ff7', '#ffd700', '#10b981']
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: '#aaa' } } },
            scales: {
                x: { ticks: { color: '#aaa' }, grid: { color: '#2a2a2a' } },
                y: { ticks: { color: '#aaa', stepSize: 1 }, grid: { color: '#2a2a2a' } }
            }
        }
    });

    // ========== GRAFIK PIE (KATEGORI) ==========
    const catCount = {};
    prestasiData.forEach(p => {
        catCount[p.kategori] = (catCount[p.kategori] || 0) + 1;
    });
    new Chart(document.getElementById('pieChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(catCount),
            datasets: [{
                data: Object.values(catCount),
                backgroundColor: ['#ffd700', '#00d4ff', '#7b2ff7', '#10b981']
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: '#aaa' } } }
        }
    });

    // ========== FILTER ==========
    const filterBtns = document.querySelectorAll('.filter-btn[data-cat]');
    const tahunFilter = document.getElementById('tahunFilter');
    const items = document.querySelectorAll('.prestasi-item');

    function applyFilters() {
        const activeCat = document.querySelector('.filter-btn.active').dataset.cat;
        const activeTahun = tahunFilter.value;
        items.forEach(item => {
            const cat = item.dataset.cat;
            const tahun = item.dataset.tahun;
            const matchCat = activeCat === 'All' || cat === activeCat;
            const matchTahun = activeTahun === 'All' || tahun === activeTahun;
            item.style.display = matchCat && matchTahun ? 'block' : 'none';
        });
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            applyFilters();
        });
    });
    tahunFilter.addEventListener('change', applyFilters);

    // ========== MODAL DETAIL ==========
    const modal = document.getElementById('detailModal');
    const modalClose = document.getElementById('modalClose');
    document.querySelectorAll('.detail-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = parseInt(btn.dataset.id);
            const data = prestasiData.find(p => p.id === id);
            if (!data) return;
            document.getElementById('modalFoto').src = data.foto;
            document.getElementById('modalJuara').textContent = data.juara;
            document.getElementById('modalKejuaraan').textContent = data.kejuaraan;
            document.getElementById('modalAnggota').textContent = `Oleh: ${data.nama} (${data.anggota}) | ${data.tahun} | ${data.tingkat}`;
            document.getElementById('modalDeskripsi').textContent = data.deskripsi;
            document.getElementById('modalPengalamanText').textContent = data.pengalaman;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });
    modalClose.addEventListener('click', () => {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    });
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.classList.contains('active')) modalClose.click(); });

    // Share & Download (dummy)
    document.querySelectorAll('.share-btn').forEach(btn => btn.addEventListener('click', () => alert('Bagikan tautan prestasi ini!')));
    document.querySelectorAll('.download-btn').forEach(btn => btn.addEventListener('click', () => alert('Mengunduh data prestasi...')));

    // Disable right-click (opsional)
    // document.addEventListener('contextmenu', e => e.preventDefault());
</script>
</body>
</html>