<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

$ids = "179,180,181,208"; // Sample start/end
echo "Checking Content for Listening Questions (IDs $ids)...\n";

$sql = "SELECT id_soal, id_audio, pertanyaan FROM soal_listening WHERE id_soal IN ($ids)";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo "[ID:{$row['id_soal']} Audio:{$row['id_audio']}] " . substr(strip_tags($row['pertanyaan']), 0, 50) . "...\n";

    // Also check audio table for description
    $audio_sql = "SELECT * FROM audio_listening WHERE id_audio = " . $row['id_audio'];
    $audio_res = $conn->query($audio_sql);
    if ($audio_row = $audio_res->fetch_assoc()) {
        echo "   -> Audio Desc: " . $audio_row['deskripsi'] . "\n";
        echo "   -> Audio Name: " . $audio_row['nama_file'] . "\n";
    }
}
?>