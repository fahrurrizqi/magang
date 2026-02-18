<?php
/**
 * GrammarGenerator - Methodology C: Rule-Based Grammar Question Generation
 * 
 * Generates structure questions from grammar rules including:
 * - Subject-verb agreement
 * - Verb tenses
 * - Articles
 * - Parallelism
 * - Pronouns
 * - Prepositions
 */

class GrammarGenerator
{
    private $conn;
    
    // Grammar rule templates organized by category
    private $defaultRules = [
        'subject_verb_agreement' => [
            'name' => 'Subject-Verb Agreement',
            'patterns' => [
                [
                    'stem' => '[SUBJECT] [VERB] to [LOCATION] every day.',
                    'correct' => 'goes',
                    'distractors' => ['go', 'going', 'gone'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'The [NOUN], along with the [NOUN], [VERB] important for the project.',
                    'correct' => 'is',
                    'distractors' => ['are', 'were', 'be'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'Neither the teacher nor the students [VERB] aware of the change.',
                    'correct' => 'are',
                    'distractors' => ['is', 'were', 'been'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'The committee [VERB] decided to postpone the meeting.',
                    'correct' => 'has',
                    'distractors' => ['have', 'having', 'had'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'The data [VERB] to support this conclusion.',
                    'correct' => 'supports',
                    'distractors' => ['support', 'supported', 'supporting'],
                    'type' => 'completion',
                    'level' => 2
                ]
            ]
        ],
        'verb_tenses' => [
            'name' => 'Verb Tenses',
            'patterns' => [
                [
                    'stem' => 'By next year, she [VERB] at the university for five years.',
                    'correct' => 'will have worked',
                    'distractors' => ['will work', 'works', 'worked'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'If he [VERB] harder, he would pass the exam.',
                    'correct' => 'studied',
                    'distractors' => ['studies', 'study', 'studying'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'The professor [VERB] the lecture when we arrived.',
                    'correct' => 'was starting',
                    'distractors' => ['starts', 'started', 'is starting'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'She wishes she [VERB] to the conference yesterday.',
                    'correct' => 'had gone',
                    'distractors' => ['went', 'goes', 'go'],
                    'type' => 'completion',
                    'level' => 4
                ],
                [
                    'stem' => 'The building [VERB] since 1995.',
                    'correct' => 'has been',
                    'distractors' => ['is', 'was', 'were'],
                    'type' => 'completion',
                    'level' => 3
                ]
            ]
        ],
        'articles' => [
            'name' => 'Articles',
            'patterns' => [
                [
                    'stem' => '[ARTICLE] history of the United States is fascinating.',
                    'correct' => 'The',
                    'distractors' => ['A', 'An', ''],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'She is [ARTICLE] honest person.',
                    'correct' => 'an',
                    'distractors' => ['a', 'the', ''],
                    'type' => 'completion',
                    'level' => 1
                ],
                [
                    'stem' => '[ARTICLE] information you provided was helpful.',
                    'correct' => 'The',
                    'distractors' => ['A', 'An', ''],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'He works as [ARTICLE] engineer.',
                    'correct' => 'an',
                    'distractors' => ['a', 'the', ''],
                    'type' => 'completion',
                    'level' => 1
                ]
            ]
        ],
        'parallelism' => [
            'name' => 'Parallel Structure',
            'patterns' => [
                [
                    'stem' => 'She likes [VERB1] and [VERB2] in the morning.',
                    'correct' => 'running, swimming',
                    'distractors' => ['to run, swimming', 'run and to swim', 'running and to swim'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'The job requires experience, education, and [NOUN].',
                    'correct' => 'skills',
                    'distractors' => ['to have skills', 'skillful', 'having skill'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'Not only [SUBJECT] [VERB1] the project, but also [VERB2] it on time.',
                    'correct' => 'completed, finished',
                    'distractors' => ['to complete, finishing', 'completes, finished', 'completing and finished'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'Either [CLAUSE1] or [CLAUSE2] will attend the meeting.',
                    'correct' => 'the manager will come',
                    'distractors' => ['the manager coming', 'the manager comes', 'to come the manager'],
                    'type' => 'completion',
                    'level' => 3
                ]
            ]
        ],
        'pronouns' => [
            'name' => 'Pronoun Agreement',
            'patterns' => [
                [
                    'stem' => 'Each student must bring [PRONOUN] own book to class.',
                    'correct' => 'his or her',
                    'distractors' => ['their', 'its', 'our'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'Neither of the candidates [VERB] qualified for the position.',
                    'correct' => 'is',
                    'distractors' => ['are', 'were', 'be'],
                    'type' => 'completion',
                    'level' => 3
                ],
                [
                    'stem' => 'The team [VERB] decided to postpone the game.',
                    'correct' => 'has',
                    'distractors' => ['have', 'having', 'had'],
                    'type' => 'completion',
                    'level' => 2
                ]
            ]
        ],
        'prepositions' => [
            'name' => 'Prepositions',
            'patterns' => [
                [
                    'stem' => 'She is interested [PREP] learning more about the subject.',
                    'correct' => 'in',
                    'distractors' => ['on', 'at', 'to'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'The solution [PREP] the problem was found quickly.',
                    'correct' => 'to',
                    'distractors' => ['of', 'for', 'in'],
                    'type' => 'completion',
                    'level' => 2
                ],
                [
                    'stem' => 'I rely [PREP] my friends for support.',
                    'correct' => 'on',
                    'distractors' => ['to', 'in', 'with'],
                    'type' => 'completion',
                    'level' => 1
                ],
                [
                    'stem' => 'The book consists [PREP] three chapters.',
                    'correct' => 'of',
                    'distractors' => ['in', 'with', 'by'],
                    'type' => 'completion',
                    'level' => 2
                ]
            ]
        ],
        'error_identification' => [
            'name' => 'Error Identification',
            'patterns' => [
                [
                    'stem' => 'The students [UNDERLINED] were absent from class yesterday.',
                    'error_position' => 'were',
                    'error_type' => 'subject_verb',
                    'correct_option' => 'A',
                    'explanation' => 'The subject "students" requires "were" which is correct, but in context there may be an error'
                ],
                [
                    'stem' => 'She [UNDERLINED] to the store yesterday afternoon.',
                    'error_position' => 'to the store',
                    'error_type' => 'modifier',
                    'correct_option' => 'C',
                    'explanation' => 'The placement of the adverbial phrase may create ambiguity'
                ],
                [
                    'stem' => 'The information [UNDERLINED] very useful for the research.',
                    'error_position' => 'information',
                    'error_type' => 'subject_verb',
                    'correct_option' => 'A',
                    'explanation' => 'The word "information" is singular and requires "is" not "are"'
                ],
                [
                    'stem' => 'Everyone [UNDERLINED] their homework yesterday.',
                    'error_position' => 'their',
                    'error_type' => 'pronoun',
                    'correct_option' => 'B',
                    'explanation' => 'Everyone takes singular pronouns - should be "his or her"'
                ],
                [
                    'stem' => 'The results [UNDERLINED] exceeded all expectations.',
                    'error_position' => 'The',
                    'error_type' => 'article',
                    'correct_option' => 'A',
                    'explanation' => 'The article usage depends on whether the results were previously mentioned'
                ]
            ]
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
     * Generate a grammar question
     * 
     * @param int|null $ruleId Grammar rule ID from database (optional)
     * @return array Generated question
     */
    public function generate($ruleId = null)
    {
        if ($ruleId !== null) {
            $rule = $this->loadRuleFromDB($ruleId);
            if ($rule) {
                return $this->createQuestionFromRule($rule);
            }
        }
        
        return $this->generateFromDefaults();
    }
    
    /**
     * Load grammar rule from database
     */
    private function loadRuleFromDB($ruleId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM grammar_rules WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $ruleId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Generate from default rules
     */
    private function generateFromDefaults()
    {
        // Select random category
        $categories = array_keys($this->defaultRules);
        $category = $categories[array_rand($categories)];
        $ruleGroup = $this->defaultRules[$category];
        
        // Select random pattern
        $patterns = $ruleGroup['patterns'];
        $pattern = $patterns[array_rand($patterns)];
        
        return $this->createQuestionFromPattern($pattern, $category);
    }
    
    /**
     * Create question from database rule
     */
    private function createQuestionFromRule($rule)
    {
        // Parse the rule and create question
        $questionType = $rule['question_type'] ?? 'completion';
        
        return [
            'generation_method' => 'grammar',
            'section' => 'structure',
            'question_type' => $questionType,
            'question_stem' => $rule['template_pattern'] ?? '',
            'option_a' => '',
            'option_b' => '',
            'option_c' => '',
            'option_d' => '',
            'correct_answer' => 'A',
            'cognitive_level' => $rule['difficulty_level'] ?? 2,
            'difficulty_weight' => 5,
            'explanation' => $rule['rule_description'] ?? ''
        ];
    }
    
    /**
     * Create question from pattern
     */
    private function createQuestionFromPattern($pattern, $category)
    {
        $type = $pattern['type'] ?? 'completion';
        
        if ($type === 'error_id') {
            return $this->createErrorIdQuestion($pattern, $category);
        }
        
        return $this->createCompletionQuestion($pattern, $category);
    }
    
    /**
     * Create sentence completion question
     */
    private function createCompletionQuestion($pattern, $category)
    {
        $stem = $pattern['stem'];
        $correct = $pattern['correct'];
        $distractors = $pattern['distractors'];
        
        // Shuffle distractors and combine with correct answer
        $options = array_merge([$correct], $distractors);
        shuffle($options);
        
        // Find correct answer position
        $correctIndex = array_search($correct, $options);
        $correctAnswer = chr(65 + $correctIndex); // A, B, C, or D
        
        return [
            'generation_method' => 'grammar',
            'section' => 'structure',
            'question_type' => 'sentence_completion',
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => $correctAnswer,
            'cognitive_level' => $pattern['level'] ?? 2,
            'difficulty_weight' => ($pattern['level'] ?? 2) * 2 + 1,
            'explanation' => 'The correct answer is ' . $correct . '. This follows the rule of ' . ($this->defaultRules[$category]['name'] ?? 'grammar') . '.'
        ];
    }
    
    /**
     * Create error identification question
     */
    private function createErrorIdQuestion($pattern, $category)
    {
        $stem = $pattern['stem'];
        
        // Create options for error identification
        $options = [
            'A - ' . substr($stem, strpos($stem, '[') + 1, 20),
            'B - The underlined portion',
            'C - No error',
            'D - Another section'
        ];
        
        $correctOption = $pattern['correct_option'] ?? 'C';
        
        return [
            'generation_method' => 'grammar',
            'section' => 'structure',
            'question_type' => 'error_identification',
            'question_stem' => $stem,
            'option_a' => $options[0],
            'option_b' => $options[1],
            'option_c' => $options[2],
            'option_d' => $options[3],
            'correct_answer' => $correctOption,
            'cognitive_level' => $pattern['level'] ?? 2,
            'difficulty_weight' => ($pattern['level'] ?? 2) * 2 + 1,
            'explanation' => $pattern['explanation'] ?? 'This sentence contains a grammatical error.'
        ];
    }
    
    /**
     * Get available grammar rules
     */
    public function getRules($category = null)
    {
        // Try to load from database first
        $query = "SELECT * FROM grammar_rules WHERE is_active = 1";
        $params = [];
        
        if ($category) {
            $query .= " AND grammar_category = ?";
            $params[] = $category;
        }
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $stmt->bind_param("s", $params[0]);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $rules = [];
        while ($row = $result->fetch_assoc()) {
            $rules[] = $row;
        }
        
        // If no database rules, return defaults
        if (empty($rules)) {
            if ($category && isset($this->defaultRules[$category])) {
                return [$this->defaultRules[$category]];
            }
            return $this->defaultRules;
        }
        
        return $rules;
    }
    
    /**
     * Get all available categories
     */
    public function getCategories()
    {
        return array_keys($this->defaultRules);
    }
    
    /**
     * Generate multiple grammar questions
     */
    public function generateMultiple($count = 5, $category = null)
    {
        $questions = [];
        
        for ($i = 0; $i < $count; $i++) {
            $question = $this->generate();
            if ($question) {
                $questions[] = $question;
            }
        }
        
        return $questions;
    }
}
