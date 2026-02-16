<?php
/**
 * API Endpoint: Assessment Generate
 * POST /api/assessment/generate
 * 
 * Body: { "method": "template|passage|grammar|mmp|hybrid", "params": {...} }
 * Response: { "success": true, "questions": [...], "validation": {...} }
 */

require_once '../../includes/config.php';
require_once '../../includes/settings.php';
require_once '../../includes/assessment_engine/autoload.php';

// Set JSON response header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get request body
$input = json_decode(file_get_contents('php://input'), true);

$method = $input['method'] ?? 'template';
$params = $input['params'] ?? [];

try {
    $engine = new AssessmentEngine($conn);
    $questions = [];
    $session_id = null;
    
    switch ($method) {
        case 'template':
            $result = $engine->generateFromTemplate(
                $params['template_id'] ?? null,
                $params['count'] ?? 1,
                $params
            );
            $questions = $result['questions'] ?? [];
            break;
            
        case 'passage':
            // Generate multiple question types from passage
            $passage = $params['passage'] ?? '';
            $questionTypes = $params['question_types'] ?? ['main_idea'];
            $questions = [];
            foreach ($questionTypes as $type) {
                $typeResult = $engine->generateFromPassage($passage, $type, 1);
                if (!empty($typeResult['questions'])) {
                    $questions = array_merge($questions, $typeResult['questions']);
                }
            }
            $result = ['questions' => $questions];
            break;
            
        case 'grammar':
            $result = $engine->generateFromGrammarRule(
                $params['grammar_rule_id'] ?? null,
                $params['count'] ?? 1
            );
            $questions = $result['questions'] ?? [];
            break;
            
        case 'mmp':
            $refId = $params['reference_question_id'] ?? 0;
            if ($refId) {
                $result = $engine->generateWithMMP($refId, $params['variations'] ?? 3);
                $questions = $result['questions'] ?? [];
            } else {
                $questions = [];
            }
            break;
            
        case 'hybrid':
            $result = $engine->generateHybrid($params);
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
            $questions = [];
    }
    
    if (!empty($questions)) {
        
        // Run validation
        $validation_results = [];
        foreach ($questions as &$q) {
            $validation = $engine->validateQuestion($q);
            $validation_results[$q['id'] ?? 0] = $validation;
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'questions' => $questions,
            'session_id' => $session_id,
            'validation' => $validation_results
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message'] ?? 'Generation failed'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
