<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$error = '';
$success = '';

// Show warning if redirected from checkout
if (isset($_SESSION['checkout_warning'])) {
    $error = $_SESSION['checkout_warning'];
    unset($_SESSION['checkout_warning']);
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'update_profile') {
            $full_name = trim($_POST['full_name']);
            $username = trim($_POST['username']);
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            // Ensure phone column exists
            @$conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");

            if (empty($full_name) || empty($username) || empty($email)) {
                $error = "Nama, username, dan email wajib diisi.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Format email tidak valid.";
            } else {
                // Check if username is already taken by another user
                $check_stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
                $check_stmt->bind_param("si", $username, $_SESSION['user_id']);
                $check_stmt->execute();

                if ($check_stmt->get_result()->num_rows > 0) {
                    $error = "Username sudah digunakan oleh user lain.";
                } else {
                    // Check if email is already taken by another user
                    $check_email = $conn->prepare("SELECT id_user FROM users WHERE email = ? AND id_user != ?");
                    $check_email->bind_param("si", $email, $_SESSION['user_id']);
                    $check_email->execute();

                    if ($check_email->get_result()->num_rows > 0) {
                        $error = "Email sudah digunakan oleh user lain.";
                    } else {
                        // Update profile
                        $phoneVal = !empty($phone) ? $phone : null;
                        $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, phone = ? WHERE id_user = ?");
                        $stmt->bind_param("ssssi", $full_name, $username, $email, $phoneVal, $_SESSION['user_id']);

                        if ($stmt->execute()) {
                            $_SESSION['full_name'] = $full_name;
                            $_SESSION['username'] = $username;
                            $success = "Profil berhasil diperbarui!";
                        } else {
                            $error = "Gagal memperbarui profil: " . $conn->error;
                        }
                    }
                }
            }
        } elseif ($_POST['action'] == 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = "All password fields are required.";
            } elseif ($new_password !== $confirm_password) {
                $error = "New passwords do not match.";
            } elseif (strlen($new_password) < 6) {
                $error = "New password must be at least 6 characters long.";
            } else {
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM users WHERE id_user = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    if (password_verify($current_password, $user['password'])) {
                        // Update password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                        $update_stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);

                        if ($update_stmt->execute()) {
                            $success = "Password changed successfully!";
                        } else {
                            $error = "Failed to change password: " . $conn->error;
                        }
                    } else {
                        $error = "Current password is incorrect.";
                    }
                } else {
                    $error = "User not found.";
                }
            }
        }
    }
}

// Get current user data — ensure email & phone columns exist
$existingCols = [];
$colResult = $conn->query("SHOW COLUMNS FROM users");
if ($colResult) {
    while ($col = $colResult->fetch_assoc()) {
        $existingCols[] = $col['Field'];
    }
}
if (!in_array('email', $existingCols)) {
    $conn->query("ALTER TABLE users ADD COLUMN email VARCHAR(100) DEFAULT NULL");
}
if (!in_array('phone', $existingCols)) {
    $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
}

$stmt = $conn->prepare("SELECT username, full_name, email, phone, created_at FROM users WHERE id_user = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

// Get user statistics
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_tests,
        MAX(total_score) as best_score,
        AVG(total_score) as avg_score,
        MIN(completed_at) as first_test,
        MAX(completed_at) as last_test
    FROM test_results 
    WHERE id_user = ?
");
$stats_stmt->bind_param("i", $_SESSION['user_id']);
$stats_stmt->execute();
$user_stats = $stats_stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Profile Settings</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <style>
        .profile-tab-content { display: none; }
        .profile-tab-content.active { display: block; }
        .form-group { margin-bottom: 1.25rem; }
    </style>
</head>

<body class="tg-body">

    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>

            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="my_packages.php"><i class="fas fa-layer-group" style="margin-right:4px"></i> My Packages</a></li>
                <li class="divider"></li>
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Buy Packages</a></li>
                <li class="divider"></li>
                <li><a href="transactions.php"><i class="fas fa-receipt" style="margin-right:4px"></i> Transactions</a></li>
                <li class="divider"></li>
                <li><a href="profile.php" class="active"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="tg-avatar">
                <?php echo strtoupper(substr($user_data['full_name'] ?? 'S', 0, 2)); ?>
            </div>
            <h1><?php echo htmlspecialchars($user_data['full_name']); ?></h1>
            <p>@<?php echo htmlspecialchars($user_data['username']); ?> &middot; Member since <?php echo date('M Y', strtotime($user_data['created_at'])); ?></p>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div class="tg-alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
                <button class="close-btn" onclick="this.parentElement.style.display='none'"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="tg-alert success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
                <button class="close-btn" onclick="this.parentElement.style.display='none'"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="tg-grid-3 tg-mb-xl">
            <div class="tg-stat-card">
                <h3><?php echo $user_stats['total_tests'] ?? 0; ?></h3>
                <p><i class="fas fa-clipboard-list" style="margin-right:0.3rem"></i> Tests Completed</p>
            </div>
            <div class="tg-stat-card" style="background:linear-gradient(135deg, #059669, #10b981);">
                <h3><?php echo $user_stats['best_score'] ?? '-'; ?></h3>
                <p><i class="fas fa-trophy" style="margin-right:0.3rem"></i> Best Score</p>
            </div>
            <div class="tg-stat-card" style="background:linear-gradient(135deg, #7c3aed, #a855f7);">
                <h3><?php echo $user_stats['avg_score'] ? round($user_stats['avg_score']) : '-'; ?></h3>
                <p><i class="fas fa-chart-line" style="margin-right:0.3rem"></i> Average Score</p>
            </div>
        </div>

        <div class="tg-row">
            <!-- Left Column (Form) -->
            <div class="tg-col-8">
                <div class="tg-card-flat">
                    <!-- Tabs -->
                    <div class="tg-tabs">
                        <button class="tg-tab active" onclick="showTab('profile')">
                            <i class="fas fa-user"></i> Profile
                        </button>
                        <button class="tg-tab" onclick="showTab('password')">
                            <i class="fas fa-lock"></i> Password
                        </button>
                    </div>

                    <!-- Profile Tab -->
                    <div id="tab-profile" class="profile-tab-content active">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label class="tg-form-label">Nama Lengkap <span style="color:#dc2626">*</span></label>
                                <input type="text" name="full_name" class="tg-form-control"
                                    value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">Email <span style="color:#dc2626">*</span></label>
                                <input type="email" name="email" class="tg-form-control"
                                    value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required
                                    placeholder="contoh@email.com">
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">No. HP</label>
                                <input type="tel" name="phone" class="tg-form-control"
                                    value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>"
                                    placeholder="08xxxxxxxxxx">
                                <small style="color:#94a3b8; font-size:0.75rem;">Digunakan untuk notifikasi pembayaran</small>
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">Username <span style="color:#dc2626">*</span></label>
                                <input type="text" name="username" class="tg-form-control"
                                    value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">Akun Dibuat</label>
                                <input type="text" class="tg-form-control"
                                    value="<?php echo date('d F Y', strtotime($user_data['created_at'])); ?>" readonly>
                            </div>

                            <button type="submit" class="btn-tg-primary">
                                <i class="fas fa-save" style="margin-right:0.4rem"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>

                    <!-- Password Tab -->
                    <div id="tab-password" class="profile-tab-content">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label class="tg-form-label">Current Password <span style="color:#dc2626">*</span></label>
                                <input type="password" name="current_password" class="tg-form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">New Password <span style="color:#dc2626">*</span></label>
                                <input type="password" name="new_password" class="tg-form-control" required minlength="6">
                                <small class="tg-text-muted tg-text-xs">Minimum 6 characters</small>
                            </div>

                            <div class="form-group">
                                <label class="tg-form-label">Confirm New Password <span style="color:#dc2626">*</span></label>
                                <input type="password" name="confirm_password" class="tg-form-control" required>
                            </div>

                            <button type="submit" class="btn-tg-primary">
                                <i class="fas fa-key" style="margin-right:0.4rem"></i> Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column (Info) -->
            <div class="tg-col-4">
                <div class="tg-card-flat tg-mb-md">
                    <div class="tg-section-title" style="margin-bottom:0.75rem;">
                        <span class="icon"><i class="fas fa-info-circle"></i></span>
                        Quick Info
                    </div>
                    <div class="tg-list-item" style="margin-bottom:0.5rem;">
                        <div class="tg-icon-circle blue"><i class="fas fa-calendar"></i></div>
                        <div>
                            <div class="tg-text-xs tg-text-muted">Last Test</div>
                            <div style="font-weight:600; font-size:0.9rem;">
                                <?php echo $user_stats['last_test'] ? date('M d, Y', strtotime($user_stats['last_test'])) : 'Not yet'; ?>
                            </div>
                        </div>
                    </div>
                    <div class="tg-list-item" style="margin-bottom:0.5rem;">
                        <div class="tg-icon-circle green"><i class="fas fa-flag"></i></div>
                        <div>
                            <div class="tg-text-xs tg-text-muted">First Test</div>
                            <div style="font-weight:600; font-size:0.9rem;">
                                <?php echo $user_stats['first_test'] ? date('M d, Y', strtotime($user_stats['first_test'])) : 'Not yet'; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tg-card-flat">
                    <div class="tg-section-title" style="margin-bottom:0.75rem;">
                        <span class="icon"><i class="fas fa-shield-alt"></i></span>
                        Security Tips
                    </div>
                    <ul style="padding-left:1.25rem; margin:0; font-size:0.85rem; color:var(--tg-text-muted); line-height:2;">
                        <li>Use a strong, unique password</li>
                        <li>At least 6 characters required</li>
                        <li>Never share your credentials</li>
                        <li>Change password regularly</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Quick Links</h6>
                <a href="../index.php">Home</a>
                <a href="index.php">Dashboard</a>
                <a href="packages.php">Packages</a>
            </div>
            <div class="tg-footer-col">
                <h6>Practice</h6>
                <a href="test.php?section=listening&start=1&type=trial">Listening</a>
                <a href="test.php?section=structure&start=1&type=trial">Structure</a>
                <a href="test.php?section=reading&start=1&type=trial">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <a href="profile.php">Profile Settings</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://google.com" target="_blank">Osee Digital</a></span>
        </div>
    </footer>

    <script>
        // Navbar scroll
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        // Tab switching
        function showTab(tab) {
            document.querySelectorAll('.profile-tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tg-tab').forEach(el => el.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            event.target.closest('.tg-tab').classList.add('active');
        }
    </script>
</body>

</html>