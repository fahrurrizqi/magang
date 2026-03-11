<?php
/**
 * Review Mode - Review answers after test completion
 * Shows correct/wrong answers, explanations, audio replay, passage display
 */
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$test_session = $_GET['session'] ?? null;
$section = $_GET['section'] ?? 'listening';
$question_num = max(1, (int)($_GET['q'] ?? 1));

if (!$test_session) {
    header("Location: index.php");
    exit();
}

// Verify this test belongs to user
$session_row = getTestSessionRow($test_session, $_SESSION['user_id']);
if (!$session_row) {
    // Also check test_results
    $stmt = $conn->prepare("SELECT id_user FROM test_results WHERE test_session = ? AND id_user = ?");
    $stmt->bind_param("si", $test_session, $_SESSION['user_id']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        header("Location: index.php");
        exit();
    }
}

// Get all review data for the section
$review_data = getReviewData($_SESSION['user_id'], $test_session, $section);
$total_questions = count($review_data);

if ($total_questions === 0) {
    header("Location: result.php?session=" . urlencode($test_session));
    exit();
}

// Clamp question number
$question_num = min($question_num, $total_questions);
$current = $review_data[$question_num - 1];

$user_answer = strtoupper(trim($current['user_answer'] ?? ''));
$correct_answer = strtoupper(trim($current['correct_answer'] ?? ''));
$is_correct = ($user_answer === $correct_answer);
$is_unanswered = empty($user_answer);

// Count correct/wrong
$total_correct = 0;
$total_wrong = 0;
$total_unanswered = 0;
foreach ($review_data as $rd) {
    $ua = strtoupper(trim($rd['user_answer'] ?? ''));
    $ca = strtoupper(trim($rd['correct_answer'] ?? ''));
    if (empty($ua)) $total_unanswered++;
    elseif ($ua === $ca) $total_correct++;
    else $total_wrong++;
}

// Fetch audio for listening
$audio = null;
if ($section === 'listening' && isset($current['id_audio'])) {
    $stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
    $stmt->bind_param("i", $current['id_audio']);
    $stmt->execute();
    $audio = $stmt->get_result()->fetch_assoc();
}

// Fetch passage for reading
$passage = null;
if ($section === 'reading' && isset($current['id_teks'])) {
    $stmt = $conn->prepare("SELECT * FROM teks_bacaan WHERE id_teks = ?");
    $stmt->bind_param("i", $current['id_teks']);
    $stmt->execute();
    $passage = $stmt->get_result()->fetch_assoc();
}

$section_titles = [
    'listening' => 'Listening Comprehension',
    'structure' => 'Structure & Written Expression',
    'reading' => 'Reading Comprehension'
];

// Available sections for this test
$available_sections = [];
foreach (['listening', 'structure', 'reading'] as $sec) {
    $cnt = count(getReviewData($_SESSION['user_id'], $test_session, $sec));
    if ($cnt > 0) $available_sections[$sec] = $cnt;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Answers - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background: #f8fafc; height: 100vh; overflow: hidden; display: flex; }

        .sidebar {
            width: 340px; background: white; border-right: 1px solid #e2e8f0;
            display: flex; flex-direction: column; padding: 1.5rem; overflow-y: auto; flex-shrink: 0;
        }

        .main-content { flex: 1; padding: 2rem; overflow-y: auto; }

        .stats-bar {
            background: linear-gradient(135deg, #1e40af, #3b82f6); color: white;
            padding: 1.25rem; border-radius: 16px; margin-bottom: 1.5rem; text-align: center;
        }
        .stats-row { display: flex; justify-content: center; gap: 1.5rem; margin-top: 0.75rem; }
        .stat-item { text-align: center; }
        .stat-num { font-size: 1.5rem; font-weight: 700; }
        .stat-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.8; }

        .section-tabs {
            display: flex; gap: 0.5rem; margin-bottom: 1.5rem;
        }
        .section-tab {
            flex: 1; padding: 0.6rem; border-radius: 10px; text-align: center; font-size: 0.8rem;
            font-weight: 600; text-decoration: none; color: #64748b; background: #f1f5f9;
            border: 1px solid #e2e8f0; transition: all 0.2s;
        }
        .section-tab.active { background: #1e40af; color: white; border-color: #1e40af; }
        .section-tab:hover:not(.active) { background: #e2e8f0; }

        .map-header {
            font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;
            font-weight: 600; margin-bottom: 0.75rem; display: flex; justify-content: space-between;
        }
        .question-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 0.4rem; }
        .q-node {
            aspect-ratio: 1; border-radius: 8px; display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 0.85rem; font-weight: 500; text-decoration: none; transition: all 0.2s;
            border: 2px solid transparent;
        }
        .q-node.correct { background: #dcfce7; color: #166534; border-color: #86efac; }
        .q-node.wrong { background: #fef2f2; color: #991b1b; border-color: #fca5a5; }
        .q-node.unanswered { background: #f1f5f9; color: #94a3b8; border-color: #cbd5e1; }
        .q-node.active { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.5); transform: scale(1.1); }
        .q-node:hover { transform: translateY(-2px); }

        .question-card {
            background: white; padding: 2rem; border-radius: 16px; border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 1.5rem;
        }

        .result-banner {
            padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex;
            align-items: center; gap: 1rem; font-weight: 600;
        }
        .result-banner.correct { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .result-banner.wrong { background: #fef2f2; color: #991b1b; border: 1px solid #fca5a5; }
        .result-banner.unanswered { background: #fefce8; color: #854d0e; border: 1px solid #fde047; }
        .result-banner i { font-size: 1.5rem; }

        .option-item {
            display: flex; align-items: center; padding: 1rem 1.25rem; border: 2px solid #e2e8f0;
            border-radius: 12px; margin-bottom: 0.75rem; position: relative; transition: all 0.2s;
        }
        .option-item.is-correct { border-color: #22c55e; background: #f0fdf4; }
        .option-item.is-wrong { border-color: #ef4444; background: #fef2f2; }
        .option-marker {
            width: 28px; height: 28px; border-radius: 50%; border: 2px solid #cbd5e1; margin-right: 1rem;
            flex-shrink: 0; display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 0.85rem; color: #64748b;
        }
        .option-item.is-correct .option-marker { border-color: #22c55e; background: #22c55e; color: white; }
        .option-item.is-wrong .option-marker { border-color: #ef4444; background: #ef4444; color: white; }
        .option-tag {
            margin-left: auto; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.6rem;
            border-radius: 6px; white-space: nowrap;
        }
        .tag-correct { background: #dcfce7; color: #166534; }
        .tag-your { background: #fef2f2; color: #991b1b; }

        .explanation-box {
            background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 1.25rem;
            margin-top: 1rem;
        }
        .explanation-box h6 { color: #1e40af; margin-bottom: 0.5rem; }

        .audio-player-review {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem;
            margin-bottom: 1rem;
        }
        .speed-controls { display: flex; gap: 0.5rem; margin-top: 0.75rem; flex-wrap: wrap; }
        .speed-btn {
            padding: 0.3rem 0.75rem; border-radius: 20px; border: 1px solid #e2e8f0;
            background: white; font-size: 0.8rem; font-weight: 600; cursor: pointer; transition: all 0.2s;
        }
        .speed-btn.active { background: #1e40af; color: white; border-color: #1e40af; }
        .speed-btn:hover:not(.active) { background: #f1f5f9; }

        .passage-box {
            background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 1.5rem;
            margin-bottom: 1rem; max-height: 300px; overflow-y: auto; line-height: 1.8;
        }

        .nav-buttons { display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; }
        .btn-nav {
            padding: 0.75rem 1.5rem; border-radius: 10px; border: 1px solid #e2e8f0;
            background: white; color: #374151; font-weight: 600; text-decoration: none;
            transition: all 0.2s; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;
        }
        .btn-nav:hover { background: #f1f5f9; border-color: #94a3b8; }
        .btn-nav.primary { background: #1e40af; color: white; border-color: #1e40af; }
        .btn-nav.primary:hover { background: #1d4ed8; }

        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; overflow: auto; }
            .sidebar { width: 100%; max-height: 40vh; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <a href="result.php?session=<?php echo urlencode($test_session); ?>" style="text-decoration:none; color:#1e40af; font-weight:600; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;">
            <i class="fas fa-arrow-left"></i> Back to Results
        </a>

        <div class="stats-bar">
            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1px; opacity:0.9;">Review Mode</div>
            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-num" style="color:#86efac;"><?php echo $total_correct; ?></div>
                    <div class="stat-label">Correct</div>
                </div>
                <div class="stat-item">
                    <div class="stat-num" style="color:#fca5a5;"><?php echo $total_wrong; ?></div>
                    <div class="stat-label">Wrong</div>
                </div>
                <div class="stat-item">
                    <div class="stat-num" style="color:#fde047;"><?php echo $total_unanswered; ?></div>
                    <div class="stat-label">Skipped</div>
                </div>
            </div>
        </div>

        <div class="section-tabs">
            <?php foreach ($available_sections as $sec => $cnt): ?>
                <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=<?php echo $sec; ?>&q=1"
                   class="section-tab <?php echo $sec === $section ? 'active' : ''; ?>">
                    <?php echo ucfirst(substr($sec, 0, 4)); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="map-header">
            <span>Question Map</span>
            <span style="font-size:0.75rem"><?php echo $question_num; ?>/<?php echo $total_questions; ?></span>
        </div>
        <div class="question-grid">
            <?php foreach ($review_data as $i => $rd):
                $ua = strtoupper(trim($rd['user_answer'] ?? ''));
                $ca = strtoupper(trim($rd['correct_answer'] ?? ''));
                $cls = empty($ua) ? 'unanswered' : ($ua === $ca ? 'correct' : 'wrong');
                if (($i + 1) == $question_num) $cls .= ' active';
            ?>
                <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=<?php echo $section; ?>&q=<?php echo $i+1; ?>"
                   class="q-node <?php echo $cls; ?>"><?php echo $i+1; ?></a>
            <?php endforeach; ?>
        </div>
    </aside>

    <main class="main-content">
        <div style="max-width:800px; margin:0 auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                <h2 style="font-size:1.25rem; font-weight:700; color:#1e293b; margin:0;">
                    <?php echo $section_titles[$section] ?? ucfirst($section); ?>
                </h2>
                <span style="background:#eff6ff; color:#1e40af; padding:0.4rem 1rem; border-radius:20px; font-size:0.85rem; font-weight:600;">
                    Question <?php echo $question_num; ?> of <?php echo $total_questions; ?>
                </span>
            </div>

            <!-- Result Banner -->
            <?php if ($is_unanswered): ?>
                <div class="result-banner unanswered">
                    <i class="fas fa-minus-circle"></i> You did not answer this question.
                </div>
            <?php elseif ($is_correct): ?>
                <div class="result-banner correct">
                    <i class="fas fa-check-circle"></i> Correct! You answered <?php echo $user_answer; ?>.
                </div>
            <?php else: ?>
                <div class="result-banner wrong">
                    <i class="fas fa-times-circle"></i> Incorrect. You answered <?php echo $user_answer; ?>, correct answer is <?php echo $correct_answer; ?>.
                </div>
            <?php endif; ?>

            <!-- Audio Player (Listening) -->
            <?php if ($section === 'listening' && $audio && !empty($audio['file_path'])): ?>
                <div class="audio-player-review">
                    <div style="font-weight:600; margin-bottom:0.5rem;">
                        <i class="fas fa-headphones text-primary"></i>
                        <?php echo htmlspecialchars($audio['judul']); ?>
                    </div>
                    <?php if (str_contains($audio['file_path'], 'soundcloud.com')): ?>
                        <iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" src="https://w.soundcloud.com/player/?url=<?php echo urlencode($audio['file_path']); ?>&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false"></iframe>
                    <?php else: ?>
                        <audio controls id="audioPlayer" style="width:100%; border-radius:8px;">
                            <source src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>" type="audio/mpeg">
                        </audio>
                        <div class="speed-controls">
                            <span style="font-size:0.8rem; color:#64748b; font-weight:500; align-self:center;">Speed:</span>
                            <?php foreach ([0.5, 0.75, 1, 1.25, 1.5, 2] as $speed): ?>
                                <button class="speed-btn <?php echo $speed == 1 ? 'active' : ''; ?>"
                                        onclick="setSpeed(<?php echo $speed; ?>, this)"><?php echo $speed; ?>x</button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Reading Passage -->
            <?php if ($section === 'reading' && $passage): ?>
                <div class="passage-box">
                    <h6 style="color:#92400e; font-weight:700; margin-bottom:0.5rem;">
                        <?php echo htmlspecialchars($passage['judul'] ?? 'Reading Passage'); ?>
                    </h6>
                    <?php echo nl2br(htmlspecialchars($passage['isi_teks'] ?? '')); ?>
                </div>
            <?php endif; ?>

            <!-- Question -->
            <div class="question-card">
                <p style="font-size:1.15rem; font-weight:500; color:#1e293b; line-height:1.6; margin-bottom:1.5rem;">
                    <?php echo html_entity_decode($current['pertanyaan']); ?>
                </p>

                <?php
                $options = ['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'];
                foreach ($options as $letter => $key):
                    $opt_class = '';
                    $tag = '';
                    if ($letter === $correct_answer) {
                        $opt_class = 'is-correct';
                        $tag = '<span class="option-tag tag-correct"><i class="fas fa-check me-1"></i>Correct</span>';
                    }
                    if ($letter === $user_answer && !$is_correct) {
                        $opt_class = 'is-wrong';
                        $tag = '<span class="option-tag tag-your"><i class="fas fa-times me-1"></i>Your Answer</span>';
                    }
                    if ($letter === $user_answer && $is_correct) {
                        $tag = '<span class="option-tag tag-correct"><i class="fas fa-check me-1"></i>Your Answer</span>';
                    }
                ?>
                    <div class="option-item <?php echo $opt_class; ?>">
                        <div class="option-marker"><?php echo $letter; ?></div>
                        <div style="flex:1"><?php echo htmlspecialchars($current[$key] ?? ''); ?></div>
                        <?php echo $tag; ?>
                    </div>
                <?php endforeach; ?>

                <!-- Explanation -->
                <?php if (!empty($current['explanation'])): ?>
                    <div class="explanation-box">
                        <h6><i class="fas fa-lightbulb me-2"></i>Explanation</h6>
                        <p style="margin:0; color:#374151; line-height:1.7;"><?php echo nl2br(htmlspecialchars($current['explanation'])); ?></p>
                    </div>
                <?php else: ?>
                    <div class="explanation-box" id="explanationBox" style="display:none;">
                        <h6><i class="fas fa-lightbulb me-2"></i>Explanation</h6>
                        <p id="explanationText" style="margin:0; color:#374151; line-height:1.7;"></p>
                    </div>
                    <button onclick="generateExplanation()" id="genExplBtn"
                            class="btn-nav" style="margin-top:1rem; width:100%; justify-content:center;">
                        <i class="fas fa-robot"></i> Generate AI Explanation
                    </button>
                <?php endif; ?>
            </div>

            <!-- Navigation -->
            <div class="nav-buttons">
                <?php if ($question_num > 1): ?>
                    <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=<?php echo $section; ?>&q=<?php echo $question_num - 1; ?>"
                       class="btn-nav"><i class="fas fa-chevron-left"></i> Previous</a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>

                <?php if ($question_num < $total_questions): ?>
                    <a href="review.php?session=<?php echo urlencode($test_session); ?>&section=<?php echo $section; ?>&q=<?php echo $question_num + 1; ?>"
                       class="btn-nav primary">Next <i class="fas fa-chevron-right"></i></a>
                <?php else: ?>
                    <a href="result.php?session=<?php echo urlencode($test_session); ?>" class="btn-nav primary">
                        <i class="fas fa-flag-checkered"></i> Back to Results
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        function setSpeed(speed, btn) {
            document.getElementById('audioPlayer').playbackRate = speed;
            document.querySelectorAll('.speed-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        }

        function generateExplanation() {
            const btn = document.getElementById('genExplBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

            fetch('ajax_generate_explanation.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'question_id=<?php echo $current['id_soal']; ?>&section=<?php echo $section; ?>'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.explanation) {
                    document.getElementById('explanationText').textContent = data.explanation;
                    document.getElementById('explanationBox').style.display = 'block';
                    btn.style.display = 'none';
                } else {
                    btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ' + (data.error || 'Failed to generate');
                    btn.disabled = false;
                }
            })
            .catch(() => {
                btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error, try again';
                btn.disabled = false;
            });
        }
    </script>
</body>
</html>
