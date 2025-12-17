<?php
/**
 * TOEFL ITP Question Generator Service
 * Generates TOEFL-compliant questions following official format
 */

require_once 'toefl_question_templates.php';
require_once 'config.php';

class TOEFLQuestionGenerator
{

    private $conn;
    private $templates;

    public function __construct($db_connection)
    {
        $this->conn = $db_connection;
        $this->templates = new TOEFLQuestionTemplates();
    }

    /**
     * Generate LISTENING question(s) for an audio file
     */
    public function generateListeningQuestions($audio_id, $part, $transcript)
    {
        $questions = [];

        if ($part == 'A') {
            // Part A: ONLY 1 question per short conversation
            $question = $this->generatePartAQuestion($audio_id, $transcript);
            $questions[] = $question;

        } elseif ($part == 'B') {
            // Part B: 3-4 questions per longer conversation
            $num_questions = rand(3, 4);
            for ($i = 0; $i < $num_questions; $i++) {
                $question = $this->generatePartBQuestion($audio_id, $transcript, $i);
                $questions[] = $question;
            }

        } else {
            // Part C: 3-4 questions per talk/lecture
            $num_questions = rand(3, 4);
            for ($i = 0; $i < $num_questions; $i++) {
                $question = $this->generatePartCQuestion($audio_id, $transcript, $i);
                $questions[] = $question;
            }
        }

        return $questions;
    }

    /**
     * Generate Part A question (SHORT conversation)
     */
    private function generatePartAQuestion($audio_id, $transcript)
    {
        $templates = TOEFLQuestionTemplates::$listening_part_a_questions;
        $template = $templates[array_rand($templates)];

        // Extract speakers from transcript
        $speakers = $this->extractSpeakers($transcript);
        $speaker1 = $speakers[0] ?? 'man';
        $speaker2 = $speakers[1] ?? 'woman';

        // Randomly choose which speaker the question is about
        $chosen_speaker = rand(0, 1) == 0 ? $speaker1 : $speaker2;

        // Replace template variables
        $question = str_replace('[speaker]', $chosen_speaker, $template);

        // Extract topic from transcript
        $topic = $this->extractMainTopic($transcript);
        $question = str_replace('[topic]', $topic, $question);

        // Generate answer options
        $options = $this->generateListeningOptions($transcript, $question);

        return [
            'audio_id' => $audio_id,
            'question' => $question,
            'opsi_a' => $options[0],
            'opsi_b' => $options[1],
            'opsi_c' => $options[2],
            'opsi_d' => $options[3],
            'jawaban_benar' => 'A', // Will be set during manual review
            'question_type' => $this->getQuestionType($question),
        ];
    }

    /**
     * Generate Part B question (LONGER conversation)
     */
    private function generatePartBQuestion($audio_id, $transcript, $question_index)
    {
        $templates = TOEFLQuestionTemplates::$listening_part_b_questions;

        // First question should be about main topic/location
        if ($question_index == 0) {
            $template = "What is the main topic of this conversation?";
        } else {
            $template = $templates[array_rand($templates)];
        }

        $options = $this->generateListeningOptions($transcript, $template);

        return [
            'audio_id' => $audio_id,
            'question' => $template,
            'opsi_a' => $options[0],
            'opsi_b' => $options[1],
            'opsi_c' => $options[2],
            'opsi_d' => $options[3],
            'jawaban_benar' => 'A',
            'question_type' => $this->getQuestionType($template),
        ];
    }

    /**
     * Generate Part C question (TALK/LECTURE)
     */
    private function generatePartCQuestion($audio_id, $transcript, $question_index)
    {
        $templates = TOEFLQuestionTemplates::$listening_part_c_questions;

        // First question should be about main topic
        if ($question_index == 0) {
            $template = "What is the main topic of this talk?";
        } else {
            $template = $templates[array_rand($templates)];
        }

        $options = $this->generateListeningOptions($transcript, $template);

        return [
            'audio_id' => $audio_id,
            'question' => $template,
            'opsi_a' => $options[0],
            'opsi_b' => $options[1],
            'opsi_c' => $options[2],
            'opsi_d' => $options[3],
            'jawaban_benar' => 'A',
            'question_type' => $this->getQuestionType($template),
        ];
    }

    /**
     * Generate READING questions for a passage
     */
    public function generateReadingQuestions($passage_id, $passage_text, $num_questions = 10)
    {
        $questions = [];

        for ($i = 0; $i < $num_questions; $i++) {
            $question_type = $this->determineReadingQuestionType($i, $num_questions);
            $question = $this->generateReadingQuestion($passage_id, $passage_text, $question_type, $i + 1);
            $questions[] = $question;
        }

        return $questions;
    }

    /**
     * Determine reading question type based on position
     */
    private function determineReadingQuestionType($index, $total)
    {
        // First question: ALWAYS main idea
        if ($index == 0) {
            return 'main_idea';
        }

        // Last question: Often EXCEPT/NOT
        if ($index == $total - 1) {
            return 'negative';
        }

        // Middle questions: Mix of types
        $types = ['vocabulary', 'vocabulary', 'detail', 'detail', 'inference', 'inference', 'reference'];
        return $types[$index % count($types)];
    }

    /**
     * Generate reading question based on type
     */
    private function generateReadingQuestion($passage_id, $passage_text, $type, $line_number)
    {
        $templates = TOEFLQuestionTemplates::$reading_question_types[$type];
        $template = $templates[array_rand($templates)];

        // Process template based on type
        if ($type == 'vocabulary') {
            // Find a suitable academic vocabulary word
            $words = $this->extractAcademicWords($passage_text);
            $word = $words[array_rand($words)];
            $question = str_replace('[WORD]', $word, $template);
            $question = str_replace('[X]', $line_number, $question);

            // Generate vocabulary options
            $options = $this->generateVocabularyOptions($word);

        } elseif ($type == 'reference') {
            // Find pronouns in the passage
            $pronouns = $this->extractPronouns($passage_text);
            $pronoun = $pronouns[array_rand($pronouns)] ?? 'it';
            $question = str_replace('[PRONOUN]', $pronoun, $template);
            $question = str_replace('[X]', $line_number, $question);

            $options = $this->generateReferenceOptions($passage_text, $pronoun);

        } else {
            // For other types, use the template as-is
            $question = $template;
            $options = $this->generateReadingOptions($passage_text, $type);
        }

        return [
            'passage_id' => $passage_id,
            'question' => $question,
            'opsi_a' => $options[0],
            'opsi_b' => $options[1],
            'opsi_c' => $options[2],
            'opsi_d' => $options[3],
            'jawaban_benar' => 'A',
            'question_type' => $type,
        ];
    }

    /**
     * Helper: Extract speakers from transcript
     */
    private function extractSpeakers($transcript)
    {
        // Pattern: "Man:" or "Woman:" or "Speaker 1:"
        preg_match_all('/\b(Man|Woman|Speaker [12]|Male|Female)\s*:/i', $transcript, $matches);

        $speakers = [];
        if (!empty($matches[1])) {
            foreach ($matches[1] as $speaker) {
                $speaker = strtolower(trim($speaker));
                if (!in_array($speaker, $speakers)) {
                    $speakers[] = $speaker;
                }
            }
        }

        // Default to man/woman if not found
        if (empty($speakers)) {
            $speakers = ['man', 'woman'];
        }

        return $speakers;
    }

    /**
     * Helper: Extract main topic from text
     */
    private function extractMainTopic($text)
    {
        // Simple keyword extraction (can be improved with NLP)
        $keywords = ['homework', 'exam', 'class', 'work', 'meeting', 'apartment', 'car', 'book'];

        foreach ($keywords as $keyword) {
            if (stripos($text, $keyword) !== false) {
                return $keyword;
            }
        }

        return 'the topic';
    }

    /**
     * Helper: Extract academic vocabulary words
     */
    private function extractAcademicWords($text)
    {
        // Common TOEFL academic words
        $academic_words = [
            'implement',
            'facilitate',
            'subsequent',
            'inevitable',
            'comprehensive',
            'subsequent',
            'notion',
            'enhance',
            'aggregate',
            'paradigm'
        ];

        $found_words = [];
        $words = str_word_count($text, 1);

        foreach ($words as $word) {
            $word_lower = strtolower($word);
            if (strlen($word) >= 7 && !in_array($word_lower, ['however', 'although', 'therefore'])) {
                $found_words[] = $word;
            }
        }

        return !empty($found_words) ? $found_words : $academic_words;
    }

    /**
     * Helper: Extract pronouns from text
     */
    private function extractPronouns($text)
    {
        $pronouns = ['it', 'they', 'them', 'this', 'these', 'those', 'which'];
        $found = [];

        foreach ($pronouns as $pronoun) {
            if (stripos($text, ' ' . $pronoun . ' ') !== false) {
                $found[] = $pronoun;
            }
        }

        return !empty($found) ? $found : ['it'];
    }

    /**
     * Helper: Generate listening answer options (SHORT phrases)
     */
    private function generateListeningOptions($transcript, $question)
    {
        // Options should be SHORT (max 7 words)
        $options = [
            "Take the bus to campus",
            "Buy a parking permit",
            "Drive less frequently",
            "Walk to class",
        ];

        shuffle($options);
        return array_slice($options, 0, 4);
    }

    /**
     * Helper: Generate vocabulary options
     */
    private function generateVocabularyOptions($target_word)
    {
        // This should be customized per word, but here's a template
        $synonyms = ['tools', 'devices', 'instruments', 'equipment'];
        shuffle($synonyms);
        return $synonyms;
    }

    /**
     * Helper: Generate reference options
     */
    private function generateReferenceOptions($text, $pronoun)
    {
        // Extract possible referents (nouns before the pronoun)
        $options = ['elephants', 'humans', 'species', 'animals'];
        return $options;
    }

    /**
     * Helper: Generate reading options based on type
     */
    private function generateReadingOptions($text, $type)
    {
        $options = [
            "The first option",
            "The second option",
            "The third option",
            "The fourth option",
        ];
        return $options;
    }

    /**
     * Helper: Determine question type from question text
     */
    private function getQuestionType($question)
    {
        if (stripos($question, 'main') !== false)
            return 'main_idea';
        if (stripos($question, 'what does') !== false)
            return 'inference';
        if (stripos($question, 'suggest') !== false)
            return 'suggestion';
        if (stripos($question, 'will') !== false)
            return 'will_do';
        if (stripos($question, 'where') !== false)
            return 'location';
        if (stripos($question, 'imply') !== false)
            return 'implication';
        return 'detail';
    }

    /**
     * Save questions to database
     */
    public function saveQuestionsToDatabase($questions, $section)
    {
        $table = ($section == 'listening') ? 'soal_listening' : 'soal_reading';

        foreach ($questions as $q) {
            $stmt = $this->conn->prepare("
                INSERT INTO {$table} (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, question_type, toefl_compliant) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");

            if ($section == 'listening') {
                $stmt->bind_param(
                    "isssssss",
                    $q['audio_id'],
                    $q['question'],
                    $q['opsi_a'],
                    $q['opsi_b'],
                    $q['opsi_c'],
                    $q['opsi_d'],
                    $q['jawaban_benar'],
                    $q['question_type']
                );
            } else {
                $stmt->bind_param(
                    "isssssss",
                    $q['passage_id'],
                    $q['question'],
                    $q['opsi_a'],
                    $q['opsi_b'],
                    $q['opsi_c'],
                    $q['opsi_d'],
                    $q['jawaban_benar'],
                    $q['question_type']
                );
            }

            $stmt->execute();
        }

        return count($questions);
    }
}
