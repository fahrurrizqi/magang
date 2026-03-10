<?php
/**
 * Data Quality Fix Script
 * Addresses user feedback issues:
 * 1. Structure: Duplicate questions between Part A and Part B
 * 2. Structure: Question #126 with 3 identical answer options
 * 3. Reading: Placeholder questions with generic option text
 * 4. Listening: Audio health check (broken URLs, missing files)
 * 5. Listening: Part B/C audio availability diagnosis
 * 
 * Usage: php fix_data_quality.php [--fix]
 *   Without --fix: report-only mode (safe)
 *   With --fix: apply fixes
 */

require_once __DIR__ . '/includes/config.php';

$apply_fixes = in_array('--fix', $argv ?? []) || isset($_GET['fix']);
$is_cli = php_sapi_name() === 'cli';

function out($msg) {
    global $is_cli;
    if ($is_cli) {
        echo strip_tags(str_replace('<br>', "\n", str_replace('</div>', "\n", $msg))) . "\n";
    } else {
        echo $msg;
    }
}

function heading($title) {
    global $is_cli;
    if ($is_cli) {
        echo "\n=== $title ===\n";
    } else {
        echo "<h3 style='margin-top:20px;border-bottom:2px solid #333;padding-bottom:5px;'>$title</h3>";
    }
}

function success($msg) { out("<div style='color:green'>✅ $msg</div>"); }
function warning($msg) { out("<div style='color:orange'>⚠️ $msg</div>"); }
function danger($msg) { out("<div style='color:red'>❌ $msg</div>"); }
function info($msg) { out("<div style='color:#555'>ℹ️ $msg</div>"); }

if (!$is_cli) {
    echo "<!DOCTYPE html><html><head><title>Data Quality Fix</title>
    <style>body{font-family:monospace;max-width:900px;margin:20px auto;padding:20px;background:#f9f9f9;}
    table{border-collapse:collapse;width:100%;margin:10px 0;}
    td,th{border:1px solid #ccc;padding:6px 10px;text-align:left;font-size:13px;}
    th{background:#eee;} .fix{background:#ffeaa7;}</style></head><body>";
    echo "<h1>📊 Data Quality Report</h1>";
    echo "<p><strong>Mode:</strong> " . ($apply_fixes ? "🔧 FIX MODE" : "👁️ REPORT-ONLY (add <code>?fix=1</code> to URL to apply fixes)") . "</p>";
}

$fixes_applied = 0;

// ============================================================
// 1. STRUCTURE: Duplicate Questions
// ============================================================
heading("1. Structure — Duplicate Questions");

// Strip HTML tags from pertanyaan and compare
$result = $conn->query("
    SELECT s1.id_soal AS id1, s2.id_soal AS id2,
           s1.pertanyaan AS q1, s2.pertanyaan AS q2,
           s1.part AS part1, s2.part AS part2,
           COALESCE(s1.sub_type, s1.part) AS type1,
           COALESCE(s2.sub_type, s2.part) AS type2
    FROM soal_structure s1
    JOIN soal_structure s2 ON s1.id_soal < s2.id_soal
    WHERE REPLACE(REPLACE(REPLACE(REPLACE(s1.pertanyaan, '<u>', ''), '</u>', ''), '______', '____'), '________', '____')
        = REPLACE(REPLACE(REPLACE(REPLACE(s2.pertanyaan, '<u>', ''), '</u>', ''), '______', '____'), '________', '____')
    ORDER BY s1.id_soal
");

$dup_ids_to_remove = [];
if ($result && $result->num_rows > 0) {
    danger("Found {$result->num_rows} exact duplicate pairs:");
    if (!$is_cli) echo "<table><tr><th>ID 1</th><th>Part</th><th>ID 2</th><th>Part</th><th>Question (truncated)</th><th>Action</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $preview = htmlspecialchars(substr(strip_tags($row['q1']), 0, 80));
        $remove_id = $row['id2']; // keep lower ID, remove higher
        $dup_ids_to_remove[] = $remove_id;
        if (!$is_cli) {
            echo "<tr class='fix'><td>{$row['id1']}</td><td>{$row['type1']}</td><td>{$row['id2']}</td><td>{$row['type2']}</td><td>{$preview}...</td><td>Remove #{$remove_id}</td></tr>";
        } else {
            out("  ID {$row['id1']} ({$row['type1']}) = ID {$row['id2']} ({$row['type2']}): {$preview}... → Remove #{$remove_id}");
        }
    }
    if (!$is_cli) echo "</table>";

    if ($apply_fixes && !empty($dup_ids_to_remove)) {
        $dup_ids_to_remove = array_unique($dup_ids_to_remove);
        $ids_str = implode(',', array_map('intval', $dup_ids_to_remove));
        $conn->query("DELETE FROM soal_structure WHERE id_soal IN ($ids_str)");
        $affected = $conn->affected_rows;
        success("Removed $affected duplicate structure questions (IDs: $ids_str)");
        $fixes_applied += $affected;
    }
} else {
    success("No exact duplicate structure questions found");
}

// Also check near-duplicates (same question with minor differences)
$result2 = $conn->query("
    SELECT s1.id_soal AS id1, s2.id_soal AS id2,
           REPLACE(REPLACE(s1.pertanyaan, '<u>', ''), '</u>', '') AS clean1,
           REPLACE(REPLACE(s2.pertanyaan, '<u>', ''), '</u>', '') AS clean2
    FROM soal_structure s1
    JOIN soal_structure s2 ON s1.id_soal < s2.id_soal
    WHERE s1.opsi_a = s2.opsi_a AND s1.opsi_b = s2.opsi_b AND s1.opsi_c = s2.opsi_c
      AND s1.jawaban_benar = s2.jawaban_benar
      AND s1.id_soal NOT IN (" . (!empty($dup_ids_to_remove) ? implode(',', $dup_ids_to_remove) : '0') . ")
      AND s2.id_soal NOT IN (" . (!empty($dup_ids_to_remove) ? implode(',', $dup_ids_to_remove) : '0') . ")
    ORDER BY s1.id_soal
");

$near_dup_remove = [];
if ($result2 && $result2->num_rows > 0) {
    warning("Found {$result2->num_rows} near-duplicate pairs (same options + answer):");
    while ($row = $result2->fetch_assoc()) {
        $p1 = htmlspecialchars(substr($row['clean1'], 0, 60));
        $p2 = htmlspecialchars(substr($row['clean2'], 0, 60));
        $near_dup_remove[] = $row['id2'];
        out("  ID {$row['id1']}: {$p1}...");
        out("  ID {$row['id2']}: {$p2}...");
        out("  → Will remove #{$row['id2']}");
    }

    if ($apply_fixes && !empty($near_dup_remove)) {
        $near_dup_remove = array_unique($near_dup_remove);
        $ids_str = implode(',', array_map('intval', $near_dup_remove));
        $conn->query("DELETE FROM soal_structure WHERE id_soal IN ($ids_str)");
        $affected = $conn->affected_rows;
        success("Removed $affected near-duplicate structure questions");
        $fixes_applied += $affected;
    }
} else {
    success("No near-duplicate structure questions found");
}

// ============================================================
// 2. STRUCTURE: Questions with identical answer options
// ============================================================
heading("2. Structure — Identical Answer Options");

$result = $conn->query("
    SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar
    FROM soal_structure
    WHERE (opsi_a = opsi_b OR opsi_a = opsi_c OR opsi_a = opsi_d 
           OR opsi_b = opsi_c OR opsi_b = opsi_d OR opsi_c = opsi_d)
    ORDER BY id_soal
");

if ($result && $result->num_rows > 0) {
    danger("Found {$result->num_rows} questions with duplicate answer options:");
    while ($row = $result->fetch_assoc()) {
        $preview = htmlspecialchars(substr(strip_tags($row['pertanyaan']), 0, 80));
        $opts = "A:{$row['opsi_a']} | B:{$row['opsi_b']} | C:{$row['opsi_c']} | D:{$row['opsi_d']}";
        out("  ID {$row['id_soal']}: {$preview}...");
        out("    Options: $opts");
        out("    Correct: {$row['jawaban_benar']}");

        // Fix specific known issues
        if ($apply_fixes) {
            // Question 126: "The professor's lecture on climate change was _____ by the students."
            // opsi_a=attended, opsi_b=attended, opsi_c=attended — should be different
            if ($row['id_soal'] == 126) {
                $conn->query("UPDATE soal_structure SET 
                    opsi_a = 'well-received',
                    opsi_b = 'attended', 
                    opsi_c = 'ignored',
                    opsi_d = 'unattended',
                    jawaban_benar = 'B'
                    WHERE id_soal = 126");
                success("Fixed question #126: diversified answer options");
                $fixes_applied++;
            }
            // Question 128: opsi_a=upcoming, opsi_c=upcoming (duplicate)
            if ($row['id_soal'] == 128) {
                $conn->query("UPDATE soal_structure SET 
                    opsi_c = 'recent'
                    WHERE id_soal = 128");
                success("Fixed question #128: changed duplicate 'upcoming' option C to 'recent'");
                $fixes_applied++;
            }
            // Question 124: opsi_a=overcoming, opsi_c=overcoming (duplicate)
            if ($row['id_soal'] == 124) {
                $conn->query("UPDATE soal_structure SET 
                    opsi_c = 'avoiding'
                    WHERE id_soal = 124");
                success("Fixed question #124: changed duplicate 'overcoming' option C to 'avoiding'");
                $fixes_applied++;
            }
        }
    }
} else {
    success("No questions with identical answer options found");
}

// ============================================================
// 3. READING: Placeholder Questions
// ============================================================
heading("3. Reading — Placeholder Questions");

$result = $conn->query("
    SELECT id_soal, id_teks, pertanyaan, opsi_a, opsi_b 
    FROM soal_reading 
    WHERE opsi_a LIKE 'Option%' 
       OR opsi_a LIKE '%First possible answer%'
       OR opsi_a LIKE '%Option related to%'
       OR opsi_b LIKE '%Alternative explanation%'
       OR opsi_b LIKE '%Second possible answer%'
    ORDER BY id_soal
");

$placeholder_ids = [];
if ($result && $result->num_rows > 0) {
    danger("Found {$result->num_rows} placeholder reading questions:");
    while ($row = $result->fetch_assoc()) {
        $preview = htmlspecialchars(substr($row['pertanyaan'], 0, 60));
        $placeholder_ids[] = $row['id_soal'];
        out("  ID {$row['id_soal']} (passage {$row['id_teks']}): {$preview}...");
        out("    A: {$row['opsi_a']} | B: {$row['opsi_b']}");
    }

    if ($apply_fixes && !empty($placeholder_ids)) {
        $ids_str = implode(',', array_map('intval', $placeholder_ids));
        $conn->query("DELETE FROM soal_reading WHERE id_soal IN ($ids_str)");
        $affected = $conn->affected_rows;
        success("Removed $affected placeholder reading questions");
        $fixes_applied += $affected;
    }
} else {
    success("No placeholder reading questions found");
}

// ============================================================
// 4. LISTENING: Audio Health Check
// ============================================================
heading("4. Listening — Audio Health Check");

// Check for missing/broken audio
$result = $conn->query("
    SELECT al.id_audio, al.judul, al.file_path, 
           COALESCE(al.tipe_part, al.part_type, 'unknown') as part,
           COUNT(sl.id_soal) as question_count
    FROM audio_listening al
    LEFT JOIN soal_listening sl ON al.id_audio = sl.id_audio
    GROUP BY al.id_audio
    ORDER BY al.id_audio
");

if ($result) {
    $audio_issues = 0;
    if (!$is_cli) echo "<table><tr><th>ID</th><th>Title</th><th>Part</th><th>Questions</th><th>File Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $file_path = $row['file_path'] ?? '';
        $status = '';
        $has_issue = false;

        if (empty($file_path)) {
            $status = '❌ No file path';
            $has_issue = true;
        } elseif (str_contains($file_path, 'soundcloud.com')) {
            // SoundCloud URL — can't verify without network call, just report
            $status = '🔗 SoundCloud URL';
        } else {
            // Local file
            $full_path = __DIR__ . '/uploads/audio/' . $file_path;
            if (file_exists($full_path)) {
                $size = filesize($full_path);
                $status = "✅ Local ({$size} bytes)";
            } else {
                $status = "❌ File missing: $file_path";
                $has_issue = true;
            }
        }

        $title = htmlspecialchars(substr($row['judul'] ?? 'Untitled', 0, 50));
        $is_monarch = (stripos($row['judul'] ?? '', 'monarch') !== false || 
                       stripos($row['judul'] ?? '', 'butterfly') !== false ||
                       stripos($row['judul'] ?? '', 'migration') !== false);
        
        $highlight = $has_issue || $is_monarch ? " style='background:#fff3cd'" : "";

        if (!$is_cli) {
            echo "<tr{$highlight}><td>{$row['id_audio']}</td><td>{$title}" . ($is_monarch ? " 🦋" : "") . "</td><td>{$row['part']}</td><td>{$row['question_count']}</td><td>{$status}</td></tr>";
        } else {
            if ($has_issue || $is_monarch) {
                out("  Audio #{$row['id_audio']}: {$title} [Part {$row['part']}] [{$row['question_count']}q] — {$status}" . ($is_monarch ? " 🦋 MONARCH" : ""));
            }
        }
        if ($has_issue) $audio_issues++;
    }
    if (!$is_cli) echo "</table>";

    if ($audio_issues > 0) {
        warning("$audio_issues audio entries have issues (see above)");
    } else {
        success("All audio entries have valid file references");
    }
}

// ============================================================
// 5. LISTENING: Part B/C Availability
// ============================================================
heading("5. Listening — Part B/C Audio Availability");

// Check part type column
$has_tipe_part = false;
$has_part_type = false;
$col_check = $conn->query("SHOW COLUMNS FROM audio_listening LIKE 'tipe_part'");
if ($col_check && $col_check->num_rows > 0) $has_tipe_part = true;
$col_check2 = $conn->query("SHOW COLUMNS FROM audio_listening LIKE 'part_type'");
if ($col_check2 && $col_check2->num_rows > 0) $has_part_type = true;

$part_col = $has_tipe_part ? 'tipe_part' : ($has_part_type ? 'part_type' : null);

if ($part_col) {
    info("Part type column found: $part_col");
    $result = $conn->query("
        SELECT COALESCE($part_col, 'NULL') as part, COUNT(*) as cnt,
               SUM((SELECT COUNT(*) FROM soal_listening sl WHERE sl.id_audio = al.id_audio)) as total_questions
        FROM audio_listening al
        GROUP BY $part_col
        ORDER BY part
    ");
    if ($result) {
        if (!$is_cli) echo "<table><tr><th>Part Type</th><th>Audio Count</th><th>Total Questions</th></tr>";
        while ($row = $result->fetch_assoc()) {
            if (!$is_cli) {
                echo "<tr><td>{$row['part']}</td><td>{$row['cnt']}</td><td>{$row['total_questions']}</td></tr>";
            } else {
                out("  Part {$row['part']}: {$row['cnt']} audios, {$row['total_questions']} questions");
            }
        }
        if (!$is_cli) echo "</table>";
    }

    // Check multi-question audios
    $multi = $conn->query("
        SELECT al.id_audio, al.judul, COALESCE(al.$part_col, 'unknown') as part, COUNT(sl.id_soal) as q_count
        FROM audio_listening al
        JOIN soal_listening sl ON al.id_audio = sl.id_audio
        GROUP BY al.id_audio
        HAVING q_count > 1
        ORDER BY q_count DESC
    ");
    if ($multi && $multi->num_rows > 0) {
        info("Multi-question audios (candidates for Part B/C):");
        while ($row = $multi->fetch_assoc()) {
            $title = htmlspecialchars(substr($row['judul'] ?? '', 0, 50));
            out("  Audio #{$row['id_audio']}: {$title} [Part {$row['part']}] — {$row['q_count']} questions");
        }
    } else {
        warning("No multi-question audios found. Part B/C requires audio with multiple questions.");
    }
} else {
    warning("No part_type column found in audio_listening table");
}

// ============================================================
// 6. READING: Question Type Distribution
// ============================================================
heading("6. Reading — Question Type Distribution");

// Categorize reading questions by type based on phrasing
$vocab_count = $conn->query("SELECT COUNT(*) as c FROM soal_reading WHERE pertanyaan LIKE '%closest in meaning%' OR pertanyaan LIKE '%similar%' OR pertanyaan LIKE '%means%'")->fetch_assoc()['c'];
$main_idea = $conn->query("SELECT COUNT(*) as c FROM soal_reading WHERE pertanyaan LIKE '%main idea%' OR pertanyaan LIKE '%main topic%' OR pertanyaan LIKE '%main purpose%'")->fetch_assoc()['c'];
$inference = $conn->query("SELECT COUNT(*) as c FROM soal_reading WHERE pertanyaan LIKE '%inferred%' OR pertanyaan LIKE '%implied%' OR pertanyaan LIKE '%suggest%'")->fetch_assoc()['c'];
$detail = $conn->query("SELECT COUNT(*) as c FROM soal_reading WHERE pertanyaan LIKE '%according to%' OR pertanyaan LIKE '%mentioned%'")->fetch_assoc()['c'];
$total_reading = $conn->query("SELECT COUNT(*) as c FROM soal_reading")->fetch_assoc()['c'];

info("Vocabulary/Synonym questions: $vocab_count");
info("Main Idea questions: $main_idea");
info("Inference questions: $inference");
info("Detail questions: $detail");
info("Total reading questions: $total_reading");

if ($vocab_count < 10) {
    warning("Low number of vocabulary/synonym questions ($vocab_count). Users want more 'X is similar to/closest in meaning to' questions.");
}

// ============================================================
// 7. SUMMARY
// ============================================================
heading("Summary");

$remaining_struct = $conn->query("SELECT COUNT(*) as c FROM soal_structure")->fetch_assoc()['c'];
$remaining_reading = $conn->query("SELECT COUNT(*) as c FROM soal_reading")->fetch_assoc()['c'];
$remaining_listening = $conn->query("SELECT COUNT(*) as c FROM soal_listening")->fetch_assoc()['c'];

info("Remaining questions — Listening: $remaining_listening | Structure: $remaining_struct | Reading: $remaining_reading");

if ($apply_fixes) {
    success("Total fixes applied: $fixes_applied");
} else {
    info("This was a report-only run. Add --fix (CLI) or ?fix=1 (browser) to apply fixes.");
}

if (!$is_cli) {
    echo "</body></html>";
}
?>
