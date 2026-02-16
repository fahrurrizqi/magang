<?php
/**
 * AJAX Handler for Questions Factory
 *
 * Operations for the AI Question Factory pipeline:
 * - analyze
 * - generate
 * - list_drafts
 * - approve
 * - reject
 * - publish
 * - stats
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/QuestionFactoryHelper.php';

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
        case 'analyze':
            handleAnalyze();
            break;

        case 'generate':
            handleGenerate();
            break;

        case 'list_drafts':
            handleListDrafts();
            break;

        case 'approve':
            handleApprove();
            break;

        case 'reject':
            handleReject();
            break;

        case 'publish':
            handlePublish();
            break;

        case 'stats':
            handleStats();
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => sanitizeExceptionMessage($e)]);
}

/**
 * Get request parameter from POST/GET.
 */
function reqParam($key, $default = null)
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

/**
 * Require a non-empty parameter.
 */
function requireParam($key, $label = null)
{
    $value = reqParam($key, null);
    if ($value === null || (is_string($value) && trim($value) === '')) {
        $name = $label ?: $key;
        throw new Exception("Missing required parameter: {$name}");
    }
    return is_string($value) ? trim($value) : $value;
}

/**
 * Sanitize exception messages so we don't leak raw DB errors.
 */
function sanitizeExceptionMessage(Exception $e)
{
    $msg = $e->getMessage();

    // Strip common raw DB details.
    if (stripos($msg, 'Failed to save draft:') !== false) {
        return 'Failed to save draft';
    }
    if (stripos($msg, 'You have an error in your SQL syntax') !== false || stripos($msg, 'mysqli') !== false) {
        return 'Database operation failed';
    }
    if (stripos($msg, 'Duplicate entry') !== false) {
        return 'Database constraint violation';
    }

    // Keep descriptive, non-sensitive messages.
    return $msg ?: 'Server error';
}

/**
 * Validate allowed values.
 */
function assertIn($value, $allowed, $label)
{
    if ($value === null || $value === '') {
        return;
    }
    if (!in_array($value, $allowed, true)) {
        $allowedStr = implode(', ', $allowed);
        throw new Exception("Invalid {$label}. Allowed: {$allowedStr}");
    }
}

/**
 * Action: analyze
 * Input: section, part (optional)
 * Output: { success: true, blueprint: {...} }
 */
function handleAnalyze()
{
    $section = requireParam('section');
    $part = reqParam('part', null);
    $part = is_string($part) ? trim($part) : $part;

    assertIn($section, ['structure', 'reading', 'listening'], 'section');

    $blueprint = QuestionFactoryHelper::analyzeBlueprint($section, $part ?: null);

    echo json_encode(['success' => true, 'blueprint' => $blueprint]);
}

/**
 * Action: generate
 * Input: section, part, count, difficulty, skill_focus (optional)
 * Output: { success: true, results: {...} }
 */
function handleGenerate()
{
    $section = requireParam('section');
    $part = requireParam('part');
    $countRaw = reqParam('count', 5);
    $difficulty = reqParam('difficulty', 'medium');
    $skillFocus = reqParam('skill_focus', null);

    $section = is_string($section) ? trim($section) : $section;
    $part = is_string($part) ? trim($part) : $part;
    $difficulty = is_string($difficulty) ? trim($difficulty) : $difficulty;
    $skillFocus = is_string($skillFocus) ? trim($skillFocus) : $skillFocus;

    assertIn($section, ['structure', 'reading', 'listening'], 'section');
    assertIn($difficulty, ['easy', 'medium', 'hard'], 'difficulty');

    $count = intval($countRaw);
    if ($count < 1 || $count > 50) {
        throw new Exception('Invalid count. Must be between 1 and 50');
    }

    $options = ['difficulty' => $difficulty];
    if (!empty($skillFocus)) {
        $options['skill_focus'] = $skillFocus;
    }

    $results = QuestionFactoryHelper::runPipeline($section, $part, $count, $options);

    // Ensure we don't leak raw DB errors inside pipeline 'errors'.
    if (isset($results['errors']) && is_array($results['errors'])) {
        $sanitized = [];
        foreach ($results['errors'] as $err) {
            if ($err instanceof Exception) {
                $sanitized[] = sanitizeExceptionMessage($err);
            } else {
                $sanitized[] = sanitizeErrorString((string)$err);
            }
        }
        $results['errors'] = $sanitized;
    }

    echo json_encode(['success' => true, 'results' => $results]);
}

/**
 * Sanitize error strings (non-exception) from pipeline.
 */
function sanitizeErrorString($msg)
{
    $msg = trim((string)$msg);
    if ($msg === '') {
        return 'Error';
    }

    // Reuse exception sanitizer heuristics.
    if (stripos($msg, 'Failed to save draft:') !== false) {
        return 'Failed to save draft';
    }
    if (stripos($msg, 'mysqli') !== false || stripos($msg, 'SQLSTATE') !== false || stripos($msg, 'Duplicate entry') !== false) {
        return 'Database operation failed';
    }

    return $msg;
}

/**
 * Action: list_drafts
 * Input: section (optional), status (optional), part (optional), limit (optional)
 * Output: { success: true, drafts: [...] }
 */
function handleListDrafts()
{
    $filters = [];

    $section = reqParam('section', null);
    $status = reqParam('status', null);
    $part = reqParam('part', null);
    $limitRaw = reqParam('limit', null);

    $section = is_string($section) ? trim($section) : $section;
    $status = is_string($status) ? trim($status) : $status;
    $part = is_string($part) ? trim($part) : $part;

    if (!empty($section)) {
        assertIn($section, ['structure', 'reading', 'listening'], 'section');
        $filters['section'] = $section;
    }

    if (!empty($status)) {
        assertIn($status, ['pending', 'approved', 'rejected', 'published'], 'status');
        $filters['status'] = $status;
    }

    if (!empty($part)) {
        $filters['part'] = $part;
    }

    if ($limitRaw !== null && $limitRaw !== '') {
        $limit = intval($limitRaw);
        if ($limit < 1 || $limit > 200) {
            throw new Exception('Invalid limit. Must be between 1 and 200');
        }
        $filters['limit'] = $limit;
    }

    $drafts = QuestionFactoryHelper::getDrafts($filters);

    echo json_encode(['success' => true, 'drafts' => $drafts]);
}

/**
 * Action: approve
 * Input: draft_id
 * Output: { success: true }
 */
function handleApprove()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $ok = QuestionFactoryHelper::updateDraftStatus($draftId, 'approved');
    if (!$ok) {
        throw new Exception('Failed to approve draft');
    }

    echo json_encode(['success' => true]);
}

/**
 * Action: reject
 * Input: draft_id, reason (optional)
 * Output: { success: true }
 */
function handleReject()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $reason = reqParam('reason', null);
    $reason = is_string($reason) ? trim($reason) : $reason;
    if ($reason !== null && $reason !== '' && strlen($reason) > 500) {
        throw new Exception('Invalid reason. Max length is 500 characters');
    }

    $ok = QuestionFactoryHelper::updateDraftStatus($draftId, 'rejected', ($reason !== '' ? $reason : null));
    if (!$ok) {
        throw new Exception('Failed to reject draft');
    }

    echo json_encode(['success' => true]);
}

/**
 * Action: publish
 * Input: draft_id
 * Output: { success: true, production_id: X }
 */
function handlePublish()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $productionId = QuestionFactoryHelper::publishQuestion($draftId);
    if (!$productionId) {
        throw new Exception('Publish failed');
    }

    echo json_encode(['success' => true, 'production_id' => $productionId]);
}

/**
 * Action: stats
 * Output: { success: true, stats: {...} }
 */
function handleStats()
{
    $stats = QuestionFactoryHelper::getStats();
    echo json_encode(['success' => true, 'stats' => $stats]);
}
