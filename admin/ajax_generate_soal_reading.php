<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success'=>false,'error'=>'Unauthorized']); 
    exit;
}

$id_teks = (int)($_POST['id_teks'] ?? 0);
$prompt = trim($_POST['prompt'] ?? '');
$jumlah = max(1, min(10, (int)($_POST['jumlah'] ?? 5)));

$row = $conn->query("SELECT * FROM teks_bacaan WHERE id_teks=$id_teks")->fetch_assoc();
if (!$row) { 
    echo json_encode(['success'=>false,'error'=>'Passage not found']); 
    exit; 
}

$isi_teks = $row['isi_teks'];
$judul = $row['judul'];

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

// Create system prompt for question generation
$system_prompt = "You are an expert TOEFL test creator. Create EXACTLY $jumlah multiple choice reading comprehension questions.

IMPORTANT: You MUST generate exactly $jumlah questions, no more, no less.

Requirements for each question:
- Test different reading skills (main idea, details, inference, vocabulary, author's purpose)
- 4 options (A, B, C, D) 
- Only one correct answer
- TOEFL difficulty level
- Clear and unambiguous

Additional focus: $prompt

Respond with this EXACT format for each question:

QUESTION 1: [Question text here?]
A) [First option]
B) [Second option] 
C) [Third option]
D) [Fourth option]
ANSWER: [A, B, C, or D]

QUESTION 2: [Question text here?]
A) [First option]
B) [Second option]
C) [Third option] 
D) [Fourth option]
ANSWER: [A, B, C, or D]

Continue this pattern for all $jumlah questions.";

$user_prompt = "Reading Passage Title: $judul\n\nReading Passage:\n$isi_teks\n\nGenerate exactly $jumlah TOEFL reading comprehension questions for this passage.";

// Initialize variables
$soal = [];
$error = '';

try {
    if ($provider === 'OpenAI') {
        $response = callOpenAI($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $soal = parseQuestionResponse($response['data'], $jumlah);
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'Gemini') {
        $response = callGemini($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $soal = parseQuestionResponse($response['data'], $jumlah);
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'Groq') {
        $response = callGroq($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $soal = parseQuestionResponse($response['data'], $jumlah);
        } else {
            $error = $response['error'];
        }
    } elseif ($provider === 'OpenRouter') {
        $response = callOpenRouter($api_key, $llm, $system_prompt, $user_prompt);
        if ($response['success']) {
            $soal = parseQuestionResponse($response['data'], $jumlah);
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
    echo json_encode(['success'=>true,'soal'=>$soal,'jumlah_generated'=>count($soal)]);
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
        'max_tokens' => 2500,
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
            'maxOutputTokens' => 2500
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
        'max_tokens' => 2500,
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
        'max_tokens' => 2500,
        'temperature' => 0.7
    ];
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key,
        'HTTP-Referer: ' . $_SERVER['HTTP_HOST'],
        'X-Title: TOEFL Question Generator'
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

function parseQuestionResponse($content, $expected_count) {
    error_log("Raw Question Response: " . $content);
    
    $questions = [];
    
    // Parse using QUESTION pattern
    $pattern = '/QUESTION\s+(\d+):\s*(.+?)\n\s*A\)\s*(.+?)\n\s*B\)\s*(.+?)\n\s*C\)\s*(.+?)\n\s*D\)\s*(.+?)\n\s*ANSWER:\s*([A-D])/is';
    
    if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $questions[] = [
                'pertanyaan' => trim($match[2]),
                'opsi_a' => trim($match[3]),
                'opsi_b' => trim($match[4]),
                'opsi_c' => trim($match[5]),
                'opsi_d' => trim($match[6]),
                'jawaban_benar' => strtoupper(trim($match[7]))
            ];
        }
    }
    
    // If pattern parsing failed, try line-by-line parsing
    if (empty($questions)) {
        $lines = explode("\n", $content);
        $current_question = null;
        $question_count = 0;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            // Look for question patterns
            if (preg_match('/^(QUESTION\s+\d+:|Q\d+:|\d+\.)\s*(.+)/i', $line, $matches)) {
                // Save previous question if exists
                if ($current_question && isset($current_question['pertanyaan'])) {
                    $questions[] = $current_question;
                    $question_count++;
                }
                
                // Start new question
                $current_question = [
                    'pertanyaan' => trim($matches[2]),
                    'opsi_a' => '',
                    'opsi_b' => '',
                    'opsi_c' => '',
                    'opsi_d' => '',
                    'jawaban_benar' => 'A'
                ];
            } elseif (preg_match('/^([A-D])\)\s*(.+)/', $line, $matches)) {
                // Option line
                if ($current_question) {
                    $option_letter = strtolower($matches[1]);
                    $current_question['opsi_' . $option_letter] = trim($matches[2]);
                }
            } elseif (preg_match('/^(ANSWER|Answer|Correct):\s*([A-D])/i', $line, $matches)) {
                // Answer line
                if ($current_question) {
                    $current_question['jawaban_benar'] = strtoupper($matches[2]);
                }
            }
        }
        
        // Add last question
        if ($current_question && isset($current_question['pertanyaan'])) {
            $questions[] = $current_question;
        }
    }
    
    // Ensure we have the expected number of questions
    while (count($questions) < $expected_count) {
        $num = count($questions) + 1;
        $questions[] = [
            'pertanyaan' => "Question $num: What is discussed in the passage?",
            'opsi_a' => 'Option A',
            'opsi_b' => 'Option B',
            'opsi_c' => 'Option C',
            'opsi_d' => 'Option D',
            'jawaban_benar' => 'A'
        ];
    }
    
    // Limit to expected count if we have too many
    if (count($questions) > $expected_count) {
        $questions = array_slice($questions, 0, $expected_count);
    }
    
    error_log("Parsed " . count($questions) . " questions (expected: $expected_count)");
    
    return $questions;
}
?>