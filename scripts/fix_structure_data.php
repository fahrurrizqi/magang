<?php
// Script to clean up Structure Question Data
// Run this by visiting it in your browser: /scripts/fix_structure_data.php

require_once __DIR__ . '/../includes/config.php';

echo "<h1>Structure Data Cleanup</h1>";

// 1. Remove prefixes from Options (e.g. "A. House" -> "House")
echo "<h3>1. Cleaning Option Prefixes...</h3>";
$columns = ['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d'];
$count = 0;

foreach ($columns as $col) {
    // Check for 'A. ', 'A.', '(A) ', etc. for each letter corresponding to the column? 
    // Actually usually opsi_a starts with A, opsi_b with B.
    $letter = strtoupper(substr($col, 5)); // A, B, C, D

    $prefix1 = "$letter. ";
    $prefix2 = "$letter.";

    $sql = "UPDATE soal_structure SET $col = SUBSTRING($col, 4) WHERE $col LIKE '$prefix1%'";
    if ($conn->query($sql) === TRUE) {
        $affected = $conn->affected_rows;
        if ($affected > 0)
            echo "Fixed $affected rows in $col (removed '$prefix1')<br>";
        $count += $affected;
    }

    $sql = "UPDATE soal_structure SET $col = SUBSTRING($col, 3) WHERE $col LIKE '$prefix2%' AND $col NOT LIKE '$prefix1%'";
    if ($conn->query($sql) === TRUE) {
        $affected = $conn->affected_rows;
        if ($affected > 0)
            echo "Fixed $affected rows in $col (removed '$prefix2')<br>";
        $count += $affected;
    }
}

if ($count == 0)
    echo "No prefixes found to clean.<br>";


// 2. Detect and Remove Duplicate Questions (Keep lowest ID)
echo "<h3>2. Removing Duplicate Questions...</h3>";
$sql = "
    SELECT MIN(id_soal) as keep_id, pertanyaan, COUNT(*) as cnt
    FROM soal_structure
    GROUP BY pertanyaan
    HAVING cnt > 1
";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "Found " . $result->num_rows . " sets of duplicates:<br>";

    while ($row = $result->fetch_assoc()) {
        $keep_id = $row['keep_id'];
        $q_text = $conn->real_escape_string($row['pertanyaan']); // Handle quotes safely

        // Delete all others
        $del_sql = "DELETE FROM soal_structure WHERE pertanyaan = ? AND id_soal != ?";
        $stmt_del = $conn->prepare("DELETE FROM soal_structure WHERE pertanyaan = ? AND id_soal != ?");
        $stmt_del->bind_param("si", $row['pertanyaan'], $keep_id);

        if ($stmt_del->execute()) {
            echo "- Kept ID $keep_id, deleted duplicates for question: " . htmlspecialchars(substr($row['pertanyaan'], 0, 50)) . "...<br>";
        } else {
            echo "Error deleting duplicates for ID $keep_id: " . $conn->error . "<br>";
        }
    }
} else {
    echo "No duplicate questions found based on text.<br>";
}

// 3. Fix "Confusing ABCD" where option text is just "A", "B" etc. (Placeholder)
echo "<h3>3. Checking for Placeholder Options...</h3>";
$sql = "SELECT id_soal FROM soal_structure WHERE opsi_a = 'A' AND opsi_b = 'B'";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    echo "Found " . $result->num_rows . " questions with placeholder options (A, B, C, D). Deleting them...<br>";
    $ids = [];
    while ($row = $result->fetch_assoc())
        $ids[] = $row['id_soal'];

    $id_list = implode(',', $ids);
    $conn->query("DELETE FROM soal_structure WHERE id_soal IN ($id_list)");
    echo "Deleted IDs: $id_list<br>";
} else {
    echo "No placeholder options found.<br>";
}

// 4. Check for duplicate option values within a single question
echo "<h3>4. flagging Questions with Duplicate Options</h3>";
$sql = "SELECT * FROM soal_structure";
$result = $conn->query($sql);
$bad_ids = [];
while ($row = $result->fetch_assoc()) {
    $opts = [
        trim($row['opsi_a']),
        trim($row['opsi_b']),
        trim($row['opsi_c']),
        trim($row['opsi_d'])
    ];
    if (count(array_unique($opts)) < 4) {
        $bad_ids[] = $row['id_soal'];
    }
}

if (!empty($bad_ids)) {
    echo "Found " . count($bad_ids) . " questions where options contain duplicates (e.g. A and B are same). IDs: " . implode(', ', $bad_ids) . "<br>";
    echo "Please check manualy or delete them.<br>";
} else {
    echo "No internal duplicate options found.<br>";
}

echo "<br><strong>Done.</strong>";
?>