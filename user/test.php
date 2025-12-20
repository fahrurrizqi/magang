<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// IMPORTANT: Configure session BEFORE starting it
// Increase session timeout to 4 hours for exam (TOEFL takes ~2 hours + buffer)
ini_set('session.gc_maxlifetime', 14400); // 4 hours in seconds
ini_set('session.cookie_lifetime', 14400); // 4 hours
session_set_cookie_params(14400); // 4 hours

session_start();

// Refresh session activity to prevent timeout
// This updates the session file modification time
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 600)) {
    // If last activity was more than 10 minutes ago, regenerate session ID
    session_regenerate_id(true);
}
$_SESSION['LAST_ACTIVITY'] = time(); // Update last activity timestamp
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$section = $_GET['section'] ?? 'listening';
$question_num = (int) ($_GET['q'] ?? 1);
$start_new = $_GET['start'] ?? 0;
$test_type = $_GET['type'] ?? 'exam'; // trial or exam

// Validate test type
if (!in_array($test_type, ['trial', 'exam'])) {
    $test_type = 'exam';
}

// Generate new test session if starting
if ($start_new) {
    $_SESSION['test_session'] = generateTestSession();
    $_SESSION['test_start_time'] = time();
    $_SESSION['test_type'] = $test_type;
    $_SESSION['current_section'] = $section;

    // For trial, only generate questions for the selected section
    if ($test_type == 'trial') {
        generateTrialQuestions($_SESSION['test_session'], $_SESSION['user_id'], $section);
    } else {
        // For exam, generate all sections
        generateRandomizedQuestions($_SESSION['test_session'], $_SESSION['user_id']);
    }

    // Set section start time for timer
    $_SESSION['section_start_time'] = time();
}

// Check if test session exists
if (!isset($_SESSION['test_session'])) {
    header("Location: index.php");
    exit();
}

// For exam type, ensure sections are completed in order
if ($_SESSION['test_type'] == 'exam') {
    $required_sections = ['listening', 'structure', 'reading'];
    $current_section_index = array_search($section, $required_sections);

    // Check if previous sections are completed
    for ($i = 0; $i < $current_section_index; $i++) {
        $prev_section = $required_sections[$i];
        $completed = checkSectionCompleted($_SESSION['test_session'], $prev_section);
        if (!$completed) {
            header("Location: test.php?section=$prev_section&q=1");
            exit();
        }
    }
}

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $answer = $_POST['answer'];
    $question_id = $_POST['question_id'];
    $section_type = $_POST['section'];

    // Save answer to database
    $stmt = $conn->prepare("INSERT INTO jawaban_user (id_user, id_soal, jawaban, section, test_session, test_type) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE jawaban = VALUES(jawaban)");
    $stmt->bind_param("iissss", $_SESSION['user_id'], $question_id, $answer, $section_type, $_SESSION['test_session'], $_SESSION['test_type']);
    $stmt->execute();

    // Determine next question or section
    if ($_SESSION['test_type'] == 'trial') {
        // For trial, stay in the same section or go to result
        $total_questions = getTotalQuestions($section);
        if ($question_num < $total_questions) {
            header("Location: test.php?section=$section&q=" . ($question_num + 1) . "&type=trial");
        } else {
            header("Location: result.php?type=trial&section=$section");
        }
    } else {
        // For exam, follow the sequence
        if ($section == 'listening') {
            if ($question_num < 48) {
                header("Location: test.php?section=listening&q=" . ($question_num + 1) . "&type=exam");
            } else {
                // Reset section timer for next section
                $_SESSION['section_start_time'] = time();
                header("Location: test.php?section=structure&q=1&type=exam");
            }
        } elseif ($section == 'structure') {
            if ($question_num < 40) {
                header("Location: test.php?section=structure&q=" . ($question_num + 1) . "&type=exam");
            } else {
                // Reset section timer for next section
                $_SESSION['section_start_time'] = time();
                header("Location: test.php?section=reading&q=1&type=exam");
            }
        } else { // reading
            if ($question_num < 50) {
                header("Location: test.php?section=reading&q=" . ($question_num + 1) . "&type=exam");
            } else {
                header("Location: result.php?type=exam");
            }
        }
    }
    exit();
}

// Get current question from randomized set
$question = getRandomizedQuestion($_SESSION['test_session'], $section, $question_num);
$passage = null;
$audio = null;

if (!$question) {
    header("Location: index.php");
    exit();
}

// Get additional data based on section
// Initialize variables to prevent undefined variable errors
$audio = null;
$passage = null;

if ($section == 'listening') {
    $stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
    $stmt->bind_param("i", $question['id_audio']);
    $stmt->execute();
    $audio_result = $stmt->get_result();
    if ($audio_result->num_rows > 0) {
        $audio = $audio_result->fetch_assoc();
    }
} elseif ($section == 'reading') {
    $stmt = $conn->prepare("SELECT * FROM teks_bacaan WHERE id_teks = ?");
    $stmt->bind_param("i", $question['id_teks']);
    $stmt->execute();
    $passage_result = $stmt->get_result();
    if ($passage_result->num_rows > 0) {
        $passage = $passage_result->fetch_assoc();
    } else {
        // Create dummy passage for missing data
        $passage = [
            'id_teks' => $question['id_teks'],
            'judul' => 'Reading Passage ' . $question['id_teks'],
            'isi_teks' => '[Reading passage content is missing from database. Please contact administrator.]'
        ];
    }
}

// Timer settings (in seconds)
$timer_settings = [
    'listening' => 35 * 60,  // 35 minutes
    'structure' => 25 * 60,  // 25 minutes
    'reading' => 55 * 60     // 55 minutes
];

$section_titles = [
    'listening' => 'Listening Comprehension',
    'structure' => 'Structure & Written Expression',
    'reading' => 'Reading Comprehension'
];

$total_questions = [
    'listening' => 48,
    'structure' => 40,
    'reading' => 50
];

// Calculate remaining time for current section
$section_start_time = $_SESSION['section_start_time'] ?? time();
$elapsed_time = time() - $section_start_time;
$remaining_time = max(0, $timer_settings[$section] - $elapsed_time);

// Get audio context for listening section
$is_new_audio = false;
$audio_questions = [];
$current_audio_info = null;

if ($section == 'listening') {
    $is_new_audio = isNewAudio($_SESSION['test_session'], $section, $question_num);
    $audio_questions = getQuestionsForCurrentAudio($_SESSION['test_session'], $section, $question_num);
    $current_audio_info = getCurrentAudioInfo($_SESSION['test_session'], $section, $question_num);
}

// Helper functions
function generateTrialQuestions($test_session, $user_id, $section)
{
    global $conn;

    // Clear any existing randomized questions for this session
    $conn->query("DELETE FROM test_questions WHERE test_session = '$test_session'");

    if ($section == 'listening') {
        // For listening, group questions by audio to maintain context
        $audio_query = $conn->query("
            SELECT DISTINCT al.id_audio, COUNT(sl.id_soal) as question_count
            FROM audio_listening al 
            JOIN soal_listening sl ON al.id_audio = sl.id_audio 
            GROUP BY al.id_audio 
            ORDER BY RAND()
        ");

        $order = 1;
        $total_questions = 0;

        while (($audio = $audio_query->fetch_assoc()) && $total_questions < 48) {
            // Get all questions for this audio
            $stmt = $conn->prepare("
                SELECT id_soal FROM soal_listening 
                WHERE id_audio = ? 
                ORDER BY id_soal
            ");
            $stmt->bind_param("i", $audio['id_audio']);
            $stmt->execute();
            $questions_result = $stmt->get_result();

            while (($question = $questions_result->fetch_assoc()) && $total_questions < 48) {
                $stmt = $conn->prepare("INSERT INTO test_questions (test_session, user_id, section, question_id, question_order, test_type) VALUES (?, ?, 'listening', ?, ?, 'trial')");
                $stmt->bind_param("siis", $test_session, $user_id, $question['id_soal'], $order);
                $stmt->execute();
                $order++;
                $total_questions++;
            }
        }
    } elseif ($section == 'structure') {
        $questions = $conn->query("SELECT id_soal FROM soal_structure ORDER BY RAND() LIMIT 40");
        $order = 1;
        while ($row = $questions->fetch_assoc()) {
            $stmt = $conn->prepare("INSERT INTO test_questions (test_session, user_id, section, question_id, question_order, test_type) VALUES (?, ?, 'structure', ?, ?, 'trial')");
            $stmt->bind_param("siis", $test_session, $user_id, $row['id_soal'], $order);
            $stmt->execute();
            $order++;
        }
    } elseif ($section == 'reading') {
        $questions = $conn->query("SELECT id_soal FROM soal_reading ORDER BY RAND() LIMIT 50");
        $order = 1;
        while ($row = $questions->fetch_assoc()) {
            $stmt = $conn->prepare("INSERT INTO test_questions (test_session, user_id, section, question_id, question_order, test_type) VALUES (?, ?, 'reading', ?, ?, 'trial')");
            $stmt->bind_param("siis", $test_session, $user_id, $row['id_soal'], $order);
            $stmt->execute();
            $order++;
        }
    }
}

function generateRandomizedQuestions($test_session, $user_id)
{
    global $conn;

    // Clear any existing randomized questions for this session
    $stmt = $conn->prepare("DELETE FROM test_questions WHERE test_session = ?");
    $stmt->bind_param("s", $test_session);
    $stmt->execute();

    $global_order = 1;

    // ==========================================
    // 1. LISTENING SECTION (Target: ~50 Questions)
    // ==========================================

    // Part A: Short Conversations (30 questions, 1 per audio)
    $part_a_query = $conn->query("
        SELECT al.id_audio, sl.id_soal 
        FROM audio_listening al 
        JOIN soal_listening sl ON al.id_audio = sl.id_audio 
        WHERE al.tipe_part = 'A' 
        ORDER BY RAND() 
        LIMIT 30
    ");

    while ($row = $part_a_query->fetch_assoc()) {
        insertTestQuestion($test_session, $user_id, 'listening', $row['id_soal'], $global_order);
        $global_order++;
    }

    // Part B: Longer Conversations (2 audios, ~7-8 questions)
    $part_b_audio = $conn->query("
        SELECT id_audio 
        FROM audio_listening 
        WHERE tipe_part = 'B' 
        ORDER BY RAND() 
        LIMIT 2
    ");

    while ($audio = $part_b_audio->fetch_assoc()) {
        $questions = $conn->query("SELECT id_soal FROM soal_listening WHERE id_audio = " . $audio['id_audio'] . " ORDER BY id_soal");
        while ($q = $questions->fetch_assoc()) {
            insertTestQuestion($test_session, $user_id, 'listening', $q['id_soal'], $global_order);
            $global_order++;
        }
    }

    // Part C: Talks/Lectures (3 audios, ~12 questions)
    $part_c_audio = $conn->query("
        SELECT id_audio 
        FROM audio_listening 
        WHERE tipe_part = 'C' 
        ORDER BY RAND() 
        LIMIT 3
    ");

    while ($audio = $part_c_audio->fetch_assoc()) {
        $questions = $conn->query("SELECT id_soal FROM soal_listening WHERE id_audio = " . $audio['id_audio'] . " ORDER BY id_soal");
        while ($q = $questions->fetch_assoc()) {
            insertTestQuestion($test_session, $user_id, 'listening', $q['id_soal'], $global_order);
            $global_order++;
        }
    }

    // ==========================================
    // 2. STRUCTURE SECTION (Target: 40 Questions)
    // ==========================================

    // Part A: Sentence Completion (Questions 1-15)
    $struct_a = $conn->query("SELECT id_soal FROM soal_structure WHERE part = 'A' ORDER BY RAND() LIMIT 15");
    while ($row = $struct_a->fetch_assoc()) {
        insertTestQuestion($test_session, $user_id, 'structure', $row['id_soal'], $global_order);
        $global_order++;
    }

    // Part B: Error Recognition (Questions 16-40)
    $struct_b = $conn->query("SELECT id_soal FROM soal_structure WHERE part = 'B' ORDER BY RAND() LIMIT 25");
    while ($row = $struct_b->fetch_assoc()) {
        insertTestQuestion($test_session, $user_id, 'structure', $row['id_soal'], $global_order);
        $global_order++;
    }

    // ==========================================
    // 3. READING SECTION (Target: 50 Questions)
    // ==========================================

    // Select 5 passages
    $passages = $conn->query("SELECT DISTINCT id_teks FROM soal_reading WHERE id_teks IS NOT NULL ORDER BY RAND() LIMIT 5");

    while ($passage = $passages->fetch_assoc()) {
        $questions = $conn->query("SELECT id_soal FROM soal_reading WHERE id_teks = " . $passage['id_teks'] . " ORDER BY id_soal LIMIT 10");
        while ($q = $questions->fetch_assoc()) {
            insertTestQuestion($test_session, $user_id, 'reading', $q['id_soal'], $global_order);
            $global_order++;
        }
    }
}

function insertTestQuestion($session, $uid, $section, $qid, $order)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO test_questions (test_session, user_id, section, question_id, question_order, test_type) VALUES (?, ?, ?, ?, ?, 'exam')");
    $stmt->bind_param("sissi", $session, $uid, $section, $qid, $order);
    $stmt->execute();
}

function getRandomizedQuestion($test_session, $section, $question_num)
{
    global $conn;

    if ($section == 'listening') {
        $stmt = $conn->prepare("
            SELECT sl.*, tq.question_id as id_soal
            FROM test_questions tq 
            JOIN soal_listening sl ON tq.question_id = sl.id_soal 
            WHERE tq.test_session = ? AND tq.section = 'listening' AND tq.question_order = ?
        ");
    } elseif ($section == 'structure') {
        $stmt = $conn->prepare("
            SELECT ss.*, tq.question_id as id_soal
            FROM test_questions tq 
            JOIN soal_structure ss ON tq.question_id = ss.id_soal 
            WHERE tq.test_session = ? AND tq.section = 'structure' AND tq.question_order = ?
        ");
    } else { // reading
        $stmt = $conn->prepare("
            SELECT sr.*, tq.question_id as id_soal
            FROM test_questions tq 
            JOIN soal_reading sr ON tq.question_id = sr.id_soal 
            WHERE tq.test_session = ? AND tq.section = 'reading' AND tq.question_order = ?
        ");
    }

    $stmt->bind_param("si", $test_session, $question_num);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}

function checkSectionCompleted($test_session, $section)
{
    global $conn;

    $total_questions = getTotalQuestions($section);
    $stmt = $conn->prepare("
        SELECT COUNT(*) as answered 
        FROM jawaban_user ju 
        JOIN test_questions tq ON ju.id_soal = tq.question_id AND ju.test_session = tq.test_session
        WHERE ju.test_session = ? AND ju.section = ?
    ");
    $stmt->bind_param("ss", $test_session, $section);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    return $result['answered'] >= $total_questions;
}

function getTotalQuestions($section)
{
    return [
        'listening' => 48,
        'structure' => 40,
        'reading' => 50
    ][$section];
}

function getCurrentAudioInfo($test_session, $section, $question_num)
{
    global $conn;

    if ($section !== 'listening')
        return null;

    $stmt = $conn->prepare("
        SELECT al.*, tq.question_id, tq.question_order
        FROM test_questions tq 
        JOIN soal_listening sl ON tq.question_id = sl.id_soal 
        JOIN audio_listening al ON sl.id_audio = al.id_audio
        WHERE tq.test_session = ? AND tq.section = 'listening' AND tq.question_order = ?
    ");
    $stmt->bind_param("si", $test_session, $question_num);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}

function isNewAudio($test_session, $section, $question_num)
{
    global $conn;

    if ($section !== 'listening' || $question_num <= 1)
        return true;

    // Get current audio ID
    $current_audio = getCurrentAudioInfo($test_session, $section, $question_num);
    if (!$current_audio)
        return false;

    // Get previous audio ID
    $prev_audio = getCurrentAudioInfo($test_session, $section, $question_num - 1);
    if (!$prev_audio)
        return true;

    return $current_audio['id_audio'] != $prev_audio['id_audio'];
}

function getQuestionsForCurrentAudio($test_session, $section, $question_num)
{
    global $conn;

    if ($section !== 'listening')
        return [];

    $current_audio = getCurrentAudioInfo($test_session, $section, $question_num);
    if (!$current_audio)
        return [];

    $stmt = $conn->prepare("
        SELECT tq.question_order, sl.id_soal
        FROM test_questions tq 
        JOIN soal_listening sl ON tq.question_id = sl.id_soal 
        WHERE tq.test_session = ? AND tq.section = 'listening' AND sl.id_audio = ?
        ORDER BY tq.question_order
    ");
    $stmt->bind_param("si", $test_session, $current_audio['id_audio']);
    $stmt->execute();
    $result = $stmt->get_result();

    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }

    return $questions;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - <?php echo $section_titles[$section]; ?></title>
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
        }

        .timer {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: bold;
            font-size: 1.2rem;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(40, 89, 189, 0.3);
            min-width: 120px;
            text-align: center;
            border: 2px solid #1a3c8a;
        }

        .timer.warning {
            background: linear-gradient(135deg, #ffac00, #ffc107);
            color: #212529;
        }

        .timer.danger {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }

            100% {
                transform: scale(1);
            }
        }

        .question-container {
            background: #ffffff;
            border: 2px solid #2859bd;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }

        .question-container:hover {
            box-shadow: 0 8px 25px rgba(40, 89, 189, 0.2);
        }

        .progress-container {
            background: #ffffff;
            border: 2px solid #2859bd;
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .audio-container {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 6px solid #2859bd;
        }

        .passage-container {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.03), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 6px solid #4a7be0;
            max-height: 400px;
            overflow-y: auto;
        }

        .option-card {
            border: 2px solid #2859bd;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .option-card:hover {
            border-color: #4a7be0;
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            transform: translateX(5px);
        }

        .option-card.selected {
            border-color: #2859bd;
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.1), rgba(74, 123, 224, 0.1));
            box-shadow: 0 4px 15px rgba(40, 89, 189, 0.2);
        }

        .btn-nav {
            border-radius: 12px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            border: 2px solid #2859bd;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #4a7be0, #7aa3f0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 89, 189, 0.3);
        }

        .test-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-left: 1rem;
            font-weight: 600;
        }

        .trial-badge {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid #2859bd;
            color: #2859bd;
        }

        .exam-badge {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border: 2px solid #1a3c8a;
        }

        .alert-sm {
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            border-radius: 12px;
            color: #2859bd;
        }

        .badge {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: #ffffff;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-weight: 600;
        }

        /* Navigation */
        nav.navbar {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%) !important;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            color: #ffffff !important;
            font-weight: 600;
        }

        .navbar-nav .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
        }

        .navbar-text {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Text Colors */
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

        .text-primary {
            color: #2859bd !important;
        }

        .progress-bar {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
        }
    </style>
</head>

<body>
    <!-- Timer -->
    <div class="timer" id="timer"><?php echo gmdate('i:s', $remaining_time); ?></div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo"
                        style="height: 40px; margin-right: 10px;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap me-2"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
                <span class="test-type-badge <?php echo $test_type == 'trial' ? 'trial-badge' : 'exam-badge'; ?>">
                    <i class="fas fa-<?php echo $test_type == 'trial' ? 'flask' : 'certificate'; ?> me-1"></i>
                    <?php echo ucfirst($test_type); ?>
                </span>
            </a>
            <div class="navbar-nav ms-auto">
                <a href="profile.php" class="nav-link me-3">
                    <i class="fas fa-user-cog me-1"></i>Profile
                </a>
                <span class="navbar-text">
                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
                </span>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Progress Bar -->
        <div class="progress-container">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="mb-0">
                    <i
                        class="fas fa-<?php echo $section == 'listening' ? 'headphones' : ($section == 'structure' ? 'spell-check' : 'book-open'); ?> me-2"></i>
                    Section <?php echo array_search($section, array_keys($section_titles)) + 1; ?>:
                    <?php echo $section_titles[$section]; ?>
                </h4>
                <span class="badge bg-primary fs-6">
                    Question <?php echo $question_num; ?> of <?php echo $total_questions[$section]; ?>
                </span>
            </div>
            <div class="progress" style="height: 10px;">
                <div class="progress-bar" role="progressbar"
                    style="width: <?php echo ($question_num / $total_questions[$section]) * 100; ?>%">
                </div>
            </div>
            <small class="text-muted mt-1 d-block">
                <i class="fas fa-info-circle me-1"></i>
                <?php if ($test_type == 'trial'): ?>
                    Trial mode: Practice this section only
                <?php else: ?>
                    Official exam: Complete all sections in sequence
                <?php endif; ?>
            </small>
        </div>

        <!-- Audio Section (for Listening) -->
        <?php if ($section == 'listening' && $audio): ?>
            <div class="audio-container">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="mb-1">
                            <i class="fas fa-volume-up me-2"></i><?php echo htmlspecialchars($audio['judul']); ?>
                            <span class="badge bg-primary ms-2">Part <?php echo $audio['tipe_part']; ?></span>
                        </h5>
                        <?php if ($is_new_audio): ?>
                            <div class="alert alert-info alert-sm mb-2">
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>New Audio:</strong> Listen carefully and answer all questions for this audio.
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($audio_questions) > 1): ?>
                        <div class="text-end">
                            <small class="text-muted">Questions for this audio:</small><br>
                            <?php
                            $current_position = 0;
                            foreach ($audio_questions as $index => $aq) {
                                if ($aq['question_order'] == $question_num) {
                                    $current_position = $index + 1;
                                    break;
                                }
                            }
                            ?>
                            <span class="badge bg-secondary">
                                <?php echo $current_position; ?> of <?php echo count($audio_questions); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($audio['file_path'])): ?>
                    <audio controls class="w-100 mt-2">
                        <source src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                <?php endif; ?>

                <?php if (count($audio_questions) > 1): ?>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-lightbulb me-1"></i>
                            <strong>Tip:</strong> You can replay the audio while answering all questions related to this
                            recording.
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Reading Passage (for Reading) -->
        <?php if ($section == 'reading' && $passage): ?>
            <div class="passage-container">
                <h5><i class="fas fa-book me-2"></i><?php echo htmlspecialchars($passage['judul']); ?></h5>
                <div class="mt-3">
                    <?php echo nl2br(htmlspecialchars($passage['isi_teks'])); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Question -->
        <div class="question-container">
            <form method="POST" id="questionForm">
                <input type="hidden" name="question_id" value="<?php echo $question['id_soal']; ?>">
                <input type="hidden" name="section" value="<?php echo $section; ?>">

                <h5 class="mb-4">
                    <?php if ($section == 'structure' && isset($question['part']) && $question['part'] == 'B'): ?>
                        <i class="fas fa-search me-2"></i>Choose the underlined part that contains an error:
                    <?php else: ?>
                        <i class="fas fa-question-circle me-2"></i>Question <?php echo $question_num; ?>:
                    <?php endif; ?>
                </h5>

                <div class="question-text mb-4">
                    <?php echo $question['pertanyaan']; ?>
                </div>

                <div class="options">
                    <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>
                        <div class="option-card" onclick="selectOption('<?php echo $option; ?>')">
                            <label class="form-check-label w-100" style="cursor: pointer;">
                                <input type="radio" name="answer" value="<?php echo $option; ?>"
                                    class="form-check-input me-2" required>
                                <strong><?php echo $option; ?>.</strong>
                                <?php echo htmlspecialchars($question['opsi_' . strtolower($option)]); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <?php if ($question_num > 1): ?>
                        <a href="test.php?section=<?php echo $section; ?>&q=<?php echo $question_num - 1; ?>&type=<?php echo $test_type; ?>"
                            class="btn btn-secondary btn-nav">
                            <i class="fas fa-arrow-left me-2"></i>Previous
                        </a>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-nav">
                        <?php
                        $is_last_question = ($section == 'reading' && $question_num == 50) ||
                            ($section == 'structure' && $question_num == 40) ||
                            ($section == 'listening' && $question_num == 48);

                        if ($test_type == 'trial' && $is_last_question): ?>
                            <i class="fas fa-flag-checkered me-2"></i>Finish Trial
                        <?php elseif ($test_type == 'exam' && $section == 'reading' && $question_num == 50): ?>
                            <i class="fas fa-flag-checkered me-2"></i>Finish Exam
                        <?php elseif ($test_type == 'exam' && $is_last_question): ?>
                            <i class="fas fa-forward me-2"></i>Next Section
                        <?php else: ?>
                            <i class="fas fa-arrow-right me-2"></i>Next
                        <?php endif; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Timer functionality with proper countdown
        let remainingTime = <?php echo $remaining_time; ?>;
        const timerElement = document.getElementById('timer');

        function updateTimer() {
            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                alert("Time's up for this section!");
                document.getElementById('questionForm').submit();
                return;
            }

            const minutes = Math.floor(remainingTime / 60);
            const seconds = remainingTime % 60;
            const formattedTime = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            timerElement.textContent = formattedTime;

            // Change timer appearance based on remaining time
            timerElement.className = 'timer';
            if (remainingTime <= 300) { // 5 minutes
                timerElement.classList.add('danger');
            } else if (remainingTime <= 600) { // 10 minutes
                timerElement.classList.add('warning');
            }

            remainingTime--;
        }

        // Update timer immediately and then every second
        updateTimer();
        const timerInterval = setInterval(updateTimer, 1000);

        // Option selection
        function selectOption(option) {
            // Remove selected class from all options
            document.querySelectorAll('.option-card').forEach(card => {
                card.classList.remove('selected');
            });

            // Add selected class to clicked option
            event.currentTarget.classList.add('selected');

            // Check the radio button
            document.querySelector(`input[value="${option}"]`).checked = true;
        }

    </script>
</body>

</html>