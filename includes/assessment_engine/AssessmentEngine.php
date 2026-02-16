<?php
/**
 * AssessmentEngine - Main Orchestrator for Unified Assessment Engine
 * 
 * Coordinates all three question generation methodologies:
 * - Template-Based Generation
 * - Passage-Driven Generation  
 * - Rule-Based Grammar Generation
 * 
 * Also handles MMP variations, validation, and quality assessment
 */

require_once __DIR__ . '/autoload.php';

class AssessmentEngine
{
    private $conn;
    private $templateGenerator;
    private $passageGenerator;
    private $grammarGenerator;
    private $mmp;
    private $validator;
    private $qualityAssessor;
    
    /**
     * Constructor - Initialize all components
     */
    public function __construct($db_connection = null)
    {
        // Use provided connection or get from global
        $this->conn = $db_connection ?? getAssessmentEngineDB();
        
        // Load dependencies
        loadAssessmentEngineDependencies();
        
        // Initialize all generators and validators
        $this->templateGenerator = new TemplateGenerator($this->conn);
        $this->passageGenerator = new PassageGenerator($this->conn);
        $this->grammarGenerator = new GrammarGenerator($this->conn);
        $this->mmp = new MinimalModificationProtocol($this->conn);
        $this->validator = new ValidationEngine($this->conn);
        $this->qualityAssessor = new QualityAssessor($this->conn);
    }
    
    /**
     * Generate questions from template
     * 
     * @param int $templateId Template ID from generation_templates
     * @param int $count Number of questions to generate
     * @param array $params Additional parameters for generation
     * @return array Generated questions
     */
    public function generateFromTemplate($templateId, $count = 1, $params = [])
    {
        $questions = [];
        
        for ($i = 0; $i < $count; $i++) {
            $question = $this->templateGenerator->generate($templateId, $params);
            
            if ($question) {
                // Validate the question
                $validation = $this->validateQuestion($question);
                $question['validation'] = $validation;
                
                // Assess quality
                $quality = $this->assessQuality($question);
                $question['quality'] = $quality;
                
                $questions[] = $question;
            }
        }
        
        return [
            'method' => 'template',
            'template_id' => $templateId,
            'count' => count($questions),
            'questions' => $questions
        ];
    }
    
    /**
     * Generate questions from passage/transcript
     * 
     * @param string $passage Text passage or transcript
     * @param string $type Question type (main_idea, detail, vocabulary, inference)
     * @param int $count Number of questions to generate
     * @return array Generated questions
     */
    public function generateFromPassage($passage, $type = 'main_idea', $count = 1)
    {
        $questions = [];
        
        for ($i = 0; $i < $count; $i++) {
            $question = $this->passageGenerator->generate($passage, $type);
            
            if ($question) {
                // Validate the question
                $validation = $this->validateQuestion($question);
                $question['validation'] = $validation;
                
                // Assess quality
                $quality = $this->assessQuality($question);
                $question['quality'] = $quality;
                
                $questions[] = $question;
            }
        }
        
        return [
            'method' => 'passage',
            'passage_type' => $type,
            'count' => count($questions),
            'questions' => $questions
        ];
    }
    
    /**
     * Generate questions from grammar rule
     * 
     * @param int $ruleId Grammar rule ID from grammar_rules
     * @param int $count Number of questions to generate
     * @return array Generated questions
     */
    public function generateFromGrammarRule($ruleId, $count = 1)
    {
        $questions = [];
        
        for ($i = 0; $i < $count; $i++) {
            $question = $this->grammarGenerator->generate($ruleId);
            
            if ($question) {
                // Validate the question
                $validation = $this->validateQuestion($question);
                $question['validation'] = $validation;
                
                // Assess quality
                $quality = $this->assessQuality($question);
                $question['quality'] = $quality;
                
                $questions[] = $question;
            }
        }
        
        return [
            'method' => 'grammar',
            'rule_id' => $ruleId,
            'count' => count($questions),
            'questions' => $questions
        ];
    }
    
    /**
     * Generate variations using Minimal Modification Protocol
     * 
     * @param int $referenceQuestionId Original question ID
     * @param int $variations Number of variations to generate
     * @return array Generated variations
     */
    public function generateWithMMP($referenceQuestionId, $variations = 3)
    {
        $questions = [];
        
        for ($i = 0; $i < $variations; $i++) {
            $question = $this->mmp->transform($referenceQuestionId, $i + 1);
            
            if ($question) {
                // Validate the question
                $validation = $this->validateQuestion($question);
                $question['validation'] = $validation;
                
                // Assess quality
                $quality = $this->assessQuality($question);
                $question['quality'] = $quality;
                
                // Check similarity with original
                $originalQuestion = $this->getQuestionById($referenceQuestionId);
                if ($originalQuestion) {
                    $question['similarity'] = $this->calculateSimilarity(
                        $originalQuestion['question_stem'],
                        $question['question_stem']
                    );
                }
                
                $questions[] = $question;
            }
        }
        
        return [
            'method' => 'mmp',
            'reference_id' => $referenceQuestionId,
            'variations' => count($questions),
            'questions' => $questions
        ];
    }
    
    /**
     * Validate a single question
     * 
     * @param array $question Question array to validate
     * @return array Validation results
     */
    public function validateQuestion($question)
    {
        return $this->validator->validate($question);
    }
    
    /**
     * Assess quality of a question
     * 
     * @param array $question Question array to assess
     * @return array Quality assessment results
     */
    public function assessQuality($question)
    {
        return $this->qualityAssessor->assess($question);
    }
    
    /**
     * Generate hybrid questions combining multiple methods
     * 
     * @param array $config Configuration array with method combinations
     * @return array Generated questions
     */
    public function generateHybrid($config = [])
    {
        $results = [];
        
        // Template-based questions
        if (isset($config['template']) && !empty($config['template'])) {
            $templateResult = $this->generateFromTemplate(
                $config['template']['id'],
                $config['template']['count'] ?? 1,
                $config['template']['params'] ?? []
            );
            $results['template'] = $templateResult;
        }
        
        // Passage-based questions
        if (isset($config['passage']) && !empty($config['passage'])) {
            $passageResult = $this->generateFromPassage(
                $config['passage']['text'],
                $config['passage']['type'] ?? 'main_idea',
                $config['passage']['count'] ?? 1
            );
            $results['passage'] = $passageResult;
        }
        
        // Grammar-based questions
        if (isset($config['grammar']) && !empty($config['grammar'])) {
            $grammarResult = $this->generateFromGrammarRule(
                $config['grammar']['id'],
                $config['grammar']['count'] ?? 1
            );
            $results['grammar'] = $grammarResult;
        }
        
        // MMP variations
        if (isset($config['mmp']) && !empty($config['mmp'])) {
            $mmpResult = $this->generateWithMMP(
                $config['mmp']['reference_id'],
                $config['mmp']['variations'] ?? 3
            );
            $results['mmp'] = $mmpResult;
        }
        
        return [
            'method' => 'hybrid',
            'config' => $config,
            'results' => $results,
            'total_questions' => $this->countQuestionsInResults($results)
        ];
    }
    
    /**
     * Get question by ID from database
     * 
     * @param int $questionId Question ID
     * @return array|null Question data or null
     */
    private function getQuestionById($questionId)
    {
        $stmt = $this->conn->prepare("
            SELECT * FROM generated_questions WHERE id = ?
        ");
        $stmt->bind_param("i", $questionId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        // Try reference_questions table
        $stmt2 = $this->conn->prepare("
            SELECT * FROM reference_questions WHERE id = ?
        ");
        $stmt2->bind_param("i", $questionId);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        
        if ($result2->num_rows > 0) {
            return $result2->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Calculate text similarity between two strings
     * Uses Levenshtein distance for comparison
     * 
     * @param string $text1 First text
     * @param string $text2 Second text
     * @return float Similarity percentage (0-100)
     */
    public function calculateSimilarity($text1, $text2)
    {
        // Normalize texts
        $text1 = strtolower(trim($text1));
        $text2 = strtolower(trim($text2));
        
        // Calculate Levenshtein distance
        $levenshtein = levenshtein($text1, $text2);
        
        // Calculate max length
        $maxLength = max(strlen($text1), strlen($text2));
        
        if ($maxLength == 0) {
            return 100;
        }
        
        // Calculate similarity percentage
        $similarity = (1 - ($levenshtein / $maxLength)) * 100;
        
        return round($similarity, 2);
    }
    
    /**
     * Save generated question to database
     * 
     * @param array $question Question data
     * @param int $sessionId Generation session ID
     * @return int|false Inserted ID or false
     */
    public function saveQuestion($question, $sessionId = null)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO generated_questions 
            (session_id, reference_question_id, generation_method, section, question_type,
             passage_text, audio_transcript, question_stem, option_a, option_b, option_c, option_d,
             correct_answer, explanation, cognitive_level, difficulty_weight, validation_status, quality_score)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $sessionId = $sessionId ?? null;
        $refId = $question['reference_question_id'] ?? null;
        $method = $question['generation_method'] ?? 'template';
        $section = $question['section'] ?? 'reading';
        $qType = $question['question_type'] ?? 'general';
        $passage = $question['passage_text'] ?? null;
        $transcript = $question['audio_transcript'] ?? null;
        $stem = $question['question_stem'] ?? '';
        $optA = $question['option_a'] ?? '';
        $optB = $question['option_b'] ?? '';
        $optC = $question['option_c'] ?? '';
        $optD = $question['option_d'] ?? '';
        $correct = $question['correct_answer'] ?? 'A';
        $explanation = $question['explanation'] ?? null;
        $cognitive = $question['cognitive_level'] ?? 2;
        $difficulty = $question['difficulty_weight'] ?? 5;
        $validationStatus = $question['validation_status'] ?? 'pending';
        $qualityScore = $question['quality_score'] ?? null;
        
        $stmt->bind_param(
            "iisssssssssssssiiis",
            $sessionId, $refId, $method, $section, $qType,
            $passage, $transcript, $stem, $optA, $optB, $optC, $optD,
            $correct, $explanation, $cognitive, $difficulty, $validationStatus, $qualityScore
        );
        
        if ($stmt->execute()) {
            return $stmt->insert_id;
        }
        
        return false;
    }
    
    /**
     * Count total questions in hybrid results
     * 
     * @param array $results Results from hybrid generation
     * @return int Total count
     */
    private function countQuestionsInResults($results)
    {
        $count = 0;
        
        foreach ($results as $methodResult) {
            if (isset($methodResult['count'])) {
                $count += $methodResult['count'];
            } elseif (isset($methodResult['questions'])) {
                $count += count($methodResult['questions']);
            }
        }
        
        return $count;
    }
    
    /**
     * Get available templates from database
     * 
     * @param string $section Filter by section (listening/structure/reading)
     * @param string $type Filter by question type
     * @return array Available templates
     */
    public function getAvailableTemplates($section = null, $type = null)
    {
        return $this->templateGenerator->getTemplates($section, $type);
    }
    
    /**
     * Get available grammar rules from database
     * 
     * @param string $category Filter by grammar category
     * @return array Available grammar rules
     */
    public function getAvailableGrammarRules($category = null)
    {
        return $this->grammarGenerator->getRules($category);
    }
}
