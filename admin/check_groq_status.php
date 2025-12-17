<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get current API settings
$active_api = getSiteSetting('active_ai_api', '');
if (!$active_api) {
    echo json_encode(['success' => false, 'error' => 'No active AI API configured']);
    exit;
}

$api_data = json_decode(getSiteSetting($active_api, ''), true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$model = $api_data['llm'] ?? '';

if (empty($api_key) || empty($model)) {
    echo json_encode(['success' => false, 'error' => 'API key or model not configured']);
    exit;
}

// Test the current API
$result = testApiConnection($provider, $api_key, $model);

if ($result['success']) {
    echo json_encode([
        'success' => true, 
        'provider' => $provider,
        'status' => 'healthy',
        'message' => 'API is working correctly'
    ]);
} else {
    // If current API fails, suggest alternatives
    $alternatives = [];
    
    // Check if other APIs are configured
    $all_apis = ['ai_api_openai', 'ai_api_gemini', 'ai_api_groq', 'ai_api_openrouter'];
    
    foreach ($all_apis as $api_setting) {
        if ($api_setting === $active_api) continue;
        
        $alt_data = json_decode(getSiteSetting($api_setting, ''), true);
        if (!empty($alt_data['api_key']) && !empty($alt_data['llm'])) {
            $alt_test = testApiConnection($alt_data['provider'], $alt_data['api_key'], $alt_data['llm']);
            if ($alt_test['success']) {
                $alternatives[] = [
                    'setting_key' => $api_setting,
                    'provider' => $alt_data['provider'],
                    'model' => $alt_data['llm']
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => false,
        'provider' => $provider,
        'status' => 'unhealthy',
        'error' => $result['error'],
        'alternatives' => $alternatives
    ]);
}

function testApiConnection($provider, $api_key, $model) {
    switch (strtolower($provider)) {
        case 'groq':
            return testGroq($api_key, $model);
        case 'openai':
            return testOpenAI($api_key, $model);
        case 'gemini':
            return testGemini($api_key, $model);
        case 'openrouter':
            return testOpenRouter($api_key, $model);
        default:
            return ['success' => false, 'error' => 'Unknown provider'];
    }
}

function testGroq($api_key, $model) {
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'user', 'content' => 'Test']
        ],
        'max_tokens' => 5,
        'temperature' => 0.1
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function testOpenAI($api_key, $model) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'user', 'content' => 'Test']
        ],
        'max_tokens' => 5,
        'temperature' => 0.1
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function testGemini($api_key, $model) {
    if ($model === 'gemini-pro') {
        $model = 'gemini-1.5-flash';
    }
    
    $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$api_key";
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => 'Test']
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.1,
            'maxOutputTokens' => 5
        ]
    ];
    
    $headers = [
        'Content-Type: application/json'
    ];
    
    return makeCurlRequest($url, $data, $headers, 'gemini');
}

function testOpenRouter($api_key, $model) {
    $url = 'https://openrouter.ai/api/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'user', 'content' => 'Test']
        ],
        'max_tokens' => 5,
        'temperature' => 0.1
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key,
        'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        'X-Title: API Status Check'
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function makeCurlRequest($url, $data, $headers, $provider = 'openai') {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'TOEFL-App/1.0');
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'error' => 'Connection error: ' . $error];
    }
    
    if ($http_code === 503) {
        return ['success' => false, 'error' => 'Service temporarily unavailable (503)'];
    }
    
    if ($http_code === 401) {
        return ['success' => false, 'error' => 'Invalid API key (401)'];
    }
    
    if ($http_code === 429) {
        return ['success' => false, 'error' => 'Rate limit exceeded (429)'];
    }
    
    if ($http_code !== 200) {
        return ['success' => false, 'error' => "HTTP $http_code"];
    }
    
    $decoded = json_decode($response, true);
    if (!$decoded) {
        return ['success' => false, 'error' => 'Invalid response format'];
    }
    
    // Check if we got a valid response
    if ($provider === 'gemini') {
        if (!isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
            return ['success' => false, 'error' => 'Unexpected response format'];
        }
    } else {
        if (!isset($decoded['choices'][0]['message']['content'])) {
            return ['success' => false, 'error' => 'Unexpected response format'];
        }
    }
    
    return ['success' => true, 'message' => 'API is working'];
}
?>