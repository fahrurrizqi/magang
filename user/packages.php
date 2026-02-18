<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/PackageHelper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$packages = getAvailablePackages(12);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Packages</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
</head>
<body class="tg-body">

    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>

            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="packages.php" class="active"><i class="fas fa-box-open" style="margin-right:4px"></i> Packages</a></li>
                <li class="divider"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="hero-icon"><i class="fas fa-box-open"></i></div>
            <h1>Paket Simulasi</h1>
            <p>Full-length tests, predictive scoring, dan rekomendasi berbasis kelemahan.</p>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">
        <div class="tg-grid-3">
            <?php foreach ($packages as $p): ?>
                <div class="tg-card tg-d-flex tg-flex-col tg-h-full tg-animate">
                    <div class="tg-d-flex tg-justify-between tg-align-center tg-mb-sm">
                        <h5 style="font-weight:700; margin:0; font-size:1.05rem;"><?php echo htmlspecialchars($p['name']); ?></h5>
                        <span class="tg-badge blue" style="text-transform:capitalize"><?php echo htmlspecialchars($p['difficulty'] ?? 'standard'); ?></span>
                    </div>
                    <p class="tg-text-muted tg-text-sm tg-mb-md"><?php echo htmlspecialchars($p['description']); ?></p>
                    <?php if (!empty($p['tags'])): ?>
                        <div class="tg-mb-md">
                            <?php foreach (explode(',', $p['tags']) as $tag): ?>
                                <span class="tg-badge gray" style="margin-right:0.25rem; margin-bottom:0.25rem;"><?php echo htmlspecialchars(trim($tag)); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="tg-mt-auto" style="display:flex; flex-direction:column; gap:0.5rem;">
                        <a class="btn-tg-primary tg-w-full" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>">
                            <i class="fas fa-play" style="margin-right:0.4rem"></i> Mulai Full Simulation
                        </a>
                        <a class="btn-tg-outline tg-w-full" href="test.php?section=listening&start=1&type=trial">
                            <i class="fas fa-flask" style="margin-right:0.4rem"></i> Coba Trial Listening
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="tg-mb-lg" style="margin-top:2rem; text-align:center;">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Quick Links</h6>
                <a href="../index.php">Home</a>
                <a href="index.php">Dashboard</a>
                <a href="packages.php">Packages</a>
            </div>
            <div class="tg-footer-col">
                <h6>Practice</h6>
                <a href="test.php?section=listening&start=1&type=trial">Listening</a>
                <a href="test.php?section=structure&start=1&type=trial">Structure</a>
                <a href="test.php?section=reading&start=1&type=trial">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <a href="profile.php">Profile Settings</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://frans.web.id" target="_blank">Frans Creative Studio</a></span>
        </div>
    </footer>

    <script>
        // Navbar scroll
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        // Animate on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) entry.target.classList.add('visible');
            });
        }, { threshold: 0.1 });
        document.querySelectorAll('.tg-animate').forEach(el => observer.observe(el));
    </script>
</body>
</html>
