<?php
/**
 * Run Bulk Manager Tables Migration
 * 
 * This script creates the necessary tables for the Bulk Question & File Manager feature.
 * Run this once after deploying the feature.
 */

require_once __DIR__ . '/../includes/config.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized access. Please log in as admin.');
}

$migrationFile = __DIR__ . '/../migrations/create_bulk_manager_tables.sql';

if (!file_exists($migrationFile)) {
    die('Migration file not found: ' . $migrationFile);
}

$migrationSql = file_get_contents($migrationFile);

// Split by semicolons and execute each statement
$statements = array_filter(array_map('trim', explode(';', $migrationSql)));

$results = [
    'success' => 0,
    'failed' => 0,
    'errors' => [],
    'tables_created' => []
];

foreach ($statements as $statement) {
    // Remove comment lines from the statement
    $lines = explode("\n", $statement);
    $cleanLines = [];
    foreach ($lines as $line) {
        $trimmedLine = trim($line);
        // Skip lines that start with -- (SQL comments)
        if (strpos($trimmedLine, '--') === 0) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $statement = trim(implode("\n", $cleanLines));
    
    if (empty($statement)) {
        continue;
    }
    
    // Skip SET and START TRANSACTION statements
    if (preg_match('/^(SET|START|COMMIT)/i', $statement)) {
        continue;
    }
    
    try {
        if ($conn->query($statement)) {
            $results['success']++;
            
            // Extract table name if CREATE TABLE
            if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
                $results['tables_created'][] = $matches[1];
            }
        } else {
            // Check if it's "table already exists" error
            if (strpos($conn->error, 'already exists') !== false) {
                $results['success']++;
            } else {
                $results['failed']++;
                $results['errors'][] = $conn->error;
            }
        }
    } catch (Exception $e) {
        $results['failed']++;
        $results['errors'][] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Manager Migration - TOEFL ITP Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; padding: 20px; }
        .result-card { max-width: 800px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="result-card">
        <div class="card">
            <div class="card-header bg-<?= $results['failed'] > 0 ? 'danger' : 'success' ?> text-white">
                <h4 class="mb-0">
                    <i class="bi bi-<?= $results['failed'] > 0 ? 'x-circle' : 'check-circle' ?>"></i>
                    Migration <?= $results['failed'] > 0 ? 'Completed with Errors' : 'Successful' ?>
                </h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="alert alert-success text-center">
                            <h3><?= $results['success'] ?></h3>
                            <small>Statements Executed</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="alert alert-<?= $results['failed'] > 0 ? 'danger' : 'light' ?> text-center">
                            <h3><?= $results['failed'] ?></h3>
                            <small>Failed</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="alert alert-info text-center">
                            <h3><?= count($results['tables_created']) ?></h3>
                            <small>Tables Created</small>
                        </div>
                    </div>
                </div>

                <?php if (!empty($results['tables_created'])): ?>
                <h5>Tables Created:</h5>
                <ul class="list-group mb-3">
                    <?php foreach ($results['tables_created'] as $table): ?>
                    <li class="list-group-item">
                        <i class="bi bi-table text-primary"></i> <?= htmlspecialchars($table) ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

                <?php if (!empty($results['errors'])): ?>
                <h5>Errors:</h5>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($results['errors'] as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="bulk_manager.php" class="btn btn-primary">
                        <i class="bi bi-database-gear"></i> Go to Bulk Manager
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
