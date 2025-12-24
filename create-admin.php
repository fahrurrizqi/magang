<?php
require_once 'includes/config.php';

// Create Admin User
$username = 'admin_test';
$password = 'password123';
$email = 'admin_test@example.com';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Check if exists
$stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    // Update
    $conn->query("UPDATE users SET password = '$hashed_password', role = 'admin' WHERE username = '$username'");
    echo "Admin user '$username' updated. Password: $password";
} else {
    // Insert
    $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
    $name = "Test Admin";
    $stmt->bind_param("ssss", $name, $username, $email, $hashed_password);
    if ($stmt->execute()) {
        echo "Admin user '$username' created. Password: $password";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>