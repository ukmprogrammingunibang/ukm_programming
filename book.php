<?php
// ============================================================
// PORTFOLIO.PHP - Portfolio Pribadi Lengkap (40+ Fitur)
// ============================================================
// Data statis - ganti dengan data Anda sendiri
$myData = [
    'fullname'    => 'Andi Pratama',
    'email'       => 'andi@example.com',
    'phone'       => '6281234567890',
    'whatsapp'    => '6281234567890',
    'location'    => 'Jakarta, Indonesia',
    'freelance'   => 'Tersedia',
    'cv_file'     => 'cv.pdf', // simpan file PDF di folder yang sama
    'greeting'    => 'Halo, Saya',
    'typing_text' => ['Frontend Developer', 'UI Designer', 'Freelancer', 'Tech Enthusiast'],
    'profile_img'=> 'https://via.placeholder.com/400x400.png?text=Profile',
    'bio'         => 'Saya seorang pengembang web dengan passion di bidang UI/UX dan teknologi modern. Berpengalaman lebih dari 5 tahun membantu klien membangun produk digital yang menarik dan fungsional.',
    'stats'       => [
        'experience' => 5,
        'projects'   => 30,
        'clients'    => 25,
        'awards'     => 3
    ],
    'hobbies'     => ['🎸 Musik', '📚 Membaca', '✈️ Traveling', '🎮 Gaming'],
    'certifications' => [
        ['name' => 'Google UX Design', 'img' => 'https://via.placeholder.com/80x80.png?text=Cert1'],
        ['name' => 'AWS Cloud Practitioner', 'img' => 'https://via.placeholder.com/80x80.png?text=Cert2'],
        ['name' => 'Meta Frontend', 'img' => 'https://via.placeholder.com/80x80.png?text=Cert3'],
    ],
    'skills' => [
        ['name' => 'HTML/CSS', 'percent' => 95],
        ['name' => 'JavaScript', 'percent' => 90],
        ['name' => 'PHP', 'percent' => 85],
        ['name' => 'React', 'percent' => 80],
        ['name' => 'UI/UX Design', 'percent' => 75],
    ],
    'tech_icons' => ['fab fa-html5', 'fab fa-css3-alt', 'fab fa-js', 'fab fa-php', 'fab fa-react', 'fab fa-figma'],
    'soft_skills' => [
        ['name' => 'Komunikasi', 'rating' => 5],
        ['name' => 'Manajemen Waktu', 'rating' => 4],
        ['name' => 'Problem Solving', 'rating' => 5],
        ['name' => 'Kerja Sama Tim', 'rating' => 4],
    ],
    'tools'       => ['VS Code', 'Figma', 'Git', 'Adobe XD', 'Trello', 'Postman'],
    'languages'   => [
        ['name' => 'Indonesia', 'level' => 100],
        ['name' => 'Inggris', 'level' => 80],
        ['name' => 'Jepang', 'level' => 40],
    ],
    'portfolio' => [
        ['id'=>1, 'title'=>'E-Commerce App', 'category'=>'web', 'image'=>'https://via.placeholder.com/400x300.png?text=Proyek+1', 'desc'=>'Platform e-commerce modern.', 'client'=>'PT Maju Jaya', 'year'=>2026, 'demo'=>'#', 'github'=>'#'],
        ['id'=>2, 'title'=>'Mobile Banking', 'category'=>'mobile', 'image'=>'https://via.placeholder.com/400x300.png?text=Proyek+2', 'desc'=>'Aplikasi perbankan mobile.', 'client'=>'Bank XYZ', 'year'=>2025, 'demo'=>'#', 'github'=>'#'],
        ['id'=>3, 'title'=>'Branding Kit', 'category'=>'graphic', 'image'=>'https://via.placeholder.com/400x300.png?text=Proyek+3', 'desc'=>'Desain identitas merek.', 'client'=>'Startup ABC', 'year'=>2024, 'demo'=>'#', 'github'=>'#'],
        ['id'=>4, 'title'=>'Dashboard Admin', 'category'=>'web', 'image'=>'https://via.placeholder.com/400x300.png?text=Proyek+4', 'desc'=>'Panel admin responsif.', 'client'=>'Internal', 'year'=>2026, 'demo'=>'#', 'github'=>'#'],
    ],
    'testimonials' => [
        ['name'=>'Budi Setiawan', 'role'=>'CEO Startup ABC', 'text'=>'Sangat profesional dan tepat waktu. Hasilnya luar biasa!'],
        ['name'=>'Siti Nurhaliza', 'role'=>'Product Manager', 'text'=>'Desain UI sangat intuitif, komunikasi mudah.'],
        ['name'=>'Doni Kusuma', 'role'=>'Freelancer', 'text'=>'Direkomendasikan untuk proyek web development.'],
    ],
    'services' => [
        ['icon'=>'fas fa-code', 'title'=>'Web Development', 'desc'=>'Membangun website responsif dan modern menggunakan teknologi terkini.'],
        ['icon'=>'fas fa-paint-brush', 'title'=>'UI/UX Design', 'desc'=>'Merancang antarmuka yang indah dan pengalaman pengguna yang optimal.'],
        ['icon'=>'fas fa-tools', 'title'=>'Maintenance', 'desc'=>'Perawatan rutin dan update keamanan untuk website Anda.'],
        ['icon'=>'fas fa-chart-line', 'title'=>'Konsultasi', 'desc'=>'Konsultasi strategi digital dan pengembangan produk.'],
    ],
    'pricing' => [
        ['name'=>'Basic', 'price'=>'Rp 2jt', 'features'=>['1 Halaman', 'Responsif', 'Revisi 2x', '1 Bulan Support']],
        ['name'=>'Professional', 'price'=>'Rp 5jt', 'features'=>['5 Halaman', 'CMS', 'SEO Dasar', '3x Revisi', '3 Bulan Support']],
        ['name'=>'Enterprise', 'price'=>'Rp 10jt+', 'features'=>['Unlimited Halaman', 'Custom Fitur', 'API Integrasi', 'Prioritas Support', 'Konsultasi']],
    ],
    'faqs' => [
        ['q'=>'Berapa lama proses pengerjaan?', 'a'=>'Tergantung kompleksitas, rata-rata 2-4 minggu.'],
        ['q'=>'Apakah bisa revisi?', 'a'=>'Tentu, setiap paket memiliki kuota revisi.'],
        ['q'=>'Apakah menyediakan hosting?', 'a'=>'Kami bisa merekomendasikan provider hosting terbaik.'],
        ['q'=>'Bagaimana metode pembayaran?', 'a'=>'Transfer bank atau e-wallet, DP 50% di awal.'],
    ],
    'blog' => [
        ['slug'=>'tips-web-responsive', 'title'=>'Tips Membuat Website Responsive', 'date'=>'2026-01-15', 'category'=>'Web Development', 'year'=>2026, 'content'=>'<p>Isi artikel lengkap tentang responsive design...</p>'],
        ['slug'=>'mengenal-react', 'title'=>'Mengenal React untuk Pemula', 'date'=>'2025-11-20', 'category'=>'Frontend', 'year'=>2025, 'content'=>'<p>Panduan awal belajar React...</p>'],
        ['slug'=>'tren-ui-2026', 'title'=>'Tren UI/UX 2026', 'date'=>'2026-03-10', 'category'=>'UI/UX', 'year'=>2026, 'content'=>'<p>Prediksi tren desain tahun ini...</p>'],
        ['slug'=>'optimasi-web', 'title'=>'Optimasi Performa Web', 'date'=>'2025-08-05', 'category'=>'Web Development', 'year'=>2025, 'content'=>'<p>Cara meningkatkan kecepatan situs...</p>'],
    ],
    'instagram_feed' => [
        'https://via.placeholder.com/150x150.png?text=IG1',
        'https://via.placeholder.com/150x150.png?text=IG2',
        'https://via.placeholder.com/150x150.png?text=IG3',
        'https://via.placeholder.com/150x150.png?text=IG4',
        'https://via.placeholder.com/150x150.png?text=IG5',
        'https://via.placeholder.com/150x150.png?text=IG6',
    ],
    'social_media' => [
        'instagram' => 'https://instagram.com/andi.pratama',
        'youtube'   => 'https://youtube.com/@andipratama',
        'linkedin'  => 'https://linkedin.com/in/andipratama',
        'email'     => 'andi@example.com',
    ],
    'youtube_embed' => 'https://www.youtube.com/embed/dQw4w9WgXcQ', // contoh
    'google_maps'  => 'https://www.google.com/maps/embed?pb=!1m18...' // embed URL
];

// --- Handle Form Kontak ---
$form_success = '';
$form_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    $errors = [];
    if ($name === '') $errors[] = 'Nama harus diisi.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($subject === '') $errors[] = 'Subjek harus diisi.';
    if ($message === '') $errors[] = 'Pesan harus diisi.';

    if (empty($errors)) {
        // Kirim ke email (gunakan PHPMailer di production)
        $to = $myData['email'];
        $headers = "From: $email\r\nReply-To: $email\r\n";
        $body = "Nama: $name\nEmail: $email\nSubjek: $subject\nPesan:\n$message";
        @mail($to, "Pesan Portfolio: $subject", $body, $headers);

        // Redirect ke WhatsApp
        $wa_text = urlencode("Halo, saya $name.\nEmail: $email\nSubjek: $subject\nPesan: $message");
        $wa_url = "https://wa.me/{$myData['whatsapp']}?text=$wa_text";
        $form_success = 'Pesan terkirim! Mengarahkan ke WhatsApp...';
        header("Refresh:2; url=$wa_url");
    } else {
        $form_error = implode('<br>', $errors);
    }
}

// --- Routing Artikel Blog ---
$show_article = null;
if (isset($_GET['article'])) {
    $slug = $_GET['article'];
    foreach ($myData['blog'] as $post) {
        if ($post['slug'] === $slug) {
            $show_article = $post;
            break;
        }
    }
}

// Filter & Search blog
$blog_search = $_GET['search'] ?? '';
$blog_category = $_GET['category'] ?? '';
$blog_year = $_GET['year'] ?? '';

$filtered_blog = $myData['blog'];
if ($blog_search !== '') {
    $filtered_blog = array_filter($filtered_blog, function($post) use ($blog_search) {
        return stripos($post['title'], $blog_search) !== false || stripos($post['content'], $blog_search) !== false;
    });
}
if ($blog_category !== '') {
    $filtered_blog = array_filter($filtered_blog, function($post) use ($blog_category) {
        return $post['category'] === $blog_category;
    });
}
if ($blog_year !== '') {
    $filtered_blog = array_filter($filtered_blog, function($post) use ($blog_year) {
        return $post['year'] == $blog_year;
    });
}
$filtered_blog = array_values($filtered_blog);

// Dapatkan daftar kategori & tahun unik untuk sidebar
$categories = array_unique(array_column($myData['blog'], 'category'));
$years = array_unique(array_column($myData['blog'], 'year'));
rsort($years);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portfolio <?= htmlspecialchars($myData['fullname']) ?> - Frontend Developer & UI Designer">
    <title><?= htmlspecialchars($myData['fullname']) ?> | Portfolio</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #ffffff;
            --text: #2d3436;
            --primary: #0984e3;
            --secondary: #6c5ce7;
            --card: #f8f9fa;
            --border: #dfe6e9;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --muted: #636e72;
        }
        .dark-mode {
            --bg: #1e272e;
            --text: #f5f6fa;
            --primary: #74b9ff;
            --secondary: #a29bfe;
            --card: #2d3436;
            --border: #485460;
            --shadow: 0 5px 15px rgba(0,0,0,0.4);
            --muted: #b2bec3;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg);
            color: var(--text);
            transition: background 0.3s, color 0.3s;
            line-height: 1.6;
        }
        .container { max-width: 1100px; margin: auto; padding: 0 20px; }
        section { padding: 80px 0; }
        h2.section-title {
            font-size: 2rem;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }
        h2.section-title::after {
            content: '';
            display: block;
            width: 50px;
            height: 4px;
            background: var(--primary);
            margin-top: 10px;
        }

        /* Navbar */
        nav {
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            background: var(--bg);
            box-shadow: var(--shadow);
            transition: background 0.3s;
        }
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            max-width: 1100px;
            margin: auto;
        }
        .logo { font-weight: 700; font-size: 1.5rem; color: var(--primary); text-decoration: none; }
        .nav-links { display: flex; gap: 20px; list-style: none; }
        .nav-links a { text-decoration: none; color: var(--text); font-weight: 500; transition: color 0.3s; }
        .nav-links a:hover { color: var(--primary); }
        .theme-toggle { cursor: pointer; font-size: 1.3rem; background: none; border: none; color: var(--text); }
        .hamburger { display: none; cursor: pointer; font-size: 1.5rem; }

        /* Hero */
        .hero { display: flex; align-items: center; flex-wrap: wrap; gap: 40px; min-height: 80vh; padding-top: 100px; }
        .hero-content { flex: 1 1 400px; }
        .hero-content h1 { font-size: 2.5rem; }
        .hero-content .typing::after { content: '|'; animation: blink 0.7s infinite; }
        @keyframes blink { 50% { opacity: 0; } }
        .hero-img { flex: 1 1 300px; text-align: center; }
        .hero-img img { max-width: 300px; border-radius: 50%; box-shadow: var(--shadow); transition: transform 0.3s; }
        .hero-img img:hover { transform: scale(1.05); }
        .btn {
            display: inline-block; padding: 10px 25px; border-radius: 30px;
            text-decoration: none; font-weight: 600; margin: 10px 5px; transition: 0.3s;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-outline { border: 2px solid var(--primary); color: var(--primary); }
        .btn-primary:hover, .btn-outline:hover { opacity: 0.8; }

        /* About */
        .about-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; }
        .personal-table { width: 100%; border-collapse: collapse; }
        .personal-table td { padding: 8px; border-bottom: 1px solid var(--border); }
        .stats-container { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; }
        .stat-item { text-align: center; flex: 1; min-width: 120px; }
        .stat-number { font-size: 2rem; font-weight: 700; color: var(--primary); }
        .hobby-list, .cert-list { display: flex; gap: 15px; flex-wrap: wrap; margin-top: 15px; }
        .cert-list img { width: 60px; border-radius: 10px; }

        /* Skills */
        .skill-bar { margin: 20px 0; }
        .skill-info { display: flex; justify-content: space-between; }
        .bar-bg { height: 10px; background: var(--border); border-radius: 5px; margin-top: 5px; }
        .bar-fill { height: 100%; background: var(--primary); border-radius: 5px; width: 0; transition: width 1s ease; }
        .tech-icons { display: flex; gap: 20px; font-size: 2.5rem; flex-wrap: wrap; }
        .soft-skill .stars { color: #f1c40f; }
        .language-donut { display: flex; gap: 20px; flex-wrap: wrap; }
        .donut { position: relative; width: 100px; height: 100px; margin: 10px; }
        .donut svg { transform: rotate(-90deg); }
        .donut .label { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); font-weight: 700; }

        /* Portfolio */
        .filter-btns { margin: 20px 0; display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 20px; border: 2px solid var(--primary); background: transparent; color: var(--primary); border-radius: 20px; cursor: pointer; }
        .filter-btn.active, .filter-btn:hover { background: var(--primary); color: #fff; }
        .portfolio-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .portfolio-item { position: relative; overflow: hidden; border-radius: 10px; box-shadow: var(--shadow); }
        .portfolio-item img { width: 100%; display: block; transition: 0.3s; }
        .portfolio-overlay {
            position: absolute; bottom: 0; background: rgba(0,0,0,0.7); width: 100%; padding: 15px;
            color: #fff; transform: translateY(100%); transition: 0.3s;
        }
        .portfolio-item:hover .portfolio-overlay { transform: translateY(0); }
        .lightbox-modal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.8); z-index:2000; justify-content:center; align-items:center; }
        .lightbox-content { background: var(--bg); padding: 20px; border-radius: 10px; max-width: 600px; width: 90%; }
        .testimonial-slider { max-width: 600px; margin: auto; text-align: center; position: relative; }
        .testimonial { display: none; }
        .testimonial.active { display: block; }

        /* Services & Pricing */
        .service-cards, .pricing-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .card { background: var(--card); padding: 30px; border-radius: 15px; box-shadow: var(--shadow); text-align: center; }
        .work-steps { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; }
        .step { flex: 1 1 120px; text-align: center; }
        .faq-item { border-bottom: 1px solid var(--border); }
        .faq-question { padding: 15px; cursor: pointer; font-weight: 600; display: flex; justify-content: space-between; }
        .faq-answer { display: none; padding: 0 15px 15px; }

        /* Blog */
        .blog-list article { margin-bottom: 30px; padding: 15px; background: var(--card); border-radius: 10px; }
        .blog-sidebar { display: flex; flex-wrap: wrap; gap: 30px; }
        .blog-main { flex: 3; }
        .blog-side { flex: 1; }

        /* Contact & Footer */
        .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .form-group { margin-bottom: 15px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--card); color: var(--text); }
        .whatsapp-float { position: fixed; bottom: 20px; right: 20px; background: #25D366; color: #fff; border-radius: 50%; width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; font-size: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 1000; }
        .back-to-top { position: fixed; bottom: 90px; right: 20px; background: var(--primary); color: #fff; border: none; border-radius: 50%; width: 45px; height: 45px; font-size: 20px; cursor: pointer; display: none; }
        footer { text-align: center; padding: 30px; border-top: 1px solid var(--border); }
        @media (max-width: 768px) {
            .nav-links { display: none; flex-direction: column; position: absolute; top: 60px; left: 0; width: 100%; background: var(--bg); padding: 20px; }
            .nav-links.show { display: flex; }
            .hamburger { display: block; }
            .contact-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <!-- Navigasi -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="#" class="logo"><?= htmlspecialchars($myData['fullname']) ?></a>
            <ul class="nav-links" id="navLinks">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">Tentang</a></li>
                <li><a href="#skills">Keahlian</a></li>
                <li><a href="#portfolio">Portfolio</a></li>
                <li><a href="#services">Layanan</a></li>
                <li><a href="#blog">Blog</a></li>
                <li><a href="#contact">Kontak</a></li>
            </ul>
            <div style="display:flex; gap:15px;">
                <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode"><i class="fas fa-moon"></i></button>
                <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero container">
        <div class="hero-content">
            <h1><?= htmlspecialchars($myData['greeting']) ?><br><span id="typed" class="typing"></span></h1>
            <p><?= htmlspecialchars($myData['bio']) ?></p>
            <a href="#contact" class="btn btn-primary">Hubungi Saya</a>
            <a href="#portfolio" class="btn btn-outline">Lihat Karya</a>
        </div>
        <div class="hero-img">
            <img src="<?= $myData['profile_img'] ?>" alt="Foto Profil">
        </div>
    </section>

    <!-- Tentang Saya -->
    <section id="about" class="container">
        <h2 class="section-title">Tentang Saya</h2>
        <div class="about-grid">
            <div>
                <h3>Biografi</h3>
                <p><?= nl2br(htmlspecialchars($myData['bio'])) ?></p>
                <a href="<?= $myData['cv_file'] ?>" download class="btn btn-primary" style="margin-top:15px;"><i class="fas fa-download"></i> Unduh CV</a>
            </div>
            <div>
                <h3>Data Pribadi</h3>
                <table class="personal-table">
                    <tr><td><strong>Nama</strong></td><td><?= $myData['fullname'] ?></td></tr>
                    <tr><td><strong>Email</strong></td><td><a href="mailto:<?= $myData['email'] ?>"><?= $myData['email'] ?></a></td></tr>
                    <tr><td><strong>Telepon</strong></td><td><?= $myData['phone'] ?></td></tr>
                    <tr><td><strong>Lokasi</strong></td><td><?= $myData['location'] ?></td></tr>
                    <tr><td><strong>Status</strong></td><td><?= $myData['freelance'] ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-container" style="margin-top:40px;">
            <div class="stat-item"><div class="stat-number counter" data-target="<?= $myData['stats']['experience'] ?>">0</div><div>Tahun Pengalaman</div></div>
            <div class="stat-item"><div class="stat-number counter" data-target="<?= $myData['stats']['projects'] ?>">0</div><div>Proyek Selesai</div></div>
            <div class="stat-item"><div class="stat-number counter" data-target="<?= $myData['stats']['clients'] ?>">0</div><div>Klien Puas</div></div>
            <div class="stat-item"><div class="stat-number counter" data-target="<?= $myData['stats']['awards'] ?>">0</div><div>Penghargaan</div></div>
        </div>

        <!-- Hobi & Sertifikasi -->
        <div style="display:flex; flex-wrap:wrap; gap:30px; margin-top:30px;">
            <div>
                <h3>Hobi & Minat</h3>
                <div class="hobby-list">
                    <?php foreach($myData['hobbies'] as $h): ?>
                        <span><?= $h ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <h3>Sertifikasi</h3>
                <div class="cert-list">
                    <?php foreach($myData['certifications'] as $cert): ?>
                        <img src="<?= $cert['img'] ?>" alt="<?= $cert['name'] ?>" title="<?= $cert['name'] ?>">
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Keahlian -->
    <section id="skills" class="container">
        <h2 class="section-title">Keahlian & Tools</h2>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:30px;">
            <div>
                <h3>Skill Teknis</h3>
                <?php foreach($myData['skills'] as $skill): ?>
                    <div class="skill-bar">
                        <div class="skill-info"><span><?= $skill['name'] ?></span><span><?= $skill['percent'] ?>%</span></div>
                        <div class="bar-bg"><div class="bar-fill" data-width="<?= $skill['percent'] ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div>
                <h3>Tech Stack</h3>
                <div class="tech-icons">
                    <?php foreach($myData['tech_icons'] as $icon): ?>
                        <i class="<?= $icon ?>"></i>
                    <?php endforeach; ?>
                </div>
                <h3 style="margin-top:20px;">Soft Skills</h3>
                <?php foreach($myData['soft_skills'] as $ss): ?>
                    <div class="soft-skill"><strong><?= $ss['name'] ?></strong>
                        <span class="stars"><?= str_repeat('★', $ss['rating']) . str_repeat('☆', 5-$ss['rating']) ?></span>
                    </div>
                <?php endforeach; ?>
                <h3 style="margin-top:20px;">Tools</h3>
                <p><?= implode(' • ', $myData['tools']) ?></p>
            </div>
        </div>
        <!-- Bahasa -->
        <h3 style="margin-top:30px;">Bahasa</h3>
        <div class="language-donut">
            <?php foreach($myData['languages'] as $lang):
                $dash = 2 * M_PI * 40; // radius 40
                $offset = $dash - ($lang['level']/100) * $dash;
            ?>
            <div class="donut">
                <svg width="100" height="100" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="40" fill="none" stroke="var(--border)" stroke-width="8"/>
                    <circle cx="50" cy="50" r="40" fill="none" stroke="var(--primary)" stroke-width="8"
                            stroke-dasharray="<?= $dash ?>" stroke-dashoffset="<?= $offset ?>" stroke-linecap="round"/>
                </svg>
                <div class="label"><?= $lang['name'] ?><br><?= $lang['level'] ?>%</div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Portfolio -->
    <section id="portfolio" class="container">
        <h2 class="section-title">Portfolio</h2>
        <div class="filter-btns">
            <button class="filter-btn active" data-filter="all">Semua</button>
            <button class="filter-btn" data-filter="web">Web Design</button>
            <button class="filter-btn" data-filter="mobile">Mobile App</button>
            <button class="filter-btn" data-filter="graphic">Graphic Design</button>
        </div>
        <div class="portfolio-grid" id="portfolioGrid">
            <?php foreach($myData['portfolio'] as $item): ?>
                <div class="portfolio-item" data-category="<?= $item['category'] ?>">
                    <img src="<?= $item['image'] ?>" alt="<?= $item['title'] ?>">
                    <div class="portfolio-overlay">
                        <h4><?= $item['title'] ?></h4>
                        <p><?= $item['category'] ?></p>
                        <button class="btn btn-primary btn-sm lightbox-open" data-id="<?= $item['id'] ?>">Detail</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Lightbox Detail -->
        <div class="lightbox-modal" id="lightboxModal">
            <div class="lightbox-content" id="lightboxContent"></div>
        </div>

        <!-- Video Showcase -->
        <h3 style="margin-top:40px;">Video Showcase</h3>
        <div style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; max-width:100%;">
            <iframe src="<?= $myData['youtube_embed'] ?>" style="position:absolute; top:0; left:0; width:100%; height:100%;" frameborder="0" allowfullscreen></iframe>
        </div>

        <!-- Testimoni -->
        <h3 style="margin-top:40px;">Testimoni Klien</h3>
        <div class="testimonial-slider" id="testimonialSlider">
            <?php foreach($myData['testimonials'] as $i => $t): ?>
                <div class="testimonial <?= $i===0 ? 'active' : '' ?>">
                    <p>"<?= htmlspecialchars($t['text']) ?>"</p>
                    <strong>— <?= $t['name'] ?>, <?= $t['role'] ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Layanan -->
    <section id="services" class="container">
        <h2 class="section-title">Layanan</h2>
        <div class="service-cards">
            <?php foreach($myData['services'] as $service): ?>
                <div class="card">
                    <i class="<?= $service['icon'] ?> fa-2x" style="color:var(--primary);"></i>
                    <h3><?= $service['title'] ?></h3>
                    <p><?= $service['desc'] ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Harga Paket -->
        <h3 style="margin-top:40px;">Harga Paket</h3>
        <div class="pricing-cards">
            <?php foreach($myData['pricing'] as $plan): ?>
                <div class="card">
                    <h3><?= $plan['name'] ?></h3>
                    <p style="font-size:2rem; color:var(--primary);"><?= $plan['price'] ?></p>
                    <ul style="list-style:none; margin:15px 0;">
                        <?php foreach($plan['features'] as $f): ?>
                            <li>✅ <?= $f ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="#contact" class="btn btn-primary">Pilih</a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Proses Kerja -->
        <h3 style="margin-top:40px;">Proses Kerja</h3>
        <div class="work-steps">
            <?php
            $steps = [
                ['icon'=>'fas fa-comments', 'title'=>'Diskusi'],
                ['icon'=>'fas fa-pencil-ruler', 'title'=>'Desain'],
                ['icon'=>'fas fa-code', 'title'=>'Koding'],
                ['icon'=>'fas fa-sync-alt', 'title'=>'Revisi'],
                ['icon'=>'fas fa-rocket', 'title'=>'Delivery']
            ];
            foreach($steps as $step): ?>
                <div class="step"><i class="<?= $step['icon'] ?> fa-2x" style="color:var(--primary);"></i><p><?= $step['title'] ?></p></div>
            <?php endforeach; ?>
        </div>

        <!-- FAQ -->
        <h3 style="margin-top:40px;">FAQ</h3>
        <div class="faq-container">
            <?php foreach($myData['faqs'] as $faq): ?>
                <div class="faq-item">
                    <div class="faq-question"><?= $faq['q'] ?> <i class="fas fa-chevron-down"></i></div>
                    <div class="faq-answer"><?= $faq['a'] ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Blog -->
    <section id="blog" class="container">
        <?php if($show_article): ?>
            <!-- Detail Artikel -->
            <h2><?= htmlspecialchars($show_article['title']) ?></h2>
            <p><small><?= $show_article['date'] ?> - <?= $show_article['category'] ?></small></p>
            <div><?= $show_article['content'] ?></div>
            <a href="portofolio.php#blog" class="btn btn-outline">← Kembali ke Blog</a>
        <?php else: ?>
            <h2 class="section-title">Blog</h2>
            <div class="blog-sidebar">
                <div class="blog-main">
                    <!-- Pencarian -->
                    <form method="get" action="portofolio.php#blog" style="margin-bottom:20px;">
                        <input type="hidden" name="section" value="blog">
                        <input type="text" name="search" placeholder="Cari artikel..." value="<?= htmlspecialchars($blog_search) ?>" style="padding:10px; width:70%; border:1px solid var(--border);">
                        <button type="submit" class="btn btn-primary">Cari</button>
                    </form>
                    <?php if(empty($filtered_blog)): ?>
                        <p>Tidak ada artikel ditemukan.</p>
                    <?php else: ?>
                        <div class="blog-list">
                            <?php foreach($filtered_blog as $post): ?>
                                <article>
                                    <h3><a href="portofolio.php?article=<?= $post['slug'] ?>#blog" style="color:var(--primary);"><?= $post['title'] ?></a></h3>
                                    <p><small><?= $post['date'] ?> | <?= $post['category'] ?></small></p>
                                    <p><?= strip_tags(mb_strimwidth($post['content'], 0, 100, '...')) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="blog-side">
                    <h4>Kategori</h4>
                    <ul style="list-style:none;">
                        <?php foreach($categories as $cat): ?>
                            <li><a href="portofolio.php?category=<?= urlencode($cat) ?>#blog" style="color:var(--primary);"><?= $cat ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <h4 style="margin-top:20px;">Arsip</h4>
                    <ul style="list-style:none;">
                        <?php foreach($years as $year): ?>
                            <li><a href="portofolio.php?year=<?= $year ?>#blog" style="color:var(--primary);"><?= $year ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Kontak -->
    <section id="contact" class="container">
        <h2 class="section-title">Kontak</h2>
        <div class="contact-grid">
            <div>
                <?php if($form_success): ?>
                    <p style="color:green;"><?= $form_success ?></p>
                <?php elseif($form_error): ?>
                    <p style="color:red;"><?= $form_error ?></p>
                <?php endif; ?>
                <form method="post" action="portofolio.php#contact" id="contactForm" onsubmit="return validateForm()">
                    <div class="form-group"><input type="text" name="name" id="cName" placeholder="Nama Lengkap" required></div>
                    <div class="form-group"><input type="email" name="email" id="cEmail" placeholder="Email" required></div>
                    <div class="form-group"><input type="text" name="subject" placeholder="Subjek" required></div>
                    <div class="form-group"><textarea name="message" rows="5" placeholder="Pesan Anda" required></textarea></div>
                    <button type="submit" name="submit_contact" class="btn btn-primary">Kirim Pesan</button>
                </form>
            </div>
            <div>
                <!-- Google Maps Embed -->
                <iframe src="<?= $myData['google_maps'] ?>" width="100%" height="250" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>

        <!-- Social Media Icons -->
        <div style="margin-top:30px; display:flex; gap:20px; justify-content:center; font-size:1.8rem;">
            <a href="<?= $myData['social_media']['instagram'] ?>" target="_blank" style="color:var(--text);"><i class="fab fa-instagram"></i></a>
            <a href="<?= $myData['social_media']['youtube'] ?>" target="_blank" style="color:var(--text);"><i class="fab fa-youtube"></i></a>
            <a href="<?= $myData['social_media']['linkedin'] ?>" target="_blank" style="color:var(--text);"><i class="fab fa-linkedin"></i></a>
            <a href="mailto:<?= $myData['social_media']['email'] ?>" style="color:var(--text);"><i class="fas fa-envelope"></i></a>
        </div>

        <!-- Instagram Feed Manual -->
        <h3 style="margin-top:30px;">Instagram Feed</h3>
        <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(120px,1fr)); gap:10px;">
            <?php foreach($myData['instagram_feed'] as $img): ?>
                <img src="<?= $img ?>" style="width:100%; border-radius:8px;" alt="Instagram">
            <?php endforeach; ?>
        </div>

        <!-- YouTube Channel -->
        <div style="margin-top:20px; text-align:center;">
            <a href="<?= $myData['social_media']['youtube'] ?>" target="_blank" class="btn btn-outline"><i class="fab fa-youtube"></i> Subscribe YouTube</a>
        </div>
        <!-- LinkedIn Badge -->
        <div style="margin-top:20px; text-align:center;">
            <a href="<?= $myData['social_media']['linkedin'] ?>" target="_blank" class="btn btn-outline"><i class="fab fa-linkedin"></i> LinkedIn Profile</a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <p>© <span id="year"></span> <?= htmlspecialchars($myData['fullname']) ?>. All rights reserved.</p>
    </footer>

    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/<?= $myData['whatsapp'] ?>?text=Halo%20saya%20tertarik" target="_blank" class="whatsapp-float"><i class="fab fa-whatsapp"></i></a>
    <!-- Back to Top -->
    <button id="backToTop" class="back-to-top"><i class="fas fa-arrow-up"></i></button>

    <script>
        // Dark/Light Mode
        const toggle = document.getElementById('themeToggle');
        const body = document.body;
        const icon = toggle.querySelector('i');
        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark-mode');
            icon.classList.replace('fa-moon','fa-sun');
        }
        toggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('theme','dark');
                icon.classList.replace('fa-moon','fa-sun');
            } else {
                localStorage.setItem('theme','light');
                icon.classList.replace('fa-sun','fa-moon');
            }
        });

        // Hamburger menu
        document.getElementById('hamburger').addEventListener('click', () => {
            document.getElementById('navLinks').classList.toggle('show');
        });

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href === '#') return;
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                    document.getElementById('navLinks').classList.remove('show');
                }
            });
        });

        // Typing effect
        const typedSpan = document.getElementById('typed');
        const texts = <?= json_encode($myData['typing_text']) ?>;
        let textIndex = 0, charIndex = 0, isDeleting = false;
        function type() {
            const current = texts[textIndex];
            if (isDeleting) {
                typedSpan.textContent = current.substring(0, charIndex--);
            } else {
                typedSpan.textContent = current.substring(0, charIndex++);
            }
            if (!isDeleting && charIndex === current.length + 1) { setTimeout(() => isDeleting = true, 1500); }
            if (isDeleting && charIndex === 0) { isDeleting = false; textIndex = (textIndex + 1) % texts.length; }
            setTimeout(type, isDeleting ? 50 : 100);
        }
        type();

        // Counter animation
        const counters = document.querySelectorAll('.counter');
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = +el.getAttribute('data-target');
                    const duration = 2000;
                    const step = target / (duration / 30);
                    let current = 0;
                    const update = () => {
                        current += step;
                        if (current < target) {
                            el.textContent = Math.ceil(current);
                            requestAnimationFrame(update);
                        } else {
                            el.textContent = target;
                        }
                    };
                    update();
                    observer.unobserve(el);
                }
            });
        }, { threshold: 0.5 });
        counters.forEach(c => observer.observe(c));

        // Skill bar animation
        const bars = document.querySelectorAll('.bar-fill');
        const barObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.width = entry.target.dataset.width;
                    barObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        bars.forEach(b => barObserver.observe(b));

        // Portfolio filter
        const filterBtns = document.querySelectorAll('.filter-btn');
        const portfolioItems = document.querySelectorAll('.portfolio-item');
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                filterBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const filter = btn.dataset.filter;
                portfolioItems.forEach(item => {
                    if (filter === 'all' || item.dataset.category === filter) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });

        // Lightbox
        const portfolioData = <?= json_encode($myData['portfolio']) ?>;
        const lightboxModal = document.getElementById('lightboxModal');
        const lightboxContent = document.getElementById('lightboxContent');
        document.querySelectorAll('.lightbox-open').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                const item = portfolioData.find(p => p.id == id);
                if (item) {
                    lightboxContent.innerHTML = `
                        <h3>${item.title}</h3>
                        <p>${item.desc}</p>
                        <p><strong>Klien:</strong> ${item.client} | <strong>Tahun:</strong> ${item.year}</p>
                        <a href="${item.demo}" target="_blank" class="btn btn-primary btn-sm">Live Demo</a>
                        <a href="${item.github}" target="_blank" class="btn btn-outline btn-sm">Source Code</a>
                        <button class="btn btn-outline btn-sm" onclick="document.getElementById('lightboxModal').style.display='none'">Tutup</button>
                    `;
                    lightboxModal.style.display = 'flex';
                }
            });
        });
        lightboxModal.addEventListener('click', (e) => { if (e.target === lightboxModal) lightboxModal.style.display = 'none'; });

        // Testimonial slider auto
        let currentTestimonial = 0;
        const testimonials = document.querySelectorAll('.testimonial');
        setInterval(() => {
            testimonials[currentTestimonial].classList.remove('active');
            currentTestimonial = (currentTestimonial + 1) % testimonials.length;
            testimonials[currentTestimonial].classList.add('active');
        }, 4000);

        // FAQ accordion
        document.querySelectorAll('.faq-question').forEach(q => {
            q.addEventListener('click', () => {
                const answer = q.nextElementSibling;
                answer.style.display = answer.style.display === 'block' ? 'none' : 'block';
            });
        });

        // Back to top
        const backBtn = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            backBtn.style.display = window.scrollY > 300 ? 'block' : 'none';
        });
        backBtn.addEventListener('click', () => window.scrollTo({top:0, behavior:'smooth'}));

        // Footer year
        document.getElementById('year').textContent = new Date().getFullYear();

        // Form validation client-side
        function validateForm() {
            const name = document.getElementById('cName').value.trim();
            const email = document.getElementById('cEmail').value.trim();
            if (!name || !email || !email.includes('@')) {
                alert('Mohon isi semua field dengan benar.');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>