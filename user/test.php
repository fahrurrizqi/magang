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

if (!in_array($test_type, ['trial', 'exam'])) {
    $test_type = 'exam';
}

// Initialize Test Session
if ($start_new) {
    $_SESSION['test_session'] = generateTestSession();
    $_SESSION['test_start_time'] = time();
    $_SESSION['test_type'] = $test_type;
    $_SESSION['current_section'] = $section;

    if ($test_type == 'trial') {
        generateTrialQuestions($_SESSION['test_session'], $_SESSION['user_id'], $section);
    } else {
        generateRandomizedQuestions($_SESSION['test_session'], $_SESSION['user_id']);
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
    // Check for Skip Section
    if (isset($_POST['skip_section']) && $_POST['skip_section'] == 1) {
        // Logic to skip section with ~33% correct answers
        $correct_rate = 1 / 3;

        // Fetch all questions for this session and section
        $stmt = $conn->prepare("SELECT question_id FROM test_questions WHERE test_session = ? AND section = ? ORDER BY question_order");
        $stmt->bind_param("ss", $_SESSION['test_session'], $section);
        $stmt->execute();
        $res = $stmt->get_result();
        $questions = $res->fetch_all(MYSQLI_ASSOC);

        // helper to get correct answer key from DB
        function getCorrectKey($conn, $qid, $sec)
        {
            $table = '';
            if ($sec == 'listening')
                $table = 'soal_listening';
            elseif ($sec == 'structure')
                $table = 'soal_structure';
            elseif ($sec == 'reading')
                $table = 'soal_reading';

            $stmt = $conn->prepare("SELECT jawaban_benar FROM $table WHERE id_soal = ?");
            $stmt->bind_param("i", $qid);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0)
                return $res->fetch_assoc()['jawaban_benar'];
            return 'A'; // fallsafe
        }

        $cnt = 0;
        foreach ($questions as $q) {
            $qid = $q['question_id'];
            $correct_key = getCorrectKey($conn, $qid, $section);
            $options = ['A', 'B', 'C', 'D'];

            // Determine if we should answer correctly
            // Simple pattern: Every 3rd question is correct? Or random?
            // User asked "number with 1/3 correct answers". 
            // Let's do a probabilistic approach or strict counter.
            // Strict counter ensures exactly 1/3 (or close).

            $cnt++;
            if ($cnt % 3 == 0) {
                $ans = $correct_key;
            } else {
                // Pick wrong answer
                $wrong_opts = array_diff($options, [$correct_key]);
                $ans = $wrong_opts[array_rand($wrong_opts)];
            }

            // Save answer
            saveUserAnswer($_SESSION['user_id'], $_SESSION['test_session'], $qid, $ans);
        }

        // Redirect logic (same as finish)
        $total_qs = getTotalQuestions($_SESSION['test_session'], $section);
        // We simulate finishing the section
        if ($test_type == 'trial') {
            header("Location: result.php?type=trial&section=$section");
        } else {
            if ($section == 'listening') {
                $_SESSION['section_start_time'] = time();
                header("Location: test.php?section=structure&q=1&type=exam");
            } elseif ($section == 'structure') {
                $_SESSION['section_start_time'] = time();
                header("Location: test.php?section=reading&q=1&type=exam");
            } else {
                header("Location: result.php?type=exam");
            }
        }
        exit();
    }

    $answer = $_POST['answer'];
    $question_id = $_POST['question_id'];
    $section_type = $_POST['section'];

    $stmt = $conn->prepare("INSERT INTO jawaban_user (id_user, id_soal, jawaban, section, test_session, test_type) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE jawaban = VALUES(jawaban)");
    $stmt->bind_param("iissss", $_SESSION['user_id'], $question_id, $answer, $section_type, $_SESSION['test_session'], $_SESSION['test_type']);
    $stmt->execute();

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
            <?php for ($i = 1; $i <= $total_questions; $i++):
                $status_class = '';
                if ($i == $question_num) {
                    $status_class = 'active';
                } elseif (isset($progress_map[$i]) && $progress_map[$i]) {
                    $status_class = 'answered';
                }

                // Allow navigation in Trial mode or if question is already answered (optional, strict Exam rules usually forbid random jumping but let's allow jumping if previously visited or linear? 
                // Strict exam: must answer to proceed. But previous questions usually reviewable. 
                // Let's allow clicking any question for now in Trial, but maybe restrict in Exam?
                // For now, let's just make them links.
            
                $link = "test.php?section=$section&q=$i&type=$test_type";
                // If exam, prevent skipping ahead too wildly?
                // The PHP checkSectionCompleted logic handles strict flows. 
                // Let's just output the link. The user is on q 10, wants to check q 1. That should be fine.
                ?>
                <a href="<?php echo $link; ?>" class="q-node <?php echo $status_class; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>

        <!-- Skip Section Button (Testing Only) -->
        <div class="mt-4 pt-3 border-top">
            <form method="POST" onsubmit="return confirm('Are you sure you want to skip this section? This will auto-fill answers with ~33% accuracy.');">
                <input type="hidden" name="question_id" value="<?php echo $question['id_soal']; ?>">
                <input type="hidden" name="section" value="<?php echo $section; ?>">
                <input type="hidden" name="skip_section" value="1">
                <button type="submit" class="btn btn-warning w-100 btn-sm">
                    <i class="fas fa-forward me-2"></i> Skip Section (Test)
                </button>
            </form>
        </div>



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
                                            Questions for this audio:
                                            <?php
                                            $q_nums = array_column($audio_questions, 'question_order');
                                            echo min($q_nums) . ' - ' . max($q_nums);
                                            ?>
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
                                <input type="radio" name="answer" value="<?php echo $opt; ?>" class="d-none" required <?php echo $is_selected ? 'checked' : ''; ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="actions">
                        <a href="<?php echo $question_num > 1 ? "test.php?section=$section&q=" . ($question_num - 1) . "&type=$test_type" : '#'; ?>"
                            class="btn btn-primary-outline btn-prev <?php echo $question_num == 1 ? 'disabled' : ''; ?>"
                            <?php echo $question_num == 1 ? 'style="opacity:0.5; pointer-events:none;"' : ''; ?>>
                            <i class="fas fa-arrow-left me-2"></i> Previous
                        </a>

                        <button type="submit" class="btn btn-primary btn-next shadow-lg">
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

        // Option Selection
        function selectOption(val) {
            // Remove selected class
            document.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
            // Add to clicked
            const clicked = document.querySelector(`.option-item input[value="${val}"]`).closest('.option-item');
            clicked.classList.add('selected');
            // Check radio
            document.querySelector(`input[value="${val}"]`).checked = true;
        }
    </script>
</body>

</html>