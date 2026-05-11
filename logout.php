<?php
session_start();
require_once 'includes/config.php';

// Remove session from user_sessions table before destroying
if (isset($_SESSION['user_id'])) {
    $sessionId = session_id();
    try {
        $conn->query("CREATE TABLE IF NOT EXISTS user_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_id VARCHAR(128) NOT NULL,
            device_info VARCHAR(255) DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_active_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            UNIQUE KEY unique_session (session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_id = ?");
        if ($stmt) {
            $stmt->bind_param("s", $sessionId);
            $stmt->execute();
        }
    } catch (Exception $e) {
        // Silently ignore if table doesn't exist yet
    }
}

session_unset();
session_destroy();

// Delete session cookie from browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

header("Location: login.php");
exit();
?>