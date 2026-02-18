<?php
/**
 * QualityAssessor - Automated Quality Assessment for Generated Questions
 * 
 * Performs comprehensive quality checks:
 * - Distractor Quality: Plausibility scoring, parallel structure
 * - Stem Clarity: Language complexity, ambiguity detection
 * - Answer Key: Correctness verification
 * - Cognitive Alignment: Level accuracy scoring
 * 
 * Returns overall_quality_score (0-100) with detailed breakdown
 */

class QualityAssessor
{
    private $conn;
    
    // Quality thresholds
    const MIN_QUALITY_SCORE = 60;
    const MIN_DISTRACTOR_SCORE = 50;
    const MIN_STEM_CLARITY = 60;
    const MIN_COGNITIVE_ALIGNMENT = 70;
    
    /**
     * Constructor
     */
    public function __construct($db_connection)
    {
        $this->conn = $db_connection;
    }
    
    /**
     * Assess quality of a question
     * 
     * @param array $question Question to assess
     * @return array Quality assessment with score and breakdown
     */
    public function assess($question)
    {
        $assessment = [
            'overall_score' => 0,
            'breakdown' => [],
            'issues' => [],
            'recommendations' => []
        ];
        
        // 1. Distractor Quality Assessment
        $distractorScore = $this->assessDistractorQuality($question);
        $assessment['breakdown']['distractor_quality'] = $distractorScore;
        
        // 2. Stem Clarity Assessment
        $stemClarity = $this->assessStemClarity($question);
        $assessment['breakdown']['stem_clarity'] = $stemClarity;
        
        // 3. Answer Key Quality
        $answerKeyScore = $this->assessAnswerKey($question);
        $assessment['breakdown']['answer_key'] = $answerKeyScore;
        
        // 4. Cognitive Alignment
        $cognitiveScore = $this->assessCognitiveAlignment($question);
        $assessment['breakdown']['cognitive_alignment'] = $cognitiveScore;
        
        // Calculate weighted overall score
        $weights = [
            'distractor_quality' => 0.30,
            'stem_clarity' => 0.30,
            'answer_key' => 0.20,
            'cognitive_alignment' => 0.20
        ];
        
        $overallScore = 
            ($distractorScore['score'] * $weights['distractor_quality']) +
            ($stemClarity['score'] * $weights['stem_clarity']) +
            ($answerKeyScore['score'] * $weights['answer_key']) +
            ($cognitiveScore['score'] * $weights['cognitive_alignment']);
        
        $assessment['overall_score'] = round($overallScore, 1);
        
        // Determine quality level
        $assessment['quality_level'] = $this->getQualityLevel($overallScore);
        
        // Add issues found
        $assessment['issues'] = array_merge(
            $distractorScore['issues'] ?? [],
            $stemClarity['issues'] ?? [],
            $answerKeyScore['issues'] ?? [],
            $cognitiveScore['issues'] ?? []
        );
        
        // Add recommendations
        $assessment['recommendations'] = $this->generateRecommendations($assessment);
        
        return $assessment;
    }
    
    /**
     * Assess distractor quality - plausibility and parallel structure
     */
    private function assessDistractorQuality($question)
    {
        $issues = [];
        $score = 100;
        
        $options = [
            'A' => $question['option_a'] ?? '',
            'B' => $question['option_b'] ?? '',
            'C' => $question['option_c'] ?? '',
            'D' => $question['option_d'] ?? ''
        ];
        
        // Check for empty options
        $emptyCount = 0;
        foreach ($options as $opt) {
            if (empty(trim($opt))) {
                $emptyCount++;
            }
        }
        
        if ($emptyCount > 0) {
            $score -= ($emptyCount * 15);
            $issues[] = "$emptyCount empty options found";
        }
        
        // Check for duplicate options
        $uniqueOptions = array_unique(array_map('strtolower', $options));
        if (count($uniqueOptions) < 4) {
            $score -= 20;
            $issues[] = 'Duplicate options detected';
        }
        
        // Check parallel structure (options should be similar length and format)
        $lengths = array_map('strlen', $options);
        $avgLength = array_sum($lengths) / count($lengths);
        $variance = 0;
        foreach ($lengths as $len) {
            $variance += pow($len - $avgLength, 2);
        }
        $stdDev = sqrt($variance / count($lengths));
        
        // High variance indicates poor parallel structure
        if ($stdDev > 30) {
            $score -= 15;
            $issues[] = 'Options have inconsistent length (poor parallel structure)';
        }
        
        // Check for obviously wrong distractors
        $correctAnswer = $question['correct_answer'] ?? 'A';
        $correctOption = $options[$correctAnswer] ?? '';
        
        foreach ($options as $key => $opt) {
            if ($key !== $correctAnswer) {
                // Distractors should be plausible, not obviously wrong
                if (strlen($opt) < 3) {
                    $score -= 10;
                    $issues[] = "Option $key is too short to be plausible";
                }
            }
        }
        
        $score = max(0, min(100, $score));
        
        return [
            'score' => $score,
            'issues' => $issues,
            'passed' => $score >= self::MIN_DISTRACTOR_SCORE
        ];
    }
    
    /**
     * Assess stem clarity - language complexity, ambiguity
     */
    private function assessStemClarity($question)
    {
        $issues = [];
        $score = 100;
        
        $stem = $question['question_stem'] ?? '';
        
        // Check for empty stem
        if (empty(trim($stem))) {
            return [
                'score' => 0,
                'issues' => ['Question stem is empty'],
                'passed' => false
            ];
        }
        
        // Check stem length
        $length = strlen($stem);
        if ($length < 10) {
            $score -= 30;
            $issues[] = 'Stem too short';
        } elseif ($length > 150) {
            $score -= 15;
            $issues[] = 'Stem too long';
        }
        
        // Check for question marks
        if (strpos($stem, '?') === false && strpos($stem, '____') === false) {
            $score -= 10;
            $issues[] = 'Stem should end with question mark or blank';
        }
        
        // Check for ambiguous language
        $ambiguousPhrases = ['something', 'anything', 'everything', 'nothing'];
        foreach ($ambiguousPhrases as $phrase) {
            if (stripos($stem, $phrase) !== false) {
                $score -= 5;
                $issues[] = "Contains ambiguous phrase: $phrase";
            }
        }
        
        // Check for double negatives
        if (stripos($stem, "n't not") !== false || stripos($stem, "not un") !== false) {
            $score -= 15;
            $issues[] = 'Contains double negative';
        }
        
        // Check for proper grammar in stem
        if (preg_match('/\s{2,}/', $stem)) {
            $score -= 10;
            $issues[] = 'Contains multiple spaces';
        }
        
        $score = max(0, min(100, $score));
        
        return [
            'score' => $score,
            'issues' => $issues,
            'passed' => $score >= self::MIN_STEM_CLARITY
        ];
    }
    
    /**
     * Assess answer key quality
     */
    private function assessAnswerKey($question)
    {
        $issues = [];
        $score = 100;
        
        $correctAnswer = $question['correct_answer'] ?? '';
        
        // Check valid answer
        if (!in_array($correctAnswer, ['A', 'B', 'C', 'D'])) {
            return [
                'score' => 0,
                'issues' => ['Invalid correct answer: ' . $correctAnswer],
                'passed' => false
            ];
        }
        
        // Check explanation
        $explanation = $question['explanation'] ?? '';
        if (empty(trim($explanation))) {
            $score -= 20;
            $issues[] = 'Missing explanation';
        } elseif (strlen($explanation) < 20) {
            $score -= 10;
            $issues[] = 'Explanation too short';
        }
        
        // Check correct answer is different from distractors
        $options = [
            'A' => $question['option_a'] ?? '',
            'B' => $question['option_b'] ?? '',
            'C' => $question['option_c'] ?? '',
            'D' => $question['option_d'] ?? ''
        ];
        
        $correctOption = $options[$correctAnswer] ?? '';
        
        foreach ($options as $key => $opt) {
            if ($key !== $correctAnswer && strtolower(trim($opt)) === strtolower(trim($correctOption))) {
                $score -= 30;
                $issues[] = 'Correct answer is identical to another option';
            }
        }
        
        $score = max(0, min(100, $score));
        
        return [
            'score' => $score,
            'issues' => $issues,
            'passed' => $score >= 50
        ];
    }
    
    /**
     * Assess cognitive alignment
     */
    private function assessCognitiveAlignment($question)
    {
        $issues = [];
        $score = 100;
        
        $cognitiveLevel = $question['cognitive_level'] ?? 2;
        $difficultyWeight = $question['difficulty_weight'] ?? 5;
        
        // Check cognitive level is valid
        if ($cognitiveLevel < 1 || $cognitiveLevel > 4) {
            $score -= 30;
            $issues[] = 'Invalid cognitive level: ' . $cognitiveLevel;
        }
        
        // Check difficulty weight alignment
        $expectedRanges = [
            1 => [1, 3],
            2 => [4, 5],
            3 => [6, 7],
            4 => [8, 10]
        ];
        
        $expected = $expectedRanges[$cognitiveLevel] ?? [1, 10];
        
        if ($difficultyWeight < $expected[0] || $difficultyWeight > $expected[1]) {
            $score -= 25;
            $issues[] = "Difficulty weight $difficultyWeight not aligned with cognitive level $cognitiveLevel (expected: {$expected[0]}-{$expected[1]})";
        }
        
        // Check section matches question type
        $section = $question['section'] ?? '';
        $questionType = $question['question_type'] ?? '';
        
        $validCombinations = [
            'listening' => ['implied_meaning', 'inference', 'detail', 'main_idea', 'purpose', 'attitude'],
            'reading' => ['main_idea', 'vocabulary', 'inference', 'detail', 'purpose', 'reference', 'tone'],
            'structure' => ['sentence_completion', 'error_identification']
        ];
        
        if (isset($validCombinations[$section])) {
            if (!in_array($questionType, $validCombinations[$section])) {
                $score -= 15;
                $issues[] = "Question type '$questionType' may not match section '$section'";
            }
        }
        
        $score = max(0, min(100, $score));
        
        return [
            'score' => $score,
            'issues' => $issues,
            'passed' => $score >= self::MIN_COGNITIVE_ALIGNMENT
        ];
    }
    
    /**
     * Get quality level based on score
     */
    private function getQualityLevel($score)
    {
        if ($score >= 90) return 'Excellent';
        if ($score >= 75) return 'Good';
        if ($score >= 60) return 'Acceptable';
        if ($score >= 40) return 'Needs Improvement';
        return 'Poor';
    }
    
    /**
     * Generate recommendations based on issues
     */
    private function generateRecommendations($assessment)
    {
        $recommendations = [];
        
        if ($assessment['breakdown']['distractor_quality']['score'] < 70) {
            $recommendations[] = 'Review and improve distractor options for better plausibility';
        }
        
        if ($assessment['breakdown']['stem_clarity']['score'] < 70) {
            $recommendations[] = 'Simplify question stem and remove ambiguous language';
        }
        
        if ($assessment['breakdown']['answer_key']['score'] < 70) {
            $recommendations[] = 'Add detailed explanation for the correct answer';
        }
        
        if ($assessment['breakdown']['cognitive_alignment']['score'] < 70) {
            $recommendations[] = 'Review cognitive level and difficulty weight alignment';
        }
        
        if (empty($recommendations)) {
            $recommendations[] = 'Question meets quality standards';
        }
        
        return $recommendations;
    }
    
    /**
     * Quick quality check (simplified)
     */
    public function quickCheck($question)
    {
        $assessment = $this->assess($question);
        
        return [
            'passed' => $assessment['overall_score'] >= self::MIN_QUALITY_SCORE,
            'score' => $assessment['overall_score']
        ];
    }
    
    /**
     * Batch assess multiple questions
     */
    public function assessBatch($questions)
    {
        $results = [];
        
        foreach ($questions as $index => $question) {
            $results[$index] = $this->assess($question);
            $results[$index]['question_index'] = $index;
        }
        
        // Summary
        $total = count($questions);
        $avgScore = 0;
        foreach ($results as $r) {
            $avgScore += $r['overall_score'];
        }
        $avgScore = $total > 0 ? round($avgScore / $total, 1) : 0;
        
        return [
            'total' => $total,
            'average_score' => $avgScore,
            'questions' => $results
        ];
    }
}
