-- ============================================
-- User Sessions (Device Limit) Table
-- Tracks active login sessions per user
-- Max 2 devices per account
-- Date: 2026-02-28
-- ============================================

CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_id VARCHAR(128) NOT NULL COMMENT 'PHP session ID',
    device_info VARCHAR(255) DEFAULT NULL COMMENT 'User-Agent or device identifier',
    ip_address VARCHAR(45) DEFAULT NULL,
    login_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_active_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_session_id (session_id),
    INDEX idx_last_active (last_active_at),
    UNIQUE KEY unique_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'User sessions table migration completed!' AS status;
