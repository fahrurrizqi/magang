-- Migration: Add updated_at column to ai_question_drafts
-- Created: 2026-02-17
-- Purpose: Fix missing column in existing deployments

ALTER TABLE `ai_question_drafts` 
ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;
