<?php
require_once '../includes/config.php';

header('Content-Type: text/plain');

echo "Scanning for problematic questions...\n";
echo "====================================\n\n";

$tables = ['soal_structure', 'soal_reading', 'soal_listening'];
$total_bad = 0;
$report = [];

foreach ($tables as $table) {
    echo "Checking table: $table\n";

    // Check for JSON artifacts
    $sql_json = "SELECT id_soal, pertanyaan FROM $table WHERE 
                 pertanyaan LIKE '%{%' OR 
                 pertanyaan LIKE '%}%' OR 
                 pertanyaan LIKE '%[%' OR 
                 pertanyaan LIKE '%]%' OR
                 pertanyaan LIKE '%```%'";

    $result = $conn->query($sql_json);
    if ($result->num_rows > 0) {
        $count = $result->num_rows;
        echo "- Found $count questions with potential JSON artifacts/code blocks.\n";
        $total_bad += $count;
        while ($row = $result->fetch_assoc()) {
            $preview = substr(strip_tags($row['pertanyaan']), 0, 50);
            $report[] = "[$table ID:{$row['id_soal']}] JSON Artifact: $preview...";
        }
    }

    // Check for "Invalid Data" or null strings
    $sql_invalid = "SELECT id_soal, pertanyaan FROM $table WHERE 
                    pertanyaan LIKE '%Invalid Data%' OR 
                    pertanyaan LIKE '%undefined%' OR
                    pertanyaan = '' OR
                    pertanyaan IS NULL";

    $result = $conn->query($sql_invalid);
    if ($result->num_rows > 0) {
        $count = $result->num_rows;
        echo "- Found $count questions with 'Invalid Data', 'undefined', or empty content.\n";
        $total_bad += $count;
        while ($row = $result->fetch_assoc()) {
            $report[] = "[$table ID:{$row['id_soal']}] Invalid Content: " . substr($row['pertanyaan'], 0, 30);
        }
    }

    // Check for AI Preamble
    $sql_ai = "SELECT id_soal, pertanyaan FROM $table WHERE 
               pertanyaan LIKE '%Here is%' OR 
               pertanyaan LIKE '%Here are%' OR
               pertanyaan LIKE '%Sure,%' OR
               pertanyaan LIKE '%Certainly%'";

    $result = $conn->query($sql_ai);
    if ($result->num_rows > 0) {
        $count = $result->num_rows;
        echo "- Found $count questions with AI conversation preamble.\n";
        $total_bad += $count;
        while ($row = $result->fetch_assoc()) {
            $report[] = "[$table ID:{$row['id_soal']}] AI Preamble: " . substr($row['pertanyaan'], 0, 30);
        }
    }

    // Check for Duplicate Options (e.g. Option A is "Option A")
    $sql_placeholder = "SELECT id_soal, opsi_a FROM $table WHERE 
                        opsi_a = 'Option A' OR 
                        opsi_a = 'A' OR
                        opsi_a LIKE '%Placeholder%'";

    $result = $conn->query($sql_placeholder);
    if ($result->num_rows > 0) {
        $count = $result->num_rows;
        echo "- Found $count questions with placeholder options (e.g. 'Option A').\n";
        $total_bad += $count;
        while ($row = $result->fetch_assoc()) {
            $report[] = "[$table ID:{$row['id_soal']}] Placeholder Option: " . substr($row['opsi_a'], 0, 30);
        }
    }

    echo "\n";
}

echo "====================================\n";
echo "Total Potential Bad Questions: $total_bad\n";
echo "====================================\n";
echo "Details (First 20):\n";
foreach (array_slice($report, 0, 20) as $line) {
    echo "$line\n";
}
if (count($report) > 20) {
    echo "... and " . (count($report) - 20) . " more.\n";
}

if ($total_bad > 0) {
    echo "\nTo delete these strings, creates a deletion script based on these IDs.\n";
} else {
    echo "\nYour database looks clean from these specific issues!\n";
}
