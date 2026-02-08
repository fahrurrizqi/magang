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

// Reading samples kept from DB or empty if needed, but keeping DB logic for reading/audio only if necessary
// Since user only specified Listening and Structure, we will comment out the DB fetch for those two sections 
// and use the arrays above.

$sample_reading = null;
$sample_audio = null;

// Get sample questions for preview (limited)
try {
    // Only fetch Reading from DB as user didn't provide specific reading questions yet
    $tables_check = $conn->query("SHOW TABLES LIKE 'soal_reading'");
    if ($tables_check && $tables_check->num_rows > 0) {
        $sample_reading = $conn->query("SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, passage FROM soal_reading ORDER BY RAND() LIMIT 3");
    }

    // Get audio for listening samples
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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="includes/maroon-theme.css" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #ffffff;
        }

        /* Header Styles */
        .navbar {
            background: #2859bd !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(40, 89, 189, 0.3);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            background: #2859bd !important;
            box-shadow: 0 2px 30px rgba(40, 89, 189, 0.4);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: #ffffff !important;
        }

        .nav-link {
            font-weight: 500;
            color: #ffffff !important;
            transition: color 0.3s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #ffcccc !important;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: #ffffff;
            padding: 5rem 0 3rem;
            margin-top: 76px;
            /* Adjust for fixed navbar */
        }

        .hero-title {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }

        .btn-hero {
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            margin: 0.5rem;
        }

        .btn-primary-hero {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .btn-primary-hero:hover {
            background: white;
            color: #2859bd;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .btn-secondary-hero {
            background: transparent;
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.5);
        }

        .btn-secondary-hero:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: white;
            transform: translateY(-3px);
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(40, 89, 189, 0.1);
            margin-bottom: 2rem;
            border: 2px solid #f8f9fa;
        }

        /* Section Cards */
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 1.5rem;
            border-left: 4px solid #2859bd;
            transition: all 0.3s ease;
            height: 100%;
        }

        .section-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(40, 89, 189, 0.2);
        }

        .section-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #2859bd, #4a7be0);
        }

        /* Sample Question Styles */
        .sample-question {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 3px solid #2859bd;
        }

        .question-options {
            list-style: none;
            padding: 0;
        }

        /* CTA Styles */
        .cta-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: white;
            padding: 3rem 0;
            border-radius: 15px;
            margin: 2rem 0;
        }

        /* Features Grid */
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }

        .feature-item {
            text-align: center;
            padding: 1.5rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .feature-icon {
            font-size: 2.5rem;
            color: #2859bd;
            margin-bottom: 1rem;
        }

        /* Footer */
        .footer {
            background: #2859bd;
            color: white;
            padding: 1rem 0;
        }

        .footer-bottom {
            text-align: center;
            color: #ffcccc;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }

            .hero-subtitle {
                font-size: 1rem;
            }

            .content-card {
                padding: 1.5rem;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.8s ease-out;
        }

        .animate-delay-1 {
            animation-delay: 0.2s;
        }

        .animate-delay-2 {
            animation-delay: 0.4s;
        }

        .animate-delay-3 {
            animation-delay: 0.6s;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo"
                        style="height: 40px; margin-right: 10px;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap me-2"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="trial.php">Free Trial</a>
                    </li>
                    <?php if ($is_logged_in): ?>
                        <?php if ($is_admin): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/index.php"><i class="fas fa-tachometer-alt me-1"></i>Admin
                                    Dashboard</a>
                            </li>
                        <?php elseif ($is_user): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="user/index.php"><i class="fas fa-user me-1"></i>My Dashboard</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <div class="animate-fade-in-up">
                <h1 class="hero-title">Try TOEFL ITP for Free!</h1>
                <p class="hero-subtitle">
                    Experience our comprehensive TOEFL Institutional Testing Program platform with sample questions from
                    all three sections.
                </p>

                <div class="mt-4">
                    <a href="#trial-sections" class="btn-hero btn-primary-hero">
                        <i class="fas fa-play me-2"></i>Start Free Trial
                    </a>
                    <a href="register.php" class="btn-hero btn-secondary-hero" style="background: #0b5ed7;border-color: #0a58ca;">
                        <i class="fas fa-user-plus me-2"></i>Register for Full Access
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="container my-5">
        <!-- Trial Overview -->
        <div class="content-card animate-fade-in-up">
            <div class="text-center mb-4">
                <h2><i class="fas fa-flask me-2" style="color: #2859bd;"></i>What's Included in This Trial</h2>
                <p class="lead text-muted">Get a taste of our complete TOEFL ITP preparation system</p>
            </div>

            <div class="feature-grid">
                <div class="feature-item">
                    <i class="fas fa-headphones feature-icon"></i>
                    <h5>Listening Sample</h5>
                    <p>3 sample questions with audio</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-spell-check feature-icon"></i>
                    <h5>Structure Sample</h5>
                    <p>3 grammar and structure questions</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-book-open feature-icon"></i>
                    <h5>Reading Sample</h5>
                    <p>3 reading comprehension questions</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-chart-line feature-icon"></i>
                    <h5>Instant Scoring</h5>
                    <p>See your results immediately</p>
                </div>
            </div>
        </div>

        <!-- Trial Sections -->
        <div id="trial-sections" class="row">
            <!-- Listening Section -->
            <div class="col-lg-4 mb-4 animate-fade-in-up">
                <div class="section-card">
                    <div class="section-icon"><i class="fas fa-headphones"></i></div>
                    <h4>Listening Comprehension</h4>
                    <p class="text-muted mb-3">Test your ability to understand spoken English.</p>
                    
                    <!-- Hardcoded Audio Players -->
                    <div class="mb-3">
                        <small class="fw-bold d-block">Audio 1 (For Questions 1-2):</small>
                        <audio controls class="w-100 mb-2" style="height: 30px;">
                            <source src="uploads/audio/trial_listening_1.wav" type="audio/wav">
                            Your browser does not support the audio element.
                        </audio>
                        
                        <small class="fw-bold d-block">Audio 2 (For Question 3):</small>
                        <audio controls class="w-100" style="height: 30px;">
                            <source src="uploads/audio/trial_listening_2.wav" type="audio/wav">
                            Your browser does not support the audio element.
                        </audio>
                    </div>

                    <?php /* DB Audio Fetch commented out
                    <?php if ($sample_audio && $sample_audio->num_rows > 0): ?>
                        <?php $audio = $sample_audio->fetch_assoc(); ?>
                        <div class="mb-3">
                            <strong>Sample Audio:</strong>
                            <?php if (!empty($audio['file_path']) && file_exists('uploads/audio/' . $audio['file_path'])): ?>
                                <audio controls class="w-100 mt-2" style="height: 40px;">
                                    <source src="uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>"
                                        type="audio/mpeg">
                                </audio>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    */ ?>
                    <button class="btn btn-primary w-100" style="background: #0b5ed7;border-color: #0a58ca;" onclick="showSampleQuestions('listening')">
                        <i class="fas fa-eye me-2"></i>View Sample Questions
                    </button>
                </div>
            </div>

            <!-- Structure Section -->
            <div class="col-lg-4 mb-4 animate-fade-in-up animate-delay-1">
                <div class="section-card">
                    <div class="section-icon"><i class="fas fa-spell-check"></i></div>
                    <h4>Structure & Expression</h4>
                    <p class="text-muted mb-3">Evaluate your knowledge of English grammar.</p>
                    <div class="mb-3" style="visibility: hidden;">
                        <strong>Sample Audio:</strong>
                        <audio controls class="w-100 mt-2" style="height: 40px;"></audio>
                    </div>
                    <button class="btn btn-primary w-100" style="background: #0b5ed7;border-color: #0a58ca;" onclick="showSampleQuestions('structure')">
                        <i class="fas fa-eye me-2"></i>View Sample Questions
                    </button>
                </div>
            </div>

            <!-- Reading Section -->
            <div class="col-lg-4 mb-4 animate-fade-in-up animate-delay-2">
                <div class="section-card">
                    <div class="section-icon"><i class="fas fa-book-open"></i></div>
                    <h4>Reading Comprehension</h4>
                    <p class="text-muted mb-3">Assess your ability to understand written texts.</p>
                    <div class="mb-3" style="visibility: hidden;">
                        <strong>Sample Audio:</strong>
                        <audio controls class="w-100 mt-2" style="height: 40px;"></audio>
                    </div>
                    <button class="btn btn-primary w-100" style="background: #0b5ed7;border-color: #0a58ca;" onclick="showSampleQuestions('reading')">
                        <i class="fas fa-eye me-2"></i>View Sample Questions
                    </button>
                </div>
            </div>
        </div>

        <!-- Sample Questions Modal Content (Hidden by default) -->
        <div id="sampleQuestions" style="display: none;">
            <!-- Listening Samples -->
            <div id="listening-samples" class="sample-section" style="display: none;">
                <h4><i class="fas fa-headphones me-2"></i>Listening Sample Questions</h4>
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
                            <small class="text-success"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endforeach;
                    ?>
                <?php else: ?>
                    <div class="alert alert-info">Please register for full access.</div>
                <?php endif; ?>
            </div>

            <!-- Structure Samples -->
            <div id="structure-samples" class="sample-section" style="display: none;">
                <h4><i class="fas fa-spell-check me-2"></i>Structure Sample Questions</h4>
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
                            <small class="text-success"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endforeach;
                    ?>
                <?php else: ?>
                    <div class="alert alert-info">Please register for full access.</div>
                <?php endif; ?>
            </div>

            <!-- Reading Samples -->
            <div id="reading-samples" class="sample-section" style="display: none;">
                <h4><i class="fas fa-book-open me-2"></i>Reading Sample Questions</h4>
                <?php if ($sample_reading && $sample_reading->num_rows > 0): ?>
                    <?php
                    $sample_reading->data_seek(0);
                    $q_num = 1;
                    while ($question = $sample_reading->fetch_assoc()):
                        ?>
                        <div class="sample-question">
                            <h6>Sample Question <?php echo $q_num; ?></h6>
                            <?php if (!empty($question['passage'])): ?>
                                <div class="mb-3 p-3" style="background: #fff; border-left: 3px solid #2859bd;">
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
                            <small class="text-success"><strong>Correct Answer:
                                    <?php echo $question['jawaban_benar']; ?></strong></small>
                        </div>
                        <?php
                        $q_num++;
                    endwhile;
                    ?>
                <?php else: ?>
                    <div class="alert alert-info">Please register for full access.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Call to Action -->
        <?php if (!$is_logged_in): ?>
            <div class="cta-section text-center animate-fade-in-up">
                <h3><i class="fas fa-rocket me-2"></i>Ready for the Full Experience?</h3>
                <p class="lead mb-4">Register now to access complete practice tests, detailed analytics, and official
                    certificates!</p>
                <a href="register.php" class="btn-hero btn-primary-hero">
                    <i class="fas fa-user-plus me-2"></i>Register Free Account
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 TOEFL ITP System. All rights reserved. | Developed with <span
                        style="color: white;">❤️</span> by <a href="https://frans.web.id" target="_blank"
                        style="color: white; text-decoration: none;">Frans Creative Studio</a></p>
            </div>
        </div>
    </footer>

    <!-- Sample Questions Modal -->
    <div class="modal fade" id="sampleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2859bd; color: white;">
                    <h5 class="modal-title" id="sampleModalTitle">Sample Questions</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="sampleModalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="register.php" class="btn btn-primary" style="background: #0b5ed7;border-color: #0a58ca;">Register for Full Access</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function () {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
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
            anchor.addEventListener('click', function (e) {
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

        // Intersection Observer for animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in-up-active');
                }
            });
        });

        document.querySelectorAll('.animate-fade-in-up').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>

</html>