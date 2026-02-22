<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';
require_once '../includes/PackageHelper.php';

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

// If no test history, create demo data for display
$demo_tests = [];
if ($test_history->num_rows == 0) {
    // Create 3 demo test results
    $demo_data = getDemoTestData($_SESSION['user_id'], 'DEMO_SESSION_1');
    $demo_tests[] = [
        'total_score' => $demo_data['total_score'],
        'listening_score' => $demo_data['listening_score'],
        'structure_score' => $demo_data['structure_score'],
        'reading_score' => $demo_data['reading_score'],
        'test_session' => 'DEMO_001',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'test_type' => 'exam'
    ];
 
$recommended = getRecommendedPackageForUser($_SESSION['user_id']);

    // Slightly different scores for variety
    $demo_tests[] = [
        'total_score' => 545,
        'listening_score' => 55,
        'structure_score' => 54,
        'reading_score' => 59,
        'test_session' => 'DEMO_002',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-1 week')),
        'test_type' => 'exam'
    ];

    $demo_tests[] = [
        'total_score' => 512,
        'listening_score' => 52,
        'structure_score' => 50,
        'reading_score' => 55,
        'test_session' => 'DEMO_003',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-2 weeks')),
        'test_type' => 'exam'
    ];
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Theme -->
    <link href="../includes/modern-theme.css" rel="stylesheet">

    <style>
        body {
            padding-top: 80px;
        }
    </style>
</head>

<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo"
                        style="height: 40px; margin-right: 10px;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap me-2"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="packages.php">
                            <i class="fas fa-box-open me-1"></i> Packages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user-circle me-1"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">

        <!-- Welcome Section -->
        <div class="welcome-section animate-fade-in-up">
            <h1 class="fw-bold mb-3">Welcome to TOEFL ITP</h1>
            <p class="lead mb-0" style="opacity: 0.9;">Track your progress, identify weaknesses, and practice
                effectively to achieve your target score.</p>
        </div>

        <div class="row g-4">

            <!-- Main Content Area -->
            <div class="col-lg-8">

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
                                <a href="test.php?section=listening&start=1&type=exam" class="btn btn-primary w-100">
                                    Start Exam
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
                                <p class="text-muted mb-4">Interactive training with instant feedback and strength
                                    analysis.</p>
                                <ul class="list-unstyled mb-4 text-muted small">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>No time limit</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Strength & Weakness
                                        Analysis</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Immediate corrections</li>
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
        <div class="mt-5 mb-4">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
