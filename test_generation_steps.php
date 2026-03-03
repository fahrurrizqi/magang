<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/ai_helper.php';
require_once __DIR__ . '/includes/QuestionFactoryHelper.php';

echo "1. Getting AI Config...\n";
$config = getActiveAIProvider();
if (!$config) die("No config!");

echo "2. Testing if Audio 84 exists...\n";
$qOptions = [ 'audio_id' => 84, 'difficulty' => 'medium' ];
// We can't call private method fetchListeningTranscriptById, but we can call generateQuestions 
// which will throw if passage not found.

try {
    echo "3. Calling generateQuestions for 1 question...\n";
    $start = microtime(true);
    $questions = QuestionFactoryHelper::generateQuestions('listening', 'A', 1, $qOptions);
    $end = microtime(true);
    echo "Generated in " . round($end - $start, 2) . "s\n";
    print_r($questions);
    
    // validate
    foreach($questions as $q) {
        $validation = QuestionFactoryHelper::validateQuestion($q);
        echo "Validation passes: " . ($validation['passes'] ? 'Yes' : 'No') . "\n";
        if (!$validation['passes']) {
            print_r($validation['plagiarism_result']['skip_reasons'] ?? "No reason");
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
