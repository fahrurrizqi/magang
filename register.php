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
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Ensure phone column exists
        @$conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");

        // Validation
        if (empty($username) || empty($password) || empty($confirm_password) || empty($full_name) || empty($email)) {
            $error = "Semua field wajib diisi.";
        } elseif (strlen($username) < 3) {
            $error = "Username minimal 3 karakter.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
        } elseif (strlen($password) < 6) {
            $error = "Password minimal 6 karakter.";
        } elseif ($password !== $confirm_password) {
            $error = "Password tidak cocok.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Username hanya boleh huruf, angka, dan underscore.";
        } else {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
            if (!$stmt) {
                throw new Exception("Database prepare error: " . $conn->error);
            }

            $stmt->bind_param("s", $username);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                $error = "Username sudah digunakan. Silakan pilih username lain.";
                $stmt->close();
            } else {
                $stmt->close();

                // Check if email already exists
                $stmtEmail = $conn->prepare("SELECT id_user FROM users WHERE email = ?");
                $stmtEmail->bind_param("s", $email);
                $stmtEmail->execute();
                if ($stmtEmail->get_result()->num_rows > 0) {
                    $error = "Email sudah terdaftar. Silakan gunakan email lain.";
                    $stmtEmail->close();
                } else {
                    $stmtEmail->close();

                    // Create new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role) VALUES (?, ?, ?, ?, ?, 'student')");

                    if (!$stmt) {
                        throw new Exception("Database prepare error: " . $conn->error);
                    }

                    $phoneVal = !empty($phone) ? $phone : null;
                    $stmt->bind_param("sssss", $username, $hashed_password, $full_name, $email, $phoneVal);

                    if ($stmt->execute()) {
                        $success = "Akun berhasil dibuat! Silakan login dengan akun Anda.";
                    } else {
                        throw new Exception("Failed to insert user: " . $stmt->error);
                    }
                    $stmt->close();
                }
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
    <title>Register - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description" content="Join our TOEFL ITP-style practice platform. Create your free account to access practice tests, detailed score reports, and practice certificates.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e40af 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .logo-box {
            width: 64px;
            height: 64px;
            background: #eff6ff;
            color: var(--tg-blue);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.75rem;
        }
        .form-group {
            margin-bottom: 1.25rem;
            position: relative;
        }
        .form-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            z-index: 10;
            pointer-events: none;
        }
        .tg-form-control {
            padding-left: 2.75rem;
        }
        .form-hint {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 0.25rem;
            padding-left: 0.25rem;
        }
        .password-strength {
            margin-top: 0.35rem;
            font-size: 0.75rem;
        }
        .strength-weak { color: #dc2626; }
        .strength-medium { color: #d97706; }
        .strength-strong { color: #16a34a; }
        .register-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
            color: #64748b;
        }
        .register-footer a {
            color: var(--tg-blue);
            text-decoration: none;
            font-weight: 500;
        }
        .register-footer a:hover {
            text-decoration: underline;
        }
        .terms-check {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            color: #64748b;
        }
        .terms-check input[type="checkbox"] {
            margin-top: 3px;
            accent-color: var(--tg-blue);
        }
        .terms-check a {
            color: var(--tg-blue);
            text-decoration: none;
        }
        .terms-check a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body class="tg-body">

    <div class="register-card">
        <div class="register-header">
            <div class="logo-box">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo" style="width:40px;height:40px;object-fit:contain;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
            </div>
            <h2 style="font-size:1.5rem; font-weight:700; color:#1e293b; margin-bottom:0.5rem;">Create Account</h2>
            <p style="color:#64748b; margin:0;">Join us and start your TOEFL preparation</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="tg-alert error" style="margin-bottom:1.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="tg-alert success" style="margin-bottom:1.5rem;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <p style="font-size:0.8rem; margin:0.5rem 0 0; opacity:0.8;">Redirecting to login...</p>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" id="registerForm">
            <div class="form-group">
                <i class="fas fa-user form-icon"></i>
                <input type="text" class="tg-form-control" name="full_name" id="full_name" placeholder="Nama Lengkap" required
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <i class="fas fa-envelope form-icon"></i>
                <input type="email" class="tg-form-control" name="email" id="email" placeholder="Email" required
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <i class="fas fa-phone form-icon"></i>
                <input type="tel" class="tg-form-control" name="phone" id="phone" placeholder="No. HP (opsional)"
                    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <i class="fas fa-at form-icon"></i>
                <input type="text" class="tg-form-control" name="username" id="username" placeholder="Username" required
                    minlength="3" pattern="[a-zA-Z0-9_]+"
                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <i class="fas fa-lock form-icon"></i>
                <input type="password" class="tg-form-control" name="password" id="password" placeholder="Password" required minlength="6">
                <div id="passwordStrength" class="password-strength"></div>
            </div>

            <div class="form-group">
                <i class="fas fa-check form-icon"></i>
                <input type="password" class="tg-form-control" name="confirm_password" id="confirm_password" placeholder="Konfirmasi Password" required minlength="6">
            </div>

            <div class="terms-check">
                <input type="checkbox" id="terms" required>
                <label for="terms">
                    I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                </label>
            </div>

            <button type="submit" class="btn-tg-primary tg-w-full" style="padding:0.75rem;">
                <i class="fas fa-user-plus" style="margin-right:0.5rem;"></i> Create Account
            </button>
        </form>

        <div class="register-footer">
            <p style="margin-bottom:0.5rem;">Already have an account? <a href="login.php">Login</a></p>
            <a href="index.php" style="color:#94a3b8; font-size:0.85rem;"><i class="fas fa-arrow-left" style="margin-right:0.25rem;"></i> Back to Home</a>
        </div>
    </div>

    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            let strength = 0;

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            if (password.length === 0) {
                strengthDiv.innerHTML = '';
            } else if (strength <= 1) {
                strengthDiv.innerHTML = '<span class="strength-weak"><i class="fas fa-circle" style="font-size:0.5rem;margin-right:4px;"></i> Weak</span>';
            } else if (strength <= 3) {
                strengthDiv.innerHTML = '<span class="strength-medium"><i class="fas fa-circle" style="font-size:0.5rem;margin-right:4px;"></i> Medium</span>';
            } else {
                strengthDiv.innerHTML = '<span class="strength-strong"><i class="fas fa-circle" style="font-size:0.5rem;margin-right:4px;"></i> Strong</span>';
            }

            validatePasswordMatch();
        });

        // Password match validation
        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');

            if (confirmPassword && password !== confirmPassword) {
                confirmField.style.borderColor = '#dc2626';
            } else {
                confirmField.style.borderColor = '';
            }
        }

        document.getElementById('confirm_password').addEventListener('input', validatePasswordMatch);

        // Form submit validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
        });

        // Redirect after successful registration
        <?php if (!empty($success)): ?>
            setTimeout(() => { window.location.href = 'login.php'; }, 3000);
        <?php endif; ?>
    </script>
</body>
</html>
