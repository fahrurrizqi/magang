<?php
/**
 * Database Configuration for Railway Deployment
 * Automatically detects Railway environment variables
 */

// Railway MySQL environment variables
if (getenv('MYSQLHOST')) {
    // Railway environment
    $db_host = getenv('MYSQLHOST');
    $db_port = getenv('MYSQLPORT') ?: '3306';
    $db_user = getenv('MYSQLUSER');
    $db_pass = getenv('MYSQLPASSWORD');
    $db_name = getenv('MYSQLDATABASE');
} else {
    // Local development
    $db_host = 'localhost';
    $db_port = '3306';
    $db_user = 'root';
    $db_pass = '@Jancuk12345';
    $db_name = 'toefl_pbt_db';
}

// Create connection
try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Note: Website configuration functions (getWebsiteTitle, getWebsiteLogo, etc.) 
// are defined in settings.php to avoid redeclaration errors