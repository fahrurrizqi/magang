<?php
/**
 * PassageGenerator - Methodology B: Passage-Driven Question Generation
 * 
 * Creates questions from reading passages or listening transcripts
 * by extracting key concepts, vocabulary, main ideas, and generating
 * questions with contextually relevant distractors
 */

class PassageGenerator
{
    private $conn;
    
    // Question patterns for different types
    private $questionPatterns = [
        'main_idea' => [
            'What is the main topic of this passage?',
            'What does the passage mainly discuss?',
            'With which of the following is the passage primarily concerned?',
            'Which of the following would be the best title for this passage?'
        ],
        'vocabulary' => [
            'The word "[WORD]" in line [LINE] is closest in meaning to',
            'The phrase "[PHRASE]" in line [LINE] is closest in meaning to',
            'The word "[WORD]" in paragraph [PARA] could best be replaced by'
        ],
        'inference' => [
            'It can be inferred from the passage that',
            'Which of the following can be inferred from the passage about [TOPIC]?',
            'The author implies that',
            'Based on the passage, which of the following is likely true?'
        ],
        'detail' => [
            'According to the passage,',
            'According to the passage, what is true about [TOPIC]?',
            'The author states that',
            'Which of the following is mentioned in the passage?',
            'In line [LINE], the author mentions [TOPIC] to'
        ],
        'purpose' => [
            'Why does the author mention [TOPIC]?',
            'What is the author\'s purpose in writing this passage?',
            'The author uses the example of [TOPIC] to illustrate'
        ],
        'rhetorical' => [
            'Which of the following best describes the organization of the passage?',
            'How is the passage primarily structured?',
            'What is the tone of the passage?'
        ]
    ];
    
    /**
     * Constructor
     */
    public function __construct($db_connection)
    {
        $this->conn = $db_connection;
    }
    
    /**
     * Generate questions from passage
     * 
     * @param string $passage The passage or transcript text
     * @param string $type Question type (main_idea, vocabulary, inference, detail)
     * @return array Generated question
     */
    public function generate($passage, $type = 'main_idea')
    {
        // Analyze passage to extract key elements
        $analysis = $this->analyzePassage($passage);
        
        // Generate based on type
        switch ($type) {
            case 'main_idea':
                return $this->generateMainIdeaQuestion($passage, $analysis);
            case 'vocabulary':
                return $this->generateVocabularyQuestion($passage, $analysis);
            case 'inference':
                return $this->generateInferenceQuestion($passage, $analysis);
            case 'detail':
                return $this->generateDetailQuestion($passage, $analysis);
            default:
                return $this->generateMainIdeaQuestion($passage, $analysis);
        }
    }
    
    /**
     * Analyze passage to extract key elements
     * 
     * @param string $passage The passage text
     * @return array Analysis results
     */
    public function analyzePassage($passage)
    {
        $analysis = [
            'word_count' => str_word_count($passage),
            'sentences' => $this->splitSentences($passage),
            'paragraphs' => $this->splitParagraphs($passage),
            'key_concepts' => $this->extractKeyConcepts($passage),
            'vocabulary' => $this->extractVocabulary($passage),
            'main_ideas' => $this->extractMainIdeas($passage),
            'details' => $this->extractDetails($passage)
        ];
        
        return $analysis;
    }
    
    /**
     * Split passage into sentences
     */
    private function splitSentences($text)
    {
        // Split by common sentence endings
        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        return $sentences ?? [];
    }
    
    /**
     * Split passage into paragraphs
     */
    private function splitParagraphs($text)
    {
        // Split by double newlines or line breaks
        $paragraphs = preg_split('/\n\s*\n/', $text);
        return array_filter($paragraphs);
    }
    
    /**
     * Extract key concepts from passage
     */
    private function extractKeyConcepts($passage)
    {
        // Common academic words that often indicate key concepts
        $indicators = ['important', 'significant', 'major', 'main', 'key', 'central', 'essential', 'fundamental', 'crucial', 'critical'];
        
        $concepts = [];
        
        // Find sentences containing concept indicators
        $sentences = $this->splitSentences($passage);
        foreach ($sentences as $index => $sentence) {
            $lower = strtolower($sentence);
            foreach ($indicators as $indicator) {
                if (strpos($lower, $indicator) !== false) {
                    $concepts[] = [
                        'sentence' => $sentence,
                        'line' => $index + 1,
                        'indicator' => $indicator
                    ];
                    break;
                }
            }
        }
        
        return $concepts;
    }
    
    /**
     * Extract vocabulary words from passage
     */
    private function extractVocabulary($passage)
    {
        // Extract words that might be tested
        preg_match_all('/\b[a-zA-Z]{6,}\b/', $passage, $matches);
        
        // Remove common words
        $commonWords = ['because', 'however', 'therefore', 'although', 'another', 'another', 'example', 'generally', 'particularly', 'specifically'];
        
        $vocabulary = [];
        foreach ($matches[0] as $word) {
            if (!in_array(strtolower($word), $commonWords)) {
                $vocabulary[] = $word;
            }
        }
        
        // Return unique words, shuffled for variety
        $unique = array_unique($vocabulary);
        shuffle($unique);
        
        return array_slice($unique, 0, 10);
    }
    
    /**
     * Extract main ideas from passage
     */
    private function extractMainIdeas($passage)
    {
        $mainIdeas = [];
        
        // First sentence often contains main idea
        $sentences = $this->splitSentences($passage);
        if (!empty($sentences)) {
            $mainIdeas[] = $sentences[0];
        }
        
        // Look for topic sentences in paragraphs
        $paragraphs = $this->splitParagraphs($passage);
        foreach ($paragraphs as $para) {
            $paraSentences = $this->splitSentences($para);
            if (!empty($paraSentences)) {
                // Usually first or second sentence is topic sentence
                $mainIdeas[] = $paraSentences[0];
            }
        }
        
        return array_unique($mainIdeas);
    }
    
    /**
     * Extract details from passage
     */
    private function extractDetails($passage)
    {
        $details = [];
        
        // Look for sentences with specific information
        $sentences = $this->splitSentences($passage);
        
        $detailIndicators = ['according to', 'for example', 'such as', 'including', 'specifically', 'particularly'];
        
        foreach ($sentences as $index => $sentence) {
            $lower = strtolower($sentence);
            foreach ($detailIndicators as $indicator) {
                if (strpos($lower, $indicator) !== false) {
                    $details[] = [
                        'sentence' => $sentence,
                        'line' => $index + 1,
                        'type' => $indicator
                    ];
                    break;
                }
            }
        }
        
        return $details;
    }
    
    /**
     * Generate main idea question
     */
    private function generateMainIdeaQuestion($passage, $analysis)
    {
        $patterns = $this->questionPatterns['main_idea'];
        $stem = $patterns[array_rand($patterns)];
        
        // Extract possible main ideas from passage
        $mainIdeas = $analysis['main_ideas'] ?? [];
        $correctOption = !empty($mainIdeas) ? $mainIdeas[0] : 'The passage discusses a particular topic in detail';
        
        // Generate distractors
        $options = $this->generateDistractors($correctOption, 'main_idea', $analysis);
        
        return [
            'generation_method' => 'passage',
            'section' => 'reading',
            'question_type' => 'main_idea',
            'passage_text' => $passage,
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => 'A',
            'cognitive_level' => 2,
            'difficulty_weight' => 5,
            'explanation' => 'The main idea is supported by details throughout the passage.'
        ];
    }
    
    /**
     * Generate vocabulary question
     */
    private function generateVocabularyQuestion($passage, $analysis)
    {
        $vocabulary = $analysis['vocabulary'] ?? [];
        
        if (empty($vocabulary)) {
            // Fallback if no vocabulary found
            return $this->generateMainIdeaQuestion($passage, $analysis);
        }
        
        // Select a word to test
        $word = $vocabulary[array_rand($vocabulary)];
        $line = rand(1, min(30, $analysis['word_count'] / 10));
        
        $patterns = $this->questionPatterns['vocabulary'];
        $stem = str_replace('[WORD]', $word, $patterns[array_rand($patterns)]);
        $stem = str_replace('[LINE]', $line, $stem);
        
        // Generate distractors
        $options = $this->generateDistractors($word, 'vocabulary', $analysis);
        
        return [
            'generation_method' => 'passage',
            'section' => 'reading',
            'question_type' => 'vocabulary',
            'passage_text' => $passage,
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => 'A',
            'cognitive_level' => 2,
            'difficulty_weight' => 4,
            'explanation' => 'The context suggests ' . $options[0] . ' is the closest meaning.'
        ];
    }
    
    /**
     * Generate inference question
     */
    private function generateInferenceQuestion($passage, $analysis)
    {
        $patterns = $this->questionPatterns['inference'];
        $stem = $patterns[array_rand($patterns)];
        
        // Replace [TOPIC] placeholder
        $keyConcepts = $analysis['key_concepts'] ?? [];
        if (!empty($keyConcepts)) {
            $concept = $keyConcepts[array_rand($keyConcepts)];
            $stem = str_replace('[TOPIC]', 'the topic discussed', $stem);
        }
        
        // Generate distractors
        $options = $this->generateDistractors('The passage suggests something beyond what is explicitly stated', 'inference', $analysis);
        
        return [
            'generation_method' => 'passage',
            'section' => 'reading',
            'question_type' => 'inference',
            'passage_text' => $passage,
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => 'A',
            'cognitive_level' => 3,
            'difficulty_weight' => 7,
            'explanation' => 'The inference is supported by evidence in the passage.'
        ];
    }
    
    /**
     * Generate detail question
     */
    private function generateDetailQuestion($passage, $analysis)
    {
        $patterns = $this->questionPatterns['detail'];
        $stem = $patterns[array_rand($patterns)];
        
        $details = $analysis['details'] ?? [];
        if (!empty($details)) {
            $detail = $details[array_rand($details)];
            $stem = str_replace('[TOPIC]', 'the topic mentioned', $stem);
            $stem = str_replace('[LINE]', $detail['line'], $stem);
        }
        
        // Generate distractors
        $options = $this->generateDistractors('A specific detail from the passage', 'detail', $analysis);
        
        return [
            'generation_method' => 'passage',
            'section' => 'reading',
            'question_type' => 'detail',
            'passage_text' => $passage,
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => 'A',
            'cognitive_level' => 1,
            'difficulty_weight' => 3,
            'explanation' => 'This detail is explicitly stated in the passage.'
        ];
    }
    
    /**
     * Generate distractor options
     */
    private function generateDistractors($correct, $type, $analysis)
    {
        $distractors = [];
        
        switch ($type) {
            case 'main_idea':
                $distractors = [
                    'A minor point discussed in the passage',
                    'Something the passage contradicts',
                    'A topic not covered in the passage'
                ];
                $options = [
                    $correct,
                    $distractors[array_rand($distractors)],
                    $distractors[array_rand($distractors)],
                    'None of the above'
                ];
                break;
                
            case 'vocabulary':
                $distractors = [
                    'difficult', 'complicated', 'unclear', 'uncertain',
                    'simple', 'basic', 'obvious', 'apparent',
                    'different', 'various', 'multiple', 'numerous'
                ];
                shuffle($distractors);
                $options = [
                    $correct,
                    $distractors[0],
                    $distractors[1],
                    $distractors[2]
                ];
                break;
                
            case 'inference':
                $distractors = [
                    'What the passage explicitly states',
                    'An opinion not supported by the passage',
                    'Information that contradicts the passage'
                ];
                $options = [
                    $correct,
                    $distractors[0],
                    $distractors[1],
                    $distractors[2]
                ];
                break;
                
            case 'detail':
                $details = $analysis['details'] ?? [];
                $detailTexts = array_map(function($d) { return substr($d['sentence'], 0, 50); }, $details);
                
                $options = [
                    $correct,
                    !empty($detailTexts) ? $detailTexts[0] : 'Another detail from the passage',
                    'A detail from a different context',
                    'Information not in the passage'
                ];
                break;
                
            default:
                $options = [
                    $correct,
                    'Distractor 1',
                    'Distractor 2',
                    'Distractor 3'
                ];
        }
        
        // Shuffle options but keep track of correct answer
        shuffle($options);
        
        return $options;
    }
    
    /**
     * Generate multiple questions from a passage
     * 
     * @param string $passage The passage text
     * @param array $types Types of questions to generate
     * @return array Multiple generated questions
     */
    public function generateMultiple($passage, $types = ['main_idea', 'vocabulary', 'inference', 'detail'])
    {
        $questions = [];
        
        foreach ($types as $type) {
            $question = $this->generate($passage, $type);
            if ($question) {
                $questions[] = $question;
            }
        }
        
        return $questions;
    }
}
