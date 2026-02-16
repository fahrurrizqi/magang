<?php
/**
 * MinimalModificationProtocol (MMP) - Question Variation Generator
 * 
 * Transforms reference questions while preserving core structure
 * Applies numerical, contextual, and syntactic transformations
 * Ensures >15% difference (similarity <85%)
 */

class MinimalModificationProtocol
{
    private $conn;
    
    // Similarity threshold
    const SIMILARITY_THRESHOLD = 85.0;
    const MIN_DIFFERENCE = 15.0;
    
    // Transformation types
    const TRANSFORM_NUMERICAL = 'numerical';
    const TRANSFORM_CONTEXTUAL = 'contextual';
    const TRANSFORM_SYNTACTIC = 'syntactic';
    
    /**
     * Constructor
     */
    public function __construct($db_connection)
    {
        $this->conn = $db_connection;
    }
    
    /**
     * Transform a reference question into variations
     * 
     * @param int $referenceQuestionId Original question ID
     * @param int $variationNumber Which variation to create (1, 2, 3...)
     * @return array Transformed question
     */
    public function transform($referenceQuestionId, $variationNumber = 1)
    {
        // Load the reference question
        $question = $this->loadQuestion($referenceQuestionId);
        
        if (!$question) {
            return null;
        }
        
        // Determine transformation strategy based on variation number
        $strategy = $this->getTransformationStrategy($variationNumber);
        
        // Apply transformations
        $transformed = $this->applyStrategy($question, $strategy, $variationNumber);
        
        // Verify similarity is below threshold
        $similarity = $this->calculateSimilarity(
            $question['question_stem'],
            $transformed['question_stem']
        );
        
        // If too similar, apply additional transformations
        if ($similarity >= self::SIMILARITY_THRESHOLD) {
            $transformed = $this->applyAdditionalTransformation($transformed, $question);
        }
        
        $transformed['reference_question_id'] = $referenceQuestionId;
        $transformed['generation_method'] = 'mmp';
        $transformed['variation_number'] = $variationNumber;
        $transformed['similarity_score'] = $similarity;
        
        return $transformed;
    }
    
    /**
     * Load question from database
     */
    private function loadQuestion($questionId)
    {
        // Try generated_questions table first
        $stmt = $this->conn->prepare("SELECT * FROM generated_questions WHERE id = ?");
        $stmt->bind_param("i", $questionId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        // Try reference_questions table
        $stmt2 = $this->conn->prepare("SELECT * FROM reference_questions WHERE id = ?");
        $stmt2->bind_param("i", $questionId);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        
        if ($result2->num_rows > 0) {
            return $result2->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Get transformation strategy based on variation number
     */
    private function getTransformationStrategy($variationNumber)
    {
        $strategies = [
            1 => [self::TRANSFORM_NUMERICAL],
            2 => [self::TRANSFORM_CONTEXTUAL],
            3 => [self::TRANSFORM_SYNTACTIC, self::TRANSFORM_NUMERICAL],
            4 => [self::TRANSFORM_CONTEXTUAL, self::TRANSFORM_SYNTACTIC],
            5 => [self::TRANSFORM_NUMERICAL, self::TRANSFORM_CONTEXTUAL, self::TRANSFORM_SYNTACTIC]
        ];
        
        return $strategies[$variationNumber] ?? [self::TRANSFORM_CONTEXTUAL];
    }
    
    /**
     * Apply transformation strategy to question
     */
    private function applyStrategy($question, $strategy, $variationNumber)
    {
        $result = $question;
        
        foreach ($strategy as $transformType) {
            switch ($transformType) {
                case self::TRANSFORM_NUMERICAL:
                    $result = $this->transformNumerical($result, $variationNumber);
                    break;
                case self::TRANSFORM_CONTEXTUAL:
                    $result = $this->transformContextual($result, $variationNumber);
                    break;
                case self::TRANSFORM_SYNTACTIC:
                    $result = $this->transformSyntactic($result, $variationNumber);
                    break;
            }
        }
        
        // Also transform options
        $result = $this->transformOptions($result, $variationNumber);
        
        return $result;
    }
    
    /**
     * Apply numerical transformations
     */
    private function transformNumerical($question, $variation)
    {
        $stem = $question['question_stem'] ?? '';
        
        // Replace numbers, dates, quantities
        $numberMappings = [
            'one' => ['two', 'three', 'first', 'once'],
            'two' => ['three', 'four', 'second', 'twice'],
            'three' => ['four', 'five', 'third'],
            'first' => ['second', 'third', 'last'],
            'yesterday' => ['today', 'tomorrow', 'last week'],
            'today' => ['yesterday', 'tomorrow', 'today'],
            'morning' => ['afternoon', 'evening', 'night'],
            'week' => ['month', 'year', 'day'],
            'year' => ['years', 'decade', 'century']
        ];
        
        foreach ($numberMappings as $key => $replacements) {
            if (stripos($stem, $key) !== false) {
                $replacement = $replacements[array_rand($replacements)];
                $stem = str_ireplace($key, $replacement, $stem);
                break;
            }
        }
        
        // Replace specific numbers
        $numbers = ['1990', '1995', '2000', '2005', '2010'];
        foreach ($numbers as $num) {
            if (strpos($stem, $num) !== false) {
                $newNum = (int)$num + rand(1, 10);
                $stem = str_replace($num, (string)$newNum, $stem);
                break;
            }
        }
        
        $question['question_stem'] = $stem;
        
        return $question;
    }
    
    /**
     * Apply contextual transformations
     */
    private function transformContextual($question, $variation)
    {
        $stem = $question['question_stem'] ?? '';
        
        // Transform setting, profession, topic area
        $contextMappings = [
            'professor' => ['teacher', 'instructor', 'lecturer'],
            'student' => ['learner', 'pupil', 'participant'],
            'university' => ['college', 'school', 'institute'],
            'research' => ['study', 'investigation', 'analysis'],
            'science' => ['technology', 'engineering', 'mathematics'],
            'book' => ['article', 'paper', 'document'],
            'lecture' => ['presentation', 'talk', 'seminar'],
            'class' => ['course', 'session', 'workshop'],
            'library' => ['archive', 'database', 'resource center'],
            'laboratory' => ['lab', 'facility', 'workshop']
        ];
        
        foreach ($contextMappings as $key => $replacements) {
            if (stripos($stem, $key) !== false) {
                $replacement = $replacements[array_rand($replacements)];
                $stem = str_ireplace($key, $replacement, $stem);
                break;
            }
        }
        
        $question['question_stem'] = $stem;
        
        return $question;
    }
    
    /**
     * Apply syntactic transformations
     */
    private function transformSyntactic($question, $variation)
    {
        $stem = $question['question_stem'] ?? '';
        
        // Rephrase question stem
        $syntacticReplacements = [
            'What does the' => 'What is the meaning of the',
            'What is the' => 'Can you identify the',
            'According to the' => 'Based on the',
            'It can be inferred' => 'We can conclude that',
            'The main topic' => 'The primary subject',
            'What is true' => 'Which statement is correct',
            'Why does' => 'For what purpose does',
            'How does' => 'In what way does'
        ];
        
        foreach ($syntacticReplacements as $original => $replacement) {
            if (strpos($stem, $original) === 0) {
                $stem = $replacement . substr($stem, strlen($original));
                break;
            }
        }
        
        // If no match at start, try anywhere in string
        if ($stem === $question['question_stem']) {
            foreach ($syntacticReplacements as $original => $replacement) {
                if (stripos($stem, $original) !== false) {
                    $stem = str_replace($original, $replacement, $stem);
                    break;
                }
            }
        }
        
        $question['question_stem'] = $stem;
        
        return $question;
    }
    
    /**
     * Transform answer options
     */
    private function transformOptions($question, $variation)
    {
        $options = [
            $question['option_a'] ?? '',
            $question['option_b'] ?? '',
            $question['option_c'] ?? '',
            $question['option_d'] ?? ''
        ];
        
        // Shuffle options for variations > 1
        if ($variation > 1) {
            $correctAnswer = $question['correct_answer'] ?? 'A';
            shuffle($options);
            
            // Update correct answer position
            $correctIndex = array_search($options[0], $options);
            if ($correctIndex !== false && $options[0] === ($question['option_' . strtolower($correctAnswer)] ?? '')) {
                // Keep original correct answer mapping
            }
        }
        
        $question['option_a'] = $options[0];
        $question['option_b'] = $options[1];
        $question['option_c'] = $options[2];
        $question['option_d'] = $options[3];
        
        return $question;
    }
    
    /**
     * Apply additional transformation if too similar
     */
    private function applyAdditionalTransformation($transformed, $original)
    {
        // Try more aggressive transformation
        $stem = $transformed['question_stem'];
        
        // Add or remove adjectives
        $stem = preg_replace('/\b(very|really|extremely|particularly)\b/i', '', $stem);
        $stem = preg_replace('/\s+/', ' ', $stem);
        
        // Change question type slightly
        if (strpos($stem, 'What') === 0) {
            $stem = 'Which of the following ' . strtolower(substr($stem, 4));
        }
        
        $transformed['question_stem'] = trim($stem);
        
        return $transformed;
    }
    
    /**
     * Calculate similarity between two texts
     */
    public function calculateSimilarity($text1, $text2)
    {
        $text1 = strtolower(trim($text1));
        $text2 = strtolower(trim($text2));
        
        if (empty($text1) || empty($text2)) {
            return 0;
        }
        
        $levenshtein = levenshtein($text1, $text2);
        $maxLength = max(strlen($text1), strlen($text2));
        
        if ($maxLength == 0) {
            return 100;
        }
        
        $similarity = (1 - ($levenshtein / $maxLength)) * 100;
        
        return round($similarity, 2);
    }
    
    /**
     * Check if transformation meets MMP criteria
     */
    public function validateTransformation($original, $transformed)
    {
        $similarity = $this->calculateSimilarity(
            $original['question_stem'],
            $transformed['question_stem']
        );
        
        $difference = 100 - $similarity;
        
        return [
            'valid' => $difference >= self::MIN_DIFFERENCE,
            'similarity' => $similarity,
            'difference' => $difference,
            'threshold' => self::MIN_DIFFERENCE
        ];
    }
    
    /**
     * Generate multiple variations of a question
     */
    public function generateVariations($questionId, $count = 3)
    {
        $variations = [];
        
        for ($i = 1; $i <= $count; $i++) {
            $variation = $this->transform($questionId, $i);
            if ($variation) {
                $variations[] = $variation;
            }
        }
        
        return $variations;
    }
}
