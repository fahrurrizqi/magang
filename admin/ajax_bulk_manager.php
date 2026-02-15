<?php
/**
 * AJAX Handler for Bulk Question Manager
 * 
 * Handles all AJAX requests for bulk operations including:
 * - Statistics retrieval
 * - Question filtering and listing
 * - Soft delete, permanent delete, restore
 * - Backup creation and management
 * - File cleanup operations
 * - Activity logs
 * 
 * @author System
 * @version 1.0.0
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/BulkQuestionManager.php';

// Start session and check authentication
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

header('Content-Type: application/json');

// Get action from request
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Initialize manager
$manager = new BulkQuestionManager();

// Get current user ID
$userId = $_SESSION['user_id'] ?? null;

try {
    switch ($action) {
        case 'get_stats':
            handleGetStats($manager);
            break;
            
        case 'get_questions':
            handleGetQuestions($manager);
            break;
            
        case 'soft_delete':
            handleSoftDelete($manager, $userId);
            break;
            
        case 'permanent_delete':
            handlePermanentDelete($manager, $userId);
            break;
            
        case 'restore':
            handleRestore($manager, $userId);
            break;
            
        case 'backup':
            handleBackup($manager, $userId);
            break;
            
        case 'get_trash':
            handleGetTrash($manager);
            break;
            
        case 'get_file_stats':
            handleGetFileStats($manager);
            break;
            
        case 'cleanup_files':
            handleCleanupFiles($manager, $userId);
            break;
            
        case 'get_logs':
            handleGetLogs($manager);
            break;
            
        case 'get_backups':
            handleGetBackups($manager);
            break;
            
        case 'restore_backup':
            handleRestoreBackup($manager, $userId);
            break;
            
        case 'export':
            handleExport($manager);
            break;
            
        case 'get_total_count':
            handleGetTotalCount($manager);
            break;
            
        case 'get_trash_count':
            handleGetTrashCount($manager);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action: ' . $action]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Get dashboard statistics
 */
function handleGetStats(BulkQuestionManager $manager): void
{
    $stats = $manager->getStatistics();
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}

/**
 * Get filtered question list
 */
function handleGetQuestions(BulkQuestionManager $manager): void
{
    $section = $_GET['section'] ?? null;
    $difficulty = $_GET['difficulty'] ?? null;
    $dateStart = $_GET['date_start'] ?? null;
    $dateEnd = $_GET['date_end'] ?? null;
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    
    $dateRange = null;
    if ($dateStart && $dateEnd) {
        $dateRange = [$dateStart, $dateEnd];
    }
    
    $questions = $manager->getQuestionsByFilter($section, $difficulty, $dateRange, $limit, $offset);
    
    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'count' => count($questions)
    ]);
}

/**
 * Handle soft delete (move to trash)
 */
function handleSoftDelete(BulkQuestionManager $manager, ?int $userId): void
{
    $questionIds = json_decode($_POST['question_ids'] ?? '[]', true);
    $section = $_POST['section'] ?? '';
    
    if (empty($questionIds) || !is_array($questionIds)) {
        echo json_encode(['success' => false, 'error' => 'No questions selected']);
        return;
    }
    
    if (empty($section) || !in_array($section, ['structure', 'reading', 'listening'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid section']);
        return;
    }
    
    $result = $manager->softDelete($questionIds, $section, $userId);
    
    echo json_encode([
        'success' => $result['success'] > 0,
        'message' => "Moved {$result['success']} question(s) to trash",
        'details' => $result
    ]);
}

/**
 * Handle permanent delete
 */
function handlePermanentDelete(BulkQuestionManager $manager, ?int $userId): void
{
    $questionIds = json_decode($_POST['question_ids'] ?? '[]', true);
    $section = $_POST['section'] ?? '';
    $createBackup = filter_var($_POST['create_backup'] ?? true, FILTER_VALIDATE_BOOLEAN);
    
    if (empty($questionIds) || !is_array($questionIds)) {
        echo json_encode(['success' => false, 'error' => 'No questions selected']);
        return;
    }
    
    if (empty($section) || !in_array($section, ['structure', 'reading', 'listening'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid section']);
        return;
    }
    
    $result = $manager->permanentDelete($questionIds, $section, $userId, $createBackup);
    
    echo json_encode([
        'success' => $result['success'] > 0,
        'message' => "Permanently deleted {$result['success']} question(s)",
        'backup_file' => $result['backup_file'],
        'details' => $result
    ]);
}

/**
 * Handle restore from trash
 */
function handleRestore(BulkQuestionManager $manager, ?int $userId): void
{
    $trashIds = json_decode($_POST['trash_ids'] ?? '[]', true);
    
    if (empty($trashIds) || !is_array($trashIds)) {
        echo json_encode(['success' => false, 'error' => 'No items selected']);
        return;
    }
    
    $result = $manager->restoreFromTrash($trashIds, $userId);
    
    echo json_encode([
        'success' => $result['success'] > 0,
        'message' => "Restored {$result['success']} question(s)",
        'details' => $result
    ]);
}

/**
 * Handle backup creation
 */
function handleBackup(BulkQuestionManager $manager, ?int $userId): void
{
    $questionIds = json_decode($_POST['question_ids'] ?? '[]', true);
    $section = $_POST['section'] ?? '';
    
    if (empty($questionIds) || !is_array($questionIds)) {
        echo json_encode(['success' => false, 'error' => 'No questions selected']);
        return;
    }
    
    if (empty($section) || !in_array($section, ['structure', 'reading', 'listening'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid section']);
        return;
    }
    
    $result = $manager->createBackup($questionIds, $section, $userId);
    
    echo json_encode([
        'success' => $result['success'],
        'message' => $result['success'] 
            ? "Backup created with {$result['question_count']} questions" 
            : $result['error'],
        'backup_file' => $result['backup_file']
    ]);
}

/**
 * Get trash items
 */
function handleGetTrash(BulkQuestionManager $manager): void
{
    $section = $_GET['section'] ?? null;
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    
    $items = $manager->getTrashItems($section, $limit, $offset);
    
    echo json_encode([
        'success' => true,
        'items' => $items,
        'count' => count($items)
    ]);
}

/**
 * Get file statistics
 */
function handleGetFileStats(BulkQuestionManager $manager): void
{
    $stats = $manager->getFileStatistics();
    
    echo json_encode([
        'success' => true,
        'stats' => $stats
    ]);
}

/**
 * Handle orphaned file cleanup
 */
function handleCleanupFiles(BulkQuestionManager $manager, ?int $userId): void
{
    $type = $_POST['file_type'] ?? 'audio';
    
    if (!in_array($type, ['audio', 'image', 'document'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid file type']);
        return;
    }
    
    $result = $manager->cleanupOrphanedFiles($type, $userId);
    
    $freedMB = round($result['freed_space'] / 1024 / 1024, 2);
    
    echo json_encode([
        'success' => $result['success'] > 0 || $result['failed'] === 0,
        'message' => "Cleaned {$result['success']} file(s), freed {$freedMB} MB",
        'details' => $result
    ]);
}

/**
 * Get operation logs
 */
function handleGetLogs(BulkQuestionManager $manager): void
{
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    $operationType = $_GET['operation_type'] ?? null;
    
    $logs = $manager->getOperationLogs($limit, $offset, $operationType);
    
    echo json_encode([
        'success' => true,
        'logs' => $logs,
        'count' => count($logs)
    ]);
}

/**
 * Get backups list
 */
function handleGetBackups(BulkQuestionManager $manager): void
{
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    
    $backups = $manager->getBackups($limit, $offset);
    
    echo json_encode([
        'success' => true,
        'backups' => $backups,
        'count' => count($backups)
    ]);
}

/**
 * Handle restore from backup file
 */
function handleRestoreBackup(BulkQuestionManager $manager, ?int $userId): void
{
    $backupId = intval($_POST['backup_id'] ?? 0);
    
    if (!$backupId) {
        echo json_encode(['success' => false, 'error' => 'Invalid backup ID']);
        return;
    }
    
    $result = $manager->restoreFromBackup($backupId, $userId);
    
    echo json_encode([
        'success' => $result['success'] > 0,
        'message' => "Restored {$result['success']} question(s) from backup",
        'details' => $result
    ]);
}

/**
 * Handle export questions
 */
function handleExport(BulkQuestionManager $manager): void
{
    $questionIds = json_decode($_POST['question_ids'] ?? '[]', true);
    $section = $_POST['section'] ?? '';
    
    if (empty($section) || !in_array($section, ['structure', 'reading', 'listening'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid section']);
        return;
    }
    
    $result = $manager->exportQuestions($questionIds, $section);
    
    echo json_encode([
        'success' => $result['success'],
        'message' => $result['success'] 
            ? "Exported {$result['count']} questions" 
            : $result['error'],
        'file' => $result['file']
    ]);
}

/**
 * Get total count for pagination
 */
function handleGetTotalCount(BulkQuestionManager $manager): void
{
    $section = $_GET['section'] ?? null;
    $difficulty = $_GET['difficulty'] ?? null;
    
    $count = $manager->getTotalCount($section, $difficulty);
    
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
}

/**
 * Get trash count for pagination
 */
function handleGetTrashCount(BulkQuestionManager $manager): void
{
    $section = $_GET['section'] ?? null;
    
    $count = $manager->getTrashCount($section);
    
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
}
