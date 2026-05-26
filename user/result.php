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

// Only mark the session completed and clear the browser session if the test
// has legitimately finished. This prevents accidental completion when a user
// lands on result.php before all sections are done (e.g. due to a timer bug).
$can_complete = false;
if ($test_session) {
    $session_row = getTestSessionRow($test_session, $_SESSION['user_id']);
    if ($session_row && $session_row['status'] === 'active') {
        if ($test_type === 'exam') {
            $can_complete = checkSectionCompleted($test_session, 'reading');
        } elseif ($test_type === 'trial' && $trial_section) {
            $can_complete = checkSectionCompleted($test_session, $trial_section);
        }
    } elseif ($session_row && $session_row['status'] === 'completed') {
        $can_complete = true; // already completed, safe to clean up session
    }
}

if ($can_complete) {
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
        /* ===== RESULT PAGE — Professional Design ===== */
        body { padding-bottom: 0; }
        .r-container { max-width: 960px; margin: 0 auto; padding: 0 1.5rem; }

        /* --- Header --- */
        .r-header { text-align: center; padding: 5rem 0 2.5rem; }
        .r-header h1 { font-size: 1.75rem; font-weight: 800; color: var(--tg-text); margin: 0 0 0.5rem; }
        .r-session-tag { display: inline-flex; align-items: center; gap: 0.5rem; background: var(--tg-surface); border: 1px solid var(--tg-border); border-radius: var(--tg-radius-pill); padding: 0.35rem 1rem; font-size: 0.8rem; color: var(--tg-text-muted); font-weight: 500; }
        .r-session-tag i { font-size: 0.7rem; }

        /* --- Score Hero Card --- */
        .r-score-hero { background: var(--tg-surface); border: 1px solid var(--tg-border); border-radius: 20px; overflow: hidden; display: flex; margin-bottom: 2rem; box-shadow: 0 4px 24px rgba(30,64,175,0.06); }
        .r-score-left { background: linear-gradient(160deg, #0f2557 0%, #1e40af 50%, #3b82f6 100%); color: #fff; padding: 2.5rem 2rem; width: 38%; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; position: relative; overflow: hidden; }
        .r-score-left::before { content: ''; position: absolute; width: 200px; height: 200px; border-radius: 50%; background: rgba(255,255,255,0.04); top: -60px; right: -60px; }
        .r-score-left::after { content: ''; position: absolute; width: 120px; height: 120px; border-radius: 50%; background: rgba(255,255,255,0.03); bottom: -30px; left: -30px; }
        .r-score-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 2px; font-weight: 600; opacity: 0.85; margin-bottom: 0.75rem; }
        .r-big-score { font-size: 4.5rem; font-weight: 800; line-height: 1; letter-spacing: -3px; margin-bottom: 1rem; position: relative; z-index: 1; }
        .r-level-badge { background: rgba(255,255,255,0.15); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); padding: 0.4rem 1.15rem; border-radius: var(--tg-radius-pill); font-size: 0.78rem; font-weight: 600; letter-spacing: 0.3px; }

        .r-score-right { padding: 2rem 2.5rem; width: 62%; display: flex; flex-direction: column; justify-content: center; gap: 0; }
        .r-section-item { display: flex; align-items: center; justify-content: space-between; padding: 1.1rem 0; border-bottom: 1px solid #f1f5f9; }
        .r-section-item:last-child { border-bottom: none; }
        .r-section-meta { display: flex; align-items: center; gap: 0.85rem; }
        .r-sec-icon { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 0.95rem; flex-shrink: 0; }
        .r-sec-icon.listening { background: #dbeafe; color: #1e40af; }
        .r-sec-icon.structure { background: #fef3c7; color: #b45309; }
        .r-sec-icon.reading { background: #dcfce7; color: #16a34a; }
        .r-sec-name { font-weight: 600; font-size: 0.92rem; color: var(--tg-text); }
        .r-sec-score { font-size: 1.5rem; font-weight: 800; color: var(--tg-text); letter-spacing: -0.5px; }

        /* --- Analysis Section --- */
        .r-analysis-header { display: flex; align-items: center; gap: 0.65rem; margin-bottom: 1.5rem; margin-top: 0.5rem; }
        .r-analysis-header h2 { font-size: 1.2rem; font-weight: 700; margin: 0; color: var(--tg-text); }
        .r-analysis-header .r-h-icon { width: 32px; height: 32px; border-radius: 10px; background: var(--tg-blue); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; }

        .r-analysis-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 2rem; }
        .r-card { background: var(--tg-surface); border: 1px solid var(--tg-border); border-radius: var(--tg-radius); padding: 1.75rem; transition: box-shadow 0.25s; }
        .r-card:hover { box-shadow: var(--tg-shadow-md); }
        .r-card-title { font-size: 0.95rem; font-weight: 700; color: var(--tg-text); display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1.25rem; }
        .r-card-title i { font-size: 1.1rem; }

        /* Section analysis items */
        .r-sec-analysis { margin-bottom: 1.25rem; padding-bottom: 1.25rem; border-bottom: 1px solid #f1f5f9; }
        .r-sec-analysis:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        .r-sec-analysis-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem; }
        .r-sec-analysis-label { font-weight: 700; font-size: 0.88rem; display: flex; align-items: center; gap: 0.4rem; }
        .r-pct-badge { font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: var(--tg-radius-pill); }
        .r-pct-badge.danger { background: #fee2e2; color: #dc2626; }
        .r-pct-badge.warning { background: #fef3c7; color: #92400e; }
        .r-pct-badge.success { background: #dcfce7; color: #16a34a; }
        .r-progress-track { width: 100%; height: 6px; background: #f1f5f9; border-radius: 3px; overflow: hidden; margin-bottom: 0.5rem; }
        .r-progress-fill { height: 100%; border-radius: 3px; transition: width 1s ease; }
        .r-progress-fill.danger { background: linear-gradient(90deg, #ef4444, #f87171); }
        .r-progress-fill.warning { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .r-progress-fill.success { background: linear-gradient(90deg, #22c55e, #4ade80); }
        .r-focus-area { font-size: 0.78rem; color: var(--tg-text-muted); }
        .r-focus-area span { color: var(--tg-text); font-weight: 600; }

        /* Recommendations */
        .r-rec-list { list-style: none; padding: 0; margin: 0; }
        .r-rec-item { padding: 0.85rem 1rem; background: #f8fafc; border-radius: 12px; margin-bottom: 0.6rem; font-size: 0.85rem; line-height: 1.6; color: var(--tg-text); border-left: 3px solid var(--tg-blue); }
        .r-rec-item:last-child { margin-bottom: 0; }
        .r-rec-item strong { color: var(--tg-blue); }
        .r-no-rec { text-align: center; padding: 1.5rem; color: var(--tg-text-muted); font-size: 0.88rem; }
        .r-no-rec i { display: block; font-size: 1.5rem; margin-bottom: 0.5rem; color: #22c55e; }

        /* --- Action Buttons --- */
        .r-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 2rem; }
        .r-btn { display: flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.85rem 1rem; border-radius: 12px; font-size: 0.88rem; font-weight: 600; text-decoration: none; border: 1.5px solid var(--tg-border); background: var(--tg-surface); color: var(--tg-text); transition: all 0.2s; cursor: pointer; }
        .r-btn:hover { transform: translateY(-2px); box-shadow: var(--tg-shadow-md); }
        .r-btn i { font-size: 0.85rem; }
        .r-btn.primary { background: var(--tg-blue); color: #fff; border-color: var(--tg-blue); }
        .r-btn.primary:hover { background: var(--tg-blue-hover); box-shadow: 0 6px 20px rgba(30,64,175,0.25); }
        .r-btn.review { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
        .r-btn.review:hover { background: #dbeafe; border-color: #93c5fd; }
        .r-btn.cert { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
        .r-btn.cert:hover { background: #ffedd5; border-color: #fdba74; }
        .r-btn.practice { background: #f0fdf4; color: #166534; border-color: #86efac; }
        .r-btn.practice:hover { background: #dcfce7; border-color: #4ade80; }
        .r-btn.full-width { grid-column: 1 / -1; }

        /* --- Disclaimer --- */
        .r-disclaimer { text-align: center; padding: 1.5rem 0 2rem; font-size: 0.78rem; color: var(--tg-text-muted); line-height: 1.7; max-width: 700px; margin: 0 auto; }

        /* --- Responsive --- */
        @media (max-width: 768px) {
            .r-score-hero { flex-direction: column; }
            .r-score-left { width: 100%; padding: 2rem 1.5rem; }
            .r-big-score { font-size: 3.5rem; }
            .r-score-right { width: 100%; padding: 1.25rem 1.5rem; }
            .r-analysis-grid { grid-template-columns: 1fr; }
            .r-actions { grid-template-columns: 1fr; }
            .r-btn.full-width { grid-column: 1; }
            .r-header { padding: 4.5rem 0 1.5rem; }
            .r-header h1 { font-size: 1.35rem; }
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

    <div class="r-container">

        <!-- Header -->
        <div class="r-header">
            <h1><?php echo $test_type == 'trial' ? 'Practice Test Results' : 'Simulation Results'; ?></h1>
            <div class="r-session-tag">
                <i class="fas fa-fingerprint"></i>
                #<?php echo substr($test_session, -6); ?> <i class="fas fa-circle" style="font-size:3px;color:#cbd5e1"></i> <?php echo date('F j, Y'); ?>
            </div>
        </div>

        <!-- Score Hero -->
        <div class="r-score-hero">
            <div class="r-score-left">
                <div class="r-score-label">
                    <?php echo ($test_type == 'trial' && $trial_section) ? ucfirst($trial_section) . ' Score' : 'Total Score'; ?>
                </div>
                <div class="r-big-score"><?php echo $total_score; ?></div>
                <div class="r-level-badge"><?php echo $level[0]; ?> Level &bull; Predictive Score</div>
            </div>
            <div class="r-score-right">
                <?php if (!empty($listening_score)): ?>
                <div class="r-section-item">
                    <div class="r-section-meta">
                        <div class="r-sec-icon listening"><i class="fas fa-headphones"></i></div>
                        <div class="r-sec-name">Listening Comprehension</div>
                    </div>
                    <div class="r-sec-score"><?php echo $listening_score; ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($structure_score)): ?>
                <div class="r-section-item">
                    <div class="r-section-meta">
                        <div class="r-sec-icon structure"><i class="fas fa-pencil-alt"></i></div>
                        <div class="r-sec-name">Structure &amp; Written</div>
                    </div>
                    <div class="r-sec-score"><?php echo $structure_score; ?></div>
                </div>
                <?php endif; ?>
                <?php if (!empty($reading_score)): ?>
                <div class="r-section-item">
                    <div class="r-section-meta">
                        <div class="r-sec-icon reading"><i class="fas fa-book-open"></i></div>
                        <div class="r-sec-name">Reading Comprehension</div>
                    </div>
                    <div class="r-sec-score"><?php echo $reading_score; ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($test_type == 'trial' || $test_type == 'exam'): ?>

        <!-- Analysis Header -->
        <div class="r-analysis-header">
            <div class="r-h-icon"><i class="fas fa-chart-bar"></i></div>
            <h2>Strength &amp; Weakness Analysis</h2>
        </div>

        <div class="r-analysis-grid">
            <!-- Section Analysis Card -->
            <div class="r-card">
                <div class="r-card-title">
                    <i class="fas fa-chart-pie" style="color: var(--tg-blue)"></i> Section Analysis
                </div>
                <?php
                $sections_map = ['listening' => 'Listening', 'structure' => 'Structure', 'reading' => 'Reading'];
                $sec_icons = ['listening' => 'fa-headphones', 'structure' => 'fa-pencil-alt', 'reading' => 'fa-book-open'];
                foreach ($sections_map as $sec_key => $sec_label):
                    $status_data = $analysis['section_status'][$sec_key] ?? ['percentage_correct' => 0, 'top_weakness' => null];
                    $pct = $status_data['percentage_correct'];
                    $top_weakness = $status_data['top_weakness'];
                    if ($pct < 50 && empty($top_weakness)) { $top_weakness = "General Practice Needed"; }
                    $level_class = ($pct < 40) ? 'danger' : (($pct < 60) ? 'warning' : 'success');
                ?>
                <div class="r-sec-analysis">
                    <div class="r-sec-analysis-header">
                        <div class="r-sec-analysis-label">
                            <i class="fas <?php echo $sec_icons[$sec_key]; ?>" style="opacity:0.6"></i>
                            <?php echo $sec_label; ?>
                        </div>
                        <span class="r-pct-badge <?php echo $level_class; ?>"><?php echo $pct; ?>%</span>
                    </div>
                    <div class="r-progress-track">
                        <div class="r-progress-fill <?php echo $level_class; ?>" style="width:<?php echo max($pct, 2); ?>%"></div>
                    </div>
                    <?php if ($top_weakness): ?>
                        <div class="r-focus-area">Focus: <span><?php echo $top_weakness; ?></span></div>
                    <?php else: ?>
                        <div class="r-focus-area" style="color:#16a34a"><i class="fas fa-check-circle" style="margin-right:4px"></i> Strong performance</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Recommendations Card -->
            <div class="r-card">
                <div class="r-card-title">
                    <i class="fas fa-lightbulb" style="color:#f59e0b"></i> What to Study Next
                </div>
                <?php if (empty($analysis['recommendations'])): ?>
                    <div class="r-no-rec">
                        <i class="fas fa-check-circle"></i>
                        Great job! Continue practicing to maintain your score.
                    </div>
                <?php else: ?>
                    <ul class="r-rec-list">
                        <?php foreach ($analysis['recommendations'] as $rec): ?>
                        <li class="r-rec-item">
                            <strong><?php echo explode(':', $rec['type'])[0]; ?>:</strong>
                            <?php echo $rec['tip']; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="r-actions">
            <?php if ($test_session): ?>
            <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=listening" class="r-btn review">
                <i class="fas fa-search"></i> Review Answers
            </a>
            <a href="export_pdf.php?session=<?php echo urlencode($test_session); ?>" class="r-btn cert">
                <i class="fas fa-certificate"></i> Download Certificate
            </a>
            <a href="practice.php" class="r-btn practice full-width">
                <i class="fas fa-brain"></i> Practice Weak Areas
            </a>
            <?php endif; ?>
            <a href="index.php" class="r-btn">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <a href="<?php echo htmlspecialchars($retake_url); ?>" class="r-btn primary">
                <i class="fas fa-redo-alt"></i> Retake Test
            </a>
        </div>

        <?php endif; ?>

        <!-- Disclaimer -->
        <div class="r-disclaimer">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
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
