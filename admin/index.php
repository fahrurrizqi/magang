<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get statistics
$stats = [];

// Total questions
$result = $conn->query("SELECT COUNT(*) as total FROM soal_listening");
$stats['listening'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM soal_structure");
$stats['structure'] = $result->fetch_assoc()['total'];

$result = $conn->query("SELECT COUNT(*) as total FROM soal_reading");
$stats['reading'] = $result->fetch_assoc()['total'];

// Total users
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$stats['users'] = $result->fetch_assoc()['total'];

// Total tests taken
$result = $conn->query("SELECT COUNT(*) as total FROM test_results");
$stats['tests'] = $result->fetch_assoc()['total'];

// Recent test results
$recent_tests = $conn->query("
    SELECT tr.*, u.full_name, u.username 
    FROM test_results tr 
    JOIN users u ON tr.id_user = u.id 
    ORDER BY tr.completed_at DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Admin Dashboard</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--white) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-sidebar {
            background: var(--maroon-primary);
            color: white;
            min-height: 100vh;
            border-right: 1px solid var(--border-gray);
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 0.75rem 1rem;
            border-radius: 4px;
            margin: 0.25rem 0.5rem;
            transition: background-color 0.2s ease;
            font-weight: 400;
            font-size: 0.875rem;
        }
        
        .admin-sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .admin-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }
        
        .admin-content {
            background: var(--white);
            min-height: 100vh;
            padding: 1.5rem;
        }
        
        .stats-card {
            background: var(--white);
            border: 1px solid var(--border-gray);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            transition: box-shadow 0.2s ease;
            box-shadow: var(--shadow);
        }
        
        .stats-card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .stats-card i {
            font-size: 2rem;
            margin-bottom: 0.75rem;
            color: var(--maroon-primary);
        }
        
        .stats-card h3 {
            font-size: 2rem;
            font-weight: 500;
            color: var(--maroon-primary);
            margin-bottom: 0.5rem;
        }
        
        .stats-card p {
            color: #6c757d;
            font-weight: 400;
            margin: 0;
            font-size: 0.875rem;
        }
        
        .content-card {
            background: var(--white);
            border: 1px solid var(--border-gray);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            transition: box-shadow 0.2s ease;
        }
        
        .content-card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .content-card h4 {
            color: var(--maroon-primary);
            font-weight: 500;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-gray);
            font-size: 1.1rem;
        }
        
        .admin-header {
            background: var(--maroon-primary);
            color: white;
            padding: 1rem 1.5rem;
            margin: -1.5rem -1.5rem 1.5rem -1.5rem;
            border-radius: 7px 7px 0 0;
        }
        
        .admin-header h1 {
            margin: 0;
            font-weight: 500;
            font-size: 1.5rem;
        }
        
        .table-container {
            background: var(--white);
            border: 1px solid var(--border-gray);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .table thead th {
            background: var(--maroon-primary);
            color: white;
            border: none;
            padding: 0.75rem;
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .table tbody td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-gray);
            vertical-align: middle;
            font-size: 0.875rem;
        }
        
        .table tbody tr:hover {
            background: rgba(128, 0, 32, 0.03);
        }
        
        .quick-actions .btn {
            margin-bottom: 0.5rem;
            border-radius: 4px;
            padding: 0.5rem 1rem;
            font-weight: 400;
            transition: background-color 0.2s ease;
            font-size: 0.875rem;
        }
        
        .system-info {
            background: var(--light-gray);
            border: 1px solid var(--border-gray);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .system-info h5 {
            color: var(--maroon-primary);
            font-weight: 500;
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-gray);
            font-size: 1rem;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.375rem 0;
            border-bottom: 1px solid var(--border-gray);
            font-size: 0.875rem;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-item span {
            color: #6c757d;
        }
        
        .info-item strong {
            color: var(--maroon-primary);
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-tachometer-alt me-3"></i>Admin Dashboard</h1>
                        <div class="text-end">
                            <div class="text-white-50 small">Today</div>
                            <div class="fw-bold"><?php echo date('F j, Y'); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-headphones"></i>
                            <h3><?php echo $stats['listening']; ?></h3>
                            <p>Listening Questions</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-spell-check"></i>
                            <h3><?php echo $stats['structure']; ?></h3>
                            <p>Structure Questions</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-book-open"></i>
                            <h3><?php echo $stats['reading']; ?></h3>
                            <p>Reading Questions</p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3 mb-3">
                        <div class="stats-card">
                            <i class="fas fa-users"></i>
                            <h3><?php echo $stats['users']; ?></h3>
                            <p>Students</p>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Recent Test Results -->
                    <div class="col-lg-8">
                        <div class="content-card">
                            <h4>
                                <i class="fas fa-chart-line me-2"></i>Recent Test Results
                            </h4>
                            
                            <?php if ($recent_tests->num_rows > 0): ?>
                                <div class="table-container">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th><i class="fas fa-user me-2"></i>Student</th>
                                                    <th><i class="fas fa-trophy me-2"></i>Total Score</th>
                                                    <th><i class="fas fa-headphones me-1"></i>L</th>
                                                    <th><i class="fas fa-spell-check me-1"></i>S</th>
                                                    <th><i class="fas fa-book-open me-1"></i>R</th>
                                                    <th><i class="fas fa-calendar me-2"></i>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($test = $recent_tests->fetch_assoc()): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary)) !important;">
                                                                    <span class="text-white fw-bold"><?php echo strtoupper(substr($test['full_name'], 0, 2)); ?></span>
                                                                </div>
                                                                <div>
                                                                    <div class="fw-bold"><?php echo htmlspecialchars($test['full_name']); ?></div>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($test['username']); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge fs-6" style="background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary)); color: white; padding: 0.5rem 1rem; border-radius: 20px;"><?php echo $test['total_score']; ?></span>
                                                        </td>
                                                        <td><span class="fw-bold text-primary"><?php echo $test['listening_score']; ?></span></td>
                                                        <td><span class="fw-bold text-success"><?php echo $test['structure_score']; ?></span></td>
                                                        <td><span class="fw-bold text-warning"><?php echo $test['reading_score']; ?></span></td>
                                                        <td>
                                                            <div class="small">
                                                                <div><?php echo date('M j, Y', strtotime($test['completed_at'])); ?></div>
                                                                <div class="text-muted"><?php echo date('g:i A', strtotime($test['completed_at'])); ?></div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-chart-line fa-4x mb-3" style="color: var(--maroon-primary); opacity: 0.3;"></i>
                                    <h5 class="text-muted">No test results yet</h5>
                                    <p class="text-muted">Test results will appear here once students start taking exams.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="col-lg-4">
                        <div class="content-card">
                            <h4>
                                <i class="fas fa-bolt me-2"></i>Quick Actions
                            </h4>
                            
                            <div class="quick-actions d-grid gap-2">
                                <a href="manage_listening.php" class="btn btn-primary">
                                    <i class="fas fa-headphones me-2"></i>Manage Listening
                                </a>
                                <a href="manage_structure.php" class="btn btn-success">
                                    <i class="fas fa-spell-check me-2"></i>Manage Structure
                                </a>
                                <a href="manage_reading.php" class="btn btn-warning">
                                    <i class="fas fa-book-open me-2"></i>Manage Reading
                                </a>
                                <a href="test_results.php" class="btn btn-info">
                                    <i class="fas fa-chart-line me-2"></i>View All Results
                                </a>
                                <a href="users.php" class="btn btn-secondary">
                                    <i class="fas fa-users me-2"></i>Manage Users
                                </a>
                            </div>
                        </div>
                        
                        <div class="system-info">
                            <h5>
                                <i class="fas fa-server me-2"></i>System Information
                            </h5>
                            
                            <div class="info-item">
                                <span><i class="fas fa-clipboard-list me-2"></i>Total Tests</span>
                                <strong><?php echo $stats['tests']; ?></strong>
                            </div>
                            <div class="info-item">
                                <span><i class="fas fa-database me-2"></i>Database</span>
                                <strong>MySQL</strong>
                            </div>
                            <div class="info-item">
                                <span><i class="fas fa-code me-2"></i>PHP Version</span>
                                <strong><?php echo PHP_VERSION; ?></strong>
                            </div>
                            <div class="info-item">
                                <span><i class="fas fa-clock me-2"></i>Server Time</span>
                                <strong><?php echo date('H:i:s'); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>