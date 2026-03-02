<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/ai_helper.php';

$config = getActiveAIProvider();
if ($config) {
    if (isset($config['api_key'])) {
        $config['api_key'] = substr($config['api_key'], 0, 8) . '...'; // hide full key
    }
    echo "Configured AI Provider:\n";
    print_r($config);
} else {
    echo "No AI provider configured or configuration is invalid.\n";
}
