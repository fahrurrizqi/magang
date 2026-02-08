<?php
require_once 'includes/config.php';
$sql = "ALTER TABLE jawaban_user ADD UNIQUE KEY IF NOT EXISTS unique_answer (id_user, id_soal, test_session);";
if ($conn->query($sql)) {
    echo "Success: Unique key added or already exists.";
} else {
    echo "Error: " . $conn->error;
}
?>
