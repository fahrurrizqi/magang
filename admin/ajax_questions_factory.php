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
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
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

        case 'get_draft':
            handleGetDraft();
            break;

        case 'validate':
            handleValidateDraft();
            break;

        case 'edit':
            handleEditDraft();
            break;

        case 'regenerate':
            handleRegenerateDraft();
            break;

        case 'approve':
            handleApprove();
            break;

        case 'approve_bulk':
            handleApproveBulk();
            break;

        case 'publish_bulk':
            handlePublishBulk();
            break;

        case 'delete_bulk':
            handleDeleteBulk();
            break;

        case 'reject':
            handleReject();
            break;

        case 'publish':
            handlePublish();
            break;

        case 'unpublish':
            handleUnpublish();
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
 * Action: get_draft
 * Input: draft_id
 * Output: { success: true, draft: {...} }
 */
function handleGetDraft()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $draft = QuestionFactoryHelper::getDraftById($draftId);
    if (!$draft) {
        throw new Exception('Draft not found');
    }

    echo json_encode(['success' => true, 'draft' => $draft]);
}

/**
 * Action: validate
 * Input: draft_id
 * Output: { success: true, draft_id: X, validation: {...}, rating: {...} }
 */
function handleValidateDraft()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $draft = QuestionFactoryHelper::getDraftById($draftId);
    if (!$draft) {
        throw new Exception('Draft not found');
    }

    $questionData = $draft['question_data'] ?? null;
    if (!is_array($questionData)) {
        throw new Exception('Draft has no question_data');
    }
    // Exclude itself from duplicate fingerprint checks.
    $questionData['_exclude_draft_id'] = $draftId;

    $validation = QuestionFactoryHelper::validateQuestion($questionData);
    $rating = QuestionFactoryHelper::rateQuestion($questionData, $validation);

    $ok = QuestionFactoryHelper::updateDraftPayload($draftId, $questionData, $validation, $rating);
    if (!$ok) {
        throw new Exception('Failed to update draft');
    }

    echo json_encode(['success' => true, 'draft_id' => $draftId, 'validation' => $validation, 'rating' => $rating]);
}

/**
 * Action: edit
 * Input: draft_id, question_data (JSON string)
 * Output: { success: true, draft_id: X }
 */
function handleEditDraft()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $questionJson = requireParam('question_data', 'question_data');
    if (!is_string($questionJson) || trim($questionJson) === '') {
        throw new Exception('Invalid question_data');
    }

    $questionData = json_decode($questionJson, true);
    if (!is_array($questionData)) {
        throw new Exception('question_data must be valid JSON');
    }

    $draft = QuestionFactoryHelper::getDraftById($draftId);
    if (!$draft) {
        throw new Exception('Draft not found');
    }

    // Preserve immutable routing fields unless explicitly provided.
    $existing = $draft['question_data'] ?? [];
    if (!isset($questionData['section']) && isset($existing['section'])) {
        $questionData['section'] = $existing['section'];
    }
    if (!isset($questionData['part']) && isset($existing['part'])) {
        $questionData['part'] = $existing['part'];
    }

    $questionData['_exclude_draft_id'] = $draftId;
    $validation = QuestionFactoryHelper::validateQuestion($questionData);
    $rating = QuestionFactoryHelper::rateQuestion($questionData, $validation);

    $ok = QuestionFactoryHelper::updateDraftPayload($draftId, $questionData, $validation, $rating);
    if (!$ok) {
        throw new Exception('Failed to update draft');
    }

    echo json_encode(['success' => true, 'draft_id' => $draftId, 'validation' => $validation, 'rating' => $rating]);
}

/**
 * Action: regenerate
 * Input: draft_id, difficulty (optional), skill_focus (optional)
 * Output: { success: true, new_draft_id: X }
 *
 * Note: Contextual IDs (passage_id, audio_id) are preserved from the source draft's question_data.
 */
function handleRegenerateDraft()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $draft = QuestionFactoryHelper::getDraftById($draftId);
    if (!$draft) {
        throw new Exception('Draft not found');
    }

    $qd = $draft['question_data'] ?? [];
    $section = (string)($draft['section'] ?? ($qd['section'] ?? 'structure'));
    $part = (string)($qd['part'] ?? ($draft['part'] ?? 'a'));

    $difficulty = reqParam('difficulty', null);
    $skillFocus = reqParam('skill_focus', null);
    $difficulty = is_string($difficulty) ? trim($difficulty) : null;
    $skillFocus = is_string($skillFocus) ? trim($skillFocus) : null;
    if ($difficulty) {
        assertIn($difficulty, ['easy', 'medium', 'hard'], 'difficulty');
    }

    $options = [];
    if ($difficulty) {
        $options['difficulty'] = $difficulty;
    }
    if ($skillFocus) {
        $options['skill_focus'] = $skillFocus;
    }

    // Preserve contextual IDs from the source draft's question_data
    if (isset($qd['passage_id'])) {
        $passageId = intval($qd['passage_id']);
        if ($passageId > 0) {
            $options['passage_id'] = $passageId;
        }
    }
    if (isset($qd['audio_id'])) {
        $audioId = intval($qd['audio_id']);
        if ($audioId > 0) {
            $options['audio_id'] = $audioId;
        }
    }

    $generated = QuestionFactoryHelper::generateQuestions($section, $part, 1, $options);
    if (empty($generated) || !is_array($generated)) {
        throw new Exception('Regeneration failed');
    }

    $q = $generated[0];
    $validation = QuestionFactoryHelper::validateQuestion($q);
    $rating = QuestionFactoryHelper::rateQuestion($q, $validation);

    // Save new draft regardless of pass/fail; pipeline normally only saves passed.
    // For safety, still save only if passes plagiarism.
    if (!($validation['passes'] ?? false)) {
        throw new Exception('Regenerated question failed validation');
    }
    $newDraftId = QuestionFactoryHelper::saveToDraft($q, $validation, $rating);
    if ($newDraftId <= 0) {
        throw new Exception('Failed to save regenerated draft');
    }

    echo json_encode(['success' => true, 'new_draft_id' => $newDraftId]);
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
 * Input: section, part, count, difficulty, skill_focus (optional), passage_id/id_teks (optional, reading only), audio_id/id_audio (optional, listening only)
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

    // Extract contextual IDs from request (section-specific)
    // Reading: accept passage_id or id_teks
    if ($section === 'reading') {
        $passageId = reqParam('passage_id', null);
        $passageId = (is_string($passageId) && trim($passageId) !== '') ? $passageId : reqParam('id_teks', null);
        $passageId = intval($passageId);
        if ($passageId > 0) {
            $options['passage_id'] = $passageId;
        }
    }
    // Listening: accept audio_id or id_audio
    if ($section === 'listening') {
        $audioId = reqParam('audio_id', null);
        $audioId = (is_string($audioId) && trim($audioId) !== '') ? $audioId : reqParam('id_audio', null);
        $audioId = intval($audioId);
        if ($audioId > 0) {
            $options['audio_id'] = $audioId;
        }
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
 * Action: approve_bulk
 * Input: draft_ids (array or comma-separated string)
 * Output: { success: true, count: X, requested: Y }
 */
function handleApproveBulk()
{
    $idsRaw = requireParam('draft_ids');
    
    $ids = [];
    if (is_array($idsRaw)) {
        $ids = $idsRaw;
    } elseif (is_string($idsRaw)) {
        // Handle comma-separated string
        $ids = explode(',', $idsRaw);
    }
    
    // Clean and validate IDs
    $validIds = [];
    foreach ($ids as $id) {
        $id = intval($id);
        if ($id > 0) {
            $validIds[] = $id;
        }
    }
    
    $validIds = array_unique($validIds);
    
    if (empty($validIds)) {
        throw new Exception('No valid draft IDs provided');
    }
    
    if (count($validIds) > 200) {
        throw new Exception('Batch size limit exceeded (max 200)');
    }
    
    $result = QuestionFactoryHelper::bulkApproveDrafts($validIds);

    echo json_encode([
        'success' => true, 
        'count' => $result['updated'], 
        'skipped' => $result['skipped'],
        'requested' => count($validIds)
    ]);
}

/**
 * Action: publish_bulk
 * Input: draft_ids (array or comma-separated string)
 * Output: { success: true, published: X, failed: Y, results: [...] }
 */
function handlePublishBulk()
{
    $idsRaw = requireParam('draft_ids');
    
    $ids = [];
    if (is_array($idsRaw)) {
        $ids = $idsRaw;
    } elseif (is_string($idsRaw)) {
        $ids = explode(',', $idsRaw);
    }
    
    $validIds = [];
    foreach ($ids as $id) {
        $id = intval($id);
        if ($id > 0) {
            $validIds[] = $id;
        }
    }
    
    $validIds = array_unique($validIds);
    
    if (empty($validIds)) {
        throw new Exception('No valid draft IDs provided');
    }
    
    if (count($validIds) > 200) {
        throw new Exception('Batch size limit exceeded (max 200)');
    }
    
    $results = [];
    $publishedCount = 0;
    $failedCount = 0;
    
    foreach ($validIds as $id) {
        try {
            // Check status first to avoid unnecessary exceptions if not approved
            $draft = QuestionFactoryHelper::getDraftById($id);
            if (!$draft || $draft['status'] !== 'approved') {
                $results[] = [
                    'id' => $id,
                    'success' => false,
                    'error' => 'Draft not found or not approved'
                ];
                $failedCount++;
                continue;
            }

            $productionId = QuestionFactoryHelper::publishQuestion($id);
            if ($productionId) {
                $results[] = [
                    'id' => $id,
                    'success' => true,
                    'production_id' => $productionId
                ];
                $publishedCount++;
            } else {
                throw new Exception('Publish returned no ID');
            }
        } catch (Exception $e) {
            $results[] = [
                'id' => $id,
                'success' => false,
                'error' => sanitizeExceptionMessage($e)
            ];
            $failedCount++;
        }
    }

    echo json_encode([
        'success' => true,
        'published' => $publishedCount,
        'failed' => $failedCount,
        'results' => $results
    ]);
}

/**
 * Action: delete_bulk
 * Input: draft_ids (array or comma-separated string)
 * Output: { success: true, deleted: X, failed: Y, results: [...] }
 */
function handleDeleteBulk()
{
    $idsRaw = requireParam('draft_ids');

    $ids = [];
    if (is_array($idsRaw)) {
        $ids = $idsRaw;
    } elseif (is_string($idsRaw)) {
        $ids = explode(',', $idsRaw);
    }

    $validIds = [];
    foreach ($ids as $id) {
        $id = intval($id);
        if ($id > 0) {
            $validIds[] = $id;
        }
    }

    $validIds = array_values(array_unique($validIds));

    if (empty($validIds)) {
        throw new Exception('No valid draft IDs provided');
    }

    if (count($validIds) > 200) {
        throw new Exception('Batch size limit exceeded (max 200)');
    }

    $results = QuestionFactoryHelper::bulkDeleteDrafts($validIds);

    echo json_encode([
        'success' => true,
        'deleted' => $results['deleted'] ?? 0,
        'failed' => $results['failed'] ?? 0,
        'results' => $results['results'] ?? [],
    ]);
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
 * Action: unpublish
 * Input: draft_id
 * Output: { success: true }
 */
function handleUnpublish()
{
    $draftId = intval(requireParam('draft_id'));
    if ($draftId <= 0) {
        throw new Exception('Invalid draft_id');
    }

    $ok = QuestionFactoryHelper::unpublishQuestion($draftId);
    if (!$ok) {
        throw new Exception('Unpublish failed');
    }

    echo json_encode(['success' => true]);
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
