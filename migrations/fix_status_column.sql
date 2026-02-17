-- Migration: Fix status column in ai_question_drafts
-- Created: 2026-02-17
-- Purpose: Ensure status column has correct ENUM values

ALTER TABLE `ai_question_drafts` 
MODIFY COLUMN `status` ENUM('pending','approved','rejected','published') NOT NULL DEFAULT 'pending';
