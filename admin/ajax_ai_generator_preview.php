<?php
/**
 * AJAX Handler: AI Generator Pro - Preview Single Draft
 * 
 * Preview a single draft:
 * - Accepts GET with: draft_id
 * - Returns full question data with plagiarism details and quality scores
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

// Authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get draft_id from GET parameters
$draft_id = isset($_GET['draft_id']) ? (int) $_GET['draft_id'] : 0;

if ($draft_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid draft ID.']);
    exit();
}

// Fetch draft from database
$stmt = $conn->prepare("
    SELECT 
        id,
        section,
        part,
        question_data,
        context_id,
        fingerprint,
        originality_score,
        difficulty_score,
        fidelity_score,
        plagiarism_flags,
        ai_provider,
        model_used,
        created_by,
        created_at,
        imported_at,
        status
    FROM ai_question_drafts
    WHERE id = ?
");

$stmt->bind_param("i", $draft_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    echo json_encode(['success' => false, 'error' => 'Draft not found.']);
    exit();
}

$draft = $result->fetch_assoc();
$stmt->close();

// Decode JSON fields
$questionData = json_decode($draft['question_data'], true);
$plagiarismFlags = json_decode($draft['plagiarism_flags'], true);

// Build response
$response = [
    'success' => true,
    'draft' => [
        'id' => (int) $draft['id'],
        'section' => $draft['section'],
        'part' => $draft['part'],
        'status' => $draft['status'],
        'created_at' => $draft['created_at'],
        'imported_at' => $draft['imported_at'],
        
        // Question data
        'question' => [
            'text' => $questionData['pertanyaan'] ?? $questionData['question'] ?? '',
            'option_a' => $questionData['opsi_a'] ?? $questionData['option_a'] ?? '',
            'option_b' => $questionData['opsi_b'] ?? $questionData['option_b'] ?? '',
            'option_c' => $questionData['opsi_c'] ?? $questionData['option_c'] ?? '',
            'option_d' => $questionData['opsi_d'] ?? $questionData['option_d'] ?? '',
            'correct_answer' => $questionData['jawaban_benar'] ?? $questionData['correct_answer'] ?? '',
            'explanation' => $questionData['pembahasan'] ?? ''
        ],
        
        // Context information
        'context' => [
            'id' => $draft['context_id'] ? (int) $draft['context_id'] : null,
            'type' => getContextType($draft['section']),
            'title' => getContextTitle($draft['section'], $draft['context_id'])
        ],
        
        // Fingerprint
        'fingerprint' => $draft['fingerprint'],
        
        // Quality scores
        'quality_scores' => [
            'originality' => (float) $draft['originality_score'],
            'difficulty' => (float) $draft['difficulty_score'],
            'fidelity' => (float) $draft['fidelity_score'],
            'overall' => round((
                (float) $draft['originality_score'] +
                (float) $draft['difficulty_score'] +
                (float) $draft['fidelity_score']
            ) / 3, 2)
        ],
        
        // Plagiarism details
        'plagiarism' => [
            'word_span_matches' => $plagiarismFlags['word_span_matches'] ?? 0,
            'jaccard_similarity' => $plagiarismFlags['jaccard_similarity'] ?? 0,
            'flags' => $plagiarismFlags
        ],
        
        // AI generation info
        'generation' => [
            'provider' => $draft['ai_provider'],
            'model' => $draft['model_used'],
            'created_by' => (int) $draft['created_by']
        ]
    ]
];

// Add quality assessment
$response['draft']['assessment'] = assessQuestionQuality($questionData, [
    'originality' => (float) $draft['originality_score'],
    'difficulty' => (float) $draft['difficulty_score'],
    'fidelity' => (float) $draft['fidelity_score']
]);

echo json_encode($response);

/**
 * Get context type based on section
 */
function getContextType($section)
{
    switch ($section) {
        case 'reading':
            return 'passage';
        case 'listening':
            return 'audio';
        case 'structure':
        default:
            return 'none';
    }
}

/**
 * Get context title from database
 */
function getContextTitle($section, $context_id)
{
    global $conn;
    
    if (!$context_id) {
        return null;
    }
    
    switch ($section) {
        case 'reading':
            $stmt = $conn->prepare("SELECT judul FROM teks_bacaan WHERE id_teks = ?");
            break;
        case 'listening':
            $stmt = $conn->prepare("SELECT judul FROM audio_listening WHERE id_audio = ?");
            break;
        default:
            return null;
    }
    
    $stmt->bind_param("i", $context_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $stmt->close();
        return $row['judul'];
    }
    
    $stmt->close();
    return null;
}

/**
 * Assess question quality and provide recommendations
 */
function assessQuestionQuality($questionData, $scores)
{
    $recommendations = [];
    $warnings = [];
    $strengths = [];
    
    // Check originality
    if ($scores['originality'] >= 80) {
        $strengths[] = 'High originality score - question is unique';
    } elseif ($scores['originality'] < 50) {
        $warnings[] = 'Low originality score - may be too similar to existing questions';
        $recommendations[] = 'Consider paraphrasing or regenerating this question';
    }
    
    // Check difficulty
    if ($scores['difficulty'] >= 70) {
        $strengths[] = 'Challenging difficulty level appropriate for TOEFL';
    } elseif ($scores['difficulty'] < 40) {
        $warnings[] = 'Low difficulty score - may be too easy';
        $recommendations[] = 'Consider adding more complex vocabulary or structure';
    }
    
    // Check fidelity
    if ($scores['fidelity'] >= 70) {
        $strengths[] = 'Good context relevance';
    } elseif ($scores['fidelity'] < 50) {
        $warnings[] = 'Low fidelity score - may not align well with context';
    }
    
    // Check question structure
    $question = $questionData['pertanyaan'] ?? $questionData['question'] ?? '';
    
    if (strlen($question) < 20) {
        $warnings[] = 'Question text is very short';
    }
    
    if (strpos($question, '?') === false) {
        $warnings[] = 'Question does not end with a question mark';
    }
    
    // Check options
    $options = [
        $questionData['opsi_a'] ?? $questionData['option_a'] ?? '',
        $questionData['opsi_b'] ?? $questionData['option_b'] ?? '',
        $questionData['opsi_c'] ?? $questionData['option_c'] ?? '',
        $questionData['opsi_d'] ?? $questionData['option_d'] ?? ''
    ];
    
    $emptyOptions = count(array_filter($options, fn($o) => empty(trim($o))));
    if ($emptyOptions > 0) {
        $warnings[] = "$emptyOptions option(s) are empty";
    }
    
    // Check for duplicate options
    $uniqueOptions = count(array_unique(array_map('strtolower', array_map('trim', $options))));
    if ($uniqueOptions < 4) {
        $warnings[] = 'Some options appear to be duplicates';
    }
    
    // Check correct answer
    $correctAnswer = $questionData['jawaban_benar'] ?? $questionData['correct_answer'] ?? '';
    if (!in_array(strtoupper($correctAnswer), ['A', 'B', 'C', 'D'])) {
        $warnings[] = 'Invalid correct answer format';
    }
    
    // Check explanation
    $explanation = $questionData['pembahasan'] ?? '';
    if (empty(trim($explanation))) {
        $warnings[] = 'No explanation provided';
        $recommendations[] = 'Add an explanation to help students understand the answer';
    } elseif (strlen($explanation) < 20) {
        $warnings[] = 'Explanation is very brief';
    }
    
    // Overall recommendation
    $overallScore = ($scores['originality'] + $scores['difficulty'] + $scores['fidelity']) / 3;
    
    if ($overallScore >= 70) {
        $overallRecommendation = 'ready';
        $overallMessage = 'This question is ready for import';
    } elseif ($overallScore >= 50) {
        $overallRecommendation = 'review';
        $overallMessage = 'This question may need review before import';
    } else {
        $overallRecommendation = 'reject';
        $overallMessage = 'This question should be discarded or regenerated';
    }
    
    return [
        'overall_score' => round($overallScore, 2),
        'recommendation' => $overallRecommendation,
        'message' => $overallMessage,
        'strengths' => $strengths,
        'warnings' => $warnings,
        'recommendations' => $recommendations
    ];
}
?>