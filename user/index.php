<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';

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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding-top: 76px;
        }

        /* Blue and White Theme */
        .hero-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: #ffffff;
            padding: 4rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.1)" points="0,1000 1000,0 1000,1000"/></svg>');
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        /* Card Styles - Monochromatic */
        .card {
            border: 1px solid #1a3c8a;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(40, 89, 189, 0.1);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
            background: #fefefe;
        }

        .card-header {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border-bottom: 2px solid #1a3c8a;
            font-weight: 600;
        }

        /* Section Cards */
        .section-card {
            border: 1px solid #1a3c8a;
            border-left: 6px solid;
            margin-bottom: 1rem;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(40, 89, 189, 0.1);
            transition: all 0.3s ease;
        }

        .section-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
            background: #fefefe;
        }

        .section-listening {
            border-left-color: #2859bd;
        }

        .section-structure {
            border-left-color: #4a7be0;
        }

        .section-reading {
            border-left-color: #7aa3f0;
        }

        /* Button Styles - Monochromatic */
        .btn-trial {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-trial:hover {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .btn-exam {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            border: 2px solid #2859bd;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-exam:hover {
            background: linear-gradient(135deg, #4a7be0, #7aa3f0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        /* Badge Styles */
        .badge-maroon {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border: 1px solid #1a3c8a;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-weight: 600;
        }

        .badge {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-weight: 600;
        }

        /* Text Colors */
        .text-maroon {
            color: #2859bd !important;
        }

        h3,
        h4,
        h5 {
            color: #2859bd;
        }

        /* Icon Colors */
        .fas {
            color: #2859bd;
        }

        .text-success .fas {
            color: #2859bd !important;
        }

        .text-danger .fas {
            color: #4a7be0 !important;
        }

        /* Alert Styles - Monochromatic */
        .alert-info {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            border-radius: 12px;
            color: #2859bd;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.1), rgba(255, 255, 255, 0.9));
            border: 2px solid #4a7be0;
            border-radius: 12px;
            color: #2859bd;
        }

        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%) !important;
            box-shadow: 0 2px 15px rgba(40, 89, 189, 0.3);
            padding: 1rem 0;
        }

        .navbar-brand {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 1.25rem;
            text-decoration: none;
        }

        .navbar-brand:hover {
            color: #ffffff !important;
        }

        .navbar-toggler {
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.25rem 0.5rem;
        }

        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            margin: 0 0.25rem;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .nav-link:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }

        .nav-link.active {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }

        .nav-link i {
            color: inherit;
        }

        /* Responsive navbar */
        @media (max-width: 991.98px) {
            .navbar-nav {
                padding-top: 1rem;
                border-top: 1px solid rgba(255, 255, 255, 0.2);
                margin-top: 1rem;
            }

            .nav-link {
                margin: 0.25rem 0;
                padding: 0.75rem 1rem !important;
            }
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: 2px solid #2859bd;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
        }

        .dropdown-item {
            color: #2859bd;
            transition: all 0.3s ease;
            padding: 0.75rem 1rem;
        }

        .dropdown-item:hover {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
        }

        /* List Styles */
        .list-unstyled li {
            margin-bottom: 0.5rem;
            color: #333;
        }

        /* Small text styling */
        .text-muted {
            color: #666 !important;
        }

        /* Recent Test Cards */
        .recent-test-card {
            border: 1px solid #1a3c8a;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(40, 89, 189, 0.1);
            transition: all 0.3s ease;
        }

        .recent-test-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
            background: #fefefe;
        }

        .recent-test-card .card-title {
            color: #2859bd;
        }

        .recent-test-card strong {
            color: #2859bd;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.8s ease-out;
        }

        .animate-delay-1 {
            animation-delay: 0.2s;
        }

        .animate-delay-2 {
            animation-delay: 0.4s;
        }

        .animate-delay-3 {
            animation-delay: 0.6s;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
            }

            .card {
                margin-bottom: 1rem;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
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
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../trial.php">
                            <i class="fas fa-flask me-1"></i>Free Trial
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user-cog me-1"></i>Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content animate-fade-in-up text-center">
                <h1 class="display-4 fw-bold mb-3">Welcome to TOEFL ITP</h1>
                <p class="lead mb-4">Test of English as a Foreign Language - Institutional Testing Program</p>
                <p class="mb-4">Choose between Trial (practice sections) or Official Exam (full test with certificate)
                </p>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="row">
            <!-- Test Type Selection -->
            <div class="col-lg-8">
                <h3 class="mb-4 animate-fade-in-up">
                    <i class="fas fa-graduation-cap me-2"></i>Choose Test Type
                </h3>

                <div class="row mb-4">
                    <!-- Trial Test -->
                    <div class="col-md-6">
                        <div class="card h-100 animate-fade-in-up">
                            <div class="card-header text-center">
                                <h4><i class="fas fa-flask me-2"></i>Trial Test</h4>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check me-2"></i>Practice individual sections</li>
                                    <li><i class="fas fa-check me-2"></i>No time pressure between sections</li>
                                    <li><i class="fas fa-check me-2"></i>Immediate scoring</li>
                                    <li><i class="fas fa-times me-2"></i>No certificate</li>
                                    <li><i class="fas fa-times me-2"></i>Not recorded as official attempt</li>
                                </ul>
                                <div class="mt-3">
                                    <div class="dropdown">
                                        <button class="btn btn-trial dropdown-toggle w-100" type="button"
                                            data-bs-toggle="dropdown">
                                            <i class="fas fa-play me-2"></i>Start Trial Section
                                        </button>
                                        <ul class="dropdown-menu w-100">
                                            <li><a class="dropdown-item"
                                                    href="test.php?section=listening&start=1&type=trial">
                                                    <i class="fas fa-headphones me-2"></i>Listening (35 min)
                                                </a></li>
                                            <li><a class="dropdown-item"
                                                    href="test.php?section=structure&start=1&type=trial">
                                                    <i class="fas fa-spell-check me-2"></i>Structure (25 min)
                                                </a></li>
                                            <li><a class="dropdown-item"
                                                    href="test.php?section=reading&start=1&type=trial">
                                                    <i class="fas fa-book-open me-2"></i>Reading (55 min)
                                                </a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Exam Test -->
                    <div class="col-md-6">
                        <div class="card h-100 animate-fade-in-up animate-delay-1">
                            <div class="card-header text-center">
                                <h4><i class="fas fa-certificate me-2"></i>Official Exam</h4>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check me-2"></i>Complete all 3 sections</li>
                                    <li><i class="fas fa-check me-2"></i>Official timing (115 minutes total)</li>
                                    <li><i class="fas fa-check me-2"></i>TOEFL ITP certificate</li>
                                    <li><i class="fas fa-check me-2"></i>Recorded as official attempt</li>
                                    <li><i class="fas fa-check me-2"></i>PDF export available</li>
                                </ul>
                                <div class="mt-3">
                                    <a href="test.php?section=listening&start=1&type=exam"
                                        class="btn btn-exam btn-lg w-100">
                                        <i class="fas fa-play me-2"></i>Start Official Exam
                                    </a>
                                    <small class="text-muted d-block mt-2 text-center">
                                        Must complete all sections in sequence
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <h3 class="mb-4 animate-fade-in-up animate-delay-2">
                    <i class="fas fa-list-alt me-2"></i>Test Sections Overview
                </h3>

                <div class="card section-card section-listening animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-headphones me-2"></i>
                                    Section 1: Listening Comprehension
                                </h5>
                                <p class="card-text">
                                    48 questions • 35 minutes<br>
                                    <small class="text-muted">Part A: Short Dialogues (30) • Part B: Long Conversations
                                        (9) • Part C: Talks/Lectures (12)</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge fs-6">31-68 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card section-card section-structure animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-spell-check me-2"></i>
                                    Section 2: Structure & Written Expression
                                </h5>
                                <p class="card-text">
                                    40 questions • 25 minutes<br>
                                    <small class="text-muted">Part A: Structure (15) • Part B: Written Expression
                                        (25)</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge fs-6">31-68 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card section-card section-reading animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-book-open me-2"></i>
                                    Section 3: Reading Comprehension
                                </h5>
                                <p class="card-text">
                                    50 questions • 55 minutes<br>
                                    <small class="text-muted">5 reading passages with 10 questions each</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge fs-6">31-67 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-4 animate-fade-in-up animate-delay-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Total Score Range:</strong> 310-677 points<br>
                    <strong>Formula:</strong> (Listening + Structure + Reading) × 10 ÷ 3<br>
                    <strong>Question Pool:</strong> 162 Listening, 120 Structure, 150 Reading questions available
                </div>

                <div class="alert alert-success mt-3 animate-fade-in-up animate-delay-3">
                    <i class="fas fa-random me-2"></i>
                    <strong>Randomized Test:</strong> Each test randomly selects questions from a large pool, ensuring
                    unique test experiences every time!
                </div>
            </div>

            <!-- Test History -->
            <div class="col-lg-4">
                <h3 class="mb-4 animate-fade-in-up">
                    <i class="fas fa-history me-2"></i>Recent Tests
                </h3>

                <?php
                $tests_to_display = [];
                if ($test_history->num_rows > 0) {
                    // Use real test data
                    while ($test = $test_history->fetch_assoc()) {
                        $tests_to_display[] = $test;
                    }
                } else {
                    // Use demo test data
                    $tests_to_display = $demo_tests;
                }
                ?>

                <?php if (!empty($tests_to_display)): ?>
                    <?php $delay = 1;
                    foreach ($tests_to_display as $test): ?>
                        <div class="card recent-test-card mb-3 animate-fade-in-up animate-delay-<?php echo $delay; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title mb-1">
                                            <i class="fas fa-chart-line me-1"></i>Score: <?php echo $test['total_score']; ?>
                                        </h6>
                                        <small class="text-muted">
                                            <i
                                                class="fas fa-calendar me-1"></i><?php echo date('M j, Y g:i A', strtotime($test['completed_at'])); ?>
                                        </small>
                                        <?php
                                        $level = getScoreLevel($test['total_score']);
                                        $level_class = $level[1];
                                        ?>
                                        <div class="mt-1">
                                            <span class="badge badge-sm"
                                                style="background: linear-gradient(135deg, #2859bd, #4a7be0); font-size: 0.7rem;">
                                                <?php echo $level[0]; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge"
                                            style="font-size: 0.7rem;"><?php echo $test['test_session']; ?></span>
                                        <?php if (strpos($test['test_session'], 'DEMO') === false): ?>
                                            <div class="mt-1">
                                                <a href="result.php?type=exam&session=<?php echo urlencode($test['test_session']); ?>"
                                                    class="btn btn-sm"
                                                    style="background: linear-gradient(135deg, #ffffff, #f8f9fa); border: 1px solid #2859bd; color: #2859bd; font-size: 0.7rem; padding: 0.25rem 0.5rem;">
                                                    <i class="fas fa-eye me-1"></i>View
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <div class="mt-1">
                                                <a href="result.php?type=exam" class="btn btn-sm"
                                                    style="background: linear-gradient(135deg, #ffffff, #f8f9fa); border: 1px solid #2859bd; color: #2859bd; font-size: 0.7rem; padding: 0.25rem 0.5rem;">
                                                    <i class="fas fa-eye me-1"></i>Demo
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-4 text-center">
                                        <small class="text-muted">Listening</small><br>
                                        <strong style="color: #2859bd;"><?php echo $test['listening_score']; ?></strong>
                                    </div>
                                    <div class="col-4 text-center">
                                        <small class="text-muted">Structure</small><br>
                                        <strong style="color: #4a7be0;"><?php echo $test['structure_score']; ?></strong>
                                    </div>
                                    <div class="col-4 text-center">
                                        <small class="text-muted">Reading</small><br>
                                        <strong style="color: #7aa3f0;"><?php echo $test['reading_score']; ?></strong>
                                    </div>
                                </div>

                                <!-- Progress bars for each section -->
                                <div class="row mt-2">
                                    <div class="col-4">
                                        <div class="progress" style="height: 4px;">
                                            <div class="progress-bar"
                                                style="width: <?php echo min(100, (($test['listening_score'] - 31) / 37) * 100); ?>%; background: #2859bd;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="progress" style="height: 4px;">
                                            <div class="progress-bar"
                                                style="width: <?php echo min(100, (($test['structure_score'] - 31) / 37) * 100); ?>%; background: #4a7be0;">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="progress" style="height: 4px;">
                                            <div class="progress-bar"
                                                style="width: <?php echo min(100, (($test['reading_score'] - 31) / 37) * 100); ?>%; background: #7aa3f0;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php $delay++; endforeach; ?>

                    <!-- Add a note about demo data if showing demo tests -->
                    <?php if ($test_history->num_rows == 0): ?>
                        <div class="alert alert-info animate-fade-in-up animate-delay-<?php echo $delay; ?>"
                            style="font-size: 0.9rem;">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Demo Data:</strong> These are sample test results. Take your first official exam to see real
                            results here!
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="card recent-test-card animate-fade-in-up">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-list fa-3x mb-3" style="color: #2859bd !important;"></i>
                            <p class="text-muted">No test history yet.<br>Start your first test!</p>
                            <a href="test.php?section=listening&start=1&type=exam" class="btn btn-exam btn-sm mt-2">
                                <i class="fas fa-play me-1"></i>Take First Test
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function () {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Add hover effects to cards
        document.querySelectorAll('.card').forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-5px)';
            });

            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0)';
            });
        });

        // Add loading animation to test buttons
        document.querySelectorAll('.btn-exam, .btn-trial').forEach(btn => {
            btn.addEventListener('click', function (e) {
                if (this.tagName === 'A' || this.tagName === 'BUTTON') {
                    const icon = this.querySelector('i');
                    if (icon) {
                        const originalClass = icon.className;
                        icon.className = 'fas fa-spinner fa-spin me-2';

                        setTimeout(() => {
                            icon.className = originalClass;
                        }, 2000);
                    }
                }
            });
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