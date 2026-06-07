<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);

// ========== RATE LIMITING (Anti brutal refresh) ==========
if (!isset($_SESSION['last_gallery_load'])) {
    $_SESSION['last_gallery_load'] = time();
} else {
    if (time() - $_SESSION['last_gallery_load'] < 1) {
        // Jika kurang dari 1 detik, tampilkan pesan (tidak perlu harsh, hanya gentle warning)
        $rate_limit_warning = "Anda memuat halaman terlalu cepat. Silakan tunggu sebentar.";
    }
    $_SESSION['last_gallery_load'] = time();
}

// ========== DATA FOTO (DUMMY) ==========
$photos = [
    ['id' => 1, 'title' => 'Workshop Web Dev', 'cat' => 'Kegiatan', 'desc' => 'Peserta workshop antusias mempraktikkan HTML & CSS.', 'date' => '2025-03-12', 'views' => 234, 'likes' => 56, 'img' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600'],
    ['id' => 2, 'title' => 'Hackathon 2024', 'cat' => 'Lomba', 'desc' => 'Tim UKM berhasil meraih juara 2 nasional.', 'date' => '2024-10-10', 'views' => 512, 'likes' => 123, 'img' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600'],
    ['id' => 3, 'title' => 'Mentoring Rutin', 'cat' => 'Mentoring', 'desc' => 'Suasana mentoring setiap Sabtu pagi.', 'date' => '2025-02-01', 'views' => 189, 'likes' => 42, 'img' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=600'],
    ['id' => 4, 'title' => 'Pelatihan React', 'cat' => 'Kegiatan', 'desc' => 'Pemateri dari industri berbagi ilmu.', 'date' => '2025-01-20', 'views' => 321, 'likes' => 78, 'img' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=600'],
    ['id' => 5, 'title' => 'Kompetisi AI', 'cat' => 'Lomba', 'desc' => 'Presentasi proyek AI di depan juri.', 'date' => '2024-12-05', 'views' => 445, 'likes' => 99, 'img' => 'https://images.unsplash.com/photo-1551288049-b5e8a3a9e0ba?w=600'],
    ['id' => 6, 'title' => 'Diskusi Kelompok', 'cat' => 'Mentoring', 'desc' => 'Diskusi kelompok project akhir.', 'date' => '2024-11-18', 'views' => 167, 'likes' => 35, 'img' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=600'],
    ['id' => 7, 'title' => 'Seminar Digital', 'cat' => 'Kegiatan', 'desc' => 'Pembicara tamu dari startup ternama.', 'date' => '2024-09-30', 'views' => 298, 'likes' => 64, 'img' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?w=600'],
    ['id' => 8, 'title' => 'Pengmas Desa', 'cat' => 'Sosial', 'desc' => 'Mengajar coding di desa binaan.', 'date' => '2024-08-12', 'views' => 410, 'likes' => 88, 'img' => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=600'],
    ['id' => 9, 'title' => 'Rapat Tahunan', 'cat' => 'Internal', 'desc' => 'Evaluasi program kerja tahunan.', 'date' => '2024-07-20', 'views' => 123, 'likes' => 28, 'img' => 'https://images.unsplash.com/photo-1558403194-611308249627?w=600'],
    ['id' => 10, 'title' => 'Pameran Karya', 'cat' => 'Kegiatan', 'desc' => 'Pameran hasil proyek UKM.', 'date' => '2024-06-15', 'views' => 351, 'likes' => 76, 'img' => 'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=600'],
    ['id' => 11, 'title' => 'Workshop Bootstrap', 'cat' => 'Kegiatan', 'desc' => 'Belajar membangun website responsif.', 'date' => '2024-05-02', 'views' => 190, 'likes' => 45, 'img' => 'https://images.unsplash.com/photo-1515879218367-8466d910aaa0?w=600'],
    ['id' => 12, 'title' => 'Olahraga Bareng', 'cat' => 'Internal', 'desc' => 'Futsal antar divisi mempererat silaturahmi.', 'date' => '2024-04-10', 'views' => 99, 'likes' => 20, 'img' => 'https://images.unsplash.com/photo-1542744173-8e7e53415bb0?w=600'],
    // Foto tambahan untuk load more (13-18)
    ['id' => 13, 'title' => 'Kunjungan Industri', 'cat' => 'Kegiatan', 'desc' => 'Melihat proses pengembangan di perusahaan teknologi.', 'date' => '2024-03-22', 'views' => 211, 'likes' => 61, 'img' => 'https://images.unsplash.com/photo-1522881193457-37ae97c905bf?w=600'],
    ['id' => 14, 'title' => 'Lomba Desain UI', 'cat' => 'Lomba', 'desc' => 'Juara 1 desain antarmuka aplikasi.', 'date' => '2024-02-14', 'views' => 377, 'likes' => 115, 'img' => 'https://images.unsplash.com/photo-1561070791-2526d30994b5?w=600'],
    ['id' => 15, 'title' => 'Mentoring Laravel', 'cat' => 'Mentoring', 'desc' => 'Pendalaman framework Laravel.', 'date' => '2024-01-10', 'views' => 142, 'likes' => 39, 'img' => 'https://images.unsplash.com/photo-1531403009284-440f080d1e12?w=600'],
    ['id' => 16, 'title' => 'Bakti Sosial', 'cat' => 'Sosial', 'desc' => 'Membersihkan lingkungan kampus.', 'date' => '2023-12-05', 'views' => 286, 'likes' => 72, 'img' => 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?w=600'],
    ['id' => 17, 'title' => 'Rapat Koordinasi', 'cat' => 'Internal', 'desc' => 'Koordinasi antar divisi.', 'date' => '2023-11-18', 'views' => 98, 'likes' => 24, 'img' => 'https://images.unsplash.com/photo-1573164713714-d95e436ab8d6?w=600'],
    ['id' => 18, 'title' => 'Seminar React Native', 'cat' => 'Kegiatan', 'desc' => 'Membangun aplikasi mobile dengan React Native.', 'date' => '2023-10-02', 'views' => 189, 'likes' => 53, 'img' => 'https://images.unsplash.com/photo-1551650975-87deedd944c3?w=600'],
];

$categories = ['All', 'Kegiatan', 'Lomba', 'Mentoring', 'Sosial', 'Internal'];

// ========== SECURITY HEADERS ==========
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://images.unsplash.com https://via.placeholder.com https://i.pravatar.cc; frame-src https://www.youtube.com;");
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>Galeri - UKM Pemograman UNICODE UNIBANG</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" integrity="sha384-..." crossorigin="anonymous">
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
        /* Light theme overrides */
        [data-bs-theme="light"] {
            --dark-bg: #f8f9fa;
            --card-bg: #ffffff;
            --border-color: #dee2e6;
            --accent: #0d6efd;
            --accent2: #6f42c1;
            --text-primary: #212529;
            --text-secondary: #6c757d;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-primary);
            margin: 0;
            padding-top: 76px;
            transition: background-color 0.3s, color 0.3s;
        }
        .navbar {
            background-color: rgba(10, 10, 10, 0.95) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
        }
        [data-bs-theme="light"] .navbar {
            background-color: rgba(255,255,255,0.95) !important;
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
        .btn-outline-neon:hover { background: var(--accent); color: #fff; box-shadow: 0 0 15px rgba(0,212,255,0.4); }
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
        [data-bs-theme="light"] .footer { background-color: #f0f0f0; }
        .footer a { color: var(--text-secondary); text-decoration: none; transition: 0.3s; }
        .footer a:hover { color: var(--accent); }
        .footer .social-icons a {
            display: inline-block; width: 40px; height: 40px; line-height: 40px;
            text-align: center; border-radius: 50%; background-color: #1a1a1a;
            color: var(--accent); margin-right: 8px; transition: 0.3s;
        }
        .footer .social-icons a:hover { background-color: var(--accent); color: #000; }
        .breadcrumb-custom {
            background: transparent; padding: 10px 0; font-size: 0.9rem;
        }
        .breadcrumb-custom a { color: var(--accent); text-decoration: none; }
        .breadcrumb-custom .active { color: var(--text-secondary); }

        /* Gallery Styles */
        .carousel-container {
            position: relative;
            width: 100%;
            max-width: 1000px;
            margin: 0 auto 50px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(0,212,255,0.2);
        }
        .carousel-slides {
            display: flex;
            transition: transform 0.5s ease;
        }
        .carousel-slides img {
            width: 100%;
            height: 400px;
            object-fit: cover;
            flex-shrink: 0;
        }
        .carousel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,212,255,0.7);
            color: #000;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 10;
        }
        .carousel-container:hover .carousel-btn { opacity: 1; }
        .carousel-prev { left: 15px; }
        .carousel-next { right: 15px; }
        .progress-bar-carousel {
            position: absolute;
            bottom: 10px;
            left: 20px;
            width: calc(100% - 40px);
            height: 4px;
            background: rgba(255,255,255,0.2);
            border-radius: 2px;
            overflow: hidden;
            z-index: 5;
        }
        .progress-bar-carousel .fill {
            height: 100%;
            background: var(--accent);
            width: 0%;
            transition: width 0.1s linear;
        }

        /* Filter buttons */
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

        /* Masonry grid */
        .masonry-grid {
            columns: 3 280px;
            column-gap: 20px;
        }
        .masonry-item {
            break-inside: avoid;
            margin-bottom: 20px;
            border-radius: 16px;
            overflow: hidden;
            position: relative;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            transition: 0.3s;
            cursor: pointer;
        }
        .masonry-item:hover {
            transform: scale(1.02);
            box-shadow: 0 10px 30px rgba(0,212,255,0.2);
        }
        .masonry-item img {
            width: 100%;
            display: block;
            transition: transform 0.3s;
        }
        .masonry-item:hover img { transform: scale(1.1); }
        .masonry-item .overlay {
            position: absolute;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            width: 100%;
            padding: 10px;
            color: white;
            font-size: 0.9rem;
            backdrop-filter: blur(5px);
        }
        .masonry-item .actions {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            gap: 5px;
            opacity: 0;
            transition: 0.3s;
        }
        .masonry-item:hover .actions { opacity: 1; }
        .actions .btn-icon {
            background: rgba(0,0,0,0.5);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .like-animation { animation: heartPulse 0.4s; }
        @keyframes heartPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }

        /* Lightbox */
        .lightbox {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .lightbox.active { display: flex; }
        .lightbox img {
            max-width: 90%;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 0 40px rgba(0,212,255,0.3);
        }
        .lightbox-close {
            position: absolute;
            top: 30px;
            right: 30px;
            font-size: 2rem;
            color: white;
            cursor: pointer;
        }
        .lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            font-size: 2rem;
            color: white;
            background: rgba(0,212,255,0.5);
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
        }
        .lightbox-prev { left: 20px; }
        .lightbox-next { right: 20px; }
        .lightbox-caption {
            color: white;
            margin-top: 15px;
            text-align: center;
        }
        .lightbox-actions {
            margin-top: 10px;
            display: flex;
            gap: 15px;
        }
        .lightbox-actions button {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
        }
        .watermark {
            position: absolute;
            bottom: 10px;
            right: 15px;
            color: rgba(255,255,255,0.4);
            font-size: 0.8rem;
            pointer-events: none;
        }

        /* Flip Card Mini */
        .flip-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        .flip-card {
            perspective: 1000px;
            height: 180px;
            cursor: pointer;
        }
        .flip-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.6s;
            transform-style: preserve-3d;
        }
        .flip-card.flipped .flip-card-inner {
            transform: rotateY(180deg);
        }
        .flip-card-front, .flip-card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .flip-card-front img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .flip-card-back {
            background: var(--card-bg);
            color: var(--text-primary);
            transform: rotateY(180deg);
            padding: 15px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            font-size: 0.85rem;
        }
        .flip-card-back .btn-sm {
            margin-top: 5px;
        }

        /* Search & Sort */
        .gallery-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 20px;
        }
        .gallery-tools input, .gallery-tools select {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 8px 15px;
            border-radius: 20px;
        }
        .gallery-tools input:focus, .gallery-tools select:focus {
            outline: none;
            border-color: var(--accent);
        }
        .theme-toggle {
            position: fixed;
            bottom: 90px;
            right: 30px;
            z-index: 998;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #loadMoreBtn {
            display: block;
            margin: 20px auto;
            background: var(--card-bg);
            border: 1px solid var(--accent);
            color: var(--accent);
            padding: 10px 25px;
            border-radius: 30px;
            cursor: pointer;
        }
        .loading-spinner {
            text-align: center;
            display: none;
        }
        .loading-spinner .spinner-border {
            color: var(--accent);
        }

        #particles-js { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.3; }
        .back-to-top {
            position: fixed; bottom: 30px; right: 30px; background: var(--accent); color: #000;
            border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 20px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            transition: 0.3s; z-index: 999; display: none;
        }
        .back-to-top:hover { box-shadow: 0 0 20px rgba(0,212,255,0.8); }
    </style>
</head>
<body>

<div id="particles-js"></div>
<button class="back-to-top" id="backToTop"><i class="fas fa-arrow-up"></i></button>
<button class="theme-toggle" id="themeToggle" title="Ganti tema"><i class="fas fa-moon"></i></button>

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
                <li class="nav-item"><a class="nav-link active" href="gallery.php">Gallery</a></li>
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
        <span class="active">Gallery</span>
    </nav>
</div>

<!-- Hero Section -->
<section class="py-4" style="background: radial-gradient(circle at 10% 20%, #1a1a2e, #0a0a0a);">
    <div class="container text-center" data-aos="fade-up">
        <h1 class="fw-bold" style="font-size: 2.8rem; background: linear-gradient(to right, #fff, #00d4ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Galeri UKM</h1>
        <p class="text-secondary">Abadikan momen terbaik dalam perjalanan teknologi kami.</p>
        <?php if (!empty($rate_limit_warning)): ?>
            <div class="alert alert-warning"><?= htmlspecialchars($rate_limit_warning) ?></div>
        <?php endif; ?>
    </div>
</section>

<!-- Card Carousel 10 Foto -->
<section class="py-5">
    <div class="container" data-aos="fade-up">
        <h2 class="section-title">Sorotan Kegiatan</h2>
        <div class="carousel-container" id="featuredCarousel">
            <div class="carousel-slides" id="carouselSlides">
                <?php foreach ($photos as $i => $p): if ($i >= 10) break; ?>
                    <img src="<?= $p['img'] ?>" alt="<?= htmlspecialchars($p['title']) ?>" data-index="<?= $i ?>">
                <?php endforeach; ?>
            </div>
            <button class="carousel-btn carousel-prev" id="prevBtn"><i class="fas fa-chevron-left"></i></button>
            <button class="carousel-btn carousel-next" id="nextBtn"><i class="fas fa-chevron-right"></i></button>
            <div class="progress-bar-carousel" id="progressBar"><div class="fill" id="progressFill"></div></div>
        </div>
    </div>
</section>

<!-- Flip Card Mini (12 foto pertama) -->
<section class="py-5" data-aos="fade-up">
    <div class="container">
        <h2 class="section-title">Album Mini (klik untuk detail)</h2>
        <div class="flip-card-grid" id="flipCardGrid">
            <?php foreach (array_slice($photos, 0, 12) as $p): ?>
                <div class="flip-card" data-id="<?= $p['id'] ?>">
                    <div class="flip-card-inner">
                        <div class="flip-card-front">
                            <img src="<?= $p['img'] ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                        </div>
                        <div class="flip-card-back">
                            <strong><?= htmlspecialchars($p['title']) ?></strong>
                            <small><?= date('d M Y', strtotime($p['date'])) ?></small>
                            <p class="mt-1 mb-0">👁 <?= $p['views'] ?> ❤ <?= $p['likes'] ?></p>
                            <div class="d-flex gap-1 mt-1">
                                <button class="btn btn-sm btn-outline-info like-mini"><i class="far fa-heart"></i></button>
                                <button class="btn btn-sm btn-outline-light download-mini"><i class="fas fa-download"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Filter, Search, Sort & Masonry Gallery -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title" data-aos="fade-up">Semua Foto</h2>
        <div class="gallery-tools" data-aos="fade-up">
            <div id="filterButtons">
                <?php foreach ($categories as $cat): ?>
                    <button class="filter-btn <?= $cat=='All'?'active':'' ?>" data-cat="<?= $cat ?>"><?= $cat ?></button>
                <?php endforeach; ?>
            </div>
            <input type="text" id="searchInput" placeholder="Cari foto..." class="ms-auto" style="width:200px;">
            <select id="sortSelect">
                <option value="date-desc">Terbaru</option>
                <option value="date-asc">Terlama</option>
                <option value="views-desc">Views Terbanyak</option>
                <option value="likes-desc">Likes Terbanyak</option>
            </select>
        </div>
        <div class="masonry-grid" id="masonryGrid" data-aos="fade-up">
            <?php foreach ($photos as $p): ?>
                <div class="masonry-item" data-cat="<?= $p['cat'] ?>" data-id="<?= $p['id'] ?>" data-title="<?= htmlspecialchars($p['title']) ?>" data-date="<?= $p['date'] ?>" data-views="<?= $p['views'] ?>" data-likes="<?= $p['likes'] ?>">
                    <img src="<?= $p['img'] ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
                    <div class="overlay">
                        <strong><?= htmlspecialchars($p['title']) ?></strong><br>
                        <small><?= date('d M Y', strtotime($p['date'])) ?> | <i class="far fa-eye"></i> <?= $p['views'] ?></small>
                    </div>
                    <div class="actions">
                        <button class="btn-icon like-btn" title="Suka"><i class="far fa-heart"></i></button>
                        <button class="btn-icon download-btn" title="Unduh"><i class="fas fa-download"></i></button>
                    </div>
                    <div class="watermark">© UKM Pemograman</div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border" role="status"></div>
            <p class="mt-2">Memuat foto tambahan...</p>
        </div>
        <button id="loadMoreBtn">Muat Lebih Banyak</button>
    </div>
</section>

<!-- Lightbox (sama seperti sebelumnya, tetapi akan diperbarui dengan tombol tambahan) -->
<div class="lightbox" id="lightbox">
    <span class="lightbox-close" id="lightboxClose">&times;</span>
    <button class="lightbox-nav lightbox-prev" id="lightboxPrev"><i class="fas fa-chevron-left"></i></button>
    <button class="lightbox-nav lightbox-next" id="lightboxNext"><i class="fas fa-chevron-right"></i></button>
    <img id="lightboxImg" src="" alt="">
    <div class="lightbox-caption">
        <h5 id="lightboxTitle"></h5>
        <p id="lightboxDesc"></p>
    </div>
    <div class="lightbox-actions">
        <button id="lightboxDownload"><i class="fas fa-download"></i> Unduh</button>
        <button id="lightboxShare"><i class="fas fa-share-alt"></i> Bagikan</button>
        <button id="lightboxLike"><i class="far fa-heart"></i> Suka</button>
        <button id="lightboxSlideshow"><i class="fas fa-play"></i> Slideshow</button>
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
                    <li><a href="gallery.php">Gallery</a></li>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
<script>
    AOS.init({ duration: 800, once: false });
    // Particles
    particlesJS("particles-js", {
        "particles": {
            "number": { "value": 60, "density": { "enable": true, "value_area": 800 } },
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

    // Back to Top
    window.addEventListener('scroll', () => {
        document.getElementById('backToTop').style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
    document.getElementById('backToTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // ========== THEME TOGGLE ==========
    const themeToggle = document.getElementById('themeToggle');
    const html = document.documentElement;
    themeToggle.addEventListener('click', () => {
        const current = html.getAttribute('data-bs-theme');
        html.setAttribute('data-bs-theme', current === 'dark' ? 'light' : 'dark');
        themeToggle.querySelector('i').className = current === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    });

    // ---- CAROUSEL ----
    const slides = document.getElementById('carouselSlides');
    const slideImgs = slides.querySelectorAll('img');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const progressFill = document.getElementById('progressFill');
    let currentSlide = 0;
    const totalSlides = slideImgs.length;
    let autoSlideInterval;
    let isHovering = false;
    const slideDuration = 5000;

    function goToSlide(index) {
        if (index < 0) index = totalSlides - 1;
        if (index >= totalSlides) index = 0;
        currentSlide = index;
        slides.style.transform = `translateX(-${currentSlide * 100}%)`;
    }
    function nextSlide() { goToSlide(currentSlide + 1); }
    function prevSlide() { goToSlide(currentSlide - 1); }

    function startAutoSlide() {
        clearInterval(autoSlideInterval);
        progressFill.style.width = '0%';
        progressFill.style.transition = 'none';
        autoSlideInterval = setInterval(() => {
            if (!isHovering) {
                nextSlide();
                progressFill.style.transition = 'none';
                progressFill.style.width = '0%';
            }
        }, slideDuration);
        function animateProgress() {
            if (isHovering) {
                requestAnimationFrame(animateProgress);
                return;
            }
            progressFill.style.transition = `width ${slideDuration}ms linear`;
            progressFill.style.width = '100%';
            setTimeout(() => {
                if (!isHovering) {
                    progressFill.style.transition = 'none';
                    progressFill.style.width = '0%';
                }
            }, slideDuration);
            requestAnimationFrame(() => {});
        }
        animateProgress();
    }
    startAutoSlide();

    document.getElementById('featuredCarousel').addEventListener('mouseenter', () => {
        isHovering = true;
        progressFill.style.transition = 'none';
    });
    document.getElementById('featuredCarousel').addEventListener('mouseleave', () => {
        isHovering = false;
        startAutoSlide();
    });
    nextBtn.addEventListener('click', () => { if (isHovering) { nextSlide(); progressFill.style.transition = 'none'; progressFill.style.width = '0%'; } });
    prevBtn.addEventListener('click', () => { if (isHovering) { prevSlide(); progressFill.style.transition = 'none'; progressFill.style.width = '0%'; } });

    // ---- FLIP CARD MINI ----
    document.querySelectorAll('.flip-card').forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.closest('button')) return; // jika tombol dalam card, jangan flip
            this.classList.toggle('flipped');
        });
    });

    // Like & Download pada flip card
    document.querySelectorAll('.flip-card .like-mini').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const icon = btn.querySelector('i');
            icon.classList.toggle('far');
            icon.classList.toggle('fas');
            icon.style.color = icon.classList.contains('fas') ? 'red' : '';
        });
    });
    document.querySelectorAll('.flip-card .download-mini').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const img = btn.closest('.flip-card').querySelector('img');
            const link = document.createElement('a');
            link.href = img.src;
            link.download = 'UKM_Foto.jpg';
            link.click();
        });
    });

    // ---- FILTER MASONRY + SEARCH + SORT ----
    const filterBtns = document.querySelectorAll('.filter-btn');
    const masonryItems = document.querySelectorAll('.masonry-item');
    const searchInput = document.getElementById('searchInput');
    const sortSelect = document.getElementById('sortSelect');

    function filterAndSort() {
        const activeCat = document.querySelector('.filter-btn.active').dataset.cat;
        const searchTerm = searchInput.value.toLowerCase();
        let visibleItems = [];
        masonryItems.forEach(item => {
            const cat = item.dataset.cat;
            const title = item.dataset.title.toLowerCase();
            const matchesCat = activeCat === 'All' || cat === activeCat;
            const matchesSearch = title.includes(searchTerm);
            if (matchesCat && matchesSearch) {
                item.style.display = 'block';
                visibleItems.push(item);
            } else {
                item.style.display = 'none';
            }
        });
        // Sort visible items
        const sortBy = sortSelect.value;
        visibleItems.sort((a, b) => {
            if (sortBy === 'date-desc') return b.dataset.date.localeCompare(a.dataset.date);
            if (sortBy === 'date-asc') return a.dataset.date.localeCompare(b.dataset.date);
            if (sortBy === 'views-desc') return parseInt(b.dataset.views) - parseInt(a.dataset.views);
            if (sortBy === 'likes-desc') return parseInt(b.dataset.likes) - parseInt(a.dataset.likes);
            return 0;
        });
        const grid = document.getElementById('masonryGrid');
        // Reorder DOM
        visibleItems.forEach(item => grid.appendChild(item));
        // Hide others already done.
    }

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            filterAndSort();
        });
    });
    searchInput.addEventListener('input', filterAndSort);
    sortSelect.addEventListener('change', filterAndSort);

    // ---- LOAD MORE (simulasi) ----
    let loadedCount = 12; // 12 foto awal (id 1-12)
    const totalPhotos = <?= json_encode(array_slice($photos, 12)) ?>; // sisa foto 13-18
    document.getElementById('loadMoreBtn').addEventListener('click', function() {
        const spinner = document.getElementById('loadingSpinner');
        spinner.style.display = 'block';
        this.style.display = 'none';
        setTimeout(() => {
            // Ambil 6 foto berikutnya (dari array yang sudah di-pass)
            if (loadedCount < <?= count($photos) ?>) {
                const newPhotos = <?= json_encode($photos) ?>.slice(loadedCount, loadedCount + 6);
                newPhotos.forEach(p => {
                    const div = document.createElement('div');
                    div.className = 'masonry-item';
                    div.setAttribute('data-cat', p.cat);
                    div.setAttribute('data-id', p.id);
                    div.setAttribute('data-title', p.title);
                    div.setAttribute('data-date', p.date);
                    div.setAttribute('data-views', p.views);
                    div.setAttribute('data-likes', p.likes);
                    div.innerHTML = `
                        <img src="${p.img}" alt="${p.title}" loading="lazy">
                        <div class="overlay">
                            <strong>${p.title}</strong><br>
                            <small>${new Date(p.date).toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'})} | <i class="far fa-eye"></i> ${p.views}</small>
                        </div>
                        <div class="actions">
                            <button class="btn-icon like-btn" title="Suka"><i class="far fa-heart"></i></button>
                            <button class="btn-icon download-btn" title="Unduh"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="watermark">© UKM Pemograman</div>
                    `;
                    document.getElementById('masonryGrid').appendChild(div);
                    // Re-attach event listeners untuk tombol baru
                    attachMasonryEvents(div);
                });
                loadedCount += 6;
                // Re-run filter and sort
                filterAndSort();
            }
            spinner.style.display = 'none';
            if (loadedCount >= <?= count($photos) ?>) {
                this.style.display = 'none'; // habis
            } else {
                this.style.display = 'block';
            }
        }, 1000);
    });

    function attachMasonryEvents(element) {
        const likeBtn = element.querySelector('.like-btn');
        if (likeBtn) {
            likeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const icon = likeBtn.querySelector('i');
                icon.classList.toggle('far');
                icon.classList.toggle('fas');
                icon.classList.add('like-animation');
                setTimeout(() => icon.classList.remove('like-animation'), 400);
            });
        }
        const downloadBtn = element.querySelector('.download-btn');
        if (downloadBtn) {
            downloadBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const img = element.querySelector('img');
                const link = document.createElement('a');
                link.href = img.src;
                link.download = 'UKM_Foto.jpg';
                link.click();
            });
        }
        element.addEventListener('click', (e) => {
            if (e.target.closest('.actions') || e.target.tagName === 'BUTTON') return;
            const id = element.dataset.id;
            openLightbox(id);
        });
    }

    // ---- LIGHTBOX (dengan integrasi foto yang dimuat secara dinamis) ----
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const lightboxTitle = document.getElementById('lightboxTitle');
    const lightboxDesc = document.getElementById('lightboxDesc');
    const lightboxClose = document.getElementById('lightboxClose');
    const lightboxPrev = document.getElementById('lightboxPrev');
    const lightboxNext = document.getElementById('lightboxNext');
    const lightboxDownload = document.getElementById('lightboxDownload');
    const lightboxShare = document.getElementById('lightboxShare');
    const lightboxLike = document.getElementById('lightboxLike');
    const lightboxSlideshow = document.getElementById('lightboxSlideshow');
    let currentLightboxId = null;
    let slideshowInterval = null;

    function openLightbox(id) {
        // Cari foto dari global array photos (kita pass ke JS)
        const allPhotos = <?= json_encode($photos) ?>;
        const photo = allPhotos.find(p => p.id == id);
        if (!photo) return;
        currentLightboxId = id;
        lightboxImg.src = photo.img;
        lightboxTitle.textContent = photo.title;
        lightboxDesc.textContent = photo.desc;
        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function closeLightbox() {
        lightbox.classList.remove('active');
        document.body.style.overflow = '';
        clearInterval(slideshowInterval);
        lightboxSlideshow.innerHTML = '<i class="fas fa-play"></i> Slideshow';
    }

    // Attach click ke masonry items awal
    document.querySelectorAll('.masonry-item').forEach(item => attachMasonryEvents(item));

    lightboxClose.addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
    lightboxPrev.addEventListener('click', () => {
        const allPhotos = <?= json_encode($photos) ?>;
        let index = allPhotos.findIndex(p => p.id == currentLightboxId);
        index = (index - 1 + allPhotos.length) % allPhotos.length;
        openLightbox(allPhotos[index].id);
    });
    lightboxNext.addEventListener('click', () => {
        const allPhotos = <?= json_encode($photos) ?>;
        let index = allPhotos.findIndex(p => p.id == currentLightboxId);
        index = (index + 1) % allPhotos.length;
        openLightbox(allPhotos[index].id);
    });
    document.addEventListener('keydown', (e) => {
        if (!lightbox.classList.contains('active')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') lightboxPrev.click();
        if (e.key === 'ArrowRight') lightboxNext.click();
    });
    lightboxDownload.addEventListener('click', () => {
        const link = document.createElement('a');
        link.href = lightboxImg.src;
        link.download = 'UKM_Foto.jpg';
        link.click();
    });
    lightboxShare.addEventListener('click', () => {
        alert('Bagikan tautan ini: ' + window.location.href);
    });
    lightboxLike.addEventListener('click', () => {
        const icon = lightboxLike.querySelector('i');
        icon.classList.toggle('far');
        icon.classList.toggle('fas');
        icon.style.color = icon.classList.contains('fas') ? 'red' : 'white';
    });
    lightboxSlideshow.addEventListener('click', () => {
        if (slideshowInterval) {
            clearInterval(slideshowInterval);
            slideshowInterval = null;
            lightboxSlideshow.innerHTML = '<i class="fas fa-play"></i> Slideshow';
        } else {
            lightboxSlideshow.innerHTML = '<i class="fas fa-pause"></i> Stop';
            slideshowInterval = setInterval(() => lightboxNext.click(), 3000);
        }
    });

    // ---- KEAMANAN EXTRA: disable right-click pada gambar gallery (opsional) ----
    // Aktifkan jika diinginkan:
    // document.addEventListener('contextmenu', e => { if (e.target.tagName === 'IMG') e.preventDefault(); });

    // Filter awal
    filterAndSort();
</script>
</body>
</html>