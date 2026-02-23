<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configure session
ini_set('session.gc_maxlifetime', 14400); // 4 hours
ini_set('session.cookie_lifetime', 14400);
session_set_cookie_params(14400);

session_start();

// Refresh session activity
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: ../login.php?message=Session expired.");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/TripayHelper.php';

// Auth Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$section = $_GET['section'] ?? 'listening';
$question_num = (int) ($_GET['q'] ?? 1);
$start_new = $_GET['start'] ?? 0;
$test_type = $_GET['type'] ?? 'exam';
$package_id = $_GET['package'] ?? null;

if (!in_array($test_type, ['trial', 'exam'])) {
    $test_type = 'exam';
}

// ============================================================
// SESSION MANAGEMENT — Consolidated Flow
// ============================================================

// Helper: restore PHP session from DB row
function restoreSessionFromDB($db_row) {
    $_SESSION['test_session'] = $db_row['test_session'];
    $_SESSION['test_type'] = $db_row['test_type'];
    $_SESSION['current_section'] = $db_row['current_section'] ?? 'listening';
    if (!empty($db_row['test_started_at'])) {
        $_SESSION['test_start_time'] = strtotime($db_row['test_started_at']);
    }
    if (!empty($db_row['section_started_at'])) {
        $_SESSION['section_start_time'] = strtotime($db_row['section_started_at']);
    }
}

function buildResumeUrl($db_row) {
    $s = $db_row['current_section'] ?? 'listening';
    $q = max(1, (int)($db_row['current_question'] ?? 1));
    $t = $db_row['test_type'] ?? 'exam';
    $pkg = !empty($db_row['package_id']) ? "&package=" . urlencode($db_row['package_id']) : "";
    return "test.php?section=$s&q=$q&type=$t$pkg";
}

// ----- STEP 1: START NEW TEST -----
if ($start_new) {
    // Payment gate for paid packages
    if ($test_type === 'exam' && !empty($package_id)) {
        $pkgPrice = TripayHelper::getPackagePrice($conn, $package_id);
        if ($pkgPrice > 0 && !TripayHelper::hasUserPaid($conn, $_SESSION['user_id'], $package_id)) {
            header("Location: checkout.php?package=" . urlencode($package_id));
            exit();
        }
        
        // Check retake limit and expiry
        $access = isPackageAccessible($_SESSION['user_id'], $package_id);
        if (!$access['allowed'] && $access['reason'] !== 'unpaid') {
            $_SESSION['package_error'] = $access['reason'];
            header("Location: packages.php?error=access_denied");
            exit();
        }
    }

    // Abandon ALL active sessions (across all packages) to prevent stale sessions
    abandonAllActiveSessions($_SESSION['user_id']);
    
    // Clear PHP session
    clearTestSessionFromPHP();

    // Create fresh session
    $_SESSION['test_session'] = generateTestSession();
    $_SESSION['test_start_time'] = time();
    $_SESSION['test_type'] = $test_type;
    $_SESSION['current_section'] = $section;
    $_SESSION['section_start_time'] = time();

    if ($test_type == 'trial') {
        generateTrialQuestions($_SESSION['test_session'], $_SESSION['user_id'], $section);
    } else {
        $seeded = false;
        if (!empty($package_id)) {
            $seeded = seedTestFromPackage($_SESSION['test_session'], $_SESSION['user_id'], $package_id);
        }
        if (!$seeded) {
            generateRandomizedQuestions($_SESSION['test_session'], $_SESSION['user_id']);
        }
    }

    upsertTestSession(
        $_SESSION['test_session'],
        $_SESSION['user_id'],
        $test_type,
        $section,
        1,
        $_SESSION['test_start_time'],
        $_SESSION['section_start_time'],
        $package_id
    );

    $start_package_param = $package_id ? "&package=" . urlencode($package_id) : "";
    header("Location: test.php?section=$section&q=1&type=$test_type$start_package_param");
    exit();
}

// ----- STEP 2: RESUME OR FIND ACTIVE SESSION -----
// Check if PHP session is valid and matches the current request
$need_db_lookup = false;

if (isset($_SESSION['test_session'])) {
    // PHP session exists — validate it against DB
    $php_session_row = getTestSessionRow($_SESSION['test_session'], $_SESSION['user_id']);
    
    if (!$php_session_row || $php_session_row['status'] !== 'active') {
        // Session is completed/abandoned/missing — clear it
        clearTestSessionFromPHP();
        $need_db_lookup = true;
    } elseif (!empty($package_id) && ($php_session_row['package_id'] ?? '') !== $package_id) {
        // PHP session is for a DIFFERENT package than URL requested — don't hijack
        // Clear PHP session and look for the correct one in DB
        clearTestSessionFromPHP();
        $need_db_lookup = true;
    } else {
        // PHP session is valid and matches — ensure URL params align
        $db_section = $php_session_row['current_section'] ?? $section;
        $db_question = max(1, (int)($php_session_row['current_question'] ?? $question_num));
        $db_type = $php_session_row['test_type'] ?? $test_type;
        $db_pkg = $php_session_row['package_id'] ?? null;
        
        // If URL params don't match DB state, redirect to correct position
        if ($section !== $db_section || $question_num !== $db_question || $test_type !== $db_type) {
            $pkg_param = $db_pkg ? "&package=" . urlencode($db_pkg) : "";
            header("Location: test.php?section=$db_section&q=$db_question&type=$db_type$pkg_param");
            exit();
        }
    }
} else {
    $need_db_lookup = true;
}

if ($need_db_lookup) {
    // Try to find active session in DB
    $active_session = getActiveTestSessionRow($_SESSION['user_id'], $package_id);
    
    if ($active_session) {
        restoreSessionFromDB($active_session);
        header("Location: " . buildResumeUrl($active_session));
        exit();
    }
    
    // No active session found for this package — check if there's ANY active session
    if (!empty($package_id)) {
        // User requested a specific package but no session exists — go to packages
        header("Location: packages.php");
        exit();
    }
    
    // No session at all — go to dashboard
    header("Location: index.php");
    exit();
}

$session_row = getTestSessionRow($_SESSION['test_session'], $_SESSION['user_id']);
if (!$session_row) {
    $fallback_test_started = $_SESSION['test_start_time'] ?? time();
    $fallback_section_started = $_SESSION['section_start_time'] ?? time();
    upsertTestSession(
        $_SESSION['test_session'],
        $_SESSION['user_id'],
        $test_type,
        $section,
        $question_num,
        $fallback_test_started,
        $fallback_section_started,
        $package_id
    );
    $session_row = getTestSessionRow($_SESSION['test_session'], $_SESSION['user_id']);
}

if ($session_row && (int)$session_row['violation_count'] >= 3) {
    markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
    if ($test_type == 'trial') {
        header("Location: result.php?type=trial&section=$section");
    } else {
        header("Location: result.php?type=exam");
    }
    exit();
}

$remaining_time = getRemainingTimeForSection($_SESSION['test_session'], $_SESSION['user_id'], $section);

// Sequence Validation for Exam
if ($_SESSION['test_type'] == 'exam') {
    $required_sections = ['listening', 'structure', 'reading'];
    $current_section_index = array_search($section, $required_sections);

    for ($i = 0; $i < $current_section_index; $i++) {
        $prev_section = $required_sections[$i];
        if (!checkSectionCompleted($_SESSION['test_session'], $prev_section)) {
            header("Location: test.php?section=$prev_section&q=1&type=exam");
            exit();
        }
    }
}

// Handle Answer Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($remaining_time <= 0) {
        if ($test_type == 'trial') {
            markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
            header("Location: result.php?type=trial&section=$section");
        } else {
            if ($section == 'listening') {
                $_SESSION['section_start_time'] = time();
                updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'structure');
                header("Location: test.php?section=structure&q=1&type=exam");
            } elseif ($section == 'structure') {
                $_SESSION['section_start_time'] = time();
                updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'reading');
                header("Location: test.php?section=reading&q=1&type=exam");
            } else {
                markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
                header("Location: result.php?type=exam");
            }
        }
        exit();
    }

    $answer = $_POST['answer'];
    $question_id = $_POST['question_id'];
    $section_type = $_POST['section'];

    saveUserAnswer($_SESSION['user_id'], $_SESSION['test_session'], $question_id, $answer, $section_type, $_SESSION['test_type']);

    $next_q = $question_num + 1;
    $total_qs = getTotalQuestions($_SESSION['test_session'], $section);

    if ($test_type == 'trial') {
        if ($next_q <= $total_qs) {
            header("Location: test.php?section=$section&q=$next_q&type=trial");
        } else {
            markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
            header("Location: result.php?type=trial&section=$section");
        }
    } else {
        if ($section == 'listening') {
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=listening&q=$next_q&type=exam");
            } else {
                $_SESSION['section_start_time'] = time(); // Reset for next section
                updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'structure');
                header("Location: test.php?section=structure&q=1&type=exam");
            }
        } elseif ($section == 'structure') {
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=structure&q=$next_q&type=exam");
            } else {
                $_SESSION['section_start_time'] = time();
                updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'reading');
                header("Location: test.php?section=reading&q=1&type=exam");
            }
        } else { // reading
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=reading&q=$next_q&type=exam");
            } else {
                markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
                header("Location: result.php?type=exam");
            }
        }
    }
    exit();
}

// Fetch Data for Display
$question = getRandomizedQuestion($_SESSION['test_session'], $section, $question_num);

if (!$question) {
    // If question not found (e.g., out of bounds), redirect or error
    header("Location: index.php");
    exit();
}

// Fetch User's Previous Answer
$user_answer = '';
if (isset($question['id_soal'])) {
    $stmt = $conn->prepare("SELECT jawaban FROM jawaban_user WHERE test_session = ? AND id_soal = ? AND section = ?");
    $stmt->bind_param("sis", $_SESSION['test_session'], $question['id_soal'], $section);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $user_answer = $row['jawaban'];
    }
}

// Fetch Section Progress (Question Map)
$progress_map = getSectionProgress($_SESSION['test_session'], $section);

// Validate sequential access - prevent jumping ahead via URL
$highest_answered = 0;
foreach ($progress_map as $num => $answered) {
    if ($answered) $highest_answered = $num;
}
$max_accessible = max($highest_answered + 1, 1);

if ($question_num > $max_accessible) {
    // Redirect to the next unanswered question
    header("Location: test.php?section=$section&q=$max_accessible&type=$test_type");
    exit();
}

updateTestSessionProgress($_SESSION['test_session'], $_SESSION['user_id'], $section, $question_num);

// Fetch Audio/Passage Info
$audio = null;
$passage = null;
$audio_questions = [];
$is_new_audio = false;

if ($section == 'listening') {
    $is_new_audio = isNewAudio($_SESSION['test_session'], $section, $question_num);
    $audio_questions = getQuestionsForCurrentAudio($_SESSION['test_session'], $section, $question_num);

    // Get Audio Details
    if (isset($question['id_audio'])) {
        $stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
        $stmt->bind_param("i", $question['id_audio']);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0)
            $audio = $res->fetch_assoc();
    }
} elseif ($section == 'reading') {
    if (isset($question['id_teks'])) {
        $stmt = $conn->prepare("SELECT * FROM teks_bacaan WHERE id_teks = ?");
        $stmt->bind_param("i", $question['id_teks']);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $passage = $res->fetch_assoc();
        } else {
            $passage = ['judul' => 'Passage', 'isi_teks' => 'Passage content missing.'];
        }
    }
}

// Timer Logic
$timer_settings = getTimerSettings();
$section_titles = [
    'listening' => 'Listening Comprehension',
    'structure' => 'Structure & Written Expression',
    'reading' => 'Reading Comprehension'
];

$remaining_time = getRemainingTimeForSection($_SESSION['test_session'], $_SESSION['user_id'], $section);

if ($remaining_time <= 0) {
    if ($test_type == 'trial') {
        markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
        header("Location: result.php?type=trial&section=$section");
    } else {
        if ($section == 'listening') {
            $_SESSION['section_start_time'] = time();
            updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'structure');
            header("Location: test.php?section=structure&q=1&type=exam");
        } elseif ($section == 'structure') {
            $_SESSION['section_start_time'] = time();
            updateSectionStart($_SESSION['test_session'], $_SESSION['user_id'], 'reading');
            header("Location: test.php?section=reading&q=1&type=exam");
        } else {
            markTestSessionCompleted($_SESSION['test_session'], $_SESSION['user_id']);
            header("Location: result.php?type=exam");
        }
    }
    exit();
}

// Total questions for map
$total_questions = getTotalQuestions($_SESSION['test_session'], $section);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Interface - <?php echo htmlspecialchars($website_title); ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        /* Test Interface Specific Overrides */
        body {
            background-color: var(--background);
            height: 100vh;
            overflow: hidden;
            display: flex;
        }

        /* Layout */
        .sidebar {
            width: 340px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
            overflow-y: auto;
            flex-shrink: 0;
            z-index: 10;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.02);
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            position: relative;
        }

        /* Timer */
        .timer-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1.5rem;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 2rem;
            box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.4);
            position: sticky;
            top: 0;
        }

        .timer-display {
            font-size: 2.25rem;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
            font-variant-numeric: tabular-nums;
            letter-spacing: -1px;
            line-height: 1;
            margin-top: 0.5rem;
        }

        .timer-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
            font-weight: 600;
        }

        /* Question Map */
        .map-header {
            font-size: 0.875rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .question-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.5rem;
        }

        .q-node {
            aspect-ratio: 1;
            border-radius: 10px;
            background: var(--background);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-secondary);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
        }

        .q-node:hover {
            border-color: var(--primary-light);
            background: #f8fafc;
            transform: translateY(-2px);
        }

        .q-node.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
            font-weight: 700;
        }

        .q-node.answered {
            background: #dbeafe;
            /* Light blue */
            color: var(--primary);
            border-color: #bfdbfe;
        }

        .q-node.answered:hover {
            background: #bfdbfe;
        }

        .q-node.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
            background: #e5e7eb;
            border-color: #d1d5db;
            color: #9ca3af;
        }

        .q-node.disabled:hover {
            transform: none;
            border-color: #d1d5db;
        }

        /* Content Area */
        .section-header {
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .section-badge {
            background: #eff6ff;
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.85rem;
            border: 1px solid #dbeafe;
        }

        /* Audio Player */
        .audio-player-container {
            background: white;
            padding: 1.25rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .audio-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            color: var(--text);
        }

        /* Passage */
        .passage-container {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid var(--border);
            margin-bottom: 2rem;
            max-height: 400px;
            overflow-y: auto;
            line-height: 1.8;
            font-size: 1.05rem;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        /* Question Card */
        .question-card {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border);
        }

        .question-text {
            font-size: 1.25rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .options-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .option-item {
            display: flex;
            align-items: center;
            padding: 1.25rem 1.5rem;
            border: 2px solid var(--border);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
            background: white;
        }

        .option-item:hover {
            border-color: #93c5fd;
            background: #f8fafc;
            transform: translateX(4px);
        }

        .option-item.selected {
            border-color: var(--primary);
            background: #eff6ff;
        }

        .option-marker {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid #cbd5e1;
            margin-right: 1.25rem;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
            background: white;
        }

        .option-item.selected .option-marker {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
        }

        .actions {
            margin-top: 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-prev {
            color: var(--text-secondary);
            background: white;
            border: 1px solid var(--border);
            padding: 0.75rem 1.5rem;
        }

        .btn-prev:hover {
            border-color: var(--text-secondary);
            color: var(--text);
        }

        .btn-next {
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <!-- Timer -->
        <div class="timer-card" id="timerCard">
            <div class="timer-label">Time Remaining</div>
            <div class="timer-display" id="timerDisplay">
                <?php echo gmdate('i:s', $remaining_time); ?>
            </div>
        </div>

        <!-- Question Map -->
        <div class="map-header">
            <span>Question Map</span>
            <span class="badge bg-light text-dark"
                style="font-size: 0.7rem; padding: 4px 8px;"><?php echo count(array_filter($progress_map)); ?> /
                <?php echo $total_questions; ?></span>
        </div>

        <div class="question-grid">
            <?php 
            // Calculate highest answered question for sequential navigation
            $highest_answered = 0;
            foreach ($progress_map as $num => $answered) {
                if ($answered) $highest_answered = $num;
            }
            // User can only access questions up to (highest_answered + 1)
            $max_accessible = max($highest_answered + 1, 1);
            
            for ($i = 1; $i <= $total_questions; $i++):
                $status_class = '';
                $is_disabled = false;
                
                if ($i == $question_num) {
                    $status_class = 'active';
                } elseif (isset($progress_map[$i]) && $progress_map[$i]) {
                    $status_class = 'answered';
                } elseif ($i > $max_accessible) {
                    // This question is ahead and not yet accessible
                    $status_class = 'disabled';
                    $is_disabled = true;
                }
                
                $link = $is_disabled ? 'javascript:void(0)' : "test.php?section=$section&q=$i&type=$test_type";
            ?>
                <a href="<?php echo $link; ?>" 
                   class="q-node <?php echo $status_class; ?>"
                   <?php if($is_disabled): ?>onclick="return false;" title="Selesaikan soal sebelumnya terlebih dahulu"<?php endif; ?>>
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>


        <!-- Skip Section Button Removed -->



    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container" style="max-width: 900px;">

            <div class="section-header">
                <div>
                    <h2 class="h4 mb-1">
                        <?php echo $section_titles[$section]; ?>
                    </h2>
                    <span class="text-muted">Part
                        <?php echo $section == 'listening' && $audio ? $audio['tipe_part'] : ($section == 'structure' ? ($question_num <= 15 ? 'A' : 'B') : 'Reading'); ?></span>
                </div>
                <span class="section-badge">
                    <i class="fas fa-layer-group me-1"></i>
                    <?php echo ucfirst($test_type); ?> Mode
                </span>
            </div>

            <form method="POST" id="questionForm">
                <input type="hidden" name="question_id" value="<?php echo $question['id_soal']; ?>">
                <input type="hidden" name="section" value="<?php echo $section; ?>">

                <!-- Audio Section -->
                <?php if ($section == 'listening' && $audio): ?>
                    <div class="audio-player-container">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="audio-info">
                                <span class="p-2 bg-blue-50 text-blue-600 rounded-lg">
                                    <i class="fas fa-volume-up"></i>
                                </span>
                                <div>
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($audio['judul']); ?>
                                    </div>
                                    <?php if (count($audio_questions) > 1): ?>
                                        <div class="text-xs text-gray-500 font-normal mt-1">
                                            <?php echo count($audio_questions); ?> questions for this audio
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($audio['file_path'])): ?>
                            <audio controls class="w-100" style="width: 100%; border-radius: 8px;">
                                <source src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>"
                                    type="audio/mpeg">
                                Your browser does not support the audio element.
                            </audio>
                        <?php endif; ?>

                        <?php if ($is_new_audio): ?>
                            <div class="alert alert-info py-2 px-3 mb-0 fs-6 border-0 bg-blue-50 text-blue-700">
                                <i class="fas fa-info-circle me-2"></i> Listen carefully.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Reading Passage -->
                <?php if ($section == 'reading' && $passage): ?>
                    <div class="passage-container">
                        <h5 class="mb-3 font-bold text-gray-800"><?php echo htmlspecialchars($passage['judul']); ?></h5>
                        <div class="text-gray-700">
                            <?php echo nl2br(htmlspecialchars($passage['isi_teks'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Question Card -->
                <div class="question-card">
                    <div class="mb-2 text-primary font-weight-bold text-uppercase"
                        style="font-size: 0.8rem; letter-spacing: 1px;">
                        Question <?php echo $question_num; ?>
                    </div>

                    <p class="question-text">
                        <?php echo html_entity_decode($question['pertanyaan']); ?>
                    </p>

                    <div class="options-list">
                        <?php foreach (['A', 'B', 'C', 'D'] as $opt):
                            $opt_val = $question['opsi_' . strtolower($opt)];
                            $is_selected = ($user_answer == $opt);
                            ?>
                            <div class="option-item <?php echo $is_selected ? 'selected' : ''; ?>"
                                onclick="selectOption('<?php echo $opt; ?>')">
                                <div class="option-marker"><?php echo $opt; ?></div>
                                <span class="flex-grow-1"><?php echo htmlspecialchars($opt_val); ?></span>
                                <input type="radio" name="answer" value="<?php echo $opt; ?>" style="position: absolute; opacity: 0; pointer-events: none;" required <?php echo $is_selected ? 'checked' : ''; ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="actions">
                        <a href="<?php echo $question_num > 1 ? "test.php?section=$section&q=" . ($question_num - 1) . "&type=$test_type" : '#'; ?>"
                            class="btn btn-primary-outline btn-prev <?php echo $question_num == 1 ? 'disabled' : ''; ?>"
                            <?php echo $question_num == 1 ? 'style="opacity:0.5; pointer-events:none;"' : ''; ?>>
                            <i class="fas fa-arrow-left me-2"></i> Previous
                        </a>

                        <button type="submit" class="btn btn-primary btn-next shadow-lg" style="color: white;">
                            <?php if ($question_num == $total_questions): ?>
                                Finish Section <i class="fas fa-check-circle ms-2"></i>
                            <?php else: ?>
                                Next Question <i class="fas fa-arrow-right ms-2"></i>
                            <?php endif; ?>
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <script>
        // Timer Logic
        let remainingTime = <?php echo $remaining_time; ?>;
        const timerDisplay = document.getElementById('timerDisplay');
        const timerCard = document.getElementById('timerCard');

        function updateTimer() {
            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                timerDisplay.textContent = "00:00";
                alert("Time is up! Submitting your answers.");
                document.getElementById('questionForm').submit();
                return;
            }

            const minutes = Math.floor(remainingTime / 60);
            const seconds = remainingTime % 60;
            const formatted =
                minutes.toString().padStart(2, '0') + ':' +
                seconds.toString().padStart(2, '0');

            timerDisplay.textContent = formatted;

            // Visual warnings
            if (remainingTime < 300) { // 5 mins
                timerCard.style.background = "linear-gradient(135deg, #ef4444, #dc2626)";
            } else if (remainingTime < 600) { // 10 mins
                timerCard.style.background = "linear-gradient(135deg, #f59e0b, #d97706)";
            }

            remainingTime--;
        }

        const timerInterval = setInterval(updateTimer, 1000);
        updateTimer(); // Init

        let violationCount = 0;
        let lastViolationAt = 0;

        function reportViolation(type) {
            const now = Date.now();
            if (now - lastViolationAt < 3000) {
                return;
            }
            lastViolationAt = now;
            const section = document.querySelector('input[name="section"]').value;
            fetch('save_answer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=log_violation&type=${encodeURIComponent(type)}&section=${encodeURIComponent(section)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && typeof data.violation_count !== 'undefined') {
                    violationCount = data.violation_count;
                    if (violationCount >= 3) {
                        document.getElementById('questionForm').submit();
                    }
                }
            })
            .catch(() => {});
        }

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                reportViolation('tab_hidden');
            }
        });

        window.addEventListener('blur', () => {
            reportViolation('window_blur');
        });

        document.addEventListener('copy', (e) => {
            e.preventDefault();
            reportViolation('copy');
        });

        document.addEventListener('cut', (e) => {
            e.preventDefault();
            reportViolation('cut');
        });

        document.addEventListener('paste', (e) => {
            e.preventDefault();
            reportViolation('paste');
        });

        document.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            reportViolation('contextmenu');
        });

        // Option Selection with Auto-Save
        function selectOption(val) {
            // Remove selected class
            document.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
            // Add to clicked
            const clicked = document.querySelector(`.option-item input[value="${val}"]`).closest('.option-item');
            clicked.classList.add('selected');
            // Check radio
            document.querySelector(`input[value="${val}"]`).checked = true;
            
            // Auto-save answer via AJAX
            const questionId = document.querySelector('input[name="question_id"]').value;
            const section = document.querySelector('input[name="section"]').value;
            
            fetch('save_answer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `question_id=${questionId}&answer=${val}&section=${section}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Answer saved successfully');
                }
            })
            .catch(error => {
                console.error('Error saving answer:', error);
            });
        }
    </script>
</body>

</html>
