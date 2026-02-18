<?php
/**
 * Test Script for Assessment Engine
 * 
 * Tests all three question generation methodologies:
 * - Template-Based Generation
 * - Passage-Driven Generation
 * - Rule-Based Grammar Generation
 * 
 * Also tests MMP, Validation, and Quality Assessment
 */

// Load required files
require_once 'includes/config.php';
require_once 'includes/assessment_engine/autoload.php';

echo "=== Assessment Engine Test Suite ===\n\n";

// Initialize the Assessment Engine
$engine = new AssessmentEngine($conn);

$testResults = [
    'passed' => 0,
    'failed' => 0,
    'tests' => []
];

/**
 * Test 1: Template Generation
 */
echo "Test 1: Template-Based Generation\n";
echo "-----------------------------------\n";

try {
    // Test generating from template
    $result = $engine->generateFromTemplate(null, 1, [
        'section' => 'reading',
        'type' => 'main_idea'
    ]);
    
    if (!empty($result['questions'])) {
        $question = $result['questions'][0];
        echo "✓ Generated question: " . substr($question['question_stem'], 0, 50) . "...\n";
        echo "  Type: " . $question['question_type'] . "\n";
        echo "  Section: " . $question['section'] . "\n";
        
        // Validate the question
        $validation = $engine->validateQuestion($question);
        echo "  Validation: " . $validation['validation_status'] . "\n";
        
        // Assess quality
        $quality = $engine->assessQuality($question);
        echo "  Quality Score: " . $quality['overall_score'] . "/100\n";
        
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Template Generation', 'status' => 'passed'];
    } else {
        echo "✗ Failed to generate question\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Template Generation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Template Generation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 2: Passage Generation
 */
echo "Test 2: Passage-Based Generation\n";
echo "----------------------------------\n";

try {
    $samplePassage = "The history of computing dates back to ancient times when humans first used tools to count. 
The abacus, invented in ancient Mesopotamia, is considered one of the first computing devices. 
In the 19th century, Charles Babbage designed the Analytical Engine, a mechanical computer that was never completed. 
The development of electronic computers in the 1940s marked a major breakthrough in computing technology. 
Today, computers are ubiquitous and essential in modern society.";

    $result = $engine->generateFromPassage($samplePassage, 'main_idea', 1);
    
    if (!empty($result['questions'])) {
        $question = $result['questions'][0];
        echo "✓ Generated question: " . substr($question['question_stem'], 0, 50) . "...\n";
        echo "  Type: " . $question['question_type'] . "\n";
        
        // Validate
        $validation = $engine->validateQuestion($question);
        echo "  Validation: " . $validation['validation_status'] . "\n";
        
        // Quality
        $quality = $engine->assessQuality($question);
        echo "  Quality Score: " . $quality['overall_score'] . "/100\n";
        
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Passage Generation', 'status' => 'passed'];
    } else {
        echo "✗ Failed to generate question\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Passage Generation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Passage Generation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 3: Grammar Generation
 */
echo "Test 3: Grammar-Based Generation\n";
echo "---------------------------------\n";

try {
    $result = $engine->generateFromGrammarRule(null, 1);
    
    if (!empty($result['questions'])) {
        $question = $result['questions'][0];
        echo "✓ Generated question: " . substr($question['question_stem'], 0, 50) . "...\n";
        echo "  Type: " . $question['question_type'] . "\n";
        echo "  Section: " . $question['section'] . "\n";
        echo "  Correct Answer: " . $question['correct_answer'] . "\n";
        
        // Validate
        $validation = $engine->validateQuestion($question);
        echo "  Validation: " . $validation['validation_status'] . "\n";
        
        // Quality
        $quality = $engine->assessQuality($question);
        echo "  Quality Score: " . $quality['overall_score'] . "/100\n";
        
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Grammar Generation', 'status' => 'passed'];
    } else {
        echo "✗ Failed to generate question\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Grammar Generation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Grammar Generation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 4: Similarity Calculation
 */
echo "Test 4: Similarity Calculation\n";
echo "-------------------------------\n";

try {
    $text1 = "What is the main topic of this passage?";
    $text2 = "What is the main idea of this passage?";
    
    $similarity = $engine->calculateSimilarity($text1, $text2);
    echo "Text 1: \"$text1\"\n";
    echo "Text 2: \"$text2\"\n";
    echo "Similarity: $similarity%\n";
    
    if ($similarity >= 80) {
        echo "✓ Similarity calculation works correctly\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Similarity Calculation', 'status' => 'passed'];
    } else {
        echo "✗ Similarity calculation might be off\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Similarity Calculation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Similarity Calculation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 5: Multiple Question Generation
 */
echo "Test 5: Multiple Question Generation\n";
echo "------------------------------------\n";

try {
    $samplePassage = "Photosynthesis is the process by which plants convert light energy into chemical energy. 
This process occurs in the chloroplasts of plant cells. The main inputs are carbon dioxide and water, 
and the outputs are glucose and oxygen. Light energy is captured by chlorophyll, the green pigment in plants.";
    
    // Generate multiple question types
    $types = ['main_idea', 'vocabulary', 'inference', 'detail'];
    $allQuestions = [];
    
    foreach ($types as $type) {
        $result = $engine->generateFromPassage($samplePassage, $type, 1);
        if (!empty($result['questions'])) {
            $allQuestions = array_merge($allQuestions, $result['questions']);
        }
    }
    
    echo "Generated " . count($allQuestions) . " questions from passage\n";
    
    if (count($allQuestions) >= 3) {
        echo "✓ Multiple question generation works\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Multiple Generation', 'status' => 'passed'];
    } else {
        echo "✗ Expected at least 3 questions\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Multiple Generation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Multiple Generation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 6: Hybrid Generation
 */
echo "Test 6: Hybrid Generation\n";
echo "--------------------------\n";

try {
    $config = [
        'template' => [
            'id' => null,
            'count' => 1,
            'params' => ['section' => 'listening', 'type' => 'main_idea']
        ],
        'grammar' => [
            'id' => null,
            'count' => 1
        ]
    ];
    
    $result = $engine->generateHybrid($config);
    
    $totalQuestions = $result['total_questions'] ?? 0;
    echo "Generated $totalQuestions questions using hybrid method\n";
    
    if ($totalQuestions >= 2) {
        echo "✓ Hybrid generation works\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Hybrid Generation', 'status' => 'passed'];
    } else {
        echo "✗ Expected at least 2 questions\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Hybrid Generation', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Hybrid Generation', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 7: Grammar Categories
 */
echo "Test 7: Grammar Categories Access\n";
echo "---------------------------------\n";

try {
    $grammarGenerator = new GrammarGenerator($conn);
    $categories = $grammarGenerator->getCategories();
    
    echo "Available grammar categories:\n";
    foreach ($categories as $cat) {
        echo "  - $cat\n";
    }
    
    if (count($categories) >= 5) {
        echo "✓ Grammar categories retrieved successfully\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Grammar Categories', 'status' => 'passed'];
    } else {
        echo "✗ Expected at least 5 categories\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Grammar Categories', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Grammar Categories', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 8: Quality Assessment
 */
echo "Test 8: Quality Assessment\n";
echo "--------------------------\n";

try {
    $qualityAssessor = new QualityAssessor($conn);
    
    $sampleQuestion = [
        'question_stem' => 'What is the main topic of this passage about science?',
        'option_a' => 'The history and development of scientific methods',
        'option_b' => 'A minor detail about experiments',
        'option_c' => 'Something completely unrelated',
        'option_d' => 'Another topic entirely',
        'correct_answer' => 'A',
        'explanation' => 'The passage primarily discusses the history of scientific methods.',
        'cognitive_level' => 2,
        'difficulty_weight' => 5,
        'section' => 'reading',
        'question_type' => 'main_idea'
    ];
    
    $assessment = $qualityAssessor->assess($sampleQuestion);
    
    echo "Overall Quality Score: " . $assessment['overall_score'] . "/100\n";
    echo "Quality Level: " . $assessment['quality_level'] . "\n";
    echo "Breakdown:\n";
    echo "  - Distractor Quality: " . $assessment['breakdown']['distractor_quality']['score'] . "\n";
    echo "  - Stem Clarity: " . $assessment['breakdown']['stem_clarity']['score'] . "\n";
    echo "  - Answer Key: " . $assessment['breakdown']['answer_key']['score'] . "\n";
    echo "  - Cognitive Alignment: " . $assessment['breakdown']['cognitive_alignment']['score'] . "\n";
    
    if ($assessment['overall_score'] >= 60) {
        echo "✓ Quality assessment works\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Quality Assessment', 'status' => 'passed'];
    } else {
        echo "✗ Quality score below threshold\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Quality Assessment', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Quality Assessment', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 9: Validation Engine
 */
echo "Test 9: Validation Engine\n";
echo "-------------------------\n";

try {
    $validator = new ValidationEngine($conn);
    
    $validQuestion = [
        'question_stem' => 'What is the main topic?',
        'option_a' => 'Correct answer option',
        'option_b' => 'Wrong answer 1',
        'option_c' => 'Wrong answer 2',
        'option_d' => 'Wrong answer 3',
        'correct_answer' => 'A',
        'section' => 'reading',
        'question_type' => 'main_idea',
        'cognitive_level' => 2,
        'difficulty_weight' => 5
    ];
    
    $validation = $validator->validate($validQuestion);
    
    echo "Validation Status: " . $validation['validation_status'] . "\n";
    echo "Is Valid: " . ($validation['is_valid'] ? 'Yes' : 'No') . "\n";
    
    if ($validation['is_valid']) {
        echo "✓ Validation works correctly\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'Validation Engine', 'status' => 'passed'];
    } else {
        echo "✗ Validation failed unexpectedly\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'Validation Engine', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'Validation Engine', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Test 10: MMP (Minimal Modification Protocol)
 */
echo "Test 10: MMP - Similarity Check\n";
echo "--------------------------------\n";

try {
    $mmp = new MinimalModificationProtocol($conn);
    
    // Test similarity calculation directly
    $original = "What does the professor mean by his statement?";
    $variation = "What does the professor suggest about the topic?";
    
    $similarity = $mmp->calculateSimilarity($original, $variation);
    echo "Original: \"$original\"\n";
    echo "Variation: \"$variation\"\n";
    echo "Similarity: $similarity%\n";
    echo "Difference: " . (100 - $similarity) . "%\n";
    
    if ($similarity < 85) {
        echo "✓ MMP similarity check works\n";
        $testResults['passed']++;
        $testResults['tests'][] = ['name' => 'MMP Similarity', 'status' => 'passed'];
    } else {
        echo "✗ Similarity too high\n";
        $testResults['failed']++;
        $testResults['tests'][] = ['name' => 'MMP Similarity', 'status' => 'failed'];
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    $testResults['failed']++;
    $testResults['tests'][] = ['name' => 'MMP Similarity', 'status' => 'failed', 'error' => $e->getMessage()];
}

echo "\n";

/**
 * Summary
 */
echo "=== Test Summary ===\n";
echo "Passed: " . $testResults['passed'] . "\n";
echo "Failed: " . $testResults['failed'] . "\n";
echo "Total: " . ($testResults['passed'] + $testResults['failed']) . "\n";
echo "Success Rate: " . round(($testResults['passed'] / ($testResults['passed'] + $testResults['failed'])) * 100, 1) . "%\n";

echo "\n=== Test Complete ===\n";
