<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Get website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id_user as id, username, password, full_name, role FROM users WHERE username = ? AND role = 'admin'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid admin credentials.";
        }
    } else {
        $error = "Invalid admin credentials.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        /* Admin Specific Overrides */
        body {
            /* Dark Slate Background for Admin */
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .admin-card {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border-top: 4px solid #ef4444; /* Red accent for Admin */
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-box {
            width: 64px;
            height: 64px;
            background: #fef2f2; /* Red-ish bg */
            color: #ef4444;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.75rem;
        }

        .btn-admin {
            background: #0f172a; /* Dark button */
            color: white;
            border-radius: 999px;
            padding: 0.75rem 1.25rem;
            font-size: 0.95rem;
            font-weight: 600;
            border: none;
            width: 100%;
            transition: all 0.2s;
        }
        .btn-admin:hover {
            background: #1e293b;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .form-group {
            position: relative;
            margin-bottom: 1.25rem;
        }
        .form-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        .tg-form-control {
            padding-left: 2.75rem;
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .tg-form-control:focus {
            background: white;
            border-color: #0f172a; /* Dark border on focus */
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.1);
        }
    </style>
</head>
<body class="tg-body">

    <div class="admin-card">
        <div style="text-align:center; margin-bottom:2rem;">
            <div class="logo-box">
                <i class="fas fa-user-shield"></i>
            </div>
            <h2 style="font-size:1.5rem; font-weight:700; color:#0f172a; margin-bottom:0.25rem;">Admin Portal</h2>
            <p style="color:#64748b; font-size:0.9rem; margin:0;">Restricted Access Only</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="tg-alert error" style="margin-bottom:1.5rem; border-color:#fecaca; background:#fef2f2; color:#b91c1c;">
                <i class="fas fa-lock me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <i class="fas fa-user-tag form-icon"></i>
                <input type="text" class="tg-form-control" name="username" placeholder="Admin Username" required>
            </div>

            <div class="form-group">
                <i class="fas fa-key form-icon"></i>
                <input type="password" class="tg-form-control" name="password" placeholder="Admin Password" required>
            </div>

            <button type="submit" class="btn-admin">
                <i class="fas fa-sign-in-alt" style="margin-right:0.5rem;"></i> Access Dashboard
            </button>
        </form>

        <div style="margin-top:2rem; padding-top:1.5rem; border-top:1px solid #f1f5f9; text-align:center;">
            <a href="../login.php" style="color:#64748b; font-size:0.85rem; text-decoration:none; display:inline-flex; align-items:center; transition:color 0.2s;">
                <i class="fas fa-arrow-left" style="margin-right:0.4rem;"></i> Return to Student Login
            </a>
        </div>
    </div>

    <!-- Simple Footer for Admin Context -->
    <div style="position:fixed; bottom:1rem; width:100%; text-align:center; color:rgba(255,255,255,0.3); font-size:0.75rem;">
        &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($website_title); ?> System
    </div>

</body>
</html>