<?php
/**
 * AJAX Endpoint: Save Questions
 * Saves generated questions to the database
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$questions = $_POST['questions'] ?? [];
$session_id = (int)($_POST['session_id'] ?? 0);

if (empty($questions)) {
    echo json_encode(['success' => false, 'message' => 'No questions to save']);
    exit;
}

try {
    $saved_count = 0;
    
    foreach ($questions as $q) {
        $stmt = $conn->prepare("INSERT INTO generated_questions
            (session_id, generation_method, section, question_type, passage_text, question_stem,
             option_a, option_b, option_c, option_d, correct_answer, explanation,
             cognitive_level, difficulty_score, validation_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        $genMethod = $q['generation_method'] ?? 'template';
        $difficulty = $q['difficulty_score'] ?? ($q['difficulty_weight'] ?? 5.0);
        
        $stmt->bind_param(
            "issssssssssiis",
            $session_id,
            $genMethod,
            $q['section'],
            $q['question_type'],
            $q['passage_text'] ?? null,
            $q['question_stem'],
            $q['option_a'],
            $q['option_b'],
            $q['option_c'],
            $q['option_d'],
            $q['correct_answer'],
            $q['explanation'] ?? null,
            $q['cognitive_level'] ?? 2,
            $difficulty
        );
        
        if ($stmt->execute()) {
            $saved_count++;
        }
    }
    
    // Update session count
    if ($session_id) {
        $conn->query("UPDATE generation_sessions SET total_generated = $saved_count WHERE id = $session_id");
    }
    
    echo json_encode([
        'success' => true,
        'saved_count' => $saved_count,
        'message' => "Saved $saved_count questions"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
