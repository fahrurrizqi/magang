<?php
/**
 * ValidationEngine - Question Validation and Non-Identity Verification
 * 
 * Performs multiple validation checks:
 * - Identity Check: Text similarity <85%
 * - Structure Validation: Required fields, answer format
 * - TOEFL Compliance: Word limits, question type accuracy
 * - Difficulty Calibration: Cognitive level alignment
 */

class ValidationEngine
{
    private $conn;
    
    // TOEFL compliance rules
    const MAX_STEM_LENGTH = 120;
    const MAX_OPTION_LENGTH = 80;
    const MIN_QUESTION_LENGTH = 10;
    
    const TOELF_SECTIONS = ['listening', 'structure', 'reading'];
    const VALID_ANSWERS = ['A', 'B', 'C', 'D'];
    
    /**
     * Constructor
     */
    public function __construct($db_connection)
    {
        $this->conn = $db_connection;
    }
    
    /**
     * Validate a question with all checks
     * 
     * @param array $question Question to validate
     * @return array Validation results
     */
    public function validate($question)
    {
        $results = [
            'is_valid' => true,
            'checks' => [],
            'errors' => [],
            'warnings' => []
        ];
        
        // 1. Identity Check
        $identityCheck = $this->checkIdentity($question);
        $results['checks']['identity'] = $identityCheck;
        if (!$identityCheck['passed']) {
            $results['is_valid'] = false;
            $results['errors'][] = $identityCheck['message'];
        }
        
        // 2. Structure Validation
        $structureCheck = $this->validateStructure($question);
        $results['checks']['structure'] = $structureCheck;
        if (!$structureCheck['valid']) {
            $results['is_valid'] = false;
            $results['errors'] = array_merge($results['errors'], $structureCheck['errors']);
        }
        
        // 3. TOEFL Compliance
        $toeflCheck = $this->validateTOEFLCompliance($question);
        $results['checks']['toefl_compliance'] = $toeflCheck;
        if (!$toeflCheck['compliant']) {
            $results['warnings'] = array_merge($results['warnings'], $toeflCheck['issues']);
        }
        
        // 4. Difficulty Calibration
        $difficultyCheck = $this->validateDifficulty($question);
        $results['checks']['difficulty'] = $difficultyCheck;
        
        // Overall validation status
        $results['validation_status'] = $results['is_valid'] ? 'passed' : 'failed';
        
        return $results;
    }
    
    /**
     * Check identity - ensure question is not too similar to existing ones
     */
    public function checkIdentity($question)
    {
        $stem = $question['question_stem'] ?? '';
        
        // Check against database
        $stmt = $this->conn->prepare("
            SELECT id, question_stem FROM generated_questions 
            WHERE section = ? AND question_type = ?
            LIMIT 50
        ");
        
        $section = $question['section'] ?? 'reading';
        $type = $question['question_type'] ?? 'general';
        
        $stmt->bind_param("ss", $section, $type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $similarQuestions = [];
        
        while ($row = $result->fetch_assoc()) {
            $similarity = $this->calculateSimilarity($stem, $row['question_stem']);
            
            if ($similarity >= 85) {
                $similarQuestions[] = [
                    'id' => $row['id'],
                    'similarity' => $similarity
                ];
            }
        }
        
        // Also check reference_questions
        $stmt2 = $this->conn->prepare("
            SELECT id, question_text FROM reference_questions 
            WHERE section = ?
            LIMIT 50
        ");
        $stmt2->bind_param("s", $section);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        
        while ($row = $result2->fetch_assoc()) {
            $text = $row['question_text'] ?? '';
            if (!empty($text)) {
                $similarity = $this->calculateSimilarity($stem, $text);
                
                if ($similarity >= 85) {
                    $similarQuestions[] = [
                        'id' => $row['id'],
                        'similarity' => $similarity,
                        'source' => 'reference'
                    ];
                }
            }
        }
        
        $passed = empty($similarQuestions);
        
        return [
            'passed' => $passed,
            'similar_questions' => $similarQuestions,
            'message' => $passed 
                ? 'No identical or very similar questions found' 
                : 'Question is too similar to existing questions (similarity >= 85%)'
        ];
    }
    
    /**
     * Validate structure - required fields present and properly formatted
     */
    public function validateStructure($question)
    {
        $errors = [];
        
        // Check required fields
        $requiredFields = ['question_stem', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer'];
        
        foreach ($requiredFields as $field) {
            if (!isset($question[$field]) || empty($question[$field])) {
                $errors[] = "Missing required field: $field";
            }
        }
        
        // Validate answer format
        if (isset($question['correct_answer'])) {
            if (!in_array($question['correct_answer'], self::VALID_ANSWERS)) {
                $errors[] = "Invalid correct_answer. Must be A, B, C, or D";
            }
        }
        
        // Validate option count
        $options = [
            $question['option_a'] ?? '',
            $question['option_b'] ?? '',
            $question['option_c'] ?? '',
            $question['option_d'] ?? ''
        ];
        
        $emptyOptions = 0;
        foreach ($options as $opt) {
            if (empty(trim($opt))) {
                $emptyOptions++;
            }
        }
        
        if ($emptyOptions > 0) {
            $errors[] = "Found $emptyOptions empty options. All 4 options must be filled.";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate TOEFL compliance
     */
    public function validateTOEFLCompliance($question)
    {
        $issues = [];
        
        // Check section validity
        $section = $question['section'] ?? '';
        if (!in_array($section, self::TOELF_SECTIONS)) {
            $issues[] = "Invalid section: $section";
        }
        
        // Check stem length
        $stemLength = strlen($question['question_stem'] ?? '');
        if ($stemLength > self::MAX_STEM_LENGTH) {
            $issues[] = "Question stem exceeds maximum length ($stemLength > " . self::MAX_STEM_LENGTH . ")";
        }
        
        if ($stemLength < self::MIN_QUESTION_LENGTH) {
            $issues[] = "Question stem too short ($stemLength < " . self::MIN_QUESTION_LENGTH . ")";
        }
        
        // Check option lengths
        $options = ['option_a', 'option_b', 'option_c', 'option_d'];
        foreach ($options as $opt) {
            $length = strlen($question[$opt] ?? '');
            if ($length > self::MAX_OPTION_LENGTH) {
                $issues[] = "$opt exceeds maximum length ($length > " . self::MAX_OPTION_LENGTH . ")";
            }
        }
        
        // Check cognitive level
        $cognitiveLevel = $question['cognitive_level'] ?? 0;
        if ($cognitiveLevel < 1 || $cognitiveLevel > 4) {
            $issues[] = "Invalid cognitive level: $cognitiveLevel (must be 1-4)";
        }
        
        return [
            'compliant' => empty($issues),
            'issues' => $issues
        ];
    }
    
    /**
     * Validate difficulty calibration
     */
    public function validateDifficulty($question)
    {
        $cognitiveLevel = $question['cognitive_level'] ?? 2;
        $difficultyWeight = $question['difficulty_weight'] ?? 5;
        
        // Check alignment between cognitive level and difficulty weight
        // Level 1 -> weight 1-3
        // Level 2 -> weight 4-5
        // Level 3 -> weight 6-7
        // Level 4 -> weight 8-10
        
        $expectedWeightRange = [
            1 => [1, 3],
            2 => [4, 5],
            3 => [6, 7],
            4 => [8, 10]
        ];
        
        $range = $expectedWeightRange[$cognitiveLevel] ?? [1, 10];
        $isAligned = $difficultyWeight >= $range[0] && $difficultyWeight <= $range[1];
        
        return [
            'aligned' => $isAligned,
            'cognitive_level' => $cognitiveLevel,
            'difficulty_weight' => $difficultyWeight,
            'expected_range' => $range,
            'message' => $isAligned 
                ? 'Difficulty properly calibrated' 
                : "Difficulty weight $difficultyWeight not aligned with cognitive level $cognitiveLevel (expected: {$range[0]}-{$range[1]})"
        ];
    }
    
    /**
     * Calculate text similarity using Levenshtein distance
     */
    private function calculateSimilarity($text1, $text2)
    {
        if (empty($text1) || empty($text2)) {
            return 0;
        }
        
        $text1 = strtolower(trim($text1));
        $text2 = strtolower(trim($text2));
        
        $levenshtein = levenshtein($text1, $text2);
        $maxLength = max(strlen($text1), strlen($text2));
        
        if ($maxLength == 0) {
            return 100;
        }
        
        return round((1 - ($levenshtein / $maxLength)) * 100, 2);
    }
    
    /**
     * Batch validate multiple questions
     */
    public function validateBatch($questions)
    {
        $results = [];
        
        foreach ($questions as $index => $question) {
            $results[$index] = $this->validate($question);
            $results[$index]['question_index'] = $index;
        }
        
        // Summary
        $total = count($questions);
        $passed = count(array_filter($results, function($r) { return $r['is_valid']; }));
        
        return [
            'total' => $total,
            'passed' => $passed,
            'failed' => $total - $passed,
            'questions' => $results
        ];
    }
    
    /**
     * Quick validation check (simplified)
     */
    public function quickValidate($question)
    {
        return [
            'valid' => !empty($question['question_stem']) 
                && !empty($question['option_a']) 
                && !empty($question['option_b']) 
                && !empty($question['option_c']) 
                && !empty($question['option_d'])
                && in_array($question['correct_answer'] ?? '', self::VALID_ANSWERS)
        ];
    }
}
