-- Migration: Create ai_question_drafts table
-- Description: Creates the draft table for AI-generated TOEFL ITP questions
-- Phase: 1 - Database Table Creation
-- Date: 2026-02-15

-- Create the ai_question_drafts table
CREATE TABLE IF NOT EXISTS ai_question_drafts (
    id INT NOT NULL AUTO_INCREMENT,
    section ENUM('structure', 'reading', 'listening') NOT NULL,
    part VARCHAR(10) NOT NULL DEFAULT 'default',
    question_data JSON NOT NULL,
    context_id INT NULL,
    fingerprint VARCHAR(64) NOT NULL,
    originality_score DECIMAL(5,2) NULL,
    difficulty_score DECIMAL(5,2) NULL,
    fidelity_score DECIMAL(5,2) NULL,
    plagiarism_flags JSON NULL,
    ai_provider VARCHAR(50) NULL,
    model_used VARCHAR(100) NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    imported_at TIMESTAMP NULL,
    status ENUM('draft', 'imported', 'discarded') NOT NULL DEFAULT 'draft',
    PRIMARY KEY (id),
    KEY idx_section_part (section, part),
    KEY idx_fingerprint (fingerprint),
    KEY idx_status (status),
    KEY idx_created_by (created_by),
    KEY idx_context_id (context_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
