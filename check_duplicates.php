<?php
// Quick diagnostic script to check for duplicate questions and data quality
require_once 'includes/config.php';

echo "<h2>Diagnostic Report - Question Quality</h2>";

// 1. Check for duplicate questions in structure
echo "<h3>1. Duplicate Structure Questions</h3>";
$result = $conn->query("
    SELECT pertanyaan, COUNT(*) as count 
    FROM soal_structure 
    GROUP BY pertanyaan 
    HAVING count > 1
    ORDER BY count DESC
");

if ($result->num_rows > 0) {
    echo "<div style='color: red;'><strong>Found " . $result->num_rows . " duplicate structure questions!</strong></div>";
    while ($row = $result->fetch_assoc()) {
        echo "- \"" . htmlspecialchars(substr($row['pertanyaan'], 0, 100)) . "...\" (appears " . $row['count'] . " times)<br>";
    }
} else {
    echo "<div style='color: green;'>✓ No duplicate structure questions</div>";
}

// 2. Check for duplicate questions in reading
echo "<h3>2. Duplicate Reading Questions</h3>";
$result = $conn->query("
    SELECT pertanyaan, COUNT(*) as count 
    FROM soal_reading 
    GROUP BY pertanyaan 
    HAVING count > 1
    ORDER BY count DESC
");

if ($result->num_rows > 0) {
    echo "<div style='color: red;'><strong>Found " . $result->num_rows . " duplicate reading questions!</strong></div>";
    while ($row = $result->fetch_assoc()) {
        echo "- \"" . htmlspecialchars(substr($row['pertanyaan'], 0, 100)) . "...\" (appears " . $row['count'] . " times)<br>";
    }
} else {
    echo "<div style='color: green;'>✓ No duplicate reading questions</div>";
}

// 3. Check for placeholder text in options
echo "<h3>3. Questions with Placeholder Options</h3>";
$result = $conn->query("
    SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d
    FROM soal_reading 
    WHERE opsi_a LIKE '%Option A%' 
       OR opsi_a LIKE '%First possible%'
       OR opsi_a LIKE '%Option%answer%'
    LIMIT 5
");

if ($result->num_rows > 0) {
    echo "<div style='color: red;'><strong>Found placeholder options in reading questions!</strong></div>";
    while ($row = $result->fetch_assoc()) {
        echo "<div style='border: 1px solid red; padding: 10px; margin: 10px 0;'>";
        echo "<strong>ID: " . $row['id_soal'] . "</strong><br>";
        echo "Q: " . htmlspecialchars(substr($row['pertanyaan'], 0, 100)) . "<br>";
        echo "A: " . htmlspecialchars($row['opsi_a']) . "<br>";
        echo "</div>";
    }
} else {
    echo "<div style='color: green;'>✓ No placeholder options found in reading</div>";
}

// Same check for structure
$result = $conn->query("
    SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d
    FROM soal_structure 
    WHERE opsi_a LIKE '%Option A%' 
       OR opsi_a LIKE '%First possible%'
       OR opsi_a LIKE '%Option%answer%'
    LIMIT 5
");

if ($result->num_rows > 0) {
    echo "<div style='color: red;'><strong>Found placeholder options in structure questions!</strong></div>";
    while ($row = $result->fetch_assoc()) {
        echo "<div style='border: 1px solid red; padding: 10px; margin: 10px 0;'>";
        echo "<strong>ID: " . $row['id_soal'] . "</strong><br>";
        echo "Q: " . htmlspecialchars(substr($row['pertanyaan'], 0, 100)) . "<br>";
        echo "A: " . htmlspecialchars($row['opsi_a']) . "<br>";
        echo "</div>";
    }
} else {
    echo "<div style='color: green;'>✓ No placeholder options found in structure</div>";
}

// 4. Check reading passage distribution
echo "<h3>4. Reading Passage Distribution</h3>";
$result = $conn->query("
    SELECT id_teks, COUNT(*) as question_count
    FROM soal_reading
    GROUP BY id_teks
    ORDER BY id_teks
");

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Passage ID</th><th>Question Count</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>" . $row['id_teks'] . "</td><td>" . $row['question_count'] . "</td></tr>";
}
echo "</table>";

// 5. Check total question counts
echo "<h3>5. Total Question Counts</h3>";
$listening = $conn->query("SELECT COUNT(*) as count FROM soal_listening")->fetch_assoc()['count'];
$structure = $conn->query("SELECT COUNT(*) as count FROM soal_structure")->fetch_assoc()['count'];
$reading = $conn->query("SELECT COUNT(*) as count FROM soal_reading")->fetch_assoc()['count'];

echo "Listening: $listening (need at least 48)<br>";
echo "Structure: $structure (need at least 40)<br>";
echo "Reading: $reading (need at least 50)<br>";

// 6. Check for "exciting" and "field trip" duplicate
echo "<h3>6. Check 'exciting - field trip' Duplicate</h3>";
$result = $conn->query("
    SELECT id_soal, pertanyaan 
    FROM soal_structure 
    WHERE pertanyaan LIKE '%exciting%' 
       OR pertanyaan LIKE '%field trip%'
");

if ($result->num_rows > 0) {
    echo "Found " . $result->num_rows . " questions with 'exciting' or 'field trip':<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID " . $row['id_soal'] . ": " . htmlspecialchars(substr($row['pertanyaan'], 0, 150)) . "<br>";
    }
}
?>