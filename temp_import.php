<?php
// Temporary script to import database using PHP
// Run with: railway run php temp_import.php

require_once 'includes/config.php';

echo "Connected to database: " . getenv('MYSQLDATABASE') . " on " . getenv('MYSQLHOST') . "\n";

// Read SQL file
$sql_file = 'includes/toefl_pbt_db.sql';
if (!file_exists($sql_file)) {
    die("Error: SQL file not found: $sql_file\n");
}

$sql = file_get_contents($sql_file);

// Remove comments
$sql = preg_replace('/^--.*$/m', '', $sql);
$sql = preg_replace('/^\/\*.*\*\/$/m', '', $sql);

// Split into statements
$statements = explode(';', $sql);

$count = 0;
$errors = 0;

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (empty($statement))
        continue;

    try {
        if ($conn->query($statement) === TRUE) {
            $count++;
            if ($count % 10 == 0)
                echo ".";
        } else {
            echo "\nError executing: " . substr($statement, 0, 50) . "...\nError: " . $conn->error . "\n";
            $errors++;
        }
    } catch (Exception $e) {
        echo "\nException: " . $e->getMessage() . "\n";
        $errors++;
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