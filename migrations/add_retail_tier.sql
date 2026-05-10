-- ============================================
-- Add 'retail' tier to voucher_batches
-- Date: 2026-05-10
-- ============================================

ALTER TABLE voucher_batches MODIFY COLUMN tier ENUM('min10','bundling50','bundling75','retail') NOT NULL;

SELECT 'retail tier added to voucher_batches' AS status;
