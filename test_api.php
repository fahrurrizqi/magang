<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/ai_helper.php';

$config = getActiveAIProvider();
echo "Testing API connection for " . $config['provider'] . "...\n";

try {
    $prompt = "Respond with 'Hello' and nothing else.";
    $start = microtime(true);
    $response = callAI($prompt, $config, 10);
    $end = microtime(true);
    echo "Response received in " . round($end - $start, 2) . "s: " . $response . "\n";
} catch (Exception $e) {
    echo "API Error: " . $e->getMessage() . "\n";
}
