<?php
/**
 * AJAX Handler: AI Generator Pro - Discard Draft Questions
 * 
 * Discards draft questions:
 * - Accepts POST with: draft_ids (array)
 * - Updates status to 'discarded' in ai_question_drafts
 * - Returns JSON with: success, discarded_count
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

// Build placeholders for prepared statement
$placeholders = implode(',', array_fill(0, count($draft_ids), '?'));
$types = str_repeat('i', count($draft_ids));

// Update status to 'discarded' for specified drafts
// Only update drafts that are in 'draft' status (not already imported or discarded)
$query = "
    UPDATE ai_question_drafts 
    SET status = 'discarded' 
    WHERE id IN ($placeholders) AND status = 'draft'
";

$stmt = $conn->prepare($query);
bindDynamicParams($stmt, $types, $draft_ids);

if ($stmt->execute()) {
    $discarded_count = $stmt->affected_rows;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'discarded_count' => $discarded_count,
        'message' => "Successfully discarded $discarded_count draft(s)."
    ]);
} else {
    $error = $stmt->error;
    $stmt->close();

    echo json_encode([
        'success' => false,
        'error' => 'Failed to discard drafts: ' . $error
    ]);
}

function bindDynamicParams(mysqli_stmt $stmt, string $types, array $values): void
{
    $params = [$types];
    foreach ($values as $k => $v) {
        $params[] = &$values[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $params);
}
