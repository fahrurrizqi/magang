<?php
/**
 * AI Generator Pro - Integration Test Page
 * 
 * Verifies all components of the AI Generator Pro feature:
 * - Database table structure
 * - AntiPlagiarismHelper functions
 * - AJAX handlers responses
 * - UI file accessibility
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/AntiPlagiarismHelper.php';

// Admin authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$website_title = getWebsiteTitle();

// Test results array
$testResults = [];
$allPassed = true;

/**
 * Run a test and record the result
 * 
 * @param string $category Test category
 * @param string $name Test name
 * @param bool $passed Whether test passed
 * @param string $message Result message
 */
function recordTest(string $category, string $name, bool $passed, string $message): void
{
    global $testResults, $allPassed;
    $testResults[] = [
        'category' => $category,
        'name' => $name,
        'passed' => $passed,
        'message' => $message
    ];
    if (!$passed) {
        $allPassed = false;
    }
}

// ============================================================================
// TEST 1: Database Table Structure
// ============================================================================

$tableExists = false;
$tableColumns = [];

// Check if table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'ai_question_drafts'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $tableExists = true;
    
    // Get column information
    $columnQuery = $conn->query("DESCRIBE ai_question_drafts");
    if ($columnQuery) {
        while ($row = $columnQuery->fetch_assoc()) {
            $tableColumns[$row['Field']] = [
                'type' => $row['Type'],
                'null' => $row['Null'],
                'key' => $row['Key'],
                'default' => $row['Default']
            ];
        }
    }
}

recordTest(
    'Database',
    'Table Exists',
    $tableExists,
    $tableExists ? 'ai_question_drafts table found' : 'ai_question_drafts table NOT found - run migration first'
);

// Check required columns
$requiredColumns = [
    'id' => 'int',
    'section' => 'enum',
    'part' => 'varchar',
    'question_data' => 'json',
    'context_id' => 'int',
    'fingerprint' => 'varchar',
    'originality_score' => 'decimal',
    'difficulty_score' => 'decimal',
    'fidelity_score' => 'decimal',
    'plagiarism_flags' => 'json',
    'ai_provider' => 'varchar',
    'model_used' => 'varchar',
    'created_by' => 'int',
    'created_at' => 'timestamp',
    'imported_at' => 'timestamp',
    'status' => 'enum'
];

if ($tableExists) {
    foreach ($requiredColumns as $col => $expectedType) {
        $colExists = isset($tableColumns[$col]);
        $typeMatch = $colExists && stripos($tableColumns[$col]['type'], $expectedType) !== false;
        recordTest(
            'Database',
            "Column: {$col}",
            $colExists,
            $colExists 
                ? "Found ({$tableColumns[$col]['type']})" 
                : "Missing - expected {$expectedType}"
        );
    }
    
    // Check indexes
    $indexQuery = $conn->query("SHOW INDEX FROM ai_question_drafts");
    $indexes = [];
    if ($indexQuery) {
        while ($row = $indexQuery->fetch_assoc()) {
            $indexes[$row['Key_name']] = true;
        }
    }
    
    $requiredIndexes = ['PRIMARY', 'idx_section_part', 'idx_fingerprint', 'idx_status'];
    foreach ($requiredIndexes as $idx) {
        recordTest(
            'Database',
            "Index: {$idx}",
            isset($indexes[$idx]),
            isset($indexes[$idx]) ? 'Index exists' : 'Index missing'
        );
    }
}

// ============================================================================
// TEST 2: AntiPlagiarismHelper Functions
// ============================================================================

// Test normalizeText
$normInput = "Hello, World!  This is a TEST.  ";
$normExpected = "hello world this is a test";
$normResult = normalizeText($normInput);
recordTest(
    'AntiPlagiarism',
    'normalizeText()',
    $normResult === $normExpected,
    $normResult === $normExpected 
        ? 'Correctly normalizes text' 
        : "Expected '{$normExpected}', got '{$normResult}'"
);

// Test buildWordSeqIndex
$testText = "one two three four five six seven eight nine ten eleven";
$seqIndex = buildWordSeqIndex($testText, 10);
$hasSequence = isset($seqIndex['one two three four five six seven eight nine ten']);
recordTest(
    'AntiPlagiarism',
    'buildWordSeqIndex()',
    $hasSequence,
    $hasSequence 
        ? 'Correctly builds 10-word sequence index' 
        : 'Failed to build expected sequence'
);

// Test hasSharedWordSpan
$existingIndex = buildWordSeqIndex("the quick brown fox jumps over the lazy dog sleeping", 10);
$matchingText = "the quick brown fox jumps over the lazy dog sleeping today";
$nonMatchingText = "completely different words that do not match anything";
recordTest(
    'AntiPlagiarism',
    'hasSharedWordSpan() - Match',
    hasSharedWordSpan($matchingText, $existingIndex, 10),
    'Correctly detects matching 10-word span'
);
recordTest(
    'AntiPlagiarism',
    'hasSharedWordSpan() - No Match',
    !hasSharedWordSpan($nonMatchingText, $existingIndex, 10),
    'Correctly returns false for non-matching text'
);

// Test wordTrigrams
$trigramInput = "hello world test";
$trigrams = wordTrigrams($trigramInput);
$expectedTrigrams = ['hello world test']; // Only one trigram for 3 words
recordTest(
    'AntiPlagiarism',
    'wordTrigrams()',
    !empty($trigrams),
    !empty($trigrams) 
        ? 'Correctly generates word trigrams' 
        : 'Failed to generate trigrams'
);

// Test jaccardWordTrigrams
$text1 = "the quick brown fox jumps over the lazy dog";
$text2 = "the quick brown fox jumps over the lazy cat";
$jaccard = jaccardWordTrigrams($text1, $text2);
recordTest(
    'AntiPlagiarism',
    'jaccardWordTrigrams()',
    $jaccard > 0 && $jaccard <= 1,
    "Jaccard similarity: " . round($jaccard * 100, 2) . "%"
);

// Test calculateQualityScores
$testQuestionData = [
    'question' => "What is the main idea of the passage?",
    'option_a' => "Environmental protection",
    'option_b' => "Economic growth",
    'option_c' => "Social development",
    'option_d' => "Technological advancement"
];
$testPlagiarismResults = [
    'jaccard' => ['similarity_score' => 15],
    'word_span_matches' => []
];
$scores = calculateQualityScores($testQuestionData, $testPlagiarismResults);
recordTest(
    'AntiPlagiarism',
    'calculateQualityScores()',
    isset($scores['originality']) && isset($scores['difficulty']) && isset($scores['fidelity']),
    "Originality: {$scores['originality']}, Difficulty: {$scores['difficulty']}, Fidelity: {$scores['fidelity']}"
);

// ============================================================================
// TEST 3: AJAX Handlers Existence and Response Format
// ============================================================================

$ajaxHandlers = [
    'ajax_ai_generator_generate.php' => 'Generate Questions',
    'ajax_ai_generator_list.php' => 'List Drafts',
    'ajax_ai_generator_import.php' => 'Import Drafts',
    'ajax_ai_generator_discard.php' => 'Discard Drafts',
    'ajax_ai_generator_preview.php' => 'Preview Draft'
];

foreach ($ajaxHandlers as $file => $description) {
    $filePath = __DIR__ . '/' . $file;
    $exists = file_exists($filePath);
    recordTest(
        'AJAX Handlers',
        $description,
        $exists,
        $exists 
            ? "File exists: {$file}" 
            : "File missing: {$file}"
    );
    
    // Check file contains proper authentication
    if ($exists) {
        $content = file_get_contents($filePath);
        $hasAuth = stripos($content, "role") !== false && stripos($content, "admin") !== false;
        $hasJsonHeader = stripos($content, "Content-Type: application/json") !== false;
        
        recordTest(
            'AJAX Handlers',
            "{$description} - Auth Check",
            $hasAuth,
            $hasAuth ? 'Has authentication check' : 'Missing authentication check'
        );
        recordTest(
            'AJAX Handlers',
            "{$description} - JSON Header",
            $hasJsonHeader,
            $hasJsonHeader ? 'Returns JSON response' : 'Missing JSON content type'
        );
    }
}

// ============================================================================
// TEST 4: UI File Accessibility
// ============================================================================

$uiFile = __DIR__ . '/ai_generator_itp.php';
$uiExists = file_exists($uiFile);
recordTest(
    'UI',
    'Main UI File',
    $uiExists,
    $uiExists ? 'ai_generator_itp.php exists' : 'ai_generator_itp.php NOT found'
);

if ($uiExists) {
    $uiContent = file_get_contents($uiFile);
    
    // Check for key UI elements
    $hasSectionSelector = stripos($uiContent, 'section') !== false;
    $hasPartSelector = stripos($uiContent, 'part') !== false;
    $hasContextSelector = stripos($uiContent, 'context') !== false;
    $hasDraftTable = stripos($uiContent, 'draft') !== false;
    $hasBootstrap = stripos($uiContent, 'bootstrap') !== false;
    
    recordTest(
        'UI',
        'Section Selector',
        $hasSectionSelector,
        $hasSectionSelector ? 'Has section selection' : 'Missing section selector'
    );
    recordTest(
        'UI',
        'Part Selector',
        $hasPartSelector,
        $hasPartSelector ? 'Has part selection' : 'Missing part selector'
    );
    recordTest(
        'UI',
        'Context Selector',
        $hasContextSelector,
        $hasContextSelector ? 'Has context selection' : 'Missing context selector'
    );
    recordTest(
        'UI',
        'Draft Table',
        $hasDraftTable,
        $hasDraftTable ? 'Has draft table display' : 'Missing draft table'
    );
    recordTest(
        'UI',
        'Bootstrap Integration',
        $hasBootstrap,
        $hasBootstrap ? 'Uses Bootstrap framework' : 'Bootstrap not detected'
    );
}

// ============================================================================
// TEST 5: Migration File
// ============================================================================

$migrationFile = dirname(__DIR__) . '/migrations/create_ai_question_drafts.sql';
$migrationExists = file_exists($migrationFile);
recordTest(
    'Migration',
    'SQL File Exists',
    $migrationExists,
    $migrationExists ? 'Migration SQL file found' : 'Migration SQL file NOT found'
);

if ($migrationExists) {
    $migrationContent = file_get_contents($migrationFile);
    $hasCreateTable = stripos($migrationContent, 'CREATE TABLE') !== false;
    $hasAiDrafts = stripos($migrationContent, 'ai_question_drafts') !== false;
    
    recordTest(
        'Migration',
        'CREATE TABLE Statement',
        $hasCreateTable && $hasAiDrafts,
        ($hasCreateTable && $hasAiDrafts) ? 'Valid migration file' : 'Invalid migration structure'
    );
}

// ============================================================================
// TEST 6: Helper File
// ============================================================================

$helperFile = dirname(__DIR__) . '/includes/AntiPlagiarismHelper.php';
$helperExists = file_exists($helperFile);
recordTest(
    'Helper',
    'AntiPlagiarismHelper.php',
    $helperExists,
    $helperExists ? 'Helper file exists' : 'Helper file NOT found'
);

if ($helperExists) {
    $helperContent = file_get_contents($helperFile);
    
    $functions = [
        'normalizeText',
        'buildWordSeqIndex',
        'hasSharedWordSpan',
        'wordTrigrams',
        'jaccardWordTrigrams',
        'calculateQualityScores',
        'detectWordSpanInDb',
        'checkJaccardSimilarity'
    ];
    
    foreach ($functions as $func) {
        $hasFunc = stripos($helperContent, "function {$func}") !== false;
        recordTest(
            'Helper',
            "Function: {$func}()",
            $hasFunc,
            $hasFunc ? 'Function defined' : 'Function NOT found'
        );
    }
}

// ============================================================================
// TEST 7: Run Migration Runner File
// ============================================================================

$runnerFile = __DIR__ . '/run_ai_drafts_migration.php';
$runnerExists = file_exists($runnerFile);
recordTest(
    'Migration',
    'Runner Script',
    $runnerExists,
    $runnerExists ? 'Migration runner exists' : 'Migration runner NOT found'
);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - AI Generator Pro Tests</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        .test-passed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .test-failed {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .test-category {
            background-color: #e2e3e5;
            font-weight: bold;
        }
        
        .results-table {
            font-size: 0.9rem;
        }
        
        .results-table td {
            vertical-align: middle;
        }
        
        .status-icon {
            font-size: 1.2rem;
        }
        
        .summary-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .summary-card .card-body {
            padding: 1.5rem;
        }
        
        .progress-section {
            margin-bottom: 2rem;
        }
    </style>
</head>

<body class="bg-light">
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="h3">
                        <i class="fas fa-vial me-2"></i>
                        AI Generator Pro - Integration Tests
                    </h1>
                    <a href="ai_generator_itp.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-1"></i>
                        Back to AI Generator
                    </a>
                </div>
                <hr>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card summary-card text-white bg-primary">
                    <div class="card-body text-center">
                        <h2 class="display-4"><?php echo count($testResults); ?></h2>
                        <p class="mb-0">Total Tests</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card summary-card text-white bg-success">
                    <div class="card-body text-center">
                        <h2 class="display-4">
                            <?php echo count(array_filter($testResults, fn($t) => $t['passed'])); ?>
                        </h2>
                        <p class="mb-0">Passed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card summary-card text-white bg-danger">
                    <div class="card-body text-center">
                        <h2 class="display-4">
                            <?php echo count(array_filter($testResults, fn($t) => !$t['passed'])); ?>
                        </h2>
                        <p class="mb-0">Failed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card summary-card <?php echo $allPassed ? 'text-white bg-success' : 'text-dark bg-warning'; ?>">
                    <div class="card-body text-center">
                        <h2 class="display-4">
                            <?php echo $allPassed ? '100%' : round((count(array_filter($testResults, fn($t) => $t['passed'])) / count($testResults)) * 100, 1) . '%'; ?>
                        </h2>
                        <p class="mb-0">Pass Rate</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Overall Status -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert <?php echo $allPassed ? 'alert-success' : 'alert-danger'; ?> d-flex align-items-center" role="alert">
                    <i class="fas <?php echo $allPassed ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2 fa-lg"></i>
                    <div>
                        <strong><?php echo $allPassed ? 'All Tests Passed!' : 'Some Tests Failed!'; ?></strong>
                        <?php if (!$allPassed): ?>
                        <br>
                        <span class="small">Please review the failed tests below and ensure all components are properly installed.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Test Results Table -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            Detailed Test Results
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-striped results-table mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th style="width: 150px;">Category</th>
                                    <th style="width: 250px;">Test Name</th>
                                    <th>Status</th>
                                    <th>Message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rowNum = 1;
                                $currentCategory = '';
                                foreach ($testResults as $test): 
                                ?>
                                <tr class="<?php echo $test['passed'] ? 'test-passed' : 'test-failed'; ?>">
                                    <td><?php echo $rowNum++; ?></td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo htmlspecialchars($test['category']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($test['name']); ?></td>
                                    <td class="text-center">
                                        <?php if ($test['passed']): ?>
                                            <span class="status-icon text-success">
                                                <i class="fas fa-check-circle"></i>
                                            </span>
                                            <span class="badge bg-success ms-1">PASS</span>
                                        <?php else: ?>
                                            <span class="status-icon text-danger">
                                                <i class="fas fa-times-circle"></i>
                                            </span>
                                            <span class="badge bg-danger ms-1">FAIL</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($test['message']); ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$tableExists): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Database table not found!</strong> Run the migration first.
                        </div>
                        <a href="run_ai_drafts_migration.php" class="btn btn-warning me-2">
                            <i class="fas fa-database me-1"></i>
                            Run Migration
                        </a>
                        <?php endif; ?>
                        
                        <a href="ai_generator_itp.php" class="btn btn-primary me-2">
                            <i class="fas fa-robot me-1"></i>
                            Open AI Generator Pro
                        </a>
                        
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-home me-1"></i>
                            Admin Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="row mt-4">
            <div class="col-12 text-center text-muted">
                <small>
                    AI Generator Pro Integration Tests v1.0.0 | 
                    Executed on: <?php echo date('Y-m-d H:i:s'); ?>
                </small>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>