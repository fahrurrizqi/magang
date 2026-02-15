<?php
/**
 * AJAX Handler for Reference Questions
 * 
 * CRUD operations for reference questions management
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/ReferenceQuestionHelper.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            handleAdd();
            break;
            
        case 'update':
            handleUpdate();
            break;
            
        case 'delete':
            handleDelete();
            break;
            
        case 'get':
            handleGet();
            break;
            
        case 'list':
            handleList();
            break;
            
        case 'stats':
            handleStats();
            break;
            
        case 'bulk_import':
            handleBulkImport();
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Add a new reference question
 */
function handleAdd()
{
    $data = [
        'test_source' => $_POST['test_source'] ?? '',
        'section' => $_POST['section'] ?? '',
        'part' => $_POST['part'] ?? '',
        'question_number' => intval($_POST['question_number'] ?? 0),
        'question_text' => $_POST['question_text'] ?? '',
        'options' => json_decode($_POST['options'] ?? '{}', true),
        'correct_answer' => strtoupper($_POST['correct_answer'] ?? ''),
        'passage_text' => $_POST['passage_text'] ?? null,
        'audio_script' => $_POST['audio_script'] ?? null,
        'difficulty_level' => $_POST['difficulty_level'] ?? 'medium',
        'skill_taxonomy' => $_POST['skill_taxonomy'] ?? null,
        'explanation' => $_POST['explanation'] ?? null
    ];
    
    // Validate required fields
    if (empty($data['test_source']) || empty($data['section']) || empty($data['part'])) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        return;
    }
    
    if (empty($data['question_text']) || empty($data['correct_answer'])) {
        echo json_encode(['success' => false, 'error' => 'Question text and correct answer are required']);
        return;
    }
    
    $id = ReferenceQuestionHelper::add($data);
    
    if ($id) {
        echo json_encode(['success' => true, 'id' => $id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to add question']);
    }
}

/**
 * Update an existing reference question
 */
function handleUpdate()
{
    $id = intval($_POST['id'] ?? 0);
    
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Invalid question ID']);
        return;
    }
    
    $data = [
        'test_source' => $_POST['test_source'] ?? '',
        'section' => $_POST['section'] ?? '',
        'part' => $_POST['part'] ?? '',
        'question_number' => intval($_POST['question_number'] ?? 0),
        'question_text' => $_POST['question_text'] ?? '',
        'options' => json_decode($_POST['options'] ?? '{}', true),
        'correct_answer' => strtoupper($_POST['correct_answer'] ?? ''),
        'passage_text' => $_POST['passage_text'] ?? null,
        'audio_script' => $_POST['audio_script'] ?? null,
        'difficulty_level' => $_POST['difficulty_level'] ?? 'medium',
        'skill_taxonomy' => $_POST['skill_taxonomy'] ?? null,
        'explanation' => $_POST['explanation'] ?? null
    ];
    
    $result = ReferenceQuestionHelper::update($id, $data);
    
    echo json_encode(['success' => $result]);
}

/**
 * Delete a reference question
 */
function handleDelete()
{
    $id = intval($_POST['id'] ?? 0);
    
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Invalid question ID']);
        return;
    }
    
    $result = ReferenceQuestionHelper::delete($id);
    
    echo json_encode(['success' => $result]);
}

/**
 * Get a single reference question
 */
function handleGet()
{
    $id = intval($_GET['id'] ?? 0);
    
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Invalid question ID']);
        return;
    }
    
    $question = ReferenceQuestionHelper::getById($id);
    
    if ($question) {
        echo json_encode(['success' => true, 'question' => $question]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Question not found']);
    }
}

/**
 * List reference questions with filters
 */
function handleList()
{
    $section = $_GET['section'] ?? null;
    $part = $_GET['part'] ?? null;
    $testSource = $_GET['test_source'] ?? null;
    $limit = intval($_GET['limit'] ?? 10);
    
    $questions = ReferenceQuestionHelper::getQuestions($section, $part, $limit, $testSource);
    
    echo json_encode(['success' => true, 'questions' => $questions]);
}

/**
 * Get statistics
 */
function handleStats()
{
    $stats = ReferenceQuestionHelper::getStats();
    echo json_encode(['success' => true, 'stats' => $stats]);
}

/**
 * Bulk import questions
 */
function handleBulkImport()
{
    $questionsJson = $_POST['questions'] ?? '';
    
    if (empty($questionsJson)) {
        echo json_encode(['success' => false, 'error' => 'No questions provided']);
        return;
    }
    
    $questions = json_decode($questionsJson, true);
    
    if (!is_array($questions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid JSON format']);
        return;
    }
    
    $results = ReferenceQuestionHelper::bulkInsert($questions);
    
    echo json_encode([
        'success' => true,
        'imported' => $results['success'],
        'errors' => $results['errors']
    ]);
}
