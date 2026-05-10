-- ============================================
-- Add package_id to voucher_batches for per-package vouchers
-- Date: 2026-05-10
-- ============================================

ALTER TABLE voucher_batches ADD COLUMN IF NOT EXISTS package_id VARCHAR(100) DEFAULT NULL AFTER package_type;

SELECT 'package_id column added to voucher_batches' AS status;
