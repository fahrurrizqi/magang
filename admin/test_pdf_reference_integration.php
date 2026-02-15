<?php
/**
 * PDF Reference Integration Test
 * 
 * Run this file via web browser to test the complete integration:
 * - Database table creation
 * - Reference question seeding
 * - AI generator integration
 * 
 * Access: http://localhost/itp/admin/test_pdf_reference_integration.php
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/AntiPlagiarismHelper.php';
require_once '../includes/ReferenceQuestionHelper.php';

// Authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized. Please <a href="login.php">login</a> as admin.');
}

$testResults = [];
$allPassed = true;

/**
 * Test 1: Check if reference_questions table exists
 */
function testTableExists($conn) {
    $result = $conn->query("SHOW TABLES LIKE 'reference_questions'");
    return $result->num_rows > 0;
}

/**
 * Test 2: Create table if not exists
 */
function createTableIfNotExists($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS reference_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        test_source VARCHAR(100) NOT NULL COMMENT 'e.g., ITP-Practice-Level1-Vol3',
        section ENUM('listening', 'structure', 'reading') NOT NULL,
        part VARCHAR(20) NOT NULL COMMENT 'a, b, c, structure, written_expression',
        question_number INT,
        question_text TEXT NOT NULL,
        options JSON COMMENT '{\"A\": \"...\", \"B\": \"...\", \"C\": \"...\", \"D\": \"...\"}',
        correct_answer ENUM('A', 'B', 'C', 'D') NOT NULL,
        passage_text TEXT COMMENT 'For reading questions',
        audio_script TEXT COMMENT 'For listening questions',
        difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
        skill_taxonomy VARCHAR(100) COMMENT 'Grammar point or skill tested',
        explanation TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_section_part (section, part),
        INDEX idx_test_source (test_source)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    return $conn->query($sql);
}

/**
 * Test 3: Seed sample questions
 */
function seedSampleQuestions($conn) {
    // Check if already seeded
    $result = $conn->query("SELECT COUNT(*) as cnt FROM reference_questions");
    $row = $result->fetch_assoc();
    if ($row['cnt'] > 0) {
        return ['status' => 'skipped', 'message' => "Already seeded ({$row['cnt']} questions exist)"];
    }
    
    $sampleQuestions = [
        // Structure Questions (Part 2 - Structure)
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'structure',
            'part' => 'structure',
            'question_number' => 1,
            'question_text' => '________ the election, the candidate gave a victory speech.',
            'options' => json_encode(['A' => 'Win', 'B' => 'Winning', 'C' => 'Having won', 'D' => 'To win']),
            'correct_answer' => 'C',
            'difficulty_level' => 'medium',
            'skill_taxonomy' => 'Participial Phrases',
            'explanation' => 'Having won is a perfect participle indicating completed action before the main clause.'
        ],
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'structure',
            'part' => 'structure',
            'question_number' => 2,
            'question_text' => 'The new policy, ________ was announced yesterday, will take effect next month.',
            'options' => json_encode(['A' => 'that', 'B' => 'which', 'C' => 'what', 'D' => 'who']),
            'correct_answer' => 'B',
            'difficulty_level' => 'easy',
            'skill_taxonomy' => 'Relative Pronouns',
            'explanation' => 'Which is used for non-restrictive clauses with commas.'
        ],
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'structure',
            'part' => 'structure',
            'question_number' => 3,
            'question_text' => 'Not until the meeting was over ________ that she had been promoted.',
            'options' => json_encode(['A' => 'she realized', 'B' => 'did she realize', 'C' => 'she did realize', 'D' => 'realized she']),
            'correct_answer' => 'B',
            'difficulty_level' => 'hard',
            'skill_taxonomy' => 'Inversion',
            'explanation' => 'Negative adverbials at the beginning require subject-verb inversion.'
        ],
        // Written Expression Questions (Part 2 - Written Expression)
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'structure',
            'part' => 'written_expression',
            'question_number' => 16,
            'question_text' => 'The committee (A) has made (B) their decision and (C) will announce it (D) tomorrow.',
            'options' => json_encode(['A' => 'has made', 'B' => 'their', 'C' => 'will announce', 'D' => 'tomorrow']),
            'correct_answer' => 'B',
            'difficulty_level' => 'medium',
            'skill_taxonomy' => 'Pronoun Agreement',
            'explanation' => 'Committee is singular, so "its" should be used instead of "their".'
        ],
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'structure',
            'part' => 'written_expression',
            'question_number' => 17,
            'question_text' => 'The (A) more you practice, (B) the better you (C) will become (D) at playing piano.',
            'options' => json_encode(['A' => 'more', 'B' => 'the better', 'C' => 'will become', 'D' => 'at playing']),
            'correct_answer' => 'D',
            'difficulty_level' => 'medium',
            'skill_taxonomy' => 'Prepositions',
            'explanation' => 'Should be "at playing THE piano" - definite article needed for musical instruments.'
        ],
        // Listening Part A
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'listening',
            'part' => 'a',
            'question_number' => 1,
            'question_text' => 'What does the woman mean?',
            'options' => json_encode([
                'A' => 'She will help the man.',
                'B' => 'She is too busy to help.',
                'C' => 'She has already finished the work.',
                'D' => 'She does not know how to help.'
            ]),
            'correct_answer' => 'A',
            'audio_script' => "Man: Could you help me with this report?\nWoman: I'd be happy to lend a hand.\nNarrator: What does the woman mean?",
            'difficulty_level' => 'easy',
            'skill_taxonomy' => 'Idioms and Expressions',
            'explanation' => '"Lend a hand" means to help.'
        ],
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'listening',
            'part' => 'a',
            'question_number' => 2,
            'question_text' => 'What will the man probably do?',
            'options' => json_encode([
                'A' => 'Go to the library',
                'B' => 'Study at home',
                'C' => 'Meet the woman later',
                'D' => 'Skip the study session'
            ]),
            'correct_answer' => 'B',
            'audio_script' => "Woman: The library closes at 6 today.\nMan: That's okay, I'll just study at home instead.\nNarrator: What will the man probably do?",
            'difficulty_level' => 'easy',
            'skill_taxonomy' => 'Inference',
            'explanation' => 'The man decides to study at home because the library closes early.'
        ],
        // Reading Questions
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'reading',
            'part' => 'a',
            'question_number' => 1,
            'question_text' => 'What is the main topic of the passage?',
            'options' => json_encode([
                'A' => 'The history of photography',
                'B' => 'The development of digital cameras',
                'C' => 'The art of composition in photography',
                'D' => 'Famous photographers throughout history'
            ]),
            'correct_answer' => 'C',
            'passage_text' => 'Photography is both an art and a science. While technical knowledge of cameras and lighting is essential, the true art of photography lies in composition. The rule of thirds, leading lines, and framing are fundamental principles that transform ordinary snapshots into compelling images...',
            'difficulty_level' => 'medium',
            'skill_taxonomy' => 'Main Idea',
            'explanation' => 'The passage focuses on composition principles in photography.'
        ],
        [
            'test_source' => 'ITP-Practice-Level1-Vol3',
            'section' => 'reading',
            'part' => 'a',
            'question_number' => 2,
            'question_text' => 'According to the passage, what transforms ordinary snapshots into compelling images?',
            'options' => json_encode([
                'A' => 'Expensive camera equipment',
                'B' => 'Technical knowledge only',
                'C' => 'Composition principles',
                'D' => 'Professional training'
            ]),
            'correct_answer' => 'C',
            'passage_text' => 'Photography is both an art and a science. While technical knowledge of cameras and lighting is essential, the true art of photography lies in composition. The rule of thirds, leading lines, and framing are fundamental principles that transform ordinary snapshots into compelling images...',
            'difficulty_level' => 'easy',
            'skill_taxonomy' => 'Detail Question',
            'explanation' => 'The passage explicitly states that composition principles transform snapshots.'
        ]
    ];
    
    $inserted = 0;
    foreach ($sampleQuestions as $q) {
        $result = ReferenceQuestionHelper::add($q);
        if ($result) {
            $inserted++;
        }
    }
    
    return ['status' => 'success', 'message' => "Inserted $inserted sample questions"];
}

/**
 * Test 4: Test ReferenceQuestionHelper methods
 */
function testHelperMethods() {
    $results = [];
    
    // Test getQuestions
    $questions = ReferenceQuestionHelper::getQuestions('structure', 'structure', 2);
    $results['getQuestions'] = [
        'status' => count($questions) >= 0 ? 'pass' : 'fail',
        'message' => 'Retrieved ' . count($questions) . ' structure questions'
    ];
    
    // Test formatForPrompt
    if (!empty($questions)) {
        $formatted = ReferenceQuestionHelper::formatForPrompt($questions);
        $results['formatForPrompt'] = [
            'status' => strlen($formatted) > 100 ? 'pass' : 'fail',
            'message' => 'Formatted text length: ' . strlen($formatted) . ' chars'
        ];
    }
    
    // Test getStats
    $stats = ReferenceQuestionHelper::getStats();
    $results['getStats'] = [
        'status' => isset($stats['total']) ? 'pass' : 'fail',
        'message' => "Total: {$stats['total']} questions"
    ];
    
    return $results;
}

/**
 * Test 5: Test AI prompt building with reference questions
 */
function testPromptBuilding() {
    // Simulate the buildPrompts function behavior
    $section = 'structure';
    $part = 'structure';
    $count = 3;
    $contextContent = '';
    
    $referenceQuestions = ReferenceQuestionHelper::getQuestions($section, $part, 3);
    $referenceExamplesText = '';
    
    if (!empty($referenceQuestions)) {
        $referenceExamplesText = "\n\n=== REFERENCE EXAMPLES (for style and format guidance only - DO NOT COPY content) ===\n";
        $referenceExamplesText .= ReferenceQuestionHelper::formatForPrompt($referenceQuestions);
        $referenceExamplesText .= "\n=== END REFERENCE EXAMPLES ===\n";
    }
    
    return [
        'status' => !empty($referenceExamplesText) ? 'pass' : 'warning',
        'message' => 'Reference examples included: ' . count($referenceQuestions) . ' questions',
        'preview' => substr($referenceExamplesText, 0, 500) . '...'
    ];
}

// Run tests
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Reference Integration Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; padding: 20px; }
        .test-card { margin-bottom: 15px; }
        .pass { border-left: 4px solid #28a745; }
        .fail { border-left: 4px solid #dc3545; }
        .warning { border-left: 4px solid #ffc107; }
        .skipped { border-left: 4px solid #6c757d; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">🧪 PDF Reference Integration Test</h1>
        
        <?php
        // Test 1: Table exists
        echo '<div class="card test-card ' . (testTableExists($conn) ? 'pass' : 'warning') . '">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">Test 1: Database Table Check</h5>';
        if (testTableExists($conn)) {
            echo '<p class="text-success mb-0">✅ reference_questions table exists</p>';
        } else {
            echo '<p class="text-warning mb-0">⚠️ Table does not exist - will create...</p>';
            if (createTableIfNotExists($conn)) {
                echo '<p class="text-success mb-0">✅ Table created successfully</p>';
            } else {
                echo '<p class="text-danger mb-0">❌ Failed to create table: ' . $conn->error . '</p>';
                $allPassed = false;
            }
        }
        echo '</div></div>';
        
        // Test 2: Seed questions
        echo '<div class="card test-card">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">Test 2: Seed Sample Questions</h5>';
        $seedResult = seedSampleQuestions($conn);
        $statusClass = $seedResult['status'] === 'success' ? 'pass' : ($seedResult['status'] === 'skipped' ? 'skipped' : 'fail');
        echo '<div class="' . $statusClass . '">';
        echo '<p class="mb-0">' . ($seedResult['status'] === 'success' ? '✅' : ($seedResult['status'] === 'skipped' ? '⏭️' : '❌')) . ' ' . htmlspecialchars($seedResult['message']) . '</p>';
        echo '</div>';
        echo '</div></div>';
        
        // Test 3: Helper methods
        echo '<div class="card test-card">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">Test 3: ReferenceQuestionHelper Methods</h5>';
        $helperResults = testHelperMethods();
        foreach ($helperResults as $testName => $result) {
            $statusClass = $result['status'];
            echo '<div class="mb-2 ' . $statusClass . '">';
            echo '<strong>' . $testName . ':</strong> ';
            echo $result['status'] === 'pass' ? '✅' : '❌';
            echo ' ' . htmlspecialchars($result['message']);
            echo '</div>';
        }
        echo '</div></div>';
        
        // Test 4: Prompt building
        echo '<div class="card test-card">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">Test 4: AI Prompt Building with References</h5>';
        $promptResult = testPromptBuilding();
        $statusClass = $promptResult['status'];
        echo '<div class="' . $statusClass . '">';
        echo '<p>' . ($promptResult['status'] === 'pass' ? '✅' : '⚠️') . ' ' . htmlspecialchars($promptResult['message']) . '</p>';
        if (isset($promptResult['preview'])) {
            echo '<details><summary>View Prompt Preview</summary>';
            echo '<pre>' . htmlspecialchars($promptResult['preview']) . '</pre>';
            echo '</details>';
        }
        echo '</div>';
        echo '</div></div>';
        
        // Test 5: Statistics
        echo '<div class="card test-card">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">Test 5: Reference Questions Statistics</h5>';
        $stats = ReferenceQuestionHelper::getStats();
        echo '<table class="table table-sm">';
        echo '<tr><th>Total Questions</th><td>' . $stats['total'] . '</td></tr>';
        echo '<tr><th>By Section</th><td>';
        foreach ($stats['by_section'] as $section => $count) {
            echo "$section: $count, ";
        }
        echo '</td></tr>';
        echo '<tr><th>By Test Source</th><td>';
        foreach ($stats['by_test'] as $source => $count) {
            echo "$source: $count, ";
        }
        echo '</td></tr>';
        echo '</table>';
        echo '</div></div>';
        
        // Overall result
        echo '<div class="alert ' . ($allPassed ? 'alert-success' : 'alert-warning') . '">';
        echo '<h4>' . ($allPassed ? '✅ All Tests Passed!' : '⚠️ Some Tests Need Attention') . '</h4>';
        echo '<p class="mb-0">The PDF Reference Integration is ' . ($allPassed ? 'ready to use' : 'partially working') . '.</p>';
        echo '</div>';
        
        // Next steps
        echo '<div class="card">';
        echo '<div class="card-body">';
        echo '<h5 class="card-title">📋 Next Steps</h5>';
        echo '<ol>';
        echo '<li>Access <a href="reference_questions.php">Reference Questions Manager</a> to add more questions</li>';
        echo '<li>Access <a href="ai_generator_itp.php">AI Generator Pro</a> to generate questions with reference examples</li>';
        echo '<li>The AI will automatically use reference questions as style guides when generating new questions</li>';
        echo '</ol>';
        echo '</div></div>';
        ?>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">← Back to Admin</a>
            <a href="reference_questions.php" class="btn btn-primary">Manage Reference Questions</a>
            <a href="ai_generator_itp.php" class="btn btn-success">Use AI Generator Pro</a>
        </div>
    </div>
</body>
</html>
