-- Migration: Fix created_by column in ai_question_drafts
-- Created: 2026-02-17
-- Purpose: Make created_by nullable to support current codebase

ALTER TABLE `ai_question_drafts` 
MODIFY COLUMN `created_by` INT DEFAULT NULL;
