<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/ai_helper.php';
require_once __DIR__ . '/includes/QuestionFactoryHelper.php';

$options = [
    'audio_id' => 84, // Audio ID from user URL
    'difficulty' => 'medium'
];

echo "Testing generation pipeline...\n";
$results = QuestionFactoryHelper::runPipeline('listening', 'A', 1, $options);
print_r($results);
