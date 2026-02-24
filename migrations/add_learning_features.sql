-- ============================================
-- Learning Features Migration
-- Adds explanation columns and spaced repetition table
-- Date: 2026-02-23
-- ============================================

-- Add explanation column to question tables
ALTER TABLE soal_listening ADD COLUMN IF NOT EXISTS explanation TEXT DEFAULT NULL;
ALTER TABLE soal_structure ADD COLUMN IF NOT EXISTS explanation TEXT DEFAULT NULL;
ALTER TABLE soal_reading ADD COLUMN IF NOT EXISTS explanation TEXT DEFAULT NULL;

-- Spaced Repetition: track weak questions per user
CREATE TABLE IF NOT EXISTS user_weak_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    question_id INT NOT NULL,
    section VARCHAR(20) NOT NULL,
    times_wrong INT DEFAULT 1,
    times_correct INT DEFAULT 0,
    last_seen_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    next_review_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    mastery_level TINYINT DEFAULT 0 COMMENT '0=new, 1=learning, 2=reviewing, 3=mastered',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_question (user_id, question_id, section),
    INDEX idx_user_review (user_id, section, next_review_at),
    INDEX idx_mastery (user_id, mastery_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'Learning features migration completed!' AS status;
