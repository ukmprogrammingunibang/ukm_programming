<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);

// Data dummy jumlah anggota per tahun
$anggota_per_tahun = [
    2026 => 85,
    2027 => 120,
    2028 => 175,
    2029 => 240,
    2030 => 310
];

// ========== KEAMANAN HEADER ==========
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com https://cdn.jsdelivr.net/npm/swiper@11; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdn.jsdelivr.net/npm/swiper@11; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://images.unsplash.com https://via.placeholder.com; frame-src https://www.youtube.com;");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UKM Pemograman UNICODE UNIBANG</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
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
            padding: 0;
            overflow-x: hidden;
        }
        .navbar {
            background-color: rgba(10, 10, 10, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            padding: 0.5rem 0;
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
        .nav-link {
            color: var(--text-secondary) !important;
            transition: 0.3s;
            margin: 0 5px;
        }
        .nav-link:hover {
            color: var(--accent) !important;
        }
        .btn-outline-neon {
            border: 1px solid var(--accent);
            color: var(--accent);
            background: transparent;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-outline-neon:hover {
            background: var(--accent);
            color: #000;
            box-shadow: 0 0 15px rgba(0,212,255,0.4);
        }
        .btn-neon {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            border: none;
            color: #fff;
            padding: 10px 30px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-neon:hover {
            box-shadow: 0 0 20px rgba(0,212,255,0.6);
            transform: translateY(-2px);
            color: #fff;
        }
        .hero {
            padding: 120px 0 80px;
            text-align: left;
            position: relative;
            background: radial-gradient(circle at 30% 50%, #1a1a2e 0%, #0a0a0a 70%);
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 80%;
            height: 200%;
            background: radial-gradient(circle, rgba(0,212,255,0.1) 0%, transparent 70%);
            transform: rotate(-15deg);
            pointer-events: none;
        }
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            line-height: 1.2;
            background: linear-gradient(to right, #ffffff, #00d4ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero .lead {
            color: var(--text-secondary);
            font-size: 1.2rem;
            max-width: 600px;
        }
        .hero .btn-container { margin-top: 30px; }
        .section-title {
            font-weight: 700;
            margin-bottom: 40px;
            position: relative;
            display: inline-block;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            border-radius: 2px;
        }
        .card-custom {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px 25px;
            transition: all 0.3s;
            height: 100%;
            color: var(--text-primary);
        }
        .card-custom:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 212, 255, 0.1);
            border-color: var(--accent);
        }
        .card-custom i {
            font-size: 2.5rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .card-custom h5 { font-weight: 600; margin: 15px 0 10px; }
        .card-custom p { color: var(--text-secondary); font-size: 0.95rem; }
        .img-card {
            background-color: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }
        .img-card:hover {
            transform: scale(1.02);
            box-shadow: 0 0 25px rgba(0, 212, 255, 0.2);
        }
        .img-card img { width: 100%; height: 200px; object-fit: cover; }
        .img-card .caption { padding: 15px; }
        .info-board {
            background: linear-gradient(145deg, #141414, #1e1e1e);
            border-radius: 16px;
            padding: 30px;
            border: 1px solid var(--border-color);
        }
        .info-board .list-group-item {
            background-color: transparent;
            border-left: 3px solid var(--accent);
            color: var(--text-primary);
            margin-bottom: 10px;
            border-radius: 0 8px 8px 0;
            background-color: rgba(0,212,255,0.03);
        }
        .footer {
            background-color: #000;
            border-top: 1px solid var(--border-color);
            padding: 40px 0 20px;
            margin-top: 80px;
        }
        .footer a { color: var(--text-secondary); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--accent); }
        .footer .social-icons a {
            display: inline-block;
            width: 40px;
            height: 40px;
            line-height: 40px;
            text-align: center;
            border-radius: 50%;
            background-color: #1a1a1a;
            color: var(--accent);
            margin-right: 8px;
            transition: 0.3s;
        }
        .footer .social-icons a:hover { background-color: var(--accent); color: #000; }

        /* Counter */
        .counter-number {
            font-size: 3rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Filter dropdown */
        .year-select {
            background: var(--card-bg);
            border: 1px solid var(--accent);
            color: var(--text-primary);
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 1rem;
            cursor: pointer;
        }
        .year-select:focus { outline: none; }

        /* Timeline (Memory Lane) */
        .swiper {
            width: 100%;
            padding-bottom: 50px;
        }
        .swiper-slide {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: 0.3s;
        }
        .swiper-slide:hover {
            border-color: var(--accent);
            transform: scale(1.02);
        }
        .swiper-pagination-bullet { background: var(--accent); }
        .swiper-button-next, .swiper-button-prev { color: var(--accent); }

        /* FAQ */
        .accordion-button {
            background-color: var(--card-bg);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .accordion-button:not(.collapsed) {
            background-color: var(--accent);
            color: #000;
        }
        .accordion-item {
            background-color: transparent;
            border: none;
            margin-bottom: 10px;
        }

        /* Video Embed */
        .video-wrapper {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }
        .video-wrapper iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
 .org-chart-wrapper { position: relative; }
    .org-node {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        min-width: 100px;
        transition: transform 0.3s, box-shadow 0.3s;
        margin-bottom: 1rem;
    }
    .org-node:hover { transform: scale(1.05); }
    .org-node.chairman { margin: 0 auto; display: table; }
    .org-photo {
        width: 70px; height: 70px; border-radius: 50%;
        border: 2px solid var(--accent); object-fit: cover;
    }
    .small-node .org-photo { width: 45px; height: 45px; }
    .org-name { font-weight: 600; color: var(--text-primary); font-size: 0.9rem; margin-top: 0.3rem; }
    .org-year { font-size: 0.75rem; color: var(--text-secondary); }
    .org-line-horizontal {
        width: 80%; height: 2px; background: linear-gradient(90deg, transparent, var(--accent), transparent);
        margin: 1rem auto 0.5rem;
    }
    .org-row { margin-top: -0.5rem; }
    .proker-card { transition: all 0.4s ease; }
    .proker-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,212,255,0.2); }
    .quote-card .btn-outline-neon { font-size: 0.8rem; padding: 5px 12px; }
    .liked { background: var(--accent); color: #000; }
        /* Live Clock */
        #liveClock {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.2rem;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        #particles-js { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.3; }
    </style>
</head>
<body>

<!-- Particle Background -->
<div id="particles-js"></div>

<!-- NAVBAR (LOGO KIRI, LINK TENGAH, TOMBOL KANAN) -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">UKM PEMOGRAMAN UNICODE UNIBANG</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" style="border-color: var(--accent);">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Link Tengah -->
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="gallery.php">Gallery</a></li>
                <li class="nav-item"><a class="nav-link" href="prestasi.php">Prestasi</a></li>
                <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                <li class="nav-item"><a class="nav-link" href="#info">Info</a></li>
                   <li class="nav-item"><a class="nav-link" href="book.php">portofolio</a></li>
            </ul>
            <!-- Tombol Kanan -->
            <ul class="navbar-nav ms-auto">
                <?php if ($is_logged_in): ?>
                    <li class="nav-item"><a href="dashboard.php?token=<?= $_SESSION['dashboard_token'] ?? '' ?>" class="btn btn-neon">Dashboard</a></li>
                <?php else: ?>
                    <li class="nav-item"><a href="login.php" class="btn btn-outline-neon me-2">Login</a></li>
                    <li class="nav-item"><a href="buat_akun_ukm_pemograman.php" class="btn btn-neon">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7" data-aos="fade-right">
                <h1>Wujudkan Kreativitas<br>Tanpa Batas dalam Coding</h1>
                <p class="lead mt-3">UKM Pemograman UNICODE UNIBANG – tempat berkumpulnya para pengembang, inovator, dan calon pemimpin teknologi masa depan.</p>
                <div class="btn-container">
                    <?php if (!$is_logged_in): ?>
                        <a href="buat_akun_ukm_pemograman.php" class="btn btn-neon btn-lg me-3">Gabung Sekarang</a>
                    <?php endif; ?>
                    <a href="#fitur" class="btn btn-outline-neon btn-lg">Jelajahi</a>
                </div>
            </div>
            <div class="col-lg-5 text-center mt-4 mt-lg-0" data-aos="fade-left">
                <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='300' viewBox='0 0 400 300' fill='none'%3E%3Crect width='400' height='300' rx='20' fill='%23141414' stroke='%232a2a2a' stroke-width='2'/%3E%3Ccircle cx='200' cy='150' r='80' stroke='%2300d4ff' stroke-width='4' fill='none' stroke-dasharray='8 8'/%3E%3Ccircle cx='200' cy='150' r='40' fill='%2300d4ff' fill-opacity='0.3'/%3E%3Ctext x='200' y='155' text-anchor='middle' fill='white' font-size='20' font-family='Orbitron'%3E%3C/text%3E%3C/svg%3E" alt="Hero Illustration" class="img-fluid" style="max-width: 400px;">
            </div>
        </div>
    </div>
</section>

<!-- STATISTIK ANGGOTA DENGAN FILTER TAHUN & ANIMASI COUNTER -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Statistik Anggota UKM</h2>
        <div class="row align-items-center">
            <div class="col-md-6 mb-4 mb-md-0">
                <div class="card-custom text-center">
                    <i class="fas fa-users"></i>
                    <h5>Total Anggota Aktif</h5>
                    <div class="counter-number" id="memberCounter">0</div>
                    <div class="mt-3">
                        <select id="yearSelect" class="year-select">
                            <?php foreach ($anggota_per_tahun as $year => $count): ?>
                                <option value="<?= $year ?>|<?= $count ?>">Tahun <?= $year ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <small class="text-secondary mt-2 d-block">Pilih tahun untuk melihat proyeksi jumlah anggota</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="card-custom text-center p-3">
                            <i class="fas fa-user-cog fa-2x"></i>
                            <h6 class="mt-2">Pengurus</h6>
                            <div class="counter-number" id="pengurusCounter">0</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card-custom text-center p-3">
                            <i class="fas fa-project-diagram fa-2x"></i>
                            <h6 class="mt-2">Proyek Aktif</h6>
                            <div class="counter-number">5</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card-custom text-center p-3">
                            <i class="fas fa-trophy fa-2x"></i>
                            <h6 class="mt-2">Prestasi</h6>
                            <div class="counter-number" id="prestasiCounter">0</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card-custom text-center p-3">
                            <i class="fas fa-calendar-alt fa-2x"></i>
                            <h6 class="mt-2">Event Tahunan</h6>
                            <div class="counter-number">12</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FITUR UTAMA (12 Card) -->
<section id="fitur" class="py-5">
    <div class="container">
        <h2 class="section-title mb-5" data-aos="fade-up">Mengapa Bergabung?</h2>
        <div class="row g-4">
            <?php
            $fitur = [
                ['icon' => 'fas fa-laptop-code', 'title' => 'Belajar Coding Intensif', 'desc' => 'Kurikulum terstruktur dari dasar hingga mahir dengan mentor berpengalaman.'],
                ['icon' => 'fas fa-project-diagram', 'title' => 'Proyek Kolaboratif', 'desc' => 'Kerjakan proyek nyata bersama tim untuk portofolio profesional.'],
                ['icon' => 'fas fa-trophy', 'title' => 'Kompetisi & Prestasi', 'desc' => 'Ikuti lomba tingkat nasional dengan dukungan penuh dari UKM.'],
                ['icon' => 'fas fa-users', 'title' => 'Komunitas Solid', 'desc' => 'Diskusi, sharing, dan networking dengan sesama penggiat IT.'],
                ['icon' => 'fas fa-chalkboard-teacher', 'title' => 'Workshop Rutin', 'desc' => 'Update skill terbaru lewat workshop setiap bulan.'],
                ['icon' => 'fas fa-certificate', 'title' => 'Sertifikat Resmi', 'desc' => 'Dapatkan sertifikat yang diakui untuk menunjang karir.'],
                ['icon' => 'fas fa-hands-helping', 'title' => 'Mentoring 1-on-1', 'desc' => 'Bimbingan personal dari senior sesuai minat Anda.'],
                ['icon' => 'fas fa-globe', 'title' => 'Jaringan Luas', 'desc' => 'Terhubung dengan alumni dan praktisi industri teknologi.'],
                ['icon' => 'fas fa-code-branch', 'title' => 'Open Source', 'desc' => 'Kontribusi ke proyek open source dan bangun reputasi.'],
                ['icon' => 'fas fa-briefcase', 'title' => 'Peluang Karir', 'desc' => 'Akses informasi lowongan dan magang eksklusif.'],
                ['icon' => 'fas fa-microphone', 'title' => 'Public Speaking', 'desc' => 'Asah kemampuan presentasi dan komunikasi.'],
                ['icon' => 'fas fa-heart', 'title' => 'Kegiatan Sosial', 'desc' => 'Ikut serta dalam pengabdian masyarakat berbasis teknologi.']
            ];
            foreach ($fitur as $f):
            ?>
            <div class="col-md-4 col-lg-3" data-aos="zoom-in-up">
                <div class="card-custom text-center">
                    <i class="<?= $f['icon'] ?>"></i>
                    <h5><?= $f['title'] ?></h5>
                    <p><?= $f['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- VIDEO PROMOSI & DOKUMENTASI -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Video Kami</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <h5 class="text-center mb-3">Promosi UKM</h5>
                <div class="video-wrapper">
                    <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video Promosi UKM" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>
            <div class="col-md-4">
                <h5 class="text-center mb-3">Kegiatan Mentoring</h5>
                <div class="video-wrapper">
                    <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video Kegiatan" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>
            <div class="col-md-4">
                <h5 class="text-center mb-3">Dokumentasi Hackathon</h5>
                <div class="video-wrapper">
                    <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Video Dokumentasi" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ANIMASI PERJALANAN UKM (MEMORY LANE SWIPER) -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Perjalanan UKM (Memory Lane)</h2>
        <div class="swiper mySwiper">
            <div class="swiper-wrapper">
                <div class="swiper-slide">
                    <h4>2020</h4>
                    <p>Berdiri dari komunitas kecil penggiat coding di kampus.</p>
                    <i class="fas fa-seedling fa-3x mt-3" style="color: var(--accent);"></i>
                </div>
                <div class="swiper-slide">
                    <h4>2022</h4>
                    <p>Juara 2 Hackathon Nasional, titik balik organisasi.</p>
                    <i class="fas fa-medal fa-3x mt-3" style="color: var(--accent);"></i>
                </div>
                <div class="swiper-slide">
                    <h4>2024</h4>
                    <p>Ekspansi divisi: Komunikasi Digital, Pengmas, 12 kelompok.</p>
                    <i class="fas fa-expand fa-3x mt-3" style="color: var(--accent);"></i>
                </div>
                <div class="swiper-slide">
                    <h4>2025</h4>
                    <p>Portal digital dan sistem manajemen anggota modern.</p>
                    <i class="fas fa-rocket fa-3x mt-3" style="color: var(--accent);"></i>
                </div>
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </div>
</section>

<!-- TESTIMONI ANGGOTA -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Apa Kata Mereka?</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <img src="https://i.pravatar.cc/100?img=1" class="rounded-circle mb-3" width="80">
                    <h5>Andi</h5>
                    <p class="text-secondary">"UKM ini membuka jalan saya menjadi full‑stack developer. Mentoring sangat membantu!"</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <img src="https://i.pravatar.cc/100?img=5" class="rounded-circle mb-3" width="80">
                    <h5>Sari</h5>
                    <p class="text-secondary">"Lingkungannya suportif, banyak teman diskusi, dan kesempatan lomba melimpah."</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <img src="https://i.pravatar.cc/100?img=3" class="rounded-circle mb-3" width="80">
                    <h5>Bima</h5>
                    <p class="text-secondary">"Dari sini saya berani ikut hackathon dan sekarang magang di startup."</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PROGRAM KERJA -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Program Kerja</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-week fa-2x"></i>
                    <h5>Mingguan</h5>
                    <p>Mentoring rutin tiap Sabtu, diskusi kelompok, review kode.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-alt fa-2x"></i>
                    <h5>Bulanan</h5>
                    <p>Workshop eksternal, lomba internal, evaluasi proyek.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-custom text-center">
                    <i class="fas fa-calendar-check fa-2x"></i>
                    <h5>Tahunan</h5>
                    <p>Hackathon besar, RAT, pemilihan pengurus baru.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- GALERI -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container">
        <h2 class="section-title mb-5" data-aos="fade-up">Galeri Aktivitas</h2>
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up">
                <div class="img-card">
                    <img src="https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=500" alt="Coding Session">
                    <div class="caption"><h6>Sesi Coding Bersama</h6><small class="text-secondary">Mentoring rutin tiap pekan</small></div>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="img-card">
                    <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?w=500" alt="Workshop">
                    <div class="caption"><h6>Workshop Web Dev</h6><small class="text-secondary">Belajar React & Laravel</small></div>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="img-card">
                    <img src="https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=500" alt="Hackathon">
                    <div class="caption"><h6>Hackathon Nasional</h6><small class="text-secondary">Juara 2 tingkat nasional</small></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PAPAN INFORMASI & FAQ + JAM REAL-TIME -->
<section id="info" class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-6" data-aos="fade-up">
                <h2 class="section-title mb-4">Informasi Terkini</h2>
                <div class="info-board">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-bullhorn me-3" style="color: var(--accent);"></i>
                            <div><strong>Pendaftaran Lomba Coding 2025</strong><br><small class="text-secondary">Batas akhir 30 Mei 2025</small></div>
                        </li>
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-calendar-alt me-3" style="color: var(--accent);"></i>
                            <div><strong>Jadwal Mentoring Bulan Ini</strong><br><small class="text-secondary">Setiap Sabtu, pukul 13.00 WIB</small></div>
                        </li>
                        <li class="list-group-item d-flex align-items-center">
                            <i class="fas fa-user-plus me-3" style="color: var(--accent);"></i>
                            <div><strong>Open Recruitment Divisi Pengembang</strong><br><small class="text-secondary">Kirim portofolio sebelum 15 Juni</small></div>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6 mt-4 mt-lg-0" data-aos="fade-up" data-aos-delay="100">
                <h2 class="section-title mb-4">Pertanyaan Umum</h2>
                <div class="accordion" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">Bagaimana cara mendaftar?</button></h2>
                        <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion"><div class="accordion-body text-secondary">Klik tombol Daftar di pojok kanan atas, isi form, dan akun Anda langsung aktif.</div></div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">Apakah ada biaya pendaftaran?</button></h2>
                        <div id="faq2" class="accordion-collapse collapse"><div class="accordion-body text-secondary">Tidak, pendaftaran gratis untuk seluruh mahasiswa Unibang.</div></div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">Kapan mentoring diadakan?</button></h2>
                        <div id="faq3" class="accordion-collapse collapse"><div class="accordion-body text-secondary">Mentoring rutin setiap Sabtu pukul 13.00 WIB di Lab Komputer Lt.3.</div></div>
                    </div>
                </div>
                <!-- JAM REAL-TIME GLOBAL -->
                <div class="text-center mt-4">
                    <h6>Jam Real‑Time Global</h6>
                    <span id="liveClock"></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CALL TO ACTION -->
<section class="py-5 text-center" style="background: radial-gradient(circle at 30% 30%, #1a1a2e, #0a0a0a);" data-aos="zoom-in">
    <h2 style="font-size: 2.5rem; background: linear-gradient(to right, #fff, #00d4ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Siap Bergabung?</h2>
    <p class="lead text-secondary">Jadilah bagian dari komunitas pengembang terbaik di kampus.</p>
    <a href="buat_akun_ukm_pemograman.php" class="btn btn-neon btn-lg mt-3">Daftar Sekarang</a>
</section>
<!-- =================================================
     PRESTASI (12 CARD, EACH WITH UP TO 10 PHOTOS SLIDER)
================================================== -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Prestasi Membanggakan</h2>
        <div class="row g-4">
            <?php for ($i = 1; $i <= 12; $i++): ?>
            <div class="col-md-6 col-lg-4" data-aos="zoom-in" data-aos-delay="<?= $i*50 ?>">
                <div class="card-custom p-0 overflow-hidden prestasi-card">
                    <!-- Slider foto (max 10 gambar) -->
                    <div class="swiper prestasiSlider<?= $i ?> position-relative">
                        <div class="swiper-wrapper">
                            <?php 
                            // Dummy 1–10 foto (gunakan placeholder)
                            $imgCount = rand(2,10); // contoh jumlah foto acak 2-10
                            for ($j = 1; $j <= $imgCount; $j++): ?>
                            <div class="swiper-slide">
                                <img src="https://via.placeholder.com/400x250/1a1a2e/00d4ff?text=Prestasi+<?= $i ?>.<?= $j ?>" class="w-100" style="height: 220px; object-fit: cover;" alt="Foto prestasi">
                            </div>
                            <?php endfor; ?>
                        </div>
                        <!-- Navigasi slider -->
                        <div class="swiper-button-next" style="color:var(--accent); --swiper-navigation-size:20px;"></div>
                        <div class="swiper-button-prev" style="color:var(--accent); --swiper-navigation-size:20px;"></div>
                        <div class="swiper-pagination"></div>
                    </div>
                    <!-- Info prestasi -->
                    <div class="p-3">
                        <h5 class="fw-bold">Juara <?= $i ?> Lomba Web Design</h5>
                        <p class="mb-1"><strong>Tahun :</strong> 202<?= rand(0,5) ?></p>
                        <p class="mb-1"><strong>Nama :</strong> Tim Kreatif <?= $i ?></p>
                        <p class="mb-1"><strong>Jurusan :</strong> Teknik Informatika</p>
                        <p><strong>Tingkat :</strong> Nasional</p>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- =================================================
     GRAFIK BATANG & LINGKARAN (CHART.JS)
================================================== -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Statistik Prestasi & Kategori</h2>
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card-custom p-4">
                    <h5 class="mb-3">Prestasi per Tahun (Batang)</h5>
                    <canvas id="barChart" height="300"></canvas>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card-custom p-4">
                    <h5 class="mb-3">Distribusi Tingkat Prestasi (Lingkaran)</h5>
                    <canvas id="pieChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =================================================
     TESTIMONIAL QUOTES (15 CARD + LIKE, COPY, SHARE)
================================================== -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Kata Mereka tentang UKM Pemrograman</h2>
        <div class="row g-4">
            <?php for ($t = 1; $t <= 15; $t++): ?>
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $t*30 ?>">
                <div class="card-custom quote-card position-relative">
                    <div class="d-flex align-items-center mb-3">
                        <img src="https://i.pravatar.cc/60?img=<?= $t ?>" class="rounded-circle me-3" width="50" height="50" alt="avatar">
                        <div>
                            <h6 class="mb-0">Anggota <?= $t ?></h6>
                            <small class="text-secondary">Teknik Informatika 202<?= rand(0,4) ?></small>
                        </div>
                    </div>
                    <p class="quote-text text-secondary mb-3" id="quoteText<?= $t ?>">
                        "UKM ini benar-benar membentuk karakter dan skill coding saya. <?= $t ?> kali lebih termotivasi!"
                    </p>
                    <div class="d-flex justify-content-start gap-2">
                        <button class="btn btn-sm btn-outline-neon like-btn" data-quote="<?= $t ?>">
                            <i class="far fa-heart"></i> <span class="like-count"><?= rand(5,50) ?></span>
                        </button>
                        <button class="btn btn-sm btn-outline-neon copy-btn" onclick="copyQuote('quoteText<?= $t ?>')">
                            <i class="far fa-copy"></i> Salin
                        </button>
                        <button class="btn btn-sm btn-outline-neon share-btn" onclick="shareQuote('quoteText<?= $t ?>')">
                            <i class="fas fa-share-alt"></i> Bagikan
                        </button>
                    </div>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- =================================================
     VISI & MISI UKM
================================================== -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Visi & Misi</h2>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card-custom h-100 text-center">
                    <i class="fas fa-eye fa-3x mb-3" style="color:var(--accent);"></i>
                    <h4>Visi</h4>
                    <p class="text-secondary">Menjadi wadah unggulan pengembangan kompetensi pemrograman dan inovasi teknologi di tingkat nasional.</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-custom h-100 text-center">
                    <i class="fas fa-bullseye fa-3x mb-3" style="color:var(--accent);"></i>
                    <h4>Misi</h4>
                    <ul class="text-secondary text-start">
                        <li>Menyelenggarakan pelatihan pemrograman terstruktur.</li>
                        <li>Mendorong partisipasi dalam kompetisi nasional.</li>
                        <li>Membangun proyek teknologi tepat guna.</li>
                        <li>Mewujudkan lingkungan kolaboratif dan inklusif.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =================================================
     CARD KELOMPOK 1–12 (LOGO, ANGGOTA, KETUA, SLOGAN)
================================================== -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Kelompok Belajar & Proyek</h2>
        <div class="row g-4">
            <?php for ($g = 1; $g <= 12; $g++): ?>
            <div class="col-md-6 col-lg-4 col-xl-3" data-aos="zoom-in" data-aos-delay="<?= $g*60 ?>">
                <div class="card-custom text-center">
                    <!-- Logo placeholder -->
                    <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" 
                         style="width:70px; height:70px; background: linear-gradient(135deg, var(--accent), var(--accent2)); color:#fff; font-weight:bold; font-size:1.5rem;">
                        K<?= $g ?>
                    </div>
                    <h5>Kelompok <?= $g ?></h5>
                    <p class="mb-1"><strong>Ketua :</strong> Andi <?= $g ?></p>
                    <p class="mb-1"><strong>Anggota :</strong> <?= rand(8,12) ?> orang</p>
                    <p class="mb-1"><strong>Tahun :</strong> 2025</p>
                    <p class="text-secondary fst-italic mt-2">"Slogan kelompok <?= $g ?>: Berkarya bersama teknologi."</p>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<!-- =================================================
     MANFAAT MENJADI ANGGOTA
================================================== -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Manfaat Bergabung</h2>
        <div class="row g-4">
            <?php
            $benefits = [
                ['icon'=>'fa-solid fa-graduation-cap','title'=>'Sertifikasi','desc'=>'Dapatkan sertifikat resmi setiap level pelatihan.'],
                ['icon'=>'fa-solid fa-network-wired','title'=>'Networking','desc'=>'Perluas jaringan dengan alumni dan profesional IT.'],
                ['icon'=>'fa-solid fa-laptop','title'=>'Akses Lab','desc'=>'Fasilitas lab komputer eksklusif untuk anggota.'],
                ['icon'=>'fa-solid fa-award','title'=>'Portofolio','desc'=>'Bangun portofolio proyek nyata untuk karir.'],
                ['icon'=>'fa-solid fa-chart-line','title'=>'Soft Skill','desc'=>'Tingkatkan kepemimpinan, komunikasi, dan kerja tim.'],
                ['icon'=>'fa-solid fa-hand-holding-heart','title'=>'Beasiswa','desc'=>'Peluang beasiswa pelatihan lanjutan dari mitra.']
            ];
            foreach($benefits as $b):
            ?>
            <div class="col-md-6 col-lg-4" data-aos="fade-up">
                <div class="card-custom text-center">
                    <i class="<?= $b['icon'] ?> fa-2x mb-3" style="color:var(--accent);"></i>
                    <h5><?= $b['title'] ?></h5>
                    <p class="text-secondary"><?= $b['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =================================================
     STRUKTUR UKM (INTERACTIVE ORGANIZATIONAL CHART)
================================================== -->
<section class="py-5" style="background-color: #0d0d0d;">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title mb-5">Struktur Organisasi UKM Pemrograman</h2>
        <div class="org-chart-wrapper">
            <!-- Ketua Umum -->
            <div class="org-node chairman" data-bs-toggle="tooltip" title="Klik untuk profil lengkap">
                <a href="identitas_lengkap.php?jabatan=ketua" class="text-decoration-none">
                    <img src="https://i.pravatar.cc/80?img=11" class="org-photo" alt="Ketua">
                    <div class="org-name">Ketua Umum</div>
                    <small class="org-year">2025</small>
                </a>
            </div>
            <div class="org-line-horizontal"></div>
            <!-- Wakil & Sekretaris & Bendahara -->
            <div class="org-row d-flex flex-wrap justify-content-center gap-4">
                <div class="org-node">
                    <a href="identitas_lengkap.php?jabatan=wakil" class="text-decoration-none">
                        <img src="https://i.pravatar.cc/80?img=5" class="org-photo" alt="Wakil">
                        <div class="org-name">Wakil Ketua</div>
                    </a>
                </div>
                <div class="org-node">
                    <a href="identitas_lengkap.php?jabatan=sekretaris" class="text-decoration-none">
                        <img src="https://i.pravatar.cc/80?img=8" class="org-photo" alt="Sekretaris">
                        <div class="org-name">Sekretaris</div>
                    </a>
                </div>
                <div class="org-node">
                    <a href="identitas_lengkap.php?jabatan=bendahara" class="text-decoration-none">
                        <img src="https://i.pravatar.cc/80?img=6" class="org-photo" alt="Bendahara">
                        <div class="org-name">Bendahara</div>
                    </a>
                </div>
            </div>
            <!-- Divisi -->
            <div class="org-divisions mt-5">
                <div class="row g-4">
                    <?php
                    $divisions = [
                        ['name'=>'Divisi Pengembang','head'=>'Pengembang','pj'=>'Kepala Divisi','member'=>['Dev A','Dev B','Dev C'],'hasHead'=>true],
                        ['name'=>'Divisi Komunikasi Digital','head'=>'Komdig','pj'=>'Koordinator','member'=>['Kominfo 1','Kominfo 2'],'hasHead'=>true],
                        ['name'=>'Divisi Humas','head'=>'Humas','pj'=>'Ketua Humas','member'=>[],'hasHead'=>false], // kosong jika tidak ada
                        ['name'=>'Divisi PSDM','head'=>'PSDM','pj'=>'Kepala PSDM','member'=>['PSDM 1'],'hasHead'=>true]
                    ];
                    foreach($divisions as $div):
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card-custom text-center h-100">
                            <h6 class="mb-3 fw-bold"><?= $div['name'] ?></h6>
                            <?php if($div['hasHead']): ?>
                            <div class="org-node small-node mb-2">
                                <a href="identitas_lengkap.php?jabatan=<?= strtolower(str_replace(' ','-',$div['head'])) ?>" class="text-decoration-none">
                                    <img src="https://i.pravatar.cc/40?img=<?= rand(1,70) ?>" class="org-photo" width="40" alt="Ketua Divisi">
                                    <div class="org-name"><?= $div['pj'] ?></div>
                                </a>
                            </div>
                            <?php else: ?>
                            <p class="text-muted fst-italic">(Jabatan masih kosong)</p>
                            <?php endif; ?>
                            <?php if(!empty($div['member'])): ?>
                            <div class="mt-2">
                                <?php foreach($div['member'] as $m): ?>
                                <span class="badge bg-dark me-1 mb-1"><?= $m ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Kelompok 1-12 -->
            <div class="mt-5">
                <h5 class="text-center mb-4">Koordinator Kelompok (PJ) & Asisten</h5>
                <div class="row g-3">
                    <?php for ($k=1; $k<=12; $k++): 
                        $hasPJ = $k%2==0 ? true : false; // contoh: setengah kelompok ada PJ
                    ?>
                    <div class="col-6 col-md-4 col-lg-2 text-center">
                        <div class="card-custom p-2">
                            <?php if($hasPJ): ?>
                            <div class="org-node small-node mx-auto">
                                <a href="identitas_lengkap.php?jabatan=pj-kelompok<?=$k?>" class="text-decoration-none">
                                    <img src="https://i.pravatar.cc/35?img=<?= $k+20 ?>" class="org-photo" width="35" alt="PJ Kel <?=$k?>">
                                    <div class="org-name">PJ Kel. <?=$k?></div>
                                </a>
                            </div>
                            <small class="d-block mt-1">Asisten 1, Asisten 2</small>
                            <small class="text-muted">Anggota: 10</small>
                            <?php else: ?>
                            <p class="text-muted fst-italic small">(PJ Kel. <?=$k?> belum terisi)</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =================================================
     CARD PROGRAM KERJA (ANIMASI SAAT SCROLL)
================================================== -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title mb-5" data-aos="fade-up">Program Kerja</h2>
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-right" data-aos-offset="200">
                <div class="card-custom text-center proker-card">
                    <i class="fas fa-calendar-week fa-3x mb-3" style="color:var(--accent);"></i>
                    <h5>Mingguan</h5>
                    <ul class="text-secondary list-unstyled">
                        <li>Mentoring Sabtu (13.00)</li>
                        <li>Review Kode Bersama</li>
                        <li>Diskusi Kelompok</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-offset="200">
                <div class="card-custom text-center proker-card">
                    <i class="fas fa-calendar-alt fa-3x mb-3" style="color:var(--accent);"></i>
                    <h5>Bulanan</h5>
                    <ul class="text-secondary list-unstyled">
                        <li>Workshop Eksternal</li>
                        <li>Lomba Internal</li>
                        <li>Evaluasi Proyek</li>
                    </ul>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-left" data-aos-offset="200">
                <div class="card-custom text-center proker-card">
                    <i class="fas fa-calendar-check fa-3x mb-3" style="color:var(--accent);"></i>
                    <h5>Tahunan</h5>
                    <ul class="text-secondary list-unstyled">
                        <li>Hackathon Besar</li>
                        <li>Rapat Akhir Tahun</li>
                        <li>Pemilihan Pengurus</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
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
                    <li><a href="about.php">About</a></li>
                    <li><a href="prestasi.php">Prestasi</a></li>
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
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-github"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
        </div>
        <hr style="border-color: var(--border-color);">
        <p class="text-center text-secondary mb-0">&copy; 2025 UKM Pemograman UNICODE UNIBANG. All rights reserved.</p>
    </div>
</footer>

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<!-- Swiper JS -->
 <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script>
    AOS.init({ duration: 800, once: false });

    // Particles
    particlesJS("particles-js", {
        "particles": {
            "number": { "value": 60, "density": { "enable": true, "value_area": 800 } },
            "color": { "value": "#00d4ff" },
            "shape": { "type": "circle" },
            "opacity": { "value": 0.5 },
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

    // Swiper (Memory Lane)
    const swiper = new Swiper('.mySwiper', {
        slidesPerView: 1,
        spaceBetween: 20,
        loop: true,
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        breakpoints: {
            768: { slidesPerView: 2 },
            1024: { slidesPerView: 3 }
        }
    });

    // ========== COUNTER ANIMATION & FILTER TAHUN ==========
    const yearSelect = document.getElementById('yearSelect');
    const memberCounter = document.getElementById('memberCounter');
    const pengurusCounter = document.getElementById('pengurusCounter');
    const prestasiCounter = document.getElementById('prestasiCounter');
    const pengurusPerTahun = {2026: 15, 2027: 22, 2028: 30, 2029: 38, 2030: 45};
    const prestasiPerTahun = {2026: 2, 2027: 4, 2028: 5, 2029: 7, 2030: 10};

    function animateCounter(element, start, end, duration = 1000) {
        const range = end - start;
        const increment = range / (duration / 16);
        let current = start;
        const timer = setInterval(() => {
            current += increment;
            if (current >= end) { current = end; clearInterval(timer); }
            element.textContent = Math.floor(current);
        }, 16);
    }

    function updateCounters(year, count) {
        const pengurus = pengurusPerTahun[year] || 0;
        const prestasi = prestasiPerTahun[year] || 0;
        animateCounter(memberCounter, 0, count);
        animateCounter(pengurusCounter, 0, pengurus);
        animateCounter(prestasiCounter, 0, prestasi);
    }

    const initial = yearSelect.value.split('|');
    if (initial.length === 2) updateCounters(initial[0], parseInt(initial[1]));
    yearSelect.addEventListener('change', function() {
        const [year, count] = this.value.split('|');
        updateCounters(year, parseInt(count));
    });
function checkOnlineStatus() {
        if (!navigator.onLine) {
            // Jika offline, alihkan ke halaman verifikasi offline
            window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php';
        }
    }

  // Online/Offline Detection
function checkOnlineStatus() {
    if (!navigator.onLine) {
        // Redirect to offline verification page
        window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php';
    }
}
// Check on load
window.addEventListener('load', checkOnlineStatus);
// Listen for changes
window.addEventListener('offline', function() {
    window.location.href = 'offline_verifikasi_user_website_ukm_pemograman.php';
});
window.addEventListener('online', function() {
    // If we become online while on index, we don't need to do anything (already here)
    // But if we're on the offline page, that page will handle it.
});
// On offline_verfikasi_user_website_ukm_pemograman.php, include:
window.addEventListener('online', function() {
    window.location.href = 'index.php';
});
    // ========== JAM REAL-TIME GLOBAL ==========
    function updateClock() {
        const now = new Date();
        const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        document.getElementById('liveClock').textContent = now.toLocaleString('id-ID', options);
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ========== KEAMANAN: DISABLE RIGHT CLICK (OPSIONAL) ==========
    // document.addEventListener('contextmenu', e => e.preventDefault());
        // Inisialisasi Swiper untuk setiap card prestasi
    document.querySelectorAll('.prestasi-card .swiper').forEach((el, idx) => {
        new Swiper(el, {
            loop: true,
            pagination: { el: el.querySelector('.swiper-pagination'), clickable: true },
            navigation: { nextEl: el.querySelector('.swiper-button-next'), prevEl: el.querySelector('.swiper-button-prev') },
            autoplay: { delay: 2500, disableOnInteraction: false },
            effect: 'fade'
        });
    });

    // Chart.js: Bar & Pie
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: ['2020','2021','2022','2023','2024','2025'],
            datasets: [{
                label: 'Jumlah Prestasi',
                data: [2, 4, 5, 7, 10, 12],
                backgroundColor: '#00d4ff',
                borderRadius: 6
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#2a2a2a' } }, x: { grid: { color: '#2a2a2a' } } } }
    });
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: ['Nasional','Regional','Kampus'],
            datasets: [{
                data: [8, 5, 3],
                backgroundColor: ['#00d4ff','#7b2ff7','#ffaa00'],
                borderColor: '#0a0a0a'
            }]
        },
        options: { plugins: { legend: { position: 'bottom', labels: { color: '#aaa' } } } }
    });

    // Like, Copy, Share logic
    function copyQuote(elementId) {
        const text = document.getElementById(elementId).innerText;
        navigator.clipboard.writeText(text).then(() => alert('Quote disalin!'));
    }
    function shareQuote(elementId) {
        const text = document.getElementById(elementId).innerText;
        if (navigator.share) {
            navigator.share({ title: 'Testimoni UKM', text: text }).catch(()=>{});
        } else {
            prompt('Salin quote ini:', text);
        }
    }
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const countSpan = this.querySelector('.like-count');
            let count = parseInt(countSpan.textContent);
            if (!this.classList.contains('liked')) {
                count++;
                this.classList.add('liked');
                this.innerHTML = '<i class="fas fa-heart"></i> ' + count;
            } else {
                count--;
                this.classList.remove('liked');
                this.innerHTML = '<i class="far fa-heart"></i> ' + count;
            }
            countSpan.textContent = count;
        });
    });

    // Tooltip untuk struktur
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
</script>
</body>