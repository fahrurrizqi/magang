<?php
/**
 * Migration Runner: Create reference_questions table
 * 
 * Jalankan file ini untuk membuat tabel reference_questions
 * Akses via browser: http://localhost/admin/run_reference_questions_migration.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    die('Access denied. Please login as admin.');
}

// Read migration file
$migrationFile = __DIR__ . '/../migrations/create_reference_questions.sql';
if (!file_exists($migrationFile)) {
    die('Migration file not found: ' . $migrationFile);
}

$sql = file_get_contents($migrationFile);

// Execute migration using mysqli
if ($conn->multi_query($sql)) {
    // Wait for all queries to complete
    while ($conn->next_result()) {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    }
    
    echo '<h1>Migration Successful</h1>';
    echo '<p>Table <code>reference_questions</code> has been created successfully.</p>';
    echo '<p><a href="reference_questions.php">Go to Reference Questions Manager</a></p>';
    
    // Verify table structure
    $result = $conn->query("DESCRIBE reference_questions");
    if ($result) {
        echo '<h2>Table Structure:</h2>';
        echo '<table border="1" cellpadding="5" style="border-collapse: collapse;">';
        echo '<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>';
        while ($row = $result->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['Field']) . '</td>';
            echo '<td>' . htmlspecialchars($row['Type']) . '</td>';
            echo '<td>' . htmlspecialchars($row['Null']) . '</td>';
            echo '<td>' . htmlspecialchars($row['Key']) . '</td>';
            echo '<td>' . htmlspecialchars($row['Default'] ?? 'NULL') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }
} else {
    echo '<h1>Migration Failed</h1>';
    echo '<p style="color: red;">Error: ' . htmlspecialchars($conn->error) . '</p>';
}
