<?php
/**
 * AJAX Endpoint: MMP Generation
 * Creates variations of a reference question using Minimal Modification Protocol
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

$reference_question_id = (int)($_POST['reference_question_id'] ?? 0);
$count = (int)($_POST['count'] ?? 3);
$modification_level = $_POST['modification_level'] ?? 'medium';

if (!$reference_question_id) {
    echo json_encode(['success' => false, 'message' => 'Reference question ID required']);
    exit;
}

// Check if tables exist
$tables_exist = $conn->query("SHOW TABLES LIKE 'generation_sessions'")->num_rows > 0;
if (!$tables_exist) {
    echo json_encode(['success' => false, 'message' => 'Database tables not found. Please run migration.']);
    exit;
}

try {
    $engine = new AssessmentEngine($conn);
    
    // Get reference question
    $stmt = $conn->prepare("SELECT * FROM reference_questions WHERE id = ?");
    $stmt->bind_param("i", $reference_question_id);
    $stmt->execute();
    $reference = $stmt->get_result()->fetch_assoc();
    
    if (!$reference) {
        echo json_encode(['success' => false, 'message' => 'Reference question not found']);
        exit;
    }
    
    // Create generation session
    $session_type = 'mmp';
    $parameters = json_encode([
        'reference_id' => $reference_question_id,
        'count' => $count,
        'modification_level' => $modification_level
    ]);
    $status = 'processing';
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("INSERT INTO generation_sessions (session_type, source_reference_id, parameters, status, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sis si", $session_type, $reference_question_id, $parameters, $status, $user_id);
    $stmt->execute();
    $session_id = $conn->insert_id;
    
    // Generate MMP variations
    $questions = $engine->generateMMPVariations($reference, $count, [
        'modification_level' => $modification_level
    ]);
    
    // Save generated questions
    $saved = 0;
    foreach ($questions as $q) {
        $stmt = $conn->prepare("INSERT INTO generated_questions 
            (session_id, reference_question_id, generation_method, section, question_type,
             passage_text, question_stem, option_a, option_b, option_c, option_d, 
             correct_answer, explanation, cognitive_level, difficulty_score, similarity_score,
             validation_status) 
            VALUES (?, ?, 'mmp', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        $stmt->bind_param(
            "iisssssssssiidd",
            $session_id,
            $reference_question_id,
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
            $q['difficulty_score'] ?? 5.0,
            $q['similarity_score'] ?? 0.0
        );
        
        if ($stmt->execute()) {
            $saved++;
        }
    }
    
    // Update session status
    $conn->query("UPDATE generation_sessions SET status = 'completed', total_generated = $saved WHERE id = $session_id");
    
    // Update reference question usage
    $conn->query("UPDATE reference_questions SET usage_count = usage_count + 1, last_used_at = NOW() WHERE id = $reference_question_id");
    
    // Get all generated questions for this session
    $result = $conn->query("SELECT * FROM generated_questions WHERE session_id = $session_id ORDER BY id");
    $generated_questions = [];
    while ($row = $result->fetch_assoc()) {
        $generated_questions[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'questions' => $generated_questions,
        'session_id' => $session_id,
        'saved_count' => $saved
    ]);
    
} catch (Exception $e) {
    // Update session to failed
    if (isset($session_id)) {
        $conn->query("UPDATE generation_sessions SET status = 'failed' WHERE id = $session_id");
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
