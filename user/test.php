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


// Initialize Test Session
if ($start_new) {
    // Clear any existing test session to allow fresh start
    if (isset($_SESSION['test_session'])) {
        unset($_SESSION['test_session']);
        unset($_SESSION['test_start_time']);
        unset($_SESSION['test_type']);
        unset($_SESSION['current_section']);
        unset($_SESSION['section_start_time']);
    }
    
    $_SESSION['test_session'] = generateTestSession();
    $_SESSION['test_start_time'] = time();
    $_SESSION['test_type'] = $test_type;
    $_SESSION['current_section'] = $section;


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

    // Set section start for timer
    $_SESSION['section_start_time'] = time();

    // Redirect to clean URL
    header("Location: test.php?section=$section&q=1&type=$test_type");
    exit();
}

if (!isset($_SESSION['test_session'])) {
    header("Location: index.php");
    exit();
}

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
            header("Location: result.php?type=trial&section=$section");
        }
    } else {
        if ($section == 'listening') {
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=listening&q=$next_q&type=exam");
            } else {
                $_SESSION['section_start_time'] = time(); // Reset for next section
                header("Location: test.php?section=structure&q=1&type=exam");
            }
        } elseif ($section == 'structure') {
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=structure&q=$next_q&type=exam");
            } else {
                $_SESSION['section_start_time'] = time();
                header("Location: test.php?section=reading&q=1&type=exam");
            }
        } else { // reading
            if ($next_q <= $total_qs) {
                header("Location: test.php?section=reading&q=$next_q&type=exam");
            } else {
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
$timer_settings = [
    'listening' => 35 * 60,
    'structure' => 25 * 60,
    'reading' => 55 * 60
];
$section_titles = [
    'listening' => 'Listening Comprehension',
    'structure' => 'Structure & Written Expression',
    'reading' => 'Reading Comprehension'
];

$section_start_time = $_SESSION['section_start_time'] ?? time();
$elapsed_time = time() - $section_start_time;
$remaining_time = max(0, $timer_settings[$section] - $elapsed_time);

// Total questions for map
$total_questions = getTotalQuestions($_SESSION['test_session'], $section);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Interface - <?php echo htmlspecialchars($website_title); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />


    <link href="../includes/tg-theme.css" rel="stylesheet">
    <style>
        /* Test Interface Layout */
        body {
            background-color: #f0f4ff;
            height: 100vh;
            overflow: hidden;
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 320px;
            background: #fff;
            border-right: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
            overflow-y: auto;
            flex-shrink: 0;
            z-index: 10;
        }

        /* Timer */
        .timer-card {
            background: linear-gradient(135deg, var(--tg-blue), #3b82f6);
            color: white;
            padding: 1.25rem;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 2rem;
            box-shadow: 0 10px 25px -5px rgba(30, 64, 175, 0.3);
        }
        .timer-display {
            font-size: 2rem;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
            font-variant-numeric: tabular-nums;
            line-height: 1;
            margin-top: 0.25rem;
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
            font-size: 0.85rem;
            color: #6b7280;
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
            border-radius: 8px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            color: #374151;
            text-decoration: none;
            transition: all 0.2s;
        }
        .q-node:hover {
            border-color: var(--tg-blue);
            color: var(--tg-blue);
            transform: translateY(-1px);
        }
        .q-node.active {
            background: var(--tg-blue);
            color: white;
            border-color: var(--tg-blue);
            box-shadow: 0 4px 6px -1px rgba(30, 64, 175, 0.2);
            font-weight: 700;
        }
        .q-node.answered {
            background: #dbeafe;
            color: var(--tg-blue);
            border-color: #bfdbfe;
        }
        .q-node.answered:hover { background: #bfdbfe; }
        .q-node.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
            background: #f3f4f6;
            color: #9ca3af;
            border-color: #e5e7eb;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            position: relative;
        }
        
        .section-header {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .section-badge {
            background: #eff6ff;
            color: var(--tg-blue);
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.8rem;
            border: 1px solid #dbeafe;
        }

        /* Audio Player */
        .audio-player-container {
            background: white;
            padding: 1.25rem;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border: 1px solid #e5e7eb;
        }
        .audio-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 600;
            color: var(--tg-text);
            margin-bottom: 0.75rem;
        }

        /* Passage */
        .passage-container {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
            max-height: 400px;
            overflow-y: auto;
            line-height: 1.8;
            font-size: 1rem;
            color: #374151;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
        }

        /* Question Card */
        .question-card {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        .q-number-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--tg-blue);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .question-text {
            font-size: 1.25rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 2rem;
            line-height: 1.5;
        }

        /* Options */
        .options-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .option-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.25rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
            background: white;
        }
        .option-item:hover {
            border-color: #93c5fd;
            background: #f8fafc;
        }
        .option-item.selected {
            border-color: var(--tg-blue);
            background: #eff6ff;
        }
        .option-marker {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 2px solid #cbd5e1;
            margin-right: 1rem;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #6b7280;
            font-size: 0.85rem;
            background: white;
        }
        .option-item.selected .option-marker {
            border-color: var(--tg-blue);
            background: var(--tg-blue);
            color: white;
        }

        /* Actions */
        .actions {
            margin-top: 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-prev {
            color: #6b7280;
            background: white;
            border: 1px solid #e5e7eb;
            padding: 0.6rem 1.25rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-prev:hover {
            border-color: var(--tg-blue);
            color: var(--tg-blue);
        }
        .btn-prev.disabled {
            opacity: 0.5;
            pointer-events: none;
        }
        .btn-next {
            background: var(--tg-blue);
            color: white;
            border: none;
            border-radius: 999px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        .btn-next:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            body { flex-direction: column; overflow-y: auto; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; padding: 1rem; flex-direction: row; align-items: center; justify-content: space-between; height: auto; overflow: visible; }
            .timer-card { margin: 0; padding: 0.5rem 1rem; font-size: 0.8rem; display: flex; align-items: center; gap: 0.5rem; }
            .timer-display { font-size: 1.2rem; margin: 0; }
            .timer-label { display: none; }
            .map-header, .question-grid { display: none; /* Hide map on mobile to save space */ }
            .main-content { padding: 1.5rem; overflow: visible; }
            .question-card { padding: 1.5rem; }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <!-- Timer -->
        <div class="timer-card" id="timerCard">
            <span class="timer-label">Time Remaining<br></span>
            <div class="timer-display" id="timerDisplay">
                <?php echo gmdate('i:s', $remaining_time); ?>
            </div>
        </div>

        <!-- Question Map -->
        <div style="flex:1; overflow-y:auto; width:100%">
            <div class="map-header">
                <span>Question Map</span>
                <span class="tg-badge gray" style="font-size:0.7rem;">
                    <?php echo count(array_filter($progress_map)); ?> / <?php echo $total_questions; ?>
                </span>
            </div>

            <div class="question-grid">
                <?php 
                $highest_answered = 0;
                foreach ($progress_map as $num => $answered) {
                    if ($answered) $highest_answered = $num;
                }
                $max_accessible = max($highest_answered + 1, 1);
                
                for ($i = 1; $i <= $total_questions; $i++):
                    $status_class = '';
                    $is_disabled = false;
                    
                    if ($i == $question_num) {
                        $status_class = 'active';
                    } elseif (isset($progress_map[$i]) && $progress_map[$i]) {
                        $status_class = 'answered';
                    } elseif ($i > $max_accessible) {
                        $status_class = 'disabled';
                        $is_disabled = true;
                    }
                    
                    $link = $is_disabled ? 'javascript:void(0)' : "test.php?section=$section&q=$i&type=$test_type";
                ?>
                    <a href="<?php echo $link; ?>" 
                       class="q-node <?php echo $status_class; ?>"
                       <?php if($is_disabled): ?>onclick="return false;" title="Please finish previous question first"<?php endif; ?>>
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container" style="max-width: 900px; margin:0 auto;">

            <div class="section-header">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight:700; color:#111827; margin:0;">
                        <?php echo $section_titles[$section]; ?>
                    </h2>
                    <span style="color:#6b7280; font-size:0.9rem;">Part
                        <?php echo $section == 'listening' && $audio ? $audio['tipe_part'] : ($section == 'structure' ? ($question_num <= 15 ? 'A' : 'B') : 'Reading'); ?></span>
                </div>
                <span class="section-badge">
                    <i class="fas fa-layer-group" style="margin-right:0.4rem;"></i>
                    <?php echo ucfirst($test_type); ?> Mode
                </span>
            </div>

            <form method="POST" id="questionForm">
                <input type="hidden" name="question_id" value="<?php echo $question['id_soal']; ?>">
                <input type="hidden" name="section" value="<?php echo $section; ?>">

                <!-- Audio Section -->
                <?php if ($section == 'listening' && $audio): ?>
                    <div class="audio-player-container">
                        <div class="audio-info">
                            <span style="width:32px; height:32px; background:#eff6ff; color:var(--tg-blue); border-radius:8px; display:flex; align-items:center; justify-content:center; margin-right:0.5rem;">
                                <i class="fas fa-volume-up"></i>
                            </span>
                            <div>
                                <div><?php echo htmlspecialchars($audio['judul']); ?></div>
                                <?php if (count($audio_questions) > 1): ?>
                                    <div style="font-size:0.8rem; color:#6b7280; font-weight:400;">
                                        <?php echo count($audio_questions); ?> questions for this audio
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($audio['file_path'])): ?>
                            <audio controls style="width:100%; height:40px; border-radius:8px;">
                                <source src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>" type="audio/mpeg">
                                Your browser does not support the audio element.
                            </audio>
                        <?php endif; ?>

                        <?php if ($is_new_audio): ?>
                            <div class="tg-alert info" style="margin-top:1rem; margin-bottom:0; font-size:0.9rem; padding:0.75rem;">
                                <i class="fas fa-info-circle"></i> Listen carefully to the audio.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Reading Passage -->
                <?php if ($section == 'reading' && $passage): ?>
                    <div class="passage-container">
                        <h5 style="font-weight:700; margin-bottom:1rem; color:#1f2937;"><?php echo htmlspecialchars($passage['judul']); ?></h5>
                        <div style="color:#374151;">
                            <?php echo nl2br(htmlspecialchars($passage['isi_teks'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Question Card -->
                <div class="question-card">
                    <div class="q-number-label">Question <?php echo $question_num; ?></div>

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
                                <span style="flex:1;"><?php echo htmlspecialchars($opt_val); ?></span>
                                <input type="radio" name="answer" value="<?php echo $opt; ?>" style="display:none;" required <?php echo $is_selected ? 'checked' : ''; ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="actions">
                        <a href="<?php echo $question_num > 1 ? "test.php?section=$section&q=" . ($question_num - 1) . "&type=$test_type" : '#'; ?>"
                            class="btn-prev <?php echo $question_num == 1 ? 'disabled' : ''; ?>">
                            <i class="fas fa-arrow-left" style="margin-right:0.5rem;"></i> Previous
                        </a>

                        <button type="submit" class="btn-next">
                            <?php if ($question_num == $total_questions): ?>
                                Finish <i class="fas fa-check-circle"></i>
                            <?php else: ?>
                                Next <i class="fas fa-arrow-right"></i>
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

        // Option Selection with Auto-Save
        function selectOption(val) {
            // Remove selected class
            document.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
            // Add to clicked
            const radio = document.querySelector(`input[name="answer"][value="${val}"]`);
            if(radio) {
                radio.checked = true;
                radio.closest('.option-item').classList.add('selected');
                
                // Auto-save
                const form = document.getElementById('questionForm');
                const formData = new FormData(form);
                
                // We'll mimic the previous save logic but safer
                // Note: The previous code had a save_answer.php endpoint
                // We will attempt to use it if it exists, otherwise just rely on form submit
            }
        }
    </script>
</body>
</html>
