-- =====================================================
-- Bulk Question & File Manager Tables Migration
-- Created: 2026-02-15
-- Description: Tables for soft delete, activity logging, and backups
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: question_trash
-- Purpose: Store soft-deleted questions for recovery
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `question_trash` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `original_id` int(11) NOT NULL COMMENT 'Original question ID from source table',
    `section` enum('structure','reading','listening') NOT NULL COMMENT 'Question section type',
    `question_data` json NOT NULL COMMENT 'Full question data as JSON',
    `deleted_by` int(11) DEFAULT NULL COMMENT 'User who deleted the question',
    `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `restored_at` timestamp NULL DEFAULT NULL,
    `restored_by` int(11) DEFAULT NULL,
    `is_restored` tinyint(1) DEFAULT 0,
    `backup_id` int(11) DEFAULT NULL COMMENT 'Reference to backup if created',
    PRIMARY KEY (`id`),
    KEY `idx_section` (`section`),
    KEY `idx_original_id` (`original_id`),
    KEY `idx_deleted_at` (`deleted_at`),
    KEY `idx_is_restored` (`is_restored`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Soft-deleted questions storage';

-- --------------------------------------------------------
-- Table: bulk_operation_logs
-- Purpose: Track all bulk operations for audit trail
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bulk_operation_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `operation_type` enum('soft_delete','permanent_delete','restore','backup','cleanup','export') NOT NULL,
    `section` enum('structure','reading','listening','all') NOT NULL DEFAULT 'all',
    `affected_count` int(11) NOT NULL DEFAULT 0,
    `affected_ids` text DEFAULT NULL COMMENT 'JSON array of affected question IDs',
    `operation_details` text DEFAULT NULL COMMENT 'Additional operation details',
    `backup_file` varchar(500) DEFAULT NULL COMMENT 'Path to backup file if created',
    `performed_by` int(11) DEFAULT NULL COMMENT 'User who performed the operation',
    `performed_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` varchar(500) DEFAULT NULL,
    `status` enum('success','partial','failed') DEFAULT 'success',
    `error_message` text DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_operation_type` (`operation_type`),
    KEY `idx_section` (`section`),
    KEY `idx_performed_at` (`performed_at`),
    KEY `idx_performed_by` (`performed_by`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Activity log for bulk operations';

-- --------------------------------------------------------
-- Table: bulk_backups
-- Purpose: Store backup metadata and file locations
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bulk_backups` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `backup_type` enum('auto','manual') NOT NULL DEFAULT 'manual',
    `section` enum('structure','reading','listening','all') NOT NULL DEFAULT 'all',
    `backup_name` varchar(255) NOT NULL,
    `backup_file` varchar(500) NOT NULL COMMENT 'Path to backup JSON file',
    `file_size` bigint(20) DEFAULT 0 COMMENT 'Backup file size in bytes',
    `question_count` int(11) NOT NULL DEFAULT 0,
    `question_ids` text DEFAULT NULL COMMENT 'JSON array of backed up question IDs',
    `created_by` int(11) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `expires_at` timestamp NULL DEFAULT NULL COMMENT 'Auto-delete after this date',
    `is_restored` tinyint(1) DEFAULT 0,
    `restored_at` timestamp NULL DEFAULT NULL,
    `restored_by` int(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_backup_type` (`backup_type`),
    KEY `idx_section` (`section`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Backup storage metadata';

-- --------------------------------------------------------
-- Table: file_cleanup_log
-- Purpose: Track orphaned file cleanup operations
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `file_cleanup_log` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `file_type` enum('audio','image','document') NOT NULL,
    `file_path` varchar(500) NOT NULL,
    `file_size` bigint(20) DEFAULT 0,
    `orphaned_reason` varchar(255) DEFAULT NULL COMMENT 'Why file was orphaned',
    `cleaned_by` int(11) DEFAULT NULL,
    `cleaned_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `was_backed_up` tinyint(1) DEFAULT 0,
    `backup_path` varchar(500) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_file_type` (`file_type`),
    KEY `idx_cleaned_at` (`cleaned_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Log of cleaned orphaned files';

COMMIT;
