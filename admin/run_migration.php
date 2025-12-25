<?php
// admin/run_migration.php
session_start();
require_once '../includes/config.php';

// Simple Auth Check (Ensure user is logged in as admin)
// Adjust this based on your actual session keys
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['role'])) {
    die("Access Denied. Please log in as admin first.");
}

$migrationFile = '../migrations/add_question_type_columns.sql';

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
echo "<p>Running migration: <strong>" . basename($migrationFile) . "</strong></p>";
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