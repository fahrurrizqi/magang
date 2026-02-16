<?php
// admin/run_ai_drafts_migration.php
// Migration runner for AI Question Drafts table (Phase 1)
session_start();
require_once '../includes/config.php';

// Auth Check - Ensure user is logged in as admin
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['role'])) {
    die("Access Denied. Please log in as admin first.");
}

$migrationFile = '../migrations/create_ai_question_drafts.sql';

if (!file_exists($migrationFile)) {
    die("Migration file not found: " . $migrationFile);
}

// Read SQL file
$sql = file_get_contents($migrationFile);

// Remove comments to clean up
$lines = explode("\n", $sql);
$cleanSql = "";
foreach ($lines as $line) {
    $line = trim($line);
    if ($line && strpos($line, '--') !== 0) {
        $cleanSql .= $line . "\n";
    }
}

// Split into individual queries
$queries = explode(";", $cleanSql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Question Drafts Migration - Phase 1</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        h1 {
            color: #800000;
            border-bottom: 2px solid #800000;
            padding-bottom: 10px;
        }
        .migration-info {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .query-result {
            margin-bottom: 10px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: #fff;
        }
        .query-result pre {
            background: #f8f8f8;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
            font-size: 12px;
        }
        .success { color: #28a745; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .summary {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #800000;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background: #600000;
        }
    </style>
</head>
<body>
    <h1>AI Question Drafts Migration - Phase 1</h1>
    
    <div class="migration-info">
        <h3>Migration Details</h3>
        <p><strong>File:</strong> <?php echo basename($migrationFile); ?></p>
        <p><strong>Purpose:</strong> Creates the ai_question_drafts table for storing AI-generated TOEFL ITP questions before import</p>
        <p><strong>Table Structure:</strong></p>
        <ul>
            <li><code>id</code> - Primary key (auto increment)</li>
            <li><code>section</code> - ENUM('structure', 'reading', 'listening')</li>
            <li><code>part</code> - VARCHAR(10) for part identification</li>
            <li><code>question_data</code> - JSON column for question data</li>
            <li><code>context_id</code> - INT nullable (for passage/transcript reference)</li>
            <li><code>fingerprint</code> - VARCHAR(64) for SHA256 hash</li>
            <li><code>originality_score</code> - DECIMAL(5,2)</li>
            <li><code>difficulty_score</code> - DECIMAL(5,2)</li>
            <li><code>fidelity_score</code> - DECIMAL(5,2)</li>
            <li><code>plagiarism_flags</code> - JSON for plagiarism detection results</li>
            <li><code>ai_provider</code> - VARCHAR(50)</li>
            <li><code>model_used</code> - VARCHAR(100)</li>
            <li><code>created_by</code> - INT</li>
            <li><code>created_at</code> - TIMESTAMP</li>
            <li><code>imported_at</code> - TIMESTAMP nullable</li>
            <li><code>status</code> - ENUM('draft', 'imported', 'discarded')</li>
        </ul>
    </div>
    
    <hr>
    
    <?php
    $success = 0;
    $errors = 0;
    $warnings = 0;

    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            echo "<div class='query-result'>";
            echo "<strong>Executing:</strong>";
            echo "<pre>" . htmlspecialchars($query) . "</pre>";

            try {
                if ($conn->query($query) === TRUE) {
                    echo "<span class='success'>✅ Success - Table created or already exists</span>";
                    $success++;
                } else {
                    // Check if error is "Table already exists"
                    if (strpos($conn->error, "already exists") !== false) {
                        echo "<span class='warning'>⚠️ Skipped (Table already exists)</span>";
                        $warnings++;
                    } else {
                        echo "<span class='error'>❌ Error: " . htmlspecialchars($conn->error) . "</span>";
                        $errors++;
                    }
                }
            } catch (Exception $e) {
                if (strpos($e->getMessage(), "already exists") !== false) {
                    echo "<span class='warning'>⚠️ Skipped (Table already exists)</span>";
                    $warnings++;
                } else {
                    echo "<span class='error'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</span>";
                    $errors++;
                }
            }
            echo "</div>";
        }
    }
    ?>
    
    <div class="summary">
        <h3>Migration Summary</h3>
        <p><span class="success">✅ Successful: <?php echo $success; ?></span></p>
        <p><span class="warning">⚠️ Warnings: <?php echo $warnings; ?></span></p>
        <p><span class="error">❌ Errors: <?php echo $errors; ?></span></p>
        
        <?php if ($errors === 0): ?>
            <p style="color: #28a745; font-weight: bold; margin-top: 20px;">
                ✅ Phase 1 migration completed successfully! The ai_question_drafts table is ready for use.
            </p>
        <?php else: ?>
            <p style="color: #dc3545; font-weight: bold; margin-top: 20px;">
                ❌ Migration completed with errors. Please review the errors above.
            </p>
        <?php endif; ?>
    </div>
    
    <a href="index.php" class="back-link">← Back to Admin Dashboard</a>
</body>
</html>
