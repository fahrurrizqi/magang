<?php
/**
 * AJAX Endpoint: Quality Assessment
 * Runs quality assessment on a generated question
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
    
    // Run quality assessment
    $quality = $engine->assessQuality($question);
    
    // Save or update quality metrics
    $stmt = $conn->prepare("INSERT INTO quality_metrics 
        (question_id, distractor_quality_score, stem_clarity_score, answer_key_correctness, 
         cognitive_level_accuracy, overall_quality_score, assessment_details) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        distractor_quality_score = VALUES(distractor_quality_score),
        stem_clarity_score = VALUES(stem_clarity_score),
        answer_key_correctness = VALUES(answer_key_correctness),
        cognitive_level_accuracy = VALUES(cognitive_level_accuracy),
        overall_quality_score = VALUES(overall_quality_score),
        assessment_details = VALUES(assessment_details)");
    
    $stmt->bind_param(
        "iddidd s",
        $question_id,
        $quality['distractor_score'],
        $quality['stem_clarity_score'],
        $quality['answer_correctness'],
        $quality['cognitive_accuracy'],
        $quality['overall_score'],
        $quality['details_json']
    );
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'score' => $quality['overall_score'],
        'quality' => $quality
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
