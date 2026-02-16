-- Migration: Create reference_questions table
-- Description: Store reference questions extracted from PDF for AI generation
-- Created: 2026-02-15

CREATE TABLE IF NOT EXISTS reference_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_source VARCHAR(50) NOT NULL COMMENT 'practice_test_a or practice_test_b',
    section ENUM('listening', 'structure', 'reading') NOT NULL,
    part ENUM('a', 'b', 'c', 'structure', 'written_expression') NOT NULL,
    question_number INT NOT NULL,
    question_text TEXT NOT NULL,
    options JSON DEFAULT NULL COMMENT '{"A": "...", "B": "...", "C": "...", "D": "..."}',
    correct_answer CHAR(1) NOT NULL,
    passage_text TEXT DEFAULT NULL COMMENT 'For reading passages or context',
    audio_script TEXT DEFAULT NULL COMMENT 'For listening scripts',
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    skill_taxonomy VARCHAR(100) DEFAULT NULL COMMENT 'Grammar point or skill tested',
    explanation TEXT DEFAULT NULL COMMENT 'Explanation for correct answer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_section_part (section, part),
    INDEX idx_test_source (test_source),
    INDEX idx_difficulty (difficulty_level),
    UNIQUE KEY uk_test_question (test_source, section, part, question_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reference questions from PDF for AI generation';
