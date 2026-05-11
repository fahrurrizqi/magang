<?php
// Configure session BEFORE starting it
ini_set('session.gc_maxlifetime', 14400); // 4 hours
ini_set('session.cookie_lifetime', 14400);
session_set_cookie_params(14400);

session_start();

// Refresh session activity
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    session_regenerate_id(true);
}
$_SESSION['LAST_ACTIVITY'] = time();

require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php'; // Must load BEFORE demo_data for correct scoring
require_once '../includes/demo_data.php';
require_once '../includes/AnalysisHelper.php';

// Auth Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Test Params
$test_type = $_GET['type'] ?? 'exam';
$trial_section = $_GET['section'] ?? null;
$test_session = $_GET['session'] ?? $_SESSION['test_session'] ?? null;

// Initialize scores
// Initialize scores
$listening_correct = 0;
$structure_correct = 0;
$reading_correct = 0;
$listening_score = null;
$structure_score = null;
$reading_score = null;
$total_score = null;

// Logic to fetch/calculate scores (Keep existing logic)
function getExistingTestResults($test_session)
{
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT * FROM test_results WHERE test_session = ?");
        $stmt->bind_param("s", $test_session);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

if ($test_session) {
    $existing_results = getExistingTestResults($test_session);

    if ($existing_results) {
        // Load from DB for both Exam and Trial if available
        $listening_correct = $existing_results['listening_correct'];
        $structure_correct = $existing_results['structure_correct'];
        $reading_correct = $existing_results['reading_correct'];
        $listening_score = $existing_results['listening_score'];
        $structure_score = $existing_results['structure_score'];
        $reading_score = $existing_results['reading_score'];
        $total_score = $existing_results['total_score'];
    } else {
        // Calculate on the fly for Trial or if data missing
        if ($test_type == 'trial' && $trial_section) {
            // Only calculate the specific section
            if ($trial_section == 'listening') {
                $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
                $listening_score = calculateListeningScore($listening_correct);
                $total_score = $listening_score * 10; // Approximate for display
            } elseif ($trial_section == 'structure') {
                $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
                $structure_score = calculateStructureScore($structure_correct);
                $total_score = $structure_score * 10;
            } elseif ($trial_section == 'reading') {
                $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');
                $reading_score = calculateReadingScore($reading_correct);
                $total_score = $reading_score * 10;
            }
            
            // Save trial results to DB
            $session_row = getTestSessionRow($test_session, $_SESSION['user_id']);
            $start_time = (!empty($session_row['test_started_at'])) ? strtotime($session_row['test_started_at']) : ($_SESSION['test_start_time'] ?? time());
            $duration_seconds = time() - $start_time;
            saveTestResults(
                $_SESSION['user_id'], $test_session, 'trial',
                $listening_correct ?? 0, $structure_correct ?? 0, $reading_correct ?? 0,
                $listening_score ?? 0, $structure_score ?? 0, $reading_score ?? 0,
                $total_score ?? 0, $duration_seconds
            );
        } else {
            // Full exam or generic trial
            $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
            $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
            $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');

            $listening_score = calculateListeningScore($listening_correct);
            $structure_score = calculateStructureScore($structure_correct);
            $reading_score = calculateReadingScore($reading_correct);
            $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

            if (($test_type == 'exam' || $test_type == 'trial') && $test_session) {
                // Calculate duration
                $session_row = getTestSessionRow($test_session, $_SESSION['user_id']);
                if ($session_row && !empty($session_row['test_started_at'])) {
                    $start_time = strtotime($session_row['test_started_at']);
                } else {
                    $start_time = $_SESSION['test_start_time'] ?? time();
                }
                $duration_seconds = time() - $start_time;

                // Ensure no null values for DB
                $lc = $listening_correct ?? 0;
                $sc = $structure_correct ?? 0;
                $rc = $reading_correct ?? 0;
                $ls = $listening_score ?? 0;
                $ss = $structure_score ?? 0;
                $rs = $reading_score ?? 0;
                $tot = $total_score ?? 0;

                saveTestResults($_SESSION['user_id'], $test_session, $test_type, $lc, $sc, $rc, $ls, $ss, $rs, $tot, $duration_seconds);
            }
        }
    }

    // Demo Mode fallback ONLY if no results found/calculated
    // ...


    // Demo Mode fallback ONLY if specifically in DEMO mode
    if ($total_score === null && $listening_score === null && (isset($_SESSION['is_demo']) && $_SESSION['is_demo'] === true)) {
        $demo_data = getDemoTestData($_SESSION['user_id'], 'DEMO');
        $listening_score = $demo_data['listening_score'];
        $structure_score = $demo_data['structure_score'];
        $reading_score = $demo_data['reading_score'];
        $total_score = $demo_data['total_score'];

        $listening_correct = round($listening_score / 10 * 0.7);
        $structure_correct = round($structure_score / 10 * 0.7);
        $reading_correct = round($reading_score / 10 * 0.7);
    } elseif ($total_score === null) {
        // If no results found and NOT demo -> assume verified zero
        $listening_correct = 0;
        $structure_correct = 0;
        $reading_correct = 0;
        $listening_score = 24; // Min score
        $structure_score = 20; // Min score
        $reading_score = 21;   // Min score
        $total_score = 217;    // Min total
    }
}

if ($test_session) {
    markTestSessionCompleted($test_session, $_SESSION['user_id']);
    // Record wrong answers for spaced repetition
    try {
        recordWrongAnswers($_SESSION['user_id'], $test_session);
    } catch (Exception $e) {
        error_log('Spaced repetition record failed: ' . $e->getMessage());
    }
    // Hapus session aktif di browser agar test.php tidak nyangkut
    if (isset($_SESSION['test_session']) && $_SESSION['test_session'] === $test_session) {
        unset($_SESSION['test_session']);
        unset($_SESSION['test_start_time']);
        unset($_SESSION['test_type']);
        unset($_SESSION['current_section']);
        unset($_SESSION['section_start_time']);
    }
}

// Helper functions (Keeping essential ones inline or reference existing)
function calculateSectionScore($user_id, $test_session, $section)
{
    global $conn;
    $table_map = ['listening' => 'soal_listening', 'structure' => 'soal_structure', 'reading' => 'soal_reading'];
    $table = $table_map[$section];
    $correct = 0;

    $stmt = $conn->prepare("SELECT ju.jawaban, s.jawaban_benar FROM jawaban_user ju JOIN $table s ON ju.id_soal = s.id_soal WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?");
    $stmt->bind_param("iss", $user_id, $test_session, $section);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (strtoupper(trim($row['jawaban'])) == strtoupper(trim($row['jawaban_benar'])))
            $correct++;
    }
    return $correct;
}

function saveTestResults($uid, $session, $type, $lc, $sc, $rc, $ls, $ss, $rs, $total, $duration = 0)
{
    global $conn;
    // (Simplifying for brevity - assume exist check done)
    $stmt = $conn->prepare("INSERT INTO test_results (id_user, test_session, test_type, listening_correct, structure_correct, reading_correct, listening_score, structure_score, reading_score, total_score, duration_seconds, completed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE listening_score=?, structure_score=?, reading_score=?, total_score=?, duration_seconds=?, completed_at=NOW()");
    $stmt->bind_param("issiiiiiiiiiiiii", $uid, $session, $type, $lc, $sc, $rc, $ls, $ss, $rs, $total, $duration, $ls, $ss, $rs, $total, $duration);
    $stmt->execute();
}

$level = getScoreLevel($total_score);

// Run Analysis
$analysis = ['weaknesses' => [], 'recommendations' => []];
try {
    $analysis = getWeaknessAnalysis($_SESSION['user_id'], $test_session, $total_score);
} catch (Exception $e) {
    // Silently fail analysis if schema is missing or other errors
    error_log("Analysis failed: " . $e->getMessage());
}

$retake_url = '#';
if ($test_type == 'trial') {
    $sec = $trial_section ?? 'listening';
    $retake_url = "test.php?section=$sec&start=1&type=trial";
} else {
    // Fetch package_id if exists for retake
    $pkg_id = null;
    if ($test_session) {
        $pkg_stmt = $conn->prepare("SELECT package_id FROM test_sessions WHERE test_session = ? LIMIT 1");
        if ($pkg_stmt) {
            $pkg_stmt->bind_param("s", $test_session);
            $pkg_stmt->execute();
            $pkg_res = $pkg_stmt->get_result()->fetch_assoc();
            if ($pkg_res) {
                $pkg_id = $pkg_res['package_id'];
            }
        }
    }
    if ($pkg_id) {
        $retake_url = "test.php?section=listening&start=1&type=exam&package=" . urlencode($pkg_id);
    } else {
        $retake_url = "packages.php"; // No package = redirect to choose one
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Results - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getHreflangTags(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        /* Specific Result Page Overrides */
        body {
            background-color: var(--background);
            padding-bottom: 3rem;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .score-card-main {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            display: flex;
            margin-bottom: 3rem;
            border: 1px solid var(--border);
        }

        .score-left {
            background: linear-gradient(135deg, #1e40af, #2563eb);
            color: white;
            padding: 3rem;
            width: 40%;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .big-score {
            font-size: 5rem;
            font-weight: 800;
            line-height: 1;
            margin: 1rem 0;
            font-family: 'Inter', sans-serif;
            letter-spacing: -2px;
        }

        .score-right {
            padding: 3rem;
            width: 60%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .section-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border);
        }

        .section-row:last-child {
            border-bottom: none;
        }

        .section-name {
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-main);
        }

        .section-score {
            font-weight: 700;
            color: var(--primary);
            font-size: 1.25rem;
        }

        .result-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* Analysis Grid */
        .analysis-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .analysis-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--border);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            height: 100%;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-main);
        }

        .weakness-item {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            border-radius: 0 8px 8px 0;
            margin-bottom: 1rem;
        }

        .weakness-header {
            color: #b91c1c;
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 0.95rem;
        }

        .study-tip {
            font-size: 0.9rem;
            color: #4b5563;
        }

        .btn-action {
            display: block;
            width: 100%;
            padding: 1rem;
            background: #f8fafc;
            border: 2px solid var(--border);
            border-radius: 12px;
            text-align: center;
            font-weight: 600;
            margin-top: 1.5rem;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-main);
            transition: all 0.2s;
        }

        .btn-action:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: white;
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
                <li><a href="my_packages.php"><i class="fas fa-layer-group" style="margin-right:4px"></i> My Packages</a></li>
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

    <div class="container">

        <div class="header" style="margin-top: 40px;">
            <h1 class="h2 mb-2">
                <?php echo $test_type == 'trial' ? 'Practice Test Results' : 'Simulation Results'; ?>
            </h1>
            <p class="text-muted">
                Session ID: #<?php echo substr($test_session, -6); ?> • <?php echo date('F j, Y'); ?>
            </p>
        </div>

        <div class="score-card-main">
            <div class="score-left">
                <div
                    style="font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem; opacity: 0.9;">
                    <?php echo ($test_type == 'trial' && $trial_section) ? ucfirst($trial_section) . ' Score' : 'Total Score'; ?>
                </div>
                <div class="big-score"><?php echo $total_score; ?></div>
                <div class="result-badge">
                    <?php echo $level[0]; ?> Level • Predictive Score
                </div>
            </div>
            <div class="score-right">
                <?php if (!empty($listening_score)): ?>
                    <div class="section-row">
                        <div class="section-name">
                            <i class="fas fa-headphones text-primary" style="width: 28px;"></i>
                            Listening Comprehension
                        </div>
                        <div class="section-score"><?php echo $listening_score; ?></div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($structure_score)): ?>
                    <div class="section-row">
                        <div class="section-name">
                            <i class="fas fa-pencil-alt text-warning" style="width: 28px; color: #f59e0b;"></i>
                            Structure & Written
                        </div>
                        <div class="section-score"><?php echo $structure_score; ?></div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($reading_score)): ?>
                    <div class="section-row">
                        <div class="section-name">
                            <i class="fas fa-book-open text-success" style="width: 28px; color: #10b981;"></i>
                            Reading Comprehension
                        </div>
                        <div class="section-score"><?php echo $reading_score; ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($test_type == 'trial' || $test_type == 'exam'): // Show analysis for both ?>
            <h2 class="h4 mb-4 font-weight-bold">Strength & Weakness Analysis</h2>

            <div class="analysis-grid">
                <!-- Weakness Card -->
                <div class="analysis-card">
                    <div class="card-title">
                        <i class="fas fa-chart-pie text-primary" style="font-size: 1.5rem;"></i>
                        Section Analysis
                    </div>

                    <?php
                    $sections_map = ['listening' => 'Listening', 'structure' => 'Structure', 'reading' => 'Reading'];
                    foreach ($sections_map as $sec_key => $sec_label):
                        $status_data = $analysis['section_status'][$sec_key] ?? ['percentage_correct' => 0, 'top_weakness' => null];
                        $pct = $status_data['percentage_correct'];
                        $top_weakness = $status_data['top_weakness'];

                        // fallback logic: if score low but no weakness details (missing tags), show generic advice
                        if ($pct < 50 && empty($top_weakness)) {
                            $top_weakness = "General Practice Needed";
                        }

                        $color_class = 'text-success';
                        $icon = 'fa-check-circle';
                        $bg_class = 'bg-success-subtle';

                        if ($pct < 40) {
                            $color_class = 'text-danger';
                            $icon = 'fa-exclamation-circle';
                            $bg_class = 'bg-danger-subtle';
                        } elseif ($pct < 60) {
                            $color_class = 'text-warning';
                            $icon = 'fa-minus-circle';
                            $bg_class = 'bg-warning-subtle';
                        }
                        ?>
                        <div class="mb-4 pb-3 border-bottom last-no-border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0 font-weight-bold <?php echo $color_class; ?>">
                                    <i class="fas <?php echo $icon; ?> me-2"></i> <?php echo $sec_label; ?>
                                </h6>
                                <span class="badge <?php echo $bg_class; ?> text-dark border"><?php echo $pct; ?>%</span>
                            </div>

                            <div class="ms-4">
                                <?php if ($top_weakness): ?>
                                    <div class="text-xs text-muted mb-1 text-uppercase font-weight-bold"
                                        style="letter-spacing: 0.5px; font-size: 0.75rem;">Focus Area</div>
                                    <div class="font-weight-bold text-dark">
                                        <?php echo $top_weakness; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted small">No significant weakness detected. Keep it up!</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>

                <!-- Recommendations Card -->
                <div class="analysis-card">
                    <div class="card-title">
                        <i class="fas fa-lightbulb text-warning" style="font-size: 1.5rem; color: #f59e0b;"></i>
                        What to Study Next
                    </div>

                    <?php if (empty($analysis['recommendations'])): ?>
                        <p class="text-muted">Continue practicing to maintain your high score!</p>
                    <?php else: ?>
                        <ul style="padding-left: 1.25rem; color: var(--text-main); line-height: 1.7;">
                            <?php foreach ($analysis['recommendations'] as $rec): ?>
                                <li class="mb-3">
                                    <strong><?php echo explode(':', $rec['type'])[0]; ?>:</strong>
                                    <?php echo $rec['tip']; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div style="display:flex; flex-direction:column; gap:0.75rem; margin-top:1.5rem;">
                        <!-- Review & Practice Buttons -->
                        <?php if ($test_session): ?>
                        <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=listening" 
                           class="btn-action text-center font-weight-bold" 
                           style="padding:1rem; border-radius:12px; text-decoration:none; background:#eff6ff; color:#1e40af; border:2px solid #bfdbfe;">
                            <i class="fas fa-search me-2"></i> Review Answers
                        </a>
                        <a href="practice.php" 
                           class="btn-action text-center font-weight-bold" 
                           style="padding:1rem; border-radius:12px; text-decoration:none; background:#f0fdf4; color:#166534; border:2px solid #86efac;">
                            <i class="fas fa-brain me-2"></i> Practice Weak Areas
                        </a>
                        <?php endif; ?>
                        <div class="d-flex gap-3">
                            <a href="index.php" class="btn-action flex-grow-1 text-center font-weight-bold" style="background: #f1f5f9; color: #475569; padding: 1rem; border-radius: 12px; text-decoration: none;">
                                <i class="fas fa-arrow-left me-2"></i> Dashboard
                            </a>
                            <a href="<?php echo htmlspecialchars($retake_url); ?>" class="btn-action flex-grow-1 text-center font-weight-bold" style="padding: 1rem; border-radius: 12px; text-decoration: none; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);">
                                <i class="fas fa-redo-alt me-2"></i> Retake Test
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>


    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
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
