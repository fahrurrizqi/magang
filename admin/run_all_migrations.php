<?php
/**
 * Unified Migration Runner
 * 
 * Runs all required migrations for AI Generator Pro and Bulk Manager features.
 * Access this page once after deployment to set up all database tables.
 * 
 * Tables created:
 * - ai_question_drafts (AI Generator Pro drafts)
 * - reference_questions (PDF reference questions)
 * - question_trash (Bulk Manager soft delete)
 * - bulk_operation_logs (Bulk Manager activity log)
 * - bulk_backups (Bulk Manager backups)
 * - file_cleanup_log (Bulk Manager file cleanup)
 */

session_start();
require_once '../includes/config.php';

// Authentication check
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    die('Unauthorized access. Please <a href="login.php">login</a> as admin.');
}

// Check if user is admin
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    die('Access denied. Admin privileges required.');
}

$migrations = [
    [
        'name' => 'AI Question Drafts',
        'file' => __DIR__ . '/../migrations/create_ai_question_drafts.sql',
        'description' => 'Stores AI-generated questions before import with plagiarism scores'
    ],
    [
        'name' => 'Reference Questions',
        'file' => __DIR__ . '/../migrations/create_reference_questions.sql',
        'description' => 'Stores authentic ETS questions from PDF for AI reference'
    ],
    [
        'name' => 'Bulk Manager Tables',
        'file' => __DIR__ . '/../migrations/create_bulk_manager_tables.sql',
        'description' => 'Trash, activity logs, backups, and file cleanup tracking'
    ]
];

$results = [];
$totalSuccess = 0;
$totalFailed = 0;
$totalTables = 0;

foreach ($migrations as $migration) {
    $migrationResult = [
        'name' => $migration['name'],
        'description' => $migration['description'],
        'success' => 0,
        'failed' => 0,
        'tables' => [],
        'errors' => []
    ];
    
    if (!file_exists($migration['file'])) {
        $migrationResult['errors'][] = 'Migration file not found: ' . $migration['file'];
        $migrationResult['failed']++;
    } else {
        $sql = file_get_contents($migration['file']);
        
        // Remove comment lines and split by semicolon
        $lines = explode("\n", $sql);
        $cleanLines = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (strpos($trimmed, '--') !== 0 && !empty($trimmed)) {
                $cleanLines[] = $line;
            }
        }
        $cleanSql = implode("\n", $cleanLines);
        $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
        
        foreach ($statements as $statement) {
            if (empty($statement)) continue;
            
            // Skip transaction control statements
            if (preg_match('/^(SET|START|COMMIT)/i', $statement)) {
                continue;
            }
            
            try {
                if ($conn->query($statement)) {
                    $migrationResult['success']++;
                    $totalSuccess++;
                    
                    // Extract table name
                    if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
                        $migrationResult['tables'][] = $matches[1];
                        $totalTables++;
                    }
                } else {
                    // Check if table already exists
                    if (strpos($conn->error, 'already exists') !== false) {
                        $migrationResult['success']++;
                        $totalSuccess++;
                        if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
                            $migrationResult['tables'][] = $matches[1] . ' (already exists)';
                        }
                    } else {
                        $migrationResult['failed']++;
                        $totalFailed++;
                        $migrationResult['errors'][] = $conn->error;
                    }
                }
            } catch (Exception $e) {
                $migrationResult['failed']++;
                $totalFailed++;
                $migrationResult['errors'][] = $e->getMessage();
            }
        }
    }
    
    $results[] = $migrationResult;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unified Migration Runner - TOEFL ITP Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; padding: 20px; }
        .migration-card { margin-bottom: 20px; }
        .success { border-left: 4px solid #28a745; }
        .warning { border-left: 4px solid #ffc107; }
        .danger { border-left: 4px solid #dc3545; }
        .table-list { font-family: monospace; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">🗄️ Unified Migration Runner</h1>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center <?= $totalFailed > 0 ? 'bg-warning' : 'bg-success text-white' ?>">
                    <div class="card-body">
                        <h2><?= $totalSuccess ?></h2>
                        <small>Statements Executed</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center <?= $totalFailed > 0 ? 'bg-danger text-white' : 'bg-light' ?>">
                    <div class="card-body">
                        <h2><?= $totalFailed ?></h2>
                        <small>Failed</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center bg-info text-white">
                    <div class="card-body">
                        <h2><?= $totalTables ?></h2>
                        <small>Tables Created</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center bg-secondary text-white">
                    <div class="card-body">
                        <h2><?= count($migrations) ?></h2>
                        <small>Migrations Run</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Migration Results -->
        <?php foreach ($results as $result): ?>
        <div class="card migration-card <?= $result['failed'] > 0 ? 'danger' : 'success' ?>">
            <div class="card-header">
                <h5 class="mb-0">
                    <?= $result['failed'] > 0 ? '❌' : '✅' ?> <?= htmlspecialchars($result['name']) ?>
                </h5>
                <small class="text-muted"><?= htmlspecialchars($result['description']) ?></small>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Success:</strong> <span class="text-success"><?= $result['success'] ?></span></p>
                        <p><strong>Failed:</strong> <span class="text-danger"><?= $result['failed'] ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <?php if (!empty($result['tables'])): ?>
                        <p><strong>Tables:</strong></p>
                        <ul class="table-list list-unstyled">
                            <?php foreach ($result['tables'] as $table): ?>
                            <li>📋 <?= htmlspecialchars($table) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($result['errors'])): ?>
                <div class="alert alert-danger mt-2">
                    <strong>Errors:</strong>
                    <ul class="mb-0">
                        <?php foreach ($result['errors'] as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <!-- Final Status -->
        <div class="alert <?= $totalFailed > 0 ? 'alert-warning' : 'alert-success' ?>">
            <h4><?= $totalFailed > 0 ? '⚠️ Migration Completed with Errors' : '✅ All Migrations Successful!' ?></h4>
            <?php if ($totalFailed === 0): ?>
            <p class="mb-0">All required database tables have been created. You can now use:</p>
            <ul>
                <li><a href="ai_generator_itp.php">AI Generator Pro</a></li>
                <li><a href="reference_questions.php">Reference Questions Manager</a></li>
                <li><a href="bulk_manager.php">Bulk Question & File Manager</a></li>
            </ul>
            <?php else: ?>
            <p class="mb-0">Some migrations failed. Please check the errors above and try again.</p>
            <?php endif; ?>
        </div>
        
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
            <a href="ai_generator_itp.php" class="btn btn-primary">AI Generator Pro →</a>
            <a href="bulk_manager.php" class="btn btn-success">Bulk Manager →</a>
        </div>
    </div>
</body>
</html>
