<?php
// Diagnostic script for Structure section
require_once __DIR__ . '/../includes/config.php';

echo "<h2>Structure Data Analysis</h2>";

// 1. Check for Duplicate Questions (Exact same question text)
echo "<h3>1. Duplicate Questions (Exact Text)</h3>";
$stmt = $conn->prepare("
    SELECT pertanyaan, COUNT(*) as c 
    FROM soal_structure 
    GROUP BY pertanyaan 
    HAVING c > 1
    ORDER BY c DESC
");
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    echo "Found duplicate questions:<br>";
    while ($row = $res->fetch_assoc()) {
        echo "- " . htmlspecialchars(substr($row['pertanyaan'], 0, 50)) . "... (" . $row['c'] . " times)<br>";
    }
} else {
    echo "No exact duplicates found.<br>";
}

// 2. Check for Duplicate Options in the Same Question
echo "<h3>2. Duplicate Options</h3>";
$stmt = $conn->prepare("SELECT * FROM soal_structure");
$stmt->execute();
$res = $stmt->get_result();

$issues = 0;
while ($row = $res->fetch_assoc()) {
    $opts = [
        'A' => $row['opsi_a'],
        'B' => $row['opsi_b'],
        'C' => $row['opsi_c'],
        'D' => $row['opsi_d']
    ];
    $counts = array_count_values($opts);
    foreach ($counts as $val => $c) {
        if ($c > 1) {
            echo "ID " . $row['id_soal'] . ": Duplicate option '$val' found $c times.<br>";
            $issues++;
            break; // just report once per question
        }
    }
}
if ($issues == 0)
    echo "No duplicate options found.<br>";

// 3. Check for Malformed Options (e.g., 'A. Answer')
echo "<h3>3. Malformed Options</h3>";
$stmt = $conn->prepare("
    SELECT id_soal, opsi_a, opsi_b, opsi_c, opsi_d 
    FROM soal_structure 
    WHERE 
       opsi_a LIKE 'A.%' OR 
       opsi_b LIKE 'B.%' OR 
       opsi_c LIKE 'C.%' OR 
       opsi_d LIKE 'D.%'
");
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {
    echo "Found " . $res->num_rows . " questions with 'A.', 'B.', etc. prefixes in options (should be clean):<br>";
    while ($row = $res->fetch_assoc()) {
        echo "ID " . $row['id_soal'] . ": " . htmlspecialchars($row['opsi_a']) . " ...<br>";
    }
} else {
    echo "No malformed prefix options found.<br>";
}

// 4. Check for 'CONFUSING' ABCD (User reported confusing ABCD)
// Maybe checking for very short options or options that look like keys?
echo "<h3>4. Suspiciously Short Options or Metadata</h3>";
$stmt = $conn->prepare("
    SELECT id_soal, opsi_a, opsi_b, opsi_c, opsi_d 
    FROM soal_structure
    WHERE LENGTH(opsi_a) < 2 OR opsi_a = 'A'
");
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        echo "ID " . $row['id_soal'] . " has very short option A: " . htmlspecialchars($row['opsi_a']) . "<br>";
    }
} else {
    echo "No suspicious short options found.<br>";
}
?>