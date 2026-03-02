<?php
$_POST['id_audio'] = 84;
$_POST['jumlah'] = 2;
$_POST['prompt'] = '';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

// Output buffering to catch the JSON
ob_start();
require_once __DIR__ . '/admin/ajax_generate_soal_listening.php';
$json = ob_get_clean();

echo "Response from ajax:\n";
echo $json;
