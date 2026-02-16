<?php
/**
 * Question Factory Helper
 * 
 * Core logic for the 5-stage TOEFL question generation pipeline:
 * 1. Blueprint Analyzer - Extract patterns from reference questions
 * 2. Question Generator - Generate new questions using AI
 * 3. Validator - Check for plagiarism and duplicates
 * 4. Auto-Rater - Score question quality
 * 5. Publisher - Move approved questions to production
 * 
 * @package QuestionFactory
 * @version 1.0.0
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/ai_helper.php';
require_once __DIR__ . '/ReferenceQuestionHelper.php';
require_once __DIR__ . '/AntiPlagiarismHelper.php';

class QuestionFactoryHelper
{
    // Skill taxonomies for each section
    private static $structureSkills = [
        'structure' => [
            'noun_phrase_subject', 'noun_clause', 'relative_clause', 'passive_voice',
            'conjunction', 'participle_phrase', 'comparison', 'existential_there',
            'preposition_phrase', 'inversion', 'infinitive', 'reduced_relative_clause',
            'subject_verb_agreement', 'verb_tense', 'superlative'
        ],
        'written_expression' => [
            'parallel_structure', 'subject_verb_agreement', 'word_form', 'pronoun_reference',
            'article_usage', 'preposition_choice', 'verb_tense', 'comparison',
            'dangling_modifier', 'conjunction', 'redundancy', 'count_noncount',
            'relative_pronoun', 'verb_preposition_pattern'
        ]
    ];

    private static $readingSkills = [
        'main_idea', 'detail', 'inference', 'vocabulary_context', 'reference',
        'author_purpose', 'organization', 'tone'
    ];

    private static $listeningSkills = [
        'implication', 'suggestion', 'inference', 'detail', 'main_idea',
        'speaker_attitude', 'purpose', 'prediction'
    ];

    /**
     * Stage 1: Blueprint Analyzer
     * Analyze reference questions to build generation blueprint
     */
    public static function analyzeBlueprint($section, $part = null)
    {
        $blueprint = [
            'section' => $section,
            'part' => $part,
            'skill_distribution' => [],
            'difficulty_distribution' => ['easy' => 0, 'medium' => 0, 'hard' => 0],
            'sample_count' => 0,
            'patterns' => []
        ];

        // Get reference questions
        $questions = ReferenceQuestionHelper::getQuestions($section, $part ?: 'a', 50);
        $blueprint['sample_count'] = count($questions);

        // Analyze skill distribution
        foreach ($questions as $q) {
            $skill = $q['skill_taxonomy'] ?? 'unknown';
            if (!isset($blueprint['skill_distribution'][$skill])) {
                $blueprint['skill_distribution'][$skill] = 0;
            }
            $blueprint['skill_distribution'][$skill]++;

            $diff = $q['difficulty_level'] ?? 'medium';
            $blueprint['difficulty_distribution'][$diff]++;
        }

        // Add available skills for this section
        if ($section === 'structure') {
            $blueprint['available_skills'] = self::$structureSkills[$part] ?? self::$structureSkills['structure'];
        } elseif ($section === 'reading') {
            $blueprint['available_skills'] = self::$readingSkills;
        } else {
            $blueprint['available_skills'] = self::$listeningSkills;
        }

        return $blueprint;
    }

    /**
     * Stage 2: Question Generator
     * Generate new questions using AI
     */
    public static function generateQuestions($section, $part, $count = 5, $options = [])
    {
        $config = getActiveAIProvider();
        if (!$config) {
            throw new Exception("AI provider not configured. Please configure in Settings > AI API Settings.");
        }

        // Get reference examples for few-shot prompting
        $examples = ReferenceQuestionHelper::getQuestions($section, $part, 3);
        $formattedExamples = ReferenceQuestionHelper::formatForPrompt($examples);

        // Build prompt based on section type
        $prompt = self::buildGenerationPrompt($section, $part, $count, $formattedExamples, $options);

        // Call AI
        $response = callAI($prompt, $config, 4000);

        // Parse response
        $questions = self::parseAIResponse($response, $section, $part);

        return $questions;
    }

    /**
     * Build generation prompt for AI
     */
    private static function buildGenerationPrompt($section, $part, $count, $examples, $options)
    {
        $difficulty = $options['difficulty'] ?? 'medium';
        $skillFocus = $options['skill_focus'] ?? null;

        $basePrompt = "You are a TOEFL ITP question generation expert. Generate {$count} COMPLETELY ORIGINAL questions.\n\n";
        $basePrompt .= "IMPORTANT RULES:\n";
        $basePrompt .= "1. Questions must be 100% ORIGINAL - do not copy or closely paraphrase the examples\n";
        $basePrompt .= "2. Use the examples only to understand the FORMAT and STYLE\n";
        $basePrompt .= "3. Create content about DIFFERENT topics than the examples\n";
        $basePrompt .= "4. Ensure questions are academically appropriate for TOEFL ITP\n\n";

        if ($section === 'structure') {
            if ($part === 'structure') {
                $prompt = $basePrompt . self::getStructurePrompt($count, $difficulty, $skillFocus, $examples);
            } else {
                $prompt = $basePrompt . self::getWrittenExpressionPrompt($count, $difficulty, $skillFocus, $examples);
            }
        } elseif ($section === 'reading') {
            $prompt = $basePrompt . self::getReadingPrompt($count, $difficulty, $skillFocus, $examples);
        } else {
            $prompt = $basePrompt . self::getListeningPrompt($count, $difficulty, $skillFocus, $examples);
        }

        $prompt .= "\n\nReturn ONLY a valid JSON array. No explanations before or after.";

        return $prompt;
    }

    private static function getStructurePrompt($count, $difficulty, $skillFocus, $examples)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of grammar skills: " . implode(', ', array_slice(self::$structureSkills['structure'], 0, 5));
        
        return <<<PROMPT
SECTION: Structure (Sentence Completion)
FORMAT: Fill-in-the-blank questions testing grammar knowledge
DIFFICULTY: {$difficulty}
{$skills}

REFERENCE EXAMPLES (for format only):
{$examples}

Generate {$count} original sentence completion questions.

JSON FORMAT:
[
  {
    "question_text": "_____ of the research papers submitted this year have been peer-reviewed.",
    "options": {"A": "Most", "B": "Almost", "C": "Mostly", "D": "The most"},
    "correct_answer": "A",
    "skill_taxonomy": "quantifier",
    "explanation": "'Most' is correct as a determiner/pronoun before 'of the'",
    "difficulty_level": "{$difficulty}"
  }
]
PROMPT;
    }

    private static function getWrittenExpressionPrompt($count, $difficulty, $skillFocus, $examples)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of error types: " . implode(', ', array_slice(self::$structureSkills['written_expression'], 0, 5));
        
        return <<<PROMPT
SECTION: Written Expression (Error Identification)
FORMAT: Sentences with 4 underlined portions (A, B, C, D). One contains an error.
DIFFICULTY: {$difficulty}
{$skills}

REFERENCE EXAMPLES (for format only):
{$examples}

Generate {$count} original error identification questions.
Each option should be a portion of the sentence that is underlined.
Only ONE option should contain the grammatical error.

JSON FORMAT:
[
  {
    "question_text": "The professor explained that the experiment results was unexpected.",
    "options": {
      "A": "explained that",
      "B": "the experiment",
      "C": "results was",
      "D": "unexpected"
    },
    "correct_answer": "C",
    "skill_taxonomy": "subject_verb_agreement",
    "explanation": "'results' is plural, so it should be 'results were'",
    "difficulty_level": "{$difficulty}"
  }
]
PROMPT;
    }

    private static function getReadingPrompt($count, $difficulty, $skillFocus, $examples)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of question types: main_idea, detail, inference, vocabulary_context, reference";
        
        return <<<PROMPT
SECTION: Reading Comprehension
FORMAT: Academic passage followed by comprehension questions
DIFFICULTY: {$difficulty}
{$skills}

REFERENCE EXAMPLES (for format only):
{$examples}

Generate 1 original academic passage (150-200 words) about a scientific, historical, or social topic.
Then generate {$count} questions about that passage.

JSON FORMAT:
{
  "passage": "Your original passage text here...",
  "questions": [
    {
      "question_text": "What is the main idea of the passage?",
      "options": {"A": "...", "B": "...", "C": "...", "D": "..."},
      "correct_answer": "B",
      "skill_taxonomy": "main_idea",
      "explanation": "The passage primarily discusses...",
      "difficulty_level": "{$difficulty}"
    }
  ]
}
PROMPT;
    }

    private static function getListeningPrompt($count, $difficulty, $skillFocus, $examples)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of question types: implication, suggestion, inference, detail";
        
        return <<<PROMPT
SECTION: Listening Comprehension
FORMAT: Short dialogue/conversation followed by a question
DIFFICULTY: {$difficulty}
{$skills}

REFERENCE EXAMPLES (for format only):
{$examples}

Generate {$count} original listening comprehension items.
Each item should have:
- A short dialogue between two speakers (2-4 exchanges)
- A question about the dialogue
- Four answer options

JSON FORMAT:
[
  {
    "audio_script": "(man) Did you finish the assignment?\\n(woman) I would have, but the library closed early.",
    "question_text": "What does the woman imply?",
    "options": {
      "A": "She completed the assignment",
      "B": "She couldn't finish because of the library hours",
      "C": "She doesn't like the library",
      "D": "The assignment was too difficult"
    },
    "correct_answer": "B",
    "skill_taxonomy": "implication",
    "explanation": "The woman implies she couldn't finish because the library closed",
    "difficulty_level": "{$difficulty}"
  }
]
PROMPT;
    }

    /**
     * Parse AI response into structured question data
     */
    private static function parseAIResponse($response, $section, $part)
    {
        // Try to extract JSON from response
        $jsonStart = strpos($response, '[');
        $jsonEnd = strrpos($response, ']');
        
        // Also try object format for reading passages
        if ($jsonStart === false) {
            $jsonStart = strpos($response, '{');
            $jsonEnd = strrpos($response, '}');
        }

        if ($jsonStart === false || $jsonEnd === false) {
            throw new Exception("Could not find JSON in AI response");
        }

        $jsonStr = substr($response, $jsonStart, $jsonEnd - $jsonStart + 1);
        $parsed = json_decode($jsonStr, true);

        if (!$parsed) {
            throw new Exception("Failed to parse AI response as JSON: " . json_last_error_msg());
        }

        // Handle reading format with passage + questions
        if ($section === 'reading' && isset($parsed['passage'])) {
            $passage = $parsed['passage'];
            $questions = [];
            foreach ($parsed['questions'] as $q) {
                $q['passage_text'] = $passage;
                $q['section'] = $section;
                $q['part'] = $part;
                $questions[] = $q;
            }
            return $questions;
        }

        // Standard format - array of questions
        $questions = [];
        foreach ($parsed as $q) {
            $q['section'] = $section;
            $q['part'] = $part;
            $questions[] = $q;
        }

        return $questions;
    }

    /**
     * Stage 3: Validator
     * Run plagiarism and quality checks
     */
    public static function validateQuestion($questionData)
    {
        $section = $questionData['section'] ?? 'structure';
        $part = $questionData['part'] ?? 'structure';

        // Prepare data for plagiarism check
        $checkData = [
            'question' => $questionData['question_text'],
            'option_a' => $questionData['options']['A'] ?? '',
            'option_b' => $questionData['options']['B'] ?? '',
            'option_c' => $questionData['options']['C'] ?? '',
            'option_d' => $questionData['options']['D'] ?? '',
            'correct_answer' => $questionData['correct_answer']
        ];

        // Run plagiarism check
        $result = checkPlagiarism($checkData, $section, $part);

        return [
            'passes' => $result['passes'],
            'fingerprint' => $result['fingerprint'],
            'plagiarism_result' => $result,
            'quality_scores' => $result['quality_scores']
        ];
    }

    /**
     * Stage 4: Auto-Rater
     * Calculate comprehensive quality scores
     */
    public static function rateQuestion($questionData, $validationResult)
    {
        $scores = $validationResult['quality_scores'] ?? [
            'originality' => 100,
            'difficulty' => 50,
            'fidelity' => 75
        ];

        // Calculate overall score
        $overall = ($scores['originality'] + $scores['difficulty'] + $scores['fidelity']) / 3;

        // Determine quality tier
        $tier = 'low';
        if ($overall >= 80) {
            $tier = 'high';
        } elseif ($overall >= 60) {
            $tier = 'medium';
        }

        return [
            'scores' => $scores,
            'overall' => round($overall, 2),
            'tier' => $tier,
            'auto_approve' => $overall >= 70 && $validationResult['passes']
        ];
    }

    /**
     * Save generated question to drafts
     */
    public static function saveToDraft($questionData, $validationResult, $rating)
    {
        global $conn;

        $section = $questionData['section'];
        $part = $questionData['part'];
        $questionText = $questionData['question_text'];
        $options = json_encode($questionData['options']);
        $correctAnswer = $questionData['correct_answer'];
        $explanation = $questionData['explanation'] ?? null;
        $skillTaxonomy = $questionData['skill_taxonomy'] ?? null;
        $difficultyLevel = $questionData['difficulty_level'] ?? 'medium';
        $fingerprint = $validationResult['fingerprint'];
        $status = $rating['auto_approve'] ? 'approved' : 'pending';
        $qualityScores = json_encode($rating['scores']);
        $passageText = $questionData['passage_text'] ?? null;
        $audioScript = $questionData['audio_script'] ?? null;

        $sql = "INSERT INTO ai_question_drafts 
                (section, part, question_text, options, correct_answer, explanation, 
                 skill_taxonomy, difficulty_level, fingerprint, status, quality_scores,
                 passage_text, audio_script)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                question_text = VALUES(question_text),
                options = VALUES(options),
                status = VALUES(status),
                quality_scores = VALUES(quality_scores)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssssss",
            $section, $part, $questionText, $options, $correctAnswer, $explanation,
            $skillTaxonomy, $difficultyLevel, $fingerprint, $status, $qualityScores,
            $passageText, $audioScript
        );

        if ($stmt->execute()) {
            return $conn->insert_id ?: $stmt->affected_rows;
        }

        throw new Exception("Failed to save draft: " . $conn->error);
    }

    /**
     * Stage 5: Publisher
     * Move approved question to production table
     */
    public static function publishQuestion($draftId)
    {
        global $conn;

        // Get draft data
        $stmt = $conn->prepare("SELECT * FROM ai_question_drafts WHERE id = ? AND status = 'approved'");
        $stmt->bind_param("i", $draftId);
        $stmt->execute();
        $result = $stmt->get_result();
        $draft = $result->fetch_assoc();

        if (!$draft) {
            throw new Exception("Draft not found or not approved");
        }

        $section = $draft['section'];
        $options = json_decode($draft['options'], true);

        // Insert into appropriate production table
        switch ($section) {
            case 'structure':
                $insertId = self::publishToStructure($draft, $options);
                break;
            case 'reading':
                $insertId = self::publishToReading($draft, $options);
                break;
            case 'listening':
                $insertId = self::publishToListening($draft, $options);
                break;
            default:
                throw new Exception("Unknown section: {$section}");
        }

        // Update draft status
        $stmt = $conn->prepare("UPDATE ai_question_drafts SET status = 'published', published_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $draftId);
        $stmt->execute();

        return $insertId;
    }

    private static function publishToStructure($draft, $options)
    {
        global $conn;

        $sql = "INSERT INTO soal_structure (part, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssss",
            $draft['part'],
            $draft['question_text'],
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $draft['correct_answer']
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    private static function publishToReading($draft, $options)
    {
        global $conn;

        // First, we need a text ID. Check if passage exists or create new
        $passageText = $draft['passage_text'] ?? '';
        
        // For simplicity, use id_teks = 1 (should be configured properly in production)
        $idTeks = 1;
        
        $sql = "INSERT INTO soal_reading (id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssss",
            $idTeks,
            $draft['question_text'],
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $draft['correct_answer']
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    private static function publishToListening($draft, $options)
    {
        global $conn;

        // For simplicity, use id_audio = 1 (should be configured properly in production)
        $idAudio = 1;
        
        $sql = "INSERT INTO soal_listening (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssss",
            $idAudio,
            $draft['question_text'],
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $draft['correct_answer']
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    /**
     * Get draft questions with filters
     */
    public static function getDrafts($filters = [])
    {
        global $conn;

        $sql = "SELECT * FROM ai_question_drafts WHERE 1=1";
        $params = [];
        $types = "";

        if (!empty($filters['section'])) {
            $sql .= " AND section = ?";
            $params[] = $filters['section'];
            $types .= "s";
        }

        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
            $types .= "s";
        }

        if (!empty($filters['part'])) {
            $sql .= " AND part = ?";
            $params[] = $filters['part'];
            $types .= "s";
        }

        $sql .= " ORDER BY created_at DESC";

        if (!empty($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = $filters['limit'];
            $types .= "i";
        }

        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $drafts = [];
        while ($row = $result->fetch_assoc()) {
            $row['options'] = json_decode($row['options'], true);
            $row['quality_scores'] = json_decode($row['quality_scores'], true);
            $drafts[] = $row;
        }

        return $drafts;
    }

    /**
     * Get generation statistics
     */
    public static function getStats()
    {
        global $conn;

        $stats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'published' => 0,
            'by_section' => []
        ];

        // Total counts by status
        $result = $conn->query("SELECT status, COUNT(*) as cnt FROM ai_question_drafts GROUP BY status");
        while ($row = $result->fetch_assoc()) {
            $stats[$row['status']] = (int)$row['cnt'];
            $stats['total'] += (int)$row['cnt'];
        }

        // By section
        $result = $conn->query("SELECT section, status, COUNT(*) as cnt FROM ai_question_drafts GROUP BY section, status");
        while ($row = $result->fetch_assoc()) {
            if (!isset($stats['by_section'][$row['section']])) {
                $stats['by_section'][$row['section']] = ['total' => 0];
            }
            $stats['by_section'][$row['section']][$row['status']] = (int)$row['cnt'];
            $stats['by_section'][$row['section']]['total'] += (int)$row['cnt'];
        }

        // Reference question counts
        $stats['reference_questions'] = ReferenceQuestionHelper::getStats();

        return $stats;
    }

    /**
     * Update draft status
     */
    public static function updateDraftStatus($draftId, $status, $reason = null)
    {
        global $conn;

        $sql = "UPDATE ai_question_drafts SET status = ?";
        $params = [$status];
        $types = "s";

        if ($reason && $status === 'rejected') {
            $sql .= ", rejection_reason = ?";
            $params[] = $reason;
            $types .= "s";
        }

        $sql .= " WHERE id = ?";
        $params[] = $draftId;
        $types .= "i";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);

        return $stmt->execute();
    }

    /**
     * Full pipeline: Generate, Validate, Rate, and Save
     */
    public static function runPipeline($section, $part, $count = 5, $options = [])
    {
        $results = [
            'generated' => 0,
            'passed' => 0,
            'failed' => 0,
            'saved' => 0,
            'questions' => [],
            'errors' => []
        ];

        try {
            // Generate questions
            $questions = self::generateQuestions($section, $part, $count, $options);
            $results['generated'] = count($questions);

            foreach ($questions as $q) {
                try {
                    // Validate
                    $validation = self::validateQuestion($q);
                    
                    // Rate
                    $rating = self::rateQuestion($q, $validation);

                    // Add results to question
                    $q['validation'] = $validation;
                    $q['rating'] = $rating;

                    if ($validation['passes']) {
                        $results['passed']++;
                        
                        // Save to draft
                        $draftId = self::saveToDraft($q, $validation, $rating);
                        $q['draft_id'] = $draftId;
                        $results['saved']++;
                    } else {
                        $results['failed']++;
                        $q['failure_reasons'] = $validation['plagiarism_result']['skip_reasons'] ?? [];
                    }

                    $results['questions'][] = $q;

                } catch (Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = $e->getMessage();
                }
            }

        } catch (Exception $e) {
            $results['errors'][] = "Generation failed: " . $e->getMessage();
        }

        return $results;
    }
}
