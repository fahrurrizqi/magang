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
    <title>Ketentuan Layanan - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description" content="Ketentuan Layanan <?php echo htmlspecialchars($website_title); ?> - Syarat dan ketentuan penggunaan platform simulasi TOEFL ITP.">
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
        .policy-content ul, .policy-content ol {
            padding-left: 1.5rem;
            margin: 0.5rem 0 1rem;
        }
        .policy-content ul li, .policy-content ol li {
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
        .policy-highlight.warning {
            background: #fef3c7;
            border-left-color: #d97706;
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
        <div class="hero-icon"><i class="fas fa-file-contract"></i></div>
        <h1>Ketentuan Layanan</h1>
        <p>Syarat dan ketentuan penggunaan platform simulasi TOEFL ITP</p>
    </div>

    <!-- CONTENT -->
    <div class="tg-main with-hero">

        <div class="policy-content tg-animate">
            <div class="policy-meta">
                <span><i class="fas fa-calendar-alt me-1"></i> Berlaku sejak: 25 Februari 2026</span>
                <span><i class="fas fa-file-alt me-1"></i> Versi 1.0</span>
            </div>

            <p>Dengan mengakses dan menggunakan layanan <strong><?php echo htmlspecialchars($website_title); ?></strong> ("Platform"), Anda menyetujui untuk terikat oleh Ketentuan Layanan berikut. Harap baca dengan seksama sebelum menggunakan layanan kami.</p>

            <h2><span class="section-number">1</span> Definisi dan Ruang Lingkup</h2>
            <p>Ketentuan ini berlaku untuk seluruh fitur dan layanan yang tersedia di Platform, termasuk namun tidak terbatas pada:</p>
            <ul>
                <li>Simulasi tes TOEFL ITP (Listening, Structure, Reading).</li>
                <li>Predictive scoring dan analisis performa.</li>
                <li>Paket latihan dan materi pembelajaran.</li>
                <li>Free trial dan tes percobaan.</li>
            </ul>

            <h2><span class="section-number">2</span> Akun Pengguna</h2>
            <p>Untuk menggunakan layanan penuh, Anda harus membuat akun dengan ketentuan berikut:</p>
            <ul>
                <li>Anda harus memberikan informasi yang akurat dan lengkap saat mendaftar.</li>
                <li>Setiap orang hanya diperkenankan memiliki satu akun aktif.</li>
                <li>Anda bertanggung jawab untuk menjaga kerahasiaan kata sandi Anda.</li>
                <li>Anda wajib segera memberitahu kami jika terjadi penggunaan akun tanpa izin.</li>
                <li>Kami berhak menangguhkan atau menutup akun yang melanggar ketentuan ini.</li>
            </ul>

            <h2><span class="section-number">3</span> Penggunaan Layanan</h2>
            <p>Dalam menggunakan Platform, Anda setuju untuk:</p>
            <ul>
                <li>Menggunakan layanan hanya untuk tujuan belajar dan persiapan tes yang sah.</li>
                <li>Tidak menyalin, mendistribusikan, atau membagikan konten soal kepada pihak lain.</li>
                <li>Tidak menggunakan perangkat lunak otomatis (bot, scraper) untuk mengakses Platform.</li>
                <li>Tidak mencoba mengakses sistem, server, atau database secara tidak sah.</li>
                <li>Tidak mengganggu atau membebani infrastruktur Platform.</li>
            </ul>

            <h2><span class="section-number">4</span> Paket dan Pembayaran</h2>
            <p>Ketentuan terkait pembelian paket simulasi:</p>
            <ul>
                <li>Harga paket dapat berubah sewaktu-waktu dengan pemberitahuan sebelumnya.</li>
                <li>Pembayaran diproses melalui payment gateway pihak ketiga yang terpercaya.</li>
                <li>Paket yang sudah dibeli berlaku sesuai durasi yang tertera dan tidak dapat dipindahtangankan.</li>
                <li>Pengembalian dana (refund) hanya berlaku jika layanan tidak dapat diakses karena kesalahan teknis dari pihak kami dan belum digunakan sama sekali.</li>
            </ul>

            <div class="policy-highlight warning">
                <i class="fas fa-exclamation-triangle me-1"></i> <strong>Penting:</strong> Paket yang sudah diaktifkan dan digunakan untuk mengerjakan simulasi tidak dapat di-refund.
            </div>

            <h2><span class="section-number">5</span> Konten dan Hak Kekayaan Intelektual</h2>
            <p>Seluruh konten pada Platform merupakan milik <?php echo htmlspecialchars($website_title); ?> dan dilindungi oleh hukum hak cipta:</p>
            <ul>
                <li>Semua soal simulasi adalah konten orisinal yang dibuat khusus untuk latihan.</li>
                <li>Soal, teks bacaan, audio, dan materi lainnya tidak boleh direproduksi tanpa izin tertulis.</li>
                <li>Anda memperoleh lisensi terbatas dan non-eksklusif untuk menggunakan konten secara pribadi.</li>
            </ul>

            <h2><span class="section-number">6</span> Disclaimer TOEFL® dan ETS®</h2>
            <div class="policy-highlight">
                <i class="fas fa-info-circle me-1"></i> <strong>TOEFL®</strong> adalah merek dagang terdaftar milik ETS (Educational Testing Service). Platform ini <strong>tidak berafiliasi, tidak disetujui, dan tidak diedarkan oleh ETS</strong>. Semua soal simulasi adalah konten orisinal untuk tujuan latihan dan tidak merepresentasikan konten tes ETS yang sebenarnya.
            </div>
            <p>Skor yang ditampilkan merupakan <strong>predictive score</strong> berdasarkan simulasi dan bukan skor resmi TOEFL ITP dari ETS. Skor ini dimaksudkan sebagai alat bantu evaluasi untuk memantau progres belajar Anda.</p>

            <h2><span class="section-number">7</span> Batasan Tanggung Jawab</h2>
            <p>Dengan menggunakan Platform, Anda memahami dan menyetujui bahwa:</p>
            <ul>
                <li>Platform disediakan "as is" tanpa jaminan apapun secara tersurat maupun tersirat.</li>
                <li>Kami tidak bertanggung jawab atas kerugian tidak langsung yang timbul dari penggunaan layanan.</li>
                <li>Kami tidak menjamin bahwa predictive score akan sesuai dengan skor tes TOEFL ITP resmi.</li>
                <li>Gangguan teknis atau maintenance berkala dapat terjadi dan kami akan berupaya menminimalkan dampaknya.</li>
            </ul>

            <h2><span class="section-number">8</span> Penghentian Layanan</h2>
            <p>Kami berhak untuk:</p>
            <ul>
                <li>Menangguhkan atau menghentikan akun Anda jika terjadi pelanggaran ketentuan ini.</li>
                <li>Mengubah, menangguhkan, atau menghentikan layanan Platform kapan saja dengan pemberitahuan yang wajar.</li>
                <li>Menolak akses ke Platform bagi pengguna yang melanggar ketentuan penggunaan.</li>
            </ul>

            <h2><span class="section-number">9</span> Perubahan Ketentuan</h2>
            <p>Kami berhak memperbarui Ketentuan Layanan ini sewaktu-waktu. Perubahan akan diberitahukan melalui Platform. Dengan terus menggunakan layanan setelah perubahan berlaku, Anda dianggap menyetujui ketentuan yang telah diperbarui.</p>

            <h2><span class="section-number">10</span> Hubungi Kami</h2>
            <p>Jika Anda memiliki pertanyaan mengenai Ketentuan Layanan ini, silakan hubungi kami:</p>
            <ul>
                <li><strong>Halaman Kontak:</strong> <a href="contact.php" style="color:var(--tg-blue);text-decoration:none;font-weight:500;">Contact Support</a></li>
                <li><strong>Email:</strong> <a href="mailto:support@toefl-itp.com" style="color:var(--tg-blue);text-decoration:none;font-weight:500;">support@toefl-itp.com</a></li>
            </ul>

            <p style="margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--tg-border);font-size:0.85rem;color:#9ca3af;">
                Dengan mendaftar dan menggunakan <?php echo htmlspecialchars($website_title); ?>, Anda menyatakan telah membaca, memahami, dan menyetujui seluruh Ketentuan Layanan di atas.
            </p>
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
