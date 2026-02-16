<?php
/**
 * TemplateGenerator - Methodology A: Template-Based Question Generation
 * 
 * Generates questions from predefined TOEFL ITP-compliant templates
 * with variable slots for placeholders
 */

class TemplateGenerator
{
    private $conn;
    
    // Default templates organized by section and type
    private $defaultTemplates = [
        'listening' => [
            'A' => [
                ['stem' => 'What does the [SPEAKER] mean?', 'type' => 'implied_meaning', 'cognitive_level' => 3],
                ['stem' => 'What does the [SPEAKER] suggest?', 'type' => 'inference', 'cognitive_level' => 3],
                ['stem' => 'What will the [SPEAKER] probably do next?', 'type' => 'prediction', 'cognitive_level' => 3],
                ['stem' => 'What is the [SPEAKER]\'s attitude toward [TOPIC]?', 'type' => 'attitude', 'cognitive_level' => 3],
                ['stem' => 'What can be inferred about the [SPEAKER]?', 'type' => 'inference', 'cognitive_level' => 4],
                ['stem' => 'What does the [SPEAKER] imply about [TOPIC]?', 'type' => 'implication', 'cognitive_level' => 3],
                ['stem' => 'Why does the [SPEAKER] mention [TOPIC]?', 'type' => 'purpose', 'cognitive_level' => 3],
                ['stem' => 'What problem does the [SPEAKER] have?', 'type' => 'detail', 'cognitive_level' => 2],
                ['stem' => 'What will the listener probably do?', 'type' => 'action', 'cognitive_level' => 3]
            ],
            'B' => [
                ['stem' => 'What is the main topic of this conversation?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'Where does this conversation most likely take place?', 'type' => 'location', 'cognitive_level' => 2],
                ['stem' => 'What is the relationship between the speakers?', 'type' => 'relationship', 'cognitive_level' => 2],
                ['stem' => 'What are the speakers mainly discussing?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'What does the man/woman imply about [TOPIC]?', 'type' => 'inference', 'cognitive_level' => 3],
                ['stem' => 'What will the speakers probably do next?', 'type' => 'prediction', 'cognitive_level' => 3],
                ['stem' => 'According to the conversation, what is true about [TOPIC]?', 'type' => 'detail', 'cognitive_level' => 2],
                ['stem' => 'What is the purpose of the conversation?', 'type' => 'purpose', 'cognitive_level' => 2]
            ],
            'C' => [
                ['stem' => 'What is the main topic of this talk?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'What is the speaker\'s purpose in this talk?', 'type' => 'purpose', 'cognitive_level' => 2],
                ['stem' => 'According to the speaker, what is [CONCEPT]?', 'type' => 'definition', 'cognitive_level' => 2],
                ['stem' => 'What examples does the speaker give to illustrate [CONCEPT]?', 'type' => 'example', 'cognitive_level' => 2],
                ['stem' => 'What can be inferred from the talk about [TOPIC]?', 'type' => 'inference', 'cognitive_level' => 4],
                ['stem' => 'Why does the speaker mention [TOPIC]?', 'type' => 'purpose', 'cognitive_level' => 3],
                ['stem' => 'What is the speaker\'s attitude toward [TOPIC]?', 'type' => 'attitude', 'cognitive_level' => 3],
                ['stem' => 'How does the speaker organize the information?', 'type' => 'structure', 'cognitive_level' => 3]
            ]
        ],
        'reading' => [
            'main_idea' => [
                ['stem' => 'What is the main topic of this passage?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'With which of the following is the passage primarily concerned?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'What does the passage mainly discuss?', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'The passage primarily focuses on', 'type' => 'main_idea', 'cognitive_level' => 2],
                ['stem' => 'Which of the following would be the best title for this passage?', 'type' => 'title', 'cognitive_level' => 2]
            ],
            'vocabulary' => [
                ['stem' => 'The word "[WORD]" in line [LINE] is closest in meaning to', 'type' => 'vocabulary', 'cognitive_level' => 2],
                ['stem' => 'The phrase "[PHRASE]" in line [LINE] is closest in meaning to', 'type' => 'vocabulary', 'cognitive_level' => 2],
                ['stem' => 'The word "[WORD]" in paragraph [PARA] could best be replaced by', 'type' => 'vocabulary', 'cognitive_level' => 2]
            ],
            'inference' => [
                ['stem' => 'It can be inferred from the passage that', 'type' => 'inference', 'cognitive_level' => 3],
                ['stem' => 'Which of the following can be inferred from the passage about [TOPIC]?', 'type' => 'inference', 'cognitive_level' => 3],
                ['stem' => 'The author implies that', 'type' => 'implication', 'cognitive_level' => 4],
                ['stem' => 'Which of the following statements about [TOPIC] is supported by the passage?', 'type' => 'support', 'cognitive_level' => 3]
            ],
            'detail' => [
                ['stem' => 'According to the passage,', 'type' => 'detail', 'cognitive_level' => 1],
                ['stem' => 'According to the passage, what is true about [TOPIC]?', 'type' => 'detail', 'cognitive_level' => 1],
                ['stem' => 'The author states that', 'type' => 'detail', 'cognitive_level' => 1],
                ['stem' => 'Which of the following is mentioned in the passage?', 'type' => 'detail', 'cognitive_level' => 1],
                ['stem' => 'In line [LINE], the author mentions [TOPIC] to', 'type' => 'purpose', 'cognitive_level' => 3]
            ],
            'rhetorical_purpose' => [
                ['stem' => 'Why does the author mention [TOPIC]?', 'type' => 'purpose', 'cognitive_level' => 3],
                ['stem' => 'The author uses the example of [TOPIC] to illustrate', 'type' => 'example', 'cognitive_level' => 3],
                ['stem' => 'Which of the following best describes the organization of the passage?', 'type' => 'structure', 'cognitive_level' => 3]
            ],
            'reference' => [
                ['stem' => 'The word "[WORD]" in line [LINE] refers to', 'type' => 'reference', 'cognitive_level' => 2],
                ['stem' => 'The phrase "[PHRASE]" in line [LINE] refers to', 'type' => 'reference', 'cognitive_level' => 2]
            ],
            'tone_attitude' => [
                ['stem' => 'What is the tone of the passage?', 'type' => 'tone', 'cognitive_level' => 2],
                ['stem' => 'What is the author\'s attitude toward the topic?', 'type' => 'attitude', 'cognitive_level' => 3]
            ]
        ],
        'structure' => [
            'completion' => [
                ['stem' => '[BLANK] of the students [VERB] to the meeting yesterday.', 'type' => 'subject_verb', 'cognitive_level' => 2],
                ['stem' => 'The professor [VERB] that the exam [BE] postponed.', 'type' => 'noun_clause', 'cognitive_level' => 3],
                ['stem' => '[QUANTIFIER] evidence [SUPPORT] the theory.', 'type' => 'subject_verb', 'cognitive_level' => 2],
                ['stem' => 'The book, [RELATIVE CLAUSE], [VERB] widely used in universities.', 'type' => 'relative_clause', 'cognitive_level' => 3],
                ['stem' => 'Not only [SUBJECT] [VERB] the project, but also [VERB] it on time.', 'type' => 'parallelism', 'cognitive_level' => 3]
            ],
            'error_id' => [
                ['stem' => 'The students [UNDERLINED] were absent from class yesterday.', 'type' => 'subject_verb', 'cognitive_level' => 2, 'error_position' => 'were'],
                ['stem' => 'She [UNDERLINED] to the store yesterday afternoon.', 'type' => 'verb_tense', 'cognitive_level' => 2, 'error_position' => 'to the store'],
                ['stem' => 'The information [UNDERLINED] very useful for the research.', 'type' => 'subject_verb', 'cognitive_level' => 2, 'error_position' => 'information'],
                ['stem' => 'Neither the teacher nor the students [UNDERLINED] aware of the schedule change.', 'type' => 'subject_verb', 'cognitive_level' => 3, 'error_position' => 'students'],
                ['stem' => 'The [UNDERLINED] results exceeded all expectations.', 'type' => 'article', 'cognitive_level' => 2, 'error_position' => 'The']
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
     * Generate a question from template
     */
    public function generate($templateId = null, $params = [])
    {
        if ($templateId !== null) {
            $template = $this->loadTemplateFromDB($templateId);
            if ($template) {
                return $this->fillTemplate($template, $params);
            }
        }
        
        return $this->generateFromDefaults($params);
    }
    
    /**
     * Load template from database
     */
    private function loadTemplateFromDB($templateId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM generation_templates WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $templateId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    /**
     * Generate from default templates
     */
    private function generateFromDefaults($params)
    {
        $section = $params['section'] ?? 'reading';
        $type = $params['type'] ?? 'main_idea';
        $part = $params['part'] ?? null;
        
        $templates = $this->defaultTemplates[$section] ?? [];
        
        if ($part && isset($templates[$part])) {
            $templates = $templates[$part];
        } elseif ($type && isset($templates[$type])) {
            $templates = $templates[$type];
        } else {
            $allTemplates = [];
            foreach ($templates as $typeTemplates) {
                if (is_array($typeTemplates)) {
                    $allTemplates = array_merge($allTemplates, $typeTemplates);
                }
            }
            $templates = $allTemplates;
        }
        
        if (empty($templates)) {
            return null;
        }
        
        $template = $templates[array_rand($templates)];
        
        return $this->fillTemplate($template, $params);
    }
    
    /**
     * Fill template with values
     */
    private function fillTemplate($template, $params)
    {
        if (isset($template['template_pattern'])) {
            $stem = $template['template_pattern'];
        } else {
            $stem = $template['stem'] ?? $template['question_stem'] ?? '';
        }
        
        $placeholders = [
            '[SPEAKER]' => $params['speaker'] ?? $this->getRandomSpeaker(),
            '[TOPIC]' => $params['topic'] ?? $this->getRandomTopic(),
            '[WORD]' => $params['word'] ?? $this->getRandomWord(),
            '[CONTEXT]' => $params['context'] ?? $this->getRandomContext(),
            '[VERB]' => $params['verb'] ?? $this->getRandomVerb(),
            '[TIME]' => $params['time'] ?? $this->getRandomTime(),
            '[BLANK]' => $params['blank'] ?? '_____',
            '[LINE]' => $params['line'] ?? rand(1, 30),
            '[PARA]' => $params['para'] ?? rand(1, 5),
            '[QUANTIFIER]' => $params['quantifier'] ?? $this->getRandomQuantifier(),
            '[RELATIVE_CLAUSE]' => $params['relative_clause'] ?? 'who graduated last year',
            '[UTTERANCE]' => $params['utterance'] ?? 'this is a great opportunity',
            '[CONCEPT]' => $params['concept'] ?? $this->getRandomConcept(),
            '[UNDERLINED]' => $params['underlined'] ?? 'underlined portion'
        ];
        
        foreach ($placeholders as $placeholder => $value) {
            $stem = str_replace($placeholder, $value, $stem);
        }
        
        $options = $this->generateOptions($template, $params);
        
        return [
            'generation_method' => 'template',
            'section' => $template['section'] ?? $params['section'] ?? 'reading',
            'question_type' => $template['question_type'] ?? $template['type'] ?? 'general',
            'question_stem' => $stem,
            'option_a' => $options[0] ?? '',
            'option_b' => $options[1] ?? '',
            'option_c' => $options[2] ?? '',
            'option_d' => $options[3] ?? '',
            'correct_answer' => $params['correct_answer'] ?? 'A',
            'cognitive_level' => $template['cognitive_level'] ?? 2,
            'difficulty_weight' => $template['difficulty_weight'] ?? 5,
            'explanation' => $params['explanation'] ?? ''
        ];
    }
    
    /**
     * Generate answer options
     */
    private function generateOptions($template, $params)
    {
        $type = $template['question_type'] ?? $template['type'] ?? 'general';
        
        if (!empty($params['options'])) {
            return $params['options'];
        }
        
        return $this->getDefaultOptions($type);
    }
    
    /**
     * Get default options for common question types
     */
    private function getDefaultOptions($type)
    {
        $defaultOptions = [
            'main_idea' => ['The history and development of a particular field', 'The importance of research in modern science', 'The relationship between theory and practice', 'The impact of technology on society'],
            'vocabulary' => ['acceptable', 'remarkable', 'sufficient', 'temporary'],
            'inference' => ['The research was conducted over several years', 'The findings challenged existing theories', 'The study was funded by a major institution', 'The results were published in a leading journal'],
            'detail' => ['It was first discovered in the 19th century', 'It has significant practical applications', 'It remains a subject of ongoing debate', 'It has influenced multiple academic disciplines'],
            'implied_meaning' => ['She is not interested in the proposal', 'She needs more time to make a decision', 'She disagrees with the speaker', 'She has already made plans'],
            'general' => ['Option A - Correct answer', 'Option B - Distractor 1', 'Option C - Distractor 2', 'Option D - Distractor 3']
        ];
        
        return $defaultOptions[$type] ?? $defaultOptions['general'];
    }
    
    /**
     * Get templates from database
     */
    public function getTemplates($section = null, $type = null)
    {
        $query = "SELECT * FROM generation_templates WHERE is_active = 1";
        $params = [];
        
        if ($section) {
            $query .= " AND section = ?";
            $params[] = $section;
        }
        
        if ($type) {
            $query .= " AND question_type = ?";
            $params[] = $type;
        }
        
        $query .= " ORDER BY usage_count DESC, difficulty_weight ASC";
        
        $stmt = $this->conn->prepare($query);
        
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $templates = [];
        while ($row = $result->fetch_assoc()) {
            $templates[] = $row;
        }
        
        return empty($templates) ? $this->getDefaultTemplates($section, $type) : $templates;
    }
    
    /**
     * Get default templates
     */
    private function getDefaultTemplates($section = null, $type = null)
    {
        if ($section) {
            return $this->defaultTemplates[$section] ?? [];
        }
        
        return $this->defaultTemplates;
    }
    
    // Helper functions for random values
    private function getRandomSpeaker()
    {
        $speakers = ['man', 'woman', 'professor', 'student', 'speaker'];
        return $speakers[array_rand($speakers)];
    }
    
    private function getRandomTopic()
    {
        $topics = ['the new policy', 'the research project', 'the upcoming exam', 'the conference', 'the assignment', 'the changes'];
        return $topics[array_rand($topics)];
    }
    
    private function getRandomWord()
    {
        $words = ['significant', 'substantial', 'relevant', 'fundamental', 'preliminary'];
        return $words[array_rand($words)];
    }
    
    private function getRandomContext()
    {
        $contexts = ['academic research', 'scientific discovery', 'historical event', 'economic development', 'technological advancement'];
        return $contexts[array_rand($contexts)];
    }
    
    private function getRandomVerb()
    {
        $verbs = ['is', 'was', 'has been', 'will be', 'appears to be'];
        return $verbs[array_rand($verbs)];
    }
    
    private function getRandomTime()
    {
        $times = ['yesterday', 'last week', 'in the past decade', 'recently', 'tomorrow'];
        return $times[array_rand($times)];
    }
    
    private function getRandomQuantifier()
    {
        $quantifiers = ['Several', 'Most', 'Some', 'Few', 'All'];
        return $quantifiers[array_rand($quantifiers)];
    }
    
    private function getRandomConcept()
    {
        $concepts = ['natural selection', 'quantum mechanics', 'cellular respiration', 'economic theory', 'mathematical proof', 'linguistic pattern'];
        return $concepts[array_rand($concepts)];
    }
}
