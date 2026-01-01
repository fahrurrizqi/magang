<?php
require_once '../includes/config.php';
header('Content-Type: text/plain');

echo "Table Schema: audio_listening\n";
$result = $conn->query("DESCRIBE audio_listening");
while ($row = $result->fetch_assoc()) {
    echo "{$row['Field']} - {$row['Type']}\n";
}

echo "\nTable Schema: soal_listening\n";
$result = $conn->query("DESCRIBE soal_listening");
while ($row = $result->fetch_assoc()) {
    echo "{$row['Field']} - {$row['Type']}\n";
}
?>