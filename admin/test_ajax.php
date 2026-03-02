<?php
session_start();
$_POST['id_audio'] = 84;
$_POST['jumlah'] = 2;
$_POST['prompt'] = '';
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

ob_start();
require_once __DIR__ . '/ajax_generate_soal_listening.php';
$json = ob_get_clean();

echo "Response from ajax:\n";
echo $json;
