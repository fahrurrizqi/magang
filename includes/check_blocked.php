<?php
// Check if current user is blocked — redirect to login if so
// Include this after session_start() in protected pages
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $GLOBALS['conn']->prepare("SELECT status FROM users WHERE id_user = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        if ($userRow && ($userRow['status'] ?? 'active') === 'blocked') {
            session_unset();
            session_destroy();
            header("Location: ../login.php?error=blocked");
            exit();
        }
    } catch (Exception $e) {}
}
