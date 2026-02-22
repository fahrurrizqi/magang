<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/TripayHelper.php';
require_once '../includes/test_helper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$packages = getAvailablePackages(12);

// Check paid status for each package
$paidPackages = [];
foreach ($packages as $p) {
    if (TripayHelper::hasUserPaid($conn, $_SESSION['user_id'], $p['id'])) {
        $paidPackages[$p['id']] = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Packages</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <style>
        .package-card{border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,.05);transition:.2s;overflow:hidden}
        .package-card:hover{transform:translateY(-4px);box-shadow:0 10px 25px rgba(0,0,0,.08)}
        .badge-soft{background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-weight:600;font-size:0.72rem}
        .price-tag{font-size:1.4rem;font-weight:800;color:#1e40af}
        .price-tag small{font-size:0.7rem;font-weight:400;color:#64748b}
        .badge-free{background:#dcfce7;color:#16a34a;font-weight:700;font-size:0.75rem;padding:0.3rem 0.8rem;border-radius:6px}
        .badge-paid{background:#dbeafe;color:#1d4ed8;font-weight:700;font-size:0.75rem;padding:0.3rem 0.8rem;border-radius:6px}
    </style>
</head>
<body class="tg-body bg-light">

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
                <i class="fas fa-bars fs-4"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php" class="text-decoration-none"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="my_packages.php" class="text-decoration-none"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php" class="active text-decoration-none"><i class="fas fa-box-open me-1"></i> Buy Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="transactions.php" class="text-decoration-none"><i class="fas fa-receipt me-1"></i> Transactions</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="profile.php" class="text-decoration-none"><i class="fas fa-user-circle me-1"></i> Profile</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="../logout.php" class="text-decoration-none"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero mb-5" style="padding-top: 8rem; padding-bottom: 4rem;">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>Paket Simulasi</h1>
            <p style="opacity: 0.9; margin-top: 0.5rem; font-size: 1.1rem;">Full-length tests, predictive scoring, dan rekomendasi berbasis kelemahan.</p>
        </div>
    </div>

    <div class="container">
        <div class="row g-4">
            <?php foreach ($packages as $p): ?>
                <?php
                $price = (int)($p['price'] ?? 0);
                $isFree = $price <= 0;
                $hasPaid = isset($paidPackages[$p['id']]);
                $canAccess = $isFree || $hasPaid;
                $activeSession = $canAccess ? getActiveTestSessionRow($_SESSION['user_id'], $p['id']) : null;
                $resumeSection = $activeSession['current_section'] ?? 'listening';
                $resumeQuestion = max(1, (int)($activeSession['current_question'] ?? 1));
                $resumeType = $activeSession['test_type'] ?? 'exam';
                $resumeUrl = "test.php?section=$resumeSection&q=$resumeQuestion&type=$resumeType&package=" . urlencode($p['id']);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="package-card h-100 d-flex flex-column">
                        <div class="p-4 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($p['name']); ?></h5>
                                <span class="badge badge-soft text-capitalize"><?php echo htmlspecialchars($p['difficulty'] ?? 'standard'); ?></span>
                            </div>
                            <p class="text-muted mb-3" style="font-size: 0.9rem;"><?php echo htmlspecialchars($p['description']); ?></p>
                            
                            <?php if (!empty($p['tags'])): ?>
                                <div class="mb-3">
                                    <?php foreach (explode(',', $p['tags']) as $tag): ?>
                                        <span class="badge bg-light text-dark border me-1 mb-1" style="font-size:0.72rem"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Price -->
                            <div class="mb-3">
                                <?php if ($isFree): ?>
                                    <span class="badge-free"><i class="fas fa-gift me-1"></i>GRATIS</span>
                                <?php elseif ($hasPaid): ?>
                                    <span class="badge-paid"><i class="fas fa-check-circle me-1"></i>SUDAH DIBELI</span>
                                <?php else: ?>
                                    <div class="price-tag">Rp <?php echo number_format($price, 0, ',', '.'); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php if ($activeSession): ?>
                                <div class="mt-3">
                                    <div class="d-inline-flex align-items-center" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); color: #d97706; padding: 0.35rem 0.75rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px;">
                                        <i class="fas fa-clock fs-6 me-1"></i> SESI BERJALAN
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Actions -->
                        <div class="p-4 pt-0 d-grid gap-2">
                            <?php if ($canAccess): ?>
                                <?php if ($activeSession): ?>
                                    <a class="btn btn-primary" href="<?php echo $resumeUrl; ?>">
                                        <i class="fas fa-play me-2"></i>Lanjutkan Ujian
                                    </a>
                                <?php else: ?>
                                    <a class="btn btn-primary" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>">
                                        <i class="fas fa-play me-2"></i>Mulai Full Simulation
                                    </a>
                                <?php endif; ?>
                                <a class="btn btn-outline-primary" href="test.php?section=listening&start=1&type=trial">
                                    <i class="fas fa-flask me-2"></i>Coba Trial Listening
                                </a>
                            <?php else: ?>
                                <a class="btn btn-success" href="checkout.php?package=<?php echo urlencode($p['id']); ?>">
                                    <i class="fas fa-shopping-cart me-2"></i>Beli Paket
                                </a>
                                <a class="btn btn-outline-primary" href="test.php?section=listening&start=1&type=trial">
                                    <i class="fas fa-flask me-2"></i>Coba Trial Gratis
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer mt-5">
        <div class="container">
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
                <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://google.com" target="_blank">Jogja dev</a></span>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });
    </script>
</body>
</html>
