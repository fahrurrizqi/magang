<?php
session_start();
require_once '../includes/config.php';

// Check admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied. Admin only.");
}

echo "<h1>Database Fix Tool</h1>";

function runQuery($conn, $sql, $description)
{
    echo "<p><strong>Attempting:</strong> $description<br>";
    echo "<code>$sql</code><br>";
    try {
        if ($conn->query($sql)) {
            echo "<span style='color:green'>SUCCESS</span></p>";
        } else {
            echo "<span style='color:red'>FAILED: " . $conn->error . "</span></p>";
        }
    } catch (Exception $e) {
        echo "<span style='color:red'>EXCEPTION: " . $e->getMessage() . "</span></p>";
    }
    echo "<hr>";
}

// 1. Fix soal_reading AUTO_INCREMENT
// We use MODIFY without PRIMARY KEY first, assuming PK exists. if not, we try adding it.
runQuery($conn, "ALTER TABLE soal_reading MODIFY COLUMN id_soal INT AUTO_INCREMENT", "Adding AUTO_INCREMENT to soal_reading.id_soal");

// 2. Fix user_syllabus just in case
runQuery($conn, "
    CREATE TABLE IF NOT EXISTS user_syllabus (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        test_session VARCHAR(100) NOT NULL,
        syllabus_content TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_user_session (user_id, test_session)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
", "Ensuring user_syllabus table exists");

// 3. Check table status
echo "<h2>Table Status Check:</h2>";
$tables = ['soal_reading', 'user_syllabus'];
foreach ($tables as $table) {
    echo "<h3>$table</h3>";
    $res = $conn->query("DESCRIBE $table");
    if ($res) {
        echo "<table border='1' cellpadding='5'><tr><th>Field</th><th>Type</th><th>Extra</th></tr>";
        while ($row = $res->fetch_assoc()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Extra']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "Table not found.";
    }
}

echo "<br><br><a href='manage_reading.php'>Back to Manage Reading</a>";
?>