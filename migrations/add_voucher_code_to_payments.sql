-- ============================================-- Add voucher_code to payments table-- Date: 2026-05-10-- ============================================

ALTER TABLE payments ADD COLUMN IF NOT EXISTS voucher_code VARCHAR(20) DEFAULT NULL AFTER callback_data;

SELECT 'voucher_code column added to payments table' AS status;
