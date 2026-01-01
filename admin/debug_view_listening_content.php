<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

$ids = "179,180,181,208"; // Sample IDs from the large groups
echo "Checking Content for Suspicious Listening Questions (IDs $ids)...\n";

$sql = "SELECT id_soal, id_audio, pertanyaan FROM soal_listening WHERE id_soal IN ($ids)";
$result = $conn->query($sql);

if (!$result) {
    die("Error querying questions: " . $conn->error);
}

while ($row = $result->fetch_assoc()) {
    echo "[Question ID:{$row['id_soal']} linked to Audio ID:{$row['id_audio']}]\n";
    echo "   Question Text: " . substr(strip_tags($row['pertanyaan']), 0, 50) . "...\n";

    // Check audio table using CORRECT columns (judul, file_path)
    $audio_sql = "SELECT * FROM audio_listening WHERE id_audio = " . $row['id_audio'];
    $audio_res = $conn->query($audio_sql);
    if ($audio_row = $audio_res->fetch_assoc()) {
        echo "   -> Audio Title (judul): " . $audio_row['judul'] . "\n";
        echo "   -> Audio File (file_path): " . $audio_row['file_path'] . "\n";
        echo "   -> Audio Type (tipe_part): " . $audio_row['tipe_part'] . "\n";
        // Check if transcript contains the string
        if (isset($audio_row['transcript'])) {
            echo "   -> Audio Transcript Preview: " . substr(strip_tags($audio_row['transcript']), 0, 50) . "...\n";
        }
    } else {
        echo "   -> Audio ID {$row['id_audio']} NOT FOUND.\n";
    }
    echo "--------------------------------------------------\n";
}
?>