<?php
/**
 * AJAX Handler: AI Generator Pro - Generate Questions
 * 
 * Main generation handler that:
 * - Accepts POST with: section (structure/reading/listening), part, count, context_id (optional)
 * - Calls AI API using existing patterns
 * - Runs plagiarism checks using AntiPlagiarismHelper
 * - Saves questions to ai_question_drafts table with fingerprint and scores
 * - Returns JSON with: success, draft_ids, plagiarism_warnings, quality_scores
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/AntiPlagiarismHelper.php';
require_once '../includes/ReferenceQuestionHelper.php';

// Ensure JSON response even on errors
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Custom error handler to return JSON
set_exception_handler(function($e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
});

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo json_encode(['success' => false, 'error' => "Error: $errstr"]);
    exit;
});

// Authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get and validate input
$section = $_POST['section'] ?? '';
$part = $_POST['part'] ?? 'default';
$count = (int) ($_POST['count'] ?? 5);
$context_id = isset($_POST['context_id']) ? (int) $_POST['context_id'] : null;

// Validate section
$validSections = ['structure', 'reading', 'listening'];
if (!in_array($section, $validSections)) {
    echo json_encode(['success' => false, 'error' => 'Invalid section. Must be: structure, reading, or listening.']);
    exit();
}

// Clamp count between 1 and 50
$count = max(1, min(50, $count));

// Check if required tables exist and are up to date
$tablesExist = $conn->query("SHOW TABLES LIKE 'ai_question_drafts'");
$columnExists = false;
if ($tablesExist->num_rows > 0) {
    $columnCheck = $conn->query("SHOW COLUMNS FROM ai_question_drafts LIKE 'question_data'");
    if ($columnCheck && $columnCheck->num_rows > 0) {
        $columnExists = true;
    }
}

if ($tablesExist->num_rows === 0 || !$columnExists) {
    // Auto-migration: Drop old table if exists and recreate
    $conn->query("DROP TABLE IF EXISTS ai_question_drafts");
    
    $migrationFiles = [
        __DIR__ . '/../migrations/create_ai_question_drafts.sql',
        __DIR__ . '/../migrations/create_reference_questions.sql'
    ];
    
    $migrationErrors = [];
    
    foreach ($migrationFiles as $file) {
        if (file_exists($file)) {
            $sql = file_get_contents($file);
            // Simple SQL parser
            $lines = explode("\n", $sql);
            $cleanLines = [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (strpos($trimmed, '--') !== 0 && !empty($trimmed)) {
                    $cleanLines[] = $line;
                }
            }
            $cleanSql = implode("\n", $cleanLines);
            $statements = explode(';', $cleanSql);
            
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if (!empty($stmt)) {
                    try {
                        $conn->query($stmt);
                    } catch (Exception $e) {
                        // Ignore "already exists" errors
                        if (strpos($conn->error, 'already exists') === false) {
                            $migrationErrors[] = $conn->error;
                        }
                    }
                }
            }
        }
    }
    
    // Verify again
    $tableCheck = $conn->query("SHOW COLUMNS FROM ai_question_drafts LIKE 'question_data'");
    if (!$tableCheck || $tableCheck->num_rows === 0) {
        echo json_encode([
            'success' => false, 
            'error' => 'Database auto-migration failed. Please run <a href="run_all_migrations.php">Migration Tool</a> manually. ' . implode(', ', $migrationErrors)
        ]);
        exit();
    }
}

// Get active API settings
$active_api = getSiteSetting('active_ai_api', '');
if (!$active_api) {
    echo json_encode(['success' => false, 'error' => 'No active AI API configured.']);
    exit();
}

$api_data = json_decode(getSiteSetting($active_api, ''), true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$model = $api_data['llm'] ?? '';

if (empty($api_key) || empty($model)) {
    echo json_encode(['success' => false, 'error' => 'API key or model not configured.']);
    exit();
}

// Fetch context if needed (reading passage or listening transcript)
$contextContent = '';
if ($context_id) {
    $contextContent = fetchContextContent($section, $context_id);
}

// Build prompts based on section
$promptData = buildPrompts($section, $part, $count, $contextContent);

// Call AI API
$response_data = [];
try {
    switch ($provider) {
        case 'OpenAI':
            $response_data = callOpenAI($api_key, $model, $promptData['system'], $promptData['user']);
            break;
        case 'Gemini':
            $response_data = callGemini($api_key, $model, $promptData['system'], $promptData['user']);
            break;
        case 'Groq':
            $response_data = callGroq($api_key, $model, $promptData['system'], $promptData['user']);
            break;
        case 'OpenRouter':
            $response_data = callOpenRouter($api_key, $model, $promptData['system'], $promptData['user']);
            break;
        default:
            throw new Exception('Unsupported API provider: ' . $provider);
    }

    if (!$response_data['success']) {
        throw new Exception($response_data['error']);
    }

    $json_string = $response_data['data'];

    // Parse JSON response
    $questions = parseAIResponse($json_string, $section);

    if (empty($questions)) {
        throw new Exception('No valid questions generated.');
    }

    // Process each question: plagiarism check, fingerprint, save to drafts
    $draft_ids = [];
    $plagiarism_warnings = [];
    $quality_scores = [];
    $skipped_count = 0;

    foreach ($questions as $index => $question) {
        // Normalize question data for plagiarism check
        $questionData = normalizeQuestionData($question, $section);

        // Run plagiarism check
        $plagiarismResult = checkPlagiarism($questionData, $section, $part);

        // Check if question should be skipped
        if (!$plagiarismResult['passes']) {
            $skipped_count++;
            $plagiarism_warnings[] = [
                'index' => $index,
                'question_preview' => substr($questionData['question'] ?? '', 0, 100),
                'reasons' => $plagiarismResult['skip_reasons']
            ];
            continue;
        }

        // Generate fingerprint
        $fingerprint = $plagiarismResult['fingerprint'];

        // Check for duplicate fingerprint
        if ($plagiarismResult['duplicate_check']['exists']) {
            $skipped_count++;
            $plagiarism_warnings[] = [
                'index' => $index,
                'question_preview' => substr($questionData['question'] ?? '', 0, 100),
                'reasons' => ['Duplicate fingerprint found']
            ];
            continue;
        }

        // Prepare question data for storage
        $questionJson = json_encode($questionData, JSON_UNESCAPED_UNICODE);
        $plagiarismFlagsJson = json_encode([
            'word_span_matches' => $plagiarismResult['word_span_detection']['matches_found'],
            'jaccard_similarity' => $plagiarismResult['jaccard_similarity']['similarity_score']
        ], JSON_UNESCAPED_UNICODE);

        // Save to drafts table
        $stmt = $conn->prepare("
            INSERT INTO ai_question_drafts 
            (section, part, question_data, context_id, fingerprint, originality_score, difficulty_score, fidelity_score, plagiarism_flags, ai_provider, model_used, created_by, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
        ");

        $originalityScore = $plagiarismResult['quality_scores']['originality'];
        $difficultyScore = $plagiarismResult['quality_scores']['difficulty'];
        $fidelityScore = $plagiarismResult['quality_scores']['fidelity'];
        $createdBy = $_SESSION['user_id'];

        $stmt->bind_param(
            "sssissddsssissi",
            $section,
            $part,
            $questionJson,
            $context_id,
            $fingerprint,
            $originalityScore,
            $difficultyScore,
            $fidelityScore,
            $plagiarismFlagsJson,
            $provider,
            $model,
            $createdBy
        );

        if ($stmt->execute()) {
            $draft_ids[] = $conn->insert_id;
            $quality_scores[] = [
                'draft_id' => $conn->insert_id,
                'originality' => $originalityScore,
                'difficulty' => $difficultyScore,
                'fidelity' => $fidelityScore,
                'overall' => $plagiarismResult['quality_scores']['overall']
            ];
        }
        $stmt->close();
    }

    echo json_encode([
        'success' => true,
        'generated_count' => count($questions),
        'saved_count' => count($draft_ids),
        'skipped_count' => $skipped_count,
        'draft_ids' => $draft_ids,
        'plagiarism_warnings' => $plagiarism_warnings,
        'quality_scores' => $quality_scores,
        'reference_examples_used' => $promptData['reference_count'] ?? 0
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/**
 * Fetch context content (reading passage or listening transcript)
 */
function fetchContextContent($section, $context_id)
{
    global $conn;

    $content = '';

    switch ($section) {
        case 'reading':
            $stmt = $conn->prepare("SELECT judul, teks FROM teks_bacaan WHERE id_teks = ?");
            $stmt->bind_param("i", $context_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $content = "Passage Title: {$row['judul']}\n\n{$row['teks']}";
            }
            $stmt->close();
            break;

        case 'listening':
            $stmt = $conn->prepare("SELECT judul, transcript FROM audio_listening WHERE id_audio = ?");
            $stmt->bind_param("i", $context_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $content = "Audio Title: {$row['judul']}\n\nTranscript:\n{$row['transcript']}";
            }
            $stmt->close();
            break;

        case 'structure':
            // Structure doesn't need context
            break;
    }

    return $content;
}

/**
 * Build prompts based on section type
 * Now includes reference questions from PDF for style/format guidance
 */
function buildPrompts($section, $part, $count, $contextContent)
{
    $systemPrompt = '';
    $userPrompt = '';
    
    // Fetch reference questions for style guidance (3-5 examples)
    $referenceQuestions = ReferenceQuestionHelper::getQuestions($section, $part, 3);
    $referenceExamplesText = '';
    
    if (!empty($referenceQuestions)) {
        $referenceExamplesText = "\n\n=== REFERENCE EXAMPLES (for style and format guidance only - DO NOT COPY content) ===\n";
        $referenceExamplesText .= ReferenceQuestionHelper::formatForPrompt($referenceQuestions);
        $referenceExamplesText .= "\n=== END REFERENCE EXAMPLES ===\n";
        $referenceExamplesText .= "\nIMPORTANT: The above are authentic ETS reference questions. Use them ONLY to understand the format, style, and difficulty level. You must create ORIGINAL questions - do NOT copy or closely paraphrase the reference content.\n";
    }

    switch ($section) {
        case 'structure':
            $systemPrompt = "You are an expert TOEFL Structure and Written Expression test creator. Generate $count multiple-choice questions for Part $part.
" . $referenceExamplesText . "
Each question must have:
1. 'pertanyaan': The sentence with a blank (________) or underlined words.
2. 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d': Four options.
3. 'jawaban_benar': The correct option (A, B, C, or D).
4. 'pembahasan': A brief explanation of why the answer is correct (in Indonesian).

Respond with a single valid JSON object. The object must have a single key named \"soal\" which contains an array of question objects. Example format:
{\"soal\": [
    {\"pertanyaan\": \"...\", \"opsi_a\": \"...\", \"opsi_b\": \"...\", \"opsi_c\": \"...\", \"opsi_d\": \"...\", \"jawaban_benar\": \"A\", \"pembahasan\": \"...\"}
]}";

            $userPrompt = "Generate $count TOEFL Structure questions for Part $part. Focus on grammar, sentence structure, and written expression. Ensure questions are ORIGINAL and test similar skill points as shown in the reference examples.";
            break;

        case 'reading':
            $systemPrompt = "You are an expert TOEFL Reading Comprehension test creator. Generate $count multiple-choice questions based on the provided passage.
" . $referenceExamplesText . "
Each question must have:
1. 'pertanyaan': The question about the passage.
2. 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d': Four options.
3. 'jawaban_benar': The correct option (A, B, C, or D).
4. 'pembahasan': A brief explanation of why the answer is correct (in Indonesian).

Respond with a single valid JSON object. The object must have a single key named \"soal\" which contains an array of question objects. Example format:
{\"soal\": [
    {\"pertanyaan\": \"...\", \"opsi_a\": \"...\", \"opsi_b\": \"...\", \"opsi_c\": \"...\", \"opsi_d\": \"...\", \"jawaban_benar\": \"A\", \"pembahasan\": \"...\"}
]}";

            $userPrompt = "Generate $count TOEFL Reading questions based on the following passage:\n\n$contextContent\n\nEnsure questions are ORIGINAL and test similar comprehension skills as shown in the reference examples.";
            break;

        case 'listening':
            $systemPrompt = "You are an expert TOEFL Listening Comprehension test creator. Generate $count multiple-choice questions for Part $part based on the provided transcript.
" . $referenceExamplesText . "
Each question must have:
1. 'pertanyaan': The question about what was heard.
2. 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d': Four options.
3. 'jawaban_benar': The correct option (A, B, C, or D).
4. 'pembahasan': A brief explanation of why the answer is correct (in Indonesian).

Respond with a single valid JSON object. The object must have a single key named \"soal\" which contains an array of question objects. Example format:
{\"soal\": [
    {\"pertanyaan\": \"...\", \"opsi_a\": \"...\", \"opsi_b\": \"...\", \"opsi_c\": \"...\", \"opsi_d\": \"...\", \"jawaban_benar\": \"A\", \"pembahasan\": \"...\"}
]}";

            $userPrompt = "Generate $count TOEFL Listening questions for Part $part based on the following transcript:\n\n$contextContent\n\nEnsure questions are ORIGINAL and test similar listening comprehension skills as shown in the reference examples.";
            break;
    }

    return [
        'system' => $systemPrompt,
        'user' => $userPrompt,
        'reference_count' => count($referenceQuestions)
    ];
}

/**
 * Parse AI response and extract questions
 */
function parseAIResponse($json_string, $section)
{
    // Remove markdown code blocks if present
    $json_string = preg_replace('/^```json\s*|\s*```$/', '', trim($json_string));

    // Find the first { or [ to ensure we don't include preamble text
    $first_brace = strpos($json_string, '{');
    $first_bracket = strpos($json_string, '[');

    if ($first_brace === false && $first_bracket === false) {
        throw new Exception('Invalid response format from AI: No JSON found.');
    }

    $start_pos = 0;
    if ($first_brace !== false && ($first_bracket === false || $first_brace < $first_bracket)) {
        $start_pos = $first_brace;
    } else {
        $start_pos = $first_bracket;
    }

    $json_string = substr($json_string, $start_pos);

    // Attempt to decode
    $decoded_response = json_decode($json_string, true);

    // JSON repair for weak models (simple truncation fix)
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Try to find the last valid closing brace/bracket
        $last_brace = strrpos($json_string, '}');
        $last_bracket = strrpos($json_string, ']');

        $end_pos = strlen($json_string);
        if ($last_brace !== false && $last_brace > $last_bracket) {
            $end_pos = $last_brace + 1;
        } elseif ($last_bracket !== false) {
            $end_pos = $last_bracket + 1;
        }

        $json_string = substr($json_string, 0, $end_pos);
        $decoded_response = json_decode($json_string, true);
    }

    // Handle case where AI returns direct array instead of object with "soal" key
    if (is_array($decoded_response) && !isset($decoded_response['soal']) && isset($decoded_response[0]['pertanyaan'])) {
        $decoded_response = ['soal' => $decoded_response];
    }

    if (json_last_error() !== JSON_ERROR_NONE || !isset($decoded_response['soal']) || !is_array($decoded_response['soal'])) {
        throw new Exception('Invalid JSON response from AI: ' . substr($json_string, 0, 100) . '...');
    }

    return $decoded_response['soal'];
}

/**
 * Normalize question data for plagiarism check
 */
function normalizeQuestionData($question, $section)
{
    return [
        'question' => $question['pertanyaan'] ?? '',
        'pertanyaan' => $question['pertanyaan'] ?? '',
        'option_a' => $question['opsi_a'] ?? '',
        'opsi_a' => $question['opsi_a'] ?? '',
        'option_b' => $question['opsi_b'] ?? '',
        'opsi_b' => $question['opsi_b'] ?? '',
        'option_c' => $question['opsi_c'] ?? '',
        'opsi_c' => $question['opsi_c'] ?? '',
        'option_d' => $question['opsi_d'] ?? '',
        'opsi_d' => $question['opsi_d'] ?? '',
        'correct_answer' => $question['jawaban_benar'] ?? '',
        'jawaban_benar' => $question['jawaban_benar'] ?? '',
        'pembahasan' => $question['pembahasan'] ?? ''
    ];
}

/**
 * API Call Functions
 */
function makeCurlRequest($url, $data, $headers, $provider = 'openai')
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'error' => 'Curl: ' . $error];
    }
    if ($http_code !== 200) {
        return ['success' => false, 'error' => "HTTP $http_code: " . substr($response, 0, 200)];
    }

    $decoded = json_decode($response, true);
    if (!$decoded) {
        return ['success' => false, 'error' => 'Invalid JSON'];
    }

    $content = '';
    if ($provider === 'gemini') {
        $content = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    } else {
        $content = $decoded['choices'][0]['message']['content'] ?? '';
    }

    return $content ? ['success' => true, 'data' => $content] : ['success' => false, 'error' => 'Empty response'];
}

function callOpenAI($k, $m, $s, $u)
{
    return makeCurlRequest(
        'https://api.openai.com/v1/chat/completions',
        ['model' => $m, 'messages' => [['role' => 'system', 'content' => $s], ['role' => 'user', 'content' => $u]], 'response_format' => ['type' => 'json_object']],
        ['Content-Type: application/json', 'Authorization: Bearer ' . $k]
    );
}

function callGemini($k, $m, $s, $u)
{
    return makeCurlRequest(
        "https://generativelanguage.googleapis.com/v1beta/models/$m:generateContent?key=$k",
        ['contents' => [['parts' => [['text' => $s . "\n\n" . $u]]]], 'generationConfig' => ['response_mime_type' => 'application/json']],
        ['Content-Type: application/json'],
        'gemini'
    );
}

function callGroq($k, $m, $s, $u)
{
    // Force override decommissioned model
    if ($m === 'llama3-70b-8192') {
        $m = 'llama-3.3-70b-versatile';
    }

    return makeCurlRequest(
        'https://api.groq.com/openai/v1/chat/completions',
        ['model' => $m ?: 'llama-3.3-70b-versatile', 'messages' => [['role' => 'system', 'content' => $s], ['role' => 'user', 'content' => $u]], 'response_format' => ['type' => 'json_object']],
        ['Content-Type: application/json', 'Authorization: Bearer ' . $k]
    );
}

function callOpenRouter($k, $m, $s, $u)
{
    return makeCurlRequest(
        'https://openrouter.ai/api/v1/chat/completions',
        ['model' => $m, 'messages' => [['role' => 'system', 'content' => $s], ['role' => 'user', 'content' => $u]], 'response_format' => ['type' => 'json_object']],
        ['Content-Type: application/json', 'Authorization: Bearer ' . $k, 'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? 'localhost')]
    );
}
?>