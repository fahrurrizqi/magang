<?php
/**
 * Reference Questions Seeder (CLI or Web)
 *
 * Run via CLI:
 *   php migrations/seed_reference_questions.php
 *
 * Run via Web:
 *   http://localhost/migrations/seed_reference_questions.php
 *
 * Notes:
 * - Inserts ORIGINAL example questions (not from copyrighted tests).
 * - Idempotent: uses INSERT IGNORE with unique key (test_source, section, part, question_number).
 */

declare(strict_types=1);

$isCli = PHP_SAPI === 'cli';
$isWeb = !$isCli;

// In web context: avoid any accidental output before headers/session.
if ($isWeb) {
    // Prevent "headers already sent" from whitespace/BOM.
    if (!ob_get_level()) {
        ob_start();
    }

    // Make failures observable even if display_errors is off.
    set_exception_handler(static function (Throwable $e): void {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Unhandled exception: " . $e->getMessage() . "\n\n";
        echo $e->getFile() . ':' . $e->getLine() . "\n";
        echo $e->getTraceAsString() . "\n";
        exit(1);
    });

    register_shutdown_function(static function (): void {
        $err = error_get_last();
        if ($err === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array((int) ($err['type'] ?? 0), $fatalTypes, true)) {
            return;
        }

        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Fatal error: " . ($err['message'] ?? 'unknown') . "\n";
        echo ($err['file'] ?? '') . ':' . (string) ($err['line'] ?? '') . "\n";
    });
}

// Web access should be admin-only (CLI remains unrestricted).
if ($isWeb) {
    session_start();
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Access denied. Please log in as admin first.";
        exit(1);
    }
}

// Enable ANSI colors on Windows terminals when possible.
if ($isCli && function_exists('sapi_windows_vt100_support')) {
    @sapi_windows_vt100_support(STDOUT, true);
}

// Colors for CLI
const GREEN = "\033[32m";
const RED = "\033[31m";
const YELLOW = "\033[33m";
const CYAN = "\033[36m";
const RESET = "\033[0m";

$useColor = $isCli && !in_array('--no-color', $argv ?? [], true);
$outputLog = [];

function out(string $msg, string $color = RESET): void
{
    global $useColor, $isCli, $outputLog;
    $outputLog[] = ['msg' => $msg, 'color' => $color];
    if ($isCli) {
        if ($useColor) {
            echo $color . $msg . RESET . PHP_EOL;
        } else {
            echo $msg . PHP_EOL;
        }
    }
}

// Web output header
if ($isWeb) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Seed Reference Questions</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<style>.log-green{color:#198754}.log-red{color:#dc3545}.log-yellow{color:#ffc107}.log-cyan{color:#0dcaf0}</style>';
    echo '</head><body class="container py-4"><h1>Reference Questions Seeder</h1><pre id="log">';
}

require_once __DIR__ . '/../includes/config.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    out('[ERROR] Database connection ($conn) not available from includes/config.php', RED);
    exit(1);
}

// Create table if not exists (kept in-sync with migrations/create_reference_questions.sql)
$createSql = <<<SQL
CREATE TABLE IF NOT EXISTS reference_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_source VARCHAR(50) NOT NULL COMMENT 'practice_test_a or practice_test_b',
    section ENUM('listening', 'structure', 'reading') NOT NULL,
    part ENUM('a', 'b', 'c', 'structure', 'written_expression') NOT NULL,
    question_number INT NOT NULL,
    question_text TEXT NOT NULL,
    options JSON DEFAULT NULL COMMENT '{"A": "...", "B": "...", "C": "...", "D": "..."}',
    correct_answer CHAR(1) NOT NULL,
    passage_text TEXT DEFAULT NULL COMMENT 'For reading passages or context',
    audio_script TEXT DEFAULT NULL COMMENT 'For listening scripts',
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    skill_taxonomy VARCHAR(100) DEFAULT NULL COMMENT 'Grammar point or skill tested',
    explanation TEXT DEFAULT NULL COMMENT 'Explanation for correct answer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_section_part (section, part),
    INDEX idx_test_source (test_source),
    INDEX idx_difficulty (difficulty_level),
    UNIQUE KEY uk_test_question (test_source, section, part, question_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reference questions from PDF for AI generation';
SQL;

out('[1/3] Ensuring table exists: reference_questions', CYAN);
if (!$conn->query($createSql)) {
    out('[ERROR] Failed to create/verify table: ' . $conn->error, RED);
    exit(1);
}
out('[OK] Table ready', GREEN);

$TEST_SOURCE = 'reference_examples';

// ----------------------------
// ORIGINAL REFERENCE QUESTIONS
// ----------------------------

// Structure (15) — sentence completion
$structureQuestions = [
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 1,
        'question_text' => '_____ of renewable energy technologies has accelerated over the past decade.',
        'options' => ['A' => 'To adopt', 'B' => 'Adoption', 'C' => 'Adopted', 'D' => 'Adopting'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'noun_phrase_subject'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 2,
        'question_text' => 'The editor insisted _____ the abstract be shortened before publication.',
        'options' => ['A' => 'what', 'B' => 'that', 'C' => 'which', 'D' => 'whether'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'noun_clause_that'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 3,
        'question_text' => 'The conference room _____ we met last week has been renovated.',
        'options' => ['A' => 'where', 'B' => 'who', 'C' => 'what', 'D' => 'whose'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'relative_clause_where'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 4,
        'question_text' => 'The final results _____ to the committee before the budget was approved.',
        'options' => ['A' => 'presented', 'B' => 'were presented', 'C' => 'presenting', 'D' => 'have present'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'passive_voice'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 5,
        'question_text' => 'The topic is complex, _____ the lecturer explained it with clear examples.',
        'options' => ['A' => 'yet', 'B' => 'because', 'C' => 'unless', 'D' => 'so that'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'conjunction_contrast'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 6,
        'question_text' => '_____ along the river, the path becomes shaded by tall trees.',
        'options' => ['A' => 'Walking', 'B' => 'Walked', 'C' => 'To walk', 'D' => 'Walk'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'participle_phrase'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 7,
        'question_text' => 'This calculator is almost _____ as the one used in the statistics lab.',
        'options' => ['A' => 'as accurate', 'B' => 'so accurate', 'C' => 'accurate', 'D' => 'more accurate'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'comparison_as_as'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 8,
        'question_text' => '_____ a quiet place to study on campus, the top floor of the library is a good choice.',
        'options' => ['A' => 'There is', 'B' => 'There being', 'C' => 'There are', 'D' => 'It is'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'existential_there'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 9,
        'question_text' => 'The samples were stored _____ a sealed container to avoid contamination.',
        'options' => ['A' => 'in', 'B' => 'at', 'C' => 'on', 'D' => 'by'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'preposition_phrase'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 10,
        'question_text' => 'Only after the repairs were completed _____ reopen to the public.',
        'options' => ['A' => 'the museum could', 'B' => 'could the museum', 'C' => 'the museum can', 'D' => 'can the museum'],
        'correct_answer' => 'B',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'inversion_only_after'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 11,
        'question_text' => 'The instructor encouraged the class _____ questions during the review session.',
        'options' => ['A' => 'ask', 'B' => 'to ask', 'C' => 'asking', 'D' => 'to asking'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'infinitive_after_verb'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 12,
        'question_text' => 'Students _____ for the internship must complete a brief interview.',
        'options' => ['A' => 'apply', 'B' => 'applying', 'C' => 'applied', 'D' => 'to apply'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'reduced_relative_clause'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 13,
        'question_text' => 'Neither the students nor the instructor _____ available to answer the question.',
        'options' => ['A' => 'are', 'B' => 'were', 'C' => 'is', 'D' => 'be'],
        'correct_answer' => 'C',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'subject_verb_agreement'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 14,
        'question_text' => 'If the temperature _____ below zero overnight, the water in the pipe will freeze.',
        'options' => ['A' => 'falls', 'B' => 'fell', 'C' => 'fallen', 'D' => 'is falling'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'verb_tense_first_conditional'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 15,
        'question_text' => 'Of all the options, online registration is the _____ convenient for most students.',
        'options' => ['A' => 'more', 'B' => 'most', 'C' => 'much', 'D' => 'very'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'superlative'
    ],
];

// Written Expression (15) — error identification (A/B/C/D). Options are the underlined segments.
$writtenExpressionQuestions = [
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 1,
        'question_text' => 'The workshop teaches students how to plan experiments, analyze results, and writing clear summaries.',
        'options' => ['A' => 'teaches students', 'B' => 'to plan experiments', 'C' => 'and writing clear summaries', 'D' => 'analyze results'],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'parallel_structure',
        'explanation' => 'The verbs in the list should be parallel: “to plan…, (to) analyze…, and (to) write…”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 2,
        'question_text' => 'Each of the reports on the shelf have been checked for formatting errors.',
        'options' => ['A' => 'Each of the reports', 'B' => 'on the shelf', 'C' => 'have been checked', 'D' => 'for formatting errors'],
        'correct_answer' => 'C',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'subject_verb_agreement',
        'explanation' => '“Each” is singular, so the verb should be “has been checked.”'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 3,
        'question_text' => 'The instructions were explained very clear to the new employees.',
        'options' => ['A' => 'were explained', 'B' => 'very', 'C' => 'clear', 'D' => 'to the new employees'],
        'correct_answer' => 'C',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'word_form',
        'explanation' => 'The adverb is needed: “explained very clearly.”'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 4,
        'question_text' => 'When the engineers presented the prototype to the managers, they asked for more time.',
        'options' => ['A' => 'presented the prototype', 'B' => 'to the managers', 'C' => 'they asked', 'D' => 'for more time'],
        'correct_answer' => 'C',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'pronoun_reference',
        'explanation' => '“They” is ambiguous (engineers or managers). Clarify the subject: “the managers asked…”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 5,
        'question_text' => 'An information about the schedule will be posted on the bulletin board.',
        'options' => ['A' => 'An information', 'B' => 'about the schedule', 'C' => 'will be posted', 'D' => 'on the bulletin board'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'article_usage',
        'explanation' => '“Information” is uncountable; use “Information … will be posted” or “A piece of information …”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 6,
        'question_text' => 'The museum is known of its collection of early maps.',
        'options' => ['A' => 'is known', 'B' => 'of its collection', 'C' => 'of early maps', 'D' => 'The museum'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'preposition_choice',
        'explanation' => 'The correct expression is “known for,” not “known of.”'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 7,
        'question_text' => 'By the time the meeting started, everyone arrives and took a seat.',
        'options' => ['A' => 'By the time', 'B' => 'started', 'C' => 'everyone arrives', 'D' => 'took a seat'],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'verb_tense',
        'explanation' => 'Use past perfect for the earlier action: “everyone had arrived.”'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 8,
        'question_text' => 'This solution is more simpler than the one we tried yesterday.',
        'options' => ['A' => 'more simpler', 'B' => 'than the one', 'C' => 'we tried', 'D' => 'yesterday'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'comparison',
        'explanation' => 'Do not use a double comparative. Say “simpler than…” or “more simple than…”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 9,
        'question_text' => 'Walking through the corridor, the paintings on the wall caught my attention.',
        'options' => ['A' => 'Walking through the corridor', 'B' => 'the paintings on the wall', 'C' => 'caught my attention', 'D' => 'on the wall'],
        'correct_answer' => 'A',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'dangling_modifier',
        'explanation' => 'The opening phrase should modify the subject. It should be “Walking through the corridor, I noticed…”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 10,
        'question_text' => 'The experiment was difficult, but therefore the results were inconsistent.',
        'options' => ['A' => 'was difficult', 'B' => 'but therefore', 'C' => 'the results were', 'D' => 'inconsistent'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'conjunction',
        'explanation' => 'Use one connector, not two. Write “therefore” (without “but”) or use “so/yet” appropriately.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 11,
        'question_text' => 'The reason the lab closed early is because the power was out.',
        'options' => ['A' => 'The reason', 'B' => 'closed early', 'C' => 'is because', 'D' => 'the power was out'],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'redundancy',
        'explanation' => 'Use “The reason … is that …” or “The lab closed early because …”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 12,
        'question_text' => 'The professor gave us an advise about choosing a topic for the presentation.',
        'options' => ['A' => 'gave us', 'B' => 'an advise', 'C' => 'about choosing a topic', 'D' => 'for the presentation'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'word_form',
        'explanation' => 'The noun is “advice” (uncountable). “Advise” is a verb.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 13,
        'question_text' => 'The student which won the award will present the project at the ceremony.',
        'options' => ['A' => 'The student', 'B' => 'which won the award', 'C' => 'will present the project', 'D' => 'at the ceremony'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'relative_pronoun',
        'explanation' => 'Use “who” for people: “The student who won the award…”.'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 14,
        'question_text' => 'There were much equipments in the storage room after the renovation.',
        'options' => ['A' => 'were much', 'B' => 'equipments', 'C' => 'in the storage room', 'D' => 'after the renovation'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'count_noncount',
        'explanation' => '“Equipment” is uncountable; it should not be plural (“equipment,” not “equipments”).'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 15,
        'question_text' => 'The team is responsible to organize the orientation for new students.',
        'options' => ['A' => 'is responsible', 'B' => 'to organize', 'C' => 'the orientation', 'D' => 'for new students'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'verb_preposition_pattern',
        'explanation' => 'The correct pattern is “responsible for + gerund”: “responsible for organizing …”.'
    ],
];

// Reading (10) — 2 short original passages, 5 questions each
$passage1 = <<<TEXT
Passage 1: Rooftop Gardens

In many cities, flat roofs are being converted into small gardens. At first, these gardens were promoted mainly for their visual appeal and for the extra insulation they provide to buildings. More recently, researchers have begun to ask whether rooftop gardens can also support urban biodiversity.

One study compared rooftops planted with a mix of native flowers to rooftops covered only with gravel. The planted roofs attracted far more insects, especially bees and small butterflies, during the spring and early summer. However, the researchers also noticed that insect activity dropped sharply during hot, dry weeks. After installing a simple drip-irrigation system, they observed that insects returned more consistently.

The study suggests that rooftop gardens can act like tiny “stepping stones” between parks and street trees. Even though each garden is small, a patchwork of many roofs may help insects move through a city and find food over a longer season.
TEXT;

$passage2 = <<<TEXT
Passage 2: Bright Fungi

Some forest floors glow faintly at night because certain fungi produce light. This glow is not bright enough to read by, but it can be seen in very dark places. For a long time, people assumed the light was simply a byproduct of the fungi’s chemistry, with no real purpose.

Biologists have proposed another possibility: the glow might attract insects. In laboratory experiments, small insects were more likely to land on glowing fungal samples than on non-glowing ones. If insects carry spores away on their bodies, a fungus could spread to new logs or leaf litter without relying only on wind.

Not all glowing fungi live in the same conditions, so the advantage may depend on the environment. In a dense forest, where wind is limited near the ground, attracting insects could be a useful strategy. In more open areas, the glow may matter less.
TEXT;

$readingQuestions = [
    // Passage 1 (Q1-5)
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 1,
        'question_text' => 'What is the main idea of Passage 1?',
        'options' => [
            'A' => 'Rooftop gardens are cheaper to build than city parks.',
            'B' => 'Rooftop gardens can support insects, especially when water is available.',
            'C' => 'Gravel rooftops keep buildings cooler than planted rooftops.',
            'D' => 'Most insects avoid cities because of tall buildings.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'passage_text' => $passage1,
        'skill_taxonomy' => 'main_idea'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 2,
        'question_text' => 'According to Passage 1, what change helped insects return during hot, dry weeks?',
        'options' => [
            'A' => 'Replacing native flowers with gravel',
            'B' => 'Installing drip irrigation',
            'C' => 'Removing nearby street trees',
            'D' => 'Painting the roofs a lighter color'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'passage_text' => $passage1,
        'skill_taxonomy' => 'detail'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 3,
        'question_text' => 'What can be inferred from Passage 1 about rooftop gardens during spring?',
        'options' => [
            'A' => 'They attract fewer insects than gravel rooftops.',
            'B' => 'They can provide food resources that some insects use.',
            'C' => 'They are too cold for insects to survive.',
            'D' => 'They prevent insects from reaching parks.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'passage_text' => $passage1,
        'skill_taxonomy' => 'inference'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 4,
        'question_text' => 'In Passage 1, the word “patchwork” is closest in meaning to',
        'options' => ['A' => 'a single large area', 'B' => 'a careful measurement', 'C' => 'a collection of many small parts', 'D' => 'a temporary problem'],
        'correct_answer' => 'C',
        'difficulty_level' => 'easy',
        'passage_text' => $passage1,
        'skill_taxonomy' => 'vocabulary_context'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 5,
        'question_text' => 'In Passage 1, the phrase “stepping stones” refers to rooftop gardens as',
        'options' => [
            'A' => 'places that help insects travel between green spaces',
            'B' => 'materials used to build roof structures',
            'C' => 'stones placed around flower beds',
            'D' => 'areas that block wind and rain'
        ],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'passage_text' => $passage1,
        'skill_taxonomy' => 'reference'
    ],

    // Passage 2 (Q6-10)
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 6,
        'question_text' => 'What is the primary purpose of Passage 2?',
        'options' => [
            'A' => 'To describe a possible reason why some fungi glow',
            'B' => 'To explain how to grow mushrooms at home',
            'C' => 'To argue that glowing fungi are dangerous to humans',
            'D' => 'To compare glowing fungi to glowing fish'
        ],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'passage_text' => $passage2,
        'skill_taxonomy' => 'main_idea'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 7,
        'question_text' => 'According to Passage 2, what did laboratory experiments show?',
        'options' => [
            'A' => 'Insects avoided glowing fungal samples.',
            'B' => 'Insects landed more often on glowing samples than on non-glowing ones.',
            'C' => 'Wind spread spores more effectively near the forest floor.',
            'D' => 'Glowing fungi were found only in open areas.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'passage_text' => $passage2,
        'skill_taxonomy' => 'detail'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 8,
        'question_text' => 'What can be inferred from Passage 2 about spore dispersal in dense forests?',
        'options' => [
            'A' => 'Wind may be less effective close to the ground.',
            'B' => 'Spores cannot survive on insects.',
            'C' => 'Glowing fungi cannot grow on logs.',
            'D' => 'Insects are rarely present at night.'
        ],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'passage_text' => $passage2,
        'skill_taxonomy' => 'inference'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 9,
        'question_text' => 'In Passage 2, the word “byproduct” is closest in meaning to',
        'options' => ['A' => 'a useful tool', 'B' => 'an unintended result', 'C' => 'a rare illness', 'D' => 'a strong attraction'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'passage_text' => $passage2,
        'skill_taxonomy' => 'vocabulary_context'
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 10,
        'question_text' => 'In Passage 2, the phrase “another possibility” refers to the idea that glowing fungi',
        'options' => [
            'A' => 'produce light to scare away predators',
            'B' => 'use light to attract insects that may spread spores',
            'C' => 'glow only when temperatures are below zero',
            'D' => 'are brighter in open areas because of sunlight'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'passage_text' => $passage2,
        'skill_taxonomy' => 'reference'
    ],
];

// Listening (10) — short dialogues with scripts
$listeningQuestions = [
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 1,
        'question_text' => 'What does the woman imply?',
        'options' => [
            'A' => 'The man should print the document later.',
            'B' => 'The printer is out of paper.',
            'C' => 'The man is at the wrong computer lab.',
            'D' => 'The document has already been printed.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'implication',
        'audio_script' => "(man) My file won't print. I clicked the button twice.\n(woman) It probably won't help if the tray is empty again."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 2,
        'question_text' => 'What does the man suggest the woman do?',
        'options' => [
            'A' => 'Email the professor the draft today.',
            'B' => 'Change the topic of the paper.',
            'C' => 'Visit the writing center for feedback.',
            'D' => 'Skip the assignment and focus on the exam.'
        ],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'suggestion',
        'audio_script' => "(woman) I'm not sure my introduction is strong enough.\n(man) Why not take it to the writing center? They're really good at helping with openings."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 3,
        'question_text' => 'What can be inferred about the lecture?',
        'options' => [
            'A' => 'It will be recorded and posted online.',
            'B' => 'It starts earlier than usual.',
            'C' => 'It has been cancelled.',
            'D' => 'It will be held in a different building.'
        ],
        'correct_answer' => 'D',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'inference',
        'audio_script' => "(man) Are we still meeting in Room 204 for the guest talk?\n(woman) No, the projector there is broken. They moved it to the science auditorium."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 4,
        'question_text' => 'What does the professor imply?',
        'options' => [
            'A' => 'The student should submit the assignment immediately.',
            'B' => 'The deadline cannot be extended.',
            'C' => 'The student should work with a partner.',
            'D' => 'The assignment is optional.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'implication',
        'audio_script' => "(student) Could I turn in the lab report on Monday instead of Friday?\n(professor) If I said yes, I'd have to say yes to everyone. That wouldn't be fair."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 5,
        'question_text' => 'What does the woman mean?',
        'options' => [
            'A' => 'She has already returned the book.',
            'B' => 'She will not need the book anymore.',
            'C' => 'The book cannot be renewed online.',
            'D' => 'The due date has passed.'
        ],
        'correct_answer' => 'D',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'implication',
        'audio_script' => "(man) Can I renew this book?\n(woman) You could have yesterday. Now it's already a day overdue."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 6,
        'question_text' => 'What does the man imply about the bus?',
        'options' => [
            'A' => 'It often arrives early.',
            'B' => 'It is usually crowded in the morning.',
            'C' => 'It is rarely on schedule.',
            'D' => 'It will not stop at the campus today.'
        ],
        'correct_answer' => 'C',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'implication',
        'audio_script' => "(woman) Do you think we'll make it on time if we take the 8:10 bus?\n(man) If it's actually the 8:10 bus today, we might."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 7,
        'question_text' => 'What does the woman suggest?',
        'options' => [
            'A' => 'The man should reserve a study room.',
            'B' => 'The man should call before visiting the office.',
            'C' => 'The man should change his major.',
            'D' => 'The man should drop the class.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'suggestion',
        'audio_script' => "(man) I'm going to stop by the advisor's office after lunch.\n(woman) You may want to check her schedule first—she's often in meetings on Tuesdays."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 8,
        'question_text' => 'What can be inferred about the student?',
        'options' => [
            'A' => 'He missed the quiz because he was sick.',
            'B' => 'He arrived after the quiz had begun.',
            'C' => 'He studied for the wrong subject.',
            'D' => 'He forgot to bring a pencil.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'inference',
        'audio_script' => "(student) Did I miss anything important?\n(instructor) Just the first ten minutes—and the quiz I collected at the start."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 9,
        'question_text' => 'What does the man suggest the woman do?',
        'options' => [
            'A' => 'Use a different password.',
            'B' => 'Ask the help desk to reset her account.',
            'C' => 'Buy a new laptop.',
            'D' => 'Wait until next week to log in.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'suggestion',
        'audio_script' => "(woman) I can't log into the course website, even though I'm sure my password is right.\n(man) Then it's probably locked. The help desk can unlock it in a minute."
    ],
    [
        'test_source' => $TEST_SOURCE,
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 10,
        'question_text' => 'What does the woman imply?',
        'options' => [
            'A' => 'She is disappointed that the café is closed.',
            'B' => 'She prefers to eat somewhere quieter.',
            'C' => 'The café is usually open later than this.',
            'D' => 'The café will reopen tomorrow morning.'
        ],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'implication',
        'audio_script' => "(man) Looks like the café is closed.\n(woman) That's strange—on weekdays it's normally open until nine."
    ],
];

// Combine all questions
$allQuestions = array_merge($structureQuestions, $writtenExpressionQuestions, $readingQuestions, $listeningQuestions);

// Basic validation (prevent silent bad inserts)
foreach ($allQuestions as $idx => $q) {
    $required = ['test_source', 'section', 'part', 'question_number', 'question_text', 'options', 'correct_answer'];
    foreach ($required as $key) {
        if (!array_key_exists($key, $q)) {
            out('[ERROR] Missing key ' . $key . ' for question index ' . $idx, RED);
            exit(1);
        }
    }
    foreach (['A', 'B', 'C', 'D'] as $letter) {
        if (!isset($q['options'][$letter])) {
            out('[ERROR] Options must include A/B/C/D for ' . $q['section'] . ' ' . $q['part'] . ' #' . $q['question_number'], RED);
            exit(1);
        }
    }
}

out('[2/3] Seeding ' . count($allQuestions) . ' reference questions (INSERT IGNORE)...', CYAN);

$insertSql = "INSERT IGNORE INTO reference_questions\n    (test_source, section, part, question_number, question_text, options, correct_answer, passage_text, audio_script, difficulty_level, skill_taxonomy, explanation)\n    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($insertSql);
if (!$stmt) {
    out('[ERROR] Failed to prepare INSERT: ' . $conn->error, RED);
    exit(1);
}

$inserted = 0;
$skipped = 0;
$failed = 0;

// Bind variables by reference (mysqli requirement)
$p_test_source = '';
$p_section = '';
$p_part = '';
$p_question_number = 0;
$p_question_text = '';
$p_options_json = '';
$p_correct_answer = '';
$p_passage_text = null;
$p_audio_script = null;
$p_difficulty_level = 'medium';
$p_skill_taxonomy = null;
$p_explanation = null;

if (!$stmt->bind_param(
    'sssissssssss',
    $p_test_source,
    $p_section,
    $p_part,
    $p_question_number,
    $p_question_text,
    $p_options_json,
    $p_correct_answer,
    $p_passage_text,
    $p_audio_script,
    $p_difficulty_level,
    $p_skill_taxonomy,
    $p_explanation
)) {
    out('[ERROR] Failed to bind params: ' . $stmt->error, RED);
    exit(1);
}

foreach ($allQuestions as $q) {
    $p_test_source = (string) $q['test_source'];
    $p_section = (string) $q['section'];
    $p_part = (string) $q['part'];
    $p_question_number = (int) $q['question_number'];
    $p_question_text = (string) $q['question_text'];
    $p_options_json = json_encode($q['options'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $p_correct_answer = (string) $q['correct_answer'];
    $p_passage_text = $q['passage_text'] ?? null;
    $p_audio_script = $q['audio_script'] ?? null;
    $p_difficulty_level = $q['difficulty_level'] ?? 'medium';
    $p_skill_taxonomy = $q['skill_taxonomy'] ?? null;
    $p_explanation = $q['explanation'] ?? null;

    if ($p_options_json === false) {
        $failed++;
        out("[ERROR] JSON encode failed for {$p_section}/{$p_part} #{$p_question_number}", RED);
        continue;
    }

    $ok = $stmt->execute();
    if (!$ok) {
        $failed++;
        out("[ERROR] Insert failed for {$p_section}/{$p_part} #{$p_question_number}: {$stmt->error}", RED);
        continue;
    }

    if ($stmt->affected_rows === 1) {
        $inserted++;
        out("[ADD] {$p_section}/{$p_part} #{$p_question_number}", GREEN);
    } else {
        $skipped++;
        out("[SKIP] {$p_section}/{$p_part} #{$p_question_number} (already exists)", YELLOW);
    }
}

$stmt->close();

out('[3/3] Done', CYAN);
out("Inserted: {$inserted}", GREEN);
out("Skipped (existing): {$skipped}", YELLOW);
if ($failed > 0) {
    out("Failed: {$failed}", RED);
}

// Web output
if ($isWeb) {
    // Print log with colors
    foreach ($outputLog as $entry) {
        $colorClass = '';
        if ($entry['color'] === GREEN) $colorClass = 'log-green';
        elseif ($entry['color'] === RED) $colorClass = 'log-red';
        elseif ($entry['color'] === YELLOW) $colorClass = 'log-yellow';
        elseif ($entry['color'] === CYAN) $colorClass = 'log-cyan';
        echo '<span class="' . $colorClass . '">' . htmlspecialchars($entry['msg']) . '</span>' . "\n";
    }
    echo '</pre>';
    echo '<div class="mt-4">';
    echo '<a href="../admin/" class="btn btn-primary">Go to Admin Panel</a> ';
    echo '<a href="seed_reference_questions.php" class="btn btn-secondary">Run Again</a>';
    echo '</div>';
    echo '</body></html>';
}

exit($failed > 0 ? 1 : 0);
