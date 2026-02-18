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
    /**
     * Coerce any scalar into a positive int (or 0).
     */
    private static function toPositiveInt($value): int
    {
        if ($value === null) {
            return 0;
        }
        if (is_int($value)) {
            return $value > 0 ? $value : 0;
        }
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || !ctype_digit($value)) {
                return 0;
            }
            $n = (int) $value;
            return $n > 0 ? $n : 0;
        }
        if (is_float($value)) {
            $n = (int) $value;
            return $n > 0 ? $n : 0;
        }
        return 0;
    }

    /**
     * Extract a preferred explicit FK id from question payload.
     */
    private static function getPreferredIdFromQuestionData(array $questionData, array $keys): int
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $questionData)) {
                $id = self::toPositiveInt($questionData[$k]);
                if ($id > 0) {
                    return $id;
                }
            }
        }
        return 0;
    }

    /**
     * Check if a row exists for a given id.
     */
    private static function rowExists(string $table, string $idColumn, int $id): bool
    {
        global $conn;

        if ($id <= 0) {
            return false;
        }

        // Basic identifier safety: only allow simple identifiers.
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $idColumn)) {
            return false;
        }

        $sql = "SELECT 1 FROM `{$table}` WHERE `{$idColumn}` = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = (bool) ($res && $res->fetch_assoc());
        $stmt->close();
        return $exists;
    }

     /**
      * Fetch existing reading passage row for contextual generation.
      * Prefers teks_bacaan.isi_teks; falls back to other likely columns.
      *
      * @return array{id_teks:int,passage_text:string}|null
      */
    private static function fetchReadingPassageById(int $idTeks): ?array
    {
        global $conn;

        if ($idTeks <= 0) {
            return null;
        }

        $columns = self::getTableColumns('teks_bacaan');
        if (empty($columns)) {
            return null;
        }

        $idCol = in_array('id_teks', $columns, true) ? 'id_teks' : (in_array('id', $columns, true) ? 'id' : 'id_teks');

        $candidates = ['isi_teks', 'teks', 'passage', 'content', 'isi', 'text', 'body'];
        $textCol = null;
        foreach ($candidates as $c) {
            if (in_array($c, $columns, true)) {
                $textCol = $c;
                break;
            }
        }
        if ($textCol === null) {
            return null;
        }

        $sql = "SELECT `{$idCol}` AS id_value, `{$textCol}` AS passage_text FROM `teks_bacaan` WHERE `{$idCol}` = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $idTeks);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            return null;
        }
        $text = (string) ($row['passage_text'] ?? '');
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $idValue = (int) ($row['id_value'] ?? $idTeks);
        if ($idValue <= 0) {
            $idValue = $idTeks;
        }

        return [
            'id_teks' => $idValue,
            'passage_text' => $text,
        ];
    }

    /**
     * Back-compat helper: fetch only the passage text.
     */
    private static function fetchReadingPassageTextById(int $idTeks): ?string
    {
        $row = self::fetchReadingPassageById($idTeks);
        if (!$row) {
            return null;
        }
        $text = trim((string)($row['passage_text'] ?? ''));
        return $text !== '' ? $text : null;
    }

    /**
     * Fetch existing listening transcript for contextual generation.
     */
    private static function fetchListeningTranscriptById(int $idAudio): ?array
    {
        global $conn;

        if ($idAudio <= 0) {
            return null;
        }

        $columns = self::getTableColumns('audio_listening');
        if (empty($columns)) {
            return null;
        }

        $idCol = in_array('id_audio', $columns, true) ? 'id_audio' : (in_array('id', $columns, true) ? 'id' : 'id_audio');

        $candidates = ['transcript', 'audio_script', 'script', 'teks', 'text', 'body', 'isi'];
        $textCol = null;
        foreach ($candidates as $c) {
            if (in_array($c, $columns, true)) {
                $textCol = $c;
                break;
            }
        }
        if ($textCol === null) {
            return null;
        }

        $sql = "SELECT `{$idCol}` AS id_value, `{$textCol}` AS transcript_text FROM `audio_listening` WHERE `{$idCol}` = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $idAudio);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            return null;
        }
        $text = (string) ($row['transcript_text'] ?? '');
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $idValue = (int) ($row['id_value'] ?? $idAudio);
        if ($idValue <= 0) {
            $idValue = $idAudio;
        }

        return [
            'id_audio' => $idValue,
            'transcript' => $text,
        ];
    }

    /**
     * Back-compat helper: fetch only the transcript text.
     */
    private static function fetchListeningTranscriptTextById(int $idAudio): ?string
    {
        $row = self::fetchListeningTranscriptById($idAudio);
        if (!$row) {
            return null;
        }
        $text = trim((string)($row['transcript'] ?? ''));
        return $text !== '' ? $text : null;
    }
    /**
     * Normalize section/part for fingerprints and downstream routing.
     */
    private static function normalizePart(string $section, $part): string
    {
        $section = strtolower(trim((string)$section));
        $part = strtolower(trim((string)$part));

        if ($section === 'structure') {
            // For structure questions, DB uses part ENUM('A','B')
            if ($part === 'structure' || $part === 'a') {
                return 'A';
            }
            if ($part === 'written_expression' || $part === 'b') {
                return 'B';
            }
        }

        // listening/reading typically use a/b/c
        if ($part === '') {
            return 'a';
        }

        return $part;
    }

    /**
     * Convert AI pipeline question to plagiarism helper input.
     */
    private static function toPlagiarismCheckData(array $questionData): array
    {
        return [
            'question' => $questionData['question_text'] ?? '',
            'option_a' => $questionData['options']['A'] ?? '',
            'option_b' => $questionData['options']['B'] ?? '',
            'option_c' => $questionData['options']['C'] ?? '',
            'option_d' => $questionData['options']['D'] ?? '',
            'correct_answer' => $questionData['correct_answer'] ?? '',
        ];
    }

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

        // Contextual generation support: persist selected context IDs into payload.
        if ($section === 'reading') {
            $passageId = self::toPositiveInt($options['passage_id'] ?? ($options['id_teks'] ?? 0));
            if ($passageId > 0) {
                // Ensure we also keep the passage text for UI/preview and for fallback creation.
                $passageRow = self::fetchReadingPassageById($passageId);
                $passageText = $passageRow['passage_text'] ?? null;
                if (!is_string($passageText) || trim($passageText) === '') {
                    throw new Exception('Selected reading passage not found or has no readable text (passage_id=' . $passageId . ')');
                }
                foreach ($questions as &$q) {
                    $q['passage_id'] = $passageId;
                    // Compatibility with existing publisher / DB naming.
                    $q['id_teks'] = $passageId;
                    $q['passage_text'] = $passageText;
                }
                unset($q);
            }
        } elseif ($section === 'listening') {
            $audioId = self::toPositiveInt($options['audio_id'] ?? ($options['id_audio'] ?? 0));
            if ($audioId > 0) {
                $audioRow = self::fetchListeningTranscriptById($audioId);
                $transcript = $audioRow['transcript'] ?? null;
                if (!is_string($transcript) || trim($transcript) === '') {
                    throw new Exception('Selected listening audio not found or has no transcript text (audio_id=' . $audioId . ')');
                }
                foreach ($questions as &$q) {
                    $q['audio_id'] = $audioId;
                    $q['id_audio'] = $audioId;
                    // Keep transcript for preview/fallback creation.
                    $q['audio_script'] = $transcript;
                }
                unset($q);
            }
        }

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

        $expectsObject = false;

        if ($section === 'structure') {
            if ($part === 'structure') {
                $prompt = $basePrompt . self::getStructurePrompt($count, $difficulty, $skillFocus, $examples);
            } else {
                $prompt = $basePrompt . self::getWrittenExpressionPrompt($count, $difficulty, $skillFocus, $examples);
            }
        } elseif ($section === 'reading') {
            $passageId = self::toPositiveInt($options['passage_id'] ?? ($options['id_teks'] ?? 0));
            $fixedPassage = null;
            if ($passageId > 0) {
                $passageRow = self::fetchReadingPassageById($passageId);
                $fixedPassage = $passageRow['passage_text'] ?? null;
                if (!is_string($fixedPassage) || trim($fixedPassage) === '') {
                    throw new Exception('Selected reading passage not found or has no readable text (passage_id=' . $passageId . ')');
                }
            } else {
                // Non-context reading generation returns { passage, questions[] } object.
                $expectsObject = true;
            }
            $prompt = $basePrompt . self::getReadingPrompt($count, $difficulty, $skillFocus, $examples, $fixedPassage);
        } else {
            $audioId = self::toPositiveInt($options['audio_id'] ?? ($options['id_audio'] ?? 0));
            $fixedTranscript = null;
            if ($audioId > 0) {
                $audioRow = self::fetchListeningTranscriptById($audioId);
                $fixedTranscript = $audioRow['transcript'] ?? null;
                if (!is_string($fixedTranscript) || trim($fixedTranscript) === '') {
                    throw new Exception('Selected listening audio not found or has no transcript text (audio_id=' . $audioId . ')');
                }
            }
            $prompt = $basePrompt . self::getListeningPrompt($count, $difficulty, $skillFocus, $examples, $fixedTranscript);
        }

        // Match the expected top-level JSON shape.
        if ($expectsObject) {
            $prompt .= "\n\nReturn ONLY a valid JSON object. No explanations before or after.";
        } else {
            $prompt .= "\n\nReturn ONLY a valid JSON array. No explanations before or after.";
        }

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

    private static function getReadingPrompt($count, $difficulty, $skillFocus, $examples, $fixedPassageText = null)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of question types: main_idea, detail, inference, vocabulary_context, reference";

        // Contextual mode: use an existing passage and generate questions ONLY.
        if (is_string($fixedPassageText) && trim($fixedPassageText) !== '') {
            $fixedPassageText = trim($fixedPassageText);
            return <<<PROMPT
            SECTION: Reading Comprehension (Contextual Mode)
            FORMAT: Use the PROVIDED PASSAGE ONLY. Do NOT write a new passage.
            DIFFICULTY: {$difficulty}
            {$skills}
            
            REFERENCE EXAMPLES (for format only):
            {$examples}
            
            PROVIDED PASSAGE (fixed; do not modify, do not rewrite):
            <<<PASSAGE_START
            {$fixedPassageText}
            PASSAGE_END>>>
            
            Generate {$count} original comprehension questions that can be answered ONLY using the provided passage.
            Rules:
            - Do NOT invent facts outside the passage.
            - Do NOT include any new passage text in your JSON.
            - Each question must have exactly 4 options (A, B, C, D) and exactly one correct answer.
            
            JSON FORMAT (array only):
            [
              {
                "question_text": "What is the main idea of the passage?",
                "options": {"A": "...", "B": "...", "C": "...", "D": "..."},
                "correct_answer": "B",
                "skill_taxonomy": "main_idea",
                "explanation": "Explain using details from the passage.",
                "difficulty_level": "{$difficulty}"
              }
            ]
            PROMPT;
        }
        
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

    private static function getListeningPrompt($count, $difficulty, $skillFocus, $examples, $fixedTranscript = null)
    {
        $skills = $skillFocus ? "Focus on: {$skillFocus}" : "Mix of question types: implication, suggestion, inference, detail";

        // Contextual mode: use an existing transcript and generate questions ONLY.
        if (is_string($fixedTranscript) && trim($fixedTranscript) !== '') {
            $fixedTranscript = trim($fixedTranscript);
            return <<<PROMPT
            SECTION: Listening Comprehension (Contextual Mode)
            FORMAT: Use the PROVIDED TRANSCRIPT ONLY. Do NOT write a new script.
            DIFFICULTY: {$difficulty}
            {$skills}
            
            REFERENCE EXAMPLES (for format only):
            {$examples}
            
            PROVIDED TRANSCRIPT (fixed; do not modify, do not rewrite):
            <<<TRANSCRIPT_START
            {$fixedTranscript}
            TRANSCRIPT_END>>>
            
            Generate {$count} original listening comprehension questions that can be answered ONLY using the provided transcript.
            Rules:
            - Do NOT invent facts outside the transcript.
            - Do NOT include any new transcript/script text in your JSON.
            - Each question must have exactly 4 options (A, B, C, D) and exactly one correct answer.
            
            JSON FORMAT (array only):
            [
              {
                "question_text": "What does the woman imply?",
                "options": {"A": "...", "B": "...", "C": "...", "D": "..."},
                "correct_answer": "B",
                "skill_taxonomy": "implication",
                "explanation": "Explain using evidence from the transcript.",
                "difficulty_level": "{$difficulty}"
              }
            ]
            PROMPT;
        }
        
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

        $normPart = self::normalizePart($section, $part);

        // Prepare data for plagiarism check
        $checkData = self::toPlagiarismCheckData($questionData);

        // Run plagiarism check
        $excludeDraftId = $questionData['_exclude_draft_id'] ?? null;
        $excludeDraftId = ($excludeDraftId !== null) ? (int)$excludeDraftId : null;
        $result = checkPlagiarism($checkData, $section, $normPart, $excludeDraftId);

        return [
            'passes' => $result['passes'],
            'fingerprint' => $result['fingerprint'],
            'plagiarism_result' => $result,
            'quality_scores' => $result['quality_scores']
        ];
    }

    /**
     * Fetch a single draft row with decoded JSON.
     */
    public static function getDraftById(int $draftId): ?array
    {
        global $conn;

        if ($draftId <= 0) {
            return null;
        }

        $stmt = $conn->prepare('SELECT * FROM ai_question_drafts WHERE id = ? LIMIT 1');
        if (!$stmt) {
            throw new Exception('Failed to prepare draft lookup');
        }
        $stmt->bind_param('i', $draftId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;

        if (!$row) {
            return null;
        }

        $row['question_data'] = $row['question_data'] ? json_decode($row['question_data'], true) : null;
        $row['quality_scores'] = $row['quality_scores'] ? json_decode($row['quality_scores'], true) : null;
        $row['validation_result'] = $row['validation_result'] ? json_decode($row['validation_result'], true) : null;
        if (!isset($row['question_text']) && isset($row['question_data']['question_text'])) {
            $row['question_text'] = $row['question_data']['question_text'];
        }

        return $row;
    }

    /**
     * Update a draft with new JSON payload + derived metadata.
     */
    public static function updateDraftPayload(int $draftId, array $questionData, array $validationResult, array $rating): bool
    {
        global $conn;

        if ($draftId <= 0) {
            return false;
        }

        $section = (string)($questionData['section'] ?? 'structure');
        $part = (string)($questionData['part'] ?? 'a');
        $normPart = self::normalizePart($section, $part);
        $fingerprint = (string)($validationResult['fingerprint'] ?? '');

        $payload = $questionData;
        $payload['section'] = $section;
        $payload['part'] = $part;
        $questionJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $quality = [
            'originality' => $rating['scores']['originality'] ?? null,
            'difficulty' => $rating['scores']['difficulty'] ?? null,
            'fidelity' => $rating['scores']['fidelity'] ?? null,
            'overall' => $rating['overall'] ?? null,
            'tier' => $rating['tier'] ?? null,
            'auto_approve' => $rating['auto_approve'] ?? null,
        ];
        $qualityJson = json_encode($quality, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $validationJson = json_encode($validationResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Status transitions: only auto-promote pending -> approved when safe; never change published.
        $current = self::getDraftById($draftId);
        if (!$current) {
            return false;
        }
        $newStatus = $current['status'] ?? 'pending';
        if ($newStatus !== 'published') {
            if (($rating['auto_approve'] ?? false) && ($validationResult['passes'] ?? false)) {
                $newStatus = 'approved';
            } else {
                // Keep rejected as rejected; otherwise pending.
                $newStatus = ($newStatus === 'rejected') ? 'rejected' : 'pending';
            }
        }

        $sql = "UPDATE ai_question_drafts\n"
            . "SET section = ?, part = ?, question_data = ?, fingerprint = ?, status = ?, quality_scores = ?, validation_result = ?, updated_at = CURRENT_TIMESTAMP\n"
            . "WHERE id = ?";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare draft update');
        }
        $stmt->bind_param('sssssssi', $section, $normPart, $questionJson, $fingerprint, $newStatus, $qualityJson, $validationJson, $draftId);
        return $stmt->execute();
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

        $section = (string)($questionData['section'] ?? 'structure');
        $part = (string)($questionData['part'] ?? 'a');
        $normPart = self::normalizePart($section, $part);
        $fingerprint = (string)($validationResult['fingerprint'] ?? '');
        $status = ($rating['auto_approve'] ?? false) ? 'approved' : 'pending';

        // Persist full payload + validation metadata.
        $payload = $questionData;
        $payload['section'] = $section;
        $payload['part'] = $part;
        $questionJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $quality = [
            'originality' => $rating['scores']['originality'] ?? null,
            'difficulty' => $rating['scores']['difficulty'] ?? null,
            'fidelity' => $rating['scores']['fidelity'] ?? null,
            'overall' => $rating['overall'] ?? null,
            'tier' => $rating['tier'] ?? null,
            'auto_approve' => $rating['auto_approve'] ?? null,
        ];
        $qualityJson = json_encode($quality, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $validationJson = json_encode($validationResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $sql = "INSERT INTO ai_question_drafts\n"
            . "(section, part, question_data, fingerprint, status, quality_scores, validation_result)\n"
            . "VALUES (?, ?, ?, ?, ?, ?, ?)\n"
            . "ON DUPLICATE KEY UPDATE\n"
            . "section = VALUES(section),\n"
            . "part = VALUES(part),\n"
            . "question_data = VALUES(question_data),\n"
            . "status = VALUES(status),\n"
            . "quality_scores = VALUES(quality_scores),\n"
            . "validation_result = VALUES(validation_result),\n"
            . "updated_at = CURRENT_TIMESTAMP";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare draft insert');
        }
        $stmt->bind_param(
            'sssssss',
            $section,
            $normPart,
            $questionJson,
            $fingerprint,
            $status,
            $qualityJson,
            $validationJson
        );

        if (!$stmt->execute()) {
            throw new Exception('Failed to save draft: ' . $conn->error);
        }

        $newId = (int)($conn->insert_id ?: 0);
        if ($newId > 0) {
            return $newId;
        }

        // If we hit the ON DUPLICATE KEY UPDATE path, insert_id may be 0.
        if ($fingerprint !== '') {
            $stmt2 = $conn->prepare('SELECT id FROM ai_question_drafts WHERE fingerprint = ? LIMIT 1');
            if ($stmt2) {
                $stmt2->bind_param('s', $fingerprint);
                $stmt2->execute();
                $res2 = $stmt2->get_result();
                if ($res2 && $res2->num_rows > 0) {
                    $row2 = $res2->fetch_assoc();
                    return (int)($row2['id'] ?? 0);
                }
            }
        }

        return 0;
    }

     /**
      * Map section name to production table name.
      * Server-side allowlist only - do NOT accept from client.
      * 
      * @param string $section One of: 'structure', 'reading', 'listening'
      * @return string Production table name
      * @throws Exception if section is not in allowlist
      */
     private static function getSectionProductionTable(string $section): string
     {
         $allowlist = [
             'structure' => 'soal_structure',
             'reading' => 'soal_reading',
             'listening' => 'soal_listening',
         ];

         if (!isset($allowlist[$section])) {
             throw new Exception("Unknown or disallowed section: {$section}");
         }

         return $allowlist[$section];
     }

     /**
      * Stage 5: Publisher
      * Move approved question to production table and store traceability metadata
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
         $questionData = json_decode($draft['question_data'] ?? '{}', true) ?: [];
         $options = $questionData['options'] ?? [];

         // Insert into appropriate production table
         switch ($section) {
             case 'structure':
                 $insertId = self::publishToStructure($draft, $questionData, $options);
                 break;
             case 'reading':
                 $insertId = self::publishToReading($draft, $questionData, $options);
                 break;
             case 'listening':
                 $insertId = self::publishToListening($draft, $questionData, $options);
                 break;
             default:
                 throw new Exception("Unknown section: {$section}");
         }

         // Validate insertId - must be > 0
         $insertId = (int)$insertId;
         if ($insertId <= 0) {
             throw new Exception("Failed to obtain production insert ID. Question may not have been inserted.");
         }

         // Get production table name via allowlist
         $productionTable = self::getSectionProductionTable($section);

         // Prepare metadata to store in draft's question_data JSON
         $publishedAt = date('Y-m-d H:i:s'); // MySQL timestamp format for consistency
         $metadata = [
             'section' => $section,
             'production_table' => $productionTable,
             'production_id' => $insertId,
             'published_at' => $publishedAt,
         ];

         // Update draft with traceability metadata in question_data JSON
         // Safely decode existing JSON, add _published, re-encode
         $existingData = json_decode($draft['question_data'] ?? '{}', true);
         if (!is_array($existingData)) {
             $existingData = [];
         }
         $existingData['_published'] = $metadata;

         $updatedQuestionJson = json_encode($existingData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

         // Update draft status and persist traceability metadata
         $stmt = $conn->prepare("UPDATE ai_question_drafts SET status = 'published', published_at = NOW(), question_data = ? WHERE id = ?");
         if (!$stmt) {
             throw new Exception("Failed to prepare draft update statement");
         }
         $stmt->bind_param("si", $updatedQuestionJson, $draftId);
         if (!$stmt->execute()) {
             throw new Exception("Failed to update draft with traceability metadata: " . $conn->error);
         }

         return $insertId;
     }

    private static function publishToStructure($draft, $questionData, $options)
    {
        global $conn;

        $sql = "INSERT INTO soal_structure (part, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        // Assign all values to local variables (required for bind_param in PHP 8.2+)
        $part = (string) ($draft['part'] ?? '');
        $questionText = (string) ($questionData['question_text'] ?? '');
        $optionA = (string) ($options['A'] ?? '');
         $optionB = (string) ($options['B'] ?? '');
         $optionC = (string) ($options['C'] ?? '');
         $optionD = (string) ($options['D'] ?? '');
         $correctAnswer = (string) ($questionData['correct_answer'] ?? '');

         $stmt = $conn->prepare($sql);
         $stmt->bind_param(
             "sssssss",
             $part,
            $questionText,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctAnswer
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    private static function publishToReading($draft, $questionData, $options)
    {
        global $conn;

         // Ensure we have a valid teks_bacaan row to attach this question to.
         $idTeks = self::ensureReadingPassageId($questionData);

         $sql = "INSERT INTO soal_reading (id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        // Assign all values to local variables (required for bind_param in PHP 8.2+)
        $questionText = (string) ($questionData['question_text'] ?? '');
        $optionA = (string) ($options['A'] ?? '');
        $optionB = (string) ($options['B'] ?? '');
         $optionC = (string) ($options['C'] ?? '');
         $optionD = (string) ($options['D'] ?? '');
         $correctAnswer = (string) ($questionData['correct_answer'] ?? '');

         $stmt = $conn->prepare($sql);
         $stmt->bind_param(
             "issssss",
             $idTeks,
            $questionText,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctAnswer
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    private static function publishToListening($draft, $questionData, $options)
    {
        global $conn;

        // Ensure we have a valid audio_listening row to attach this question to.
        $idAudio = self::ensureListeningAudioId($questionData);
         
        $sql = "INSERT INTO soal_listening (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        // Assign all values to local variables (required for bind_param in PHP 8.2+)
        $questionText = (string) ($questionData['question_text'] ?? '');
        $optionA = (string) ($options['A'] ?? '');
        $optionB = (string) ($options['B'] ?? '');
         $optionC = (string) ($options['C'] ?? '');
         $optionD = (string) ($options['D'] ?? '');
         $correctAnswer = (string) ($questionData['correct_answer'] ?? '');

         $stmt = $conn->prepare($sql);
         $stmt->bind_param(
             "issssss",
             $idAudio,
            $questionText,
            $optionA,
            $optionB,
            $optionC,
            $optionD,
            $correctAnswer
        );
        $stmt->execute();

        return $conn->insert_id;
    }

    /**
     * Ensure there is at least one teks_bacaan row and return its id.
     * This avoids hard-coding id_teks=1 which may not exist in a fresh DB.
     */
    private static function ensureReadingPassageId(array $questionData): int
    {
        global $conn;

        $columns = self::getTableColumns('teks_bacaan');
        if (empty($columns)) {
            // Last resort fallback: keep previous behavior.
            return 1;
        }

        // Determine primary key column defensively.
        $idCol = in_array('id_teks', $columns, true) ? 'id_teks' : (in_array('id', $columns, true) ? 'id' : 'id_teks');

        // Prefer explicitly selected passage id when present and valid.
        $preferredId = self::getPreferredIdFromQuestionData($questionData, ['passage_id', 'id_teks']);
        if ($preferredId > 0 && self::rowExists('teks_bacaan', $idCol, $preferredId)) {
            return $preferredId;
        }

        // Prefer first existing row.
        $res = $conn->query('SELECT `' . $idCol . '` AS id_value FROM teks_bacaan ORDER BY `' . $idCol . '` ASC LIMIT 1');
        if ($res && $row = $res->fetch_assoc()) {
            $idVal = (int) ($row['id_value'] ?? 0);
            if ($idVal > 0) {
                return $idVal;
            }
        }

        $judul = 'AI Passage (Auto)';
        $isi = (string) ($questionData['passage_text'] ?? '');
        if ($isi === '') {
            $isi = 'Auto-created passage for AI-published reading questions.';
        }
        $difficulty = 'medium';
        $topik = 'ai';

        $insertCols = [];
        $placeholders = [];
        $values = [];
        $types = '';

        if (in_array('judul', $columns, true)) {
            $insertCols[] = 'judul';
            $placeholders[] = '?';
            $values[] = $judul;
            $types .= 's';
        }

        if (in_array('isi_teks', $columns, true)) {
            $insertCols[] = 'isi_teks';
            $placeholders[] = '?';
            $values[] = $isi;
            $types .= 's';
        }

        if (in_array('topik', $columns, true)) {
            $insertCols[] = 'topik';
            $placeholders[] = '?';
            $values[] = $topik;
            $types .= 's';
        }

        if (in_array('difficulty', $columns, true)) {
            $insertCols[] = 'difficulty';
            $placeholders[] = '?';
            $values[] = $difficulty;
            $types .= 's';
        }

        if (empty($insertCols)) {
            return 1;
        }

        $sql = 'INSERT INTO teks_bacaan (' . implode(',', $insertCols) . ') VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return 1;
        }

        $stmt->bind_param($types, ...$values);
        $stmt->execute();

        $newId = (int) $conn->insert_id;
        return $newId > 0 ? $newId : 1;
    }

    /**
     * Ensure there is at least one audio_listening row and return its id.
     * This avoids hard-coding id_audio=1 which may not exist in a fresh DB.
     */
    private static function ensureListeningAudioId(array $questionData): int
    {
        global $conn;

        $columns = self::getTableColumns('audio_listening');
        if (empty($columns)) {
            return 1;
        }

        // Determine primary key column defensively.
        $idCol = in_array('id_audio', $columns, true) ? 'id_audio' : (in_array('id', $columns, true) ? 'id' : 'id_audio');

        // Prefer explicitly selected audio id when present and valid.
        $preferredId = self::getPreferredIdFromQuestionData($questionData, ['audio_id', 'id_audio']);
        if ($preferredId > 0 && self::rowExists('audio_listening', $idCol, $preferredId)) {
            return $preferredId;
        }

        // Prefer first existing row.
        $res = $conn->query('SELECT `' . $idCol . '` AS id_value FROM audio_listening ORDER BY `' . $idCol . '` ASC LIMIT 1');
        if ($res && $row = $res->fetch_assoc()) {
            $idVal = (int) ($row['id_value'] ?? 0);
            if ($idVal > 0) {
                return $idVal;
            }
        }

        $judul = 'AI Audio (Auto)';
        $tipePart = 'A';
        $filePath = '';
        $transcript = (string) ($questionData['audio_script'] ?? '');
        if ($transcript === '') {
            $transcript = 'Auto-created audio transcript for AI-published listening questions.';
        }

        $insertCols = [];
        $placeholders = [];
        $values = [];
        $types = '';

        if (in_array('judul', $columns, true)) {
            $insertCols[] = 'judul';
            $placeholders[] = '?';
            $values[] = $judul;
            $types .= 's';
        }

        if (in_array('tipe_part', $columns, true)) {
            $insertCols[] = 'tipe_part';
            $placeholders[] = '?';
            $values[] = $tipePart;
            $types .= 's';
        }

        if (in_array('file_path', $columns, true)) {
            $insertCols[] = 'file_path';
            $placeholders[] = '?';
            $values[] = $filePath;
            $types .= 's';
        }

        if (in_array('transcript', $columns, true)) {
            $insertCols[] = 'transcript';
            $placeholders[] = '?';
            $values[] = $transcript;
            $types .= 's';
        }

        if (empty($insertCols)) {
            return 1;
        }

        $sql = 'INSERT INTO audio_listening (' . implode(',', $insertCols) . ') VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return 1;
        }

        $stmt->bind_param($types, ...$values);
        $stmt->execute();

        $newId = (int) $conn->insert_id;
        return $newId > 0 ? $newId : 1;
    }

    /**
     * Return list of column names for a given table in the current DB.
     */
    private static function getTableColumns(string $tableName): array
    {
        global $conn;

        $sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('s', $tableName);
        $stmt->execute();
        $res = $stmt->get_result();
        $cols = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                if (isset($row['COLUMN_NAME'])) {
                    $cols[] = $row['COLUMN_NAME'];
                }
            }
        }
        $stmt->close();
        return $cols;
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
            $row['question_data'] = $row['question_data'] ? json_decode($row['question_data'], true) : null;
            $row['quality_scores'] = $row['quality_scores'] ? json_decode($row['quality_scores'], true) : null;
            $row['validation_result'] = $row['validation_result'] ? json_decode($row['validation_result'], true) : null;

            // Compatibility for existing UI: expose question_text.
            if (!isset($row['question_text']) && isset($row['question_data']['question_text'])) {
                $row['question_text'] = $row['question_data']['question_text'];
            }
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
     * Bulk approve drafts
     * Only approves drafts that are currently 'pending'.
     * 
     * @param array $draftIds List of draft IDs to approve
     * @return array {updated: int, skipped: int}
     */
    public static function bulkApproveDrafts(array $draftIds): array
    {
        global $conn;
        
        if (empty($draftIds)) {
            return ['updated' => 0, 'skipped' => 0];
        }
        
        // Sanitize IDs
        $ids = array_map('intval', $draftIds);
        $ids = array_filter($ids, function($id) { return $id > 0; });
        
        if (empty($ids)) {
            return ['updated' => 0, 'skipped' => 0];
        }
        
        $idList = implode(',', $ids);
        
        // Count how many are pending (potential updates)
        $sqlCount = "SELECT COUNT(*) as cnt FROM ai_question_drafts WHERE id IN ($idList) AND status = 'pending'";
        $res = $conn->query($sqlCount);
        $row = $res->fetch_assoc();
        $pendingCount = (int)($row['cnt'] ?? 0);
        
        // Perform update
        $sqlUpdate = "UPDATE ai_question_drafts SET status = 'approved', updated_at = CURRENT_TIMESTAMP WHERE id IN ($idList) AND status = 'pending'";
        $conn->query($sqlUpdate);
        $affected = $conn->affected_rows;
        
        return [
            'updated' => $affected,
            'skipped' => count($ids) - $affected
        ];
    }

     /**
      * Bulk delete drafts.
      *
      * Safety rule: NEVER delete drafts with status='published'.
      * For published drafts, return per-id failure: "Draft is published; unpublish first".
      *
      * @param array $draftIds List of draft IDs to delete
     * @return array {deleted:int, failed:int, results:array<int,array{id:int,success:bool,error?:string}>}
     */
    public static function bulkDeleteDrafts(array $draftIds): array
    {
        global $conn;

        $results = [];
        $deleted = 0;
        $failed = 0;

        if (empty($draftIds)) {
            return ['deleted' => 0, 'failed' => 0, 'results' => []];
        }

        // Validate/sanitize IDs (positive ints, unique, max 200)
        $ids = array_map('intval', $draftIds);
        $ids = array_filter($ids, function ($id) {
            return $id > 0;
        });
        $ids = array_values(array_unique($ids));

        if (empty($ids)) {
            return ['deleted' => 0, 'failed' => 0, 'results' => []];
        }

        if (count($ids) > 200) {
            throw new Exception('Batch size limit exceeded (max 200)');
        }

        // Prepared delete statement (includes defensive published block)
        $stmtDel = $conn->prepare("DELETE FROM ai_question_drafts WHERE id = ? AND status <> 'published'");
        if (!$stmtDel) {
            throw new Exception('Failed to prepare bulk delete statement');
        }

        foreach ($ids as $draftId) {
            try {
                $draft = self::getDraftById((int)$draftId);
                if (!$draft) {
                    $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft not found'];
                    $failed++;
                    continue;
                }

                if (($draft['status'] ?? '') === 'published') {
                    $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft is published; unpublish first'];
                    $failed++;
                    continue;
                }

                $idVar = (int)$draftId;
                $stmtDel->bind_param('i', $idVar);
                if (!$stmtDel->execute()) {
                    throw new Exception('Database delete failed');
                }

                $affected = (int)$stmtDel->affected_rows;
                if ($affected !== 1) {
                    // Race condition guard: if it became published between checks, return published-specific message.
                    $draft2 = self::getDraftById((int)$draftId);
                    if ($draft2 && ($draft2['status'] ?? '') === 'published') {
                        $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft is published; unpublish first'];
                        $failed++;
                        continue;
                    }
                    if (!$draft2) {
                        $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft not found'];
                        $failed++;
                        continue;
                    }
                    $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft could not be deleted'];
                    $failed++;
                    continue;
                }

                $results[] = ['id' => (int)$draftId, 'success' => true];
                $deleted++;
            } catch (Exception $e) {
                $results[] = ['id' => (int)$draftId, 'success' => false, 'error' => 'Draft could not be deleted'];
                $failed++;
            }
        }

        $stmtDel->close();

        return ['deleted' => $deleted, 'failed' => $failed, 'results' => $results];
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

    /**
     * Unpublish a published question and restore draft to approved status.
     * 
     * Safely removes the question from production table and reverts the draft.
     * Uses allowlisted table validation and prepared statements for safety.
     * 
     * @param int $draftId The draft ID (must be published)
     * @return bool True on success
     * @throws Exception If draft not found, not published, missing/invalid metadata, or delete fails
     */
    public static function unpublishQuestion(int $draftId): bool
    {
        global $conn;

        if ($draftId <= 0) {
            throw new Exception("Invalid draft ID: {$draftId}");
        }

        // Load draft (require published status)
        $stmt = $conn->prepare("SELECT * FROM ai_question_drafts WHERE id = ? AND status = 'published'");
        if (!$stmt) {
            throw new Exception("Failed to prepare draft lookup statement");
        }
        $stmt->bind_param("i", $draftId);
        $stmt->execute();
        $result = $stmt->get_result();
        $draft = $result->fetch_assoc();
        $stmt->close();

        if (!$draft) {
            throw new Exception("Draft not found or not in published status (id={$draftId})");
        }

        // Decode question_data JSON
        $questionData = json_decode($draft['question_data'] ?? '{}', true);
        if (!is_array($questionData)) {
            throw new Exception("Invalid or missing question_data JSON in draft");
        }

        // Extract _published metadata
        $published = $questionData['_published'] ?? null;
        if (!is_array($published)) {
            throw new Exception("Missing _published metadata in question_data");
        }

        // Validate and extract production_table
        $productionTable = $published['production_table'] ?? null;
        if (!is_string($productionTable) || trim($productionTable) === '') {
            throw new Exception("Missing or invalid production_table in _published metadata");
        }

        // Validate production_table against allowlist
        $allowedTables = [
            'soal_structure',
            'soal_reading',
            'soal_listening',
        ];
        if (!in_array($productionTable, $allowedTables, true)) {
            throw new Exception("Invalid production_table: {$productionTable}");
        }

        // Validate and extract production_id
        $productionId = (int)($published['production_id'] ?? 0);
        if ($productionId <= 0) {
            throw new Exception("Invalid or missing production_id in _published metadata");
        }

        // Delete the production row using prepared statement
        // Primary key column is 'id_soal' in all production tables (confirmed from AntiPlagiarismHelper)
        $deleteStmt = $conn->prepare("DELETE FROM `{$productionTable}` WHERE id_soal = ?");
        if (!$deleteStmt) {
            throw new Exception("Failed to prepare delete statement for {$productionTable}");
        }
        $deleteStmt->bind_param("i", $productionId);
        if (!$deleteStmt->execute()) {
            $deleteStmt->close();
            throw new Exception("Failed to delete from production table {$productionTable}: " . $conn->error);
        }

        // Verify deletion affected exactly 1 row
        $affectedRows = $conn->affected_rows;
        $deleteStmt->close();

        if ($affectedRows === 0) {
            throw new Exception("Production row not found or already deleted (table={$productionTable}, id_soal={$productionId})");
        }

        if ($affectedRows !== 1) {
            throw new Exception("Unexpected delete result: {$affectedRows} rows affected (expected 1)");
        }

        // Update question_data to include unpublished_at timestamp
        $unpublishedAt = date('Y-m-d H:i:s');
        $questionData['_published']['unpublished_at'] = $unpublishedAt;
        $updatedQuestionJson = json_encode($questionData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Update draft: revert to approved status, clear published_at, update question_data
        $updateStmt = $conn->prepare(
            "UPDATE ai_question_drafts SET status = 'approved', published_at = NULL, question_data = ? WHERE id = ?"
        );
        if (!$updateStmt) {
            throw new Exception("Failed to prepare draft update statement");
        }
        $updateStmt->bind_param("si", $updatedQuestionJson, $draftId);
        if (!$updateStmt->execute()) {
            $updateStmt->close();
            throw new Exception("Failed to update draft status: " . $conn->error);
        }
        $updateStmt->close();

        return true;
    }
}
