<?php
/**
 * Bulk Question Manager Helper Class
 * 
 * Provides comprehensive bulk operations for question management
 * including soft delete, restore, backup, and file cleanup.
 * 
 * @author System
 * @version 1.0.0
 */

require_once __DIR__ . '/config.php';

class BulkQuestionManager
{
    /** @var mysqli Database connection */
    private $conn;
    
    /** @var string Backup directory path */
    private $backupDir;
    
    /** @var array Section to table mapping */
    private $sectionTables = [
        'structure' => 'soal_structure',
        'reading' => 'soal_reading',
        'listening' => 'soal_listening'
    ];
    
    /** @var array Related tables for each section */
    private $relatedTables = [
        'reading' => ['teks_bacaan' => 'id_teks'],
        'listening' => ['audio_listening' => 'id_audio']
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        global $conn;
        $this->conn = $conn;
        $this->backupDir = __DIR__ . '/../uploads/backups/';
        
        // Ensure backup directory exists
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }

    /**
     * Get statistics for dashboard
     * 
     * @return array Statistics per section
     */
    public function getStatistics(): array
    {
        $stats = [
            'sections' => [],
            'total' => 0,
            'trash' => 0,
            'files' => $this->getFileStatistics()
        ];
        
        foreach ($this->sectionTables as $section => $table) {
            $count = $this->getCount($table);
            $stats['sections'][$section] = [
                'total' => $count,
                'table' => $table
            ];
            $stats['total'] += $count;
        }
        
        // Get trash count
        $result = $this->conn->query("SELECT COUNT(*) as count FROM question_trash WHERE is_restored = 0");
        $stats['trash'] = $result->fetch_assoc()['count'] ?? 0;
        
        // Get difficulty breakdown
        $stats['difficulty'] = $this->getDifficultyBreakdown();
        
        return $stats;
    }

    /**
     * Get count from table
     * 
     * @param string $table Table name
     * @return int Count
     */
    private function getCount(string $table): int
    {
        $result = $this->conn->query("SELECT COUNT(*) as count FROM `$table`");
        return $result->fetch_assoc()['count'] ?? 0;
    }

    /**
     * Get difficulty breakdown per section
     * 
     * @return array Difficulty stats
     */
    private function getDifficultyBreakdown(): array
    {
        $breakdown = [];
        
        foreach ($this->sectionTables as $section => $table) {
            $result = $this->conn->query("
                SELECT 
                    COALESCE(difficulty, 'medium') as difficulty,
                    COUNT(*) as count
                FROM `$table`
                GROUP BY difficulty
            ");
            
            $breakdown[$section] = [];
            while ($row = $result->fetch_assoc()) {
                $breakdown[$section][$row['difficulty']] = $row['count'];
            }
        }
        
        return $breakdown;
    }

    /**
     * Get questions by filter
     * 
     * @param string|null $section Section filter
     * @param string|null $difficulty Difficulty filter
     * @param array|null $dateRange Date range [start, end]
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @return array Filtered questions
     */
    public function getQuestionsByFilter(
        ?string $section = null,
        ?string $difficulty = null,
        ?array $dateRange = null,
        int $limit = 50,
        int $offset = 0
    ): array {
        $questions = [];
        
        $sections = $section ? [$section] : array_keys($this->sectionTables);
        
        foreach ($sections as $sec) {
            $table = $this->sectionTables[$sec];
            $whereClauses = [];
            $params = [];
            $types = '';
            
            if ($difficulty) {
                $whereClauses[] = "difficulty = ?";
                $params[] = $difficulty;
                $types .= 's';
            }
            
            if ($dateRange && count($dateRange) === 2) {
                $whereClauses[] = "created_at BETWEEN ? AND ?";
                $params[] = $dateRange[0] . ' 00:00:00';
                $params[] = $dateRange[1] . ' 23:59:59';
                $types .= 'ss';
            }
            
            $whereClause = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
            
            $query = "SELECT *, '$sec' as section FROM `$table` $whereClause ORDER BY id_soal LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            $types .= 'ii';
            
            $stmt = $this->conn->prepare($query);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $row['section'] = $sec;
                $questions[] = $row;
            }
        }
        
        return $questions;
    }

    /**
     * Soft delete questions - move to trash
     * 
     * @param array $questionIds Question IDs to delete
     * @param string $section Section type
     * @param int|null $userId User performing the action
     * @return array Result with success count and errors
     */
    public function softDelete(array $questionIds, string $section, ?int $userId = null): array
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
            'trash_ids' => []
        ];
        
        if (!isset($this->sectionTables[$section])) {
            $result['errors'][] = "Invalid section: $section";
            return $result;
        }
        
        $table = $this->sectionTables[$section];
        
        foreach ($questionIds as $id) {
            $id = (int)$id;
            
            // Get question data
            $stmt = $this->conn->prepare("SELECT * FROM `$table` WHERE id_soal = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $question = $stmt->get_result()->fetch_assoc();
            
            if (!$question) {
                $result['failed']++;
                $result['errors'][] = "Question ID $id not found in $section";
                continue;
            }
            
            // Insert into trash
            $questionJson = json_encode($question);
            $stmt = $this->conn->prepare("
                INSERT INTO question_trash (original_id, section, question_data, deleted_by)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param('issi', $id, $section, $questionJson, $userId);
            
            if ($stmt->execute()) {
                $trashId = $this->conn->insert_id;
                
                // Delete from original table
                $deleteStmt = $this->conn->prepare("DELETE FROM `$table` WHERE id_soal = ?");
                $deleteStmt->bind_param('i', $id);
                
                if ($deleteStmt->execute()) {
                    $result['success']++;
                    $result['trash_ids'][] = $trashId;
                } else {
                    // Rollback trash insert
                    $this->conn->query("DELETE FROM question_trash WHERE id = $trashId");
                    $result['failed']++;
                    $result['errors'][] = "Failed to delete question ID $id: " . $deleteStmt->error;
                }
            } else {
                $result['failed']++;
                $result['errors'][] = "Failed to move question ID $id to trash: " . $stmt->error;
            }
        }
        
        // Log operation
        $this->logOperation('soft_delete', $section, $result['success'], $questionIds, $userId);
        
        return $result;
    }

    /**
     * Permanent delete questions
     * 
     * @param array $questionIds Question IDs to delete
     * @param string $section Section type
     * @param int|null $userId User performing the action
     * @param bool $createBackup Create backup before deletion
     * @return array Result with success count and errors
     */
    public function permanentDelete(
        array $questionIds,
        string $section,
        ?int $userId = null,
        bool $createBackup = true
    ): array {
        $result = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
            'backup_file' => null
        ];
        
        if (!isset($this->sectionTables[$section])) {
            $result['errors'][] = "Invalid section: $section";
            return $result;
        }
        
        // Create backup if requested
        if ($createBackup && !empty($questionIds)) {
            $backupResult = $this->createBackup($questionIds, $section, $userId);
            $result['backup_file'] = $backupResult['backup_file'] ?? null;
        }
        
        $table = $this->sectionTables[$section];
        
        foreach ($questionIds as $id) {
            $id = (int)$id;
            
            // Check for related data
            $this->cleanupRelatedData($id, $section);
            
            // Delete question
            $stmt = $this->conn->prepare("DELETE FROM `$table` WHERE id_soal = ?");
            $stmt->bind_param('i', $id);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $result['success']++;
            } else {
                $result['failed']++;
                $result['errors'][] = "Failed to delete question ID $id";
            }
        }
        
        // Log operation
        $this->logOperation('permanent_delete', $section, $result['success'], $questionIds, $userId, $result['backup_file']);
        
        return $result;
    }

    /**
     * Cleanup related data when deleting questions
     * 
     * @param int $questionId Question ID
     * @param string $section Section type
     */
    private function cleanupRelatedData(int $questionId, string $section): void
    {
        // Delete user answers for this question
        $stmt = $this->conn->prepare("DELETE FROM jawaban_user WHERE id_soal = ? AND section = ?");
        $stmt->bind_param('is', $questionId, $section);
        $stmt->execute();
    }

    /**
     * Restore questions from trash
     * 
     * @param array $trashIds Trash IDs to restore
     * @param int|null $userId User performing the action
     * @return array Result with success count and errors
     */
    public function restoreFromTrash(array $trashIds, ?int $userId = null): array
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        foreach ($trashIds as $trashId) {
            $trashId = (int)$trashId;
            
            // Get trash item
            $stmt = $this->conn->prepare("SELECT * FROM question_trash WHERE id = ? AND is_restored = 0");
            $stmt->bind_param('i', $trashId);
            $stmt->execute();
            $trashItem = $stmt->get_result()->fetch_assoc();
            
            if (!$trashItem) {
                $result['failed']++;
                $result['errors'][] = "Trash item ID $trashId not found or already restored";
                continue;
            }
            
            $section = $trashItem['section'];
            $table = $this->sectionTables[$section];
            $questionData = json_decode($trashItem['question_data'], true);
            
            // Restore to original table
            $columns = array_keys($questionData);
            $values = array_values($questionData);
            $placeholders = str_repeat('?,', count($values) - 1) . '?';
            
            $columnList = '`' . implode('`, `', $columns) . '`';
            $query = "INSERT INTO `$table` ($columnList) VALUES ($placeholders)";
            
            $stmt = $this->conn->prepare($query);
            
            // Build type string
            $types = '';
            foreach ($values as $value) {
                if (is_int($value)) $types .= 'i';
                elseif (is_float($value)) $types .= 'd';
                else $types .= 's';
            }
            
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                // Mark as restored
                $updateStmt = $this->conn->prepare("
                    UPDATE question_trash 
                    SET is_restored = 1, restored_at = NOW(), restored_by = ? 
                    WHERE id = ?
                ");
                $updateStmt->bind_param('ii', $userId, $trashId);
                $updateStmt->execute();
                
                $result['success']++;
            } else {
                $result['failed']++;
                $result['errors'][] = "Failed to restore trash item ID $trashId: " . $stmt->error;
            }
        }
        
        // Log operation
        $this->logOperation('restore', 'all', $result['success'], $trashIds, $userId);
        
        return $result;
    }

    /**
     * Create backup of questions
     * 
     * @param array $questionIds Question IDs to backup
     * @param string $section Section type
     * @param int|null $userId User creating backup
     * @return array Result with backup file path
     */
    public function createBackup(array $questionIds, string $section, ?int $userId = null): array
    {
        $result = [
            'success' => false,
            'backup_file' => null,
            'question_count' => 0,
            'error' => null
        ];
        
        if (!isset($this->sectionTables[$section])) {
            $result['error'] = "Invalid section: $section";
            return $result;
        }
        
        $table = $this->sectionTables[$section];
        $questions = [];
        
        foreach ($questionIds as $id) {
            $id = (int)$id;
            $stmt = $this->conn->prepare("SELECT * FROM `$table` WHERE id_soal = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $question = $stmt->get_result()->fetch_assoc();
            
            if ($question) {
                $questions[] = $question;
            }
        }
        
        if (empty($questions)) {
            $result['error'] = "No questions found to backup";
            return $result;
        }
        
        // Create backup file
        $timestamp = date('Y-m-d_His');
        $filename = "backup_{$section}_{$timestamp}_" . uniqid() . '.json';
        $filepath = $this->backupDir . $filename;
        
        $backupData = [
            'metadata' => [
                'section' => $section,
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $userId,
                'question_count' => count($questions),
                'question_ids' => $questionIds
            ],
            'questions' => $questions
        ];
        
        if (file_put_contents($filepath, json_encode($backupData, JSON_PRETTY_PRINT))) {
            $fileSize = filesize($filepath);
            
            // Log to database
            $backupName = "Backup $section " . date('Y-m-d H:i:s');
            $questionIdsJson = json_encode($questionIds);
            $stmt = $this->conn->prepare("
                INSERT INTO bulk_backups (backup_type, section, backup_name, backup_file, file_size, question_count, question_ids, created_by)
                VALUES ('manual', ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param('sssisis', $section, $backupName, $filepath, $fileSize, $backupData['metadata']['question_count'], $questionIdsJson, $userId);
            $stmt->execute();
            
            $result['success'] = true;
            $result['backup_file'] = $filepath;
            $result['question_count'] = count($questions);
        } else {
            $result['error'] = "Failed to create backup file";
        }
        
        return $result;
    }

    /**
     * Get trash items
     * 
     * @param string|null $section Filter by section
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @return array Trash items
     */
    public function getTrashItems(?string $section = null, int $limit = 50, int $offset = 0): array
    {
        $items = [];
        
        $whereClause = "WHERE is_restored = 0";
        if ($section) {
            $whereClause .= " AND section = ?";
        }
        
        $query = "
            SELECT t.*, u.username as deleted_by_name
            FROM question_trash t
            LEFT JOIN users u ON t.deleted_by = u.id
            $whereClause
            ORDER BY t.deleted_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->conn->prepare($query);
        
        if ($section) {
            $stmt->bind_param('sii', $section, $limit, $offset);
        } else {
            $stmt->bind_param('ii', $limit, $offset);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['question_data'] = json_decode($row['question_data'], true);
            $items[] = $row;
        }
        
        return $items;
    }

    /**
     * Get file statistics
     * 
     * @return array File statistics
     */
    public function getFileStatistics(): array
    {
        $stats = [
            'audio' => [
                'total' => 0,
                'size' => 0,
                'orphaned' => 0,
                'orphaned_size' => 0
            ],
            'total_size' => 0,
            'orphaned_total' => 0
        ];
        
        // Get audio files stats
        $result = $this->conn->query("SELECT COUNT(*) as count FROM audio_listening");
        $stats['audio']['total'] = $result->fetch_assoc()['count'] ?? 0;
        
        // Calculate audio directory size
        $audioDir = __DIR__ . '/../uploads/audio/';
        if (is_dir($audioDir)) {
            $stats['audio']['size'] = $this->getDirectorySize($audioDir);
        }
        
        // Check for orphaned audio files
        $orphanedFiles = $this->findOrphanedFiles('audio');
        $stats['audio']['orphaned'] = count($orphanedFiles);
        $stats['audio']['orphaned_size'] = array_sum(array_column($orphanedFiles, 'size'));
        
        $stats['orphaned_total'] = $stats['audio']['orphaned'];
        $stats['total_size'] = $stats['audio']['size'];
        
        return $stats;
    }

    /**
     * Get directory size recursively
     * 
     * @param string $dir Directory path
     * @return int Size in bytes
     */
    private function getDirectorySize(string $dir): int
    {
        $size = 0;
        
        if (!is_dir($dir)) {
            return 0;
        }
        
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }

    /**
     * Find orphaned files (files not referenced in database)
     * 
     * @param string $type File type (audio, image, document)
     * @return array Orphaned files list
     */
    public function findOrphanedFiles(string $type = 'audio'): array
    {
        $orphaned = [];
        
        if ($type === 'audio') {
            $audioDir = __DIR__ . '/../uploads/audio/';
            
            if (!is_dir($audioDir)) {
                return $orphaned;
            }
            
            // Get all audio files from database
            $dbFiles = [];
            $result = $this->conn->query("SELECT file_path FROM audio_listening WHERE file_path IS NOT NULL");
            while ($row = $result->fetch_assoc()) {
                $dbFiles[] = basename($row['file_path']);
            }
            
            // Check physical files
            foreach (glob($audioDir . '*') as $file) {
                if (is_file($file)) {
                    $filename = basename($file);
                    if (!in_array($filename, $dbFiles)) {
                        $orphaned[] = [
                            'path' => $file,
                            'filename' => $filename,
                            'size' => filesize($file),
                            'modified' => filemtime($file)
                        ];
                    }
                }
            }
        }
        
        return $orphaned;
    }

    /**
     * Cleanup orphaned files
     * 
     * @param string $type File type to cleanup
     * @param int|null $userId User performing cleanup
     * @return array Cleanup result
     */
    public function cleanupOrphanedFiles(string $type = 'audio', ?int $userId = null): array
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'freed_space' => 0,
            'errors' => []
        ];
        
        $orphanedFiles = $this->findOrphanedFiles($type);
        
        foreach ($orphanedFiles as $file) {
            if (unlink($file['path'])) {
                $result['success']++;
                $result['freed_space'] += $file['size'];
                
                // Log cleanup
                $stmt = $this->conn->prepare("
                    INSERT INTO file_cleanup_log (file_type, file_path, file_size, cleaned_by)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->bind_param('ssii', $type, $file['path'], $file['size'], $userId);
                $stmt->execute();
            } else {
                $result['failed']++;
                $result['errors'][] = "Failed to delete: " . $file['filename'];
            }
        }
        
        // Log operation
        $this->logOperation('cleanup', 'all', $result['success'], [], $userId, null, $result['freed_space']);
        
        return $result;
    }

    /**
     * Log bulk operation
     * 
     * @param string $operation Operation type
     * @param string $section Section affected
     * @param int $affectedCount Number of items affected
     * @param array $affectedIds Affected item IDs
     * @param int|null $userId User performing operation
     * @param string|null $backupFile Backup file path if created
     * @param int|null $additionalData Additional data (e.g., freed space)
     */
    public function logOperation(
        string $operation,
        string $section,
        int $affectedCount,
        array $affectedIds = [],
        ?int $userId = null,
        ?string $backupFile = null,
        ?int $additionalData = null
    ): void {
        $affectedIdsJson = json_encode($affectedIds);
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $details = null;
        if ($additionalData !== null) {
            $details = json_encode(['additional_data' => $additionalData]);
        }
        
        $stmt = $this->conn->prepare("
            INSERT INTO bulk_operation_logs 
            (operation_type, section, affected_count, affected_ids, operation_details, backup_file, performed_by, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            'ssisssiss',
            $operation,
            $section,
            $affectedCount,
            $affectedIdsJson,
            $details,
            $backupFile,
            $userId,
            $ipAddress,
            $userAgent
        );
        
        $stmt->execute();
    }

    /**
     * Get operation logs
     * 
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @param string|null $operationType Filter by operation type
     * @return array Operation logs
     */
    public function getOperationLogs(int $limit = 50, int $offset = 0, ?string $operationType = null): array
    {
        $logs = [];
        
        $whereClause = '';
        if ($operationType) {
            $whereClause = "WHERE operation_type = ?";
        }
        
        $query = "
            SELECT l.*, u.username as performed_by_name
            FROM bulk_operation_logs l
            LEFT JOIN users u ON l.performed_by = u.id
            $whereClause
            ORDER BY l.performed_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->conn->prepare($query);
        
        if ($operationType) {
            $stmt->bind_param('sii', $operationType, $limit, $offset);
        } else {
            $stmt->bind_param('ii', $limit, $offset);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['affected_ids'] = json_decode($row['affected_ids'], true);
            $row['operation_details'] = json_decode($row['operation_details'], true);
            $logs[] = $row;
        }
        
        return $logs;
    }

    /**
     * Get backups list
     * 
     * @param int $limit Limit results
     * @param int $offset Offset for pagination
     * @return array Backups list
     */
    public function getBackups(int $limit = 50, int $offset = 0): array
    {
        $backups = [];
        
        $query = "
            SELECT b.*, u.username as created_by_name
            FROM bulk_backups b
            LEFT JOIN users u ON b.created_by = u.id
            ORDER BY b.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param('ii', $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['question_ids'] = json_decode($row['question_ids'], true);
            $backups[] = $row;
        }
        
        return $backups;
    }

    /**
     * Restore from backup file
     * 
     * @param int $backupId Backup ID
     * @param int|null $userId User performing restore
     * @return array Restore result
     */
    public function restoreFromBackup(int $backupId, ?int $userId = null): array
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        // Get backup info
        $stmt = $this->conn->prepare("SELECT * FROM bulk_backups WHERE id = ?");
        $stmt->bind_param('i', $backupId);
        $stmt->execute();
        $backup = $stmt->get_result()->fetch_assoc();
        
        if (!$backup) {
            $result['errors'][] = "Backup not found";
            return $result;
        }
        
        if (!file_exists($backup['backup_file'])) {
            $result['errors'][] = "Backup file not found";
            return $result;
        }
        
        $backupData = json_decode(file_get_contents($backup['backup_file']), true);
        
        if (!isset($backupData['questions'])) {
            $result['errors'][] = "Invalid backup file format";
            return $result;
        }
        
        $section = $backup['section'];
        $table = $this->sectionTables[$section];
        
        foreach ($backupData['questions'] as $question) {
            $columns = array_keys($question);
            $values = array_values($question);
            $placeholders = str_repeat('?,', count($values) - 1) . '?';
            
            $columnList = '`' . implode('`, `', $columns) . '`';
            $query = "INSERT INTO `$table` ($columnList) VALUES ($placeholders) 
                      ON DUPLICATE KEY UPDATE id_soal = VALUES(id_soal)";
            
            $stmt = $this->conn->prepare($query);
            
            $types = '';
            foreach ($values as $value) {
                if (is_int($value)) $types .= 'i';
                elseif (is_float($value)) $types .= 'd';
                else $types .= 's';
            }
            
            $stmt->bind_param($types, ...$values);
            
            if ($stmt->execute()) {
                $result['success']++;
            } else {
                $result['failed']++;
                $result['errors'][] = "Failed to restore question ID " . ($question['id_soal'] ?? 'unknown');
            }
        }
        
        // Update backup record
        $stmt = $this->conn->prepare("
            UPDATE bulk_backups 
            SET is_restored = 1, restored_at = NOW(), restored_by = ? 
            WHERE id = ?
        ");
        $stmt->bind_param('ii', $userId, $backupId);
        $stmt->execute();
        
        // Log operation
        $this->logOperation('restore', $section, $result['success'], [], $userId, $backup['backup_file']);
        
        return $result;
    }

    /**
     * Export questions to JSON
     * 
     * @param array $questionIds Question IDs to export
     * @param string $section Section type
     * @return array Export result with file path
     */
    public function exportQuestions(array $questionIds, string $section): array
    {
        $result = [
            'success' => false,
            'file' => null,
            'count' => 0,
            'error' => null
        ];
        
        if (!isset($this->sectionTables[$section])) {
            $result['error'] = "Invalid section: $section";
            return $result;
        }
        
        $questions = $this->getQuestionsByFilter($section, null, null, 10000, 0);
        
        // Filter by IDs if provided
        if (!empty($questionIds)) {
            $questions = array_filter($questions, function($q) use ($questionIds) {
                return in_array($q['id_soal'], $questionIds);
            });
        }
        
        if (empty($questions)) {
            $result['error'] = "No questions to export";
            return $result;
        }
        
        $timestamp = date('Y-m-d_His');
        $filename = "export_{$section}_{$timestamp}.json";
        $filepath = $this->backupDir . $filename;
        
        $exportData = [
            'metadata' => [
                'section' => $section,
                'exported_at' => date('Y-m-d H:i:s'),
                'count' => count($questions)
            ],
            'questions' => $questions
        ];
        
        if (file_put_contents($filepath, json_encode($exportData, JSON_PRETTY_PRINT))) {
            $result['success'] = true;
            $result['file'] = $filepath;
            $result['count'] = count($questions);
        } else {
            $result['error'] = "Failed to create export file";
        }
        
        return $result;
    }

    /**
     * Get total count for pagination
     * 
     * @param string|null $section Section filter
     * @param string|null $difficulty Difficulty filter
     * @return int Total count
     */
    public function getTotalCount(?string $section = null, ?string $difficulty = null): int
    {
        $total = 0;
        
        $sections = $section ? [$section] : array_keys($this->sectionTables);
        
        foreach ($sections as $sec) {
            $table = $this->sectionTables[$sec];
            $whereClause = '';
            
            if ($difficulty) {
                $whereClause = "WHERE difficulty = '$difficulty'";
            }
            
            $result = $this->conn->query("SELECT COUNT(*) as count FROM `$table` $whereClause");
            $total += $result->fetch_assoc()['count'] ?? 0;
        }
        
        return $total;
    }

    /**
     * Get trash count for pagination
     * 
     * @param string|null $section Section filter
     * @return int Trash count
     */
    public function getTrashCount(?string $section = null): int
    {
        $whereClause = "WHERE is_restored = 0";
        if ($section) {
            $whereClause .= " AND section = '$section'";
        }
        
        $result = $this->conn->query("SELECT COUNT(*) as count FROM question_trash $whereClause");
        return $result->fetch_assoc()['count'] ?? 0;
    }
}
