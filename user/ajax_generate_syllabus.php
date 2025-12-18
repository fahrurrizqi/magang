<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/ai_helper.php';

header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$test_id = $_POST['test_id'] ?? 0;
$meeting_hours = intval($_POST['meeting_hours'] ?? 20);

if (!$test_id) {
    echo json_encode(['success' => false, 'error' => 'Test ID is required']);
    exit;
}

// 1. Fetch Test Results
$stmt = $conn->prepare("SELECT * FROM test_results WHERE id = ? AND id_user = ?");
$stmt->bind_param("ii", $test_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$test_data = $result->fetch_assoc();

if (!$test_data) {
    echo json_encode(['success' => false, 'error' => 'Test result not found']);
    exit;
}

$test_session = $test_data['test_session'];

// 1.1 Granular Analysis for Structure (Part A vs Part B)
$structure_analysis = "";
try {
    // Count total questions for Part A and Part B
    $stmt_struct = $conn->prepare("
        SELECT 
            s.part,
            COUNT(*) as total_questions,
            SUM(CASE WHEN UPPER(TRIM(ju.jawaban)) = UPPER(TRIM(s.jawaban_benar)) THEN 1 ELSE 0 END) as correct_answers
        FROM jawaban_user ju
        JOIN soal_structure s ON ju.id_soal = s.id_soal
        WHERE ju.test_session = ? AND ju.section = 'structure'
        GROUP BY s.part
    ");
    $stmt_struct->bind_param("s", $test_session);
    $stmt_struct->execute();
    $struct_result = $stmt_struct->get_result();

    $part_a_score = "N/A";
    $part_b_score = "N/A";

    while ($row = $struct_result->fetch_assoc()) {
        $accuracy = $row['total_questions'] > 0 ? round(($row['correct_answers'] / $row['total_questions']) * 100) : 0;
        if ($row['part'] == 'A') {
            $part_a_score = "Part A (Sentence Completion): {$accuracy}% ({$row['correct_answers']}/{$row['total_questions']})";
        } elseif ($row['part'] == 'B') {
            $part_b_score = "Part B (Error Recognition): {$accuracy}% ({$row['correct_answers']}/{$row['total_questions']})";
        }
    }
    $structure_analysis = "Structure Breakdown: $part_a_score, $part_b_score";
} catch (Exception $e) {
    $structure_analysis = "Structure breakdown unavailable.";
}

// 1.2 Granular Analysis for Listening (Part A, B, C)
$listening_analysis = "";
try {
    $stmt_list = $conn->prepare("
        SELECT 
            al.tipe_part,
            COUNT(*) as total_questions,
            SUM(CASE WHEN UPPER(TRIM(ju.jawaban)) = UPPER(TRIM(sl.jawaban_benar)) THEN 1 ELSE 0 END) as correct_answers
        FROM jawaban_user ju
        JOIN soal_listening sl ON ju.id_soal = sl.id_soal
        JOIN audio_listening al ON sl.id_audio = al.id_audio
        WHERE ju.test_session = ? AND ju.section = 'listening'
        GROUP BY al.tipe_part
    ");
    $stmt_list->bind_param("s", $test_session);
    $stmt_list->execute();
    $list_result = $stmt_list->get_result();

    $list_scores = [];
    while ($row = $list_result->fetch_assoc()) {
        $accuracy = $row['total_questions'] > 0 ? round(($row['correct_answers'] / $row['total_questions']) * 100) : 0;
        $list_scores[] = "Part {$row['tipe_part']}: {$accuracy}% ({$row['correct_answers']}/{$row['total_questions']})";
    }
    $listening_analysis = "Listening Breakdown: " . implode(", ", $list_scores);
} catch (Exception $e) {
    $listening_analysis = "Listening breakdown unavailable.";
}

// 2. Prepare Data for AI
$listening_score = $test_data['listening_score'];
$structure_score = $test_data['structure_score'];
$reading_score = $test_data['reading_score'];
$total_score = $test_data['total_score'];

// Determine weak areas (simple logic for now)
$scores = [
    'Listening' => $listening_score,
    'Structure' => $structure_score,
    'Reading' => $reading_score
];
asort($scores); // Sort lowest first
$weakest_section = array_key_first($scores);

// 3. Get Active API Settings
$active_api = getSiteSetting('active_ai_api', '');
if (!$active_api) {
    echo json_encode(['success' => false, 'error' => 'AI Service not configured']);
    exit;
}

$api_data = json_decode(getSiteSetting($active_api, ''), true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$model = $api_data['llm'] ?? '';

if (!$api_key || !$model) {
    echo json_encode(['success' => false, 'error' => 'AI API Key or Model missing']);
    exit;
}

// 4. Construct Prompt
$system_prompt = "You are an expert TOEFL tutor. Create a personalized 4-week study syllabus (total $meeting_hours hours) based on the student's test scores and specific weaknesses.
Respond ONLY with valid JSON. Do not include markdown formatting (like ```json).
JSON Structure:
{
    'analysis': 'Detailed analysis of strengths and weaknesses, specifically mentioning Structure Part A vs Part B performance if data is provided. (max 100 words).',
    'weeks': [
        {
            'week': 1,
            'theme': 'Focus area for the week',
            'activities': [
                {'day': 'Day 1', 'task': 'Specific task... (Time: X mins)'},
                {'day': 'Day 3', 'task': 'Specific task... (Time: X mins)'},
                {'day': 'Day 5', 'task': 'Specific task... (Time: X mins)'}
            ]
        },
        ... (up to week 4)
    ],
    'recommendations': ['Tip 1', 'Tip 2', 'Tip 3']
}";

$user_prompt = "Student Scores:
Listening: $listening_score (Scale 31-68)
Structure: $structure_score (Scale 31-68)
Reading: $reading_score (Scale 31-67)
Total: $total_score

Detailed Analysis:
$structure_analysis
$listening_analysis

Weakest Section: $weakest_section.
Target Duration: $meeting_hours hours total.

Please generate a personalized study plan to improve the score to 550+. Specifically address the weaknesses found in the breakdown.";

// 5. Call AI
try {
    $full_prompt = $system_prompt . "\n\n---\n\n" . $user_prompt;
    $ai_response_text = callAI($full_prompt, $api_data, 3000);
    $response = ['success' => true, 'data' => $ai_response_text];
} catch (Exception $e) {
    $response = ['success' => false, 'error' => $e->getMessage()];
}

if (!$response['success']) {
    echo json_encode(['success' => false, 'error' => 'AI Generation Failed: ' . $response['error']]);
    exit;
}

$ai_content = $response['data'];

// 6. Clean and Parse JSON
// Remove markdown code blocks if present
$ai_content = preg_replace('/^```json\s*|\s*```$/', '', trim($ai_content));
$ai_content = preg_replace('/^```\s*|\s*```$/', '', $ai_content);

$syllabus_json = json_decode($ai_content, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    // Fallback: try to extract JSON from text if mixed
    if (preg_match('/\{.*\}/s', $ai_content, $matches)) {
        $syllabus_json = json_decode($matches[0], true);
    }
}

if (!$syllabus_json) {
    echo json_encode(['success' => false, 'error' => 'Failed to parse AI response as JSON', 'raw_response' => $ai_content]);
    exit;
}

// 7. Save to Database
$syllabus_str = json_encode($syllabus_json);
$test_session = $test_data['test_session'];

$stmt = $conn->prepare("INSERT INTO user_syllabus (user_id, test_session, syllabus_content) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $user_id, $test_session, $syllabus_str);

if ($stmt->execute()) {
    $syllabus_id = $conn->insert_id;
    echo json_encode(['success' => true, 'syllabus_id' => $syllabus_id]);
} else {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
}
?>