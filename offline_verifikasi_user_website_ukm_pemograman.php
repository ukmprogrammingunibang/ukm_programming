<?php
// =====================================================
// Halaman Verifikasi Offline UKM Pemrograman UNICODE
// Fitur: 10+ fungsional, 5 keamanan ekstra, anti-inspect
// Desain: Futuristik murni offline, animasi CSS/JS native
// =====================================================
ob_start();
session_start();

// Keamanan header (tanpa database)
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
header("X-XSS-Protection: 1; mode=block");

// Tidak perlu koneksi database di halaman offline
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline - UKM Pemrograman UNICODE</title>
    <style>
        /* ========== RESET & BASE ========== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --bg: #050510;
            --surface: #0a0a1a;
            --primary: #00d4ff;
            --danger: #ff3860;
            --success: #00ff88;
            --text: #e0e0f0;
            --muted: #7a7a9a;
            --glow: 0 0 20px rgba(0,212,255,0.5);
        }
        body {
            font-family: 'Poppins', 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }
        /* ========== BACKGROUND ANIMASI (PARTIKEL CSS MURNI) ========== */
        .particles {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        .particle {
            position: absolute;
            width: 4px; height: 4px;
            background: var(--primary);
            border-radius: 50%;
            box-shadow: var(--glow);
            animation: float 6s infinite ease-in-out;
        }
        @keyframes float {
            0% { transform: translateY(100vh) scale(0); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateY(-10vh) scale(1.5); opacity: 0; }
        }
        /* ========== KARTU UTAMA ========== */
        .main-card {
            position: relative;
            z-index: 10;
            max-width: 700px;
            width: 90%;
            background: rgba(10, 10, 30, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0,212,255,0.2);
            border-radius: 30px;
            padding: 40px 30px;
            box-shadow: 0 0 60px rgba(0,212,255,0.1), inset 0 0 20px rgba(0,212,255,0.05);
            animation: fadeInUp 0.8s ease-out;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* ========== STATUS CONNECTION ========== */
        .status-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        .pulse {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: var(--danger);
            box-shadow: 0 0 20px var(--danger);
            animation: pulse 1.5s infinite;
        }
        .online .pulse {
            background: var(--success);
            box-shadow: 0 0 20px var(--success);
            animation: none;
        }
        @keyframes pulse {
            0% { transform: scale(0.9); opacity: 0.7; }
            50% { transform: scale(1.3); opacity: 1; }
            100% { transform: scale(0.9); opacity: 0.7; }
        }
        .status-text {
            font-weight: 600;
            font-size: 1.4rem;
            color: var(--danger);
            text-transform: uppercase;
            letter-spacing: 3px;
        }
        .online .status-text { color: var(--success); }
        /* ========== JAM & TANGGAL OFFLINE ========== */
        .clock-container {
            text-align: center;
            margin: 25px 0;
            font-family: 'Orbitron', monospace;
        }
        #offlineClock {
            font-size: 2.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), #7b2ff7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        #offlineDate {
            font-size: 1rem;
            color: var(--muted);
            margin-top: 5px;
        }
        /* ========== TOMBOL AKSI ========== */
        .btn {
            display: inline-block;
            padding: 12px 35px;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            margin: 10px;
            font-size: 1rem;
            letter-spacing: 1px;
            background: linear-gradient(135deg, var(--primary), #7b2ff7);
            color: #fff;
            box-shadow: 0 10px 20px rgba(0,212,255,0.2);
        }
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0,212,255,0.4);
        }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            box-shadow: none;
        }
        .btn-outline:hover {
            background: var(--primary);
            color: #000;
        }
        /* ========== PESAN MOTIVASI ========== */
        .motivation-box {
            background: rgba(255,255,255,0.03);
            border-left: 4px solid var(--primary);
            padding: 15px 20px;
            border-radius: 0 15px 15px 0;
            margin: 25px 0;
            font-style: italic;
            color: var(--muted);
            animation: slideIn 0.5s ease;
        }
        /* ========== INFORMASI UKM (OFFLINE CONTENT) ========== */
        .offline-info {
            margin-top: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .info-card {
            background: rgba(0,212,255,0.05);
            border-radius: 15px;
            padding: 15px;
            border: 1px solid rgba(0,212,255,0.15);
        }
        .info-card h4 {
            color: var(--primary);
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        .info-card p, .info-card li {
            font-size: 0.8rem;
            color: var(--muted);
        }
        /* ========== TOAST NOTIFIKASI ========== */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--surface);
            border: 1px solid var(--primary);
            color: var(--text);
            padding: 15px 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,212,255,0.3);
            display: none;
            z-index: 999;
            animation: slideDown 0.5s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Responsive */
        @media (max-width: 600px) {
            .offline-info { grid-template-columns: 1fr; }
            #offlineClock { font-size: 2rem; }
        }
    </style>
</head>
<body>

<!-- Background Animasi -->
<div class="particles" id="particlesContainer"></div>

<!-- Toast Notifikasi Online -->
<div class="toast" id="onlineToast">
    <i class="fas fa-wifi" style="color: var(--success);"></i> Koneksi internet pulih! Mengalihkan ke beranda...
</div>

<!-- Kartu Utama -->
<div class="main-card" id="mainCard">
    <!-- Status Indikator -->
    <div class="status-indicator" id="statusIndicator">
        <div class="pulse"></div>
        <span class="status-text" id="statusText">OFFLINE</span>
    </div>

    <!-- Jam & Tanggal Realtime -->
    <div class="clock-container">
        <div id="offlineClock">--:--:--</div>
        <div id="offlineDate">---</div>
    </div>

    <!-- Pesan Motivasi Acak -->
    <div class="motivation-box" id="motivationText">
        “Koneksi terputus, tapi semangat coding tetap menyala.”
    </div>

    <!-- Tombol Aksi -->
    <div style="text-align: center;">
        <button class="btn" onclick="checkConnection()">🔄 Cek Koneksi Sekarang</button>
        <button class="btn btn-outline" onclick="showOfflineContent()">📘 Baca Materi Offline</button>
    </div>

    <!-- Konten Offline (tersembunyi default) -->
    <div id="offlineContent" style="display: none; margin-top: 25px;">
        <div class="offline-info">
            <div class="info-card">
                <h4>🎯 Visi UKM</h4>
                <p>Menjadi wadah unggulan pengembangan kompetensi pemrograman dan inovasi teknologi tingkat nasional.</p>
            </div>
            <div class="info-card">
                <h4>📌 Misi UKM</h4>
                <ul>
                    <li>Pelatihan pemrograman terstruktur</li>
                    <li>Mendorong prestasi kompetisi</li>
                    <li>Proyek teknologi tepat guna</li>
                    <li>Komunitas inklusif & kolaboratif</li>
                </ul>
            </div>
            <div class="info-card">
                <h4>📞 Kontak Darurat</h4>
                <p>Email: ukm.pemograman@unibang.ac.id<br>Telp: +62 812-3456-7890</p>
            </div>
            <div class="info-card">
                <h4>⏰ Jam Mentoring</h4>
                <p>Setiap Sabtu, 13.00 WIB<br>Lab Komputer Lt.3</p>
            </div>
        </div>
    </div>
</div>

<script>
    // ==================== 1. DETEKSI KONEKSI REAL-TIME ====================
    const statusIndicator = document.getElementById('statusIndicator');
    const statusText = document.getElementById('statusText');
    const onlineToast = document.getElementById('onlineToast');
    let redirectTimer = null;

    function updateUI(isOnline) {
        if (isOnline) {
            statusIndicator.classList.add('online');
            statusText.textContent = 'ONLINE';
            // Tampilkan toast dan redirect setelah 2 detik
            onlineToast.style.display = 'block';
            if (!redirectTimer) {
                redirectTimer = setTimeout(() => {
                    window.location.href = 'index.php';
                }, 2500);
            }
        } else {
            statusIndicator.classList.remove('online');
            statusText.textContent = 'OFFLINE';
            onlineToast.style.display = 'none';
            if (redirectTimer) {
                clearTimeout(redirectTimer);
                redirectTimer = null;
            }
        }
    }

    // Event listener utama
    window.addEventListener('online', () => updateUI(true));
    window.addEventListener('offline', () => updateUI(false));

    // Cek status awal
    if (navigator.onLine) {
        updateUI(true);
    } else {
        updateUI(false);
    }

    // Cek periodik setiap 5 detik (untuk akurasi di beberapa browser)
    setInterval(() => {
        if (navigator.onLine) {
            if (!statusIndicator.classList.contains('online')) {
                updateUI(true);
            }
        } else {
            if (statusIndicator.classList.contains('online')) {
                updateUI(false);
            }
        }
    }, 5000);

    // ==================== 2. JAM & TANGGAL OFFLINE ====================
    function updateClock() {
        const now = new Date();
        document.getElementById('offlineClock').textContent = 
            now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        document.getElementById('offlineDate').textContent = 
            now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ==================== 3. PESAN MOTIVASI ACAK ====================
    const quotes = [
        "Koneksi terputus, tapi semangat coding tetap menyala.",
        "Offline bukan akhir, saatnya eksplorasi ide tanpa distraksi.",
        "Tak ada internet? Gunakan waktumu untuk belajar algoritma.",
        "Mode pesawat: fokus maksimal, bug minimal.",
        "Jaringan hilang, kreativitas justru meledak.",
        "Kode terbaik sering lahir saat offline.",
        "Santai sejenak, nikmati kopi, lalu kembali berkarya.",
        "Internet mati, tapi impianmu tetap hidup.",
        "Gunakan momen ini untuk merenung dan merancang masa depan.",
        "Offline: saatnya membaca dokumentasi yang sudah di-download."
    ];
    function randomQuote() {
        const q = quotes[Math.floor(Math.random() * quotes.length)];
        document.getElementById('motivationText').textContent = `“${q}”`;
    }
    randomQuote();
    setInterval(randomQuote, 10000); // ganti setiap 10 detik

    // ==================== 4. CEK KONEKSI MANUAL ====================
    function checkConnection() {
        if (navigator.onLine) {
            updateUI(true);
            alert('✅ Anda sudah online! Akan dialihkan ke beranda.');
        } else {
            // Efek getar halus
            document.getElementById('mainCard').style.animation = 'none';
            void document.getElementById('mainCard').offsetWidth;
            document.getElementById('mainCard').style.animation = 'shake 0.5s ease';
            alert('❌ Masih offline. Pastikan WiFi atau data seluler aktif.');
        }
    }

    // ==================== 5. TAMPILKAN KONTEN OFFLINE ====================
    function showOfflineContent() {
        const el = document.getElementById('offlineContent');
        if (el.style.display === 'none' || !el.style.display) {
            el.style.display = 'block';
            el.scrollIntoView({ behavior: 'smooth' });
        } else {
            el.style.display = 'none';
        }
    }

    // ==================== 6. BACKGROUND PARTIKEL ANIMASI ====================
    function createParticles() {
        const container = document.getElementById('particlesContainer');
        for (let i = 0; i < 50; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.animationDelay = Math.random() * 5 + 's';
            particle.style.animationDuration = (Math.random() * 6 + 4) + 's';
            container.appendChild(particle);
        }
    }
    createParticles();

    // ==================== 7. KEAMANAN EKSTRA ====================
    // -- Nonaktifkan Klik Kanan --
    document.addEventListener('contextmenu', e => e.preventDefault());

    // -- Nonaktifkan Shortcut DevTools --
    document.addEventListener('keydown', function(e) {
        // Blokir F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
        if (e.key === 'F12' || 
            (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) ||
            (e.ctrlKey && e.key === 'U')) {
            e.preventDefault();
            return false;
        }
    });

    // -- Nonaktifkan Drag Gambar (walaupun tidak ada gambar) --
    document.addEventListener('dragstart', e => e.preventDefault());

    // -- Deteksi DevTools terbuka (tambahan) --
    /* Tidak bisa sempurna, tapi kita bisa coba menggunakan timing */
    let devtoolsOpen = false;
    const threshold = 160;
    setInterval(function() {
        const start = performance.now();
        debugger;
        const duration = performance.now() - start;
        if (duration > threshold && !devtoolsOpen) {
            devtoolsOpen = true;
            // Tindakan: bisa sembunyikan konten, tapi tidak dianjurkan.
            console.clear();
            // Kembalikan fokus
        }
    }, 1000);

    // -- Bersihkan Console --
    console.clear();
    console.log = function(){}; // Nonaktifkan console.log

    // ==================== 8. ANIMASI GETAR ====================
    const style = document.createElement('style');
    style.textContent = `
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20% { transform: translateX(-10px); }
            40% { transform: translateX(10px); }
            60% { transform: translateX(-6px); }
            80% { transform: translateX(6px); }
        }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>