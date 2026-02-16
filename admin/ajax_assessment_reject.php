<?php
/**
 * AJAX Endpoint: Reject Question(s)
 * Rejects one or more generated questions
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$question_id = (int)($_POST['question_id'] ?? 0);
$question_ids = $_POST['question_ids'] ?? '';
$notes = $_POST['notes'] ?? '';

if (!$question_id && !$question_ids) {
    echo json_encode(['success' => false, 'message' => 'Question ID required']);
    exit;
}

try {
    $rejected_count = 0;
    
    // Handle single question
    if ($question_id) {
        $stmt = $conn->prepare("UPDATE generated_questions SET validation_status = 'rejected', validation_notes = ? WHERE id = ?");
        $stmt->bind_param("si", $notes, $question_id);
        $stmt->execute();
        $rejected_count = $stmt->affected_rows > 0 ? 1 : 0;
    }
    
    // Handle bulk questions
    if ($question_ids) {
        $ids = array_filter(array_map('intval', explode(',', $question_ids)));
        if (!empty($ids)) {
            $id_list = implode(',', $ids);
            
            $stmt = $conn->prepare("UPDATE generated_questions SET validation_status = 'rejected', validation_notes = ? WHERE id IN ($id_list)");
            $stmt->bind_param("s", $notes);
            $stmt->execute();
            $rejected_count = $conn->affected_rows;
        }
    }
    
    echo json_encode([
        'success' => true,
        'rejected_count' => $rejected_count,
        'message' => "Rejected $rejected_count question(s)"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
