-- ============================================
-- TOEFL ITP Database Migration Script
-- Purpose: Update database schema for TOEFL ITP compliance
-- Date: 2025-12-17
-- ============================================

-- STEP 1: BACKUP EXISTING DATA
-- ============================================

CREATE TABLE IF NOT EXISTS soal_listening_backup AS SELECT * FROM soal_listening;
CREATE TABLE IF NOT EXISTS soal_structure_backup AS SELECT * FROM soal_structure;
CREATE TABLE IF NOT EXISTS soal_reading_backup AS SELECT * FROM soal_reading;
CREATE TABLE IF NOT EXISTS audio_listening_backup AS SELECT * FROM audio_listening;

SELECT 'Backup completed' AS status;

-- STEP 2: ADD NEW FIELDS FOR TOEFL COMPLIANCE
-- ============================================

-- Add fields to soal_listening
ALTER TABLE soal_listening 
ADD COLUMN IF NOT EXISTS question_type VARCHAR(50) AFTER jawaban_benar,
ADD COLUMN IF NOT EXISTS toefl_compliant BOOLEAN DEFAULT FALSE AFTER question_type;

-- Add fields to audio_listening
ALTER TABLE audio_listening 
ADD COLUMN IF NOT EXISTS part_type ENUM('A','B','C') DEFAULT 'A' AFTER tipe_part,
ADD COLUMN IF NOT EXISTS questions_per_audio INT DEFAULT 1 AFTER part_type,
ADD COLUMN IF NOT EXISTS duration_seconds INT AFTER questions_per_audio;

-- Add fields to soal_structure
ALTER TABLE soal_structure
ADD COLUMN IF NOT EXISTS part ENUM('A','B') DEFAULT 'A' AFTER id_soal,
ADD COLUMN IF NOT EXISTS has_underline BOOLEAN DEFAULT FALSE AFTER part,
ADD COLUMN IF NOT EXISTS underline_positions TEXT AFTER has_underline,
ADD COLUMN IF NOT EXISTS toefl_compliant BOOLEAN DEFAULT FALSE;

-- Add fields to soal_reading
ALTER TABLE soal_reading
ADD COLUMN IF NOT EXISTS question_type VARCHAR(50) AFTER jawaban_benar,
ADD COLUMN IF NOT EXISTS question_order INT AFTER question_type,
ADD COLUMN IF NOT EXISTS toefl_compliant BOOLEAN DEFAULT FALSE AFTER question_order;

SELECT 'New fields added' AS status;

-- STEP 3: MARK ALL EXISTING QUESTIONS AS NON-COMPLIANT
-- ============================================

UPDATE soal_listening SET toefl_compliant = 0;
UPDATE soal_structure SET toefl_compliant = 0;
UPDATE soal_reading SET toefl_compliant = 0;

SELECT 'All questions marked as non-compliant' AS status;

-- STEP 4: UPDATE AUDIO METADATA
-- ============================================

-- Set part_type based on tipe_part
UPDATE audio_listening SET part_type = tipe_part WHERE tipe_part IN ('A', 'B', 'C');

-- Set questions_per_audio based on part
UPDATE audio_listening SET questions_per_audio = 1 WHERE part_type = 'A';
UPDATE audio_listening SET questions_per_audio = 3 WHERE part_type = 'B';
UPDATE audio_listening SET questions_per_audio = 4 WHERE part_type = 'C';

SELECT 'Audio metadata updated' AS status;

-- STEP 5: IDENTIFY PROBLEMATIC PART A QUESTIONS
-- ============================================

-- Find Part A audio with multiple questions (VIOLATION!)
SELECT 
    al.id_audio,
    al.judul,
    al.part_type,
    COUNT(sl.id_soal) as question_count,
    'TOO MANY QUESTIONS FOR PART A' as issue
FROM audio_listening al
JOIN soal_listening sl ON al.id_audio = sl.id_audio
WHERE al.part_type = 'A'
GROUP BY al.id_audio
HAVING question_count > 1;

-- STEP 6: CLEAN PART A - KEEP ONLY FIRST QUESTION PER AUDIO
-- ============================================
-- WARNING: This will delete questions! Run backup first!

-- Create a temporary table with questions to KEEP
CREATE TEMPORARY TABLE questions_to_keep AS
SELECT MIN(id_soal) as id_soal
FROM soal_listening sl
JOIN audio_listening al ON sl.id_audio = al.id_audio
WHERE al.part_type = 'A'
GROUP BY sl.id_audio;

-- Option A: DELETE extra questions (DESTRUCTIVE!)
-- Uncomment to execute:
/*
DELETE FROM soal_listening 
WHERE id_audio IN (
    SELECT id_audio FROM audio_listening WHERE part_type = 'A'
) AND id_soal NOT IN (
    SELECT id_soal FROM questions_to_keep
);
*/

-- Option B: MOVE extra questions to archive (SAFER!)
CREATE TABLE IF NOT EXISTS soal_listening_archive (
    LIKE soal_listening
);

INSERT INTO soal_listening_archive
SELECT * FROM soal_listening 
WHERE id_audio IN (
    SELECT id_audio FROM audio_listening WHERE part_type = 'A'
) AND id_soal NOT IN (
    SELECT id_soal FROM questions_to_keep
);

-- Then delete from main table
DELETE FROM soal_listening 
WHERE id_audio IN (
    SELECT id_audio FROM audio_listening WHERE part_type = 'A'
) AND id_soal NOT IN (
    SELECT id_soal FROM questions_to_keep
);

SELECT 'Part A cleanup completed' AS status;

-- STEP 7: VERIFY DATA INTEGRITY
-- ============================================

-- Check Part A compliance
SELECT 
    'Part A Audio Check' as check_type,
    COUNT(DISTINCT al.id_audio) as total_audio,
    SUM(CASE WHEN question_count = 1 THEN 1 ELSE 0 END) as compliant_audio,
    SUM(CASE WHEN question_count != 1 THEN 1 ELSE 0 END) as non_compliant_audio
FROM (
    SELECT al.id_audio, COUNT(sl.id_soal) as question_count
    FROM audio_listening al
    LEFT JOIN soal_listening sl ON al.id_audio = sl.id_audio
    WHERE al.part_type = 'A'
    GROUP BY al.id_audio
) as audio_check;

-- Check total question counts
SELECT 
    'Question Totals' as check_type,
    (SELECT COUNT(*) FROM soal_listening WHERE id_audio IN (SELECT id_audio FROM audio_listening WHERE part_type = 'A')) as part_a_questions,
    (SELECT COUNT(*) FROM soal_listening WHERE id_audio IN (SELECT id_audio FROM audio_listening WHERE part_type = 'B')) as part_b_questions,
    (SELECT COUNT(*) FROM soal_listening WHERE id_audio IN (SELECT id_audio FROM audio_listening WHERE part_type = 'C')) as part_c_questions,
    (SELECT COUNT(*) FROM soal_listening) as total_listening,
    (SELECT COUNT(*) FROM soal_structure) as total_structure,
    (SELECT COUNT(*) FROM soal_reading) as total_reading;

-- STEP 8: CREATE INDEXES FOR PERFORMANCE
-- ============================================

CREATE INDEX IF NOT EXISTS idx_question_type ON soal_listening(question_type);
CREATE INDEX IF NOT EXISTS idx_toefl_compliant_listening ON soal_listening(toefl_compliant);
CREATE INDEX IF NOT EXISTS idx_part_type ON audio_listening(part_type);
CREATE INDEX IF NOT EXISTS idx_toefl_compliant_reading ON soal_reading(toefl_compliant);
CREATE INDEX IF NOT EXISTS idx_question_order ON soal_reading(question_order);

SELECT 'Indexes created' AS status;

-- STEP 9: CREATE TOEFL COMPLIANCE REPORT
-- ============================================

SELECT '=== TOEFL ITP COMPLIANCE REPORT ===' as report;

SELECT 
    'LISTENING SECTION' as section,
    COUNT(*) as total_questions,
    SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant_questions,
    ROUND(SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as compliance_percentage
FROM soal_listening;

SELECT 
    'STRUCTURE SECTION' as section,
    COUNT(*) as total_questions,
    SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant_questions,
    ROUND(SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as compliance_percentage
FROM soal_structure;

SELECT 
    'READING SECTION' as section,
    COUNT(*) as total_questions,
    SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant_questions,
    ROUND(SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as compliance_percentage
FROM soal_reading;

-- Audio requirements
SELECT 
    'AUDIO REQUIREMENTS' as category,
    part_type,
    COUNT(*) as current_count,
    CASE 
        WHEN part_type = 'A' THEN 30
        WHEN part_type = 'B' THEN 3
        WHEN part_type = 'C' THEN 4
    END as required_count,
    CASE 
        WHEN part_type = 'A' THEN 30 - COUNT(*)
        WHEN part_type = 'B' THEN 3 - COUNT(*)
        WHEN part_type = 'C' THEN 4 - COUNT(*)
    END as still_needed
FROM audio_listening
GROUP BY part_type;

-- STEP 10: FINAL RECOMMENDATIONS
-- ============================================

SELECT '
MIGRATION COMPLETED SUCCESSFULLY!

NEXT STEPS:
1. Review the compliance report above
2. Start creating TOEFL-compliant content
3. Required audio files:
   - Part A: 30 short dialogues (15-30 sec each)
   - Part B: 2-3 conversations (2-3 min each)
   - Part C: 3-4 talks/lectures (2-3 min each)
4. Use the question generator (question_generator.php) for new questions
5. Mark questions as toefl_compliant = 1 after validation
6. Run validation script before going live

To rollback this migration:
- Tables backed up with _backup suffix
- Archive table created for deleted questions
- Original data is safe
' as final_message;
