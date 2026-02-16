<?php
/**
 * AJAX Handler: AI Generator Pro - List Draft Questions
 * 
 * Lists draft questions with:
 * - Accepts GET with: section, status (default 'draft'), page, per_page
 * - Returns paginated list from ai_question_drafts with question_data decoded
 * - Includes pagination metadata
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Custom error handler to return JSON
set_exception_handler(function($e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
});

// Authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Check if required tables exist
$tablesExist = $conn->query("SHOW TABLES LIKE 'ai_question_drafts'");
if ($tablesExist->num_rows === 0) {
    echo json_encode([
        'success' => false, 
        'error' => 'Database tables not set up. Please run the migration first.',
        'migration_required' => true
    ]);
    exit();
}

// Get and validate input parameters
$section = isset($_GET['section']) ? $_GET['section'] : null;
$status = isset($_GET['status']) ? $_GET['status'] : 'draft';
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? max(1, min(100, (int) $_GET['per_page'])) : 20;
$context_id = isset($_GET['context_id']) ? (int) $_GET['context_id'] : null;

// Validate status
$validStatuses = ['draft', 'imported', 'discarded'];
if (!in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status. Must be: draft, imported, or discarded.']);
    exit();
}

// Validate section if provided
$validSections = ['structure', 'reading', 'listening'];
if ($section !== null && !in_array($section, $validSections)) {
    echo json_encode(['success' => false, 'error' => 'Invalid section. Must be: structure, reading, or listening.']);
    exit();
}

// Calculate offset
$offset = ($page - 1) * $per_page;

// Build query with filters
$whereConditions = ["status = ?"];
$bindTypes = "s";
$bindValues = [$status];

if ($section !== null) {
    $whereConditions[] = "section = ?";
    $bindTypes .= "s";
    $bindValues[] = $section;
}

if ($context_id !== null) {
    $whereConditions[] = "context_id = ?";
    $bindTypes .= "i";
    $bindValues[] = $context_id;
}

$whereClause = implode(" AND ", $whereConditions);

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM ai_question_drafts WHERE $whereClause";
$stmt = $conn->prepare($countQuery);
$stmt->bind_param($bindTypes, ...$bindValues);
$stmt->execute();
$countResult = $stmt->get_result();
$totalRecords = $countResult->fetch_assoc()['total'];
$stmt->close();

// Calculate pagination metadata
$totalPages = ceil($totalRecords / $per_page);

// Get paginated results
$query = "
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
    WHERE $whereClause
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
";

// Add limit and offset to bind parameters
$bindTypes .= "ii";
$bindValues[] = $per_page;
$bindValues[] = $offset;

$stmt = $conn->prepare($query);
$stmt->bind_param($bindTypes, ...$bindValues);
$stmt->execute();
$result = $stmt->get_result();

$drafts = [];
while ($row = $result->fetch_assoc()) {
    // Decode question_data JSON
    $questionData = json_decode($row['question_data'], true);
    
    // Decode plagiarism_flags JSON
    $plagiarismFlags = json_decode($row['plagiarism_flags'], true);
    
    // Build draft object
    $draft = [
        'id' => (int) $row['id'],
        'section' => $row['section'],
        'part' => $row['part'],
        'question_data' => $questionData,
        'context_id' => $row['context_id'] ? (int) $row['context_id'] : null,
        'fingerprint' => $row['fingerprint'],
        'quality_scores' => [
            'originality' => (float) $row['originality_score'],
            'difficulty' => (float) $row['difficulty_score'],
            'fidelity' => (float) $row['fidelity_score']
        ],
        'plagiarism_flags' => $plagiarismFlags,
        'ai_provider' => $row['ai_provider'],
        'model_used' => $row['model_used'],
        'created_by' => (int) $row['created_by'],
        'created_at' => $row['created_at'],
        'imported_at' => $row['imported_at'],
        'status' => $row['status']
    ];
    
    // Add question preview for list view
    $draft['question_preview'] = substr($questionData['pertanyaan'] ?? $questionData['question'] ?? '', 0, 150);
    
    $drafts[] = $draft;
}
$stmt->close();

// Build pagination metadata
$pagination = [
    'current_page' => $page,
    'per_page' => $per_page,
    'total_records' => (int) $totalRecords,
    'total_pages' => $totalPages,
    'has_previous' => $page > 1,
    'has_next' => $page < $totalPages,
    'previous_page' => $page > 1 ? $page - 1 : null,
    'next_page' => $page < $totalPages ? $page + 1 : null
];

// Build summary statistics
$statsQuery = "
    SELECT 
        section,
        status,
        COUNT(*) as count,
        AVG(originality_score) as avg_originality,
        AVG(difficulty_score) as avg_difficulty,
        AVG(fidelity_score) as avg_fidelity
    FROM ai_question_drafts
    GROUP BY section, status
";

$statsResult = $conn->query($statsQuery);
$statistics = [];
while ($statRow = $statsResult->fetch_assoc()) {
    $statistics[] = [
        'section' => $statRow['section'],
        'status' => $statRow['status'],
        'count' => (int) $statRow['count'],
        'avg_originality' => round((float) $statRow['avg_originality'], 2),
        'avg_difficulty' => round((float) $statRow['avg_difficulty'], 2),
        'avg_fidelity' => round((float) $statRow['avg_fidelity'], 2)
    ];
}

echo json_encode([
    'success' => true,
    'drafts' => $drafts,
    'pagination' => $pagination,
    'statistics' => $statistics,
    'filters' => [
        'section' => $section,
        'status' => $status,
        'context_id' => $context_id
    ]
]);
?>