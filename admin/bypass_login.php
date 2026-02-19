<?php
session_start();
require_once '../includes/config.php';

// Get admin user
$result = $conn->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $_SESSION['user_id'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    header("Location: index.php");
} else {
    echo "No admin user found.";
}
