<?php
// Enable error logging for Railway
if (getenv('MYSQLHOST')) {
    ini_set('log_errors', '1');
    ini_set('error_log', '/tmp/php_errors.log');
}

session_start();
require_once 'includes/config.php';
require_once 'includes/settings.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: user/index.php");
    }
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $full_name = trim($_POST['full_name']);

        // Validation
        if (empty($username) || empty($password) || empty($confirm_password) || empty($full_name)) {
            $error = "All fields are required.";
        } elseif (strlen($username) < 3) {
            $error = "Username must be at least 3 characters long.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Username can only contain letters, numbers, and underscores.";
        } else {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
            if (!$stmt) {
                throw new Exception("Database prepare error: " . $conn->error);
            }

            $stmt->bind_param("s", $username);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                $error = "Username already exists. Please choose a different username.";
                $stmt->close();
            } else {
                $stmt->close();

                // Create new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'student')");

                if (!$stmt) {
                    throw new Exception("Database prepare error: " . $conn->error);
                }

                $stmt->bind_param("sss", $username, $hashed_password, $full_name);

                if ($stmt->execute()) {
                    $success = "Account created successfully! You can now login with your credentials.";
                } else {
                    throw new Exception("Failed to insert user: " . $stmt->error);
                }
                $stmt->close();
            }
        }
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        $error = "Registration failed. Please try again. (Error logged)";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Register</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description"
        content="Join our TOEFL ITP-style practice platform. Create your free account to access practice tests, detailed score reports, and practice certificates.">
    <meta name="keywords" content="TOEFL register, create account, English test registration, TOEFL practice">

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

        /* Header Styles - Same as index.php */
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

        .nav-link:hover {
            color: #ffcccc !important;
        }

        /* Register Section */
        .register-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding-top: 80px;
        }

        .register-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.1)" points="0,1000 1000,0 1000,1000"/></svg>');
            background-size: cover;
        }

        .register-content {
            position: relative;
            z-index: 2;
        }

        .register-wrapper {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            margin: 0 auto;
        }

        /* Info Section */
        .info-section {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            color: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 600px;
            position: relative;
        }

        .info-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.05)" points="0,1000 1000,0 1000,1000"/></svg>');
            background-size: cover;
        }

        .info-content {
            position: relative;
            z-index: 2;
        }

        .info-icon {
            font-size: 4rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .info-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .info-subtitle {
            font-size: 1.2rem;
            font-weight: 300;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .feature-list {
            list-style: none;
            padding: 0;
        }

        .feature-list li {
            padding: 0.75rem 0;
            display: flex;
            align-items: center;
            font-weight: 400;
            font-size: 1rem;
        }

        .feature-list li i {
            margin-right: 1rem;
            width: 20px;
            color: #ffac00;
            font-size: 1.1rem;
        }

        .stats-section {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-item i {
            margin-right: 1rem;
            color: #ffac00;
        }

        /* Register Form Section */
        .register-form-section {
            padding: 3rem;
            background: white;
            color: #333;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .register-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #2859bd;
            margin-bottom: 0.5rem;
        }

        .register-subtitle {
            color: #666;
            margin-bottom: 2rem;
            font-weight: 400;
            font-size: 1.1rem;
        }

        .form-floating {
            margin-bottom: 1.5rem;
        }

        .form-floating .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-floating .form-control:focus {
            border-color: #2859bd;
            box-shadow: 0 0 0 0.2rem rgba(40, 89, 189, 0.25);
            background: white;
        }

        .form-floating label {
            color: #666;
            font-weight: 500;
        }

        .btn-register {
            background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem 2rem;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
            transition: all 0.3s ease;
            width: 100%;
            margin-bottom: 1.5rem;
        }

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(40, 89, 189, 0.4);
            color: white;
        }

        .login-link {
            text-align: center;
            padding-top: 1rem;
            border-top: 1px solid #e9ecef;
        }

        .login-link a {
            color: #2859bd;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
            color: #4a7be0;
            text-decoration: underline;
        }

        /* Footer - Same as index.php */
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
            .register-wrapper {
                margin: 1rem;
            }

            .info-section,
            .register-form-section {
                padding: 2rem;
            }

            .info-title {
                font-size: 2rem;
            }

            .register-title {
                font-size: 1.8rem;
            }

            .register-section {
                padding-top: 60px;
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

        .register-wrapper {
            animation: fadeInUp 0.8s ease-out;
        }

        .password-strength {
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .strength-weak {
            color: #dc3545;
        }

        .strength-medium {
            color: #ffc107;
        }

        .strength-strong {
            color: #28a745;
        }

        .form-check-input:checked {
            background-color: #2859bd;
            border-color: #2859bd;
        }

        .form-check-input:focus {
            border-color: #2859bd;
            box-shadow: 0 0 0 0.2rem rgba(40, 89, 189, 0.25);
        }
    </style>
</head>

<body>
    <!-- Navigation - Same as index.php -->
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
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="trial.php">
                            <i class="fas fa-flask me-1"></i>Free Trial
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Register Section -->
    <section class="register-section">
        <div class="container">
            <div class="register-content">
                <div class="register-wrapper animate-fade-in-up">
                    <div class="row g-0">
                        <!-- Info Section -->
                        <div class="col-lg-6">
                            <div class="info-section">
                                <div class="info-content">
                                    <div class="text-center">
                                        <i class="fas fa-user-plus info-icon"></i>
                                        <h1 class="info-title">Join TOEFL IBT</h1>
                                        <p class="info-subtitle">Start your English proficiency journey today</p>
                                    </div>

                                    <div class="mt-4">
                                        <h4 class="mb-3">
                                            <i class="fas fa-star me-2"></i>
                                            What You'll Get
                                        </h4>
                                        <ul class="feature-list">
                                            <li>
                                                <i class="fas fa-infinity"></i>
                                                Unlimited practice tests
                                            </li>
                                            <li>
                                                <i class="fas fa-chart-line"></i>
                                                Detailed score analysis
                                            </li>
                                            <li>
                                                <i class="fas fa-history"></i>
                                                Complete test history
                                            </li>
                                            <li>
                                                <i class="fas fa-certificate"></i>
                                                Practice certificates (non-official)
                                            </li>
                                            <li>
                                                <i class="fas fa-mobile-alt"></i>
                                                Mobile-friendly platform
                                            </li>
                                            <li>
                                                <i class="fas fa-headset"></i>
                                                24/7 support access
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="stats-section">
                                        <div class="stat-item">
                                            <i class="fas fa-users"></i>
                                            <strong>Join thousands of successful students</strong>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-shield-alt"></i>
                                            <strong>100% free registration - no hidden fees</strong>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-clock"></i>
                                            <strong>Instant access after registration</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Register Form Section -->
                        <div class="col-lg-6">
                            <div class="register-form-section">
                                <h2 class="register-title">Create Your Account</h2>
                                <p class="register-subtitle">Fill in your details to get started</p>

                                <?php if (!empty($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($success)): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>

                                <form action="register.php" method="POST" id="registerForm">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="full_name" name="full_name"
                                            placeholder="Full Name" required>
                                        <label for="full_name">
                                            <i class="fas fa-user me-2"></i>Full Name
                                        </label>
                                    </div>

                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="username" name="username"
                                            placeholder="Username" required minlength="3" pattern="[a-zA-Z0-9_]+">
                                        <label for="username">
                                            <i class="fas fa-at me-2"></i>Username
                                        </label>
                                        <small class="text-muted">Only letters, numbers, and underscores allowed</small>
                                    </div>

                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="password" name="password"
                                            placeholder="Password" required minlength="6">
                                        <label for="password">
                                            <i class="fas fa-lock me-2"></i>Password
                                        </label>
                                        <div id="passwordStrength" class="password-strength"></div>
                                    </div>

                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="confirm_password"
                                            name="confirm_password" placeholder="Confirm Password" required
                                            minlength="6">
                                        <label for="confirm_password">
                                            <i class="fas fa-check me-2"></i>Confirm Password
                                        </label>
                                    </div>

                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="terms" required>
                                        <label class="form-check-label" for="terms">
                                            I agree to the <a href="#" class="text-decoration-none">Terms of Service</a>
                                            and <a href="#" class="text-decoration-none">Privacy Policy</a>
                                        </label>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-register">
                                        <i class="fas fa-user-plus me-2"></i>Create Account
                                    </button>
                                </form>

                                <div class="login-link">
                                    <p class="mb-0">Already have an account?
                                        <a href="login.php">
                                            <i class="fas fa-sign-in-alt me-1"></i>Login here
                                        </a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <?php echo getComplianceDisclaimerHTML(); ?>
            <div class="footer-bottom">
                <p>&copy; 2025 TOEFL ITP System. All rights reserved. | Developed with <span
                        style="color: white;">❤️</span> by <a href="https://frans.web.id" target="_blank"
                        style="color: white; text-decoration: none;">Frans Creative Studio</a></p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect - Same as index.php
        window.addEventListener('scroll', function () {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Password strength checker
        function checkPasswordStrength(password) {
            const strengthDiv = document.getElementById('passwordStrength');
            let strength = 0;
            let feedback = '';

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            switch (strength) {
                case 0:
                case 1:
                    feedback = '<span class="strength-weak">Weak password</span>';
                    break;
                case 2:
                case 3:
                    feedback = '<span class="strength-medium">Medium password</span>';
                    break;
                case 4:
                case 5:
                    feedback = '<span class="strength-strong">Strong password</span>';
                    break;
            }

            strengthDiv.innerHTML = feedback;
        }

        // Password confirmation validation
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');

            if (confirmPassword && password !== confirmPassword) {
                confirmField.setCustomValidity('Passwords do not match');
                confirmField.classList.add('is-invalid');
            } else {
                confirmField.setCustomValidity('');
                confirmField.classList.remove('is-invalid');
            }
        }

        // Event listeners
        document.getElementById('password').addEventListener('input', function () {
            checkPasswordStrength(this.value);
            validatePasswordMatch();
        });

        document.getElementById('confirm_password').addEventListener('input', validatePasswordMatch);

        // Username validation
        document.getElementById('username').addEventListener('input', function () {
            const username = this.value;
            const pattern = /^[a-zA-Z0-9_]+$/;

            if (username && !pattern.test(username)) {
                this.setCustomValidity('Username can only contain letters, numbers, and underscores');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        });

        // Form submission validation
        document.getElementById('registerForm').addEventListener('submit', function (e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
        });

        // Add floating animation to form elements
        const formInputs = document.querySelectorAll('.form-floating input');
        formInputs.forEach(input => {
            input.addEventListener('focus', function () {
                this.parentElement.style.transform = 'translateY(-2px)';
                this.parentElement.style.transition = 'transform 0.3s ease';
            });

            input.addEventListener('blur', function () {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.querySelector('.btn-close')) {
                    alert.querySelector('.btn-close').click();
                }
            });
        }, 5000);

        // Redirect to login after successful registration
        <?php if (!empty($success)): ?>
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 3000);
        <?php endif; ?>

        // Intersection Observer for animations - Same as index.php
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
    </script>
</body>

</html>
