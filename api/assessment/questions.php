<?php
/**
 * API Endpoint: List Questions
 * GET /api/assessment/questions
 * 
 * Query params: status, section, method, page, limit
 * Response: { "success": true, "questions": [...], "pagination": {...} }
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

try {
    // Build query
    $where = [];
    $params = [];
    $types = '';
    
    $status = $_GET['status'] ?? '';
    $section = $_GET['section'] ?? '';
    $method = $_GET['method'] ?? '';
    
    if ($status) {
        $where[] = "validation_status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    if ($section) {
        $where[] = "section = ?";
        $params[] = $section;
        $types .= 's';
    }
    
    if ($method) {
        $where[] = "generation_method = ?";
        $params[] = $method;
        $types .= 's';
    }
    
    $where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '1=1';
    
    // Pagination
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    // Get total
    $count_sql = "SELECT COUNT(*) as total FROM generated_questions $where_clause";
    $stmt = $conn->prepare($count_sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total / $limit);
    
    // Get questions
    $sql = "SELECT * FROM generated_questions $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $total_pages
        ],
        'filters' => [
            'status' => $status,
            'section' => $section,
            'method' => $method
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
