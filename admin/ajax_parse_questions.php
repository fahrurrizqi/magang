<?php
session_start();
require_once '../includes/config.php';

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die(json_encode(['success' => false, 'error' => 'Unauthorized']));
}

header('Content-Type: application/json');

$text = $_POST['text'] ?? '';
$section = $_POST['section'] ?? 'structure';

if (empty($text)) {
    die(json_encode(['success' => false, 'error' => 'No text provided']));
}

$smart_parse = isset($_POST['smart_parse']) && $_POST['smart_parse'] == '1';

if ($smart_parse) {
    try {
        $questions = parseQuestionsWithAI($text);
    } catch (Exception $e) {
        // Fallback or error
        die(json_encode(['success' => false, 'error' => 'AI Parsing failed: ' . $e->getMessage()]));
    }
} else {
    // Parse questions from text using regex
    $questions = parseQuestionsRegex($text);
}

echo json_encode([
    'success' => true,
    'questions' => $questions,
    'count' => count($questions)
]);

function parseQuestionsRegex($text)
{
    $parsed = [];
    $blocks = preg_split('/\n\s*\n/', trim($text));

    foreach ($blocks as $block) {
        $question = parseQuestionBlock($block);
        if ($question) {
            $parsed[] = $question;
        }
    }
    return $parsed;
}

function parseQuestionBlock($block)
{
    $lines = array_filter(array_map('trim', explode("\n", $block)));

    if (count($lines) < 2) { // Relaxed check
        return ['error' => 'Incomplete question format'];
    }

    $question_text = '';
    $options = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
    $correct = '';

    foreach ($lines as $line) {
        if (preg_match('/^([A-D])\)\s*(.+)$/i', $line, $matches)) {
            $options[strtoupper($matches[1])] = trim($matches[2]);
        } elseif (preg_match('/^Correct:\s*([A-D])$/i', $line, $matches)) {
            $correct = strtoupper($matches[1]);
        } else {
            $question_text .= ($question_text ? ' ' : '') . $line;
        }
    }

    if (empty($question_text))
        return ['error' => 'No question text found'];
    if (empty($options['A']) || empty($options['B']))
        return ['error' => 'Missing options'];
    if (empty($correct) || !in_array($correct, ['A', 'B', 'C', 'D']))
        return ['error' => 'Missing correct answer'];

    return [
        'question' => $question_text,
        'option_a' => $options['A'],
        'option_b' => $options['B'],
        'option_c' => $options['C'],
        'option_d' => $options['D'],
        'correct_answer' => $correct
    ];
}

function parseQuestionsWithAI($text)
{
    require_once '../includes/settings.php';

    $active_api = getSiteSetting('active_ai_api', '');
    if (!$active_api)
        throw new Exception('No active AI API configured.');

    $api_data = json_decode(getSiteSetting($active_api, ''), true);
    $provider = $api_data['provider'] ?? '';
    $api_key = $api_data['api_key'] ?? '';
    $model = $api_data['llm'] ?? '';

    if (empty($api_key) || empty($model))
        throw new Exception('API key or model not configured.');

    $system_prompt = "You are a specialized data parser. Your task is to extract TOEFL-style multiple choice questions from unstructured text.
    
    Output Format: JSON Array with objects having keys: 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer'.
    
    Rules:
    1. Extract the question text.
    2. Extract 4 options (A, B, C, D). If options are missing labels, assume they are in order.
    3. Identify the correct answer if marked (e.g., bolded, asterisk, 'Correct:', or key at end). If not marked, try to infer or leave empty string (user will fix).
    4. Clean up text (remove numbering like '1.', 'a.', etc. from the start of content).
    5. Return ONLY valid JSON.";

    $response_data = [];
    switch ($provider) {
        case 'OpenAI':
            $response_data = callOpenAI($api_key, $model, $system_prompt, $text);
            break;
        case 'Gemini':
            $response_data = callGemini($api_key, $model, $system_prompt, $text);
            break;
        case 'Groq':
            $response_data = callGroq($api_key, $model, $system_prompt, $text);
            break;
        case 'OpenRouter':
            $response_data = callOpenRouter($api_key, $model, $system_prompt, $text);
            break;
        default:
            throw new Exception('Unsupported API provider.');
    }

    if (!$response_data['success'])
        throw new Exception($response_data['error']);

    $json_string = $response_data['data'];
    $json_string = preg_replace('/^```json\s*|\s*```$/', '', trim($json_string));

    $start = strpos($json_string, '[');
    $end = strrpos($json_string, ']');
    if ($start !== false && $end !== false) {
        $json_string = substr($json_string, $start, $end - $start + 1);
    }

    $decoded = json_decode($json_string, true);
    if (json_last_error() !== JSON_ERROR_NONE)
        throw new Exception('AI returned invalid JSON: ' . json_last_error_msg());

    // Normalize keys
    $normalized = [];
    foreach ($decoded as $item) {
        $normalized[] = [
            'question' => $item['question'] ?? 'Error parsing question',
            'option_a' => $item['option_a'] ?? '',
            'option_b' => $item['option_b'] ?? '',
            'option_c' => $item['option_c'] ?? '',
            'option_d' => $item['option_d'] ?? '',
            'correct_answer' => strtoupper($item['correct_answer'] ?? '')
        ];
    }

    return $normalized;
}

// Helper functions (duplicated for self-containment)
function makeCurlRequest($url, $data, $headers, $provider = 'openai')
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200)
        return ['success' => false, 'error' => "HTTP $http_code"];

    $decoded = json_decode($response, true);
    if (!$decoded)
        return ['success' => false, 'error' => 'Invalid JSON'];

    $content = '';
    if ($provider === 'gemini')
        $content = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    else
        $content = $decoded['choices'][0]['message']['content'] ?? '';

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
    return makeCurlRequest(
        'https://api.groq.com/openai/v1/chat/completions',
        ['model' => $m, 'messages' => [['role' => 'system', 'content' => $s], ['role' => 'user', 'content' => $u]], 'response_format' => ['type' => 'json_object']],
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