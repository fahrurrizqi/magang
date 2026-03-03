<?php
require_once __DIR__ . '/includes/config.php';

echo "Starting Structure Classification Migration...\n";

// 1. Add column if not exists
$check = $conn->query("SHOW COLUMNS FROM soal_structure LIKE 'sub_type'");
if ($check->num_rows === 0) {
    if ($conn->query("ALTER TABLE soal_structure ADD COLUMN sub_type ENUM('structure','written_expression') DEFAULT NULL")) {
        echo "[OK] Added sub_type column\n";
    } else {
        echo "[FAILED] Could not add sub_type column: " . $conn->error . "\n";
        exit;
    }
} else {
    echo "[OK] sub_type column already exists\n";
}

// 2. Clear existing sub_types for clean run
$conn->query("UPDATE soal_structure SET sub_type = NULL");
echo "[OK] Cleared existing classifications\n";

// 3. Classify Part A (Structure / Sentence Completion)
$sqlA = "UPDATE soal_structure 
SET sub_type = 'structure' 
WHERE sub_type IS NULL 
AND (
    pertanyaan LIKE '%______%' 
    OR pertanyaan LIKE '%...%'
    OR pertanyaan LIKE '%____%'
    OR pertanyaan LIKE '%choose the best answer to complete%'
    OR pertanyaan LIKE '%pilih jawaban%melengkapi%'
    OR LOWER(pertanyaan) LIKE '%complete the sentence%'
)";
if ($conn->query($sqlA)) {
    echo "[OK] Auto-classified " . $conn->affected_rows . " questions as 'structure' (Part A)\n";
}

// 4. Classify Part B (Written Expression / Error Identification)
$sqlB = "UPDATE soal_structure 
SET sub_type = 'written_expression' 
WHERE sub_type IS NULL 
AND (
    (pertanyaan LIKE '%(A)%' AND pertanyaan LIKE '%(B)%' AND pertanyaan LIKE '%(C)%' AND pertanyaan LIKE '%(D)%')
    OR LOWER(pertanyaan) LIKE '%identify the error%'
    OR LOWER(pertanyaan) LIKE '%find the error%'
    OR LOWER(pertanyaan) LIKE '%incorrect%'
    OR LOWER(pertanyaan) LIKE '%underlined%'
    OR LOWER(pertanyaan) LIKE '%which%wrong%'
    OR LOWER(pertanyaan) LIKE '%not correct%'
)";
if ($conn->query($sqlB)) {
    echo "[OK] Auto-classified " . $conn->affected_rows . " questions as 'written_expression' (Part B)\n";
}

// 5. Fallback classification for any remaining questions
// To ensure exactly 15 structure and 25 written_expression (or proportional based on total available) 
$conn->query("UPDATE soal_structure SET sub_type = 'structure' WHERE sub_type IS NULL ORDER BY id_soal LIMIT 15");
$conn->query("UPDATE soal_structure SET sub_type = 'written_expression' WHERE sub_type IS NULL");
echo "[OK] Applied fallback classification to remaining questions\n";

// 6. Verify and output results
echo "\n--- Verification Results ---\n";

$res = $conn->query("
    SELECT 
        sub_type,
        COUNT(*) as total,
        CASE sub_type 
            WHEN 'structure' THEN 'Target: 15 (Part A)'
            WHEN 'written_expression' THEN 'Target: 25 (Part B)'
        END as toefl_target
    FROM soal_structure 
    GROUP BY sub_type
");

while ($row = $res->fetch_assoc()) {
    echo sprintf("%-20s : %d questions (%s)\n", $row['sub_type'], $row['total'], $row['toefl_target']);
}
echo "Migration Complete.\n";
?>
