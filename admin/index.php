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
    <?php if (function_exists('getFaviconHTML'))
        echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body {
            background-color: var(--background);
        }

        .admin-sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            height: 100vh;
            position: fixed;
            overflow-y: auto;
            z-index: 100;
        }

        .main-content {
            margin-left: 16.66667%;
            /* Offset for col-md-2 */
            padding: 2rem;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }

        .stats-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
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
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0;
            color: var(--text-main);
            line-height: 1.2;
        }

        .stats-info p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .bg-blue-light {
            background: #eff6ff;
            color: #2563eb;
        }

        .bg-green-light {
            background: #ecfdf5;
            color: #10b981;
        }

        .bg-orange-light {
            background: #fff7ed;
            color: #f59e0b;
        }

        .bg-purple-light {
            background: #f3e8ff;
            color: #9333ea;
        }

        .content-card {
            background: var(--surface);
            border-radius: 20px;
            border: 1px solid var(--border);
            padding: 2rem;
            height: 100%;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }

        .table-custom thead th {
            background: #f8fafc;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.8rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            border: none;
            padding: 1rem 1.5rem;
        }

        .table-custom tbody td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            color: var(--text-main);
            font-size: 0.95rem;
        }

        .table-custom tbody tr:hover {
            background-color: #f8fafc;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        .btn-action {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.2s;
            border: 1px solid transparent;
            text-decoration: none;
            color: white;
            margin-bottom: 0.75rem;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            opacity: 0.95;
            color: white;
        }

        .btn-blue {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }

        .btn-green {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .btn-orange {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .btn-indigo {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
        }

        .btn-slate {
            background: var(--secondary);
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 offset-md-2 main-content">

                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h1 class="fw-bold text-dark mb-1">Admin Dashboard</h1>
                        <p class="text-muted mb-0">Overview of system performance and statistics</p>
                    </div>
                    <div class="d-flex align-items-center bg-white px-3 py-2 rounded-pill shadow-sm border">
                        <i class="far fa-calendar-alt me-2 text-primary"></i>
                        <span class="fw-medium text-dark"><?php echo date('F j, Y'); ?></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-5">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card">
                            <div class="stats-icon bg-blue-light">
                                <i class="fas fa-headphones"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['listening']); ?></h3>
                                <p>Listening Questions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card">
                            <div class="stats-icon bg-orange-light">
                                <i class="fas fa-pencil-alt"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['structure']); ?></h3>
                                <p>Structure Questions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card">
                            <div class="stats-icon bg-green-light">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['reading']); ?></h3>
                                <p>Reading Questions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stats-card">
                            <div class="stats-icon bg-purple-light">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo number_format($stats['users']); ?></h3>
                                <p>Active Students</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Test Results -->
                    <div class="col-lg-8 mb-4">
                        <div class="content-card p-0 overflow-hidden">
                            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold mb-0">Recent Test Results</h5>
                                <a href="test_results.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">View
                                    All</a>
                            </div>

                            <?php if ($recent_tests->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-custom mb-0">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Total Score</th>
                                                <th>L / S / R</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($test = $recent_tests->fetch_assoc()): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-3"
                                                                style="width: 40px; height: 40px; border: 1px solid var(--border);">
                                                                <span
                                                                    class="text-primary fw-bold"><?php echo strtoupper(substr($test['full_name'], 0, 2)); ?></span>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold text-dark">
                                                                    <?php echo htmlspecialchars($test['full_name']); ?>
                                                                </div>
                                                                <small
                                                                    class="text-muted"><?php echo htmlspecialchars($test['username']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-primary rounded-pill px-3 py-2 fw-bold"
                                                            style="font-size: 0.9rem;">
                                                            <?php echo $test['total_score']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span
                                                            class="fw-bold text-primary"><?php echo $test['listening_score']; ?></span>
                                                        /
                                                        <span
                                                            class="fw-bold text-warning"><?php echo $test['structure_score']; ?></span>
                                                        /
                                                        <span
                                                            class="fw-bold text-success"><?php echo $test['reading_score']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex flex-column">
                                                            <span
                                                                class="fw-medium text-dark"><?php echo date('M j, Y', strtotime($test['completed_at'])); ?></span>
                                                            <small
                                                                class="text-muted"><?php echo date('H:i', strtotime($test['completed_at'])); ?></small>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <div class="mb-3 text-muted opacity-25">
                                        <i class="fas fa-clipboard-list fa-4x"></i>
                                    </div>
                                    <h6 class="text-muted">No test results recorded yet.</h6>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-lg-4 mb-4">
                        <div class="content-card">
                            <h5 class="fw-bold mb-4">Quick Actions</h5>

                            <div class="d-grid gap-2">
                                <a href="manage_listening.php" class="btn-action btn-blue">
                                    <i class="fas fa-headphones me-3"></i>Manage Listening
                                </a>
                                <a href="manage_structure.php" class="btn-action btn-orange">
                                    <i class="fas fa-pencil-alt me-3"></i>Manage Structure
                                </a>
                                <a href="manage_reading.php" class="btn-action btn-green">
                                    <i class="fas fa-book-open me-3"></i>Manage Reading
                                </a>
                                <a href="users.php" class="btn-action btn-indigo">
                                    <i class="fas fa-users-cog me-3"></i>Manage Users
                                </a>
                            </div>

                            <div class="mt-4 pt-4 border-top">
                                <h6 class="text-uppercase text-muted fw-bold mb-3"
                                    style="font-size: 0.75rem; letter-spacing: 1px;">System Health</h6>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small">Total Tests Taken</span>
                                    <span class="fw-bold text-dark"><?php echo number_format($stats['tests']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted small">Server Time</span>
                                    <span class="fw-bold text-dark"><?php echo date('H:i'); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted small">PHP Version</span>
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