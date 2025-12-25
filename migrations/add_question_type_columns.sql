-- Migration: Add question_type columns for Micro-Skills Taxonomy
-- Created: 2025-12-25
-- Purpose: Enable granular weakness analysis for Listening and Reading sections

-- Add question_type column to soal_listening
ALTER TABLE `soal_listening` 
ADD COLUMN `question_type` VARCHAR(50) DEFAULT NULL 
COMMENT 'Micro-skill category: main_idea, detail_question, inference, etc.'
AFTER `difficulty`;

-- Add question_type column to soal_reading  
ALTER TABLE `soal_reading`
ADD COLUMN `question_type` VARCHAR(50) DEFAULT NULL
COMMENT 'Micro-skill category: main_idea, stated_detail, vocabulary_context, etc.'
AFTER `difficulty`;

-- Create indexes for performance optimization
CREATE INDEX idx_listening_qtype ON soal_listening(question_type);
CREATE INDEX idx_reading_qtype ON soal_reading(question_type);

-- Verify the changes
DESCRIBE soal_listening;
DESCRIBE soal_reading;

-- Sample update queries (for manual tagging reference)
-- UPDATE soal_listening SET question_type = 'main_idea' WHERE id_soal = 179;
-- UPDATE soal_listening SET question_type = 'detail_question' WHERE id_soal = 180;
-- UPDATE soal_reading SET question_type = 'vocabulary_context' WHERE pertanyaan LIKE '%closest in meaning%';
