<?php
session_start();
require_once 'includes/settings.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_user = isset($_SESSION['role']) && $_SESSION['role'] === 'student';

// Handle form submission
$form_submitted = false;
$form_error = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
        // In a production environment, you would send an email or save to database here
        // For now, we'll just mark the form as submitted
        $form_submitted = true;
    } else {
        $form_error = 'Harap lengkapi semua field yang diperlukan.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak Support - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description" content="Hubungi tim support <?php echo htmlspecialchars($website_title); ?> untuk bantuan, pertanyaan, atau masukan terkait platform simulasi TOEFL ITP.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>
    <style>
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .contact-form-card {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-radius: 20px;
            padding: 2rem;
        }
        .contact-form-card h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .contact-form-card h3 .icon {
            width: 28px;
            height: 28px;
            background: var(--tg-blue);
            color: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .contact-form-card .subtitle {
            font-size: 0.85rem;
            color: var(--tg-text-muted);
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.88rem;
            color: var(--tg-text);
            margin-bottom: 0.4rem;
        }
        .form-group label .required {
            color: #dc2626;
            margin-left: 0.15rem;
        }
        .form-group textarea.tg-form-control {
            min-height: 140px;
            resize: vertical;
        }
        .form-group select.tg-form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1.2rem;
            padding-right: 2.5rem;
        }

        /* Contact Info Cards */
        .contact-info-card {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-radius: 20px;
            padding: 2rem;
        }
        .contact-info-card h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .contact-info-card h3 .icon {
            width: 28px;
            height: 28px;
            background: var(--tg-blue);
            color: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--tg-surface-alt);
            border-radius: 14px;
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }
        .info-item:hover {
            background: #f0f4ff;
            transform: translateX(4px);
        }
        .info-item .info-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .info-icon.blue { background: #dbeafe; color: var(--tg-blue); }
        .info-icon.green { background: #dcfce7; color: #16a34a; }
        .info-icon.purple { background: #ede9fe; color: #7c3aed; }
        .info-icon.amber { background: #fef3c7; color: #d97706; }
        .info-item h6 {
            font-weight: 600;
            margin: 0 0 0.15rem;
            font-size: 0.92rem;
            color: var(--tg-text);
        }
        .info-item p {
            margin: 0;
            font-size: 0.82rem;
            color: var(--tg-text-muted);
            line-height: 1.5;
        }
        .info-item a {
            color: var(--tg-blue);
            text-decoration: none;
            font-weight: 500;
        }
        .info-item a:hover { text-decoration: underline; }

        /* Social Links */
        .contact-social {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--tg-border);
        }
        .contact-social a {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #fff;
            text-decoration: none;
            transition: all 0.2s;
        }
        .contact-social a:hover { transform: translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.15); }
        .contact-social .fb { background: #1877f2; }
        .contact-social .yt { background: #ff0000; }
        .contact-social .ig { background: linear-gradient(135deg, #f09433, #e6683c, #dc2743, #cc2366, #bc1888); }
        .contact-social .wa { background: #25d366; }

        /* Quick links */
        .quick-links {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--tg-border);
        }
        .quick-links h6 {
            font-weight: 700;
            font-size: 0.88rem;
            margin-bottom: 0.75rem;
            color: var(--tg-text);
        }
        .quick-link-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 1rem;
            background: var(--tg-surface-alt);
            border-radius: 10px;
            margin-bottom: 0.5rem;
            text-decoration: none;
            color: var(--tg-text);
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s;
        }
        .quick-link-item:hover { background: #f0f4ff; color: var(--tg-blue); transform: translateX(4px); }
        .quick-link-item i { color: var(--tg-blue); width: 16px; text-align: center; }
        .quick-link-item .chevron { margin-left: auto; color: #d1d5db; font-size: 0.75rem; }

        /* Responsive */
        @media (max-width: 768px) {
            .contact-grid { grid-template-columns: 1fr; }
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
        <div class="hero-icon"><i class="fas fa-headset"></i></div>
        <h1>Kontak Support</h1>
        <p>Ada pertanyaan atau butuh bantuan? Tim kami siap membantu Anda</p>
    </div>

    <!-- CONTENT -->
    <div class="tg-main with-hero">

        <div class="contact-grid">
            <!-- Contact Form -->
            <div class="contact-form-card tg-animate">
                <h3>
                    <span class="icon"><i class="fas fa-paper-plane"></i></span>
                    Kirim Pesan
                </h3>
                <p class="subtitle">Isi form di bawah dan kami akan membalas secepatnya</p>

                <?php if ($form_submitted): ?>
                    <div class="tg-alert success" style="margin-bottom:1rem;">
                        <i class="fas fa-check-circle"></i>
                        Pesan Anda berhasil dikirim! Kami akan membalas dalam 1-2 hari kerja.
                    </div>
                <?php endif; ?>

                <?php if ($form_error): ?>
                    <div class="tg-alert error" style="margin-bottom:1rem;">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($form_error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php">
                    <div class="form-group">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="name" class="tg-form-control" placeholder="Masukkan nama lengkap Anda"
                               value="<?php echo $is_logged_in && isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" class="tg-form-control" placeholder="Masukkan alamat email Anda" required>
                    </div>

                    <div class="form-group">
                        <label>Subjek <span class="required">*</span></label>
                        <select name="subject" class="tg-form-control" required>
                            <option value="" disabled selected>Pilih subjek</option>
                            <option value="general">Pertanyaan Umum</option>
                            <option value="technical">Masalah Teknis</option>
                            <option value="payment">Pembayaran & Paket</option>
                            <option value="account">Akun & Login</option>
                            <option value="content">Konten & Soal</option>
                            <option value="feedback">Saran & Masukan</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Pesan <span class="required">*</span></label>
                        <textarea name="message" class="tg-form-control" placeholder="Jelaskan pertanyaan atau masalah Anda secara detail..." required></textarea>
                    </div>

                    <button type="submit" class="btn-tg-primary" style="width:100%;padding:0.75rem;">
                        <i class="fas fa-paper-plane me-2"></i> Kirim Pesan
                    </button>
                </form>
            </div>

            <!-- Contact Info -->
            <div class="contact-info-card tg-animate">
                <h3>
                    <span class="icon"><i class="fas fa-info-circle"></i></span>
                    Informasi Kontak
                </h3>

                <div class="info-item">
                    <div class="info-icon blue"><i class="fas fa-envelope"></i></div>
                    <div>
                        <h6>Email Support</h6>
                        <p><a href="mailto:support@toefl-itp.com">support@toefl-itp.com</a></p>
                        <p>Balas dalam 1-2 hari kerja</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon green"><i class="fab fa-whatsapp"></i></div>
                    <div>
                        <h6>WhatsApp</h6>
                        <p><a href="https://wa.me/6285643597072">+62 856-4359-7072</a></p>
                        <p>Senin - Jumat, 08.00 - 17.00 WIB</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon purple"><i class="fas fa-clock"></i></div>
                    <div>
                        <h6>Jam Operasional</h6>
                        <p>Senin - Jumat: 08.00 - 17.00 WIB</p>
                        <p>Sabtu: 09.00 - 14.00 WIB</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon amber"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <h6>Lokasi</h6>
                        <p>Yogyakarta, Indonesia</p>
                    </div>
                </div>

                <!-- Social Links -->
                <div class="contact-social">
                    <a href="#" class="fb" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="yt" title="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="ig" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://wa.me/6285643597072" class="wa" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                </div>

                <!-- Quick Links -->
                <div class="quick-links">
                    <h6>Tautan Cepat</h6>
                    <a href="index.php#faq" class="quick-link-item">
                        <i class="fas fa-question-circle"></i>
                        FAQ - Pertanyaan Umum
                        <i class="fas fa-chevron-right chevron"></i>
                    </a>
                    <a href="privacy.php" class="quick-link-item">
                        <i class="fas fa-shield-alt"></i>
                        Kebijakan Privasi
                        <i class="fas fa-chevron-right chevron"></i>
                    </a>
                    <a href="terms.php" class="quick-link-item">
                        <i class="fas fa-file-contract"></i>
                        Ketentuan Layanan
                        <i class="fas fa-chevron-right chevron"></i>
                    </a>
                    <a href="trial.php" class="quick-link-item">
                        <i class="fas fa-flask"></i>
                        Coba Free Trial
                        <i class="fas fa-chevron-right chevron"></i>
                    </a>
                </div>
            </div>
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
