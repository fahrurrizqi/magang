<?php
// admin/run_migration.php
session_start();
require_once '../includes/config.php';

// Standard Admin Auth Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('Access Denied. Please log in as admin first.');
}

// Allowlist migrations that can be run from web.
$allowedMigrations = [
    'add_question_type_columns.sql',
    'create_ai_question_drafts.sql',
    'create_reference_questions.sql',
    'create_assessment_engine_tables.sql',
    'create_bulk_manager_tables.sql',
];

$requested = $_GET['file'] ?? null;
$file = is_string($requested) ? basename($requested) : 'add_question_type_columns.sql';

if (!in_array($file, $allowedMigrations, true)) {
    http_response_code(400);
    die('Invalid migration file.');
}

$migrationFile = '../migrations/' . $file;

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

echo "<h1>Database Migration Runner</h1>";
echo "<p>Running migration: <strong>" . htmlspecialchars(basename($migrationFile)) . "</strong></p>";
echo "<p>Quick links: ";
foreach ($allowedMigrations as $m) {
    $u = 'run_migration.php?file=' . rawurlencode($m);
    echo "<a href='" . htmlspecialchars($u) . "'>" . htmlspecialchars($m) . "</a> ";
}
echo "</p>";
echo "<hr>";

$success = 0;
$errors = 0;

foreach ($queries as $query) {
    $query = trim($query);
    if (!empty($query)) {
        echo "<div style='margin-bottom: 10px; padding: 10px; border: 1px solid #ddd;'>";
        echo "<strong>Executing:</strong> <pre>" . htmlspecialchars(substr($query, 0, 100)) . "...</pre>";

        try {
            if ($conn->query($query) === TRUE) {
                echo "<span style='color: green;'>✅ Success</span>";
                $success++;
            } else {
                // Check if error is "Duplicate column", which is fine
                if (strpos($conn->error, "Duplicate column") !== false) {
                    echo "<span style='color: orange;'>⚠️ Skipped (Already exists)</span>";
                } else {
                    echo "<span style='color: red;'>❌ Error: " . $conn->error . "</span>";
                    $errors++;
                }
            }
        } catch (Exception $e) {
            // Check if error is "Duplicate column", which is fine
            if (strpos($e->getMessage(), "Duplicate column") !== false) {
                echo "<span style='color: orange;'>⚠️ Skipped (Already exists)</span>";
            } else {
                echo "<span style='color: red;'>❌ Exception: " . $e->getMessage() . "</span>";
                $errors++;
            }
        }
        echo "</div>";
    }
}

echo "<hr>";
echo "<h3>Result: $success queries executed, $errors errors.</h3>";
echo "<p><a href='index.php'>Back to Admin Dashboard</a></p>";
?>
