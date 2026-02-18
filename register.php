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
    <title>Register - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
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
            max-width: 480px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
            top: 50%; /* Center icon vertically in general */
            transform: translateY(-50%);
            color: #9ca3af;
            z-index: 10;
            pointer-events: none;
        }
        /* Custom adjustment for form-icon in standard inputs with labels if needed, 
           but here we use placeholders or simple labels. */
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--tg-text);
        }
        .tg-form-control {
            padding-left: 2.75rem; /* Space for icon */
        }
        /* Override form-icon position if label exists above input */
        .form-group label + .form-wrapper {
            position: relative;
        }
        .form-group label + .form-wrapper .form-icon {
            top: 50%;
        }

        .password-strength {
            font-size: 0.75rem;
            margin-top: 0.4rem;
            height: 1.2em;
            font-weight: 600;
        }
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #f59e0b; }
        .strength-strong { color: #10b981; }

        .form-check-input {
            width: 1.1em;
            height: 1.1em;
            margin-top: 0.2em;
            border-radius: 4px;
            border: 1px solid #d1d5db;
        }
        .form-check-input:checked {
            background-color: var(--tg-blue);
            border-color: var(--tg-blue);
        }
    </style>
</head>
<body class="tg-body">

    <div class="register-card">
        <div style="text-align:center; margin-bottom:2rem;">
            <div class="logo-box">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo" style="width:40px;height:40px;object-fit:contain;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
            </div>
            <h2 style="font-size:1.5rem; font-weight:700; color:#1e293b; margin-bottom:0.5rem;">Create Account</h2>
            <p style="color:#64748b; margin:0;">Join us to start your TOEFL journey</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="tg-alert error" style="margin-bottom:1.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="tg-alert success" style="margin-bottom:1.5rem;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" id="registerForm">
            <div class="form-group">
                <label>Full Name</label>
                <div class="form-wrapper" style="position:relative;">
                    <i class="fas fa-user form-icon"></i>
                    <input type="text" class="tg-form-control" name="full_name" placeholder="John Doe" required style="width:100%;">
                </div>
            </div>

            <div class="form-group">
                <label>Username</label>
                <div class="form-wrapper" style="position:relative;">
                    <i class="fas fa-at form-icon"></i>
                    <input type="text" class="tg-form-control" name="username" id="username" placeholder="johndoe123" required minlength="3" pattern="[a-zA-Z0-9_]+" style="width:100%;">
                </div>
            </div>

            <div class="tg-grid-2" style="column-gap:1rem;">
                <div class="form-group">
                    <label>Password</label>
                    <div class="form-wrapper" style="position:relative;">
                        <i class="fas fa-lock form-icon"></i>
                        <input type="password" class="tg-form-control" name="password" id="password" placeholder="••••••" required minlength="6" style="width:100%;">
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm</label>
                    <div class="form-wrapper" style="position:relative;">
                        <i class="fas fa-check form-icon"></i>
                        <input type="password" class="tg-form-control" name="confirm_password" id="confirm_password" placeholder="••••••" required minlength="6" style="width:100%;">
                    </div>
                </div>
            </div>
            <div id="passwordStrength" class="password-strength" style="margin-top:-0.75rem; margin-bottom:1rem;"></div>

            <div class="form-group" style="display:flex; align-items:flex-start; margin-bottom:1.5rem;">
                <input class="form-check-input" type="checkbox" id="terms" required style="margin-right:0.75rem;">
                <label for="terms" style="font-size:0.85rem; color:#64748b; font-weight:400; line-height:1.4; margin:0;">
                    I agree to the <a href="#" style="color:var(--tg-blue); text-decoration:none;">Terms of Service</a> and <a href="#" style="color:var(--tg-blue); text-decoration:none;">Privacy Policy</a>
                </label>
            </div>

            <button type="submit" class="btn-tg-primary tg-w-full" style="padding:0.75rem; font-size:1rem;">
                <i class="fas fa-user-plus" style="margin-right:0.5rem;"></i> Create Account
            </button>
        </form>

        <div style="margin-top:1.5rem; text-align:center; font-size:0.9rem; color:#64748b;">
            <p style="margin-bottom:0.5rem;">Already have an account? <a href="login.php" style="color:var(--tg-blue); font-weight:500; text-decoration:none;">Login here</a></p>
            <a href="index.php" style="color:#94a3b8; font-size:0.85rem; text-decoration:none;"><i class="fas fa-arrow-left" style="margin-right:0.25rem;"></i> Back to Home</a>
        </div>
    </div>

    <script>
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

        // Event listeners
        document.getElementById('password').addEventListener('input', function () {
            checkPasswordStrength(this.value);
            const confirm = document.getElementById('confirm_password');
            if(confirm.value) validateMatch();
        });

        document.getElementById('confirm_password').addEventListener('input', validateMatch);

        function validateMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password');
            if (confirm.value && password !== confirm.value) {
                confirm.style.borderColor = '#dc3545';
            } else {
                confirm.style.borderColor = '';
            }
        }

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

        // Redirect to login after successful registration
        <?php if (!empty($success)): ?>
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 3000);
        <?php endif; ?>
    </script>
</body>
</html>
