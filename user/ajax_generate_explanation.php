<?php
/**
 * AJAX endpoint: Generate AI explanation for a question
 * Saves to DB for caching after generation
 */
session_start();
require_once '../includes/config.php';
require_once '../includes/ai_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit();
}

$question_id = (int)($_POST['question_id'] ?? 0);
$section = trim($_POST['section'] ?? '');

if ($question_id <= 0 || !in_array($section, ['listening', 'structure', 'reading'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit();
}

$table_map = [
    'listening' => 'soal_listening',
    'structure' => 'soal_structure',
    'reading' => 'soal_reading'
];
$table = $table_map[$section];

// Check if explanation already exists
$stmt = $conn->prepare("SELECT pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, explanation FROM $table WHERE id_soal = ?");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();

if (!$question) {
    echo json_encode(['success' => false, 'error' => 'Question not found']);
    exit();
}

// If explanation already cached, return it
if (!empty($question['explanation'])) {
    echo json_encode(['success' => true, 'explanation' => $question['explanation']]);
    exit();
}

// Generate via AI
try {
    $config = getActiveAIProvider();
    if (!$config || empty($config['api_key'])) {
        // Fallback: generate a basic explanation without AI
        $correct = $question['jawaban_benar'];
        $correct_text = $question['opsi_' . strtolower($correct)] ?? '';
        $explanation = "The correct answer is $correct ($correct_text). This is a $section question that tests your understanding of the topic presented.";
        
        // Save to DB
        $upd = $conn->prepare("UPDATE $table SET explanation = ? WHERE id_soal = ?");
        $upd->bind_param("si", $explanation, $question_id);
        $upd->execute();
        
        echo json_encode(['success' => true, 'explanation' => $explanation]);
        exit();
    }

    $prompt = "You are a TOEFL ITP expert tutor. Explain why the correct answer is correct for this question. Be concise (2-3 sentences max). Use simple English.\n\n";
    $prompt .= "Section: " . ucfirst($section) . "\n";
    $prompt .= "Question: " . $question['pertanyaan'] . "\n";
    $prompt .= "A) " . $question['opsi_a'] . "\n";
    $prompt .= "B) " . $question['opsi_b'] . "\n";
    $prompt .= "C) " . $question['opsi_c'] . "\n";
    $prompt .= "D) " . $question['opsi_d'] . "\n";
    $prompt .= "Correct Answer: " . $question['jawaban_benar'] . "\n\n";
    $prompt .= "Provide a clear, educational explanation of why " . $question['jawaban_benar'] . " is correct and why the other options are wrong.";

    $response = callAI($prompt, $config, 300);
    
    if (!empty($response)) {
        // Save to DB for caching
        $upd = $conn->prepare("UPDATE $table SET explanation = ? WHERE id_soal = ?");
        $upd->bind_param("si", $response, $question_id);
        $upd->execute();
        
        echo json_encode(['success' => true, 'explanation' => $response]);
    } else {
        // Fallback
        $correct = $question['jawaban_benar'];
        $correct_text = $question['opsi_' . strtolower($correct)] ?? '';
        $explanation = "The correct answer is $correct ($correct_text).";
        echo json_encode(['success' => true, 'explanation' => $explanation]);
    }
} catch (Exception $e) {
    $correct = $question['jawaban_benar'];
    $correct_text = $question['opsi_' . strtolower($correct)] ?? '';
    $explanation = "The correct answer is $correct ($correct_text).";
    echo json_encode(['success' => true, 'explanation' => $explanation]);
}
?>
