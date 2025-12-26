<?php
/**
 * TOEFL ITP Question Templates
 * Provides authentic TOEFL ITP question patterns and formats
 * Based on official TOEFL ITP Practice Test materials
 */

class TOEFLQuestionTemplates
{

    /**
     * LISTENING COMPREHENSION TEMPLATES
     */

    // Part A: Short Conversations (1 question per audio, 30 total)
    public static $listening_part_a_questions = [
        "What does the [speaker] mean?",
        "What does the [speaker] suggest?",
        "What will the [speaker] probably do?",
        "What will the [speaker] probably do next?",
        "What can be inferred from the conversation?",
        "Where does this conversation probably take place?",
        "What does the [speaker] imply?",
        "What is the [speaker]'s problem?",
        "What does the [speaker] want?",
        "What does the [speaker] think about [topic]?",
        "What does the [speaker] recommend?",
        "Why does the [speaker] say [quote]?",
        "What will the [speaker] most likely do?",
        "Where are the speakers?",
        "Who is the [speaker]?",
    ];

    // Part B: Longer Conversations (3-4 questions per audio, 2-3 conversations)
    public static $listening_part_b_questions = [
        "What is the main topic of this conversation?",
        "Where does this conversation take place?",
        "What is the [speaker] looking for?",
        "How much does [item] cost?",
        "What does the [speaker] mean when [he/she] says [quote]?",
        "What will the [speaker] probably do next?",
        "According to the conversation, what is [detail]?",
        "What can be inferred about the [speaker]?",
    ];

    // Part C: Talks and Lectures (3-4 questions per audio, 3-4 talks)
    public static $listening_part_c_questions = [
        "What is the main topic of this talk?",
        "What is the speaker's purpose?",
        "According to the speaker, what is [detail]?",
        "Why does the speaker mention [topic]?",
        "What will the listeners probably do next?",
        "What can be inferred about [topic]?",
        "Where is this talk probably taking place?",
        "Who is the speaker?",
        "In what course is this lecture probably being given?",
    ];

    /**
     * STRUCTURE & WRITTEN EXPRESSION TEMPLATES
     */

    // Part A: Sentence Completion (15 questions)
    // Focus areas for incomplete sentences
    public static $structure_grammar_patterns = [
        'conjunctions' => [
            'Although',
            'Despite',
            'Because',
            'When',
            'While',
            'If',
            'Unless',
            'Since',
            'As',
            'Even though',
            'Whereas'
        ],
        'verb_tenses' => [
            'simple_past',
            'present_perfect',
            'past_perfect',
            'future',
            'conditional',
            'passive_voice'
        ],
        'word_order' => [
            'inversi',
            'adjective_clauses',
            'adverb_placement'
        ],
        'comparative' => [
            'as...as',
            'more...than',
            'the most',
            'less...than'
        ],
    ];

    // Part B: Error Identification (25 questions)
    // Common error types
    public static $error_identification_types = [
        'subject_verb_agreement' => 'The sum of all numbers are incorrect',
        'article_usage' => 'The gold is precious metal',
        'word_choice' => 'She is very interested on science',
        'parallel_structure' => 'He likes swimming, to run, and cycling',
        'comparative_forms' => 'This is the most cheap option',
        'verb_form' => 'Lenses may to have convex shapes',
        'pronoun_reference' => 'Bridges were covered to protect it',
        'adjective_vs_adverb' => 'She speaks very good English',
    ];

    /**
     * READING COMPREHENSION TEMPLATES
     */

    // Question Type Templates (following strict TOEFL ITP pattern)
    public static $reading_question_types = [

        // Type 1: Main Idea (ALWAYS first question of passage)
        'main_idea' => [
            "What is the main topic of this passage?",
            "With which of the following is the passage primarily concerned?",
            "The passage mainly discusses",
            "The author's main purpose in this passage is to",
            "The passage is primarily concerned with",
        ],

        // Type 2: Vocabulary (2-3 per passage)
        'vocabulary' => [
            "The word \"[WORD]\" in line [X] is closest in meaning to",
            "The phrase \"[PHRASE]\" in line [X] could best be replaced by",
            "The word \"[WORD]\" in line [X] is most similar to",
        ],

        // Type 3: Reference (1-2 per passage)
        'reference' => [
            "The word \"[PRONOUN]\" in line [X] refers to",
            "The phrase \"[PHRASE]\" in line [X] refers to",
            "What does \"[PHRASE]\" in line [X] refer to?",
        ],

        // Type 4: Inference (2-3 per passage)
        'inference' => [
            "It can be inferred from the passage that",
            "The passage suggests that",
            "The author implies that",
            "What can be inferred about [TOPIC]?",
            "The passage supports which of the following conclusions?",
        ],

        // Type 5: Detail (3-4 per passage)
        'detail' => [
            "According to the passage,",
            "The passage states that",
            "According to the author, which of the following is true?",
            "The author mentions which of the following about [TOPIC]?",
            "The passage indicates that",
        ],

        // Type 6: Negative/EXCEPT (1 per passage, often last)
        'negative' => [
            "All of the following are mentioned in the passage EXCEPT",
            "Which of the following is NOT true according to the passage?",
            "The passage mentions all of the following EXCEPT",
            "Which of the following is NOT discussed in the passage?",
            "The author does NOT mention",
        ],

        // Type 7: Purpose/Tone (occasional)
        'purpose' => [
            "The author mentions [DETAIL] in order to",
            "Why does the author mention [TOPIC]?",
            "The tone of the passage can best be described as",
        ],
    ];

    /**
     * Answer Option Guidelines
     */
    public static $answer_option_rules = [
        'listening' => [
            'max_words' => 7,
            'style' => 'concise_phrase',
            'avoid' => 'full_sentences',
            'format' => 'direct_statement',
        ],
        'structure' => [
            'part_a' => 'single_word_or_phrase',
            'part_b' => 'letter_A_B_C_D_only',
        ],
        'reading' => [
            'max_words' => 12,
            'style' => 'complete_phrase',
            'parallelism' => 'required',
            'plausibility' => 'high',
        ],
    ];

    /**
     * TOEFL ITP Academic Topics (for Reading & Listening)
     */
    public static $academic_topics = [
        'science' => [
            'biology',
            'chemistry',
            'physics',
            'astronomy',
            'geology',
            'environmental_science',
            'paleontology'
        ],
        'history' => [
            'american_history',
            'world_history',
            'ancient_civilizations',
            'cultural_history',
            'economic_history'
        ],
        'arts' => [
            'music',
            'visual_arts',
            'literature',
            'architecture',
            'performing_arts',
            'photography'
        ],
        'social_sciences' => [
            'psychology',
            'sociology',
            'anthropology',
            'economics',
            'political_science',
            'education'
        ],
        'general' => [
            'technology',
            'business',
            'language',
            'geography'
        ],
    ];

    /**
     * Helper method to get question template by type
     */
    public static function getQuestionTemplate($section, $part, $type)
    {
        switch ($section) {
            case 'listening':
                if ($part == 'A') {
                    return self::$listening_part_a_questions;
                } elseif ($part == 'B') {
                    return self::$listening_part_b_questions;
                } else {
                    return self::$listening_part_c_questions;
                }


            case 'reading':
                return self::$reading_question_types[$type] ?? [];

            default:
                return [];
        }
    }

    /**
     * Validate if question follows TOEFL ITP format
     */
    public static function validateQuestionFormat($question, $section, $part = null)
    {
        $validation = [
            'is_valid' => true,
            'errors' => [],
        ];

        // Check question length
        $word_count = str_word_count($question);

        if ($section == 'listening') {
            if ($word_count > 15) {
                $validation['is_valid'] = false;
                $validation['errors'][] = "Question too long for listening section (max 15 words)";
            }

            if ($part == 'A' && !preg_match('/(What does|What will|What can be inferred|Where does)/', $question)) {
                $validation['is_valid'] = false;
                $validation['errors'][] = "Question doesn't follow Part A template";
            }
        }

        if ($section == 'reading') {
            // First question should ask about main idea
            if (strpos($question, 'main') === false && strpos($question, 'primarily') === false) {
                $validation['errors'][] = "First reading question should ask about main idea";
            }
        }

        return $validation;
    }
}
