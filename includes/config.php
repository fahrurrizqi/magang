<?php

/**
 * Database Configuration for Railway Deployment
 * Automatically detects Railway environment variables
 */

// Global Error Reporting — only show errors in development, log in production
error_reporting(E_ALL);
$isDev = ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' || getenv('APP_ENV') === 'development';
ini_set('display_errors', $isDev ? 1 : 0);
ini_set('display_startup_errors', $isDev ? 1 : 0);
ini_set('log_errors', 1);

// Set timezone to Jakarta (WIB/GMT+7)
date_default_timezone_set('Asia/Jakarta');

// Load local .env file if present, because PHP does not do this automatically.
$dotenvPath = __DIR__ . '/../.env';
if (file_exists($dotenvPath)) {
    foreach (file($dotenvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
            $key = $matches[1];
            $value = $matches[2];

            if (preg_match('/^"(.*)"$/s', $value, $quoted) || preg_match('/^\'(.*)\'$/s', $value, $quoted)) {
                $value = str_replace(["\\n", "\\r", "\\t"], ["\n", "\r", "\t"], stripslashes($quoted[1]));
            }

            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// Railway MySQL environment variables
if (getenv('MYSQLHOST')) {
    // Railway environment
    $db_host = getenv('MYSQLHOST');
    $db_port = getenv('MYSQLPORT') ?: '3306';
    $db_user = getenv('MYSQLUSER');
    $db_pass = getenv('MYSQLPASSWORD');
    $db_name = getenv('MYSQLDATABASE');
} elseif (getenv('RAILWAY_ENVIRONMENT')) {
    // Railway detected but env vars missing - use hardcoded (TEMPORARY)
    $db_host = 'mysql.railway.internal';
    $db_port = '3306';
    $db_user = 'root';
    $db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
    $db_name = 'railway';
} elseif (getenv('DB_HOST')) {
    // Docker Environment
    $db_host = getenv('DB_HOST');
    $db_user = getenv('DB_USERNAME');
    $db_pass = getenv('DB_PASSWORD');
    $db_name = getenv('DB_NAME');
    $db_port = getenv('DB_PORT') ?: '3306';
} else {
    // branch production (osee/develop)
    $db_host = 'localhost';
    $db_port = '3306';
    $db_user = 'oseecoid_itp';
    $db_pass = 'vG_M6ANKnZF^`]+9))';
    $db_name = 'oseecoid_itp';

    // branch halokak
    // $db_host = 'localhost';
    // $db_port = '3306';
    // $db_user = 'halokakc_toeflItp';
    // $db_pass = 'p3]7[iLS`L%LhgfV&<';
    // $db_name = 'halokakc_toeflItp';

    // $db_host = 'localhost';
    // $db_port = '3306';
    // $db_user = 'root';
    // $db_pass = '';
    // $db_name = 'halokak_itp';
}

// Create connection with explicit parameters
try {
    // Force TCP connection (not Unix socket)
    $conn = mysqli_init();
    if (!$conn) {
        die("mysqli_init failed");
    }

    // Set connection timeout
    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

    // Connect with explicit port
    @$conn->real_connect($db_host, $db_user, $db_pass, $db_name, (int)$db_port);

    if ($conn->connect_error) {
        $errorMessage = sprintf(
            'Database connection failed: host=%s port=%s db=%s user=%s error=%s',
            $db_host,
            $db_port,
            $db_name,
            $db_user,
            $conn->connect_error
        );
        error_log($errorMessage);
        if ($isDev) {
            die($errorMessage);
        }
        die("Database connection failed. Please try again later.");
    }

    // Validate database selection
    if (empty($db_name)) {
        // Try fallback to 'railway' (common default)
        if ($conn->select_db('railway')) {
            $db_name = 'railway';
        } else {
            die("Database configuration error. Please contact administrator.");
        }
    }

    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Note: Website configuration functions (getWebsiteTitle, getWebsiteLogo, etc.)
// are defined in settings.php to avoid redeclaration errors