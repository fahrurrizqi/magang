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

// Website configuration functions (existing ones remain)
function getWebsiteTitle()
{
    global $conn;
    $result = $conn->query("SELECT value FROM settings WHERE setting_key = 'website_title' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        return $row['value'];
    }
    return 'TOEFL ITP Practice Test';
}

function getWebsiteLogo()
{
    global $conn;
    $result = $conn->query("SELECT value FROM settings WHERE setting_key = 'website_logo' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        return $row['value'];
    }
    return 'assets/images/logo.png';
}

function getFaviconHTML()
{
    global $conn;
    $result = $conn->query("SELECT value FROM settings WHERE setting_key = 'favicon' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        $favicon = $row['value'];
        return '<link rel="icon" type="image/x-icon" href="' . htmlspecialchars($favicon) . '">';
    }
    return '<link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">';
}

function generateTestSession()
{
    return 'test_' . date('Ymd_His') . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 12);
}