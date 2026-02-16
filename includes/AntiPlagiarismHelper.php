<?php
/**
 * Anti-Plagiarism Helper for AI Generator Pro
 * 
 * Provides plagiarism detection and quality scoring for AI-generated TOEFL questions.
 * Implements two-tier plagiarism detection:
 * - Tier 1: Word Span Detection (10-word sequences)
 * - Tier 2: Jaccard Trigram Similarity (35% threshold)
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('INCLUDED')) {
    defined('INCLUDED') || define('INCLUDED', true);
}

/**
 * Normalize text for comparison
 * 
 * Converts text to lowercase, removes punctuation, and normalizes whitespace.
 * 
 * @param string $text The text to normalize
 * @return string The normalized text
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
 * 
 * Creates an index of k-word sequences from normalized text.
 * 
 * @param string $normText The normalized text
 * @param int $k The number of words in each sequence (default: 10)
 * @return array Associative array of word sequences as keys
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
 * 
 * Detects if any 10-word sequence matches existing questions.
 * 
 * @param string $normText The normalized text to check
 * @param array $seqIndex The sequence index to compare against
 * @param int $k The number of words in each sequence (default: 10)
 * @return bool True if a shared span is found, false otherwise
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
 * 
 * Checks for 10-word sequences that match existing questions in the database.
 * 
 * @param string $text The text to check
 * @param string $section The section type ('structure', 'reading', 'listening')
 * @return array Array of matched sequences with their locations
 */
function detectWordSpanMatches(string $text, string $section): array
{
    global $conn;
    
    $matches = [];
    $normText = normalizeText($text);
    $k = 10;
    
    // Get all existing questions for this section
    $existingQuestions = fetchExistingQuestions($section);
    
    foreach ($existingQuestions as $question) {
        $existingNorm = normalizeText($question['pertanyaan']);
        $seqIndex = buildWordSeqIndex($existingNorm, $k);
        
        if (hasSharedWordSpan($normText, $seqIndex, $k)) {
            // Find the specific matching sequences
            $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
            
            for ($i = 0; $i <= count($words) - $k; $i++) {
                $seq = implode(' ', array_slice($words, $i, $k));
                if (isset($seqIndex[$seq])) {
                    $matches[] = [
                        'sequence' => $seq,
                        'location' => [
                            'start' => $i,
                            'end' => $i + $k - 1
                        ],
                        'matched_question_id' => $question['id'] ?? null,
                        'matched_question_preview' => substr($question['pertanyaan'], 0, 100) . '...'
                    ];
                }
            }
        }
    }
    
    return $matches;
}

/**
 * Generate word trigrams from normalized text
 * 
 * Creates a set of word trigrams (3-word sequences) for similarity comparison.
 * 
 * @param string $normText The normalized text
 * @return array Associative array of trigrams as keys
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
 * 
 * Computes Jaccard similarity coefficient between two texts using trigrams.
 * Threshold: 35% (0.35) - values >= threshold indicate potential plagiarism.
 * 
 * @param string $a First normalized text
 * @param string $b Second normalized text
 * @return float Jaccard similarity coefficient (0.0 to 1.0)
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
 * 
 * Compares text against all existing questions in a section using Jaccard trigram similarity.
 * 
 * @param string $text The text to check
 * @param string $section The section type ('structure', 'reading', 'listening')
 * @return array Array containing similarity score and flagged status
 */
function calculateJaccardSimilarity(string $text, string $section): array
{
    global $conn;
    
    $threshold = 0.35;
    $normText = normalizeText($text);
    $maxSimilarity = 0.0;
    $flagged = false;
    $similarQuestions = [];
    
    // Get all existing questions for this section
    $existingQuestions = fetchExistingQuestions($section);
    
    foreach ($existingQuestions as $question) {
        $existingNorm = normalizeText($question['pertanyaan']);
        $similarity = jaccardWordTrigrams($normText, $existingNorm);
        
        if ($similarity > $maxSimilarity) {
            $maxSimilarity = $similarity;
        }
        
        if ($similarity >= $threshold) {
            $flagged = true;
            $similarQuestions[] = [
                'id' => $question['id'] ?? null,
                'similarity' => round($similarity * 100, 2),
                'preview' => substr($question['pertanyaan'], 0, 100) . '...'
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
 * 
 * Creates a unique 64-character hex string fingerprint for duplicate detection.
 * 
 * @param string $questionText The question text
 * @param string $optionA Option A text
 * @param string $optionB Option B text
 * @param string $optionC Option C text
 * @param string $optionD Option D text
 * @param string $correctAnswer The correct answer (A, B, C, or D)
 * @param string $section The section type
 * @param string $part The part identifier
 * @return string 64-character hexadecimal SHA256 hash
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
    // Normalize all text components
    $normQuestion = normalizeText($questionText);
    $normA = normalizeText($optionA);
    $normB = normalizeText($optionB);
    $normC = normalizeText($optionC);
    $normD = normalizeText($optionD);
    
    // Build fingerprint string: exam|section|part|normalized_question|normalized_options
    // Using 'itp' as fixed exam type
    $fingerprintString = "itp|{$section}|{$part}|{$normQuestion}|{$normA}|{$normB}|{$normC}|{$normD}|{$correctAnswer}";
    
    return hash('sha256', $fingerprintString);
}

/**
 * Check if fingerprint exists in database
 * 
 * Searches for duplicate fingerprints in both draft and production tables.
 * 
 * @param string $fingerprint The 64-character SHA256 fingerprint
 * @param string $section The section type
 * @return array Array containing 'exists' boolean and 'draft_id' if found
 */
function checkDuplicateFingerprint(string $fingerprint, string $section): array
{
    global $conn;
    
    // Check in ai_question_drafts table
    $stmt = $conn->prepare("SELECT id, status FROM ai_question_drafts WHERE fingerprint = ? LIMIT 1");
    $stmt->bind_param("s", $fingerprint);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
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
    
    // Also check production tables by generating fingerprint from existing questions
    // This is more expensive but ensures no duplicates in production
    $existingQuestions = fetchExistingQuestions($section);
    
    foreach ($existingQuestions as $question) {
        $existingFingerprint = generateFingerprint(
            $question['pertanyaan'],
            $question['opsi_a'] ?? '',
            $question['opsi_b'] ?? '',
            $question['opsi_c'] ?? '',
            $question['opsi_d'] ?? '',
            $question['jawaban_benar'] ?? '',
            $section,
            $question['part'] ?? ''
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
 * Fetch existing questions from database for a section
 * 
 * Retrieves all questions from the appropriate production table.
 * 
 * @param string $section The section type ('structure', 'reading', 'listening')
 * @return array Array of question data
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
 * Calculate quality scores for a question
 * 
 * Computes originality, difficulty, and fidelity scores on a 0-100 scale.
 * 
 * @param array $questionData The question data array
 * @param array $plagiarismResults Results from plagiarism checks
 * @return array Array of quality scores
 */
function calculateQualityScores(array $questionData, array $plagiarismResults): array
{
    // Originality Score: 100 - (Jaccard overlap * 100)
    // Higher is better (more original)
    $jaccardScore = $plagiarismResults['jaccard']['similarity_score'] ?? 0;
    $originality = max(0, 100 - $jaccardScore);
    
    // Deduct for word span matches
    $spanMatches = count($plagiarismResults['word_span_matches'] ?? []);
    $originality = max(0, $originality - ($spanMatches * 10));
    
    // Difficulty Score: Based on question characteristics
    $difficulty = estimateDifficulty($questionData);
    
    // Fidelity Score: Context relevance estimate
    $fidelity = estimateFidelity($questionData, $plagiarismResults);
    
    return [
        'originality' => round($originality, 2),
        'difficulty' => round($difficulty, 2),
        'fidelity' => round($fidelity, 2),
        'overall' => round(($originality + $difficulty + $fidelity) / 3, 2)
    ];
}

/**
 * Estimate difficulty score based on question characteristics
 * 
 * @param array $questionData The question data
 * @return int Difficulty score (0-100)
 */
function estimateDifficulty(array $questionData): int
{
    $score = 50; // Base score
    
    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    $options = [
        $questionData['option_a'] ?? $questionData['opsi_a'] ?? '',
        $questionData['option_b'] ?? $questionData['opsi_b'] ?? '',
        $questionData['option_c'] ?? $questionData['opsi_c'] ?? '',
        $questionData['option_d'] ?? $questionData['opsi_d'] ?? ''
    ];
    
    // Word count factor (longer questions tend to be harder)
    $wordCount = str_word_count($question);
    if ($wordCount > 30) {
        $score += 15;
    } elseif ($wordCount > 20) {
        $score += 10;
    } elseif ($wordCount > 10) {
        $score += 5;
    }
    
    // Option length variance (more similar options = harder)
    $optionLengths = array_map('strlen', $options);
    $avgLength = array_sum($optionLengths) / 4;
    $variance = 0;
    foreach ($optionLengths as $len) {
        $variance += pow($len - $avgLength, 2);
    }
    $variance = sqrt($variance / 4);
    
    // Lower variance means options are more similar in length (potentially harder)
    if ($variance < 5) {
        $score += 10;
    } elseif ($variance < 10) {
        $score += 5;
    }
    
    // Check for complex vocabulary (words > 8 characters)
    $complexWords = 0;
    foreach (explode(' ', $question) as $word) {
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
 * Estimate fidelity score (context relevance)
 * 
 * @param array $questionData The question data
 * @param array $plagiarismResults Results from plagiarism checks
 * @return int Fidelity score (0-100)
 */
function estimateFidelity(array $questionData, array $plagiarismResults): int
{
    $score = 75; // Base score (assume good fidelity by default)
    
    // If there are word span matches, reduce fidelity
    $spanMatches = count($plagiarismResults['word_span_matches'] ?? []);
    $score -= ($spanMatches * 5);
    
    // If Jaccard similarity is high, might be copying from context
    $jaccardScore = $plagiarismResults['jaccard']['similarity_score'] ?? 0;
    if ($jaccardScore > 50) {
        $score -= 20;
    } elseif ($jaccardScore > 30) {
        $score -= 10;
    }
    
    // Check if question has proper structure
    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    
    // Questions should end with '?'
    if (strpos(trim($question), '?') === false) {
        $score -= 5;
    }
    
    // Check for minimum content
    if (str_word_count($question) < 5) {
        $score -= 15;
    }
    
    return min(100, max(0, $score));
}

/**
 * Main plagiarism check function
 * 
 * Runs all plagiarism checks and returns comprehensive result.
 * 
 * @param array $questionData The question data array containing:
 *   - question (or pertanyaan): The question text
 *   - option_a (or opsi_a): Option A
 *   - option_b (or opsi_b): Option B
 *   - option_c (or opsi_c): Option C
 *   - option_d (or opsi_d): Option D
 *   - correct_answer (or jawaban_benar): Correct answer (A, B, C, D)
 * @param string $section The section type ('structure', 'reading', 'listening')
 * @param string $part The part identifier ('A', 'B', 'default')
 * @return array Comprehensive plagiarism check results
 */
function checkPlagiarism(array $questionData, string $section, string $part = 'default'): array
{
    // Normalize input data - handle both naming conventions
    $question = $questionData['question'] ?? $questionData['pertanyaan'] ?? '';
    $optionA = $questionData['option_a'] ?? $questionData['opsi_a'] ?? '';
    $optionB = $questionData['option_b'] ?? $questionData['opsi_b'] ?? '';
    $optionC = $questionData['option_c'] ?? $questionData['opsi_c'] ?? '';
    $optionD = $questionData['option_d'] ?? $questionData['opsi_d'] ?? '';
    $correctAnswer = $questionData['correct_answer'] ?? $questionData['jawaban_benar'] ?? '';
    
    // Generate fingerprint
    $fingerprint = generateFingerprint(
        $question,
        $optionA,
        $optionB,
        $optionC,
        $optionD,
        $correctAnswer,
        $section,
        $part
    );
    
    // Check for duplicate fingerprint
    $duplicateCheck = checkDuplicateFingerprint($fingerprint, $section);
    
    // Word span detection
    $wordSpanMatches = detectWordSpanMatches($question, $section);
    
    // Jaccard similarity
    $jaccardResult = calculateJaccardSimilarity($question, $section);
    
    // Compile plagiarism results
    $plagiarismResults = [
        'fingerprint' => $fingerprint,
        'duplicate_check' => $duplicateCheck,
        'word_span_matches' => $wordSpanMatches,
        'jaccard' => $jaccardResult
    ];
    
    // Calculate quality scores
    $qualityScores = calculateQualityScores($questionData, $plagiarismResults);
    
    // Determine if question passes plagiarism check
    $passesPlagiarism = true;
    $skipReasons = [];
    
    // Check duplicate
    if ($duplicateCheck['exists']) {
        $passesPlagiarism = false;
        $skipReasons[] = "Duplicate fingerprint found in {$duplicateCheck['source']}";
    }
    
    // Check word span matches (any match = skip)
    if (!empty($wordSpanMatches)) {
        $passesPlagiarism = false;
        $skipReasons[] = "Found " . count($wordSpanMatches) . " matching 10-word sequence(s)";
    }
    
    // Check Jaccard similarity (>= 35% = skip)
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
            'matches' => $wordSpanMatches
        ],
        'jaccard_similarity' => $jaccardResult,
        'quality_scores' => $qualityScores,
        'summary' => [
            'originality_score' => $qualityScores['originality'],
            'is_duplicate' => $duplicateCheck['exists'],
            'has_plagiarism' => !$passesPlagiarism,
            'recommendation' => $passesPlagiarism ? 'accept' : 'reject'
        ]
    ];
}

/**
 * Batch check multiple questions for plagiarism
 * 
 * Runs plagiarism checks on multiple questions efficiently.
 * 
 * @param array $questions Array of question data arrays
 * @param string $section The section type
 * @param string $part The part identifier
 * @return array Array of plagiarism check results for each question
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
 * Get plagiarism statistics for a set of results
 * 
 * Summarizes plagiarism check results for reporting.
 * 
 * @param array $results Array of plagiarism check results
 * @return array Statistics summary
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
        
        if ($result['duplicate_check']['exists']) {
            $duplicates++;
        }
        
        if ($result['word_span_detection']['matches_found'] > 0 || 
            $result['jaccard_similarity']['flagged']) {
            $plagiarismFound++;
        }
        
        $originalityScores[] = $result['quality_scores']['originality'];
        $difficultyScores[] = $result['quality_scores']['difficulty'];
        $fidelityScores[] = $result['quality_scores']['fidelity'];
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
            'fidelity' => $total > 0 ? round(array_sum($fidelityScores) / $total, 2) : 0
        ]
    ];
}
?>
