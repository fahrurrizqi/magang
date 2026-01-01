<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

echo "Cleaning up problematic listening grouping...\n";
echo "============================================\n\n";

$question_ids_start = 179;
$question_ids_end = 208;
$audio_ids = [81, 82, 83];

// 1. Verify safety: Check if audio IDs are used by ANY OTHER questions outside the range
$audio_list = implode(',', $audio_ids);
$check_sql = "SELECT COUNT(*) as count FROM soal_listening 
              WHERE id_audio IN ($audio_list) 
              AND (id_soal < $question_ids_start OR id_soal > $question_ids_end)";

$result = $conn->query($check_sql);
$row = $result->fetch_assoc();

if ($row['count'] > 0) {
    die("❌ ABORTED: Found {$row['count']} other questions using these audio files outside the target range. Cannot safely delete audio.\n");
}

echo "Safety check passed. No other questions use Audio IDs $audio_list.\n\n";

// 2. Delete Questions
$del_q_sql = "DELETE FROM soal_listening WHERE id_soal BETWEEN $question_ids_start AND $question_ids_end";
if ($conn->query($del_q_sql)) {
    echo "✅ Deleted " . $conn->affected_rows . " questions (IDs $question_ids_start-$question_ids_end).\n";
} else {
    echo "❌ Error deleting questions: " . $conn->error . "\n";
}

// 3. Delete Audio
$del_a_sql = "DELETE FROM audio_listening WHERE id_audio IN ($audio_list)";
if ($conn->query($del_a_sql)) {
    echo "✅ Deleted " . $conn->affected_rows . " audio records (IDs $audio_list).\n";
} else {
    echo "❌ Error deleting audio: " . $conn->error . "\n";
}

echo "\nCleanup complete.\n";
echo "Please delete this script after use.";
?>