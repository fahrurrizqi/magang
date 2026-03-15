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
    JOIN users u ON tr.id_user = u.id_user 
    ORDER BY tr.completed_at DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo htmlspecialchars($website_title); ?></title>
    <?php if (function_exists('getFaviconHTML')) echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body {
            background-color: #f1f5f9; /* Slate 100 */
            font-family: 'Inter', sans-serif;
        }

        /* Layout adjustment for fixed sidebar */
        .main-content {
            margin-left: 16.66667%; /* 2/12 columns */
            padding: 2rem;
            min-height: 100vh;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 5rem; /* Space for mobile toggle */
            }
        }

        /* Stats Cards */
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            border: 1px solid #e2e8f0;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        }

        .stats-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1.25rem;
        }

        .stats-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: #1e293b;
            line-height: 1.1;
        }
        .stats-info p {
            color: #64748b;
            margin: 0;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Colors for icons */
        .bg-blue-soft { background: #eff6ff; color: #3b82f6; }
        .bg-orange-soft { background: #fff7ed; color: #f59e0b; }
        .bg-green-soft { background: #ecfdf5; color: #10b981; }
        .bg-purple-soft { background: #f3e8ff; color: #a855f7; }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            overflow: hidden;
            height: 100%;
        }

        .card-header-clean {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-title {
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            font-size: 1.1rem;
        }

        /* Table Styles */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-custom th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.75rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-custom td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.9rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        /* Quick Actions */
        .btn-action {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
            color: white;
            margin-bottom: 0.75rem;
            position: relative;
            overflow: hidden;
        }
        .btn-action:hover {
            transform: translateY(-2px);
            opacity: 0.95;
            color: white;
        }
        .btn-blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .btn-orange { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .btn-green { background: linear-gradient(135deg, #10b981, #059669); }
        .btn-indigo { background: linear-gradient(135deg, #6366f1, #4f46e5); }

    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 offset-md-2 main-content">
                
                <!-- Dashboard Header -->
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Admin Dashboard</h1>
                        <p class="text-muted mb-0">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>!</p>
                    </div>
                    <div class="bg-white px-4 py-2 rounded-pill shadow-sm border d-none d-md-flex align-items-center">
                        <i class="far fa-calendar-alt text-primary me-2"></i>
                        <span class="fw-medium text-dark"><?php echo date('F j, Y'); ?></span>
                    </div>
                </div>

                <!-- Statistics Grid -->
                <div class="row g-4 mb-5">
                    <div class="col-xl-3 col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon bg-blue-soft">
                                <i class="fas fa-headphones"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['listening']); ?></h3>
                                <p>Listening Qs</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon bg-orange-soft">
                                <i class="fas fa-pencil-alt"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['structure']); ?></h3>
                                <p>Structure Qs</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon bg-green-soft">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['reading']); ?></h3>
                                <p>Reading Qs</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="stats-card">
                            <div class="stats-icon bg-purple-soft">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['users']); ?></h3>
                                <p>Active Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Recent Tests Column -->
                    <div class="col-lg-8">
                        <div class="content-card">
                            <div class="card-header-clean">
                                <h5 class="card-title">Recent Test Results</h5>
                                <a href="test_results.php" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-medium">View All</a>
                            </div>

                            <div class="table-responsive">
                                <?php if ($recent_tests->num_rows > 0): ?>
                                    <table class="table-custom">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Score</th>
                                                <th>Breakdown (L/S/R)</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($test = $recent_tests->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold"
                                                                style="width: 36px; height: 36px; background: #e0f2fe; color: #0284c7;">
                                                                <?php echo strtoupper(substr($test['full_name'], 0, 2)); ?>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold text-dark" style="font-size:0.95rem;">
                                                                    <?php echo htmlspecialchars($test['full_name']); ?>
                                                                </div>
                                                                <small class="text-muted" style="font-size:0.75rem;">
                                                                    <?php echo htmlspecialchars($test['username']); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge rounded-pill bg-primary fw-bold px-3 py-2">
                                                            <?php echo $test['total_score']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-2 font-monospace" style="font-size:0.9rem;">
                                                            <span class="text-primary fw-bold"><?php echo $test['listening_score']; ?></span>
                                                            <span class="text-muted">/</span>
                                                            <span class="text-warning fw-bold"><?php echo $test['structure_score']; ?></span>
                                                            <span class="text-muted">/</span>
                                                            <span class="text-success fw-bold"><?php echo $test['reading_score']; ?></span>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span class="fw-medium text-dark" style="font-size:0.85rem;">
                                                                <?php echo date('M j, Y', strtotime($test['completed_at'])); ?>
                                                            </span>
                                                            <small class="text-muted" style="font-size:0.75rem;">
                                                                <?php echo date('H:i', strtotime($test['completed_at'])); ?>
                                                            </small>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <div class="mb-3 text-muted opacity-25">
                                            <i class="fas fa-clipboard-list fa-3x"></i>
                                        </div>
                                        <h6 class="text-muted">No test results found.</h6>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions Column -->
                    <div class="col-lg-4">
                        <div class="content-card p-4">
                            <h5 class="card-title mb-4">Quick Actions</h5>
                            <div class="d-grid gap-2">
                                <a href="manage_listening.php" class="btn-action btn-blue">
                                    <i class="fas fa-headphones me-3 fa-lg"></i>
                                    <span>Manage Listening</span>
                                </a>
                                <a href="manage_structure.php" class="btn-action btn-orange">
                                    <i class="fas fa-pencil-alt me-3 fa-lg"></i>
                                    <span>Manage Structure</span>
                                </a>
                                <a href="manage_reading.php" class="btn-action btn-green">
                                    <i class="fas fa-book-open me-3 fa-lg"></i>
                                    <span>Manage Reading</span>
                                </a>
                                <a href="users.php" class="btn-action btn-indigo">
                                    <i class="fas fa-users-cog me-3 fa-lg"></i>
                                    <span>Manage Users</span>
                                </a>
                            </div>

                            <div class="mt-4 pt-4 border-top">
                                <h6 class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.75rem; letter-spacing: 1px;">System Status</h6>
                                
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-secondary small">Total Tests</span>
                                    <span class="fw-bold text-dark"><?php echo number_format($stats['tests']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-secondary small">Active Sessions</span>
                                    <span class="fw-bold text-success">
                                        <i class="fas fa-circle fa-xs me-1"></i>Online
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-secondary small">PHP Version</span>
                                    <span class="badge bg-light text-dark border"><?php echo PHP_VERSION; ?></span>
                                </div>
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