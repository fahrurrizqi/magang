<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/assessment_engine/autoload.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get Assessment Engine stats
$stats = [
    'total_sessions' => 0,
    'total_generated' => 0,
    'pending_validation' => 0,
    'validated' => 0,
    'approved' => 0,
    'rejected' => 0,
    'avg_quality_score' => 0
];

// Check if tables exist and get stats
$tables_exist = false;
$check_tables = $conn->query("SHOW TABLES LIKE 'generation_sessions'");
if ($check_tables && $check_tables->num_rows > 0) {
    $tables_exist = true;
    
    // Total sessions
    $result = $conn->query("SELECT COUNT(*) as total FROM generation_sessions");
    $stats['total_sessions'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Total generated questions
    $result = $conn->query("SELECT COUNT(*) as total FROM generated_questions");
    $stats['total_generated'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Pending validation
    $result = $conn->query("SELECT COUNT(*) as total FROM generated_questions WHERE validation_status = 'pending'");
    $stats['pending_validation'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Validated (passed validation)
    $result = $conn->query("SELECT COUNT(*) as total FROM generated_questions WHERE validation_status = 'validated'");
    $stats['validated'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Approved
    $result = $conn->query("SELECT COUNT(*) as total FROM generated_questions WHERE validation_status = 'approved'");
    $stats['approved'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Rejected
    $result = $conn->query("SELECT COUNT(*) as total FROM generated_questions WHERE validation_status = 'rejected'");
    $stats['rejected'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    // Average quality score
    $result = $conn->query("SELECT AVG(overall_quality_score) as avg FROM quality_metrics");
    $stats['avg_quality_score'] = $result ? round($result->fetch_assoc()['avg'] ?? 0, 1) : 0;
}

// Get recent sessions
$recent_sessions = [];
if ($tables_exist) {
    $result = $conn->query("
        SELECT gs.*, u.full_name 
        FROM generation_sessions gs 
        LEFT JOIN users u ON gs.created_by = u.id_user 
        ORDER BY gs.created_at DESC 
        LIMIT 10
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_sessions[] = $row;
        }
    }
}

// Get recent generated questions
$recent_questions = [];
if ($tables_exist) {
    $result = $conn->query("
        SELECT gq.*, gs.session_type 
        FROM generated_questions gq 
        LEFT JOIN generation_sessions gs ON gq.session_id = gs.id 
        ORDER BY gq.created_at DESC 
        LIMIT 5
    ");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $recent_questions[] = $row;
        }
    }
}

// Get templates count
$templates_count = 0;
if ($tables_exist) {
    $result = $conn->query("SELECT COUNT(*) as total FROM generation_templates WHERE is_active = 1");
    $templates_count = $result ? $result->fetch_assoc()['total'] : 0;
}

// Get grammar rules count
$grammar_count = 0;
if ($tables_exist) {
    $result = $conn->query("SELECT COUNT(*) as total FROM grammar_rules WHERE is_active = 1");
    $grammar_count = $result ? $result->fetch_assoc()['total'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessment Engine - <?php echo htmlspecialchars($website_title); ?></title>
    <?php if (function_exists('getFaviconHTML')) echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
            padding: 2rem;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .quick-action-btn {
            padding: 1rem;
            border: 2px dashed var(--border);
            border-radius: 12px;
            background: transparent;
            color: var(--text-secondary);
            transition: all 0.2s;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        .quick-action-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-light);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-validated { background: #cce5ff; color: #004085; }
        .status-rejected { background: #f8d7da; color: #721c24; }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-cogs me-2"></i>
                            Assessment Engine
                        </h2>
                        <p class="text-muted mb-0">Unified question generation and management</p>
                    </div>
                    <div>
                        <a href="assessment_generator.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>New Generation
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1">Total Generated</p>
                                    <h3 class="mb-0"><?php echo number_format($stats['total_generated']); ?></h3>
                                </div>
                                <div class="stat-icon bg-primary-subtle text-primary">
                                    <i class="fas fa-question-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1">Pending Validation</p>
                                    <h3 class="mb-0"><?php echo number_format($stats['pending_validation']); ?></h3>
                                </div>
                                <div class="stat-icon bg-warning-subtle text-warning">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1">Approved</p>
                                    <h3 class="mb-0"><?php echo number_format($stats['approved']); ?></h3>
                                </div>
                                <div class="stat-icon bg-success-subtle text-success">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1">Avg Quality</p>
                                    <h3 class="mb-0"><?php echo $stats['avg_quality_score']; ?><small class="text-muted">/100</small></h3>
                                </div>
                                <div class="stat-icon bg-info-subtle text-info">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <h5 class="mb-3"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_generator.php?method=template" class="quick-action-btn">
                            <i class="fas fa-file-alt fa-lg"></i>
                            <span>Template Gen</span>
                        </a>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_generator.php?method=passage" class="quick-action-btn">
                            <i class="fas fa-book-open fa-lg"></i>
                            <span>Passage Gen</span>
                        </a>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_generator.php?method=grammar" class="quick-action-btn">
                            <i class="fas fa-spell-check fa-lg"></i>
                            <span>Grammar Gen</span>
                        </a>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_generator.php?method=mmp" class="quick-action-btn">
                            <i class="fas fa-copy fa-lg"></i>
                            <span>MMP</span>
                        </a>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_validation.php" class="quick-action-btn">
                            <i class="fas fa-tasks fa-lg"></i>
                            <span>Validation</span>
                        </a>
                    </div>
                    <div class="col-md-2">
                        <a href="assessment_quality.php" class="quick-action-btn">
                            <i class="fas fa-chart-bar fa-lg"></i>
                            <span>Quality</span>
                        </a>
                    </div>
                </div>

                <!-- Recent Sessions & Questions -->
                <div class="row g-4">
                    <!-- Recent Sessions -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 py-3">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Sessions</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_sessions)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p class="mb-0">No sessions yet</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_sessions as $session): ?>
                                            <div class="list-group-item border-0 py-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo ucfirst($session['session_type']); ?> Generation</h6>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, Y H:i', strtotime($session['created_at'])); ?>
                                                            • <?php echo $session['total_generated']; ?> questions
                                                        </small>
                                                    </div>
                                                    <span class="status-badge status-<?php echo $session['status']; ?>">
                                                        <?php echo ucfirst($session['status']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0">
                                <a href="#" class="btn btn-sm btn-outline-primary">View All Sessions</a>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Questions -->
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 py-3">
                                <h5 class="mb-0"><i class="fas fa-question me-2"></i>Recent Questions</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_questions)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p class="mb-0">No questions yet</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_questions as $question): ?>
                                            <div class="list-group-item border-0 py-3">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 text-truncate" style="max-width: 300px;">
                                                            <?php echo htmlspecialchars(substr($question['question_stem'], 0, 60)); ?>...
                                                        </h6>
                                                        <small class="text-muted">
                                                            <?php echo ucfirst($question['section']); ?> • 
                                                            <?php echo ucfirst($question['generation_method']); ?>
                                                        </small>
                                                    </div>
                                                    <span class="status-badge status-<?php echo $question['validation_status']; ?>">
                                                        <?php echo ucfirst($question['validation_status']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0">
                                <a href="assessment_validation.php" class="btn btn-sm btn-outline-primary">View All Questions</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resources -->
                <div class="row g-4 mt-2">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-4">
                                <i class="fas fa-file-alt fa-2x text-primary mb-3"></i>
                                <h5><?php echo $templates_count; ?></h5>
                                <p class="text-muted mb-0">Active Templates</p>
                                <a href="assessment_templates.php" class="btn btn-sm btn-outline-primary mt-2">Manage</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-4">
                                <i class="fas fa-spell-check fa-2x text-success mb-3"></i>
                                <h5><?php echo $grammar_count; ?></h5>
                                <p class="text-muted mb-0">Grammar Rules</p>
                                <a href="assessment_grammar.php" class="btn btn-sm btn-outline-primary mt-2">Manage</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-4">
                                <i class="fas fa-database fa-2x text-info mb-3"></i>
                                <h5><?php echo $stats['total_sessions']; ?></h5>
                                <p class="text-muted mb-0">Total Sessions</p>
                                <a href="#" class="btn btn-sm btn-outline-primary mt-2">View History</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert for missing tables -->
                <?php if (!$tables_exist): ?>
                <div class="alert alert-warning mt-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Database tables not found!</strong> Please run the migration to create the Assessment Engine tables.
                    <a href="run_migration.php" class="btn btn-sm btn-warning ms-2">Run Migration</a>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
