<?php
// Debug script to check reading passages
require_once 'includes/config.php';

echo "<h2>Checking Reading Passages (Teks Bacaan)</h2>";

// 1. Check table existence
$result = $conn->query("SHOW TABLES LIKE 'teks_bacaan'");
if ($result->num_rows == 0) {
    die("ERROR: Table 'teks_bacaan' does not exist!");
}

// 2. Check row count
$result = $conn->query("SELECT COUNT(*) as count FROM teks_bacaan");
$row = $result->fetch_assoc();
echo "Total passages: " . $row['count'] . "<br>";

// 3. Check specific passage IDs used in questions
$result = $conn->query("SELECT DISTINCT id_teks FROM soal_reading LIMIT 5");
echo "<h3>Passage IDs used in Questions:</h3>";
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id_teks'];
        echo "ID: $id - ";

        // Check if this ID exists in teks_bacaan
        $check = $conn->query("SELECT id_teks, judul FROM teks_bacaan WHERE id_teks = $id");
        if ($check->num_rows > 0) {
            $data = $check->fetch_assoc();
            echo "FOUND (Title: " . $data['judul'] . ")<br>";
        } else {
            echo "MISSING IN DATABASE<br>";
        }
    }
} else {
    echo "No reading questions found.<br>";
}

// 4. Dump first few characters of a passage if exists
$result = $conn->query("SELECT * FROM teks_bacaan LIMIT 1");
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<h3>Sample Passage:</h3>";
    echo "ID: " . $row['id_teks'] . "<br>";
    echo "Content Preview: " . htmlspecialchars(substr($row['isi_teks'], 0, 100)) . "...";
}
?>