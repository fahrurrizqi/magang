<?php
// Script to clean placeholder questions from database
require_once 'includes/config.php';

echo "<h2>Cleaning Placeholder Questions</h2>";

// Delete questions with placeholder text in options
$deleted_reading = 0;
$deleted_structure = 0;

// Clean reading questions
$result = $conn->query("
    DELETE FROM soal_reading 
    WHERE opsi_a LIKE '%Option A%' 
       OR opsi_a LIKE '%First possible%'
       OR opsi_a LIKE '%Option related%'
       OR opsi_a LIKE '%Alternative explanation%'
       OR opsi_a LIKE '%Different perspective%'
       OR opsi_a LIKE '%Contrasting view%'
       OR pertanyaan LIKE '%The word ___ in the passage is closest in meaning to%'
       OR pertanyaan LIKE '%word % in the passage%'
");

if ($result) {
    $deleted_reading = $conn->affected_rows;
    echo "<div style='color: green;'>✓ Deleted $deleted_reading placeholder reading questions</div>";
} else {
    echo "<div style='color: red;'>Error: " . $conn->error . "</div>";
}

// Clean structure questions
$result = $conn->query("
    DELETE FROM soal_structure 
    WHERE opsi_a LIKE '%Option A%' 
       OR opsi_a LIKE '%First possible%'
       OR opsi_a LIKE '%Option related%'
");

if ($result) {
    $deleted_structure = $conn->affected_rows;
    echo "<div style='color: green;'>✓ Deleted $deleted_structure placeholder structure questions</div>";
} else {
    echo "<div style='color: red;'>Error: " . $conn->error . "</div>";
}

// Clean listening questions
$result = $conn->query("
    DELETE FROM soal_listening 
    WHERE opsi_a LIKE '%Option A%' 
       OR opsi_a LIKE '%First possible%'
");

if ($result) {
    $deleted_listening = $conn->affected_rows;
    echo "<div style='color: green;'>✓ Deleted $deleted_listening placeholder listening questions</div>";
} else {
    echo "<div style='color: red;'>Error: " . $conn->error . "</div>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "Total cleaned: " . ($deleted_reading + $deleted_structure + $deleted_listening) . " placeholder questions<br><br>";

// Show remaining counts
$reading_count = $conn->query("SELECT COUNT(*) as c FROM soal_reading")->fetch_assoc()['c'];
$structure_count = $conn->query("SELECT COUNT(*) as c FROM soal_structure")->fetch_assoc()['c'];
$listening_count = $conn->query("SELECT COUNT(*) as c FROM soal_listening")->fetch_assoc()['c'];

echo "Remaining questions:<br>";
echo "- Reading: $reading_count<br>";
echo "- Structure: $structure_count<br>";
echo "- Listening: $listening_count<br>";

if ($reading_count < 50 || $structure_count < 40 || $listening_count < 48) {
    echo "<br><div style='background: #fff3cd; padding: 15px; border: 1px solid #ffc107;'>";
    echo "<strong>⚠️ Warning:</strong> Not enough questions for a full test!<br>";
    echo "Need to import:<br>";
    if ($reading_count < 50)
        echo "- At least " . (50 - $reading_count) . " more reading questions<br>";
    if ($structure_count < 40)
        echo "- At least " . (40 - $structure_count) . " more structure questions<br>";
    if ($listening_count < 48)
        echo "- At least " . (48 - $listening_count) . " more listening questions<br>";
    echo "</div>";
}
?>