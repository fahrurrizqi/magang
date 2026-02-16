<?php
/**
 * Anti-Plagiarism Helper for AI Generator Pro
 *
 * Provides plagiarism detection and quality scoring for AI-generated TOEFL questions.
 * Implements two-tier plagiarism detection:
 * - Tier 1: Word Span Detection (10-word sequences)
 * - Tier 2: Jaccard Trigram Similarity (35% threshold)
 */

// Prevent direct access
if (!defined('INCLUDED')) {
    defined('INCLUDED') || define('INCLUDED', true);
}

/**
 * Normalize text for comparison
 */
function normalizeText(string $text): string
{
    $text = strtolower($text);
    $text = preg_replace('/[^\w\s]/', '', $text);
    $text = preg_replace('/\s+/', ' ', $text);
    return trim($text);
}

/**
 * Build word sequence index for span detection
 */
function buildWordSeqIndex(string $normText, int $k = 10): array
{
    if ($normText === '') {
        return [];
    }

    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    $idx = [];

    if (count($words) < $k) {
        return $idx;
    }

    for ($i = 0; $i <= count($words) - $k; $i++) {
        $seq = implode(' ', array_slice($words, $i, $k));
        $idx[$seq] = true;
    }

    return $idx;
}

/**
 * Check if text has shared word span with existing content
 */
function hasSharedWordSpan(string $normText, array $seqIndex, int $k = 10): bool
{
    if ($normText === '' || empty($seqIndex)) {
        return false;
    }

    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    if (count($words) < $k) {
        return false;
    }

    for ($i = 0; $i <= count($words) - $k; $i++) {
        $seq = implode(' ', array_slice($words, $i, $k));
        if (isset($seqIndex[$seq])) {
            return true;
        }
    }

    return false;
}

/**
 * Detect word span matches in existing questions
 */
function detectWordSpanMatches(string $text, string $section): array
{
    $matches = [];
    $normText = normalizeText($text);
    $k = 10;

    $existingQuestions = fetchExistingQuestions($section);
    foreach ($existingQuestions as $question) {
        $existingNorm = normalizeText($question['pertanyaan'] ?? '');
        $seqIndex = buildWordSeqIndex($existingNorm, $k);

        if (!hasSharedWordSpan($normText, $seqIndex, $k)) {
            continue;
        }

        $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
        for ($i = 0; $i <= count($words) - $k; $i++) {
            $seq = implode(' ', array_slice($words, $i, $k));
            if (isset($seqIndex[$seq])) {
                $matches[] = [
                    'sequence' => $seq,
                    'location' => ['start' => $i, 'end' => $i + $k - 1],
                    'matched_question_id' => $question['id'] ?? null,
                    'matched_question_preview' => substr((string)($question['pertanyaan'] ?? ''), 0, 100) . '...'
                ];
            }
        }
    }

    return $matches;
}

/**
 * Generate word trigrams from normalized text
 */
function wordTrigrams(string $normText): array
{
    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    $set = [];

    if (count($words) < 3) {
        return $set;
    }

    for ($i = 0; $i <= count($words) - 3; $i++) {
        $tri = $words[$i] . ' ' . $words[$i + 1] . ' ' . $words[$i + 2];
        $set[$tri] = true;
    }

    return $set;
}

/**
 * Calculate Jaccard similarity using word trigrams
 */
function jaccardWordTrigrams(string $a, string $b): float
{
    $setA = wordTrigrams($a);
    $setB = wordTrigrams($b);

    if (empty($setA) || empty($setB)) {
        return 0.0;
    }

    $inter = 0;
    foreach ($setA as $k => $_) {
        if (isset($setB[$k])) {
            $inter++;
        }
    }

    $union = count($setA) + count($setB) - $inter;
    if ($union <= 0) {
        return 0.0;
    }

    return $inter / $union;
}

/**
 * Calculate Jaccard similarity against existing questions
 */
function calculateJaccardSimilarity(string $text, string $section): array
{
    $threshold = 0.35;
    $normText = normalizeText($text);
    $maxSimilarity = 0.0;
    $flagged = false;
    $similarQuestions = [];

    $existingQuestions = fetchExistingQuestions($section);
    foreach ($existingQuestions as $question) {
        $existingNorm = normalizeText($question['pertanyaan'] ?? '');
        $similarity = jaccardWordTrigrams($normText, $existingNorm);

        if ($similarity > $maxSimilarity) {
            $maxSimilarity = $similarity;
        }

        if ($similarity >= $threshold) {
            $flagged = true;
            $similarQuestions[] = [
                'id' => $question['id'] ?? null,
                'similarity' => round($similarity * 100, 2),
                'preview' => substr((string)($question['pertanyaan'] ?? ''), 0, 100) . '...'
            ];
        }
    }

    return [
        'similarity_score' => round($maxSimilarity * 100, 2),
        'threshold' => $threshold * 100,
        'flagged' => $flagged,
        'similar_questions' => $similarQuestions
    ];
}

/**
 * Generate SHA256 fingerprint from question data
 */
function generateFingerprint(
    string $questionText,
    string $optionA,
    string $optionB,
    string $optionC,
    string $optionD,
    string $correctAnswer,
    string $section = '',
    string $part = ''
): string {
    $normQuestion = normalizeText($questionText);
    $normA = normalizeText($optionA);
    $normB = normalizeText($optionB);
    $normC = normalizeText($optionC);
    $normD = normalizeText($optionD);

    $fingerprintString = "itp|{$section}|{$part}|{$normQuestion}|{$normA}|{$normB}|{$normC}|{$normD}|{$correctAnswer}";
    return hash('sha256', $fingerprintString);
}

/**
 * Check if fingerprint exists in database.
 */
function checkDuplicateFingerprint(string $fingerprint, string $section, ?int $excludeDraftId = null): array
{
    global $conn;

    // Draft duplicates
    if ($excludeDraftId !== null && $excludeDraftId > 0) {
        $stmt = $conn->prepare("SELECT id, status FROM ai_question_drafts WHERE fingerprint = ? AND id != ? LIMIT 1");
        $stmt->bind_param('si', $fingerprint, $excludeDraftId);
    } else {
        $stmt = $conn->prepare("SELECT id, status FROM ai_question_drafts WHERE fingerprint = ? LIMIT 1");
        $stmt->bind_param('s', $fingerprint);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stmt->close();
        return [
            'exists' => true,
            'draft_id' => $row['id'],
            'status' => $row['status'],
            'source' => 'drafts'
        ];
    }
    $stmt->close();

    // Production duplicates (expensive)
    $existingQuestions = fetchExistingQuestions($section);
    foreach ($existingQuestions as $question) {
        $existingFingerprint = generateFingerprint(
            (string)($question['pertanyaan'] ?? ''),
            (string)($question['opsi_a'] ?? ''),
            (string)($question['opsi_b'] ?? ''),
            (string)($question['opsi_c'] ?? ''),
            (string)($question['opsi_d'] ?? ''),
            (string)($question['jawaban_benar'] ?? ''),
            $section,
            (string)($question['part'] ?? '')
        );

        if ($existingFingerprint === $fingerprint) {
            return [
                'exists' => true,
                'draft_id' => null,
                'status' => 'imported',
                'source' => 'production',
                'production_id' => $question['id'] ?? null
            ];
        }
    }

    return [
        'exists' => false,
        'draft_id' => null,
        'status' => null,
        'source' => null
    ];
}

/**
 * Fetch existing questions from database for a section.
 */
function fetchExistingQuestions(string $section): array
{
    global $conn;
    $questions = [];

    switch ($section) {
        case 'structure':
            $query = "SELECT id_soal as id, part, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar FROM soal_structure";
            break;
        case 'reading':
            $query = "SELECT id_soal as id, id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar FROM soal_reading";
            break;
        case 'listening':
            $query = "SELECT id_soal as id, id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar FROM soal_listening";
            break;
        default:
            return $questions;
    }

    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }
    }

    return $questions;
}

/**
 * Calculate quality scores for a question.
 */
function calculateQualityScores(array $questionData, array $plagiarismResults): array
{
    $jaccardScore = $plagiarismResults['jaccard']['similarity_score'] ?? 0;
    $originality = max(0, 100 - $jaccardScore);

    $spanMatches = count($plagiarismResults['word_span_matches'] ?? []);
    $originality = max(0, $originality - ($spanMatches * 10));

    $difficulty = estimateDifficulty($questionData);
    $fidelity = estimateFidelity($questionData, $plagiarismResults);

    return [
        'originality' => round($originality, 2),
        'difficulty' => round($difficulty, 2),
        'fidelity' => round($fidelity, 2),
        'overall' => round(($originality + $difficulty + $fidelity) / 3, 2)
    ];
}

/**
 * Estimate difficulty score based on question characteristics.
 */
function estimateDifficulty(array $questionData): int
{
    $score = 50;

    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    $options = [
        $questionData['option_a'] ?? $questionData['opsi_a'] ?? '',
        $questionData['option_b'] ?? $questionData['opsi_b'] ?? '',
        $questionData['option_c'] ?? $questionData['opsi_c'] ?? '',
        $questionData['option_d'] ?? $questionData['opsi_d'] ?? ''
    ];

    $wordCount = str_word_count((string)$question);
    if ($wordCount > 30) {
        $score += 15;
    } elseif ($wordCount > 20) {
        $score += 10;
    } elseif ($wordCount > 10) {
        $score += 5;
    }

    $optionLengths = array_map('strlen', array_map('strval', $options));
    $avgLength = array_sum($optionLengths) / 4;
    $variance = 0;
    foreach ($optionLengths as $len) {
        $variance += pow($len - $avgLength, 2);
    }
    $variance = sqrt($variance / 4);

    if ($variance < 5) {
        $score += 10;
    } elseif ($variance < 10) {
        $score += 5;
    }

    $complexWords = 0;
    foreach (explode(' ', (string)$question) as $word) {
        if (strlen($word) > 8) {
            $complexWords++;
        }
    }
    if ($complexWords > 3) {
        $score += 15;
    } elseif ($complexWords > 1) {
        $score += 8;
    }

    return min(100, max(0, $score));
}

/**
 * Estimate fidelity score (context relevance).
 */
function estimateFidelity(array $questionData, array $plagiarismResults): int
{
    $score = 75;

    $spanMatches = count($plagiarismResults['word_span_matches'] ?? []);
    $score -= ($spanMatches * 5);

    $jaccardScore = $plagiarismResults['jaccard']['similarity_score'] ?? 0;
    if ($jaccardScore > 50) {
        $score -= 20;
    } elseif ($jaccardScore > 30) {
        $score -= 10;
    }

    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    if (strpos(trim((string)$question), '?') === false) {
        $score -= 5;
    }
    if (str_word_count((string)$question) < 5) {
        $score -= 15;
    }

    return min(100, max(0, $score));
}

/**
 * Main plagiarism check function.
 */
function checkPlagiarism(array $questionData, string $section, string $part = 'default', ?int $excludeDraftId = null): array
{
    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    $optionA = $questionData['option_a'] ?? $questionData['opsi_a'] ?? '';
    $optionB = $questionData['option_b'] ?? $questionData['opsi_b'] ?? '';
    $optionC = $questionData['option_c'] ?? $questionData['opsi_c'] ?? '';
    $optionD = $questionData['option_d'] ?? $questionData['opsi_d'] ?? '';
    $correctAnswer = $questionData['correct_answer'] ?? $questionData['jawaban_benar'] ?? '';

    $fingerprint = generateFingerprint(
        (string)$question,
        (string)$optionA,
        (string)$optionB,
        (string)$optionC,
        (string)$optionD,
        (string)$correctAnswer,
        $section,
        $part
    );

    $duplicateCheck = checkDuplicateFingerprint($fingerprint, $section, $excludeDraftId);
    $wordSpanMatches = detectWordSpanMatches((string)$question, $section);
    $jaccardResult = calculateJaccardSimilarity((string)$question, $section);

    $plagiarismResults = [
        'fingerprint' => $fingerprint,
        'duplicate_check' => $duplicateCheck,
        'word_span_matches' => $wordSpanMatches,
        'jaccard' => $jaccardResult,
    ];

    $qualityScores = calculateQualityScores($questionData, $plagiarismResults);

    $passesPlagiarism = true;
    $skipReasons = [];

    if ($duplicateCheck['exists']) {
        $passesPlagiarism = false;
        $skipReasons[] = "Duplicate fingerprint found in {$duplicateCheck['source']}";
    }

    if (!empty($wordSpanMatches)) {
        $passesPlagiarism = false;
        $skipReasons[] = 'Found ' . count($wordSpanMatches) . ' matching 10-word sequence(s)';
    }

    if ($jaccardResult['flagged']) {
        $passesPlagiarism = false;
        $skipReasons[] = "Jaccard similarity ({$jaccardResult['similarity_score']}%) exceeds threshold ({$jaccardResult['threshold']}%)";
    }

    return [
        'passes' => $passesPlagiarism,
        'skip_reasons' => $skipReasons,
        'fingerprint' => $fingerprint,
        'duplicate_check' => $duplicateCheck,
        'word_span_detection' => [
            'matches_found' => count($wordSpanMatches),
            'matches' => $wordSpanMatches,
        ],
        'jaccard_similarity' => $jaccardResult,
        'quality_scores' => $qualityScores,
        'summary' => [
            'originality_score' => $qualityScores['originality'],
            'is_duplicate' => $duplicateCheck['exists'],
            'has_plagiarism' => !$passesPlagiarism,
            'recommendation' => $passesPlagiarism ? 'accept' : 'reject',
        ],
    ];
}

/**
 * Batch check multiple questions for plagiarism.
 */
function batchCheckPlagiarism(array $questions, string $section, string $part = 'default'): array
{
    $results = [];
    foreach ($questions as $index => $questionData) {
        $results[$index] = checkPlagiarism($questionData, $section, $part);
    }
    return $results;
}

/**
 * Get plagiarism statistics for a set of results.
 */
function getPlagiarismStatistics(array $results): array
{
    $total = count($results);
    $passed = 0;
    $rejected = 0;
    $duplicates = 0;
    $plagiarismFound = 0;

    $originalityScores = [];
    $difficultyScores = [];
    $fidelityScores = [];

    foreach ($results as $result) {
        if ($result['passes']) {
            $passed++;
        } else {
            $rejected++;
        }

        if (($result['duplicate_check']['exists'] ?? false) === true) {
            $duplicates++;
        }

        if ((($result['word_span_detection']['matches_found'] ?? 0) > 0) || (($result['jaccard_similarity']['flagged'] ?? false) === true)) {
            $plagiarismFound++;
        }

        $originalityScores[] = $result['quality_scores']['originality'] ?? 0;
        $difficultyScores[] = $result['quality_scores']['difficulty'] ?? 0;
        $fidelityScores[] = $result['quality_scores']['fidelity'] ?? 0;
    }

    return [
        'total_questions' => $total,
        'passed' => $passed,
        'rejected' => $rejected,
        'duplicates' => $duplicates,
        'plagiarism_detected' => $plagiarismFound,
        'pass_rate' => $total > 0 ? round(($passed / $total) * 100, 2) : 0,
        'average_scores' => [
            'originality' => $total > 0 ? round(array_sum($originalityScores) / $total, 2) : 0,
            'difficulty' => $total > 0 ? round(array_sum($difficultyScores) / $total, 2) : 0,
            'fidelity' => $total > 0 ? round(array_sum($fidelityScores) / $total, 2) : 0,
        ],
    ];
}

?>
