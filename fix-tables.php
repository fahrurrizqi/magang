<?php
// Fix missing tables
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Fixing Missing Tables</h2>";

// Connect to DB (using hardcoded railway credentials for reliability in this script)
$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create test_questions table
$sql = "CREATE TABLE IF NOT EXISTS `test_questions` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql)) {
    echo "<p style='color: green;'>✅ Table 'test_questions' checked/created successfully.</p>";
} else {
    echo "<p style='color: red;'>❌ Error creating table: " . $conn->error . "</p>";
}

// Verify it exists
$check = $conn->query("SHOW TABLES LIKE 'test_questions'");
if ($check->num_rows > 0) {
    echo "<p>Table exists!</p>";
} else {
    echo "<p>Table still missing!</p>";
}

echo "<hr><p>Done. <a href='login.php'>Go to Login</a></p>";
