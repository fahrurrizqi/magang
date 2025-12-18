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

// Parse questions from text
$questions = parseQuestions($text);

echo json_encode([
    'success' => true,
    'questions' => $questions,
    'count' => count($questions)
]);

function parseQuestions($text)
{
    $parsed = [];

    // Split by double newlines to get individual questions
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

    if (count($lines) < 6) {
        return ['error' => 'Incomplete question format (need question + 4 options + correct answer)'];
    }

    $question = [];
    $question_text = '';
    $options = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
    $correct = '';

    foreach ($lines as $line) {
        // Check if it's an option line
        if (preg_match('/^([A-D])\)\s*(.+)$/i', $line, $matches)) {
            $option_letter = strtoupper($matches[1]);
            $options[$option_letter] = trim($matches[2]);
        }
        // Check if it's the correct answer line
        elseif (preg_match('/^Correct:\s*([A-D])$/i', $line, $matches)) {
            $correct = strtoupper($matches[1]);
        }
        // Otherwise, it's part of the question text
        else {
            $question_text .= ($question_text ? ' ' : '') . $line;
        }
    }

    // Validate
    if (empty($question_text)) {
        return ['error' => 'No question text found'];
    }

    if (empty($options['A']) || empty($options['B']) || empty($options['C']) || empty($options['D'])) {
        return ['error' => 'Missing options (need A, B, C, and D)'];
    }

    if (empty($correct) || !in_array($correct, ['A', 'B', 'C', 'D'])) {
        return ['error' => 'Invalid or missing correct answer'];
    }

    return [
        'question' => $question_text,
        'option_a' => $options['A'],
        'option_b' => $options['B'],
        'option_c' => $options['C'],
        'option_d' => $options['D'],
        'correct_answer' => $correct
    ];
}
?>