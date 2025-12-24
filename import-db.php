<?php
// Auto-import database schema
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300); // 5 minutes timeout

echo "<h2>Database Auto-Import Script</h2>";

// Railway MySQL credentials
$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

// Connect
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
@$conn->real_connect($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p style='color: green;'>✅ Connected to database</p>";

// Read SQL file
$sql_file = __DIR__ . '/database_migration_toefl.sql';

if (!file_exists($sql_file)) {
    die("<p style='color: red;'>❌ SQL file not found: $sql_file</p>");
}

echo "<p>📄 Reading SQL file: database_migration_toefl.sql</p>";

$sql_content = file_get_contents($sql_file);

if (!$sql_content) {
    die("<p style='color: red;'>❌ Failed to read SQL file</p>");
}

echo "<p>📊 File size: " . strlen($sql_content) . " bytes</p>";

// Split by semicolon and execute each statement
$statements = array_filter(
    array_map('trim', explode(';', $sql_content)),
    function ($stmt) {
        return !empty($stmt) && !preg_match('/^(--|\/\*)/', $stmt);
    }
);

echo "<p>🔧 Found " . count($statements) . " SQL statements to execute</p>";
echo "<hr>";

$success = 0;
$failed = 0;

foreach ($statements as $index => $statement) {
    // Skip comments and empty lines
    if (empty($statement) || preg_match('/^(--|\/\*)/', $statement)) {
        continue;
    }

    // Execute statement
    if ($conn->multi_query($statement)) {
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());

        $success++;
        echo "<p style='color: green;'>✅ Statement " . ($index + 1) . " executed</p>";
    } else {
        $failed++;
        echo "<p style='color: orange;'>⚠️ Statement " . ($index + 1) . " failed: " . $conn->error . "</p>";
    }
}

echo "<hr>";
echo "<h3>Import Summary:</h3>";
echo "<ul>";
echo "<li style='color: green;'><strong>Success:</strong> $success statements</li>";
echo "<li style='color: " . ($failed > 0 ? 'orange' : 'green') . ";'><strong>Failed:</strong> $failed statements</li>";
echo "</ul>";

// Verify tables
echo "<h3>Verification:</h3>";
$result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

echo "<p><strong>Tables created:</strong> " . count($tables) . "</p>";
echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

// Check users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p style='color: green;'><strong>✅ Users in database:</strong> " . $row['count'] . "</p>";
}

echo "<hr>";
echo "<p style='font-size: 1.2em; color: green;'><strong>🎉 Import Complete!</strong></p>";
echo "<p>You can now <a href='login.php'>login to the application</a></p>";

$conn->close();
