<?php
/**
 * API Endpoint: Validate Question
 * POST /api/assessment/validate
 * 
 * Body: { "question_id": 123 }
 * Response: { "success": true, "validation": {...} }
 */

require_once '../../includes/config.php';
require_once '../../includes/settings.php';
require_once '../../includes/assessment_engine/autoload.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$question_id = (int)($input['question_id'] ?? 0);

if (!$question_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Question ID required']);
    exit;
}

try {
    $engine = new AssessmentEngine($conn);
    
    $stmt = $conn->prepare("SELECT * FROM generated_questions WHERE id = ?");
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
    $question = $stmt->get_result()->fetch_assoc();
    
    if (!$question) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Question not found']);
        exit;
    }
    
    $validation = $engine->validateQuestion($question);
    
    // Update status - check both 'passed' and 'is_valid' for compatibility
    $isValid = $validation['is_valid'] ?? ($validation['validation_status'] === 'passed');
    $status = $isValid ? 'validated' : 'rejected';
    $notes = json_encode($validation);
    
    $stmt = $conn->prepare("UPDATE generated_questions SET validation_status = ?, validation_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $notes, $question_id);
    $stmt->execute();
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'validation' => $validation,
        'status' => $status
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
