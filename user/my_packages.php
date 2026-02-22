<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/test_helper.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$user_id = $_SESSION['user_id'];

// Get all interactive packages
$all_packages = getAvailablePackages(100);

// Filter My Packages (Free + Paid)
$my_packages = [];
foreach ($all_packages as $p) {
    // If it's free OR if it's in the paid packages list
    $price = (int)($p['price'] ?? 0);
    $is_free = $price <= 0;
    $has_paid = TripayHelper::hasUserPaid($conn, $user_id, $p['id']);
    
    if ($is_free || $has_paid) {
        $my_packages[] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Packages - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <style>
        .my-pkg-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .my-pkg-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.1);
            border-color: #cbd5e1;
        }
        .my-pkg-header {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .my-pkg-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .difficulty-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
    </style>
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
                <li><a href="my_packages.php" class="active"><i class="fas fa-layer-group" style="margin-right:4px"></i> My Packages</a></li>
                <li class="divider"></li>
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Buy Packages</a></li>
                <li class="divider"></li>
                <li><a href="transactions.php"><i class="fas fa-receipt" style="margin-right:4px"></i> Transactions</a></li>
                <li class="divider"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding-bottom: 4rem;">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>My Packages</h1>
            <p style="opacity: 0.9;">Your collection of unlocked simulation packages.</p>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">
        <div style="max-width: 1100px; margin: 0 auto;">
            
            <div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
                <h3 class="m-0"><i class="fas fa-layer-group text-primary me-2"></i> Ready to Test</h3>
                <a href="transactions.php" class="btn-tg-outline"><i class="fas fa-history me-2"></i> Payment History</a>
            </div>

            <?php if (empty($my_packages)): ?>
                <div class="tg-card-flat text-center py-5">
                    <div style="font-size: 3.5rem; color: #cbd5e1; margin-bottom: 1.5rem;">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h4 style="color: #475569;">No Packages Found</h4>
                    <p style="color: #64748b; margin-bottom: 1.5rem; font-size: 1.1rem;">You don't have any simulation packages ready yet.</p>
                    <a href="packages.php" class="btn-tg-primary btn-lg"><i class="fas fa-shopping-cart me-2"></i> Explore Packages</a>
                </div>
            <?php else: ?>
                <div class="tg-grid-3">
                    <?php foreach ($my_packages as $p): ?>
                        <?php
                        $activeSession = getActiveTestSessionRow($_SESSION['user_id'], $p['id']);
                        $resumeSection = $activeSession['current_section'] ?? 'listening';
                        $resumeQuestion = max(1, (int)($activeSession['current_question'] ?? 1));
                        $resumeType = $activeSession['test_type'] ?? 'exam';
                        $resumeUrl = "test.php?section=$resumeSection&q=$resumeQuestion&type=$resumeType&package=" . urlencode($p['id']);
                        ?>
                        <div class="my-pkg-card">
                            <div class="my-pkg-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="m-0 fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></h5>
                                    <span class="difficulty-badge"><?php echo htmlspecialchars($p['difficulty'] ?? 'Standard'); ?></span>
                                </div>
                                <?php if ($activeSession): ?>
                                    <div class="mt-4"style="margin-top: 0.5rem;">
                                        <div class="d-inline-flex align-items-center" style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); color: #d97706; padding: 0.35rem 0.75rem; border-radius: 6px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px;">
                                            <i class="fas fa-clock fs-6 me-1"></i> SESI BERJALAN
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="my-pkg-body">
                                <p class="text-muted mb-4" style="line-height: 1.6; font-size: 0.9rem;">
                                    <?php echo htmlspecialchars($p['description']); ?>
                                </p>
                                
                                <div class="mt-auto pt-3 border-top d-flex gap-2">
                                    <?php if ($activeSession): ?>
                                        <a href="<?php echo htmlspecialchars($resumeUrl); ?>" 
                                           class="btn-tg-primary w-100 text-center" style="padding: 0.6rem 1rem;">
                                            <i class="fas fa-play me-1"></i> Lanjutkan Ujian
                                        </a>
                                    <?php else: ?>
                                        <a href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>" 
                                           class="btn-tg-primary w-100 text-center" style="padding: 0.6rem 1rem;">
                                            <i class="fas fa-play-circle me-1"></i> Start Simulation
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer" style="margin-top: 5rem;">
        <div class="container">
            <div class="tg-footer-grid">
                <div class="tg-footer-col">
                    <h6>Quick Links</h6>
                    <a href="../index.php">Home</a>
                    <a href="index.php">Dashboard</a>
                    <a href="packages.php">Packages</a>
                </div>
                <div class="tg-footer-col">
                    <h6>My Account</h6>
                    <a href="my_packages.php">My Packages</a>
                    <a href="transactions.php">My Transactions</a>
                    <a href="profile.php">Profile Settings</a>
                </div>
            </div>
            <div class="tg-footer-copyright">
                <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            </div>
        </div>
    </footer>

    <script>
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });
    </script>
</body>
</html>
