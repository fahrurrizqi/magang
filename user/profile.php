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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'update_profile') {
            $full_name = trim($_POST['full_name']);
            $username = trim($_POST['username']);
            
            if (empty($full_name) || empty($username)) {
                $error = "Full name and username are required.";
            } else {
                // Check if username is already taken by another user
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $check_stmt->bind_param("si", $username, $_SESSION['user_id']);
                $check_stmt->execute();
                
                if ($check_stmt->get_result()->num_rows > 0) {
                    $error = "Username is already taken by another user.";
                } else {
                    // Update profile
                    $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $full_name, $username, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $_SESSION['full_name'] = $full_name;
                        $_SESSION['username'] = $username;
                        $success = "Profile updated successfully!";
                    } else {
                        $error = "Failed to update profile: " . $conn->error;
                    }
                }
            }
        }
        
        elseif ($_POST['action'] == 'change_password') {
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
                $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    
                    if (password_verify($current_password, $user['password'])) {
                        // Update password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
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

// Get current user data
$stmt = $conn->prepare("SELECT username, full_name, created_at FROM users WHERE id = ?");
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding-top: 76px;
        }
        
        /* Monochromatic Maroon and White Theme */
        .hero-section {
            background: linear-gradient(135deg, #800020 0%, #A0002A 100%);
            color: #ffffff;
            padding: 3rem 0;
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
        
        /* Card Styles - Monochromatic */
        .card {
            border: 2px solid #800020;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(128, 0, 32, 0.1);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(128, 0, 32, 0.2);
        }
        
        .stats-card {
            background: linear-gradient(135deg, #800020, #A0002A);
            color: #ffffff;
            border: 2px solid #5C0016;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(128, 0, 32, 0.3);
        }
        
        .stats-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #ffffff;
        }
        
        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, #800020 0%, #A0002A 100%) !important;
            box-shadow: 0 2px 15px rgba(128, 0, 32, 0.3);
            padding: 1rem 0;
        }
        
        .navbar-brand {
            color: #ffffff !important;
            font-weight: 600;
            font-size: 1.25rem;
            text-decoration: none;
        }
        
        .navbar-brand:hover {
            color: #ffffff !important;
        }
        
        .navbar-toggler {
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.25rem 0.5rem;
        }
        
        .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25);
        }
        
        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.8%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            margin: 0 0.25rem;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        
        .nav-link:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }
        
        .nav-link.active {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.2);
            font-weight: 600;
        }
        
        .nav-link i {
            color: inherit;
        }
        
        /* Form Styles */
        .form-control {
            border: 2px solid #800020;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #A0002A;
            box-shadow: 0 0 0 0.2rem rgba(128, 0, 32, 0.25);
        }
        
        .form-label {
            color: #800020;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, #800020, #A0002A);
            border: 2px solid #800020;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #A0002A, #B33A3A);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(128, 0, 32, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #800020, #A0002A);
            border: 2px solid #800020;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #A0002A, #B33A3A);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(128, 0, 32, 0.3);
        }
        
        /* Tab Styles */
        .nav-tabs {
            border-bottom: 2px solid #800020;
        }
        
        .nav-tabs .nav-link {
            border: 2px solid transparent;
            border-radius: 10px 10px 0 0;
            color: #800020;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .nav-tabs .nav-link:hover {
            border-color: #800020;
            background: rgba(128, 0, 32, 0.05);
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #800020, #A0002A);
            color: #ffffff;
            border-color: #800020;
        }
        
        /* Alert Styles */
        .alert-danger {
            background: linear-gradient(135deg, rgba(160, 0, 42, 0.1), rgba(255, 255, 255, 0.9));
            border: 2px solid #A0002A;
            border-radius: 12px;
            color: #800020;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.1), rgba(255, 255, 255, 0.9));
            border: 2px solid #800020;
            border-radius: 12px;
            color: #800020;
        }
        
        /* Text Colors */
        .text-maroon {
            color: #800020 !important;
        }
        
        h1, h2, h3, h4, h5, h6 {
            color: #800020;
        }
        
        .fas {
            color: #800020;
        }
        
        /* Avatar Circle */
        .avatar-circle {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #800020, #A0002A);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #ffffff;
            margin: 0 auto 1rem;
            border: 3px solid #5C0016;
        }
        
        /* Input Group */
        .input-group-text {
            background: linear-gradient(135deg, #800020, #A0002A);
            color: #ffffff;
            border: 2px solid #800020;
            border-radius: 10px 0 0 10px;
        }
        
        /* Responsive */
        @media (max-width: 991.98px) {
            .navbar-nav {
                padding-top: 1rem;
                border-top: 1px solid rgba(255, 255, 255, 0.2);
                margin-top: 1rem;
            }
            
            .nav-link {
                margin: 0.25rem 0;
                padding: 0.75rem 1rem !important;
            }
        }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 0;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            .stats-card {
                margin-bottom: 1rem;
            }
        }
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
                        <a class="nav-link" href="../index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../trial.php">
                            <i class="fas fa-flask me-1"></i>Free Trial
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user-cog me-1"></i>Profile
                        </a>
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
            <div class="hero-content text-center">
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 2)); ?>
                </div>
                <h1 class="display-5 fw-bold mb-2"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>
                <p class="lead mb-0">
                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                    <span class="mx-3">|</span>
                    <i class="fas fa-calendar me-2"></i>Member since <?php echo date('M Y', strtotime($user_data['created_at'])); ?>
                </p>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="row">
            <!-- User Statistics -->
            <div class="col-lg-4">
                <h4 class="mb-3">
                    <i class="fas fa-chart-line me-2"></i>Your Statistics
                </h4>
                
                <div class="stats-card">
                    <h3><?php echo $user_stats['total_tests'] ?: '0'; ?></h3>
                    <p class="mb-0">Tests Completed</p>
                </div>
                
                <?php if ($user_stats['total_tests'] > 0): ?>
                    <div class="stats-card">
                        <h3><?php echo $user_stats['best_score']; ?></h3>
                        <p class="mb-0">Best Score</p>
                    </div>
                    
                    <div class="stats-card">
                        <h3><?php echo round($user_stats['avg_score']); ?></h3>
                        <p class="mb-0">Average Score</p>
                    </div>
                    
                    <div class="card">
                        <div class="card-body">
                            <h6 class="mb-3">
                                <i class="fas fa-info-circle me-2"></i>Test History
                            </h6>
                            <p class="mb-2">
                                <strong>First Test:</strong><br>
                                <small class="text-muted"><?php echo date('M j, Y', strtotime($user_stats['first_test'])); ?></small>
                            </p>
                            <p class="mb-0">
                                <strong>Latest Test:</strong><br>
                                <small class="text-muted"><?php echo date('M j, Y', strtotime($user_stats['last_test'])); ?></small>
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-clipboard-list fa-3x mb-3" style="color: #800020 !important;"></i>
                            <p class="text-muted">No tests completed yet.<br>Start your first test to see statistics!</p>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-play me-2"></i>Start Test
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Settings -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h4 class="mb-4">
                            <i class="fas fa-cog me-2"></i>Profile Settings
                        </h4>
                        
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Tabs -->
                        <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                                    <i class="fas fa-user me-2"></i>Profile Information
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                                    <i class="fas fa-lock me-2"></i>Change Password
                                </button>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="profileTabsContent">
                            <!-- Profile Information Tab -->
                            <div class="tab-pane fade show active" id="profile" role="tabpanel">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">
                                                    <i class="fas fa-user me-2"></i>Full Name
                                                </label>
                                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                                       value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="username" class="form-label">
                                                    <i class="fas fa-at me-2"></i>Username
                                                </label>
                                                <input type="text" class="form-control" id="username" name="username" 
                                                       value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-shield-alt me-2"></i>Account Type
                                        </label>
                                        <input type="text" class="form-control" value="Student" readonly>
                                        <small class="text-muted">Account type cannot be changed</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-calendar me-2"></i>Member Since
                                        </label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo date('F j, Y g:i A', strtotime($user_data['created_at'])); ?>" readonly>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Profile
                                    </button>
                                </form>
                            </div>
                            
                            <!-- Change Password Tab -->
                            <div class="tab-pane fade" id="password" role="tabpanel">
                                <form method="POST" id="passwordForm">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">
                                            <i class="fas fa-lock me-2"></i>Current Password
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">
                                            <i class="fas fa-key me-2"></i>New Password
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="new_password" name="new_password" 
                                                   minlength="6" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Password must be at least 6 characters long</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">
                                            <i class="fas fa-check me-2"></i>Confirm New Password
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                   minlength="6" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Password Requirements:</strong>
                                        <ul class="mb-0 mt-2">
                                            <li>At least 6 characters long</li>
                                            <li>Use a combination of letters and numbers for better security</li>
                                            <li>Avoid using personal information</li>
                                        </ul>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password confirmation validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match!');
                return false;
            }
        });
        
        // Real-time password match validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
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
        
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>