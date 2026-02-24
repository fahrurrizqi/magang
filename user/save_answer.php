<?php
/**
 * AJAX endpoint to save user's answer
 * Consolidates logic by calling saveUserAnswer() helper
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/test_helper.php';

header('Content-Type: application/json');

// Auth Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['test_session'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

// Get POST data
$action = $_POST['action'] ?? '';
$section = isset($_POST['section']) ? trim($_POST['section']) : null;

if ($action === 'log_violation') {
    $type = isset($_POST['type']) ? trim($_POST['type']) : 'unknown';
    $count = logTestViolation($_SESSION['test_session'], $_SESSION['user_id'], $type);
    echo json_encode(['success' => true, 'violation_count' => $count]);
    exit();
}

// Get POST data
$question_id = isset($_POST['question_id']) ? (int)$_POST['question_id'] : 0;
$answer = isset($_POST['answer']) ? trim($_POST['answer']) : '';

// Validate input
if ($question_id <= 0 || empty($answer)) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit();
}

// Validate answer option
if (!in_array($answer, ['A', 'B', 'C', 'D'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid answer option']);
    exit();
}

try {
    $remaining_time = getRemainingTimeForSection($_SESSION['test_session'], $_SESSION['user_id'], $section);
    if ($remaining_time <= 0) {
        echo json_encode(['success' => false, 'error' => 'Time is up']);
        exit();
    }

    // Call the centralized helper function
    $success = saveUserAnswer(
        $_SESSION['user_id'], 
        $_SESSION['test_session'], 
        $question_id, 
        $answer, 
        $section, 
        $_SESSION['test_type'] ?? 'exam'
    );
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Answer saved successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to save answer']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
?>
