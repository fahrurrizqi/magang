<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success'=>false,'error'=>'Unauthorized']); 
    exit;
}

$prompt = trim($_POST['prompt'] ?? '');
$difficulty = $_POST['difficulty'] ?? 'medium';

if (!$prompt) {
    echo json_encode(['success'=>false,'error'=>'Prompt required']); 
    exit;
}

// Strip HTML tags from prompt for API call
$clean_prompt = strip_tags($prompt);

// Ambil API aktif
$active_api = getSiteSetting('active_ai_api','');
if (!$active_api) { 
    echo json_encode(['success'=>false,'error'=>'No active AI API configured']); 
    exit; 
}

$api_data = json_decode(getSiteSetting($active_api,''),true);
$provider = $api_data['provider'] ?? '';
$api_key = $api_data['api_key'] ?? '';
$llm = $api_data['llm'] ?? '';

if (!$api_key || !$llm) {
    echo json_encode(['success'=>false,'error'=>'API key/LLM belum diatur di AI API Setting']); 
    exit;
}

// Create system prompt for reading passage generation
$system_prompt = "You are an expert English teacher creating TOEFL reading passages. 

Create a reading passage about the given topic. Respond with ONLY this format:

TITLE: [Write a short title here - maximum 8 words]

CONTENT: [Write the full reading passage here - 250-350 words]

Do not include any other text, explanations, or formatting. Just TITLE: and CONTENT: sections.";

$user_prompt = "Topic: $clean_prompt\nDifficulty: $difficulty";

// Initialize variables
$judul = '';
$topik = '';
$isi_teks = '';
$error = '';

try {
    if ($provider === 'OpenAI') {
        $response = callOpenAI($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $result = parseAIResponse($response['data']);
            $judul = $result['title'];
            $topik = $result['topic'];
            $isi_teks = $result['content'];
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'Gemini') {
        $response = callGemini($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $result = parseAIResponse($response['data']);
            $judul = $result['title'];
            $topik = $result['topic'];
            $isi_teks = $result['content'];
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'Groq') {
        $response = callGroq($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $result = parseAIResponse($response['data']);
            $judul = $result['title'];
            $topik = $result['topic'];
            $isi_teks = $result['content'];
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'OpenRouter') {
        $response = callOpenRouter($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $result = parseAIResponse($response['data']);
            $judul = $result['title'];
            $topik = $result['topic'];
            $isi_teks = $result['content'];
        } else {
            $error = $response['error'];
        }
    } else {
        $error = 'Provider not recognized.';
    }
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
}

if ($error) {
    echo json_encode(['success'=>false,'error'=>$error]);
} else {
    echo json_encode(['success'=>true,'judul'=>$judul,'topik'=>$topik,'isi_teks'=>$isi_teks]);
}

// Helper functions for API calls
function callOpenAI($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt]
        ],
        'max_tokens' => 1000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    return makeCurlRequest($url, $data, $headers);
}

function callGemini($api_key, $model, $system_prompt, $user_prompt) {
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
            'maxOutputTokens' => 1000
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
        'max_tokens' => 1000,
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
        'max_tokens' => 1000,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key,
        'HTTP-Referer: ' . $_SERVER['HTTP_HOST'],
        'X-Title: TOEFL Reading Generator'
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'error' => 'CURL Error: ' . $error];
    }
    
    if ($http_code !== 200) {
        return ['success' => false, 'error' => "HTTP Error: $http_code - $response"];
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
    
    return ['success' => false, 'error' => 'Unexpected response format: ' . $response];
}

function parseAIResponse($content) {
    // Log the raw response for debugging
    error_log("Raw AI Response: " . $content);
    
    $title = '';
    $content_text = '';
    
    // Simple and reliable parsing using TITLE: and CONTENT: markers
    if (preg_match('/TITLE:\s*(.+?)(?=\n|CONTENT:|$)/is', $content, $title_match)) {
        $title = trim($title_match[1]);
        // Clean the title
        $title = preg_replace('/^["\'\[\]]+|["\'\[\]]+$/', '', $title);
        $title = trim($title);
    }
    
    if (preg_match('/CONTENT:\s*(.+?)$/is', $content, $content_match)) {
        $content_text = trim($content_match[1]);
        // Clean the content
        $content_text = preg_replace('/^["\'\[\]]+|["\'\[\]]+$/', '', $content_text);
        $content_text = trim($content_text);
    }
    
    // Fallback: if no TITLE:/CONTENT: markers found, try to split differently
    if (empty($title) || empty($content_text)) {
        $lines = explode("\n", $content);
        $title_found = false;
        $content_lines = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            // First non-empty line that's short is probably the title
            if (!$title_found && strlen($line) < 100 && !preg_match('/\.\s+\w/', $line)) {
                $title = $line;
                $title_found = true;
                continue;
            }
            
            // Everything else is content
            if ($title_found) {
                $content_lines[] = $line;
            }
        }
        
        if (!empty($content_lines)) {
            $content_text = implode("\n", $content_lines);
        }
    }
    
    // Final fallback
    if (empty($title)) {
        $title = 'Generated Reading Passage';
    }
    
    if (empty($content_text)) {
        $content_text = $content;
    }
    
    // Final cleaning
    $title = cleanTitle($title);
    $content_text = cleanContent($content_text);
    
    error_log("Parsed Title: " . $title);
    error_log("Parsed Content: " . substr($content_text, 0, 100) . "...");
    
    return [
        'title' => $title,
        'topic' => '',
        'content' => $content_text
    ];
}

function cleanTitle($title) {
    if (empty($title)) return 'Generated Reading Passage';
    
    // Remove common prefixes
    $title = preg_replace('/^(TITLE:|Title:|Judul:)\s*/i', '', $title);
    
    // Remove quotes and brackets
    $title = preg_replace('/^["\'\[\]]+|["\'\[\]]+$/', '', $title);
    
    // Remove trailing punctuation
    $title = preg_replace('/[.,;:]+$/', '', $title);
    
    // Limit length
    $words = explode(' ', trim($title));
    if (count($words) > 8) {
        $title = implode(' ', array_slice($words, 0, 8));
    }
    
    return trim($title) ?: 'Generated Reading Passage';
}

function cleanContent($content) {
    if (empty($content)) return '';
    
    // Remove content prefixes
    $content = preg_replace('/^(CONTENT:|Content:|Isi:)\s*/i', '', $content);
    
    // Remove quotes
    $content = preg_replace('/^["\'\[\]]+|["\'\[\]]+$/', '', $content);
    
    return trim($content);
}
?>