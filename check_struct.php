<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $conn->query("SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d FROM soal_structure WHERE sub_type = 'written_expression' LIMIT 5");
echo "<pre>";
while ($row = $stmt->fetch_assoc()) {
    print_r($row);
}
echo "</pre>";
?>
