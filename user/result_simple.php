<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Simple demo data
$test_type = $_GET['type'] ?? 'exam';
$trial_section = $_GET['section'] ?? null;

require_once __DIR__ . '/../includes/test_helper.php';

// Demo scores
$listening_correct = 35;
$structure_correct = 28;
$reading_correct = 42;

// Calculate TOEFL scores using standard lookup tables
$listening_score = calculateListeningScore($listening_correct);
$structure_score = calculateStructureScore($structure_correct);
$reading_score = calculateReadingScore($reading_correct);
$total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

function getScoreLevel($score)
{
    if ($score >= 600)
        return ['Advanced', 'success', 'Advanced proficiency'];
    if ($score >= 550)
        return ['Good', 'primary', 'Upper-intermediate proficiency'];
    if ($score >= 500)
        return ['Fair', 'warning', 'Intermediate proficiency'];
    if ($score >= 450)
        return ['Limited', 'info', 'Basic proficiency'];
    return ['Elementary', 'danger', 'Elementary proficiency'];
}

$level = getScoreLevel($total_score);
$test_session = 'DEMO_' . $_SESSION['user_id'] . '_' . time();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Test Results</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding-top: 76px;
        }

        .result-container {
            background: #ffffff;
            border: 2px solid #2859bd;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 2rem 0;
        }

        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: #ffffff;
            font-size: 3rem;
            font-weight: bold;
            box-shadow: 0 10px 30px rgba(40, 89, 189, 0.3);
            border: 3px solid #1a3c8a;
        }

        .section-score {
            background: #ffffff;
            border: 2px solid #2859bd;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 6px solid;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .listening-border {
            border-left-color: #2859bd;
        }

        .structure-border {
            border-left-color: #4a7be0;
        }

        .reading-border {
            border-left-color: #7aa3f0;
        }

        .exam-badge {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            border: 2px solid #1a3c8a;
        }

        .certificate-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: #ffffff;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            margin-top: 2rem;
            border: 2px solid #1a3c8a;
        }

        .navbar {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%) !important;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 1.25rem;
            text-decoration: none;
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

        .btn-primary {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            border: 2px solid #2859bd;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #4a7be0, #7aa3f0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .btn-light {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-light:hover {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            border-radius: 12px;
            color: #2859bd;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: #2859bd;
        }

        .fas {
            color: #2859bd;
        }

        .badge {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-weight: 600;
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
                        <a class="nav-link" href="index.php">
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

    <div class="container">
        <div class="result-container">
            <div class="text-center mb-4">
                <span class="exam-badge">
                    <i class="fas fa-certificate me-2"></i>Simulation Result • Predictive Score
                </span>

                <h1 class="mt-3">Practice Assessment Results</h1>
            </div>

            <!-- Full Exam Result -->
            <div class="text-center">
                <div class="score-circle">
                    <?php echo $total_score; ?>
                </div>

                <h2>Practice Score: <?php echo $total_score; ?></h2>
                <h4>
                    <span class="badge fs-6">
                        <?php echo $level[0]; ?> Level
                    </span>
                </h4>
                <p class="text-muted"><?php echo $level[2]; ?></p>
            </div>

            <!-- Section Breakdown -->
            <div class="row mt-5">
                <div class="col-md-4">
                    <div class="section-score listening-border">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5><i class="fas fa-headphones me-2"></i>Listening</h5>
                                <p class="mb-0">Practice Score: <strong><?php echo $listening_score; ?></strong></p>
                                <small class="text-muted">Correct: <?php echo $listening_correct; ?>/50</small>
                            </div>
                            <div class="text-end">
                                <div
                                    style="width: 60px; height: 60px; border-radius: 50%; background: #e9ecef; position: relative; display: flex; align-items: center; justify-content: center;">
                                    <span style="font-size: 0.8rem; font-weight: bold; color: #2859bd;">
                                        <?php echo round(($listening_correct / 50) * 100); ?>%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="section-score structure-border">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5><i class="fas fa-spell-check me-2"></i>Structure</h5>
                                <p class="mb-0">Practice Score: <strong><?php echo $structure_score; ?></strong></p>
                                <small class="text-muted">Correct: <?php echo $structure_correct; ?>/40</small>
                            </div>
                            <div class="text-end">
                                <div
                                    style="width: 60px; height: 60px; border-radius: 50%; background: #e9ecef; position: relative; display: flex; align-items: center; justify-content: center;">
                                    <span style="font-size: 0.8rem; font-weight: bold; color: #2859bd;">
                                        <?php echo round(($structure_correct / 40) * 100); ?>%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="section-score reading-border">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5><i class="fas fa-book-open me-2"></i>Reading</h5>
                                <p class="mb-0">Practice Score: <strong><?php echo $reading_score; ?></strong></p>
                                <small class="text-muted">Correct: <?php echo $reading_correct; ?>/50</small>
                            </div>
                            <div class="text-end">
                                <div
                                    style="width: 60px; height: 60px; border-radius: 50%; background: #e9ecef; position: relative; display: flex; align-items: center; justify-content: center;">
                                    <span style="font-size: 0.8rem; font-weight: bold; color: #2859bd;">
                                        <?php echo round(($reading_correct / 50) * 100); ?>%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Certificate Section -->
            <div class="certificate-section">
                <h3><i class="fas fa-certificate me-2"></i>Practice Completion Certificate</h3>
                <p>This acknowledges that <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong> has
                    completed a TOEFL ITP-style practice session</p>
                <p><strong>Total Score: <?php echo $total_score; ?> (scaled 310–677)</strong></p>
                <p><strong>Proficiency Level: <?php echo $level[0]; ?></strong></p>
                <p><small>Test Session: <?php echo $test_session; ?> | Date: <?php echo date('F j, Y'); ?></small></p>

                <div class="mt-3">
                    <a href="export_pdf.php?session=<?php echo $test_session; ?>" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-download me-2"></i>Download Practice Certificate (Non-official)
                    </a>
                </div>
            </div>

            <!-- Score Interpretation -->
            <div class="alert alert-info mt-4">
                <h5><i class="fas fa-info-circle me-2"></i>Score Interpretation</h5>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li><strong>600-677:</strong> Advanced proficiency</li>
                            <li><strong>550-599:</strong> Upper-intermediate proficiency</li>
                            <li><strong>500-549:</strong> Intermediate proficiency</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li><strong>450-499:</strong> Basic proficiency</li>
                            <li><strong>310-449:</strong> Elementary proficiency</li>
                        </ul>
                    </div>
                </div>
                <p class="mb-0"><strong>Formula:</strong> Total Score = (Listening + Structure + Reading) × 10 ÷ 3</p>
            </div>

            <!-- Action Buttons -->
            <div class="text-center mt-4">
                <a href="index.php" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-home me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="mt-3 mb-5 text-center">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
