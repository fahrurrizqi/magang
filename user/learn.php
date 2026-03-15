<?php
/**
 * Learn Mode - Interactive learning with instant feedback per question
 * Supports: skill-based practice, spaced repetition, audio replay
 */
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';
require_once '../includes/skill_taxonomy.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$section = $_GET['section'] ?? 'listening';
$skill = $_GET['skill'] ?? null;
$mode = $_GET['mode'] ?? 'practice'; // practice, weak
$question_num = max(1, (int)($_GET['q'] ?? 1));
$start_new = $_GET['start'] ?? 0;

// Validate section
if (!in_array($section, ['listening', 'structure', 'reading'])) {
    $section = 'listening';
}

// Handle starting a new learn session
if ($start_new) {
    // Clear previous learn session
    unset($_SESSION['learn_session']);
    
    $_SESSION['learn_session'] = 'learn_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
    $_SESSION['learn_section'] = $section;
    $_SESSION['learn_skill'] = $skill;
    $_SESSION['learn_mode'] = $mode;

    if ($mode === 'weak') {
        $has_questions = generateWeakPracticeQuestions($_SESSION['learn_session'], $_SESSION['user_id'], $section);
        if (!$has_questions) {
            // Fallback to random
            generateSkillPracticeQuestions($_SESSION['learn_session'], $_SESSION['user_id'], $section, $skill, 15);
        }
    } else {
        generateSkillPracticeQuestions($_SESSION['learn_session'], $_SESSION['user_id'], $section, $skill, 15);
    }

    header("Location: learn.php?section=$section&q=1" . ($skill ? "&skill=$skill" : "") . "&mode=$mode");
    exit();
}

if (!isset($_SESSION['learn_session'])) {
    header("Location: practice.php");
    exit();
}

$learn_session = $_SESSION['learn_session'];

// Get question
$question = getRandomizedQuestion($learn_session, $section, $question_num);
if (!$question) {
    // No more questions - show summary
    $show_summary = true;
} else {
    $show_summary = false;
}

$total_questions = getTotalQuestions($learn_session, $section);
if ($total_questions === 0) {
    header("Location: practice.php?msg=no_questions");
    exit();
}

// Handle answer submission via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answer'])) {
    header('Content-Type: application/json');
    
    $answer = strtoupper(trim($_POST['answer']));
    $qid = (int)$_POST['question_id'];
    $sec = $_POST['section'] ?? $section;
    
    // Get correct answer
    $table_map = ['listening' => 'soal_listening', 'structure' => 'soal_structure', 'reading' => 'soal_reading'];
    $table = $table_map[$sec];
    $stmt = $conn->prepare("SELECT jawaban_benar, explanation FROM $table WHERE id_soal = ?");
    $stmt->bind_param("i", $qid);
    $stmt->execute();
    $q_data = $stmt->get_result()->fetch_assoc();
    
    $correct = strtoupper(trim($q_data['jawaban_benar'] ?? ''));
    $is_correct = ($answer === $correct);
    
    // Save answer
    saveUserAnswer($_SESSION['user_id'], $learn_session, $qid, $answer, $sec, 'learn');
    
    // Update spaced repetition
    updateWeakQuestion($_SESSION['user_id'], $qid, $sec, $is_correct);
    
    echo json_encode([
        'success' => true,
        'is_correct' => $is_correct,
        'correct_answer' => $correct,
        'explanation' => $q_data['explanation'] ?? null,
        'user_answer' => $answer
    ]);
    exit();
}

// Calculate summary data if showing summary
$summary_data = null;
if ($show_summary || $question_num > $total_questions) {
    $show_summary = true;
    $all_data = getReviewData($_SESSION['user_id'], $learn_session, $section);
    $correct_count = 0;
    $wrong_count = 0;
    $unanswered_count = 0;
    foreach ($all_data as $d) {
        $ua = strtoupper(trim($d['user_answer'] ?? ''));
        $ca = strtoupper(trim($d['correct_answer'] ?? ''));
        if (empty($ua)) $unanswered_count++;
        elseif ($ua === $ca) $correct_count++;
        else $wrong_count++;
    }
    $summary_data = [
        'total' => count($all_data),
        'correct' => $correct_count,
        'wrong' => $wrong_count,
        'unanswered' => $unanswered_count,
        'percentage' => count($all_data) > 0 ? round($correct_count / count($all_data) * 100) : 0
    ];
}

// Fetch audio for listening
$audio = null;
if (!$show_summary && $section === 'listening' && isset($question['id_audio'])) {
    $stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
    $stmt->bind_param("i", $question['id_audio']);
    $stmt->execute();
    $audio = $stmt->get_result()->fetch_assoc();
}

// Fetch passage for reading
$passage = null;
if (!$show_summary && $section === 'reading' && isset($question['id_teks'])) {
    $stmt = $conn->prepare("SELECT * FROM teks_bacaan WHERE id_teks = ?");
    $stmt->bind_param("i", $question['id_teks']);
    $stmt->execute();
    $passage = $stmt->get_result()->fetch_assoc();
}

$section_titles = [
    'listening' => 'Listening',
    'structure' => 'Structure',
    'reading' => 'Reading'
];

$skill_label = '';
if ($skill) {
    $skill_label = getSkillLabel($section, $skill);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learn Mode - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background: #f8fafc; min-height: 100vh; }
        .learn-container { max-width: 800px; margin: 0 auto; padding: 2rem 1.5rem; }

        .learn-header {
            background: linear-gradient(135deg, #1e40af, #3b82f6); color: white;
            padding: 1.5rem 2rem; border-radius: 16px; margin-bottom: 2rem;
            display: flex; justify-content: space-between; align-items: center;
        }
        .learn-header h2 { margin: 0; font-size: 1.25rem; }
        .progress-pill {
            background: rgba(255,255,255,0.2); padding: 0.4rem 1rem; border-radius: 20px;
            font-size: 0.85rem; font-weight: 600;
        }

        .progress-bar-track {
            background: #e2e8f0; border-radius: 10px; height: 6px; margin-bottom: 2rem; overflow: hidden;
        }
        .progress-bar-fill {
            background: linear-gradient(90deg, #3b82f6, #1e40af); height: 100%; border-radius: 10px;
            transition: width 0.5s ease;
        }

        .question-card {
            background: white; padding: 2rem; border-radius: 16px; border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .question-text { font-size: 1.15rem; font-weight: 500; color: #1e293b; line-height: 1.6; margin-bottom: 1.5rem; }

        .option-item {
            display: flex; align-items: center; padding: 1.15rem 1.25rem; border: 2px solid #e2e8f0;
            border-radius: 12px; margin-bottom: 0.75rem; cursor: pointer; transition: all 0.2s; position: relative;
        }
        .option-item:hover:not(.disabled) { border-color: #93c5fd; background: #f8fafc; transform: translateX(4px); }
        .option-item.selected { border-color: #3b82f6; background: #eff6ff; }
        .option-item.correct { border-color: #22c55e; background: #f0fdf4; }
        .option-item.wrong { border-color: #ef4444; background: #fef2f2; }
        .option-item.disabled { cursor: default; opacity: 0.85; }
        .option-item.disabled:hover { transform: none; }
        .option-marker {
            width: 28px; height: 28px; border-radius: 50%; border: 2px solid #cbd5e1; margin-right: 1rem;
            flex-shrink: 0; display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 0.85rem; color: #64748b; transition: all 0.2s;
        }
        .option-item.selected .option-marker { border-color: #3b82f6; background: #3b82f6; color: white; }
        .option-item.correct .option-marker { border-color: #22c55e; background: #22c55e; color: white; }
        .option-item.wrong .option-marker { border-color: #ef4444; background: #ef4444; color: white; }

        .feedback-box {
            padding: 1.25rem; border-radius: 12px; margin-top: 1.5rem; display: none;
            animation: fadeIn 0.3s ease;
        }
        .feedback-box.show { display: block; }
        .feedback-correct { background: #dcfce7; border: 1px solid #86efac; color: #166534; }
        .feedback-wrong { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; }
        .feedback-box h5 { margin: 0 0 0.5rem; font-size: 1rem; }
        .feedback-box p { margin: 0; line-height: 1.6; }

        .explanation-section {
            background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 1.25rem;
            margin-top: 1rem; display: none; animation: fadeIn 0.3s ease;
        }
        .explanation-section.show { display: block; }

        .btn-next-q {
            display: none; margin-top: 1.5rem; padding: 1rem 2rem; background: #1e40af; color: white;
            border: none; border-radius: 12px; font-weight: 600; font-size: 1rem; cursor: pointer;
            width: 100%; transition: background 0.2s; animation: fadeIn 0.3s ease;
        }
        .btn-next-q.show { display: block; }
        .btn-next-q:hover { background: #1d4ed8; }

        .audio-box {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem;
            margin-bottom: 1.5rem;
        }
        .speed-controls { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
        .speed-btn {
            padding: 0.25rem 0.65rem; border-radius: 16px; border: 1px solid #e2e8f0;
            background: white; font-size: 0.75rem; font-weight: 600; cursor: pointer; transition: all 0.2s;
        }
        .speed-btn.active { background: #1e40af; color: white; border-color: #1e40af; }

        .passage-box {
            background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 1.5rem;
            margin-bottom: 1.5rem; max-height: 300px; overflow-y: auto; line-height: 1.8;
        }

        /* Summary */
        .summary-card {
            background: white; border-radius: 20px; padding: 2.5rem; text-align: center;
            border: 1px solid #e2e8f0; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        .summary-score { font-size: 4rem; font-weight: 800; color: #1e40af; }
        .summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin: 2rem 0; }
        .summary-stat {
            background: #f8fafc; border-radius: 12px; padding: 1rem; border: 1px solid #e2e8f0;
        }
        .summary-stat .num { font-size: 1.5rem; font-weight: 700; }
        .summary-stat .lbl { font-size: 0.75rem; color: #64748b; text-transform: uppercase; }

        .btn-group-summary { display: flex; gap: 1rem; flex-wrap: wrap; }
        .btn-sum {
            flex: 1; padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid #e2e8f0;
            background: white; color: #374151; font-weight: 600; text-decoration: none;
            text-align: center; transition: all 0.2s; min-width: 140px;
        }
        .btn-sum:hover { background: #f1f5f9; border-color: #94a3b8; }
        .btn-sum.primary { background: #1e40af; color: white; border-color: #1e40af; }
        .btn-sum.primary:hover { background: #1d4ed8; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="tg-body">
    <!-- Navbar -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>
            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="practice.php" class="active"><i class="fas fa-brain"></i> Practice</a></li>
            </ul>
        </div>
    </nav>

    <div class="tg-main with-hero" style="margin-top: 48px;">

        <?php if ($show_summary): ?>
            <!-- Summary Screen -->
            <div class="summary-card">
                <div style="font-size:3rem; margin-bottom:0.5rem;">
                    <?php echo $summary_data['percentage'] >= 80 ? '🎉' : ($summary_data['percentage'] >= 50 ? '👍' : '💪'); ?>
                </div>
                <h2 style="margin-bottom:0.25rem;">Practice Complete!</h2>
                <p style="color:#64748b; margin-bottom:1rem;">
                    <?php echo ($section_titles[$section] ?? ucfirst($section)); ?>
                    <?php echo $skill_label ? " — $skill_label" : ''; ?>
                </p>
                <div class="summary-score"><?php echo $summary_data['percentage']; ?>%</div>
                <p style="color:#64748b;">Accuracy</p>

                <div class="summary-grid">
                    <div class="summary-stat">
                        <div class="num" style="color:#22c55e;"><?php echo $summary_data['correct']; ?></div>
                        <div class="lbl">Correct</div>
                    </div>
                    <div class="summary-stat">
                        <div class="num" style="color:#ef4444;"><?php echo $summary_data['wrong']; ?></div>
                        <div class="lbl">Wrong</div>
                    </div>
                    <div class="summary-stat">
                        <div class="num"><?php echo $summary_data['total']; ?></div>
                        <div class="lbl">Total</div>
                    </div>
                </div>

                <div class="btn-group-summary">
                    <a href="learn.php?section=<?php echo $section; ?>&start=1<?php echo $skill ? '&skill='.$skill : ''; ?>&mode=<?php echo $mode; ?>"
                       class="btn-sum primary"><i class="fas fa-redo"></i> Practice Again</a>
                    <a href="practice.php" class="btn-sum"><i class="fas fa-th-large"></i> All Skills</a>
                    <a href="index.php" class="btn-sum"><i class="fas fa-home"></i> Dashboard</a>
                </div>
            </div>

        <?php else: ?>
            <!-- Learn Header -->
            <div class="learn-header">
                <div>
                    <h2><i class="fas fa-brain me-2"></i>Learn Mode</h2>
                    <div style="font-size:0.85rem; opacity:0.9; margin-top:0.25rem;">
                        <?php echo ($section_titles[$section] ?? ucfirst($section)); ?>
                        <?php echo $skill_label ? " — $skill_label" : ''; ?>
                    </div>
                </div>
                <div class="progress-pill">
                    <?php echo $question_num; ?> / <?php echo $total_questions; ?>
                </div>
            </div>

            <div class="progress-bar-track">
                <div class="progress-bar-fill" style="width: <?php echo ($question_num / $total_questions) * 100; ?>%"></div>
            </div>

            <!-- Audio Player -->
            <?php if ($audio && !empty($audio['file_path'])): ?>
                <div class="audio-box">
                    <div style="font-weight:600; margin-bottom:0.5rem;">
                        <i class="fas fa-headphones text-primary"></i>
                        <?php echo htmlspecialchars($audio['judul'] ?? 'Audio'); ?>
                    </div>
                    <?php if (str_contains($audio['file_path'], 'soundcloud.com')): ?>
                        <iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=<?php echo urlencode($audio['file_path']); ?>&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false"></iframe>
                    <?php else: ?>
                        <audio controls id="audioPlayer" style="width:100%;">
                            <source src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>" type="audio/mpeg">
                        </audio>
                        <div class="speed-controls">
                            <span style="font-size:0.75rem; color:#64748b; align-self:center;">Speed:</span>
                            <?php foreach ([0.5, 0.75, 1, 1.25, 1.5, 2] as $sp): ?>
                                <button class="speed-btn <?php echo $sp == 1 ? 'active' : ''; ?>"
                                        onclick="setSpeed(<?php echo $sp; ?>, this)"><?php echo $sp; ?>x</button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Reading Passage -->
            <?php if ($passage): ?>
                <div class="passage-box">
                    <h6 style="color:#92400e; font-weight:700; margin-bottom:0.5rem;">
                        <?php echo htmlspecialchars($passage['judul'] ?? 'Reading Passage'); ?>
                    </h6>
                    <?php echo nl2br(htmlspecialchars($passage['isi_teks'] ?? '')); ?>
                </div>
            <?php endif; ?>

            <!-- Question Card -->
            <div class="question-card">
                <div style="font-size:0.8rem; color:#3b82f6; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:0.75rem;">
                    Question <?php echo $question_num; ?>
                </div>
                <p class="question-text"><?php echo html_entity_decode($question['pertanyaan']); ?></p>

                <div id="optionsList">
                    <?php
                    $opts = ['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'];
                    foreach ($opts as $letter => $key):
                    ?>
                        <div class="option-item" data-letter="<?php echo $letter; ?>" onclick="selectOption(this, '<?php echo $letter; ?>')">
                            <div class="option-marker"><?php echo $letter; ?></div>
                            <div style="flex:1"><?php echo htmlspecialchars($question[$key] ?? ''); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Feedback -->
                <div id="feedbackCorrect" class="feedback-box feedback-correct">
                    <h5><i class="fas fa-check-circle me-2"></i>Correct! 🎉</h5>
                    <p>Great job! You got it right.</p>
                </div>
                <div id="feedbackWrong" class="feedback-box feedback-wrong">
                    <h5><i class="fas fa-times-circle me-2"></i>Incorrect</h5>
                    <p>The correct answer is <strong id="correctAnswerSpan"></strong>.</p>
                </div>

                <!-- Explanation -->
                <div id="explanationSection" class="explanation-section">
                    <h6 style="color:#1e40af; margin-bottom:0.5rem;"><i class="fas fa-lightbulb me-2"></i>Explanation</h6>
                    <p id="explanationText" style="margin:0; color:#374151; line-height:1.7;"></p>
                </div>

                <!-- Next Button -->
                <button id="nextBtn" class="btn-next-q" onclick="goNext()">
                    <?php echo $question_num < $total_questions ? 'Next Question <i class="fas fa-arrow-right ms-2"></i>' : 'View Summary <i class="fas fa-flag-checkered ms-2"></i>'; ?>
                </button>
            </div>

            <div style="text-align:center; margin-top:1rem;">
                <a href="practice.php" style="color:#64748b; text-decoration:none; font-size:0.9rem;">
                    <i class="fas fa-arrow-left me-1"></i> Exit Learn Mode
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let answered = false;

        function selectOption(el, letter) {
            if (answered) return;
            answered = true;

            // Visual selection
            el.classList.add('selected');
            document.querySelectorAll('.option-item').forEach(o => o.classList.add('disabled'));

            // Submit answer via AJAX
            fetch('learn.php?section=<?php echo $section; ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `answer=${letter}&question_id=<?php echo $question['id_soal'] ?? 0; ?>&section=<?php echo $section; ?>`
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;

                // Highlight options
                document.querySelectorAll('.option-item').forEach(o => {
                    const l = o.dataset.letter;
                    if (l === data.correct_answer) o.classList.add('correct');
                    if (l === letter && !data.is_correct) o.classList.add('wrong');
                });

                // Show feedback
                if (data.is_correct) {
                    document.getElementById('feedbackCorrect').classList.add('show');
                } else {
                    document.getElementById('correctAnswerSpan').textContent = data.correct_answer;
                    document.getElementById('feedbackWrong').classList.add('show');
                }

                // Show explanation
                if (data.explanation) {
                    document.getElementById('explanationText').textContent = data.explanation;
                    document.getElementById('explanationSection').classList.add('show');
                }

                // Show next button
                document.getElementById('nextBtn').classList.add('show');
            });
        }

        function goNext() {
            <?php if ($question_num < $total_questions): ?>
                window.location.href = 'learn.php?section=<?php echo $section; ?>&q=<?php echo $question_num + 1; ?><?php echo $skill ? "&skill=$skill" : ""; ?>&mode=<?php echo $mode; ?>';
            <?php else: ?>
                window.location.href = 'learn.php?section=<?php echo $section; ?>&q=<?php echo $total_questions + 1; ?><?php echo $skill ? "&skill=$skill" : ""; ?>&mode=<?php echo $mode; ?>';
            <?php endif; ?>
        }

        function setSpeed(speed, btn) {
            const audio = document.getElementById('audioPlayer');
            if (audio) audio.playbackRate = speed;
            document.querySelectorAll('.speed-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        // Navbar scroll
        window.addEventListener('scroll', () => {
            document.getElementById('tgNavbar')?.classList.toggle('scrolled', window.scrollY > 30);
        });
    </script>
</body>
</html>
