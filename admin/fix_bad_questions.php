<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

// IDs identified by scan on 2026-01-01
$ids_structure = [135, 136, 137, 138, 139, 140, 141, 142, 143, 144, 145, 146, 147, 148];
$ids_reading = [86, 87];

echo "Starting cleanup of identified bad questions...\n";
echo "================================================\n\n";

// Delete Structure
if (!empty($ids_structure)) {
    $ids = implode(',', $ids_structure);
    $sql = "DELETE FROM soal_structure WHERE id_soal IN ($ids)";
    if ($conn->query($sql)) {
        echo "✅ Deleted " . $conn->affected_rows . " bad structure questions.\n";
        echo "   (IDs: $ids)\n";
    } else {
        echo "❌ Error deleting structure questions: " . $conn->error . "\n";
    }
}

// Delete Reading
if (!empty($ids_reading)) {
    $ids = implode(',', $ids_reading);
    $sql = "DELETE FROM soal_reading WHERE id_soal IN ($ids)";
    if ($conn->query($sql)) {
        echo "✅ Deleted " . $conn->affected_rows . " bad reading questions.\n";
        echo "   (IDs: $ids)\n";
    } else {
        echo "❌ Error deleting reading questions: " . $conn->error . "\n";
    }
}

echo "\n================================================\n";
echo "Cleanup complete.\n";
echo "Please delete this script after use.";
?>