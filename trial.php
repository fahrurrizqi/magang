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
        $sample_reading = $conn->query("SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, passage FROM soal_reading ORDER BY RAND() LIMIT 3");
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
                <a href="register.php" class="btn-tg-primary btn-tg-lg">
                    <i class="fas fa-user-plus" style="margin-right:0.4rem"></i> Register for Full Access
                </a>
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
                    <audio controls style="width:100%; height:30px;">
                        <source src="uploads/audio/trial_listening_1.wav" type="audio/wav">
                        Your browser does not support the audio element.
                    </audio>

                    <small style="font-weight:700; display:block; margin:0.5rem 0 0.25rem; font-size:0.8rem;">Audio 2 (For Question 3):</small>
                    <audio controls style="width:100%; height:30px;">
                        <source src="uploads/audio/trial_listening_2.wav" type="audio/wav">
                        Your browser does not support the audio element.
                    </audio>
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
                <p class="tg-text-sm">Register now to access complete practice tests, detailed analytics, and official certificates!</p>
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
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://frans.web.id" target="_blank">Frans Creative Studio</a></span>
        </div>
    </footer>

    <!-- Sample Questions Modal -->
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
                    <a href="register.php" class="btn-tg-primary">Register for Full Access</a>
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

        // Show sample questions in modal
        function showSampleQuestions(section) {
            const modal = new bootstrap.Modal(document.getElementById('sampleModal'));
            const modalTitle = document.getElementById('sampleModalTitle');
            const modalBody = document.getElementById('sampleModalBody');

            const titles = {
                'listening': 'Listening Comprehension Sample Questions',
                'structure': 'Structure & Written Expression Sample Questions',
                'reading': 'Reading Comprehension Sample Questions'
            };
            modalTitle.textContent = titles[section];

            const sampleContent = document.getElementById(section + '-samples').innerHTML;
            modalBody.innerHTML = sampleContent;

            modal.show();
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