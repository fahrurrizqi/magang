<?php
// Temporary script to import database using PHP
// Run with: railway run php temp_import.php

require_once 'includes/config.php';

echo "Connected to database: " . getenv('MYSQLDATABASE') . " on " . getenv('MYSQLHOST') . "\n";

// Set unlimited execution time
set_time_limit(0);

// Read SQL file
$sql_file = 'includes/toefl_pbt_db.sql';
if (!file_exists($sql_file)) {
    die("Error: SQL file not found: $sql_file\n");
}

$lines = file($sql_file);
$sql = '';
$statements = [];

foreach ($lines as $line) {
    $line = trim($line);

    // Skip comments and empty lines
    if (empty($line) || strpos($line, '--') === 0 || strpos($line, '/*') === 0) {
        continue;
    }

    $sql .= $line;

    // If the line ends with a semicolon, it's the end of a statement
    if (substr($line, -1) === ';') {
        $statements[] = $sql;
        $sql = '';
    }
}

$count = 0;
$errors = 0;

foreach ($statements as $statement) {
    if (empty(trim($statement)))
        continue;

    try {
        if ($conn->query($statement) === TRUE) {
            $count++;
            if ($count % 10 == 0)
                echo ".";
        } else {
            // Ignore "Table already exists" errors for robustness
            if (strpos($conn->error, "already exists") !== false) {
                echo "!"; // Skip existing tables
            } else {
                echo "\nError executing: " . substr($statement, 0, 50) . "...\nError: " . $conn->error . "\n";
                $errors++;
            }
        }
    } catch (Exception $e) {
        if (strpos($e->getMessage(), "already exists") !== false) {
            echo "!";
        } else {
            echo "\nException: " . $e->getMessage() . "\n";
            $errors++;
        }
    }
}

echo "\n\nImport complete!\n";
echo "Executed: $count statements\n";
echo "Errors: $errors\n";

if ($errors == 0) {
    echo "SUCCESS: Database imported successfully.\n";
} else {
    echo "WARNING: Import completed with errors.\n";
}
?>