<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$audio_id = (int)($_POST['id_audio'] ?? 0);
$additional_prompt = trim($_POST['prompt'] ?? '');
$num_questions = (int)($_POST['jumlah'] ?? 5);

if (empty($audio_id)) {
    echo json_encode(['success' => false, 'error' => 'Please select an audio file.']);
    exit;
}

// Get transcript from the database
$stmt = $conn->prepare("SELECT transcript FROM audio_listening WHERE id_audio = ?");
$stmt->bind_param("i", $audio_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Audio not found.']);
    exit;
}
$audio = $result->fetch_assoc();
$transcript = $audio['transcript'];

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

$system_prompt = "You are an expert TOEFL listening test question creator. Based on the provided transcript, generate $num_questions multiple-choice questions. Each question must have 4 options (A, B, C, D) and a single correct answer.\n\n$additional_prompt\n\nRespond with a single valid JSON object. The object must have a single key named \"soal\" which contains an array of the question objects. Do not include any text outside of the JSON object. The format for each question object must be: {\"pertanyaan\": \"The question text...\", \"opsi_a\": \"Option A text...\", \"opsi_b\": \"Option B text...\", \"opsi_c\": \"Option C text...\", \"opsi_d\": \"Option D text...\", \"jawaban_benar\": \"A\"}";

$user_prompt = "Transcript:\n$transcript";

$response_data = [];
$error = '';

try {
    switch (strtolower($provider)) {
        case 'openai':
            $response_data = callOpenAI($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'gemini':
            $response_data = callGemini($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'groq':
            $response_data = callGroq($api_key, $model, $system_prompt, $user_prompt);
            break;
        case 'openrouter':
            $response_data = callOpenRouter($api_key, $model, $system_prompt, $user_prompt);
            break;
        default:
            throw new Exception("Unsupported API provider: {$provider}");
    }

    if (!$response_data['success']) {
        throw new Exception($response_data['error']);
    }

    $json_string = $response_data['data'];
    $decoded_response = json_decode($json_string, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        // Fallback for Gemini that might not respect the JSON instruction fully
        $json_start = strpos($json_string, '{');
        $json_end = strrpos($json_string, '}');
        if ($json_start !== false && $json_end !== false) {
            $json_string = substr($json_string, $json_start, $json_end - $json_start + 1);
            $decoded_response = json_decode($json_string, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                // It's a valid JSON now, proceed.
            } else {
                 throw new Exception('Invalid JSON format in API response. Error: ' . json_last_error_msg());
            }
        } else {
            throw new Exception('Invalid JSON format in API response. Error: ' . json_last_error_msg());
        }
    }

    if (!isset($decoded_response['soal']) || !is_array($decoded_response['soal'])) {
        throw new Exception('The \"soal\" key was not found or is not an array in the API response.');
    }

    $questions = $decoded_response['soal'];

    echo json_encode(['success' => true, 'soal' => $questions]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// Helper functions (callOpenAI, etc.) are assumed to be defined below, same as in ajax_generate_transcript.php
function makeCurlRequest($url, $data, $headers, $provider = 'openai', $retries = 3) {
    $attempt = 0;
    
    while ($attempt < $retries) {
        $attempt++;
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'TOEFL-App/1.0',
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            if ($attempt < $retries) {
                sleep(2); // Wait 2 seconds before retry
                continue;
            }
            return ['success' => false, 'error' => 'cURL Error: ' . $curl_error];
        }

        // Handle specific HTTP error codes
        if ($http_code === 503) {
            if ($attempt < $retries) {
                sleep(5); // Wait 5 seconds for 503 errors
                continue;
            }
            return ['success' => false, 'error' => 'Service temporarily unavailable (503). Groq servers may be overloaded. Please try again in a few minutes.'];
        }
        
        if ($http_code === 429) {
            if ($attempt < $retries) {
                sleep(10); // Wait 10 seconds for rate limit
                continue;
            }
            return ['success' => false, 'error' => 'Rate limit exceeded (429). Please wait a moment and try again.'];
        }
        
        if ($http_code === 401) {
            return ['success' => false, 'error' => 'Invalid API key (401). Please check your Groq API key in settings.'];
        }
        
        if ($http_code === 404) {
            return ['success' => false, 'error' => 'Model not found (404). Please check if the selected model is available.'];
        }

        if ($http_code !== 200) {
            $decoded = json_decode($response, true);
            $error_msg = "HTTP Error $http_code";
            
            if ($decoded && isset($decoded['error'])) {
                if (is_array($decoded['error'])) {
                    $error_msg .= ': ' . ($decoded['error']['message'] ?? 'Unknown error');
                } else {
                    $error_msg .= ': ' . $decoded['error'];
                }
            } else {
                $error_msg .= ': ' . substr($response, 0, 200);
            }
            
            if ($attempt < $retries && in_array($http_code, [500, 502, 503, 504])) {
                sleep(3);
                continue;
            }
            
            return ['success' => false, 'error' => $error_msg];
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
    
    return ['success' => false, 'error' => 'Maximum retry attempts reached.'];
}

function callOpenAI($api_key, $model, $system_prompt, $user_prompt) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $data = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $user_prompt]
        ],
        'max_tokens' => 2500,
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.5
    ];
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api_key];
    return makeCurlRequest($url, $data, $headers);
}

function callGemini($api_key, $model, $system_prompt, $user_prompt) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$api_key";
    $data = ['contents' => [['parts' => [['text' => $system_prompt . "\n\n" . $user_prompt]]]], 'generationConfig' => ['temperature' => 0.5, 'response_mime_type' => 'application/json']];
    $headers = ['Content-Type: application/json'];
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
        'max_tokens' => 2500,
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.5
    ];
    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $api_key];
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
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0.5
    ];
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key,
        'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        'X-Title: TOEFL Generator'
    ];
    return makeCurlRequest($url, $data, $headers);
}
