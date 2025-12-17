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
    $id = (int)$_GET['delete'];
    
    // Delete related answers first
    $conn->query("DELETE FROM jawaban_user WHERE test_session = (SELECT test_session FROM test_results WHERE id = $id)");
    
    // Delete result
    if ($conn->query("DELETE FROM test_results WHERE id = $id")) {
        $success = "Test result deleted successfully!";
    } else {
        $error = "Failed to delete test result: " . $conn->error;
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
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
$count_query = "SELECT COUNT(*) as total FROM test_results tr JOIN users u ON tr.id_user = u.id $where_clause";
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
    SELECT tr.*, u.full_name, u.username 
    FROM test_results tr 
    JOIN users u ON tr.id_user = u.id 
    $where_clause
    ORDER BY tr.completed_at DESC 
    LIMIT $per_page OFFSET $offset
";

if (!empty($params)) {
    $results_stmt = $conn->prepare($results_query);
    $results_stmt->bind_param($param_types, ...$params);
    $results_stmt->execute();
    $results = $results_stmt->get_result();
} else {
    $results = $conn->query($results_query);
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

function getScoreLevel($score) {
    if ($score >= 600) return ['Excellent', 'success'];
    if ($score >= 550) return ['Good', 'primary'];
    if ($score >= 500) return ['Fair', 'warning'];
    if ($score >= 450) return ['Limited', 'info'];
    return ['Weak', 'danger'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Test Results</title>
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
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            min-height: 100vh;
            border-right: 3px solid var(--maroon-dark);
            box-shadow: 4px 0 15px rgba(128, 0, 32, 0.2);
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin: 0.25rem 0.75rem;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            font-weight: 500;
        }
        
        .admin-sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.3);
        }
        
        .admin-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .admin-content {
            background: var(--white);
            min-height: 100vh;
            padding: 2rem;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            border-radius: 13px 13px 0 0;
            border-bottom: 3px solid var(--maroon-dark);
        }
        
        .admin-header h1 {
            margin: 0;
            font-weight: bold;
            font-size: 2rem;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            border: 2px solid var(--maroon-dark);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }
        
        .stats-card h3 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .content-card {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }
        
        .content-card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .content-card h4 {
            color: var(--maroon-primary);
            font-weight: bold;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-gray);
        }
        
        .table-container {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .table thead th {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border: none;
            padding: 1.25rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table tbody td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-gray);
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: rgba(128, 0, 32, 0.05);
        }
        
        .score-badge {
            font-size: 1.1rem;
            padding: 0.75rem 1.25rem;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .badge-maroon {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
        
        .distribution-card {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
        }
        
        .distribution-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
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
                        <h1><i class="fas fa-chart-line me-3"></i>Test Results</h1>
                        <div class="text-end">
                            <div class="text-white-50 small">Analytics</div>
                            <div class="fw-bold"><?php echo $stats['total_tests']; ?> Tests | <?php echo $stats['unique_users']; ?> Users</div>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h5><i class="fas fa-clipboard-list me-2"></i>Total Tests</h5>
                            <h3><?php echo $stats['total_tests']; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h5><i class="fas fa-chart-bar me-2"></i>Average Score</h5>
                            <h3><?php echo round($stats['avg_score']); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h5><i class="fas fa-trophy me-2"></i>Highest Score</h5>
                            <h3><?php echo $stats['max_score']; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h5><i class="fas fa-users me-2"></i>Unique Users</h5>
                            <h3><?php echo $stats['unique_users']; ?></h3>
                        </div>
                    </div>
                </div>
                
                <!-- Score Distribution -->
                <div class="content-card">
                    <h4><i class="fas fa-chart-pie me-2"></i>Score Distribution</h4>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="text-center">
                                <span class="badge bg-success score-badge"><?php echo $score_distribution['excellent']; ?></span>
                                <div class="mt-2">Excellent<br><small>(600-677)</small></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="text-center">
                                <span class="badge bg-primary score-badge"><?php echo $score_distribution['good']; ?></span>
                                <div class="mt-2">Good<br><small>(550-599)</small></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="text-center">
                                <span class="badge bg-warning score-badge"><?php echo $score_distribution['fair']; ?></span>
                                <div class="mt-2">Fair<br><small>(500-549)</small></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="text-center">
                                <span class="badge bg-info score-badge"><?php echo $score_distribution['limited']; ?></span>
                                <div class="mt-2">Limited<br><small>(450-499)</small></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="text-center">
                                <span class="badge bg-danger score-badge"><?php echo $score_distribution['weak']; ?></span>
                                <div class="mt-2">Weak<br><small>(310-449)</small></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter and Search -->
                <div class="content-card">
                    <h4><i class="fas fa-filter me-2"></i>Filter & Search Results</h4>
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Name, username, or session...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Score Level</label>
                            <select name="filter_score" class="form-select">
                                <option value="">All Levels</option>
                                <option value="excellent" <?php echo $filter_score == 'excellent' ? 'selected' : ''; ?>>Excellent (600+)</option>
                                <option value="good" <?php echo $filter_score == 'good' ? 'selected' : ''; ?>>Good (550-599)</option>
                                <option value="fair" <?php echo $filter_score == 'fair' ? 'selected' : ''; ?>>Fair (500-549)</option>
                                <option value="limited" <?php echo $filter_score == 'limited' ? 'selected' : ''; ?>>Limited (450-499)</option>
                                <option value="weak" <?php echo $filter_score == 'weak' ? 'selected' : ''; ?>>Weak (310-449)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="filter_date" class="form-control" value="<?php echo htmlspecialchars($filter_date); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
                                <a href="test_results.php" class="btn btn-secondary ms-2">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Results List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="fas fa-list me-2"></i>Test Results</h4>
                        <span class="text-muted">Showing <?php echo $results->num_rows; ?> of <?php echo $total_results; ?> results</span>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Total Score</th>
                                    <th>Level</th>
                                    <th>Section Scores</th>
                                    <th>Correct Answers</th>
                                    <th>Date</th>
                                    <th>Session</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($result = $results->fetch_assoc()): 
                                    $level = getScoreLevel($result['total_score']);
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($result['full_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($result['username']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $level[1]; ?> fs-6">
                                                <?php echo $result['total_score']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $level[1]; ?>">
                                                <?php echo $level[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <strong>L:</strong> <?php echo $result['listening_score']; ?><br>
                                                <strong>S:</strong> <?php echo $result['structure_score']; ?><br>
                                                <strong>R:</strong> <?php echo $result['reading_score']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <small>
                                                <strong>L:</strong> <?php echo $result['listening_correct']; ?>/48<br>
                                                <strong>S:</strong> <?php echo $result['structure_correct']; ?>/40<br>
                                                <strong>R:</strong> <?php echo $result['reading_correct']; ?>/50
                                            </small>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($result['completed_at'])); ?><br>
                                            <small class="text-muted"><?php echo date('g:i A', strtotime($result['completed_at'])); ?></small>
                                        </td>
                                        <td>
                                            <small class="font-monospace">
                                                <?php echo substr($result['test_session'], -8); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <a href="view_result.php?id=<?php echo $result['id']; ?>" 
                                               class="btn btn-sm btn-info me-1" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?delete=<?php echo $result['id']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this test result?')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Results pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&filter_score=<?php echo $filter_score; ?>&filter_date=<?php echo $filter_date; ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>