<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$prompt = trim($_POST['prompt'] ?? '');
$listening_type = $_POST['listening_type'] ?? 'conversation';
$difficulty = $_POST['difficulty'] ?? 'medium';
$duration = (int)($_POST['duration'] ?? 120);

if (empty($prompt)) {
    echo json_encode(['success' => false, 'error' => 'Prompt is required.']);
    exit;
}

$active_api = getSiteSetting('active_ai_api', '');
if (!$active_api) {
    echo json_encode(['success' => false, 'error' => 'No active AI API configured in settings.']);
    exit;
}

$api_data = json_decode(getSiteSetting($active_api, ''), true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$model = $api_data['llm'] ?? '';

if (empty($api_key) || empty($model)) {
    echo json_encode(['success' => false, 'error' => 'API key or model is not configured for the active API.']);
    exit;
}

$system_prompt = "You are an expert TOEFL listening test creator. Create a listening passage based on the given topic.\n\nType: $listening_type\nDifficulty: $difficulty\nDuration: approximately $duration seconds\n\nRespond with this EXACT format:\n\nTITLE: [A short, descriptive title for the passage]\n\nTRANSCRIPT: [The full transcript. Use speaker labels (e.g., Man:, Woman:, Narrator:) for dialogues and conversations.]";

$user_prompt = "Topic: $prompt";

$response_data = [];
$error = '';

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

    $parsed_result = parseListeningResponse($response_data['data']);

    echo json_encode(['success' => true, 'title' => $parsed_result['title'], 'transcript' => $parsed_result['transcript']]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function makeCurlRequest($url, $data, $headers, $provider = 'openai') {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['success' => false, 'error' => 'cURL Error: ' . $curl_error];
    }
    if ($http_code !== 200) {
        return ['success' => false, 'error' => "HTTP Error $http_code: $response"];
    }

    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'error' => 'Invalid JSON response from API.'];
    }

    $content = '';
    if ($provider === 'gemini') {
        $content = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    } else { // OpenAI, Groq, OpenRouter
        $content = $decoded['choices'][0]['message']['content'] ?? '';
    }

    if (empty($content)) {
        return ['success' => false, 'error' => 'Empty content in API response.'];
    }

    return ['success' => true, 'data' => $content];
}

function callOpenAI($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $data = ['model' => $model, 'messages' => [['role' => 'system', 'content' => $system_prompt], ['role' => 'user', 'content' => $user_prompt]], 'max_tokens' => 1500, 'temperature' => 0.7];
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api_key];
    return makeCurlRequest($url, $data, $headers);
}

function callGemini($api_key, $model, $system_prompt, $user_prompt) {
    // Normalisasi model Gemini agar selalu valid
    $model = strtolower($model);
    if (strpos($model, 'flash') !== false) {
        $model = 'gemini-1.5-flash';
    } elseif (strpos($model, 'pro') !== false) {
        $model = 'gemini-1.5-pro';
    } else {
        $model = 'gemini-1.5-pro'; // default fallback
    }
    $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$api_key";
    $data = ['contents' => [['parts' => [['text' => $system_prompt . "\n\n" . $user_prompt]]]], 'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => 1500]];
    $headers = ['Content-Type: application/json'];
    return makeCurlRequest($url, $data, $headers, 'gemini');
}

function callGroq($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    $data = ['model' => $model, 'messages' => [['role' => 'system', 'content' => $system_prompt], ['role' => 'user', 'content' => $user_prompt]], 'max_tokens' => 1500, 'temperature' => 0.7];
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api_key];
    return makeCurlRequest($url, $data, $headers);
}

function callOpenRouter($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://openrouter.ai/api/v1/chat/completions';
    $data = ['model' => $model, 'messages' => [['role' => 'system', 'content' => $system_prompt], ['role' => 'user', 'content' => $user_prompt]], 'max_tokens' => 1500, 'temperature' => 0.7];
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api_key, 'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? ''), 'X-Title: ' . getWebsiteTitle()];
    return makeCurlRequest($url, $data, $headers);
}

function parseListeningResponse($content) {
    $title = 'Generated Listening Passage';
    $transcript = '';

    if (preg_match('/TITLE:\s*(.+?)(?=\n\s*TRANSCRIPT:|$)/is', $content, $title_match)) {
        $title = trim($title_match[1]);
    }

    if (preg_match('/TRANSCRIPT:\s*(.+?)$/is', $content, $transcript_match)) {
        $transcript = trim($transcript_match[1]);
    }

    if (empty($transcript)) {
        $transcript = $content; // Fallback to full content if parsing fails
    }

    return ['title' => $title, 'transcript' => $transcript];
}
