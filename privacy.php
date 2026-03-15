<?php
session_start();
require_once 'includes/settings.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_user = isset($_SESSION['role']) && $_SESSION['role'] === 'student';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description" content="Kebijakan Privasi <?php echo htmlspecialchars($website_title); ?> - Informasi tentang bagaimana kami mengumpulkan, menggunakan, dan melindungi data pribadi Anda.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>
    <style>
        .policy-content {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 1.5rem;
        }
        .policy-content h2 {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--tg-text);
            margin: 2rem 0 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .policy-content h2:first-child { margin-top: 0; }
        .policy-content h2 .section-number {
            width: 28px;
            height: 28px;
            background: var(--tg-blue);
            color: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .policy-content p, .policy-content li {
            font-size: 0.92rem;
            color: #4b5563;
            line-height: 1.8;
        }
        .policy-content ul {
            padding-left: 1.5rem;
            margin: 0.5rem 0 1rem;
        }
        .policy-content ul li {
            margin-bottom: 0.35rem;
        }
        .policy-content ul li::marker {
            color: var(--tg-blue);
        }
        .policy-meta {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1rem 1.25rem;
            background: #f0f4ff;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            color: var(--tg-text-muted);
            flex-wrap: wrap;
        }
        .policy-meta i { color: var(--tg-blue); }
        .policy-highlight {
            background: #f0f4ff;
            border-left: 4px solid var(--tg-blue);
            padding: 1rem 1.25rem;
            border-radius: 0 12px 12px 0;
            margin: 1rem 0;
            font-size: 0.9rem;
            color: #374151;
        }
    </style>
</head>
<body class="tg-body">

    <!-- NAVBAR -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="index.php">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>
            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php">Home</a></li>
                <li class="divider"></li>
                <li><a href="index.php#features">Features</a></li>
                <li class="divider"></li>
                <li><a href="index.php#faq">FAQ</a></li>
                <li class="divider"></li>
                <li><a href="trial.php">Free Trial</a></li>
                <?php if ($is_logged_in): ?>
                    <li class="divider"></li>
                    <li><a href="user/index.php" class="btn-purchase">Go to Dashboard</a></li>
                    <li><a href="logout.php" class="btn-login-nav">Logout</a></li>
                <?php else: ?>
                    <li class="divider"></li>
                    <li><a href="register.php" class="btn-purchase">Get Started</a></li>
                    <li><a href="login.php" class="btn-login-nav">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- HERO -->
    <div class="tg-hero">
        <div class="hero-icon"><i class="fas fa-shield-alt"></i></div>
        <h1>Kebijakan Privasi</h1>
        <p>Kami berkomitmen melindungi privasi dan keamanan data pribadi Anda</p>
    </div>

    <!-- CONTENT -->
    <div class="tg-main with-hero">

        <div class="policy-content tg-animate">
            <div class="policy-meta">
                <span><i class="fas fa-calendar-alt me-1"></i> Terakhir diperbarui: 25 Februari 2026</span>
                <span><i class="fas fa-file-alt me-1"></i> Versi 1.0</span>
            </div>

            <p>Kebijakan Privasi ini menjelaskan bagaimana <strong><?php echo htmlspecialchars($website_title); ?></strong> ("kami", "Platform") mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pribadi Anda saat menggunakan layanan simulasi TOEFL ITP kami.</p>

            <h2><span class="section-number">1</span> Informasi yang Kami Kumpulkan</h2>
            <p>Kami mengumpulkan informasi berikut saat Anda menggunakan Platform:</p>
            <ul>
                <li><strong>Informasi Akun:</strong> Nama lengkap, username, alamat email, dan kata sandi terenkripsi saat Anda mendaftar.</li>
                <li><strong>Data Aktivitas Belajar:</strong> Skor simulasi, riwayat tes, jawaban, waktu pengerjaan, dan progres belajar Anda.</li>
                <li><strong>Informasi Perangkat:</strong> Jenis browser, sistem operasi, alamat IP, dan data teknis lainnya untuk keperluan keamanan dan optimalisasi layanan.</li>
                <li><strong>Informasi Pembayaran:</strong> Data transaksi pembelian paket (diproses melalui payment gateway pihak ketiga yang terpercaya).</li>
            </ul>

            <h2><span class="section-number">2</span> Penggunaan Informasi</h2>
            <p>Informasi yang kami kumpulkan digunakan untuk:</p>
            <ul>
                <li>Menyediakan dan meningkatkan layanan simulasi TOEFL ITP.</li>
                <li>Menghitung predictive score dan analisis performa per section.</li>
                <li>Mengelola akun pengguna dan menyimpan riwayat aktivitas belajar.</li>
                <li>Memproses transaksi pembelian paket secara aman.</li>
                <li>Mengirimkan notifikasi terkait layanan (jika pengguna mengaktifkan).</li>
                <li>Mendeteksi dan mencegah aktivitas yang mencurigakan atau penyalahgunaan layanan.</li>
            </ul>

            <h2><span class="section-number">3</span> Penyimpanan dan Keamanan Data</h2>
            <p>Kami mengambil langkah-langkah keamanan yang wajar untuk melindungi data Anda:</p>
            <ul>
                <li>Kata sandi disimpan dalam bentuk terenkripsi (hashed) dan tidak dapat dibaca oleh siapa pun.</li>
                <li>Komunikasi data menggunakan protokol HTTPS untuk enkripsi end-to-end.</li>
                <li>Akses ke database dibatasi hanya untuk personel yang berwenang.</li>
                <li>Backup data dilakukan secara berkala untuk memastikan ketersediaan layanan.</li>
            </ul>

            <div class="policy-highlight">
                <i class="fas fa-info-circle me-1"></i> <strong>Catatan:</strong> Meskipun kami berusaha keras melindungi data Anda, tidak ada sistem yang 100% aman. Kami mendorong pengguna untuk menjaga kerahasiaan kata sandi masing-masing.
            </div>

            <h2><span class="section-number">4</span> Cookies dan Teknologi Pelacakan</h2>
            <p>Platform kami menggunakan cookies dan session untuk:</p>
            <ul>
                <li>Mempertahankan sesi login Anda agar tidak perlu login berulang kali.</li>
                <li>Menyimpan preferensi pengguna dan pengaturan tampilan.</li>
                <li>Melacak progres simulasi tes yang sedang berlangsung.</li>
            </ul>
            <p>Anda dapat mengatur pengaturan cookies melalui browser Anda, namun beberapa fitur Platform mungkin tidak berfungsi dengan baik jika cookies dinonaktifkan.</p>

            <h2><span class="section-number">5</span> Berbagi Informasi dengan Pihak Ketiga</h2>
            <p>Kami <strong>tidak menjual</strong> data pribadi Anda kepada pihak ketiga. Informasi Anda hanya dibagikan dalam kondisi berikut:</p>
            <ul>
                <li><strong>Payment Gateway:</strong> Untuk memproses pembayaran paket simulasi melalui mitra pembayaran terpercaya.</li>
                <li><strong>Kepatuhan Hukum:</strong> Jika diwajibkan oleh hukum atau peraturan yang berlaku.</li>
                <li><strong>Keamanan:</strong> Untuk mencegah penipuan atau mengamankan hak kami.</li>
            </ul>

            <h2><span class="section-number">6</span> Hak Pengguna</h2>
            <p>Sebagai pengguna, Anda memiliki hak untuk:</p>
            <ul>
                <li><strong>Mengakses</strong> data pribadi Anda yang tersimpan di Platform.</li>
                <li><strong>Memperbarui</strong> informasi profil melalui halaman pengaturan akun.</li>
                <li><strong>Menghapus</strong> akun Anda dengan menghubungi tim support kami.</li>
                <li><strong>Mengunduh</strong> riwayat hasil tes dan data belajar Anda.</li>
            </ul>

            <h2><span class="section-number">7</span> Perubahan Kebijakan Privasi</h2>
            <p>Kami dapat memperbarui Kebijakan Privasi ini sewaktu-waktu. Perubahan material akan diinformasikan melalui notifikasi di Platform atau email. Penggunaan berkelanjutan setelah perubahan menunjukkan persetujuan Anda terhadap kebijakan yang diperbarui.</p>

            <h2><span class="section-number">8</span> Hubungi Kami</h2>
            <p>Jika Anda memiliki pertanyaan mengenai Kebijakan Privasi ini, silakan hubungi kami melalui:</p>
            <ul>
                <li><strong>Halaman Kontak:</strong> <a href="contact.php" style="color:var(--tg-blue);text-decoration:none;font-weight:500;">Contact Support</a></li>
                <li><strong>Email:</strong> <a href="mailto:support@toefl-itp.com" style="color:var(--tg-blue);text-decoration:none;font-weight:500;">support@toefl-itp.com</a></li>
            </ul>
        </div>

    </div>

    <!-- FOOTER -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Simulation</h6>
                <a href="<?php echo $is_logged_in ? 'user/index.php' : 'login.php'; ?>">Home</a>
                <a href="<?php echo $is_logged_in ? 'user/packages.php' : 'login.php'; ?>">Packages</a>
                <a href="trial.php">Free Trial</a>
            </div>
            <div class="tg-footer-col">
                <h6>Practice</h6>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=listening' : 'login.php'; ?>">Listening</a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=structure' : 'login.php'; ?>">Structure</a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=reading' : 'login.php'; ?>">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <?php if ($is_logged_in): ?>
                    <a href="user/index.php">Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
            <div class="tg-footer-col">
                <h6>Support</h6>
                <a href="index.php#faq">FAQ</a>
                <a href="contact.php">Contact</a>
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
            </div>
        </div>

        <div class="tg-footer-bottom">
            <div class="tg-footer-brand">
                <i class="fas fa-graduation-cap"></i>
                <?php echo htmlspecialchars($website_title); ?>
            </div>
            <div class="tg-footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="contact.php">Contact</a>
            </div>
        </div>

        <div class="tg-footer-disclaimer">
            <?php echo strip_tags(getComplianceDisclaimerHTML()); ?>
        </div>

        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved. | Developed with ❤️ by <a href="https://google.com" target="_blank">Osee Digital</a></span>
            <div class="tg-social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
        }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
        document.querySelectorAll('.tg-animate').forEach(el => obs.observe(el));
    </script>
</body>
</html>
