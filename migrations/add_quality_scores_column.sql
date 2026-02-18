-- Migration: Add quality_scores column to ai_question_drafts
-- Created: 2026-02-17
-- Purpose: Fix missing column in existing deployments

ALTER TABLE `ai_question_drafts` 
ADD COLUMN `quality_scores` JSON DEFAULT NULL COMMENT '{"originality":..,"difficulty":..,"fidelity":..,"overall":..,"tier":..}' AFTER `status`;
