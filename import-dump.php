<?php
// Improved Database Import Tool with Schema Patching
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '512M'); // Increase memory for large dump

echo "<h2>Database Import & Repair Tool</h2>";
echo "<style>body{background:#111;color:#eee;font-family:monospace;padding:20px;} .success{color:#0f0;} .error{color:#f55;} .info{color:#cc0;}</style>";

// 1. Connect
$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int) $db_port);
if ($conn->connect_error)
    die("Connection failed: " . $conn->connect_error);

echo "<p>✅ Connected to Database</p>";

// 2. Disable Foreign Keys & Drop Tables
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
echo "<p>🔧 FK Checks Disabled</p>";

$tables = [];
$res = $conn->query("SHOW TABLES");
while ($row = $res->fetch_array())
    $tables[] = $row[0];

if (!empty($tables)) {
    echo "<p>🗑️ Dropping existing tables: " . implode(', ', $tables) . "</p>";
    foreach ($tables as $table) {
        $conn->query("DROP TABLE IF EXISTS `$table`");
    }
} else {
    echo "<p>ℹ️ Database creates are empty (good).</p>";
}

// 3. Import SQL Dump
$sql_file = __DIR__ . '/includes/toefl_pbt_db.sql';
if (!file_exists($sql_file))
    die("❌ SQL file not found!");

$sql = file_get_contents($sql_file);
if (empty($sql))
    die("❌ SQL file is empty!");

echo "<p>📦 Importing Dump (" . strlen($sql) . " bytes)... Please wait...</p>";

if ($conn->multi_query($sql)) {
    $i = 0;
    do {
        $i++;
        // Consume results to allow next query
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "<p class='success'>✅ Import Completed! Processed $i statements.</p>";
} else {
    echo "<p class='error'>❌ Import Failed: " . $conn->error . "</p>";
}

// 4. Schema Patches (Aligning Dump with Code)
echo "<h3>🩹 Applying Schema Patches...</h3>";

// Fix 1: users.id -> users.id_user
// Check if 'id' exists
$cols = $conn->query("SHOW COLUMNS FROM users LIKE 'id'");
if ($cols && $cols->num_rows > 0) {
    // Check if 'id_user' already exists (just in case)
    $cols2 = $conn->query("SHOW COLUMNS FROM users LIKE 'id_user'");
    if ($cols2 && $cols2->num_rows == 0) {
        $conn->query("ALTER TABLE users CHANGE id id_user INT AUTO_INCREMENT");
        echo "<p>✅ Patched: users.id renamed to users.id_user</p>";
    }
}

// Fix 2: test_results FK and column names
// The code expects 'id_user' column in test_results. Dump likely has user_id or id_user.
$cols = $conn->query("SHOW COLUMNS FROM test_results LIKE 'user_id'");
if ($cols && $cols->num_rows > 0) {
    // If user_id exists, rename to id_user (if id_user doesn't exist)
    $cols2 = $conn->query("SHOW COLUMNS FROM test_results LIKE 'id_user'");
    if ($cols2 && $cols2->num_rows == 0) {
        $conn->query("ALTER TABLE test_results CHANGE user_id id_user INT");
        echo "<p>✅ Patched: test_results.user_id renamed to test_results.id_user</p>";
    }
}

// Fix 3: Create test_questions if missing (Dump doesn't seem to have it)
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
echo "<p>✅ Verified/Created 'test_questions' table</p>";

// Fix 4: user_syllabus table (if code uses it for syllabus generation)
// Dump might not have it.
$conn->query("CREATE TABLE IF NOT EXISTS `user_syllabus` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_user` INT,
    `test_session` VARCHAR(100),
    `syllabus_data` LONGTEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "<p>✅ Verified/Created 'user_syllabus' table</p>";


// 5. Re-enable Foreign Keys
$conn->query("SET FOREIGN_KEY_CHECKS = 1");
echo "<p>🔒 FK Checks Re-enabled</p>";

echo "<hr><h2 class='success'>🎉 DATABASE REPAIR COMPLETE</h2>";
echo "<p>Now you can <a href='login.php' style='color:#fff;font-size:1.5em;'>Login and Test</a></p>";
