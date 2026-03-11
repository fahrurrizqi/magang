<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php'; // Include settings

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get user's test history
$stmt = $conn->prepare("SELECT * FROM test_results WHERE id_user = ? ORDER BY completed_at DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$test_history = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Student Dashboard</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-gray);
            padding-top: 76px; /* Account for fixed navbar */
        }
        
        /* Hero Section with Maroon Theme */
        .hero-section {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: var(--white);
            padding: 4rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.1)" points="0,1000 1000,0 1000,1000"/></svg>');
            background-size: cover;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .section-card {
            border: 2px solid var(--maroon-primary);
            border-left: 6px solid;
            margin-bottom: 1rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            background: var(--white);
            box-shadow: var(--shadow);
        }
        .section-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        .section-listening { border-left-color: var(--maroon-primary); }
        .section-structure { border-left-color: var(--maroon-secondary); }
        .section-reading { border-left-color: var(--maroon-light); }
        
        .test-card {
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            transition: all 0.3s ease;
            background: var(--white);
            box-shadow: var(--shadow);
            height: 100%;
        }
        .test-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        .test-card .card-header {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            border-bottom: 2px solid var(--maroon-dark);
            color: var(--white);
        }
        .btn-trial {
            background: linear-gradient(135deg, #17a2b8, #138496);
            border: 2px solid #138496;
            color: white;
            border-radius: 12px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-trial:hover {
            background: linear-gradient(135deg, #138496, #117a8b);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        .btn-exam {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            border: 2px solid var(--maroon-primary);
            color: white;
            border-radius: 12px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-exam:hover {
            background: linear-gradient(135deg, var(--maroon-secondary), var(--maroon-light));
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        .badge-maroon {
            background: var(--maroon-primary);
            color: white;
            border: 1px solid var(--maroon-dark);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
        }
        
        /* Recent Tests Cards */
        .recent-test-card {
            border: 2px solid var(--maroon-primary);
            border-radius: 12px;
            background: var(--white);
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }
        
        .recent-test-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        
        /* Alert Styling */
        .alert-info {
            background: rgba(23, 162, 184, 0.1);
            border: 2px solid #17a2b8;
            border-radius: 12px;
            color: #0c5460;
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            border: 2px solid #28a745;
            border-radius: 12px;
            color: #155724;
        }
        
        /* Animations */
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
        
        .animate-delay-1 { animation-delay: 0.2s; }
        .animate-delay-2 { animation-delay: 0.4s; }
        .animate-delay-3 { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo" style="height: 40px; margin-right: 10px;">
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
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../trial.php">Free Trial</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">My Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user-cog me-1"></i>Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content animate-fade-in-up text-center">
                <h1 class="display-4 fw-bold mb-3">Welcome to TOEFL ITP</h1>
                <p class="lead mb-4">Test of English as a Foreign Language - Institutional Testing Program</p>
                <p class="mb-4">Choose between Trial (practice sections) or Full Simulation (with practice certificate)</p>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="row">
            <!-- Test Type Selection -->
            <div class="col-lg-8">
                <h3 class="mb-4 text-maroon animate-fade-in-up">
                    <i class="fas fa-graduation-cap me-2"></i>Choose Test Type
                </h3>
                
                <div class="row mb-4">
                    <!-- Trial Test -->
                    <div class="col-md-6">
                        <div class="card test-card h-100 animate-fade-in-up">
                            <div class="card-header text-white text-center">
                                <h4><i class="fas fa-flask me-2"></i>Trial Test</h4>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Practice individual sections</li>
                                    <li><i class="fas fa-check text-success me-2"></i>No time pressure between sections</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Immediate scoring</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>No certificate</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>Not recorded as official attempt</li>
                                </ul>
                                <div class="mt-3">
                                    <div class="dropdown">
                                        <button class="btn btn-trial dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-play me-2"></i>Start Trial Section
                                        </button>
                                        <ul class="dropdown-menu w-100">
                                            <li><a class="dropdown-item" href="test.php?section=listening&start=1&type=trial">
                                                <i class="fas fa-headphones me-2"></i>Listening (35 min)
                                            </a></li>
                                            <li><a class="dropdown-item" href="test.php?section=structure&start=1&type=trial">
                                                <i class="fas fa-spell-check me-2"></i>Structure (25 min)
                                            </a></li>
                                            <li><a class="dropdown-item" href="test.php?section=reading&start=1&type=trial">
                                                <i class="fas fa-book-open me-2"></i>Reading (55 min)
                                            </a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Exam Test -->
                    <div class="col-md-6">
                        <div class="card test-card h-100 animate-fade-in-up animate-delay-1">
                            <div class="card-header text-white text-center">
                                <h4><i class="fas fa-certificate me-2"></i>Full Simulation</h4>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Complete all 3 sections</li>
                                    <li><i class="fas fa-check text-success me-2"></i>ITP-style timing (115 minutes total)</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Practice completion certificate</li>
                                    <li><i class="fas fa-times text-danger me-2"></i>Not an official ETS attempt</li>
                                    <li><i class="fas fa-check text-success me-2"></i>PDF export available</li>
                                </ul>
                                <div class="mt-3">
                                    <a href="test.php?section=listening&start=1&type=exam" class="btn btn-exam btn-lg w-100">
                                        <i class="fas fa-play me-2"></i>Start Full Simulation
                                    </a>
                                    <small class="text-muted d-block mt-2 text-center">
                                        Must complete all sections in sequence
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h3 class="mb-4 text-maroon animate-fade-in-up animate-delay-2">
                    <i class="fas fa-list-alt me-2"></i>Test Sections Overview
                </h3>
                
                <div class="card section-card section-listening animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-headphones text-maroon me-2"></i>
                                    Section 1: Listening Comprehension
                                </h5>
                                <p class="card-text">
                                    48 questions �� 35 minutes<br>
                                    <small class="text-muted">Part A: Short Dialogues (30) • Part B: Long Conversations (9) • Part C: Talks/Lectures (12)</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge badge-maroon fs-6">31-68 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card section-card section-structure animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-spell-check text-maroon me-2"></i>
                                    Section 2: Structure & Written Expression
                                </h5>
                                <p class="card-text">
                                    40 questions • 25 minutes<br>
                                    <small class="text-muted">Part A: Structure (15) • Part B: Written Expression (25)</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge badge-maroon fs-6">31-68 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card section-card section-reading animate-fade-in-up animate-delay-3">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title">
                                    <i class="fas fa-book-open text-maroon me-2"></i>
                                    Section 3: Reading Comprehension
                                </h5>
                                <p class="card-text">
                                    50 questions • 55 minutes<br>
                                    <small class="text-muted">5 reading passages with 10 questions each</small>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge badge-maroon fs-6">31-67 points</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-4 animate-fade-in-up animate-delay-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Total Score Range:</strong> 310-677 points<br>
                    <strong>Formula:</strong> (Listening + Structure + Reading) × 10 ÷ 3<br>
                    <strong>Question Pool:</strong> 162 Listening, 120 Structure, 150 Reading questions available
                </div>
                
                <div class="alert alert-success mt-3 animate-fade-in-up animate-delay-3">
                    <i class="fas fa-random me-2"></i>
                    <strong>Randomized Test:</strong> Each test randomly selects questions from a large pool, ensuring unique test experiences every time!
                </div>
            </div>

            <!-- Test History -->
            <div class="col-lg-4">
                <h3 class="mb-4 text-maroon animate-fade-in-up">
                    <i class="fas fa-history me-2"></i>Recent Tests
                </h3>
                
                <?php if ($test_history->num_rows > 0): ?>
                    <?php $delay = 1; while ($test = $test_history->fetch_assoc()): ?>
                        <div class="card recent-test-card mb-3 animate-fade-in-up animate-delay-<?php echo $delay; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title mb-1 text-maroon">
                                            Score: <?php echo $test['total_score']; ?>
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y g:i A', strtotime($test['completed_at'])); ?>
                                        </small>
                                    </div>
                                    <span class="badge badge-maroon"><?php echo $test['test_session']; ?></span>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-4 text-center">
                                        <small class="text-muted">L</small><br>
                                        <strong class="text-maroon"><?php echo $test['listening_score']; ?></strong>
                                    </div>
                                    <div class="col-4 text-center">
                                        <small class="text-muted">S</small><br>
                                        <strong class="text-maroon"><?php echo $test['structure_score']; ?></strong>
                                    </div>
                                    <div class="col-4 text-center">
                                        <small class="text-muted">R</small><br>
                                        <strong class="text-maroon"><?php echo $test['reading_score']; ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php $delay++; endwhile; ?>
                <?php else: ?>
                    <div class="card recent-test-card animate-fade-in-up">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3" style="color: var(--maroon-primary) !important;"></i>
                            <p class="text-muted">No test history yet.<br>Start your first test!</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="mt-4 mb-5 text-center">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Add hover effects to cards
        document.querySelectorAll('.test-card, .section-card, .recent-test-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
        
        // Add loading animation to test buttons
        document.querySelectorAll('.btn-exam, .btn-trial').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (this.tagName === 'A') {
                    const icon = this.querySelector('i');
                    const originalClass = icon.className;
                    icon.className = 'fas fa-spinner fa-spin me-2';
                    
                    setTimeout(() => {
                        icon.className = originalClass;
                    }, 2000);
                }
            });
        });
        
        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all animated elements
        document.querySelectorAll('.animate-fade-in-up').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>
