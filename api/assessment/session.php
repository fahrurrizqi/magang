<?php
/**
 * API Endpoint: Get Session Details
 * GET /api/assessment/session/{id}
 * 
 * Response: { "success": true, "session": {...}, "questions": [...] }
 */

require_once '../../includes/config.php';
require_once '../../includes/settings.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get session ID from URL path
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$parts = explode('/', trim($path, '/'));
$session_id = (int)($parts[count($parts) - 1] ?? 0);

if (!$session_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Session ID required']);
    exit;
}

try {
    // Get session
    $stmt = $conn->prepare("SELECT gs.*, u.full_name 
        FROM generation_sessions gs 
        LEFT JOIN users u ON gs.created_by = u.id_user 
        WHERE gs.id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    $session = $stmt->get_result()->fetch_assoc();
    
    if (!$session) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Session not found']);
        exit;
    }
    
    // Get questions
    $result = $conn->query("SELECT * FROM generated_questions WHERE session_id = $session_id ORDER BY id");
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'session' => $session,
        'questions' => $questions,
        'stats' => [
            'total' => $session['total_generated'],
            'validated' => $session['validated_count'],
            'approved' => $session['approved_count']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
