-- Migration: Create ai_question_drafts table
-- Created: 2026-02-16
-- Purpose: Store AI-generated question drafts using JSON payloads

CREATE TABLE IF NOT EXISTS `ai_question_drafts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `section` ENUM('structure','reading','listening') NOT NULL,
    `part` VARCHAR(50) NOT NULL,
    `question_data` JSON NOT NULL COMMENT 'Full question payload as JSON',
    `fingerprint` CHAR(64) DEFAULT NULL COMMENT 'SHA-256 fingerprint for dedupe',
    `status` ENUM('pending','approved','rejected','published') NOT NULL DEFAULT 'pending',
    `quality_scores` JSON DEFAULT NULL COMMENT '{"originality":..,"difficulty":..,"fidelity":..,"overall":..,"tier":..}',
    `validation_result` JSON DEFAULT NULL COMMENT 'Plagiarism + validation metadata',
    `rejection_reason` VARCHAR(500) DEFAULT NULL,
    `published_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_fingerprint` (`fingerprint`),
    KEY `idx_section_status` (`section`, `status`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI-generated question drafts';
