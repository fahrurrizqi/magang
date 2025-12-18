<?php
// Script to repair reading section tables
set_time_limit(0);
require_once 'includes/config.php';

echo "<h2>Repairing Reading Database...</h2>";

// 1. Drop existing tables
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("DROP TABLE IF EXISTS teks_bacaan");
$conn->query("DROP TABLE IF EXISTS soal_reading");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

echo "Dropped existing reading tables.<br>";

// 2. Read SQL file and extract relevant parts
$sql_file = 'includes/toefl_pbt_db.sql';
if (!file_exists($sql_file)) {
    die("Error: SQL file not found!");
}

$lines = file($sql_file);
$statements = [];
$current_stmt = '';
$in_target_table = false;
$target_tables = ['teks_bacaan', 'soal_reading'];

foreach ($lines as $line) {
    $trim_line = trim($line);

    // Skip comments
    if (empty($trim_line) || strpos($trim_line, '--') === 0 || strpos($trim_line, '/*') === 0) {
        continue;
    }

    // Check if this statement is about our target tables
    if (
        strpos($trim_line, 'CREATE TABLE `teks_bacaan`') !== false ||
        strpos($trim_line, 'INSERT INTO `teks_bacaan`') !== false ||
        strpos($trim_line, 'CREATE TABLE `soal_reading`') !== false ||
        strpos($trim_line, 'INSERT INTO `soal_reading`') !== false
    ) {
        $in_target_table = true;
    }

    // If it's a new statement starting and we were not in target, reset
    if (!$in_target_table && empty($current_stmt)) {
        // Check if this line starts a target statement
        if (
            strpos($trim_line, 'CREATE TABLE `teks_bacaan`') !== false ||
            strpos($trim_line, 'INSERT INTO `teks_bacaan`') !== false ||
            strpos($trim_line, 'CREATE TABLE `soal_reading`') !== false ||
            strpos($trim_line, 'INSERT INTO `soal_reading`') !== false
        ) {
            $in_target_table = true;
        }
    }

    if ($in_target_table) {
        $current_stmt .= $line;

        // Simple semicolon check at end of line
        if (substr(trim($line), -1) === ';') {
            $statements[] = $current_stmt;
            $current_stmt = '';
            $in_target_table = false; // Reset for next statement
        }
    }
}

// 3. Execute collected statements
echo "Found " . count($statements) . " statements to execute.<br>";

$success = 0;
$fail = 0;

foreach ($statements as $sql) {
    if (empty(trim($sql)))
        continue;

    try {
        if ($conn->query($sql)) {
            $success++;
        } else {
            echo "Error: " . $conn->error . "<br>";
            $fail++;
        }
    } catch (Exception $e) {
        echo "Exception: " . $e->getMessage() . "<br>";
        $fail++;
    }
}

echo "<h3>Result:</h3>";
echo "Success: $success<br>";
echo "Failed: $fail<br>";

if ($fail == 0) {
    echo "<b>REPAIR COMPLETE!</b> Try the test again.";
} else {
    echo "<b>REPAIR COMPLETED WITH ERRORS.</b> Check above.";
}
?>