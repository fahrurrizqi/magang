<?php
// Simple database setup - Create minimal tables
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Simple Database Setup</h2>";

$db_host = 'mysql.railway.internal';
$db_port = '3306';
$db_user = 'root';
$db_pass = 'FnQmNJprfeToXqeOjRSpZxngfpPfHdDb';
$db_name = 'railway';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int) $db_port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p style='color: green;'>✅ Connected</p>";

// Drop existing tables if any
$drop_tables = [
    'jawaban_user',
    'test_results',
    'user_syllabus',
    'soal_reading',
    'soal_structure',
    'soal_listening',
    'teks_bacaan',
    'audio_listening',
    'users',
    'site_settings'
];

echo "<h3>Cleaning existing tables...</h3>";
foreach ($drop_tables as $table) {
    $conn->query("DROP TABLE IF EXISTS `$table`");
    echo "<p>🗑️ Dropped $table</p>";
}

// Create tables in correct order
$create_queries = [
    // Users table
    "CREATE TABLE `users` (
        `id_user` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) UNIQUE NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `full_name` VARCHAR(100),
        `email` VARCHAR(100),
        `role` ENUM('student', 'admin') DEFAULT 'student',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Audio listening
    "CREATE TABLE `audio_listening` (
        `id_audio` INT AUTO_INCREMENT PRIMARY KEY,
        `judul` VARCHAR(255) NOT NULL,
        `file_path` VARCHAR(500),
        `transcript` TEXT,
        `tipe_part` ENUM('A', 'B', 'C') DEFAULT 'A',
        `part_type` VARCHAR(20),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Soal listening
    "CREATE TABLE `soal_listening` (
        `id_soal` INT AUTO_INCREMENT PRIMARY KEY,
        `id_audio` INT,
        `pertanyaan` TEXT NOT NULL,
        `opsi_a` VARCHAR(500),
        `opsi_b` VARCHAR(500),
        `opsi_c` VARCHAR(500),
        `opsi_d` VARCHAR(500),
        `jawaban_benar` CHAR(1),
        `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
        `question_type` VARCHAR(50),
        `toefl_compliant` TINYINT(1) DEFAULT 1,
        FOREIGN KEY (`id_audio`) REFERENCES `audio_listening`(`id_audio`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Soal structure
    "CREATE TABLE `soal_structure` (
        `id_soal` INT AUTO_INCREMENT PRIMARY KEY,
        `pertanyaan` TEXT NOT NULL,
        `opsi_a` VARCHAR(500),
        `opsi_b` VARCHAR(500),
        `opsi_c` VARCHAR(500),
        `opsi_d` VARCHAR(500),
        `jawaban_benar` CHAR(1),
        `penjelasan` TEXT,
        `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
        `sub_type` ENUM('structure','written_expression') DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Teks bacaan
    "CREATE TABLE `teks_bacaan` (
        `id_teks` INT AUTO_INCREMENT PRIMARY KEY,
        `judul` VARCHAR(255) NOT NULL,
        `isi_teks` TEXT NOT NULL,
        `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Soal reading
    "CREATE TABLE `soal_reading` (
        `id_soal` INT AUTO_INCREMENT PRIMARY KEY,
        `id_teks` INT,
        `pertanyaan` TEXT NOT NULL,
        `opsi_a` VARCHAR(500),
        `opsi_b` VARCHAR(500),
        `opsi_c` VARCHAR(500),
        `opsi_d` VARCHAR(500),
        `jawaban_benar` CHAR(1),
        `question_type` VARCHAR(50),
        FOREIGN KEY (`id_teks`) REFERENCES `teks_bacaan`(`id_teks`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Test questions (Active session questions)
    "CREATE TABLE `test_questions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `test_session` VARCHAR(100) NOT NULL,
        `user_id` INT NOT NULL,
        `question_id` INT NOT NULL,
        `section` VARCHAR(50) NOT NULL,
        `question_order` INT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_session` (`test_session`),
        INDEX `idx_user` (`user_id`),
        INDEX `idx_session_section` (`test_session`, `section`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Test sessions
    "CREATE TABLE `test_sessions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `test_session` VARCHAR(100) NOT NULL UNIQUE,
        `user_id` INT NOT NULL,
        `package_id` VARCHAR(50),
        `test_type` ENUM('trial', 'exam') DEFAULT 'exam',
        `status` ENUM('active', 'completed', 'abandoned') DEFAULT 'active',
        `current_section` VARCHAR(50),
        `current_question` INT DEFAULT 1,
        `test_started_at` DATETIME,
        `section_started_at` DATETIME,
        `last_activity_at` DATETIME,
        `violation_count` INT DEFAULT 0,
        `last_violation_type` VARCHAR(50),
        `last_violation_at` DATETIME,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_user_status` (`user_id`, `status`),
        INDEX `idx_session_user` (`test_session`, `user_id`),
        INDEX `idx_user_package` (`user_id`, `package_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Jawaban user
    "CREATE TABLE `jawaban_user` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `id_user` INT,
        `id_soal` INT,
        `jawaban` CHAR(1),
        `section` VARCHAR(50),
        `test_session` VARCHAR(100),
        `test_type` ENUM('trial', 'exam') DEFAULT 'exam',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `user_question` (`id_user`, `id_soal`, `test_session`),
        FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Test results
    "CREATE TABLE `test_results` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `id_user` INT,
        `test_session` VARCHAR(100) UNIQUE,
        `test_type` ENUM('trial', 'exam') DEFAULT 'exam',
        `trial_section` VARCHAR(50),
        `listening_score` INT,
        `structure_score` INT,
        `reading_score` INT,
        `total_score` INT,
        `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Site settings
    "CREATE TABLE `site_settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) UNIQUE NOT NULL,
        `setting_value` TEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // User syllabus
    "CREATE TABLE `user_syllabus` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `id_user` INT,
        `test_session` VARCHAR(100),
        `syllabus_data` LONGTEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

echo "<h3>Creating tables...</h3>";
foreach ($create_queries as $index => $query) {
    if ($conn->query($query)) {
        echo "<p style='color: green;'>✅ Table " . ($index + 1) . " created</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed: " . $conn->error . "</p>";
    }
}

// Insert default users
echo "<h3>Creating default users...</h3>";

$admin_pass = password_hash('password', PASSWORD_DEFAULT);
$user_pass = password_hash('password', PASSWORD_DEFAULT);

$conn->query("INSERT INTO users (username, password, full_name, email, role) VALUES 
    ('admin', '$admin_pass', 'Administrator', 'admin@toefl.com', 'admin'),
    ('testuser', '$user_pass', 'Test User', 'test@example.com', 'student')
");

echo "<p style='color: green;'>✅ Default users created</p>";

// Insert site settings
$conn->query("INSERT INTO site_settings (setting_key, setting_value) VALUES 
    ('website_title', 'TOEFL ITP Practice Test'),
    ('website_logo', '')
");

// Verify
echo "<h3>Verification:</h3>";
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
echo "<p><strong>Users:</strong> " . $row['count'] . "</p>";

$result = $conn->query("SHOW TABLES");
echo "<p><strong>Tables created:</strong></p><ul>";
while ($row = $result->fetch_array()) {
    echo "<li>" . $row[0] . "</li>";
}
echo "</ul>";

echo "<hr><p style='font-size: 1.3em; color: green;'><strong>🎉 Database Setup Complete!</strong></p>";
echo "<h4>Default Accounts:</h4>";
echo "<p><strong>Admin:</strong> username=admin, password=password</p>";
echo "<p><strong>Student:</strong> username=testuser, password=password</p>";
echo "<p><a href='login.php' style='font-size: 1.2em;'>→ Go to Login</a></p>";

$conn->close();
