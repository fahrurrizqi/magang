<?php
require_once 'includes/config.php';

$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->bind_param("ss", $hashed_password, $username);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "Password for '$username' has been reset to '$password'.";
    } else {
        // If rows 0, maybe user doesn't exist? Try insert.
        $stmt_check = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if ($stmt_check->num_rows == 0) {
            $stmt_insert = $conn->prepare("INSERT INTO users (full_name, username, password, role) VALUES ('Admin', ?, ?, 'admin')");
            $stmt_insert->bind_param("ss", $username, $hashed_password);
            if ($stmt_insert->execute()) {
                echo "User '$username' created with password '$password'.";
            } else {
                echo "Error creating user: " . $conn->error;
            }
        } else {
            echo "Password for '$username' is already set to '$password' (or other issue).";
        }
    }
} else {
    echo "Error updating record: " . $conn->error;
}
?>