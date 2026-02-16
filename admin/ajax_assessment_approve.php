<?php
/**
 * AJAX Endpoint: Approve Question(s)
 * Approves one or more generated questions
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

if (!$question_id && !$question_ids) {
    echo json_encode(['success' => false, 'message' => 'Question ID required']);
    exit;
}

try {
    $approved_count = 0;
    
    // Handle single question
    if ($question_id) {
        $stmt = $conn->prepare("UPDATE generated_questions SET validation_status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $question_id);
        $stmt->execute();
        $approved_count = $stmt->affected_rows > 0 ? 1 : 0;
        
        // Update session approved count
        $conn->query("UPDATE generation_sessions g 
            JOIN generated_questions q ON g.id = q.session_id 
            SET g.approved_count = g.approved_count + 1 
            WHERE q.id = $question_id");
    }
    
    // Handle bulk questions
    if ($question_ids) {
        $ids = array_filter(array_map('intval', explode(',', $question_ids)));
        if (!empty($ids)) {
            $id_list = implode(',', $ids);
            
            $conn->query("UPDATE generated_questions SET validation_status = 'approved' WHERE id IN ($id_list)");
            $approved_count = $conn->affected_rows;
            
            $conn->query("UPDATE generation_sessions g 
                JOIN generated_questions q ON g.id = q.session_id 
                SET g.approved_count = g.approved_count + $approved_count 
                WHERE q.id IN ($id_list)");
        }
    }
    
    echo json_encode([
        'success' => true,
        'approved_count' => $approved_count,
        'message' => "Approved $approved_count question(s)"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
