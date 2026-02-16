<?php
/**
 * AJAX Endpoint: Validate Question
 * Runs validation on a single generated question
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/assessment_engine/autoload.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$question_id = (int)($_POST['question_id'] ?? 0);

if (!$question_id) {
    echo json_encode(['success' => false, 'message' => 'Question ID required']);
    exit;
}

try {
    $engine = new AssessmentEngine($conn);
    
    // Get question from database
    $stmt = $conn->prepare("SELECT * FROM generated_questions WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
    $question = $stmt->get_result()->fetch_assoc();
    
    if (!$question) {
        echo json_encode(['success' => false, 'message' => 'Question not found']);
        exit;
    }
    
    // Run validation
    $validation = $engine->validateQuestion($question);
    
    // Update question status
    $status = $validation['passed'] ? 'validated' : 'rejected';
    $notes = json_encode($validation);
    
    $stmt = $conn->prepare("UPDATE generated_questions SET validation_status = ?, validation_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $notes, $question_id);
    $stmt->execute();
    
    // Log validation
    $stmt = $conn->prepare("INSERT INTO validation_logs (question_id, validation_type, validation_result, details) VALUES (?, ?, ?, ?)");
    $validation_type = 'full_validation';
    $validation_result = $validation['passed'] ? 'pass' : 'fail';
    $details = json_encode($validation);
    $stmt->bind_param("isss", $question_id, $validation_type, $validation_result, $details);
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'validation_score' => $validation['score'] ?? 0,
        'validation' => $validation
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
