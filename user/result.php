<?php
// Configure session BEFORE starting it  
ini_set('session.gc_maxlifetime', 14400); // 4 hours
ini_set('session.cookie_lifetime', 14400);
session_set_cookie_params(14400);

session_start();

// Refresh session activity to prevent timeout
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 600)) {
    session_regenerate_id(true);
}
$_SESSION['LAST_ACTIVITY'] = time();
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

// Get test parameters
$test_type = $_GET['type'] ?? 'exam';
$trial_section = $_GET['section'] ?? null;

// Check if we have a test session from URL or session
$test_session = $_GET['session'] ?? $_SESSION['test_session'] ?? null;

// Initialize scores
$listening_correct = 0;
$structure_correct = 0;
$reading_correct = 0;
$listening_score = 31;
$structure_score = 31;
$reading_score = 31;
$total_score = 310;

// Function to get existing test results from database
function getExistingTestResults($test_session)
{
    global $conn;

    try {
        $stmt = $conn->prepare("SELECT * FROM test_results WHERE test_session = ?");
        $stmt->bind_param("s", $test_session);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } catch (Exception $e) {
        error_log("Error getting existing test results: " . $e->getMessage());
        return null;
    }
}

if ($test_session) {
    // First, check if we have existing results in the database
    $existing_results = getExistingTestResults($test_session);

    if ($existing_results && $test_type == 'exam') {
        // Use existing results from database
        $listening_correct = $existing_results['listening_correct'];
        $structure_correct = $existing_results['structure_correct'];
        $reading_correct = $existing_results['reading_correct'];
        $listening_score = $existing_results['listening_score'];
        $structure_score = $existing_results['structure_score'];
        $reading_score = $existing_results['reading_score'];
        $total_score = $existing_results['total_score'];
    } else {
        // Calculate real scores based on user answers
        if ($test_type == 'trial' && $trial_section) {
            // For trial, only calculate the specific section
            if ($trial_section == 'listening') {
                $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
                $listening_score = calculateListeningScore($listening_correct);
            } elseif ($trial_section == 'structure') {
                $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
                $structure_score = calculateStructureScore($structure_correct);
            } elseif ($trial_section == 'reading') {
                $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');
                $reading_score = calculateReadingScore($reading_correct);
            }
        } else {
            // For exam, calculate all sections
            $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
            $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
            $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');

            $listening_score = calculateListeningScore($listening_correct);
            $structure_score = calculateStructureScore($structure_correct);
            $reading_score = calculateReadingScore($reading_correct);

            // Calculate total score using the proper formula
            $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

            // Save results to database for exam (not for trial)
            if ($test_type == 'exam') {
                saveTestResults(
                    $_SESSION['user_id'],
                    $test_session,
                    $test_type,
                    $listening_correct,
                    $structure_correct,
                    $reading_correct,
                    $listening_score,
                    $structure_score,
                    $reading_score,
                    $total_score
                );
            }
        }

        // For trial, calculate total score if it's a full exam view
        if ($test_type == 'trial' && !$trial_section) {
            $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);
        }
    }
} else {
    // If no test session, create demo session and use demo data
    $test_session = 'DEMO_' . $_SESSION['user_id'] . '_' . time();
    $demo_data = getDemoTestData($_SESSION['user_id'], $test_session);

    $listening_correct = $demo_data['listening_correct'];
    $structure_correct = $demo_data['structure_correct'];
    $reading_correct = $demo_data['reading_correct'];
    $listening_score = $demo_data['listening_score'];
    $structure_score = $demo_data['structure_score'];
    $reading_score = $demo_data['reading_score'];
    $total_score = $demo_data['total_score'];
}

// Function to calculate correct answers for a section
function calculateSectionScore($user_id, $test_session, $section)
{
    global $conn;

    $table_map = [
        'listening' => 'soal_listening',
        'structure' => 'soal_structure',
        'reading' => 'soal_reading'
    ];

    $table = $table_map[$section];
    $correct_count = 0;

    try {
        // Get user answers for this section and test session
        $stmt = $conn->prepare("
            SELECT ju.jawaban, s.jawaban_benar 
            FROM jawaban_user ju
            JOIN $table s ON ju.id_soal = s.id_soal
            WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?
        ");
        $stmt->bind_param("iss", $user_id, $test_session, $section);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            if (strtoupper(trim($row['jawaban'])) == strtoupper(trim($row['jawaban_benar']))) {
                $correct_count++;
            }
        }

        return $correct_count;

    } catch (Exception $e) {
        error_log("Error calculating section score for $section: " . $e->getMessage());
        return 0;
    }
}

// Function to save test results to database
function saveTestResults($user_id, $test_session, $test_type, $listening_correct, $structure_correct, $reading_correct, $listening_score, $structure_score, $reading_score, $total_score)
{
    global $conn;

    try {
        // Check if results already exist for this test session
        $check_stmt = $conn->prepare("SELECT id FROM test_results WHERE test_session = ?");
        $check_stmt->bind_param("s", $test_session);
        $check_stmt->execute();
        $existing = $check_stmt->get_result()->fetch_assoc();

        if ($existing) {
            // Update existing record
            $stmt = $conn->prepare("
                UPDATE test_results SET 
                listening_correct = ?, structure_correct = ?, reading_correct = ?,
                listening_score = ?, structure_score = ?, reading_score = ?, total_score = ?,
                completed_at = NOW()
                WHERE test_session = ?
            ");
            $stmt->bind_param(
                "iiiiiiss",
                $listening_correct,
                $structure_correct,
                $reading_correct,
                $listening_score,
                $structure_score,
                $reading_score,
                $total_score,
                $test_session
            );
        } else {
            // Insert new record
            $stmt = $conn->prepare("
                INSERT INTO test_results (id_user, test_session, test_type, listening_correct, structure_correct, reading_correct, 
                                        listening_score, structure_score, reading_score, total_score, completed_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param(
                "issiiiiiis",
                $user_id,
                $test_session,
                $test_type,
                $listening_correct,
                $structure_correct,
                $reading_correct,
                $listening_score,
                $structure_score,
                $reading_score,
                $total_score
            );
        }

        return $stmt->execute();

    } catch (Exception $e) {
        error_log("Error saving test results: " . $e->getMessage());
        return false;
    }
}

$level = getScoreLevel($total_score);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Test Results</title>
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
            box-shadow: 0 4px 15px rgba(128, 0, 32, 0.1);
            transition: all 0.3s ease;
        }

        .section-score:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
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

        .trial-badge {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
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

        .nav-link i {
            color: inherit;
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

        .btn-success {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            border: 2px solid #2859bd;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #4a7be0, #7aa3f0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .btn-info {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }

        .btn-info:hover {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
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

        /* Responsive */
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

        @media (max-width: 768px) {
            .result-container {
                padding: 2rem;
                margin: 1rem;
            }

            .score-circle {
                width: 150px;
                height: 150px;
                font-size: 2.5rem;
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
                <span class="<?php echo $test_type == 'trial' ? 'trial-badge' : 'exam-badge'; ?>">
                    <i class="fas fa-<?php echo $test_type == 'trial' ? 'flask' : 'certificate'; ?> me-2"></i>
                    <?php echo $test_type == 'trial' ? 'Trial Result' : 'Official Exam Result'; ?>
                </span>

                <?php if ($test_type == 'trial' && $trial_section): ?>
                    <h1 class="mt-3">
                        <?php
                        $section_names = [
                            'listening' => 'Listening Comprehension',
                            'structure' => 'Structure & Written Expression',
                            'reading' => 'Reading Comprehension'
                        ];
                        echo $section_names[$trial_section] ?? 'Section';
                        ?> Trial
                    </h1>
                <?php else: ?>
                    <h1 class="mt-3">TOEFL ITP Test Results</h1>
                <?php endif; ?>
            </div>

            <?php if ($test_type == 'trial' && $trial_section): ?>
                <!-- Trial Section Result -->
                <div class="text-center">
                    <?php
                    $section_score = 0;
                    $section_correct = 0;
                    $section_total = 0;

                    if ($trial_section == 'listening') {
                        $section_score = $listening_score;
                        $section_correct = $listening_correct;
                        $section_total = 48;
                    } elseif ($trial_section == 'structure') {
                        $section_score = $structure_score;
                        $section_correct = $structure_correct;
                        $section_total = 40;
                    } elseif ($trial_section == 'reading') {
                        $section_score = $reading_score;
                        $section_correct = $reading_correct;
                        $section_total = 50;
                    }
                    ?>

                    <div class="score-circle">
                        <?php echo $section_score; ?>
                    </div>

                    <h3>Section Score: <?php echo $section_score; ?> / 68</h3>
                    <p class="lead">Correct Answers: <?php echo $section_correct; ?> / <?php echo $section_total; ?></p>
                    <p class="text-muted">Accuracy:
                        <?php echo $section_total > 0 ? round(($section_correct / $section_total) * 100, 1) : 0; ?>%
                    </p>
                </div>

                <div class="alert alert-info mt-4">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Trial Mode:</strong> This is a practice session. Your score is not recorded as an official
                    attempt.
                    To get a certificate and official score, take the complete exam.
                </div>

            <?php else: ?>
                <!-- Full Exam Result -->
                <div class="text-center">
                    <div class="score-circle">
                        <?php echo $total_score; ?>
                    </div>

                    <h2>Total Score: <?php echo $total_score; ?></h2>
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
                                    <p class="mb-0">Score: <strong><?php echo $listening_score; ?></strong></p>
                                    <small class="text-muted">Correct: <?php echo $listening_correct; ?>/48</small>
                                </div>
                                <div class="text-end">
                                    <div
                                        style="width: 60px; height: 60px; border-radius: 50%; background: #e9ecef; position: relative; display: flex; align-items: center; justify-content: center;">
                                        <span style="font-size: 0.8rem; font-weight: bold; color: #2859bd;">
                                            <?php echo round(($listening_correct / 48) * 100); ?>%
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
                                    <p class="mb-0">Score: <strong><?php echo $structure_score; ?></strong></p>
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
                                    <p class="mb-0">Score: <strong><?php echo $reading_score; ?></strong></p>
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

                <!-- Detailed Analysis Section -->
                <?php
                // Helper to calculate granular scores
                function getPartAccuracy($userId, $session, $table, $partCol, $partVal)
                {
                    global $conn;
                    $stmt = $conn->prepare("
                        SELECT COUNT(*) as total,
                        SUM(CASE WHEN UPPER(TRIM(ju.jawaban)) = UPPER(TRIM(s.jawaban_benar)) THEN 1 ELSE 0 END) as correct
                        FROM jawaban_user ju
                        JOIN $table s ON ju.id_soal = s.id_soal
                        WHERE ju.id_user = ? AND ju.test_session = ? AND s.$partCol = ?
                    ");
                    $stmt->bind_param("iss", $userId, $session, $partVal);
                    $stmt->execute();
                    $res = $stmt->get_result()->fetch_assoc();
                    return $res['total'] > 0 ? ['score' => round(($res['correct'] / $res['total']) * 100), 'correct' => $res['correct'], 'total' => $res['total']] : ['score' => 0, 'correct' => 0, 'total' => 0];
                }

                // Helper for Listening parts which are linked via audio table
                function getListeningPartAccuracy($userId, $session, $partType)
                {
                    global $conn;
                    $stmt = $conn->prepare("
                        SELECT COUNT(*) as total,
                        SUM(CASE WHEN UPPER(TRIM(ju.jawaban)) = UPPER(TRIM(sl.jawaban_benar)) THEN 1 ELSE 0 END) as correct
                        FROM jawaban_user ju
                        JOIN soal_listening sl ON ju.id_soal = sl.id_soal
                        JOIN audio_listening al ON sl.id_audio = al.id_audio
                        WHERE ju.id_user = ? AND ju.test_session = ? AND al.tipe_part = ?
                    ");
                    $stmt->bind_param("iss", $userId, $session, $partType);
                    $stmt->execute();
                    $res = $stmt->get_result()->fetch_assoc();
                    return $res['total'] > 0 ? ['score' => round(($res['correct'] / $res['total']) * 100), 'correct' => $res['correct'], 'total' => $res['total']] : ['score' => 0, 'correct' => 0, 'total' => 0];
                }

                $list_a = getListeningPartAccuracy($_SESSION['user_id'], $test_session, 'A');
                $list_b = getListeningPartAccuracy($_SESSION['user_id'], $test_session, 'B');
                $list_c = getListeningPartAccuracy($_SESSION['user_id'], $test_session, 'C');

                $struct_a = getPartAccuracy($_SESSION['user_id'], $test_session, 'soal_structure', 'part', 'A');
                $struct_b = getPartAccuracy($_SESSION['user_id'], $test_session, 'soal_structure', 'part', 'B');
                ?>

                <div class="row mt-4">
                    <div class="col-12">
                        <h4 class="mb-3 text-center"><i class="fas fa-microscope me-2"></i>Detailed Weakness Analysis</h4>
                    </div>

                    <!-- Listening Breakdown -->
                    <div class="col-md-6 mb-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-header bg-light border-0">
                                <h6 class="mb-0"><i class="fas fa-headphones me-2"></i>Listening Comprehension</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Part A: Short Dialogues</small>
                                        <small
                                            class="fw-bold"><?php echo $list_a['correct']; ?>/<?php echo $list_a['total']; ?>
                                            (<?php echo $list_a['score']; ?>%)</small>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $list_a['score'] < 50 ? 'bg-danger' : ($list_a['score'] < 75 ? 'bg-warning' : 'bg-success'); ?>"
                                            role="progressbar" style="width: <?php echo $list_a['score']; ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Part B: Long Conversations</small>
                                        <small
                                            class="fw-bold"><?php echo $list_b['correct']; ?>/<?php echo $list_b['total']; ?>
                                            (<?php echo $list_b['score']; ?>%)</small>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $list_b['score'] < 50 ? 'bg-danger' : ($list_b['score'] < 75 ? 'bg-warning' : 'bg-success'); ?>"
                                            role="progressbar" style="width: <?php echo $list_b['score']; ?>%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Part C: Talks & Lectures</small>
                                        <small
                                            class="fw-bold"><?php echo $list_c['correct']; ?>/<?php echo $list_c['total']; ?>
                                            (<?php echo $list_c['score']; ?>%)</small>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $list_c['score'] < 50 ? 'bg-danger' : ($list_c['score'] < 75 ? 'bg-warning' : 'bg-success'); ?>"
                                            role="progressbar" style="width: <?php echo $list_c['score']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Structure Breakdown -->
                    <div class="col-md-6 mb-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-header bg-light border-0">
                                <h6 class="mb-0"><i class="fas fa-spell-check me-2"></i>Structure & Written Expression</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Part A: Sentence Completion</small>
                                        <small
                                            class="fw-bold"><?php echo $struct_a['correct']; ?>/<?php echo $struct_a['total']; ?>
                                            (<?php echo $struct_a['score']; ?>%)</small>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $struct_a['score'] < 50 ? 'bg-danger' : ($struct_a['score'] < 75 ? 'bg-warning' : 'bg-success'); ?>"
                                            role="progressbar" style="width: <?php echo $struct_a['score']; ?>%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Part B: Error Recognition</small>
                                        <small
                                            class="fw-bold"><?php echo $struct_b['correct']; ?>/<?php echo $struct_b['total']; ?>
                                            (<?php echo $struct_b['score']; ?>%)</small>
                                    </div>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar <?php echo $struct_b['score'] < 50 ? 'bg-danger' : ($struct_b['score'] < 75 ? 'bg-warning' : 'bg-success'); ?>"
                                            role="progressbar" style="width: <?php echo $struct_b['score']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Certificate Section -->
                <div class="certificate-section">
                    <h3><i class="fas fa-certificate me-2"></i>Official TOEFL ITP Certificate</h3>
                    <p>This certifies that <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong> has
                        completed the TOEFL Institutional Testing Program</p>
                    <p><strong>Total Score: <?php echo $total_score; ?> / 677</strong></p>
                    <p><strong>Proficiency Level: <?php echo $level[0]; ?></strong></p>
                    <p><small>Test Session: <?php echo $test_session; ?> | Date: <?php echo date('F j, Y'); ?></small></p>

                    <div class="mt-3">
                        <a href="export_pdf.php?session=<?php echo $test_session; ?>" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-print me-2"></i>Print / Save Certificate
                        </a>
                        <button type="button" class="btn btn-warning btn-lg text-white" data-bs-toggle="modal"
                            data-bs-target="#syllabusModal">
                            <i class="fas fa-magic me-2"></i>Generate Study Plan
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Syllabus Modal -->
            <div class="modal fade" id="syllabusModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="fas fa-magic me-2"></i>Personalize Your Study Plan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="meetingHours" class="form-label">Total Meeting Hours</label>
                                <input type="number" class="form-control" id="meetingHours" value="20" min="5"
                                    max="100">
                                <div class="form-text">How many hours total do you want to dedicate to this study plan?
                                </div>
                            </div>
                            <div class="alert alert-info small">
                                <i class="fas fa-info-circle me-1"></i> The AI will analyze your weak points (e.g.,
                                Structure Part B vs Part A) and create a schedule fitting this duration.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" id="btnConfirmGenerate"
                                onclick="generateSyllabus('<?php echo $existing_results['id'] ?? 0; ?>')">Generate
                                Plan</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Score Interpretation -->
            <div class="alert alert-info mt-4">
                <h5><i class="fas fa-info-circle me-2"></i>Score Interpretation</h5>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li><strong>600-677:</strong> Excellent (University level)</li>
                            <li><strong>550-599:</strong> Good (Advanced proficiency)</li>
                            <li><strong>500-549:</strong> Fair (Intermediate proficiency)</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li><strong>450-499:</strong> Limited (Basic proficiency)</li>
                            <li><strong>310-449:</strong> Weak (Elementary proficiency)</li>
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

                <?php if ($test_type == 'trial'): ?>
                    <a href="test.php?section=listening&start=1&type=exam" class="btn btn-success btn-lg">
                        <i class="fas fa-certificate me-2"></i>Take Official Exam
                    </a>
                <?php else: ?>
                    <a href="test.php?section=listening&start=1&type=trial" class="btn btn-info btn-lg">
                        <i class="fas fa-flask me-2"></i>Practice More (Trial)
                    </a>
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

        function generateSyllabus(testId) {
            if (!testId || testId == 0) {
                alert('Test ID not found. Please take the test first.');
                return;
            }

            const meetingHours = document.getElementById('meetingHours').value;
            const btn = document.getElementById('btnConfirmGenerate');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
            btn.disabled = true;

            fetch('ajax_generate_syllabus.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'test_id=' + testId + '&meeting_hours=' + meetingHours
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = 'syllabus.php?id=' + data.syllabus_id;
                    } else {
                        alert('Error: ' + data.error);
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while generating the syllabus.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }
    </script>
</body>

</html>