<?php
// Import Database Dump
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '256M');

echo "<h2>Database Import Tool</h2>";

// Connect (using temporary hardcoded creds for Railway direct access)
$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "<p class='success'>✅ Connected to Database</p>";

$sql_file = __DIR__ . '/includes/toefl_pbt_db.sql';

if (!file_exists($sql_file)) {
    die("❌ SQL file not found: $sql_file");
}

echo "Reading SQL file...<br>";
$sql_content = file_get_contents($sql_file);

// Remove comments
$lines = explode("\n", $sql_content);
$clean_sql = "";
foreach ($lines as $line) {
    $line = trim($line);
    if ($line && !str_starts_with($line, '--') && !str_starts_with($line, '/*')) {
        $clean_sql .= $line . "\n";
    }
}

// Split by semicolon
$queries = explode(';', $clean_sql);
$success = 0;
$errors = 0;

echo "<h3>Executing Queries...</h3>";
echo "<div style='max-height: 400px; overflow-y: scroll; border: 1px solid #ccc; padding: 10px;'>";

foreach ($queries as $query) {
    $query = trim($query);
    if (empty($query))
        continue;

    // Skip CREATE DATABASE if present (we use 'railway')
    if (stripos($query, 'CREATE DATABASE') !== false)
        continue;
    if (stripos($query, 'USE ') !== false)
        continue;

    try {
        if ($conn->query($query)) {
            $success++;
        } else {
            $errors++;
            echo "<span style='color: red;'>❌ Error: " . htmlspecialchars(substr($query, 0, 100)) . "... - " . $conn->error . "</span><br>";
        }
    } catch (Exception $e) {
        $errors++;
        echo "<span style='color: red;'>❌ Exception: " . $e->getMessage() . "</span><br>";
    }
}
echo "</div>";

echo "<p><strong>Result:</strong> $success queries successful, $errors errors.</p>";

// Re-verify test_questions table
$conn->query("CREATE TABLE IF NOT EXISTS `test_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `test_session` VARCHAR(100) NOT NULL,
    `user_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `section` VARCHAR(50) NOT NULL,
    `question_order` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_session` (`test_session`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_session_section` (`test_session`, `section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "<p>✅ 'test_questions' table verified/restored.</p>";

echo "<hr><p><a href='login.php'>Go to Login</a></p>";
