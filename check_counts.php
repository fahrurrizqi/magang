<?php
require_once __DIR__ . '/includes/config.php';

echo "--- Current Question Counts ---\n";

$queries = [
    "Listening Total" => "SELECT COUNT(*) as c FROM soal_listening",
    "Listening Part A" => "SELECT COUNT(sl.id_soal) as c FROM soal_listening sl JOIN audio_listening al ON sl.id_audio = al.id_audio WHERE al.tipe_part = 'A'",
    "Listening Part B" => "SELECT COUNT(sl.id_soal) as c FROM soal_listening sl JOIN audio_listening al ON sl.id_audio = al.id_audio WHERE al.tipe_part = 'B'",
    "Listening Part C" => "SELECT COUNT(sl.id_soal) as c FROM soal_listening sl JOIN audio_listening al ON sl.id_audio = al.id_audio WHERE al.tipe_part = 'C'",
    "Structure Part A (Sentence Completion)" => "SELECT COUNT(*) as c FROM soal_structure WHERE sub_type='structure'",
    "Structure Part B (Written Expression)" => "SELECT COUNT(*) as c FROM soal_structure WHERE sub_type='written_expression'",
    "Reading Total" => "SELECT COUNT(*) as c FROM soal_reading"
];

foreach ($queries as $label => $q) {
    if ($res = $conn->query($q)) {
        $row = $res->fetch_assoc();
        echo sprintf("%-40s : %d\n", $label, $row['c']);
    } else {
        echo sprintf("%-40s : ERROR (%s)\n", $label, $conn->error);
    }
}
?>
