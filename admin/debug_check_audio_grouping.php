<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

echo "Checking Listening Audio Grouping...\n";
echo "====================================\n\n";

$sql = "SELECT id_audio, COUNT(*) as count, MIN(id_soal) as min_id, MAX(id_soal) as max_id 
        FROM soal_listening 
        GROUP BY id_audio 
        HAVING count > 5
        ORDER BY count DESC";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "Found audio IDs with suspiciously high question counts:\n";
    while ($row = $result->fetch_assoc()) {
        echo "- Audio ID {$row['id_audio']}: {$row['count']} questions (IDs {$row['min_id']} to {$row['max_id']})\n";
    }
} else {
    echo "No audio groups with > 5 questions found. Data looks normal in terms of grouping size.\n";
}

echo "\nCheck completed.\n";
?>