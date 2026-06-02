<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'includes/config.php';
require_once 'includes/settings.php';
require_once 'includes/test_helper.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// If user is already logged in, redirect them to the dashboard
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: user/index.php");
    }
    exit();
}

// ===== DEVICE MANAGEMENT (run on every page load) =====
// Ensure user_sessions table exists and clean stale sessions
try {
    $conn->query("CREATE TABLE IF NOT EXISTS user_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_id VARCHAR(128) NOT NULL,
        device_info VARCHAR(255) DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_active_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        UNIQUE KEY unique_session (session_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Clean stale sessions (4h inactivity = expired)
    $conn->query("DELETE FROM user_sessions WHERE last_active_at < DATE_SUB(NOW(), INTERVAL 4 HOUR)");
} catch (Exception $e) {}
$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'blocked') {
    $error = 'Akun Anda telah diblokir oleh admin. Silakan hubungi administrator.';
}
// Also handle expired device limit error from check_blocked
if (isset($_GET['error']) && $_GET['error'] === 'device_limit') {
    $error = 'Akun ini sudah digunakan di 2 perangkat. Silakan logout dari perangkat lain terlebih dahulu.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Allow both students and admins to login
    $stmt = $conn->prepare("SELECT id_user as id, username, password, full_name, role, 'active' as status FROM users WHERE username = ?");
    if (!$stmt) {
        error_log('Login prepare failed: ' . $conn->error);
        die('Database error. Please contact the administrator.');
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {

            // Blocked users cannot login
            if ($user['status'] === 'blocked') {
                $error = "Akun Anda telah diblokir. Silakan hubungi admin.";
            } else {

            // ===== DEVICE LIMIT CHECK (Max 2 Devices) =====
            $maxDevices = 2;
            $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';

            // First: clean this user's OWN stale sessions from the SAME IP 
            // (same device re-login should not count as multiple devices)
            $cleanStmt = $conn->prepare("DELETE FROM user_sessions WHERE user_id = ? AND ip_address = ? AND session_id != ?");
            $cleanStmt->bind_param("iss", $user['id'], $currentIp, session_id());
            $cleanStmt->execute();

            // Count remaining active sessions for this user
            $sessStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM user_sessions WHERE user_id = ?");
            $sessStmt->bind_param("i", $user['id']);
            $sessStmt->execute();
            $sessCount = (int)$sessStmt->get_result()->fetch_assoc()['cnt'];

            if ($sessCount >= $maxDevices) {
                $error = "Akun ini sudah digunakan di $maxDevices perangkat. Silakan logout dari salah satu perangkat terlebih dahulu untuk login di perangkat baru.";
            } else {
                // Register this session
                $sessionId = session_id();
                $deviceInfo = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
                $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

                $regStmt = $conn->prepare("INSERT INTO user_sessions (user_id, session_id, device_info, ip_address) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_active_at = NOW()");
                $regStmt->bind_param("isss", $user['id'], $sessionId, $deviceInfo, $ipAddress);
                $regStmt->execute();

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                $active_session = getLatestActiveTestSessionRow($_SESSION['user_id']);
                if ($active_session) {
                    $_SESSION['test_session'] = $active_session['test_session'];
                    $_SESSION['test_type'] = $active_session['test_type'];
                    $_SESSION['current_section'] = $active_session['current_section'] ?? 'listening';
                    if (!empty($active_session['test_started_at'])) {
                        $_SESSION['test_start_time'] = strtotime($active_session['test_started_at']);
                    }
                    if (!empty($active_session['section_started_at'])) {
                        $_SESSION['section_start_time'] = strtotime($active_session['section_started_at']);
                    }
                    $resume_section = $active_session['current_section'] ?? 'listening';
                    $resume_question = max(1, (int)($active_session['current_question'] ?? 1));
                    $resume_type = $active_session['test_type'] ?? 'exam';
                    $resume_package_param = $active_session['package_id'] ? "&package=" . urlencode($active_session['package_id']) : "";
                    header("Location: user/test.php?section=$resume_section&q=$resume_question&type=$resume_type$resume_package_param");
                } else {
                    header("Location: user/index.php");
                }
            }
            exit();
            } // end device limit else
            } // end blocked check
        } else {
            $error = "Invalid credentials.";
        }
    } else {
        $error = "Invalid credentials.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e40af 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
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
        .login-header {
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
            padding-left: 2.75rem; /* Space for icon */
        }
        .login-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
            color: #64748b;
        }
        .login-footer a {
            color: var(--tg-blue);
            text-decoration: none;
            font-weight: 500;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body class="tg-body">

    <div class="login-card">
        <div class="login-header">
            <div class="logo-box">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo" style="width:40px;height:40px;object-fit:contain;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
            </div>
            <h2 style="font-size:1.5rem; font-weight:700; color:#1e293b; margin-bottom:0.5rem;">Welcome Back</h2>
            <p style="color:#64748b; margin:0;">Sign in to continue your learning</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="tg-alert error" style="margin-bottom:1.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <i class="fas fa-user form-icon"></i>
                <input type="text" class="tg-form-control" name="username" placeholder="Username" required>
            </div>

            <div class="form-group">
                <i class="fas fa-lock form-icon"></i>
                <input type="password" class="tg-form-control" name="password" placeholder="Password" required>
            </div>

            <button type="submit" class="btn-tg-primary tg-w-full" style="padding:0.75rem;">
                <i class="fas fa-sign-in-alt" style="margin-right:0.5rem;"></i> Login
            </button>
        </form>

        <div class="login-footer">
            <p style="margin-bottom:0.5rem;">Don't have an account? <a href="register.php">Register</a></p>
            <a href="index.php" style="color:#94a3b8; font-size:0.85rem;"><i class="fas fa-arrow-left" style="margin-right:0.25rem;"></i> Back to Home</a>
        </div>
    </div>

</body>
</html>
