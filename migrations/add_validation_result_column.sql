-- Migration: Add validation_result column to ai_question_drafts
-- Created: 2026-02-17
-- Purpose: Fix missing column in existing deployments

ALTER TABLE `ai_question_drafts` 
ADD COLUMN `validation_result` JSON DEFAULT NULL COMMENT 'Plagiarism + validation metadata' AFTER `quality_scores`;
