<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Get website settings
$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle delete result
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    // Delete related answers first (using prepared statement)
    $stmt = $conn->prepare("DELETE FROM jawaban_user WHERE test_session = (SELECT test_session FROM test_results WHERE id = ?)");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Delete result
    $stmt2 = $conn->prepare("DELETE FROM test_results WHERE id = ?");
    $stmt2->bind_param("i", $id);
    if ($stmt2->execute()) {
        $success = "Test result deleted successfully!";
    } else {
        $error = "Failed to delete test result: " . $conn->error;
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_score = isset($_GET['filter_score']) ? $_GET['filter_score'] : '';
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(u.full_name LIKE ? OR u.username LIKE ? OR tr.test_session LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $param_types .= 'sss';
}

if (!empty($filter_score)) {
    switch ($filter_score) {
        case 'excellent':
            $where_conditions[] = "tr.total_score >= 600";
            break;
        case 'good':
            $where_conditions[] = "tr.total_score >= 550 AND tr.total_score < 600";
            break;
        case 'fair':
            $where_conditions[] = "tr.total_score >= 500 AND tr.total_score < 550";
            break;
        case 'limited':
            $where_conditions[] = "tr.total_score >= 450 AND tr.total_score < 500";
            break;
        case 'weak':
            $where_conditions[] = "tr.total_score < 450";
            break;
    }
}

if (!empty($filter_date)) {
    $where_conditions[] = "DATE(tr.completed_at) = ?";
    $params[] = $filter_date;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM test_results tr JOIN users u ON tr.id_user = u.id_user $where_clause";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_results = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_results = $conn->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_results / $per_page);

// Get results
$results_query = "
    SELECT tr.*, u.full_name, u.username, tp.name as package_name
    FROM test_results tr 
    JOIN users u ON tr.id_user = u.id_user 
    LEFT JOIN test_sessions ts ON tr.test_session COLLATE utf8mb4_unicode_ci = ts.test_session COLLATE utf8mb4_unicode_ci AND tr.id_user = ts.user_id
    LEFT JOIN test_packages tp ON ts.package_id = tp.id
    $where_clause
    ORDER BY tr.completed_at DESC 
    LIMIT $per_page OFFSET $offset
";

try {
    if (!empty($params)) {
        $results_stmt = $conn->prepare($results_query);
        $results_stmt->bind_param($param_types, ...$params);
        $results_stmt->execute();
        $results = $results_stmt->get_result();
    } else {
        $results = $conn->query($results_query);
    }
    if (!$results) {
        throw new Exception('Query failed');
    }
} catch (Exception $e) {
    // Fallback: query without package join
    $fallback_query = "
        SELECT tr.*, u.full_name, u.username
        FROM test_results tr 
        JOIN users u ON tr.id_user = u.id_user 
        $where_clause
        ORDER BY tr.completed_at DESC 
        LIMIT $per_page OFFSET $offset
    ";
    if (!empty($params)) {
        $results_stmt = $conn->prepare($fallback_query);
        $results_stmt->bind_param($param_types, ...$params);
        $results_stmt->execute();
        $results = $results_stmt->get_result();
    } else {
        $results = $conn->query($fallback_query);
    }
}

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_tests,
        AVG(total_score) as avg_score,
        MAX(total_score) as max_score,
        MIN(total_score) as min_score,
        COUNT(DISTINCT id_user) as unique_users
    FROM test_results
")->fetch_assoc();

// Get score distribution
$score_distribution = $conn->query("
    SELECT 
        SUM(CASE WHEN total_score >= 600 THEN 1 ELSE 0 END) as excellent,
        SUM(CASE WHEN total_score >= 550 AND total_score < 600 THEN 1 ELSE 0 END) as good,
        SUM(CASE WHEN total_score >= 500 AND total_score < 550 THEN 1 ELSE 0 END) as fair,
        SUM(CASE WHEN total_score >= 450 AND total_score < 500 THEN 1 ELSE 0 END) as limited,
        SUM(CASE WHEN total_score < 450 THEN 1 ELSE 0 END) as weak
    FROM test_results
")->fetch_assoc();

function getScoreLevel($score)
{
    if ($score >= 600)
        return ['Excellent', 'success'];
    if ($score >= 550)
        return ['Good', 'primary'];
    if ($score >= 500)
        return ['Fair', 'warning'];
    if ($score >= 450)
        return ['Limited', 'info'];
    return ['Weak', 'danger'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Results - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }

        .main-content {
            margin-left: 16.66667%;
            padding: 2rem;
            min-height: 100vh;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 5rem;
            }
        }

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .stat-card .stat-label {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Distribution Bars */
        .dist-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.6rem 0;
        }
        .dist-item .dist-label {
            min-width: 90px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #475569;
        }
        .dist-item .dist-range {
            font-size: 0.72rem;
            color: #94a3b8;
            min-width: 60px;
        }
        .dist-item .dist-bar-wrap {
            flex: 1;
            background: #f1f5f9;
            border-radius: 999px;
            height: 8px;
            overflow: hidden;
        }
        .dist-item .dist-bar {
            height: 100%;
            border-radius: 999px;
            transition: width 0.5s ease;
        }
        .dist-item .dist-count {
            font-size: 0.85rem;
            font-weight: 700;
            color: #0f172a;
            min-width: 28px;
            text-align: right;
        }

        /* Table */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-custom th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .table-custom td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.85rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        /* Score badge */
        .score-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            min-width: 52px;
        }
        .score-pill.advanced { background: #dcfce7; color: #16a34a; }
        .score-pill.excellent { background: #dcfce7; color: #16a34a; }
        .score-pill.good { background: #dbeafe; color: #2563eb; }
        .score-pill.fair { background: #fef3c7; color: #d97706; }
        .score-pill.limited { background: #e0f2fe; color: #0284c7; }
        .score-pill.weak { background: #fee2e2; color: #dc2626; }
        .score-pill.elementary { background: #fee2e2; color: #dc2626; }

        .level-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .section-scores {
            font-size: 0.78rem;
            line-height: 1.6;
        }
        .section-scores .label {
            font-weight: 700;
            color: #64748b;
            min-width: 14px;
            display: inline-block;
        }

        /* Action buttons */
        .btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
            color: #64748b;
            background: #f1f5f9;
            border: none;
            font-size: 0.8rem;
        }
        .btn-icon:hover {
            color: white;
            background: #2563eb;
        }
        .btn-icon.delete:hover {
            background: #ef4444;
        }

        /* Pagination */
        .pagination .page-link {
            border: 1px solid #e2e8f0;
            color: #475569;
            font-weight: 500;
            font-size: 0.85rem;
            border-radius: 8px !important;
            margin: 0 2px;
            padding: 0.4rem 0.75rem;
        }
        .pagination .page-item.active .page-link {
            background: #0f172a;
            border-color: #0f172a;
            color: white;
        }
        .pagination .page-link:hover {
            background: #f1f5f9;
        }

        /* Filter form */
        .filter-form .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">Test Results</h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">View and analyze student performance data</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge rounded-pill" style="background: #f1f5f9; color: #475569; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-clipboard-list me-1"></i><?php echo $stats['total_tests']; ?> Tests
                        </span>
                        <span class="badge rounded-pill" style="background: #f1f5f9; color: #475569; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-users me-1"></i><?php echo $stats['unique_users']; ?> Users
                        </span>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #eff6ff; color: #2563eb;">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['total_tests']; ?></div>
                            <div class="stat-label">Total Tests</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #fef3c7; color: #d97706;">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="stat-value"><?php echo round($stats['avg_score']); ?></div>
                            <div class="stat-label">Average Score</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #dcfce7; color: #16a34a;">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['max_score']; ?></div>
                            <div class="stat-label">Highest Score</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #fce7f3; color: #db2777;">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['unique_users']; ?></div>
                            <div class="stat-label">Unique Users</div>
                        </div>
                    </div>
                </div>

                <!-- Score Distribution -->
                <?php
                    $total_for_dist = max(1, (int)($score_distribution['excellent'] + $score_distribution['good'] + $score_distribution['fair'] + $score_distribution['limited'] + $score_distribution['weak']));
                ?>
                <div class="content-card">
                    <div class="section-title">
                        <i class="fas fa-chart-pie text-primary"></i>
                        Score Distribution
                    </div>
                    <div class="dist-item">
                        <span class="dist-label" style="color: #16a34a;">Advanced</span>
                        <span class="dist-range">600-677</span>
                        <div class="dist-bar-wrap"><div class="dist-bar" style="width: <?php echo round(($score_distribution['excellent'] / $total_for_dist) * 100); ?>%; background: #22c55e;"></div></div>
                        <span class="dist-count"><?php echo $score_distribution['excellent'] ?? 0; ?></span>
                    </div>
                    <div class="dist-item">
                        <span class="dist-label" style="color: #2563eb;">Good</span>
                        <span class="dist-range">550-599</span>
                        <div class="dist-bar-wrap"><div class="dist-bar" style="width: <?php echo round(($score_distribution['good'] / $total_for_dist) * 100); ?>%; background: #3b82f6;"></div></div>
                        <span class="dist-count"><?php echo $score_distribution['good'] ?? 0; ?></span>
                    </div>
                    <div class="dist-item">
                        <span class="dist-label" style="color: #d97706;">Fair</span>
                        <span class="dist-range">500-549</span>
                        <div class="dist-bar-wrap"><div class="dist-bar" style="width: <?php echo round(($score_distribution['fair'] / $total_for_dist) * 100); ?>%; background: #f59e0b;"></div></div>
                        <span class="dist-count"><?php echo $score_distribution['fair'] ?? 0; ?></span>
                    </div>
                    <div class="dist-item">
                        <span class="dist-label" style="color: #0284c7;">Limited</span>
                        <span class="dist-range">450-499</span>
                        <div class="dist-bar-wrap"><div class="dist-bar" style="width: <?php echo round(($score_distribution['limited'] / $total_for_dist) * 100); ?>%; background: #0ea5e9;"></div></div>
                        <span class="dist-count"><?php echo $score_distribution['limited'] ?? 0; ?></span>
                    </div>
                    <div class="dist-item">
                        <span class="dist-label" style="color: #dc2626;">Weak</span>
                        <span class="dist-range">310-449</span>
                        <div class="dist-bar-wrap"><div class="dist-bar" style="width: <?php echo round(($score_distribution['weak'] / $total_for_dist) * 100); ?>%; background: #ef4444;"></div></div>
                        <span class="dist-count"><?php echo $score_distribution['weak'] ?? 0; ?></span>
                    </div>
                </div>

                <!-- Filter and Search -->
                <div class="content-card">
                    <div class="section-title">
                        <i class="fas fa-filter text-info"></i>
                        Filter & Search
                    </div>
                    <form method="GET" class="row g-3 filter-form">
                        <div class="col-md-3">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control"
                                value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Name, username, or session...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Score Level</label>
                            <select name="filter_score" class="form-select">
                                <option value="">All Levels</option>
                                <option value="excellent" <?php echo $filter_score == 'excellent' ? 'selected' : ''; ?>>Advanced (600–677)</option>
                                <option value="good" <?php echo $filter_score == 'good' ? 'selected' : ''; ?>>Good (550–599)</option>
                                <option value="fair" <?php echo $filter_score == 'fair' ? 'selected' : ''; ?>>Fair (500–549)</option>
                                <option value="limited" <?php echo $filter_score == 'limited' ? 'selected' : ''; ?>>Limited (450–499)</option>
                                <option value="weak" <?php echo $filter_score == 'weak' ? 'selected' : ''; ?>>Elementary (310–449)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="filter_date" class="form-control"
                                value="<?php echo htmlspecialchars($filter_date); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-3">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="test_results.php" class="btn btn-outline-secondary rounded-pill px-3">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Results Table -->
                <div class="content-card p-0 overflow-hidden">
                    <div class="px-4 py-3 d-flex justify-content-between align-items-center border-bottom">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-list me-2 text-muted"></i>Test Results
                        </h6>
                        <span class="text-muted small">
                            Showing <?php echo $results->num_rows; ?> of <?php echo $total_results; ?> results
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Package</th>
                                    <th>Total Score</th>
                                    <th>Level</th>
                                    <th>Section Scores</th>
                                    <th>Correct Answers</th>
                                    <th>Date</th>
                                    <th>Session</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($result = $results->fetch_assoc()):
                                    $level = getScoreLevel($result['total_score']);
                                    $levelClass = strtolower($level[0]);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?php echo htmlspecialchars($result['full_name']); ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">@<?php echo htmlspecialchars($result['username']); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary" style="font-size:0.7rem;"><?php echo htmlspecialchars($result['package_name'] ?? $result['test_type'] ?? 'N/A'); ?></span>
                                        </td>
                                        <td>
                                            <span class="score-pill <?php echo $levelClass; ?>">
                                                <?php echo $result['total_score']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="level-badge bg-<?php echo $level[1]; ?> bg-opacity-10 text-<?php echo $level[1]; ?>">
                                                <?php echo $level[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="section-scores">
                                                <span class="label">L</span> <?php echo $result['listening_score']; ?><br>
                                                <span class="label">S</span> <?php echo $result['structure_score']; ?><br>
                                                <span class="label">R</span> <?php echo $result['reading_score']; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="section-scores">
                                                <span class="label">L</span> <?php echo $result['listening_correct']; ?>/50<br>
                                                <span class="label">S</span> <?php echo $result['structure_correct']; ?>/40<br>
                                                <span class="label">R</span> <?php echo $result['reading_correct']; ?>/50
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium" style="font-size: 0.82rem;"><?php echo date('M j, Y', strtotime($result['completed_at'])); ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?php echo date('g:i A', strtotime($result['completed_at'])); ?></div>
                                        </td>
                                        <td>
                                            <code style="font-size: 0.75rem; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px; color: #475569;">
                                                <?php echo substr($result['test_session'], -8); ?>
                                            </code>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end">
                                                <a href="view_result.php?id=<?php echo $result['id']; ?>"
                                                    class="btn-icon" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="?delete=<?php echo $result['id']; ?>" class="btn-icon delete"
                                                    onclick="return confirm('Delete this test result?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                                <?php if ($results->num_rows === 0): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-2x mb-3 d-block" style="color: #cbd5e1;"></i>
                                                <p class="mb-0 fw-medium">No test results found</p>
                                                <p class="small mb-0">Try adjusting your search or filters</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="px-4 py-3 border-top d-flex justify-content-center">
                            <nav aria-label="Results pagination">
                                <ul class="pagination mb-0">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link"
                                                href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link"
                                                href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link"
                                                href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>