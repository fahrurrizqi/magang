<?php
/**
 * API Endpoint: Quality Assessment
 * POST /api/assessment/quality
 * 
 * Body: { "question_id": 123 }
 * Response: { "success": true, "score": 85, "quality": {...} }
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
    
    $quality = $engine->assessQuality($question);
    
    // Extract scores from breakdown for compatibility
    $distractorScore = $quality['breakdown']['distractor_quality']['score'] ?? $quality['overall_score'] * 0.3;
    $stemClarity = $quality['breakdown']['stem_clarity']['score'] ?? $quality['overall_score'] * 0.3;
    $answerCorrectness = $quality['breakdown']['answer_key']['score'] ?? 100;
    $cognitiveAccuracy = $quality['breakdown']['cognitive_alignment']['score'] ?? $quality['overall_score'] * 0.2;
    $overallScore = $quality['overall_score'] ?? 0;
    $detailsJson = json_encode($quality);
    
    // Save quality metrics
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
        "iddidds",
        $question_id,
        $distractorScore,
        $stemClarity,
        $answerCorrectness,
        $cognitiveAccuracy,
        $overallScore,
        $detailsJson
    );
    $stmt->execute();
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'score' => $quality['overall_score'],
        'quality' => $quality
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
