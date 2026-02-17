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

        // Update draft status
        $stmt = $conn->prepare("UPDATE ai_question_drafts SET status = 'published', published_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $draftId);
        $stmt->execute();

        return $insertId;
    }

    private static function publishToStructure($draft, $questionData, $options)
    {
        global $conn;

        $sql = "INSERT INTO soal_structure (part, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssss",
            $draft['part'],
            $questionData['question_text'] ?? '',
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $questionData['correct_answer'] ?? ''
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
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssss",
            $idTeks,
            $questionData['question_text'] ?? '',
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $questionData['correct_answer'] ?? ''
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
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssss",
            $idAudio,
            $questionData['question_text'] ?? '',
            $options['A'],
            $options['B'],
            $options['C'],
            $options['D'],
            $questionData['correct_answer'] ?? ''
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

        $res = $conn->query('SELECT id_teks FROM teks_bacaan ORDER BY id_teks ASC LIMIT 1');
        if ($res && $row = $res->fetch_assoc()) {
            return (int) ($row['id_teks'] ?? 0);
        }

        $columns = self::getTableColumns('teks_bacaan');
        if (empty($columns)) {
            // Last resort fallback: keep previous behavior.
            return 1;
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

        $res = $conn->query('SELECT id_audio FROM audio_listening ORDER BY id_audio ASC LIMIT 1');
        if ($res && $row = $res->fetch_assoc()) {
            return (int) ($row['id_audio'] ?? 0);
        }

        $columns = self::getTableColumns('audio_listening');
        if (empty($columns)) {
            return 1;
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
