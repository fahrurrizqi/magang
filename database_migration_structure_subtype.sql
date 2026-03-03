-- ============================================================
-- Migration: Add sub_type to soal_structure
-- TOEFL ITP Section 2 has two sub-types:
--   'structure' = Part A (Sentence Completion) — 15 questions
--   'written_expression' = Part B (Error Identification) — 25 questions
-- ============================================================

-- 1. Add sub_type column
ALTER TABLE soal_structure 
ADD COLUMN IF NOT EXISTS sub_type ENUM('structure','written_expression') DEFAULT NULL;

-- 2. Auto-classify based on question content patterns
-- Part A (Structure/Sentence Completion): questions with blanks (______) or "..." 
-- asking to complete a sentence
UPDATE soal_structure 
SET sub_type = 'structure' 
WHERE sub_type IS NULL 
AND (
    pertanyaan LIKE '%______%' 
    OR pertanyaan LIKE '%...%'
    OR pertanyaan LIKE '%____%'
    OR pertanyaan LIKE '%choose the best answer to complete%'
    OR pertanyaan LIKE '%pilih jawaban%melengkapi%'
    OR LOWER(pertanyaan) LIKE '%complete the sentence%'
);

-- Part B (Written Expression/Error Identification): questions asking to find errors
-- typically have underlined parts (A), (B), (C), (D) in the sentence
UPDATE soal_structure 
SET sub_type = 'written_expression' 
WHERE sub_type IS NULL 
AND (
    pertanyaan LIKE '%(A)%' AND pertanyaan LIKE '%(B)%' AND pertanyaan LIKE '%(C)%' AND pertanyaan LIKE '%(D)%'
    OR LOWER(pertanyaan) LIKE '%identify the error%'
    OR LOWER(pertanyaan) LIKE '%find the error%'
    OR LOWER(pertanyaan) LIKE '%incorrect%'
    OR LOWER(pertanyaan) LIKE '%underlined%'
    OR LOWER(pertanyaan) LIKE '%which.*wrong%'
    OR LOWER(pertanyaan) LIKE '%not correct%'
);

-- 3. For remaining unclassified: auto-assign based on ID order
-- First 15 soal (by id) → structure, rest → written_expression
-- This is a rough heuristic if content-based matching doesn't work
UPDATE soal_structure 
SET sub_type = 'structure' 
WHERE sub_type IS NULL AND id_soal IN (
    SELECT id_soal FROM (
        SELECT id_soal FROM soal_structure WHERE sub_type IS NULL ORDER BY id_soal LIMIT 15
    ) AS tmp
);

UPDATE soal_structure 
SET sub_type = 'written_expression' 
WHERE sub_type IS NULL;

-- 4. Verify distribution
SELECT 
    sub_type,
    COUNT(*) as total,
    CASE sub_type 
        WHEN 'structure' THEN '15 required (Part A)'
        WHEN 'written_expression' THEN '25 required (Part B)'
    END as toefl_target
FROM soal_structure 
GROUP BY sub_type;

-- 5. Overall question count verification
SELECT 'Listening' as section, COUNT(*) as total, 50 as target FROM soal_listening
UNION ALL
SELECT 'Structure', COUNT(*), 40 FROM soal_structure
UNION ALL  
SELECT 'Reading', COUNT(*), 50 FROM soal_reading;

-- 6. Listening part distribution check
SELECT 
    COALESCE(al.tipe_part, al.part_type, 'UNKNOWN') as part,
    COUNT(sl.id_soal) as questions,
    CASE COALESCE(al.tipe_part, al.part_type)
        WHEN 'A' THEN '30 required'
        WHEN 'B' THEN '8 required'
        WHEN 'C' THEN '12 required'
    END as toefl_target
FROM soal_listening sl
JOIN audio_listening al ON sl.id_audio = al.id_audio
GROUP BY part;

-- 7. Reading passage distribution check
SELECT 
    tb.id_teks,
    tb.judul,
    COUNT(sr.id_soal) as questions
FROM teks_bacaan tb
LEFT JOIN soal_reading sr ON tb.id_teks = sr.id_teks
GROUP BY tb.id_teks
ORDER BY tb.id_teks;
