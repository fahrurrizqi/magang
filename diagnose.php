<?php
// System Diagnostic Tool
// Run this file to check for common errors causing 500 Internal Server Errors

// 1. Force Enable Error Reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: monospace; padding: 20px; background: #222; color: #fff; }
        .success { color: #4caf50; }
        .error { color: #f44336; }
        .warning { color: #ffeb3b; }
        .section { background: #333; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        h2 { border-bottom: 1px solid #555; padding-bottom: 5px; }
    </style>
</head>
<body>";

// Register shutdown function to catch fatal errors
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        echo "<div class='section' style='background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'>
                <h2>☠️ FATAL ERROR DETECTED</h2>
                <p><strong>Message:</strong> {$error['message']}</p>
                <p><strong>File:</strong> {$error['file']}</p>
                <p><strong>Line:</strong> {$error['line']}</p>
              </div>";
    }
});

echo "<h1>🛠️ System Diagnosis (Enhanced)</h1>";

// ---------------------------------------------------------
// SECTION 1: Environment Check
// ---------------------------------------------------------
echo "<div class='section'><h2>1. Environment Check</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Root Path: " . __DIR__ . "<br>";
echo "Display Errors: " . ini_get('display_errors') . "<br>";
echo "</div>";

// ---------------------------------------------------------
// SECTION 2: Critical Files Check
// ---------------------------------------------------------
echo "<div class='section'><h2>2. Critical Files Check</h2>";
$critical_files = [
    'includes/config.php',
    'includes/settings.php',
    'includes/test_helper.php',
    'includes/PdfHelper.php',
    'vendor/autoload.php'
];

foreach ($critical_files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<span class='success'>✅ Found: $file</span><br>";

        // Try to include config.php responsibly to check for syntax errors/crashes
        if ($file === 'includes/config.php') {
            try {
                // We use output buffering to catch any 'echo' or extraneous output from config
                ob_start();
                include_once __DIR__ . '/' . $file;
                $output = ob_get_clean();
                if (!isset($conn)) {
                    echo "<span class='error'>❌ includes/config.php loaded but \$conn variable is missing!</span><br>";
                } else {
                    echo "<span class='success'>✅ includes/config.php loaded successfully. \$conn is set.</span><br>";
                }
            } catch (Throwable $t) {
                echo "<span class='error'>❌ CRITICAL: includes/config.php caused a crash: " . $t->getMessage() . "</span><br>";
            }
        }
    } else {
        echo "<span class='error'>❌ MISSING: $file</span><br>";
    }
}
echo "</div>";

// ---------------------------------------------------------
// SECTION 3: Database Connection Check
// ---------------------------------------------------------
echo "<div class='section'><h2>3. Database Connection Check</h2>";

// Use credentials from environment or fallback (mirroring config.php logic roughly)
$db_host = getenv('MYSQLHOST') ?: 'mysql.railway.internal';
$db_port = getenv('MYSQLPORT') ?: '3306';
$db_user = getenv('MYSQLUSER') ?: 'root';
$db_pass = getenv('MYSQLPASSWORD') ?: 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = getenv('MYSQLDATABASE') ?: 'railway';

echo "Attempting connection to: <strong>$db_host:$db_port</strong> (User: $db_user, DB: $db_name)<br>";

$test_conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($test_conn->connect_error) {
    echo "<span class='error'>❌ Connection Failed: " . $test_conn->connect_error . "</span><br>";
} else {
    echo "<span class='success'>✅ Database Connected Successfully!</span><br>";

    // Check Tables
    echo "<hr><strong>Table Status:</strong><br>";
    $tables_to_check = ['users', 'user_syllabus', 'soal_listening', 'soal_structure', 'soal_reading'];

    foreach ($tables_to_check as $table) {
        $check = $test_conn->query("SHOW TABLES LIKE '$table'");
        if ($check && $check->num_rows > 0) {
            $count = $test_conn->query("SELECT COUNT(*) as c FROM `$table`")->fetch_assoc()['c'];
            echo "<span class='success'>✅ Table '$table' exists ($count rows).</span><br>";

            // Special check for users columns
            if ($table === 'users') {
                echo "<div style='margin-left: 20px; color: #aaa;'>Columns in users table: ";
                $cols = $test_conn->query("SHOW COLUMNS FROM users");
                while ($col = $cols->fetch_assoc()) {
                    echo $col['Field'] . ", ";
                }
                echo "</div>";
            }
        } else {
            echo "<span class='error'>❌ Table '$table' NOT FOUND.</span><br>";
        }
    }

    $test_conn->close();
}
echo "</div>";

// ---------------------------------------------------------
// SECTION 4: PHP Extensions
// ---------------------------------------------------------
echo "<div class='section'><h2>4. PHP Extensions</h2>";
$required_exts = ['mysqli', 'json', 'mbstring', 'curl', 'gd']; // Removed gd requirement but good to know
foreach ($required_exts as $ext) {
    if (extension_loaded($ext)) {
        echo "<span class='success'>✅ $ext loaded</span><br>";
    } else {
        echo "<span class='warning'>⚠️ $ext NOT loaded</span><br>";
    }
}
echo "</div>";

echo "</body></html>";
?>