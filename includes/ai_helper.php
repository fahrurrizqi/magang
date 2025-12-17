<?php
// AI Helper Functions
// Centralized logic for calling AI APIs (OpenAI, Gemini, Groq, OpenRouter)

function callAI($provider, $api_key, $model, $system_prompt, $user_prompt) {
    switch ($provider) {
        case 'OpenAI':
            return callOpenAI($api_key, $model, $system_prompt, $user_prompt);
        case 'Gemini':
            return callGemini($api_key, $model, $system_prompt, $user_prompt);
        case 'Groq':
            return callGroq($api_key, $model, $system_prompt, $user_prompt);
        case 'OpenRouter':
            return callOpenRouter($api_key, $model, $system_prompt, $user_prompt);
        default:
            return ['success' => false, 'error' => 'Unknown provider: ' . $provider];
    }
}

function callOpenAI($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt]
        ],
        'max_tokens' => 2000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function callGemini($api_key, $model, $system_prompt, $user_prompt) {
    // Normalize Gemini model names
    $model = strtolower($model);
    if (strpos($model, 'flash') !== false) {
        $model = 'gemini-1.5-flash';
    } elseif (strpos($model, 'pro') !== false) {
        $model = 'gemini-1.5-pro';
    } else {
        $model = 'gemini-1.5-pro'; // default fallback
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$api_key";
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $system_prompt . "\n\n" . $user_prompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 2000
        ]
    ];
    
    $headers = [
        'Content-Type: application/json'
    ];
    
    return makeCurlRequest($url, $data, $headers, 'gemini');
}

function callGroq($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt]
        ],
        'max_tokens' => 2000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function callOpenRouter($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://openrouter.ai/api/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt]
        ],
        'max_tokens' => 2000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key,
        'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        'X-Title: TOEFL Syllabus Generator'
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 90);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'error' => 'CURL Error: ' . $error];
    }
    
    if ($http_code !== 200) {
        return ['success' => false, 'error' => "HTTP Error: $http_code - " . substr($response, 0, 200)];
    }
    
    $decoded = json_decode($response, true);
    if (!$decoded) {
        return ['success' => false, 'error' => 'Invalid JSON response'];
    }
    
    // Extract content based on provider
    if ($provider === 'gemini') {
        if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
            return ['success' => true, 'data' => $decoded['candidates'][0]['content']['parts'][0]['text']];
        }
    } else {
        // OpenAI, Groq, OpenRouter format
        if (isset($decoded['choices'][0]['message']['content'])) {
            return ['success' => true, 'data' => $decoded['choices'][0]['message']['content']];
        }
    }
    
    return ['success' => false, 'error' => 'Unexpected response format: ' . substr($response, 0, 200)];
}
?>