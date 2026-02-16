<?php
/**
 * AJAX Endpoint: Assessment Generation
 * Handles question generation requests from the admin panel
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/assessment_engine/autoload.php';

// Set JSON response header
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if tables exist
$tables_exist = $conn->query("SHOW TABLES LIKE 'generation_sessions'")->num_rows > 0;
if (!$tables_exist) {
    echo json_encode(['success' => false, 'message' => 'Database tables not found. Please run migration.']);
    exit;
}

$method = $_POST['method'] ?? 'template';

try {
    $engine = new AssessmentEngine($conn);
    
    $questions = [];
    $session_id = null;
    
    switch ($method) {
        case 'template':
            $template_id = (int)($_POST['template_id'] ?? 0);
            $count = (int)($_POST['count'] ?? 1);
            $difficulty = $_POST['difficulty'] ?? null;
            $cognitive_level = $_POST['cognitive_level'] ?? null;
            $section = $_POST['section'] ?? 'reading';
            
            $result = $engine->generateFromTemplate(
                $template_id ?: null,
                $count,
                [
                    'section' => $section,
                    'difficulty' => $difficulty,
                    'cognitive_level' => $cognitive_level
                ]
            );
            $questions = $result['questions'] ?? [];
            break;
            
        case 'passage':
            $passage = $_POST['passage'] ?? '';
            $question_types = $_POST['question_types'] ?? ['main_idea'];
            $count_per_type = (int)($_POST['count_per_type'] ?? 1);
            
            $questions = [];
            foreach ($question_types as $type) {
                $result = $engine->generateFromPassage($passage, $type, $count_per_type);
                if (!empty($result['questions'])) {
                    $questions = array_merge($questions, $result['questions']);
                }
            }
            break;
            
        case 'grammar':
            $grammar_rule_id = (int)($_POST['grammar_rule_id'] ?? 0);
            $count = (int)($_POST['count'] ?? 1);
            
            $result = $engine->generateFromGrammarRule(
                $grammar_rule_id ?: null,
                $count
            );
            $questions = $result['questions'] ?? [];
            break;
            
        case 'mmp':
            $ref_id = (int)($_POST['reference_question_id'] ?? 0);
            $variations = (int)($_POST['variations'] ?? 3);
            
            if ($ref_id) {
                $result = $engine->generateWithMMP($ref_id, $variations);
                $questions = $result['questions'] ?? [];
            }
            break;
            
        case 'hybrid':
            $config = [
                'template' => [
                    'id' => (int)($_POST['template_id'] ?? 0) ?: null,
                    'count' => (int)($_POST['template_count'] ?? 1),
                    'params' => ['section' => $_POST['section'] ?? 'reading']
                ],
                'grammar' => [
                    'id' => (int)($_POST['grammar_rule_id'] ?? 0) ?: null,
                    'count' => (int)($_POST['grammar_count'] ?? 1)
                ]
            ];
            
            $result = $engine->generateHybrid($config);
            $questions = [];
            if (isset($result['results'])) {
                foreach ($result['results'] as $methodResult) {
                    if (!empty($methodResult['questions'])) {
                        $questions = array_merge($questions, $methodResult['questions']);
                    }
                }
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid generation method']);
            exit;
    }
    
    if (!empty($questions)) {
        // Run validation on generated questions
        $validation_results = [];
        foreach ($questions as &$q) {
            $validation = $engine->validateQuestion($q);
            $validation_results[$q['id']] = $validation;
            $q['validation'] = $validation;
        }
        
        echo json_encode([
            'success' => true,
            'questions' => $questions,
            'session_id' => $session_id,
            'validation' => $validation_results
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $result['message'] ?? 'No questions generated'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
