<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/test_helper.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get user's test history
$stmt = $conn->prepare("SELECT * FROM test_results WHERE id_user = ? ORDER BY completed_at DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$test_history = $stmt->get_result();

$recommended = getRecommendedPackageForUser($_SESSION['user_id']);

$active_session = getLatestActiveTestSessionRow($_SESSION['user_id']);
$resume_url = '#';
$active_package_name = 'Simulation Test';

if ($active_session) {
    if (!empty($active_session['package_id'])) {
        $pkg_stmt = $conn->prepare("SELECT name FROM test_packages WHERE id = ?");
        $pkg_stmt->bind_param("s", $active_session['package_id']);
        $pkg_stmt->execute();
        $pkg_res = $pkg_stmt->get_result()->fetch_assoc();
        if ($pkg_res) {
            $active_package_name = $pkg_res['name'];
        }
    } elseif ($active_session['test_type'] == 'trial') {
        $active_package_name = 'Practice Mode (Trial)';
    }
    
    $resume_section = $active_session['current_section'] ?? 'listening';
    $resume_q = max(1, (int)($active_session['current_question'] ?? 1));
    $resume_type = $active_session['test_type'] ?? 'exam';
    $resume_pkg_param = !empty($active_session['package_id']) ? "&package=" . urlencode($active_session['package_id']) : "";
    $resume_url = "test.php?section=$resume_section&q=$resume_q&type=$resume_type$resume_pkg_param";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Student Dashboard</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <!-- Modern Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Theme -->
    <link href="../includes/tg-theme.css" rel="stylesheet">

    <style>
        .welcome-section {
            background: white;
            padding: 3rem 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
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
                <li><a href="index.php" class="active text-decoration-none"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="my_packages.php" class="text-decoration-none"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php" class="text-decoration-none"><i class="fas fa-box-open me-1"></i> Buy Packages</a></li>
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
    <div class="tg-hero mb-4" style="padding-top: 8rem; padding-bottom: 4rem;">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>Welcome to TOEFL ITP</h1>
            <p style="opacity: 0.9; margin-top: 0.5rem; font-size: 1.1rem;">Track your progress, identify weaknesses, and practice effectively to achieve your target score.</p>
        </div>
    </div>

    <div class="container pb-5">

        <div class="row g-4">

            <!-- Main Content Area -->
            <div class="col-lg-8">

                <?php if ($active_session): ?>
                <!-- Resume Banner -->
                <div class="card border-0 mb-4" style="background: linear-gradient(135deg, #fffbeb, #fef3c7); border-radius: 16px; box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.1), 0 4px 6px -4px rgba(245, 158, 11, 0.1); border: 1px solid #fde68a !important;">
                    <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-warning text-white me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border-radius: 12px; font-size: 1.5rem;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1 text-dark">Sesi Tertunda</h5>
                                <p class="mb-0 text-muted" style="font-size: 0.95rem;">Anda memiliki tes <strong><?php echo htmlspecialchars($active_package_name); ?></strong> yang sedang berjalan.</p>
                            </div>
                        </div>
                        <a href="<?php echo htmlspecialchars($resume_url); ?>" class="btn btn-warning text-dark fw-bold px-4 py-2" style="border-radius: 8px;">
                            <i class="fas fa-play me-2"></i> Lanjutkan Tes
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Cards -->
                <h4 class="mb-4 text-primary fw-bold"><i class="fas fa-play-circle me-2"></i>Start Practicing</h4>
                <div class="row g-4 mb-5">

                    <!-- Exam Mode -->
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="stat-icon bg-primary text-white me-3">
                                        <i class="fas fa-certificate"></i>
                                    </div>
                                    <h5 class="fw-bold mb-0">Full Simulation</h5>
                                </div>
                                <p class="text-muted mb-4">Full 2-hour simulation with predictive scoring and session logging.</p>
                                <ul class="list-unstyled mb-4 text-muted small">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Real-time 115 min
                                        timer</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Complete all 3
                                        sections</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Download Completion Certificate</li>
                                </ul>
                                <a href="packages.php" class="btn btn-primary w-100">
                                    Pilih Paket
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Practice Mode -->
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="stat-icon bg-light text-primary me-3">
                                        <i class="fas fa-dumbbell"></i>
                                    </div>
                                    <h5 class="fw-bold mb-0">Practice Mode</h5>
                                </div>
                                <p class="text-muted mb-4">Shortened simulation to familiarize yourself with the test interface.</p>
                                <ul class="list-unstyled mb-4 text-muted small">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Shortened Simulation</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>15 Random Questions per Section</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Familiarize with Test Interface</li>
                                </ul>
                                <div class="dropdown">
                                    <button class="btn btn-outline-primary w-100 dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown">
                                        Start Practice
                                    </button>
                                    <ul class="dropdown-menu w-100 border-0 shadow">
                                        <li><a class="dropdown-item py-2"
                                                href="test.php?section=listening&start=1&type=trial"><i
                                                    class="fas fa-headphones me-2 text-primary"></i> Listening</a></li>
                                        <li><a class="dropdown-item py-2"
                                                href="test.php?section=structure&start=1&type=trial"><i
                                                    class="fas fa-pencil-alt me-2 text-warning"></i> Structure</a></li>
                                        <li><a class="dropdown-item py-2"
                                                href="test.php?section=reading&start=1&type=trial"><i
                                                    class="fas fa-book-open me-2 text-success"></i> Reading</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-light text-primary me-3">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1">Paket Simulasi</h5>
                                <p class="text-muted small mb-0">Pilih paket siap pakai dengan fokus skill dan tingkat kesulitan.</p>
                            </div>
                        </div>
                        <a href="packages.php" class="btn btn-outline-primary">Lihat Packages</a>
                    </div>
                </div>

                <!-- Section Details -->
                <h4 class="mb-4 text-primary fw-bold"><i class="fas fa-info-circle me-2"></i>Test Structure</h4>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 p-3 rounded-circle bg-blue-50 text-primary">
                            <i class="fas fa-headphones fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Section 1: Listening</h6>
                            <p class="text-muted small mb-0">50 Questions • 35 Minutes</p>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 p-3 rounded-circle bg-yellow-50 text-warning">
                            <i class="fas fa-pencil-alt fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Section 2: Structure</h6>
                            <p class="text-muted small mb-0">40 Questions • 25 Minutes</p>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center">
                        <div class="me-3 p-3 rounded-circle bg-green-50 text-success">
                            <i class="fas fa-book-open fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1">Section 3: Reading</h6>
                            <p class="text-muted small mb-0">50 Questions • 55 Minutes</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Sidebar / Stats -->
            <div class="col-lg-4">
                <h4 class="mb-4 text-primary fw-bold"><i class="fas fa-history me-2"></i>Recent History</h4>

                <?php
                if ($test_history->num_rows > 0) {
                    while ($test = $test_history->fetch_assoc()) {
                        $level = getScoreLevel($test['total_score']);
                        ?>
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <div class="stat-icon bg-light text-primary me-3">
                                        <i class="fas fa-magic"></i>
                                    </div>
                                    <div>
                                        <div class="small text-muted">Recommended Package</div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($recommended['name'] ?? 'Focus Structure'); ?></div>
                                    </div>
                                </div>
                                <a href="packages.php" class="btn btn-sm btn-outline-primary">View</a>
                            </div>
                        </div>
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span
                                        class="badge bg-light text-muted border"><?php echo date('M d, Y', strtotime($test['completed_at'])); ?></span>
                                    <?php
                                    $is_exam = $test['test_type'] == 'exam';
                                    $badge_class = $is_exam ? 'bg-primary' : 'bg-warning text-dark';
                                    $label = $is_exam ? 'Simulation Test' : 'Practice Test';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $label; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-end">
                                    <div>
                                        <h3 class="fw-bold text-primary mb-0"><?php echo $test['total_score']; ?></h3>
                                        <small class="text-muted"><?php echo $level[0]; ?></small>
                                    </div>
                                    <a href="result.php?type=<?php echo $test['test_type']; ?>&session=<?php echo $test['test_session']; ?>"
                                        class="btn btn-sm btn-outline-primary">View Report</a>
                                </div>
                                <hr class="my-3 opacity-25">
                                <div class="row text-center g-0">
                                    <div class="col border-end">
                                        <small class="d-block text-muted text-uppercase" style="font-size: 0.7rem;">List</small>
                                        <strong><?php echo $test['listening_score']; ?></strong>
                                    </div>
                                    <div class="col border-end">
                                        <small class="d-block text-muted text-uppercase"
                                            style="font-size: 0.7rem;">Struc</small>
                                        <strong><?php echo $test['structure_score']; ?></strong>
                                    </div>
                                    <div class="col">
                                        <small class="d-block text-muted text-uppercase" style="font-size: 0.7rem;">Read</small>
                                        <strong><?php echo $test['reading_score']; ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-clipboard-list fa-3x mb-3 opacity-25"></i>
                        <p>No test history yet.</p>
                    </div>
                    <?php
                }
                ?>
            </div>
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

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all animated elements
        document.querySelectorAll('.animate-fade-in-up').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>
