-- ============================================
-- PRODUCTION MIGRATION
-- Tanggal: 2026-05-10
-- Deskripsi: Semua perubahan database dari sesi development
-- Cara pakai: Import file ini via phpMyAdmin / Adminer / MySQL CLI
-- ============================================

-- 1. Tambah kolom voucher_code ke tabel payments
--    (untuk tracking kode voucher yang dipakai saat checkout)
ALTER TABLE payments ADD COLUMN IF NOT EXISTS voucher_code VARCHAR(20) DEFAULT NULL AFTER callback_data;

-- 2. Pastikan index lengkap di payments (jika belum ada)
ALTER TABLE payments ADD INDEX IF NOT EXISTS idx_package_id (package_id);
ALTER TABLE payments ADD INDEX IF NOT EXISTS idx_reference (reference);
ALTER TABLE payments ADD INDEX IF NOT EXISTS idx_tripay_reference (tripay_reference);

-- 3. Tambah kolom package_id ke tabel voucher_batches
--    (untuk support voucher per-package individual, bukan hanya per kategori)
ALTER TABLE voucher_batches ADD COLUMN IF NOT EXISTS package_id VARCHAR(100) DEFAULT NULL AFTER package_type;

-- 4. Tambah index untuk package_id agar query lebih cepat
ALTER TABLE voucher_batches ADD INDEX IF NOT EXISTS idx_package_id (package_id);

-- 5. Tambah tier 'retail' ke ENUM voucher_batches
--    (untuk penjualan voucher per biji / eceran, min qty = 1)
ALTER TABLE voucher_batches MODIFY COLUMN tier ENUM('min10','bundling50','bundling75','retail') NOT NULL;

SELECT 'Production migration 2026-05-10 completed successfully' AS status;
