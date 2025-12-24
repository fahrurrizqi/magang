<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

require_once 'includes/config.php';
require_once 'includes/settings.php';

// Check active API
$active = getSiteSetting('active_ai_api', 'None');
echo "Active API: " . $active . "\n";

if ($active) {
    $data = json_decode(getSiteSetting($active, '{}'), true);
    echo "Provider: " . ($data['provider'] ?? 'Unknown') . "\n";
    echo "Key: " . substr(($data['api_key'] ?? ''), 0, 5) . "...\n";
}

// Prepare Mock POST for Structure
$_POST['jumlah'] = 2;
$_POST['difficulty'] = 'medium';
$_POST['prompt'] = 'Subject Verb Agreement';
$_POST['instructions'] = 'Test';

echo "\n--- Testing Structure Generation ---\n";
ob_start();
include 'admin/ajax_generate_soal_structure.php';
$output = ob_get_clean();
echo "Response: " . $output . "\n";

// We won't test Reading/Listening as they require DB IDs (teks/audio), 
// but proving Structure works confirms the API connection logic.
?>