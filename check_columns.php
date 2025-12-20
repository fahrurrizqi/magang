<?php
require_once 'includes/config.php';

function checkTable($tableName)
{
    global $conn;
    echo "Checking table: $tableName\n";
    $result = $conn->query("DESCRIBE $tableName");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo " - " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    } else {
        echo "Table does not exist or error: " . $conn->error . "\n";
    }
    echo "\n";
}

checkTable('audio_listening');
checkTable('teks_bacaan');
?>