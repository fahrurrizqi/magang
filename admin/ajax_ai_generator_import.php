<?php
/**
 * AJAX Handler: AI Generator Pro - Import Drafts to Production
 * 
 * Imports drafts to production tables:
 * - Accepts POST with: draft_ids (array)
 * - Moves questions from ai_question_drafts to appropriate production table:
 *   - structure -> soal_structure
 *   - reading -> soal_reading
 *   - listening -> soal_listening
 * - Updates draft status to 'imported' and sets imported_at timestamp
 * - Returns JSON with: success, imported_count, errors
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

// Get JSON input (supports both JSON body and form data)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$draft_ids = $input['draft_ids'] ?? [];

// Validate input
if (empty($draft_ids) || !is_array($draft_ids)) {
    echo json_encode(['success' => false, 'error' => 'No draft IDs provided.']);
    exit();
}

// Sanitize draft IDs
$draft_ids = array_map('intval', $draft_ids);
$draft_ids = array_filter($draft_ids, fn($id) => $id > 0);

if (empty($draft_ids)) {
    echo json_encode(['success' => false, 'error' => 'Invalid draft IDs.']);
    exit();
}

// Fetch drafts from database
$placeholders = implode(',', array_fill(0, count($draft_ids), '?'));
$types = str_repeat('i', count($draft_ids));

$query = "
    SELECT 
        id,
        section,
        part,
        question_data,
        context_id,
        fingerprint,
        status
    FROM ai_question_drafts
    WHERE id IN ($placeholders) AND status = 'draft'
";

$stmt = $conn->prepare($query);
bindDynamicParams($stmt, $types, $draft_ids);
$stmt->execute();
$result = $stmt->get_result();

$drafts = [];
while ($row = $result->fetch_assoc()) {
    $drafts[] = $row;
}
$stmt->close();

if (empty($drafts)) {
    echo json_encode(['success' => false, 'error' => 'No valid drafts found to import.']);
    exit();
}

// Process imports
$imported_count = 0;
$errors = [];
$imported_ids = [];

foreach ($drafts as $draft) {
    $draft_id = (int) $draft['id'];
    $section = $draft['section'];
    $part = $draft['part'];
    $context_id = $draft['context_id'];
    $questionData = json_decode($draft['question_data'], true);

    try {
        // Import to appropriate production table
        switch ($section) {
            case 'structure':
                $importResult = importToStructure($questionData, $part);
                break;
            case 'reading':
                if (!$context_id) {
                    throw new Exception('Reading questions require a passage context_id.');
                }
                $importResult = importToReading($questionData, $context_id);
                break;
            case 'listening':
                if (!$context_id) {
                    throw new Exception('Listening questions require an audio context_id.');
                }
                $importResult = importToListening($questionData, $context_id);
                break;
            default:
                throw new Exception("Unknown section: $section");
        }

        if ($importResult['success']) {
            // Update draft status to 'imported'
            $updateStmt = $conn->prepare("
                UPDATE ai_question_drafts 
                SET status = 'imported', imported_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->bind_param("i", $draft_id);
            $updateStmt->execute();
            $updateStmt->close();

            $imported_count++;
            $imported_ids[] = $draft_id;
        } else {
            $errors[] = [
                'draft_id' => $draft_id,
                'error' => $importResult['error']
            ];
        }

    } catch (Exception $e) {
        $errors[] = [
            'draft_id' => $draft_id,
            'error' => $e->getMessage()
        ];
    }
}

echo json_encode([
    'success' => true,
    'imported_count' => $imported_count,
    'failed_count' => count($errors),
    'imported_ids' => $imported_ids,
    'errors' => $errors
]);

/**
 * Import question to soal_structure table
 */
function importToStructure($questionData, $part)
{
    global $conn;

    $pertanyaan = $questionData['pertanyaan'] ?? $questionData['question'] ?? '';
    $opsi_a = $questionData['opsi_a'] ?? $questionData['option_a'] ?? '';
    $opsi_b = $questionData['opsi_b'] ?? $questionData['option_b'] ?? '';
    $opsi_c = $questionData['opsi_c'] ?? $questionData['option_c'] ?? '';
    $opsi_d = $questionData['opsi_d'] ?? $questionData['option_d'] ?? '';
    $jawaban_benar = $questionData['jawaban_benar'] ?? $questionData['correct_answer'] ?? '';
    $pembahasan = $questionData['pembahasan'] ?? '';

    // Get next nomor_soal
    $result = $conn->query("SELECT MAX(nomor_soal) as max_num FROM soal_structure");
    $row = $result->fetch_assoc();
    $next_num = ($row['max_num'] ?? 0) + 1;

    $stmt = $conn->prepare("
        INSERT INTO soal_structure 
        (pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, part, difficulty, nomor_soal, pembahasan) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'medium', ?, ?)
    ");

    $stmt->bind_param(
        "sssssssis",
        $pertanyaan,
        $opsi_a,
        $opsi_b,
        $opsi_c,
        $opsi_d,
        $jawaban_benar,
        $part,
        $next_num,
        $pembahasan
    );

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'insert_id' => $conn->insert_id];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'error' => $error];
    }
}

/**
 * Import question to soal_reading table
 */
function importToReading($questionData, $passage_id)
{
    global $conn;

    $pertanyaan = $questionData['pertanyaan'] ?? $questionData['question'] ?? '';
    $opsi_a = $questionData['opsi_a'] ?? $questionData['option_a'] ?? '';
    $opsi_b = $questionData['opsi_b'] ?? $questionData['option_b'] ?? '';
    $opsi_c = $questionData['opsi_c'] ?? $questionData['option_c'] ?? '';
    $opsi_d = $questionData['opsi_d'] ?? $questionData['option_d'] ?? '';
    $jawaban_benar = $questionData['jawaban_benar'] ?? $questionData['correct_answer'] ?? '';
    $pembahasan = $questionData['pembahasan'] ?? '';

    $stmt = $conn->prepare("
        INSERT INTO soal_reading 
        (id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, pembahasan) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'medium', ?)
    ");

    $stmt->bind_param(
        "isssssss",
        $passage_id,
        $pertanyaan,
        $opsi_a,
        $opsi_b,
        $opsi_c,
        $opsi_d,
        $jawaban_benar,
        $pembahasan
    );

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'insert_id' => $conn->insert_id];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'error' => $error];
    }
}

/**
 * Import question to soal_listening table
 */
function importToListening($questionData, $audio_id)
{
    global $conn;

    $pertanyaan = $questionData['pertanyaan'] ?? $questionData['question'] ?? '';
    $opsi_a = $questionData['opsi_a'] ?? $questionData['option_a'] ?? '';
    $opsi_b = $questionData['opsi_b'] ?? $questionData['option_b'] ?? '';
    $opsi_c = $questionData['opsi_c'] ?? $questionData['option_c'] ?? '';
    $opsi_d = $questionData['opsi_d'] ?? $questionData['option_d'] ?? '';
    $jawaban_benar = $questionData['jawaban_benar'] ?? $questionData['correct_answer'] ?? '';
    $pembahasan = $questionData['pembahasan'] ?? '';

    $stmt = $conn->prepare("
        INSERT INTO soal_listening 
        (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, pembahasan) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'medium', ?)
    ");

    $stmt->bind_param(
        "isssssss",
        $audio_id,
        $pertanyaan,
        $opsi_a,
        $opsi_b,
        $opsi_c,
        $opsi_d,
        $jawaban_benar,
        $pembahasan
    );

    if ($stmt->execute()) {
        $stmt->close();
        return ['success' => true, 'insert_id' => $conn->insert_id];
    } else {
        $error = $stmt->error;
        $stmt->close();
        return ['success' => false, 'error' => $error];
    }
}

function bindDynamicParams(mysqli_stmt $stmt, string $types, array $values): void
{
    $params = [$types];
    foreach ($values as $k => $v) {
        $params[] = &$values[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $params);
}
