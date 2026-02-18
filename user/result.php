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
require_once '../includes/demo_data.php';
require_once '../includes/AnalysisHelper.php';
require_once '../includes/test_helper.php';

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
$listening_correct = 0;
$structure_correct = 0;
$reading_correct = 0;
$listening_score = null;
$structure_score = null;
$reading_score = null;
$total_score = null;

// Logic to fetch/calculate scores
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
        // Load from DB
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
            if ($trial_section == 'listening') {
                $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
                $listening_score = calculateListeningScore($listening_correct);
                $total_score = $listening_score * 10; // Approximate
            } elseif ($trial_section == 'structure') {
                $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
                $structure_score = calculateStructureScore($structure_correct);
                $total_score = $structure_score * 10;
            } elseif ($trial_section == 'reading') {
                $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');
                $reading_score = calculateReadingScore($reading_correct);
                $total_score = $reading_score * 10;
            }
        } else {
            // Full exam
            $listening_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'listening');
            $structure_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'structure');
            $reading_correct = calculateSectionScore($_SESSION['user_id'], $test_session, 'reading');

            $listening_score = calculateListeningScore($listening_correct);
            $structure_score = calculateStructureScore($structure_correct);
            $reading_score = calculateReadingScore($reading_correct);
            $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

            if (($test_type == 'exam' || $test_type == 'trial') && $test_session) {
                // Save to DB
                $start_time = $_SESSION['test_start_time'] ?? time();
                $duration_seconds = time() - $start_time;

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

    // Demo Mode fallback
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
        // Assume zero if no data
        $listening_correct = 0; $structure_correct = 0; $reading_correct = 0;
        $listening_score = 24; $structure_score = 20; $reading_score = 21;
        $total_score = 217;
    }
}

// Helper functions (kept minimal/inline for context)
function calculateSectionScore($user_id, $test_session, $section) {
    global $conn;
    $table_map = ['listening' => 'soal_listening', 'structure' => 'soal_structure', 'reading' => 'soal_reading'];
    $table = $table_map[$section];
    $correct = 0;
    $stmt = $conn->prepare("SELECT ju.jawaban, s.jawaban_benar FROM jawaban_user ju JOIN $table s ON ju.id_soal = s.id_soal WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?");
    $stmt->bind_param("iss", $user_id, $test_session, $section);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (strtoupper(trim($row['jawaban'])) == strtoupper(trim($row['jawaban_benar']))) $correct++;
    }
    return $correct;
}

function saveTestResults($uid, $session, $type, $lc, $sc, $rc, $ls, $ss, $rs, $total, $duration = 0) {
    global $conn;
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
    error_log("Analysis failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Results - <?php echo htmlspecialchars($website_title); ?></title>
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
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Packages</a></li>
                <li class="divider"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO RESULT ===== -->
    <div class="tg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="hero-icon"><i class="fas fa-trophy"></i></div>
            <h1 style="font-size:3.5rem; margin-bottom:0.5rem; line-height:1;"><?php echo $total_score; ?></h1>
            <p style="font-size:1.1rem; opacity:0.9; margin-bottom:1.5rem; font-weight:600;">
                <?php echo $level[0]; ?> Level • <?php echo ($test_type == 'trial' && $trial_section) ? ucfirst($trial_section) . ' Score' : 'Total Score'; ?>
            </p>
            <div style="display:inline-block; background:rgba(255,255,255,0.15); padding:0.5rem 1rem; border-radius:999px; font-size:0.85rem;">
                Session #<?php echo substr($test_session, -6); ?> &middot; <?php echo date('F j, Y'); ?>
            </div>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">

        <!-- Score Breakdown Cards -->
        <div class="tg-grid-3 tg-mb-xl">
            <?php if (!empty($listening_score)): ?>
                <div class="tg-card tg-animate">
                    <div class="tg-d-flex tg-align-center tg-mb-sm">
                        <div class="tg-icon-circle blue"><i class="fas fa-headphones"></i></div>
                        <div style="margin-left:0.75rem; font-weight:600; color:var(--tg-text);">Listening</div>
                    </div>
                    <div style="font-size:2rem; font-weight:800; color:var(--tg-blue);"><?php echo $listening_score; ?></div>
                    <div class="tg-text-muted tg-text-xs">Section Score</div>
                </div>
            <?php endif; ?>

            <?php if (!empty($structure_score)): ?>
                <div class="tg-card tg-animate">
                    <div class="tg-d-flex tg-align-center tg-mb-sm">
                        <div class="tg-icon-circle" style="background:#fffbeb; color:#d97706;"><i class="fas fa-pencil-alt"></i></div>
                        <div style="margin-left:0.75rem; font-weight:600; color:var(--tg-text);">Structure</div>
                    </div>
                    <div style="font-size:2rem; font-weight:800; color:#d97706;"><?php echo $structure_score; ?></div>
                    <div class="tg-text-muted tg-text-xs">Section Score</div>
                </div>
            <?php endif; ?>

            <?php if (!empty($reading_score)): ?>
                <div class="tg-card tg-animate">
                    <div class="tg-d-flex tg-align-center tg-mb-sm">
                        <div class="tg-icon-circle green"><i class="fas fa-book-open"></i></div>
                        <div style="margin-left:0.75rem; font-weight:600; color:var(--tg-text);">Reading</div>
                    </div>
                    <div style="font-size:2rem; font-weight:800; color:var(--tg-green);"><?php echo $reading_score; ?></div>
                    <div class="tg-text-muted tg-text-xs">Section Score</div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Analysis Section -->
        <?php if ($test_type == 'trial' || $test_type == 'exam'): ?>
            <div class="tg-section-header">
                <h2>Strength & Weakness Analysis</h2>
                <p>Detailed breakdown of your performance to help you improve.</p>
            </div>

            <div class="tg-row">
                <!-- Weakness Column -->
                <div class="tg-col-6">
                    <div class="tg-card tg-h-full">
                        <div class="tg-d-flex tg-align-center tg-mb-lg">
                            <i class="fas fa-chart-pie" style="font-size:1.5rem; color:var(--tg-blue); margin-right:0.75rem;"></i>
                            <h3 style="font-size:1.1rem; font-weight:700; margin:0;">Section Analysis</h3>
                        </div>

                        <?php
                        $sections_map = ['listening' => 'Listening', 'structure' => 'Structure', 'reading' => 'Reading'];
                        foreach ($sections_map as $sec_key => $sec_label):
                            $status_data = $analysis['section_status'][$sec_key] ?? ['percentage_correct' => 0, 'top_weakness' => null];
                            $pct = $status_data['percentage_correct'];
                            $top_weakness = $status_data['top_weakness'];

                            if ($pct < 50 && empty($top_weakness)) {
                                $top_weakness = "General Practice Needed";
                            }

                            $badge_color = 'green';
                            if ($pct < 40) $badge_color = 'red';
                            elseif ($pct < 60) $badge_color = 'yellow';
                            ?>
                            <div style="padding-bottom:1rem; margin-bottom:1rem; border-bottom:1px solid #f1f5f9;">
                                <div class="tg-d-flex tg-justify-between tg-align-center tg-mb-xs">
                                    <div style="font-weight:600; color:var(--tg-text);">
                                        <?php echo $sec_label; ?>
                                    </div>
                                    <span class="tg-badge <?php echo $badge_color; ?>"><?php echo $pct; ?>% Correct</span>
                                </div>
                                <?php if ($top_weakness): ?>
                                    <div style="background:#fff1f2; border-left:3px solid #f43f5e; padding:0.75rem; border-radius:0 6px 6px 0; font-size:0.9rem;">
                                        <div style="font-size:0.75rem; color:#be123c; font-weight:700; text-transform:uppercase; margin-bottom:0.25rem;">Focus Area</div>
                                        <div style="color:#881337; font-weight:600;"><?php echo $top_weakness; ?></div>
                                    </div>
                                <?php else: ?>
                                    <div class="tg-text-muted tg-text-sm">No significant weakness detected. Keep it up!</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recommendations Column -->
                <div class="tg-col-6">
                    <div class="tg-card tg-h-full" style="border-top:4px solid #f59e0b;">
                        <div class="tg-d-flex tg-align-center tg-mb-lg">
                            <i class="fas fa-lightbulb" style="font-size:1.5rem; color:#f59e0b; margin-right:0.75rem;"></i>
                            <h3 style="font-size:1.1rem; font-weight:700; margin:0;">What to Study Next</h3>
                        </div>

                        <?php if (empty($analysis['recommendations'])): ?>
                            <p class="tg-text-muted">Continue practicing to maintain your high score!</p>
                        <?php else: ?>
                            <ul style="padding-left:1.25rem; color:var(--tg-text); line-height:1.7;">
                                <?php foreach ($analysis['recommendations'] as $rec): ?>
                                    <li style="margin-bottom:0.75rem;">
                                        <strong style="color:var(--tg-blue);"><?php echo explode(':', $rec['type'])[0]; ?>:</strong>
                                        <?php echo $rec['tip']; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <div style="margin-top:2rem;">
                            <a href="index.php" class="btn-tg-outline tg-w-full" style="text-align:center;">
                                <i class="fas fa-arrow-left" style="margin-right:0.5rem;"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="tg-mb-lg" style="margin-top:3rem; text-align:center;">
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
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://google.com" target="_blank">Jogja dev</a></span>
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
