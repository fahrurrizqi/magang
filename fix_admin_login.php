<?php
// Check and fix admin login
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';

echo "<!DOCTYPE html><html><head><title>Admin Account Fix</title></head><body>";
echo "<h2>Admin Account Check & Fix</h2>";

try {
    // First, check table structure
    $columns_result = $conn->query("SHOW COLUMNS FROM users");
    $columns = [];
    while ($col = $columns_result->fetch_assoc()) {
        $columns[] = $col['Field'];
    }

    echo "<p>Table columns found: " . implode(', ', $columns) . "</p>";

    // Determine correct column name for user ID
    $id_column = in_array('id_user', $columns) ? 'id_user' : 'id';

    // Check if admin exists
    $result = $conn->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");

    if ($result->num_rows == 0) {
        echo "<div style='color: red;'>❌ No admin account found!</div>";
        echo "<p>Creating admin account...</p>";

        // Create admin account
        $username = 'admin';
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $email = 'admin@toefl.local';
        $full_name = 'Administrator';
        $role = 'admin';

        $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $username, $password, $email, $full_name, $role);

        if ($stmt->execute()) {
            echo "<div style='color: green; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px;'>";
            echo "<h3>✅ Admin Account Created!</h3>";
            echo "<strong>Username:</strong> admin<br>";
            echo "<strong>Password:</strong> admin123<br>";
            echo "<strong>Email:</strong> admin@toefl.local<br>";
            echo "<br><a href='login.php' style='color: #155724;'>→ Go to Login Page</a>";
            echo "</div>";
        } else {
            echo "<div style='color: red;'>❌ Failed to create admin: " . $stmt->error . "</div>";
        }
    } else {
        echo "<div style='color: green;'>✅ Admin account(s) found!</div>";
        echo "<table border='1' cellpadding='10' style='margin-top: 20px;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Action</th></tr>";

        while ($admin = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $admin[$id_column] . "</td>";
            echo "<td>" . htmlspecialchars($admin['username']) . "</td>";
            echo "<td>" . htmlspecialchars($admin['email']) . "</td>";
            echo "<td>" . htmlspecialchars($admin['full_name']) . "</td>";
            echo "<td>";
            echo "<form method='POST' style='margin: 0;'>";
            echo "<input type='hidden' name='reset_id' value='" . $admin[$id_column] . "'>";
            echo "<button type='submit' name='reset_password'>Reset Password to 'admin123'</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Handle password reset
    if (isset($_POST['reset_password']) && isset($_POST['reset_id'])) {
        $user_id = intval($_POST['reset_id']);
        $new_password = password_hash('admin123', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE $id_column = ?");
        $stmt->bind_param("si", $new_password, $user_id);

        if ($stmt->execute()) {
            echo "<div style='color: green; padding: 15px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-top: 20px;'>";
            echo "<h3>✅ Password Reset Successful!</h3>";
            echo "<strong>New Password:</strong> admin123<br>";
            echo "<br><a href='login.php' style='color: #155724;'>→ Go to Login Page</a>";
            echo "</div>";
        } else {
            echo "<div style='color: red;'>❌ Password reset failed: " . $stmt->error . "</div>";
        }
    }

} catch (Exception $e) {
    echo "<div style='color: red; padding: 15px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px;'>";
    echo "<h3>❌ Error:</h3>";
    echo htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<hr>";
echo "<h3>Current Login Credentials:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border: 1px solid #ffc107; border-radius: 5px;'>";
echo "<strong>Username:</strong> admin<br>";
echo "<strong>Password:</strong> admin123<br>";
echo "<br><strong>Login URL:</strong> <a href='login.php'>login.php</a><br>";
echo "<br>If you can't login with these, click 'Reset Password' button above.";
echo "</div>";
echo "</body></html>";
?>