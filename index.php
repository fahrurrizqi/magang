<?php
session_start();
require_once 'includes/settings.php';

// Don't redirect admin users - let them see the main page
// Only redirect regular users if they try to access login/register sections directly

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Check if user is logged in for menu display purposes
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_user = isset($_SESSION['role']) && $_SESSION['role'] === 'student';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Professional English Testing Platform</title>
    <?php echo getFaviconHTML(); ?>
    <meta name="description"
        content="Master English proficiency with our comprehensive TOEFL Institutional Testing Program  platform. Practice listening, structure, and reading comprehension with real-time scoring.">
    <meta name="keywords" content="TOEFL, ITP, English test, language proficiency, online testing, practice exam">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="includes/maroon-theme.css" rel="stylesheet">

    <style>
        /* Hero Section with Maroon Theme */
        .hero-section {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: var(--white);
            min-height: 100vh;
            display: flex;
            align-items: center;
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
            color: white;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            font-weight: 300;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .hero-stats {
            display: flex;
            gap: 2rem;
            margin: 2rem 0;
            flex-wrap: wrap;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            display: block;
            color: #ffd700;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .cta-buttons {
            margin-top: 2rem;
        }

        .btn-hero {
            padding: 15px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 15px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            margin: 0.5rem;
            border: 2px solid;
        }

        .btn-primary-hero {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: rgba(255, 255, 255, 0.3);
        }

        .btn-primary-hero:hover {
            background: white;
            color: var(--maroon-primary);
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .btn-secondary-hero {
            background: transparent;
            color: white;
            border-color: rgba(255, 255, 255, 0.5);
        }

        .btn-secondary-hero:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: white;
            transform: translateY(-3px);
        }

        /* Features Section */
        /* Features Section */
        .features-section {
            padding: 5rem 0;
            background: var(--light-gray);
            overflow: hidden;
        }

        .feature-card {
            background: var(--white);
            border-radius: 21px;
            padding: 2.5rem;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            height: 100%;
            border: 1px solid var(--border-gray);
            position: relative;
            overflow: hidden;
        }

        .feature-card:hover {
            /* Active State / Hover */
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary);
        }

        .feature-icon-wrapper {
            width: 100px;
            height: 100px;
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .feature-icon-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.4s ease;
        }

        .feature-card:hover .feature-icon-img {
            transform: scale(1.1);
        }

        .feature-title {
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .feature-description {
            color: var(--text-dark);
            line-height: 1.6;
            opacity: 0.8;
        }

        /* Mobile Carousel Styles */
        @media (max-width: 991px) {
            .features-carousel {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                gap: 1.5rem;
                padding: 1rem 0.5rem 2.5rem 0.5rem;
                -webkit-overflow-scrolling: touch;
                margin: 0 -0.5rem;
                /* Reduce negative margin */
                /* Hide scrollbar safely */
                scrollbar-width: none;
                -ms-overflow-style: none;
            }

            .features-carousel::-webkit-scrollbar {
                display: none;
            }

            .features-carousel .col-lg-4 {
                flex: 0 0 85%;
                max-width: 85%;
                width: 85%;
                /* Enforce width */
                scroll-snap-align: center;
            }
        }

        /* Login Section */
        .login-section {
            padding: 5rem 0;
            background: var(--white);
            color: var(--text-dark);
        }

        .login-card {
            background: var(--white);
            border-radius: 15px;
            padding: 2.5rem;
            text-align: center;
            border: 2px solid var(--maroon-primary);
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
        }

        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .login-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 1.5rem;
            color: white;
            border: 2px solid var(--maroon-dark);
        }

        .login-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--maroon-primary);
        }

        .login-description {
            margin-bottom: 1.5rem;
            opacity: 0.9;
            color: #666;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            color: white;
            border: 2px solid var(--maroon-primary);
            padding: 12px 25px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--maroon-secondary), var(--maroon-light));
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            color: white;
            padding: 3rem 0 1rem;
            border-top: 2px solid var(--maroon-dark);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
            text-align: center;
            color: #ffcccc;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .hero-subtitle {
                font-size: 1.1rem;
            }

            .hero-stats {
                justify-content: center;
            }

            .stat-number {
                font-size: 2rem;
            }

            .cta-buttons {
                text-align: center;
            }

            .btn-hero {
                display: block;
                margin: 0.5rem auto;
                max-width: 250px;
            }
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

        .animate-delay-1 {
            animation-delay: 0.2s;
        }

        .animate-delay-2 {
            animation-delay: 0.4s;
        }

        .animate-delay-3 {
            animation-delay: 0.6s;
        }

        .animate-delay-4 {
            animation-delay: 0.8s;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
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
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="trial.php">Free Trial</a>
                    </li>
                    <?php if ($is_logged_in): ?>
                        <?php if ($is_admin): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/index.php">
                                    <i class="fas fa-tachometer-alt me-1"></i>Admin Dashboard
                                </a>
                            </li>
                        <?php elseif ($is_user): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="user/index.php">
                                    <i class="fas fa-user me-1"></i>My Dashboard
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i>Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#login">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content animate-fade-in-up">
                        <h1 class="hero-title">Master English Proficiency with
                            <?php echo htmlspecialchars($website_title); ?></h1>
                        <p class="hero-subtitle">
                            Institutional Testing Program platform designed to help you achieve your English language
                            goals with comprehensive practice and real-time scoring.
                        </p>

                        <div class="hero-stats animate-fade-in-up animate-delay-1">
                            <div class="stat-item">
                                <span class="stat-number">432</span>
                                <span class="stat-label">Practice Questions</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">3</span>
                                <span class="stat-label">Test Sections</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">115</span>
                                <span class="stat-label">Minutes Total</span>
                            </div>
                        </div>

                        <div class="cta-buttons animate-fade-in-up animate-delay-2">
                            <a href="trial.php" class="btn-hero btn-primary-hero">
                                <i class="fas fa-flask me-2"></i>Try Free Trial
                            </a>
                            <a href="#login" class="btn-hero btn-secondary-hero">
                                <i class="fas fa-play me-2"></i>Start Practice Test
                            </a>
                            <a href="#features" class="btn-hero btn-secondary-hero">
                                <i class="fas fa-info-circle me-2"></i>Learn More
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="text-center animate-fade-in-up animate-delay-3">
                        <i class="fas fa-graduation-cap" style="font-size: 15rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Comprehensive Test Preparation</h2>
                <p class="lead text-muted">Everything you need to excel in the TOEFL Institutional Testing Program</p>
            </div>

            <div class="row g-4 features-carousel">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card animate-fade-in-up">
                        <div class="feature-icon-wrapper">
                            <img src="https://placehold.co/150x150/2859bd/ffffff/png?text=Listen" alt="Listening"
                                class="feature-icon-img">
                        </div>
                        <h4 class="feature-title">Listening Comprehension</h4>
                        <p class="feature-description">
                            48 questions covering short dialogues, long conversations, and academic talks using crystal
                            clear audio.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card animate-fade-in-up animate-delay-1">
                        <div class="feature-icon-wrapper">
                            <img src="https://placehold.co/150x150/ffac00/ffffff/png?text=Structure" alt="Structure"
                                class="feature-icon-img">
                        </div>
                        <h4 class="feature-title">Structure & Expression</h4>
                        <p class="feature-description">
                            40 questions testing grammar structure, written expression, and sentence correction skills.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card animate-fade-in-up animate-delay-2">
                        <div class="feature-icon-wrapper">
                            <img src="https://placehold.co/150x150/2859bd/ffffff/png?text=Reading" alt="Reading"
                                class="feature-icon-img">
                        </div>
                        <h4 class="feature-title">Reading Comprehension</h4>
                        <p class="feature-description">
                            50 questions based on academic passages covering various topics, ensuring full preparation.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="feature-card animate-fade-in-up animate-delay-3">
                        <div class="feature-icon-wrapper">
                            <img src="https://placehold.co/150x150/ffac00/ffffff/png?text=Score" alt="Scoring"
                                class="feature-icon-img">
                        </div>
                        <h4 class="feature-title">Real-time Scoring</h4>
                        <p class="feature-description">
                            Instant results with detailed score breakdowns, CEFR mapping, and performance analytics.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row mt-5">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center">
                        <h3 class="mb-3">Why Choose Our Platform?</h3>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <i class="fas fa-random fa-2x mb-2" style="color: #dc3545;"></i>
                                <h6 style="color: #dc3545;">Randomized Questions</h6>
                                <p class="small text-muted">Each test draws from a large question pool for unique
                                    experiences</p>
                            </div>
                            <div class="col-md-4">
                                <i class="fas fa-clock fa-2x mb-2" style="color: #dc3545;"></i>
                                <h6 style="color: #dc3545;">Authentic Timing</h6>
                                <p class="small text-muted">Official TOEFL ITP timing for realistic practice</p>
                            </div>
                            <div class="col-md-4">
                                <i class="fas fa-certificate fa-2x mb-2" style="color: #dc3545;"></i>
                                <h6 style="color: #dc3545;">Official Certificates</h6>
                                <p class="small text-muted">Download PDF certificates for completed exams</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Login Section -->
    <section id="login" class="login-section">
        <div class="container">
            <?php if ($is_logged_in): ?>
                <!-- Logged in users section -->
                <div class="text-center mb-5">
                    <h2 class="display-5 fw-bold mb-3">Welcome Back!</h2>
                    <p class="lead">You are logged in as <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                </div>

                <div class="row g-4 justify-content-center">
                    <?php if ($is_admin): ?>
                        <div class="col-lg-6 col-md-8">
                            <div class="login-card animate-fade-in-up">
                                <div class="login-icon">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <h3 class="login-title">Administrator Panel</h3>
                                <p class="login-description">
                                    Access the admin dashboard to manage questions, view test results, and configure system
                                    settings.
                                </p>
                                <div class="mb-3">
                                    <small class="d-block mb-2">Admin Features:</small>
                                    <ul class="list-unstyled small text-start">
                                        <li><i class="fas fa-check me-2"></i>Question Management</li>
                                        <li><i class="fas fa-check me-2"></i>Student Analytics</li>
                                        <li><i class="fas fa-check me-2"></i>System Settings</li>
                                        <li><i class="fas fa-check me-2"></i>User Management</li>
                                    </ul>
                                </div>
                                <a href="admin/index.php" class="btn-login">
                                    <i class="fas fa-tachometer-alt me-2"></i>Go to Admin Dashboard
                                </a>
                            </div>
                        </div>
                    <?php elseif ($is_user): ?>
                        <div class="col-lg-6 col-md-8">
                            <div class="login-card animate-fade-in-up">
                                <div class="login-icon">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <h3 class="login-title">Student Dashboard</h3>
                                <p class="login-description">
                                    Continue your TOEFL preparation journey. Access practice tests, view your progress, and
                                    track your scores.
                                </p>
                                <div class="mb-3">
                                    <small class="d-block mb-2">Available Features:</small>
                                    <ul class="list-unstyled small text-start">
                                        <li><i class="fas fa-check me-2"></i>Practice Tests</li>
                                        <li><i class="fas fa-check me-2"></i>Score History</li>
                                        <li><i class="fas fa-check me-2"></i>Progress Tracking</li>
                                        <li><i class="fas fa-check me-2"></i>Certificates</li>
                                    </ul>
                                </div>
                                <a href="user/index.php" class="btn-login">
                                    <i class="fas fa-user me-2"></i>Go to My Dashboard
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Not logged in section -->
                <div class="text-center mb-5">
                    <h2 class="display-5 fw-bold mb-3">Get Started Today</h2>
                    <p class="lead">Join thousands of students preparing for TOEFL success</p>
                </div>

                <div class="row g-4 justify-content-center">
                    <div class="col-lg-5 col-md-6">
                        <div class="login-card animate-fade-in-up">
                            <div class="login-icon">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            <h3 class="login-title">Login to Your Account</h3>
                            <p class="login-description">
                                Already have an account? Sign in to continue your TOEFL preparation and access your test
                                history.
                            </p>
                            <a href="login.php" class="btn-login">
                                <i class="fas fa-sign-in-alt me-2"></i>Login Now
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-5 col-md-6">
                        <div class="login-card animate-fade-in-up animate-delay-1">
                            <div class="login-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h3 class="login-title">Create New Account</h3>
                            <p class="login-description">
                                New to our platform? Register now to start your TOEFL preparation journey with personalized
                                practice tests.
                            </p>
                            <div class="mb-3">
                                <small class="d-block mb-2">What you'll get:</small>
                                <ul class="list-unstyled small text-start">
                                    <li><i class="fas fa-check me-2"></i>Unlimited practice tests</li>
                                    <li><i class="fas fa-check me-2"></i>Detailed score reports</li>
                                    <li><i class="fas fa-check me-2"></i>Progress tracking</li>
                                    <li><i class="fas fa-check me-2"></i>Official certificates</li>
                                </ul>
                            </div>
                            <a href="register.php" class="btn-login">
                                <i class="fas fa-user-plus me-2"></i>Register Free
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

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

        // Smooth scrolling for navigation links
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
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function (entries) {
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

        // Add loading animation to login buttons
        document.querySelectorAll('.btn-login').forEach(btn => {
            btn.addEventListener('click', function (e) {
                const icon = this.querySelector('i');
                const originalClass = icon.className;
                icon.className = 'fas fa-spinner fa-spin me-2';

                setTimeout(() => {
                    icon.className = originalClass;
                }, 1000);
            });
        });

        // Dynamic statistics counter
        function animateCounter(element, target, duration = 2000) {
            let start = 0;
            const increment = target / (duration / 16);

            function updateCounter() {
                start += increment;
                if (start < target) {
                    element.textContent = Math.floor(start);
                    requestAnimationFrame(updateCounter);
                } else {
                    element.textContent = target;
                }
            }

            updateCounter();
        }

        // Animate counters when they come into view
        const statsObserver = new IntersectionObserver(function (entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const numbers = entry.target.querySelectorAll('.stat-number');
                    numbers.forEach(num => {
                        const target = parseInt(num.textContent);
                        num.textContent = '0';
                        animateCounter(num, target);
                    });
                    statsObserver.unobserve(entry.target);
                }
            });
        });

        const statsSection = document.querySelector('.hero-stats');
        if (statsSection) {
            statsObserver.observe(statsSection);
        }
    </script>
</body>

</html>