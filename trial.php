<?php
session_start();

// Check if config file exists
if (!file_exists('includes/config.php')) {
    die("Config file not found");
}
require_once 'includes/config.php';

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? "Connection not established"));
}

// Check if settings file exists
if (!file_exists('includes/settings.php')) {
    die("Settings file not found");
}
require_once 'includes/settings.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Check if user is logged in for different experience
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_user = isset($_SESSION['role']) && $_SESSION['role'] === 'student';

// Initialize variables with hardcoded sample data (User Request)
$sample_listening = [
    [
        'pertanyaan' => "What is the main topic of today's lecture?",
        'opsi_a' => "The struggle for independence in Indonesia",
        'opsi_b' => "The history of the Dutch colony",
        'opsi_c' => "The Indonesian national flag",
        'opsi_d' => "The importance of cultural performances",
        'jawaban_benar' => "A"
    ],
    [
        'pertanyaan' => "What is the name of the national flag of Indonesia?",
        'opsi_a' => "Sang Saka Merah Putih",
        'opsi_b' => "The Indonesian Flag",
        'opsi_c' => "The Red and White Flag",
        'opsi_d' => "The Flag of Independence",
        'jawaban_benar' => "A"
    ],
    [
        'pertanyaan' => "How do scientists believe the butterflies navigate?",
        'opsi_a' => "By following other insects.",
        'opsi_b' => "By using the sun and magnetic fields.",
        'opsi_c' => "By memorizing landmarks.",
        'opsi_d' => "By sensing temperature changes.",
        'jawaban_benar' => "B"
    ]
];

$sample_structure = [
    [
        'pertanyaan' => "If I ______ more time, I would have finished the project.",
        'opsi_a' => "have",
        'opsi_b' => "had",
        'opsi_c' => "had had",
        'opsi_d' => "would have",
        'jawaban_benar' => "C"
    ],
    [
        'pertanyaan' => "The <u>movie</u> was <u>so</u> <u>bored</u> that I <u>fell asleep</u>.",
        'opsi_a' => "movie",
        'opsi_b' => "so",
        'opsi_c' => "bored",
        'opsi_d' => "fell asleep",
        'jawaban_benar' => "C"
    ],
    [
        'pertanyaan' => "She <u>has</u> <u>difficulty</u> <u>to understand</u> the <u>complex</u> mathematical concepts.",
        'opsi_a' => "has",
        'opsi_b' => "difficulty",
        'opsi_c' => "to understand",
        'opsi_d' => "complex",
        'jawaban_benar' => "C"
    ]
];

$sample_reading = null;
$sample_audio = null;

// Get sample questions for preview (limited)
try {
    $tables_check = $conn->query("SHOW TABLES LIKE 'soal_reading'");
    if ($tables_check && $tables_check->num_rows > 0) {
        $sample_reading = $conn->query("SELECT sr.id_soal, sr.pertanyaan, sr.opsi_a, sr.opsi_b, sr.opsi_c, sr.opsi_d, sr.jawaban_benar, tb.isi_teks as passage FROM soal_reading sr LEFT JOIN teks_bacaan tb ON sr.id_teks = tb.id_teks ORDER BY RAND() LIMIT 3");
    }

    $tables_check = $conn->query("SHOW TABLES LIKE 'audio_listening'");
    if ($tables_check && $tables_check->num_rows > 0) {
        $sample_audio = $conn->query("SELECT id_audio, judul, file_path FROM audio_listening ORDER BY RAND() LIMIT 1");
    }
} catch (Exception $e) {
    // Continue with empty results
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Free Trial</title>
    <?php echo getFaviconHTML(); ?>
    <meta name="description"
        content="Try our TOEFL ITP practice test for free. Experience all three sections: Listening, Structure, and Reading Comprehension.">
    <meta name="keywords" content="TOEFL trial, free practice test, TOEFL sample questions, English test trial">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>

    <style>
        /* Trial-specific styles */
        .trial-section-card {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-radius: var(--tg-radius);
            padding: 1.75rem;
            transition: all 0.3s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .trial-section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(30,64,175,0.12);
            border-color: var(--tg-blue);
        }
        .trial-section-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            color: #fff;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--tg-blue), var(--tg-blue-light));
        }
        .trial-feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        .trial-feature-item {
            text-align: center;
            padding: 1.5rem 1rem;
            background: var(--tg-surface-alt);
            border: 1px solid var(--tg-border);
            border-radius: var(--tg-radius);
            transition: all 0.2s;
        }
        .trial-feature-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--tg-shadow-md);
        }
        .trial-feature-item i {
            font-size: 2rem;
            color: var(--tg-blue);
            margin-bottom: 0.75rem;
            display: block;
        }
        .trial-feature-item h5 {
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--tg-text);
        }
        .trial-feature-item p {
            font-size: 0.82rem;
            color: var(--tg-text-muted);
            margin: 0;
        }
        .sample-question {
            background: var(--tg-surface-alt);
            border-radius: var(--tg-radius-sm);
            padding: 1.25rem;
            margin-bottom: 0.75rem;
            border-left: 3px solid var(--tg-blue);
        }
        .sample-question h6 {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--tg-blue);
            margin-bottom: 0.5rem;
        }
        .question-options {
            list-style: none;
            padding: 0;
            margin: 0.5rem 0;
            font-size: 0.88rem;
        }
        .question-options li {
            padding: 0.3rem 0;
            color: var(--tg-text);
        }
        .cta-banner {
            background: linear-gradient(135deg, var(--tg-dark) 0%, var(--tg-blue) 100%);
            color: #fff;
            padding: 2.5rem;
            border-radius: 20px;
            text-align: center;
            margin: 2rem 0;
        }
        .cta-banner h3 { color: #fff; margin-bottom: 0.5rem; }
        .cta-banner p { opacity: 0.9; margin-bottom: 1.5rem; }

        /* Modal overrides */
        .modal-header.tg-modal-header {
            background: linear-gradient(135deg, var(--tg-dark), var(--tg-blue));
            color: #fff;
            border-radius: 16px 16px 0 0;
        }
        .modal-content { border-radius: 16px; border: none; overflow: hidden; }
    </style>
</head>

<body class="tg-body">

    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="index.php">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>

            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php">Home</a></li>
                <li class="divider"></li>
                <li><a href="trial.php" class="active">Free Trial</a></li>
                <li class="divider"></li>
                <?php if ($is_logged_in): ?>
                    <?php if ($is_admin): ?>
                        <li><a href="admin/index.php"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i>Admin</a></li>
                    <?php elseif ($is_user): ?>
                        <li><a href="user/index.php"><i class="fas fa-user" style="margin-right:4px"></i>Dashboard</a></li>
                    <?php endif; ?>
                    <li class="divider"></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i>Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login-nav">Login</a></li>
                    <li><a href="register.php" class="btn-purchase">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="hero-icon"><i class="fas fa-flask"></i></div>
            <h1>Try TOEFL ITP for Free!</h1>
            <p>Experience our comprehensive TOEFL Institutional Testing Program platform with sample questions from all three sections.</p>
            <div style="margin-top:1.5rem; display:flex; gap:0.75rem; justify-content:center; flex-wrap:wrap;">
                <a href="#trial-sections" class="btn-tg-primary btn-tg-lg" style="background:rgba(255,255,255,0.15); border:1.5px solid rgba(255,255,255,0.3);">
                    <i class="fas fa-play" style="margin-right:0.4rem"></i> Start Free Trial
                </a>
                <?php if ($is_logged_in): ?>
                    <a href="user/packages.php" class="btn-tg-primary btn-tg-lg">
                        <i class="fas fa-box-open" style="margin-right:0.4rem"></i> View Full Packages
                    </a>
                <?php else: ?>
                    <a href="register.php" class="btn-tg-primary btn-tg-lg">
                        <i class="fas fa-user-plus" style="margin-right:0.4rem"></i> Register for Full Access
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">

        <!-- What's Included -->
        <div class="tg-section tg-animate">
            <div class="tg-text-center tg-mb-lg">
                <div class="tg-section-title" style="justify-content:center">
                    <span class="icon"><i class="fas fa-flask"></i></span>
                    What's Included in This Trial
                </div>
                <p class="tg-text-muted tg-text-sm">Get a taste of our complete TOEFL ITP preparation system</p>
            </div>

            <div class="trial-feature-grid">
                <div class="trial-feature-item">
                    <i class="fas fa-headphones"></i>
                    <h5>Listening Sample</h5>
                    <p>3 sample questions with audio</p>
                </div>
                <div class="trial-feature-item">
                    <i class="fas fa-spell-check"></i>
                    <h5>Structure Sample</h5>
                    <p>3 grammar and structure questions</p>
                </div>
                <div class="trial-feature-item">
                    <i class="fas fa-book-open"></i>
                    <h5>Reading Sample</h5>
                    <p>3 reading comprehension questions</p>
                </div>
                <div class="trial-feature-item">
                    <i class="fas fa-chart-line"></i>
                    <h5>Instant Scoring</h5>
                    <p>See your results immediately</p>
                </div>
            </div>
        </div>

        <!-- Trial Sections -->
        <div id="trial-sections" class="tg-grid-3 tg-animate" style="margin-bottom:1.5rem;">
            <!-- Listening -->
            <div class="trial-section-card">
                <div class="trial-section-icon"><i class="fas fa-headphones"></i></div>
                <h5 style="font-weight:700; margin-bottom:0.5rem;">Listening Comprehension</h5>
                <p class="tg-text-muted tg-text-sm" style="margin-bottom:1rem;">Test your ability to understand spoken English.</p>

                <div style="margin-bottom:1rem;">
                    <small style="font-weight:700; display:block; margin-bottom:0.25rem; font-size:0.8rem;">Audio 1 (For Questions 1-2):</small>
                    <iframe width="100%" height="80" scrolling="no" frameborder="no" allow="autoplay; encrypted-media" src="https://w.soundcloud.com/player/?url=<?php echo urlencode('https://soundcloud.com/johan-194008712/686b16d9f3ea0-1'); ?>&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false&sharing=false&like=false&show_playcount=false&visual=false" style="border-radius:6px; margin-bottom: 0.5rem;"></iframe>

                    <small style="font-weight:700; display:block; margin:0.5rem 0 0.25rem; font-size:0.8rem;">Audio 2 (For Question 3):</small>
                    <iframe width="100%" height="80" scrolling="no" frameborder="no" allow="autoplay; encrypted-media" src="https://w.soundcloud.com/player/?url=<?php echo urlencode('https://soundcloud.com/johan-194008712/686b0ffde803b-2'); ?>&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false&sharing=false&like=false&show_playcount=false&visual=false" style="border-radius:6px;"></iframe>
                </div>

                <div class="tg-mt-auto">
                    <button class="btn-tg-primary tg-w-full" onclick="showSampleQuestions('listening')">
                        <i class="fas fa-eye" style="margin-right:0.4rem"></i> View Sample Questions
                    </button>
                </div>
            </div>

            <!-- Structure -->
            <div class="trial-section-card">
                <div class="trial-section-icon" style="background:linear-gradient(135deg, #d97706, #f59e0b);"><i class="fas fa-spell-check"></i></div>
                <h5 style="font-weight:700; margin-bottom:0.5rem;">Structure & Expression</h5>
                <p class="tg-text-muted tg-text-sm" style="margin-bottom:1rem;">Evaluate your knowledge of English grammar.</p>
                <div style="visibility:hidden; margin-bottom:1rem;">
                    <small style="font-weight:700; display:block;">placeholder</small>
                    <audio controls style="width:100%; height:30px;"></audio>
                    <small style="font-weight:700; display:block; margin-top:0.5rem;">placeholder</small>
                    <audio controls style="width:100%; height:30px;"></audio>
                </div>
                <div class="tg-mt-auto">
                    <button class="btn-tg-primary tg-w-full" onclick="showSampleQuestions('structure')">
                        <i class="fas fa-eye" style="margin-right:0.4rem"></i> View Sample Questions
                    </button>
                </div>
            </div>

            <!-- Reading -->
            <div class="trial-section-card">
                <div class="trial-section-icon" style="background:linear-gradient(135deg, #16a34a, #22c55e);"><i class="fas fa-book-open"></i></div>
                <h5 style="font-weight:700; margin-bottom:0.5rem;">Reading Comprehension</h5>
                <p class="tg-text-muted tg-text-sm" style="margin-bottom:1rem;">Assess your ability to understand written texts.</p>
                <div style="visibility:hidden; margin-bottom:1rem;">
                    <small style="font-weight:700; display:block;">placeholder</small>
                    <audio controls style="width:100%; height:30px;"></audio>
                    <small style="font-weight:700; display:block; margin-top:0.5rem;">placeholder</small>
                    <audio controls style="width:100%; height:30px;"></audio>
                </div>
                <div class="tg-mt-auto">
                    <button class="btn-tg-primary tg-w-full" onclick="showSampleQuestions('reading')">
                        <i class="fas fa-eye" style="margin-right:0.4rem"></i> View Sample Questions
                    </button>
                </div>
            </div>
        </div>

        <!-- Hidden Sample Questions Content -->
        <div id="sampleQuestions" style="display: none;">
            <!-- Listening Samples -->
            <div id="listening-samples" class="sample-section" style="display: none;">
                <h4 style="color: var(--tg-blue);"><i class="fas fa-headphones me-2"></i>Listening Sample Questions</h4>
                <?php if (!empty($sample_listening)): ?>
                    <?php
                    $q_num = 1;
                    foreach ($sample_listening as $question):
                        ?>
                        <div class="sample-question">
                            <h6>Sample Question <?php echo $q_num; ?></h6>
                            <p><strong><?php echo htmlspecialchars($question['pertanyaan']); ?></strong></p>
                            <ul class="question-options">
                                <li>(A) <?php echo htmlspecialchars($question['opsi_a']); ?></li>
                                <li>(B) <?php echo htmlspecialchars($question['opsi_b']); ?></li>
                                <li>(C) <?php echo htmlspecialchars($question['opsi_c']); ?></li>
                                <li>(D) <?php echo htmlspecialchars($question['opsi_d']); ?></li>
                            </ul>
                            <small style="color:#16a34a;"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endforeach;
                    ?>
                <?php else: ?>
                    <div class="tg-alert info">Please register for full access.</div>
                <?php endif; ?>
            </div>

            <!-- Structure Samples -->
            <div id="structure-samples" class="sample-section" style="display: none;">
                <h4 style="color: var(--tg-blue);"><i class="fas fa-spell-check me-2"></i>Structure Sample Questions</h4>
                <?php if (!empty($sample_structure)): ?>
                    <?php
                    $q_num = 1;
                    foreach ($sample_structure as $question):
                        ?>
                        <div class="sample-question">
                            <h6>Sample Question <?php echo $q_num; ?></h6>
                            <p><strong><?php echo $question['pertanyaan']; // Raw output for <u> tags ?></strong></p>
                            <ul class="question-options">
                                <li>(A) <?php echo htmlspecialchars($question['opsi_a']); ?></li>
                                <li>(B) <?php echo htmlspecialchars($question['opsi_b']); ?></li>
                                <li>(C) <?php echo htmlspecialchars($question['opsi_c']); ?></li>
                                <li>(D) <?php echo htmlspecialchars($question['opsi_d']); ?></li>
                            </ul>
                            <small style="color:#16a34a;"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endforeach;
                    ?>
                <?php else: ?>
                    <div class="tg-alert info">Please register for full access.</div>
                <?php endif; ?>
            </div>

            <!-- Reading Samples -->
            <div id="reading-samples" class="sample-section" style="display: none;">
                <h4 style="color: var(--tg-blue);"><i class="fas fa-book-open me-2"></i>Reading Sample Questions</h4>
                <?php if ($sample_reading && $sample_reading->num_rows > 0): ?>
                    <?php
                    $sample_reading->data_seek(0);
                    $q_num = 1;
                    while ($question = $sample_reading->fetch_assoc()):
                        ?>
                        <div class="sample-question">
                            <h6>Sample Question <?php echo $q_num; ?></h6>
                            <?php if (!empty($question['passage'])): ?>
                                <div style="background:#fff; border-left:3px solid var(--tg-blue); padding:0.75rem; margin-bottom:0.75rem; border-radius:6px;">
                                    <strong>Reading Passage:</strong><br>
                                    <?php echo nl2br(htmlspecialchars(substr($question['passage'], 0, 300))); ?>...
                                </div>
                            <?php endif; ?>
                            <p><strong><?php echo htmlspecialchars($question['pertanyaan']); ?></strong></p>
                            <ul class="question-options">
                                <li>(A) <?php echo htmlspecialchars($question['opsi_a']); ?></li>
                                <li>(B) <?php echo htmlspecialchars($question['opsi_b']); ?></li>
                                <li>(C) <?php echo htmlspecialchars($question['opsi_c']); ?></li>
                                <li>(D) <?php echo htmlspecialchars($question['opsi_d']); ?></li>
                            </ul>
                            <small style="color:#16a34a;"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endwhile;
                    ?>
                <?php else: ?>
                    <div class="tg-alert info">Please register for full access.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CTA -->
        <?php if (!$is_logged_in): ?>
            <div class="cta-banner tg-animate">
                <h3><i class="fas fa-rocket" style="margin-right:0.5rem"></i>Ready for the Full Experience?</h3>
                <p class="tg-text-sm">Register now to access complete practice tests, detailed analytics, and practice certificates!</p>
                <a href="register.php" class="btn-tg-primary btn-tg-lg" style="background:rgba(255,255,255,0.15); border:1.5px solid rgba(255,255,255,0.3);">
                    <i class="fas fa-user-plus" style="margin-right:0.4rem"></i> Register Free Account
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Quick Links</h6>
                <a href="index.php">Home</a>
                <a href="trial.php">Free Trial</a>
                <a href="register.php">Register</a>
            </div>
            <div class="tg-footer-col">
                <h6>Sections</h6>
                <a href="#trial-sections">Listening</a>
                <a href="#trial-sections">Structure</a>
                <a href="#trial-sections">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            </div>
        </div>
        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://google.com" target="_blank">Osee Digital</a></span>
        </div>
    </footer>

    <!-- Interactive Quiz Modal -->
    <div class="modal fade" id="sampleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header tg-modal-header">
                    <h5 class="modal-title" id="sampleModalTitle" style="color:#fff;">Sample Questions</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="sampleModalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--tg-border);">
                    <button type="button" class="btn-tg-outline" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn-tg-primary" id="submitQuizBtn" onclick="submitQuiz()" style="display:none;">
                        <i class="fas fa-check-circle" style="margin-right:0.4rem"></i> Submit Answers
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Modal -->
    <div class="modal fade" id="resultModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header tg-modal-header">
                    <h5 class="modal-title" style="color:#fff;"><i class="fas fa-chart-bar" style="margin-right:0.5rem"></i> Trial Result Analysis</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="resultModalBody">
                    <!-- Results will be loaded here -->
                </div>
                <div class="modal-footer" style="border-top: 1px solid var(--tg-border);">
                    <button type="button" class="btn-tg-outline" data-bs-dismiss="modal">Close</button>
                    <?php if (!$is_logged_in): ?>
                        <a href="register.php" class="btn-tg-primary"><i class="fas fa-user-plus" style="margin-right:0.4rem"></i> Register for Full Test</a>
                    <?php else: ?>
                        <a href="user/packages.php" class="btn-tg-primary"><i class="fas fa-box-open" style="margin-right:0.4rem"></i> View Full Packages</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('tgNavbar');
            navbar.classList.toggle('scrolled', window.scrollY > 30);
        });

        // ===== TOEFL ITP CONVERSION TABLES (from test_helper.php) =====
        const listeningTable = {0:24,1:25,2:26,3:27,4:28,5:29,6:30,7:32,8:34,9:35,10:37,11:38,12:39,13:41,14:42,15:43,16:44,17:45,18:46,19:47,20:48,21:49,22:49,23:50,24:51,25:52,26:52,27:53,28:54,29:54,30:55,31:56,32:57,33:57,34:58,35:59,36:60,37:61,38:62,39:63,40:63,41:64,42:65,43:66,44:66,45:67,46:67,47:68,48:68,49:68,50:68};
        const structureTable = {0:20,1:21,2:22,3:23,4:25,5:26,6:27,7:29,8:31,9:33,10:35,11:37,12:38,13:40,14:41,15:42,16:43,17:44,18:45,19:46,20:47,21:48,22:49,23:50,24:51,25:52,26:53,27:54,28:55,29:56,30:57,31:58,32:59,33:60,34:61,35:63,36:65,37:67,38:68,39:68,40:68};
        const readingTable  = {0:21,1:22,2:23,3:23,4:24,5:25,6:26,7:27,8:28,9:28,10:29,11:30,12:31,13:32,14:34,15:35,16:36,17:37,18:38,19:39,20:40,21:41,22:42,23:43,24:43,25:44,26:45,27:46,28:46,29:47,30:48,31:48,32:49,33:50,34:51,35:52,36:52,37:53,38:54,39:54,40:55,41:56,42:57,43:58,44:59,45:60,46:61,47:63,48:64,49:66,50:67};

        // Questions data
        const questions = {
            listening: <?php echo json_encode($sample_listening); ?>,
            structure: <?php echo json_encode($sample_structure); ?>,
            reading: <?php echo json_encode(
                ($sample_reading && $sample_reading->num_rows > 0) 
                    ? (function() use ($sample_reading) { 
                        $sample_reading->data_seek(0); 
                        $arr = []; 
                        while($r = $sample_reading->fetch_assoc()) $arr[] = $r; 
                        return $arr; 
                    })() 
                    : []
            ); ?>
        };

        let currentSection = null;
        let userAnswers = { listening: {}, structure: {}, reading: {} };

        function getScoreLevel(score) {
            if (score >= 600) return { label: 'Advanced', color: '#16a34a', desc: 'Advanced proficiency' };
            if (score >= 550) return { label: 'Good', color: '#2563eb', desc: 'Upper-intermediate proficiency' };
            if (score >= 500) return { label: 'Fair', color: '#d97706', desc: 'Intermediate proficiency' };
            if (score >= 450) return { label: 'Limited', color: '#ea580c', desc: 'Basic proficiency' };
            return { label: 'Elementary', color: '#dc2626', desc: 'Elementary proficiency' };
        }

        // Show interactive quiz
        function showSampleQuestions(section) {
            currentSection = section;
            const modal = new bootstrap.Modal(document.getElementById('sampleModal'));
            const modalTitle = document.getElementById('sampleModalTitle');
            const modalBody = document.getElementById('sampleModalBody');
            const submitBtn = document.getElementById('submitQuizBtn');

            const titles = {
                'listening': 'Listening Comprehension',
                'structure': 'Structure & Written Expression',
                'reading': 'Reading Comprehension'
            };
            const icons = { 'listening': 'headphones', 'structure': 'spell-check', 'reading': 'book-open' };
            modalTitle.innerHTML = `<i class="fas fa-${icons[section]}" style="margin-right:0.5rem"></i> ${titles[section]} — Answer the Questions`;

            let html = `<p class="text-muted mb-3" style="font-size:0.9rem;">Select the best answer for each question. Click <strong>Submit Answers</strong> when done.</p>`;
            const qs = questions[section];

            if (!qs || qs.length === 0) {
                html = `<div class="tg-alert info"><i class="fas fa-info-circle" style="margin-right:0.4rem"></i> No questions available for this section. Please register for full access.</div>`;
                submitBtn.style.display = 'none';
            } else {
                qs.forEach((q, i) => {
                    const qText = q.pertanyaan;
                    const passage = q.passage || '';
                    const existingAnswer = userAnswers[section][i] || '';
                    html += `<div class="sample-question" id="q-${section}-${i}">`;
                    html += `<h6>Question ${i + 1}</h6>`;
                    if (passage) {
                        html += `<div style="background:#fff; border-left:3px solid var(--tg-blue); padding:0.75rem; margin-bottom:0.75rem; border-radius:6px; font-size:0.88rem; max-height:200px; overflow-y:auto;">
                            <strong>Reading Passage:</strong><br>${passage.substring(0, 400)}${passage.length > 400 ? '...' : ''}
                        </div>`;
                    }
                    html += `<p><strong>${qText}</strong></p>`;
                    ['A', 'B', 'C', 'D'].forEach(opt => {
                        const optKey = 'opsi_' + opt.toLowerCase();
                        const checked = existingAnswer === opt ? 'checked' : '';
                        html += `<div class="form-check" style="padding:0.3rem 0; padding-left:1.5rem;">
                            <input class="form-check-input" type="radio" name="trial_q_${section}_${i}" id="q_${section}_${i}_${opt}" value="${opt}" ${checked} onchange="userAnswers['${section}'][${i}]='${opt}'">
                            <label class="form-check-label" for="q_${section}_${i}_${opt}" style="cursor:pointer;">(${opt}) ${q[optKey]}</label>
                        </div>`;
                    });
                    html += `</div>`;
                });
                submitBtn.style.display = 'inline-block';
            }

            modalBody.innerHTML = html;
            modal.show();
        }

        // Submit quiz and show results
        function submitQuiz() {
            // Gather all answers from all sections that have been answered
            let listeningCorrect = 0, structureCorrect = 0, readingCorrect = 0;
            let listeningTotal = questions.listening.length;
            let structureTotal = questions.structure.length;
            let readingTotal = questions.reading.length;
            let totalAnswered = 0;

            // Check listening
            questions.listening.forEach((q, i) => {
                if (userAnswers.listening[i]) {
                    totalAnswered++;
                    if (userAnswers.listening[i] === q.jawaban_benar) listeningCorrect++;
                }
            });
            // Check structure
            questions.structure.forEach((q, i) => {
                if (userAnswers.structure[i]) {
                    totalAnswered++;
                    if (userAnswers.structure[i] === q.jawaban_benar) structureCorrect++;
                }
            });
            // Check reading
            questions.reading.forEach((q, i) => {
                if (userAnswers.reading[i]) {
                    totalAnswered++;
                    if (userAnswers.reading[i] === q.jawaban_benar) readingCorrect++;
                }
            });

            // Check if current section has any answers
            const currentAnswers = userAnswers[currentSection];
            const currentQs = questions[currentSection];
            let currentSectionAnswered = 0;
            for (let key in currentAnswers) {
                if (currentAnswers[key]) currentSectionAnswered++;
            }
            if (currentSectionAnswered === 0) {
                alert('Please answer at least one question before submitting.');
                return;
            }

            // Close quiz modal
            bootstrap.Modal.getInstance(document.getElementById('sampleModal')).hide();

            // Calculate TOEFL scores using official conversion tables
            // Scale up from sample (3 questions) to full test proportionally
            const lScale = Math.round((listeningCorrect / Math.max(listeningTotal, 1)) * 50);
            const sScale = Math.round((structureCorrect / Math.max(structureTotal, 1)) * 40);
            const rScale = Math.round((readingCorrect / Math.max(readingTotal, 1)) * 50);

            const lScore = listeningTable[Math.min(lScale, 50)] || 24;
            const sScore = structureTable[Math.min(sScale, 40)] || 20;
            const rScore = readingTable[Math.min(rScale, 50)] || 21;
            const totalScore = Math.round((lScore + sScore + rScore) * 10 / 3);

            const level = getScoreLevel(totalScore);

            // Build detailed results
            let resultHtml = `
                <div style="text-align:center; margin-bottom:2rem;">
                    <div style="width:140px; height:140px; border-radius:50%; background:linear-gradient(135deg, var(--tg-dark), var(--tg-blue)); color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; margin:0 auto 1rem; box-shadow:0 8px 25px rgba(30,64,175,0.3);">
                        <span style="font-size:2.2rem; font-weight:800; line-height:1;">${totalScore}</span>
                        <span style="font-size:0.7rem; opacity:0.8;">scaled 310–677</span>
                    </div>
                    <span style="display:inline-block; background:${level.color}; color:#fff; padding:0.3rem 1rem; border-radius:20px; font-weight:600; font-size:0.85rem;">
                        ${level.label} — ${level.desc}
                    </span>
                </div>

                <h5 style="font-weight:700; margin-bottom:1rem; color:var(--tg-text);"><i class="fas fa-chart-bar" style="margin-right:0.4rem; color:var(--tg-blue);"></i> Section Breakdown</h5>
                <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:0.75rem; margin-bottom:1.5rem;">
                    ${buildSectionCard('Listening', 'headphones', '#2563eb', listeningCorrect, listeningTotal, lScore, lScale, 50)}
                    ${buildSectionCard('Structure', 'spell-check', '#d97706', structureCorrect, structureTotal, sScore, sScale, 40)}
                    ${buildSectionCard('Reading', 'book-open', '#16a34a', readingCorrect, readingTotal, rScore, rScale, 50)}
                </div>

                <h5 style="font-weight:700; margin-bottom:1rem; color:var(--tg-text);"><i class="fas fa-clipboard-check" style="margin-right:0.4rem; color:var(--tg-blue);"></i> Answer Review</h5>
                ${buildAnswerReview()}

                <h5 style="font-weight:700; margin:1.5rem 0 1rem; color:var(--tg-text);"><i class="fas fa-lightbulb" style="margin-right:0.4rem; color:#d97706;"></i> Recommendations</h5>
                ${buildRecommendations(lScore, sScore, rScore, totalScore)}

                <div style="background:linear-gradient(135deg, var(--tg-dark), var(--tg-blue)); color:#fff; padding:1.5rem; border-radius:12px; text-align:center; margin-top:1.5rem;">
                    <h5 style="color:#fff; margin-bottom:0.5rem;"><i class="fas fa-info-circle" style="margin-right:0.4rem;"></i> Note</h5>
                    <p style="opacity:0.9; margin:0; font-size:0.9rem;">
                        This is a <strong>predictive estimate</strong> based on ${totalAnswered} sample questions only. 
                        The actual TOEFL ITP exam has <strong>140 questions</strong> (50 Listening + 40 Structure + 50 Reading). 
                        Take the full simulation for an accurate score.
                    </p>
                </div>
            `;

            document.getElementById('resultModalBody').innerHTML = resultHtml;

            setTimeout(() => {
                new bootstrap.Modal(document.getElementById('resultModal')).show();
            }, 400);
        }

        function buildSectionCard(name, icon, color, correct, total, score, scaled, maxQ) {
            const pct = total > 0 ? Math.round((correct / total) * 100) : 0;
            return `<div style="background:var(--tg-surface-alt); border:1px solid var(--tg-border); border-radius:12px; padding:1rem; border-left:4px solid ${color}; text-align:center;">
                <i class="fas fa-${icon}" style="font-size:1.3rem; color:${color}; margin-bottom:0.5rem; display:block;"></i>
                <h6 style="font-weight:700; margin:0 0 0.25rem; font-size:0.85rem;">${name}</h6>
                <div style="font-size:1.6rem; font-weight:800; color:${color}; line-height:1;">${score}</div>
                <small style="color:var(--tg-text-muted);">${correct}/${total} correct (${pct}%)</small><br>
                <small style="color:var(--tg-text-muted); font-size:0.7rem;">Projected: ${scaled}/${maxQ}</small>
            </div>`;
        }

        function buildAnswerReview() {
            let html = '';
            const sections = [
                { key: 'listening', label: 'Listening', icon: 'headphones', color: '#2563eb' },
                { key: 'structure', label: 'Structure', icon: 'spell-check', color: '#d97706' },
                { key: 'reading', label: 'Reading', icon: 'book-open', color: '#16a34a' }
            ];

            sections.forEach(sec => {
                const qs = questions[sec.key];
                if (!qs || qs.length === 0) return;
                const answered = Object.keys(userAnswers[sec.key]).length > 0;
                if (!answered) return;

                html += `<div style="margin-bottom:1rem;">
                    <h6 style="color:${sec.color}; font-weight:700;"><i class="fas fa-${sec.icon}" style="margin-right:0.4rem;"></i> ${sec.label}</h6>`;

                qs.forEach((q, i) => {
                    const ua = userAnswers[sec.key][i];
                    const correct = q.jawaban_benar;
                    const isCorrect = ua === correct;
                    const statusIcon = !ua ? '⏭️' : isCorrect ? '✅' : '❌';
                    const statusColor = !ua ? '#94a3b8' : isCorrect ? '#16a34a' : '#dc2626';

                    html += `<div style="background:var(--tg-surface-alt); border-radius:8px; padding:0.75rem; margin-bottom:0.5rem; border-left:3px solid ${statusColor}; font-size:0.88rem;">
                        <strong>Q${i + 1}:</strong> ${statusIcon} `;
                    if (!ua) {
                        html += `<span style="color:#94a3b8;">Not answered</span>`;
                    } else if (isCorrect) {
                        html += `<span style="color:#16a34a;">Correct (${ua})</span>`;
                    } else {
                        html += `<span style="color:#dc2626;">Your answer: ${ua}</span> → <span style="color:#16a34a;">Correct: ${correct}</span>`;
                    }
                    html += `</div>`;
                });
                html += `</div>`;
            });

            return html || '<p class="text-muted">No answers to review.</p>';
        }

        function buildRecommendations(lScore, sScore, rScore, totalScore) {
            let recs = [];

            if (totalScore < 350) {
                recs.push({ icon: 'book', text: '<strong>Foundation Building:</strong> Focus on basic English vocabulary and grammar fundamentals before tackling TOEFL-specific preparation.' });
            }

            // Section-specific recommendations
            if (lScore < 45) {
                recs.push({ icon: 'headphones', text: '<strong>Listening:</strong> Practice listening to English podcasts, news broadcasts, and academic lectures daily. Focus on understanding main ideas and supporting details.' });
            } else if (lScore < 55) {
                recs.push({ icon: 'headphones', text: '<strong>Listening:</strong> Good foundation! Practice note-taking while listening to academic content. Focus on inference questions and implied meanings.' });
            }

            if (sScore < 45) {
                recs.push({ icon: 'spell-check', text: '<strong>Structure:</strong> Review core English grammar rules: subject-verb agreement, verb tenses, conditionals, and relative clauses.' });
            } else if (sScore < 55) {
                recs.push({ icon: 'spell-check', text: '<strong>Structure:</strong> Focus on advanced grammar patterns: parallel structure, subjunctive mood, and complex sentence constructions.' });
            }

            if (rScore < 45) {
                recs.push({ icon: 'book-open', text: '<strong>Reading:</strong> Build vocabulary through daily reading of academic texts. Practice identifying main ideas and topic sentences.' });
            } else if (rScore < 55) {
                recs.push({ icon: 'book-open', text: '<strong>Reading:</strong> Practice speed reading techniques and work on inference-based questions. Focus on understanding author\'s purpose and tone.' });
            }

            if (totalScore >= 550) {
                recs.push({ icon: 'star', text: '<strong>Excellent Progress!</strong> Maintain your skills with regular practice tests. Focus on time management to maximize your score on test day.' });
            }

            if (recs.length === 0) {
                recs.push({ icon: 'check-circle', text: '<strong>Overall:</strong> Keep practicing across all three sections to maintain and improve your score.' });
            }

            return recs.map(r => `
                <div style="display:flex; gap:0.75rem; align-items:flex-start; background:var(--tg-surface-alt); border:1px solid var(--tg-border); border-radius:10px; padding:0.75rem; margin-bottom:0.5rem;">
                    <i class="fas fa-${r.icon}" style="color:var(--tg-blue); margin-top:3px; min-width:18px;"></i>
                    <span style="font-size:0.88rem;">${r.text}</span>
                </div>
            `).join('');
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    const offsetTop = target.offsetTop - 80;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Animate on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.tg-animate').forEach(el => observer.observe(el));
    </script>
</body>

</html>