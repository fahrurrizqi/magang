<?php
// Auto-import database schema - IMPROVED VERSION
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300);
@ob_implicit_flush(true);

echo "<h2>Database Auto-Import Script (v2)</h2>";

$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
@$conn->real_connect($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p style='color: green;'>✅ Connected to database</p>";

$sql_file = __DIR__ . '/database_migration_toefl.sql';
if (!file_exists($sql_file)) {
    die("<p style='color: red;'>❌ SQL file not found</p>");
}

$sql_content = file_get_contents($sql_file);
echo "<p>📄 File size: " . strlen($sql_content) . " bytes</p>";

// Better statement splitting
$statements = [];
$current = '';
$in_string = false;
$string_char = '';

for ($i = 0; $i < strlen($sql_content); $i++) {
    $char = $sql_content[$i];
    $next = $i + 1 < strlen($sql_content) ? $sql_content[$i + 1] : '';

    if (($char == "'" || $char == '"') && ($i == 0 || $sql_content[$i - 1] != '\\')) {
        if (!$in_string) {
            $in_string = true;
            $string_char = $char;
        } elseif ($char == $string_char) {
            $in_string = false;
        }
    }

    $current .= $char;

    if ($char == ';' && !$in_string) {
        $stmt = trim($current);
        if (!empty($stmt) && !preg_match('/^(--|\/\*|#)/', $stmt)) {
            $statements[] = $stmt;
        }
        $current = '';
    }
}

echo "<p>🔧 Found " . count($statements) . " SQL statements</p><hr>";

$success = 0;
$failed = 0;

foreach ($statements as $index => $statement) {
    $result = @$conn->query($statement);

    if ($result === false) {
        $error = $conn->error;
        $errno = $conn->errno;

        if ($errno == 1050 || $errno == 1062) {
            echo "<p style='color: blue;'>ℹ️ " . ($index + 1) . ": Already exists (skipped)</p>";
        } else {
            $failed++;
            $preview = substr($statement, 0, 80);
            echo "<p style='color: orange;'>⚠️ " . ($index + 1) . " failed: $error</p>";
            echo "<p style='margin-left: 20px; font-size: 0.8em;'>$preview...</p>";
        }
    } else {
        $success++;
        if ($success <= 10 || $success % 20 == 0) {
            echo "<p style='color: green;'>✅ Executed $success statements...</p>";
        }
        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }

    @ob_flush();
    @flush();
}

echo "<hr><h3>Summary:</h3>";
echo "<ul><li style='color: green;'><strong>Success:</strong> $success</li>";
echo "<li style='color: " . ($failed > 0 ? 'orange' : 'green') . ";'><strong>Failed:</strong> $failed</li></ul>";

echo "<h3>Verification:</h3>";
$result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

echo "<p><strong>Tables:</strong> " . count($tables) . "</p><ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

$result = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p style='color: green; font-size: 1.2em;'><strong>✅ Users:</strong> " . $row['count'] . "</p>";
}

echo "<hr><p style='font-size: 1.2em; color: green;'><strong>🎉 Import Complete!</strong></p>";
echo "<p><a href='login.php' style='font-size: 1.1em;'>→ Go to Login</a></p>";

$conn->close();
