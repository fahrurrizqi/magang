-- ============================================
-- Add status column to users table
-- Date: 2026-05-11
-- ============================================

-- For MariaDB (supports IF NOT EXISTS)
-- ALTER TABLE users ADD COLUMN IF NOT EXISTS status ENUM('active','blocked') NOT NULL DEFAULT 'active';

-- For MySQL (use this if MariaDB syntax fails):
-- First check if column exists, then add:
-- Only run if the column doesn't exist:
SET @col_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status');

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE users ADD COLUMN status ENUM(''active'',''blocked'') NOT NULL DEFAULT ''active''',
    'SELECT ''Column status already exists'' AS msg');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Users status migration completed' AS status;
