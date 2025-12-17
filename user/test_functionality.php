<?php
// Simple test script to verify user folder functionality
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

echo "<h1>User Folder Functionality Test</h1>";

// Test database connection
echo "<h2>Database Connection</h2>";
if ($conn && !$conn->connect_error) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed: " . ($conn->connect_error ?? "Unknown error") . "<br>";
}

// Test settings functions
echo "<h2>Settings Functions</h2>";
try {
    $website_title = getWebsiteTitle();
    echo "✅ Website title: " . htmlspecialchars($website_title) . "<br>";
} catch (Exception $e) {
    echo "❌ Error getting website title: " . $e->getMessage() . "<br>";
}

try {
    $website_logo = getWebsiteLogo();
    echo "✅ Website logo: " . htmlspecialchars($website_logo) . "<br>";
} catch (Exception $e) {
    echo "❌ Error getting website logo: " . $e->getMessage() . "<br>";
}

try {
    $favicon = getFaviconHTML();
    echo "✅ Favicon HTML generated<br>";
} catch (Exception $e) {
    echo "❌ Error getting favicon HTML: " . $e->getMessage() . "<br>";
}

// Test database tables
echo "<h2>Database Tables</h2>";
$tables = ['users', 'soal_listening', 'soal_structure', 'soal_reading', 'test_results'];
foreach ($tables as $table) {
    try {
        $result = $conn->query("SELECT COUNT(*) as count FROM $table");
        if ($result) {
            $count = $result->fetch_assoc()['count'];
            echo "✅ Table '$table': $count records<br>";
        } else {
            echo "❌ Table '$table': Query failed<br>";
        }
    } catch (Exception $e) {
        echo "❌ Table '$table': " . $e->getMessage() . "<br>";
    }
}

// Test session functionality
echo "<h2>Session Status</h2>";
if (isset($_SESSION['user_id'])) {
    echo "✅ User logged in: ID " . $_SESSION['user_id'] . "<br>";
    echo "✅ User role: " . ($_SESSION['role'] ?? 'Not set') . "<br>";
    echo "✅ User name: " . ($_SESSION['full_name'] ?? 'Not set') . "<br>";
} else {
    echo "ℹ️ No user logged in<br>";
}

echo "<h2>File Permissions</h2>";
$files = ['index.php', 'test.php', 'result.php', 'profile.php', 'export_pdf.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        echo "✅ $file: " . substr(sprintf('%o', $perms), -4) . "<br>";
    } else {
        echo "❌ $file: File not found<br>";
    }
}

echo "<h2>Include Files</h2>";
$includes = ['../includes/config.php', '../includes/settings.php', '../includes/maroon-theme.css'];
foreach ($includes as $include) {
    if (file_exists($include)) {
        echo "✅ $include: Exists<br>";
    } else {
        echo "❌ $include: Not found<br>";
    }
}

echo "<p><a href='index.php'>← Back to User Dashboard</a></p>";
?>