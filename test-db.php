<?php
// Simple database connection test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Test</h2>";

// Railway MySQL credentials
$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

echo "<p><strong>Attempting connection to:</strong></p>";
echo "<ul>";
echo "<li>Host: $db_host</li>";
echo "<li>Port: $db_port</li>";
echo "<li>User: $db_user</li>";
echo "<li>Database: $db_name</li>";
echo "</ul>";

// Try connection
try {
    $conn = mysqli_init();
    if (!$conn) {
        die("mysqli_init failed");
    }

    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

    @$conn->real_connect($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

    if ($conn->connect_error) {
        echo "<p style='color: red;'><strong>❌ Connection FAILED:</strong> " . $conn->connect_error . "</p>";
        die();
    }

    echo "<p style='color: green;'><strong>✅ Connection SUCCESS!</strong></p>";

    // Check tables
    echo "<h3>Database Tables:</h3>";
    $result = $conn->query("SHOW TABLES");

    if ($result) {
        echo "<ul>";
        while ($row = $result->fetch_array()) {
            echo "<li>" . $row[0] . "</li>";
        }
        echo "</ul>";

        if ($result->num_rows == 0) {
            echo "<p style='color: orange;'><strong>⚠️ WARNING: No tables found!</strong></p>";
            echo "<p>You need to import <code>database_migration_toefl.sql</code></p>";
        }
    } else {
        echo "<p style='color: red;'>Failed to show tables: " . $conn->error . "</p>";
    }

    // Check users table specifically
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "<p><strong>Users in database:</strong> " . $row['count'] . "</p>";
    } else {
        echo "<p style='color: red;'><strong>❌ Users table not found!</strong></p>";
        echo "<p>Error: " . $conn->error . "</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'><strong>❌ Error:</strong> " . $e->getMessage() . "</p>";
}
