<?php
// Script to create the user_syllabus table
require_once 'includes/config.php';

echo "Checking if user_syllabus table exists...\n";

$sql = "
CREATE TABLE IF NOT EXISTS user_syllabus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    test_session VARCHAR(100) NOT NULL,
    syllabus_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_session (user_id, test_session)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if ($conn->query($sql) === TRUE) {
    echo "Table 'user_syllabus' created successfully or already exists.\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

// Verify table structure
$result = $conn->query("DESCRIBE user_syllabus");
if ($result) {
    echo "Table structure:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}
?>