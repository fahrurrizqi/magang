-- ============================================
-- Package Improvements Migration
-- Adds expiry and retake limit to test_packages
-- Date: 2026-02-23
-- ============================================

-- Add expiry and retake limit columns
ALTER TABLE test_packages ADD COLUMN IF NOT EXISTS max_retakes INT NOT NULL DEFAULT 0 COMMENT '0 = unlimited retakes';
ALTER TABLE test_packages ADD COLUMN IF NOT EXISTS expiry_days INT NOT NULL DEFAULT 0 COMMENT '0 = never expires, N = expires N days after purchase';

SELECT 'Package improvements migration completed!' AS status;
