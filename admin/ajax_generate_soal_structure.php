<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$prompt = $_POST['prompt'] ?? 'general grammar';
$difficulty = $_POST['difficulty'] ?? 'medium';
$jumlah = (int) ($_POST['jumlah'] ?? 5);
$instructions = $_POST['instructions'] ?? '';

// Sample TOEFL Written Expression questions with proper HTML format
// Get active API settings
$active_api = getSiteSetting('active_ai_api', '');
if (!$active_api) {
    echo json_encode(['success' => false, 'error' => 'No active AI API configured.']);
    exit;
}

$api_data = json_decode(getSiteSetting($active_api, ''), true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$model = $api_data['llm'] ?? '';

if (empty($api_key) || empty($model)) {
    echo json_encode(['success' => false, 'error' => 'API key or model not configured.']);
    exit;
}

$system_prompt = "You are an expert TOEFL Structure and Written Expression test creator. Generate $jumlah multiple-choice questions based on the topic: '$prompt'. 
Difficulty: $difficulty.
Instructions: $instructions

Each question must have:
1. 'pertanyaan': The sentence with a blank (________) or underlined words.
2. 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d': Four options.
3. 'jawaban_benar': The correct option (A, B, C, or D).
4. 'penjelasan': A brief explanation of why the answer is correct (in Indonesian).

Respond with a single valid JSON object. The object must have a single key named \"soal\" which contains an array of question objects. Example format:
{\"soal\": [
    {\"pertanyaan\": \"...\", \"opsi_a\": \"...\", \"opsi_b\": \"...\", \"opsi_c\": \"...\", \"opsi_d\": \"...\", \"jawaban_benar\": \"A\", \"penjelasan\": \"...\"}
]}";

$user_prompt = "Generate $jumlah TOEFL structure questions about '$prompt'.";

$response_data = [];

try {
    switch ($provider) {
        case 'OpenAI':
            $response_data = callOpenAI($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'Gemini':
            $response_data = callGemini($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'Groq':
            $response_data = callGroq($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'OpenRouter':
            $response_data = callOpenRouter($api_key, $model, $system_prompt, $user_prompt);
            break;
        default:
            throw new Exception('Unsupported API provider.');
    }

    if (!$response_data['success']) {
        throw new Exception($response_data['error']);
    }

    $json_string = $response_data['data'];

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

    echo json_encode(['success' => true, 'soal' => $decoded_response['soal']]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Reuse helper functions from config/settings or include them if not present. 
// Since this file didn't have them, we need to make sure they are available.
// However, the best practice is to move these to a helper file, but for now I will duplicate the lightweight versions or check if I can include them.
// 'ajax_generate_soal_listening.php' defines them at the bottom. I will add them here too to be safe.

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
    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error)
        return ['success' => false, 'error' => 'Curl: ' . $error];
    if ($http_code !== 200)
        return ['success' => false, 'error' => "HTTP $http_code: " . substr($response, 0, 100)];

    $decoded = json_decode($response, true);
    if (!$decoded)
        return ['success' => false, 'error' => 'Invalid JSON'];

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