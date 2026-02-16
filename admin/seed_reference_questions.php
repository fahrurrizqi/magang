<?php
/**
 * Reference Questions Seeder
 * 
 * Populate reference_questions table with questions from PDF
 * This file contains sample questions from TOEFL ITP Practice Tests Level 1 Volume 3
 * 
 * Run via browser: http://localhost/admin/seed_reference_questions.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/ReferenceQuestionHelper.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    die('Access denied. Please login as admin.');
}

// Sample Structure Questions from Practice Test A
$structureQuestions = [
    // Structure Questions 1-15
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 1,
        'question_text' => '_____ of classical ballet in the United States began around 1830.',
        'options' => ['A' => 'To teach', 'B' => 'Is teaching', 'C' => 'It was taught', 'D' => 'The teaching'],
        'correct_answer' => 'D',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'noun_phrase_subject'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 2,
        'question_text' => 'Mason bees are solitary bees, which means _____ in colonies like honeybees or bumblebees.',
        'options' => ['A' => 'do not live', 'B' => 'when they do not live', 'C' => 'that they do not live', 'D' => 'that do not live'],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'noun_clause'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 3,
        'question_text' => 'Long before the advent of written literature, _____ their myths and stories in oral poems told by successive generations.',
        'options' => ['A' => 'people recorded', 'B' => 'recording people', 'C' => 'people\'s recordings', 'D' => 'people who recorded'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'sentence_structure'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 4,
        'question_text' => 'Comparative anatomy is _____ classification of both plants and animals.',
        'options' => ['A' => 'the basis for', 'B' => 'for basics', 'C' => 'the basis that', 'D' => 'the basically'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'preposition_phrase'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 5,
        'question_text' => 'Although legend has it that the Pilgrims first set foot in America on Plymouth Rock in 1620, _____ documentary evidence confirming this.',
        'options' => ['A' => 'no', 'B' => 'still is no', 'C' => 'there is no', 'D' => 'but no'],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'existential_there'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 6,
        'question_text' => 'Despite its fishlike form, the whale is _____ and will drown if submerged too long.',
        'options' => ['A' => 'an animal breathes air that', 'B' => 'an animal that breathes air', 'C' => 'an animal breathes air', 'D' => 'that an animal breathes air'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'relative_clause'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 7,
        'question_text' => 'Clouds _____ in warm air rises, cools, and condenses.',
        'options' => ['A' => 'when form water vapor', 'B' => 'form when water vapor', 'C' => 'form vapor water when', 'D' => 'vapor form when water'],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'adverb_clause'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 8,
        'question_text' => 'Portland, _____, is located primarily on two hilly peninsulas overlooking Casco Bay and its many islands.',
        'options' => ['A' => 'which Maine\'s largest city', 'B' => 'Maine\'s largest city where', 'C' => 'is Maine\'s largest city', 'D' => 'Maine\'s largest city'],
        'correct_answer' => 'D',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'appositive_phrase'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 9,
        'question_text' => 'Mars, the so-called red planet, is actually colored red by iron oxide and other impurities _____ the whole surface.',
        'options' => ['A' => 'that cover', 'B' => 'in which are covered', 'C' => 'that they cover', 'D' => 'and covered'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'relative_clause'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 10,
        'question_text' => 'The 1903 film The Great Train Robbery was the first significant film in which the classic western story\'s formula of crime and retribution _____.',
        'options' => ['A' => 'was used', 'B' => 'to be used', 'C' => 'used', 'D' => 'had used'],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'passive_voice'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 11,
        'question_text' => 'When played in certain ways, the bassoon can produce comical sounds, _____ it is sometimes referred to as the clown of the orchestra.',
        'options' => ['A' => 'or', 'B' => 'that', 'C' => 'so', 'D' => 'whether'],
        'correct_answer' => 'C',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'conjunction'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 12,
        'question_text' => 'In modern societies, _____ authorized body such as a legislature or a court makes the law.',
        'options' => ['A' => 'some', 'B' => 'some of', 'C' => 'some the', 'D' => 'for some'],
        'correct_answer' => 'A',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'determiner'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 13,
        'question_text' => 'The sense of smell functions chemically, _____ the sense of taste, but it is 10,000 times more sensitive.',
        'options' => ['A' => 'as does', 'B' => 'so have', 'C' => 'which as', 'D' => 'by which'],
        'correct_answer' => 'A',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'comparison'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 14,
        'question_text' => '_____ primarily from plant oils, perfumes were used in ancient times as incense in religious rites, in medicines, and later for adornment.',
        'options' => ['A' => 'Made them', 'B' => 'They made', 'C' => 'Made', 'D' => 'By making'],
        'correct_answer' => 'C',
        'difficulty_level' => 'hard',
        'skill_taxonomy' => 'participle_phrase'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'structure',
        'question_number' => 15,
        'question_text' => 'Boise became _____ of the state of Idaho in 1864.',
        'options' => ['A' => 'as the capital', 'B' => 'the capital', 'C' => 'to be the capital', 'D' => 'the capital was'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'object_complement'
    ]
];

// Sample Written Expression Questions from Practice Test A
$writtenExpressionQuestions = [
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 16,
        'question_text' => 'Soybeans contain a rich concentrations of phytoestrogens, estrogenlike molecules derived from plants.',
        'options' => [
            'A' => 'a rich concentrations',
            'B' => 'estrogenlike molecules',
            'C' => 'derived from',
            'D' => 'plants'
        ],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'noun_number_agreement',
        'explanation' => '"concentrations" should be singular "concentration" to agree with article "a"'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 17,
        'question_text' => 'The original Welland Canal, opened which in 1829, was neither deep enough nor wide enough for modern ships.',
        'options' => [
            'A' => 'opened which',
            'B' => 'was neither',
            'C' => 'deep enough',
            'D' => 'wide enough'
        ],
        'correct_answer' => 'A',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'relative_clause_word_order',
        'explanation' => 'Should be "which opened" - relative pronoun should come before the verb'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 18,
        'question_text' => 'A lubricant minimizes the introduction of dirt, moisture, or other foreign materials between sliding surfaces, eliminates wear by keeping the surfaces apart, and prevention corrosion.',
        'options' => [
            'A' => 'minimizes the introduction',
            'B' => 'between sliding surfaces',
            'C' => 'eliminates wear',
            'D' => 'prevention corrosion'
        ],
        'correct_answer' => 'D',
        'difficulty_level' => 'medium',
        'skill_taxonomy' => 'parallel_structure',
        'explanation' => '"prevention" should be "prevents" to maintain parallel structure with "minimizes" and "eliminates"'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 19,
        'question_text' => 'There are thousands kinds of inks used both in the printing industry and in the manufacture of ballpoint and fountain pens for writing.',
        'options' => [
            'A' => 'There are',
            'B' => 'thousands kinds',
            'C' => 'used both',
            'D' => 'for writing'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'noun_phrase',
        'explanation' => 'Should be "thousands of kinds" - requires preposition "of"'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'structure',
        'part' => 'written_expression',
        'question_number' => 20,
        'question_text' => 'A gene is a biological unit of information who directs the activity of a cell or organism during its lifetime.',
        'options' => [
            'A' => 'a biological unit',
            'B' => 'who directs',
            'C' => 'of a cell',
            'D' => 'during its lifetime'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'skill_taxonomy' => 'relative_pronoun',
        'explanation' => '"who" should be "that" or "which" for things/concepts, not people'
    ]
];

// Sample Listening Part A Questions from Practice Test A
$listeningPartAQuestions = [
    [
        'test_source' => 'practice_test_a',
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 1,
        'question_text' => 'What does the woman imply?',
        'options' => [
            'A' => 'She lost the man\'s calculator.',
            'B' => 'She will lend the man her calculator.',
            'C' => 'The calculator may be under the man\'s book.',
            'D' => 'The man will not have time to find the calculator.'
        ],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'audio_script' => '(man) Have you seen my calculator? It was right here a minute ago. (woman) Did you look under your book? I\'m always losing things that way.'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 2,
        'question_text' => 'What does the man suggest the woman do?',
        'options' => [
            'A' => 'Work in the astronomy department',
            'B' => 'Add another course next spring',
            'C' => 'Find a job for the summer',
            'D' => 'Take an astronomy course in the summer'
        ],
        'correct_answer' => 'D',
        'difficulty_level' => 'medium',
        'audio_script' => '(woman) I really wanna take astronomy, but my courseload this spring is too heavy already. (man) The summer session might be a good idea, since you\'ll be working on campus anyway.'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'listening',
        'part' => 'a',
        'question_number' => 3,
        'question_text' => 'What does the woman imply about the man?',
        'options' => [
            'A' => 'He should work at home.',
            'B' => 'He can use the lab on the weekend.',
            'C' => 'He will have to repeat the experiment next week.',
            'D' => 'He forgot to return the key to security.'
        ],
        'correct_answer' => 'B',
        'difficulty_level' => 'medium',
        'audio_script' => '(man) Professor Clark, I\'d like to repeat the experiment from last class. Is there a possibility I could use the lab over the weekend? (woman) It\'ll be locked, but you can get the key from the security office. Make sure you return it when you\'re finished.'
    ]
];

// Sample Reading Questions from Practice Test A
$readingQuestions = [
    [
        'test_source' => 'practice_test_a',
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 1,
        'question_text' => 'What aspect of the United States in the late nineteenth and early twentieth centuries does the passage mainly discuss?',
        'options' => [
            'A' => 'Why young women chose to move from farms to cities',
            'B' => 'The number and types of manufacturing jobs created in cities',
            'C' => 'Changes in settlement patterns between farms and cities',
            'D' => 'The effects of mechanization on western migration'
        ],
        'correct_answer' => 'C',
        'difficulty_level' => 'medium',
        'passage_text' => 'In the later part of the nineteenth century, the direction of expansion in the United States shifted from the countryside to the city. During the crises of the 1870s and the 1890s, tens of thousands of families abandoned their farms and ranches and headed for urban areas...',
        'skill_taxonomy' => 'main_idea'
    ],
    [
        'test_source' => 'practice_test_a',
        'section' => 'reading',
        'part' => 'a',
        'question_number' => 2,
        'question_text' => 'The word "expansion" in line 1 is closest in meaning to',
        'options' => ['A' => 'change', 'B' => 'growth', 'C' => 'population', 'D' => 'labor'],
        'correct_answer' => 'B',
        'difficulty_level' => 'easy',
        'passage_text' => 'In the later part of the nineteenth century, the direction of expansion in the United States shifted from the countryside to the city...',
        'skill_taxonomy' => 'vocabulary_context'
    ]
];

// Combine all questions
$allQuestions = array_merge($structureQuestions, $writtenExpressionQuestions, $listeningPartAQuestions, $readingQuestions);

// Insert questions
$inserted = 0;
$errors = [];

foreach ($allQuestions as $q) {
    $result = ReferenceQuestionHelper::add($q);
    if ($result) {
        $inserted++;
    } else {
        $errors[] = "Failed to insert question: " . ($q['test_source'] . ' ' . $q['section'] . ' ' . $q['part'] . ' Q' . $q['question_number']);
    }
}

// Output results
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Reference Questions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-5">
    <h1>Reference Questions Seeder</h1>
    
    <div class="alert alert-<?= empty($errors) ? 'success' : 'warning' ?>">
        <h4>Results:</h4>
        <p><strong>Inserted:</strong> <?= $inserted ?> questions</p>
        <p><strong>Total attempted:</strong> <?= count($allQuestions) ?> questions</p>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h5>Errors:</h5>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="mt-4">
        <h4>Sample Questions Inserted:</h4>
        <ul>
            <li>Structure Questions: <?= count($structureQuestions) ?></li>
            <li>Written Expression Questions: <?= count($writtenExpressionQuestions) ?></li>
            <li>Listening Part A Questions: <?= count($listeningPartAQuestions) ?></li>
            <li>Reading Questions: <?= count($readingQuestions) ?></li>
        </ul>
    </div>
    
    <div class="mt-4">
        <a href="reference_questions.php" class="btn btn-primary">Go to Reference Questions Manager</a>
        <a href="ai_generator_itp.php" class="btn btn-success">Go to AI Generator Pro</a>
    </div>
    
    <div class="mt-4 alert alert-info">
        <h5>Next Steps:</h5>
        <ol>
            <li>Add more reference questions manually via the Reference Questions Manager</li>
            <li>The AI Generator will now use these questions as examples for generating new questions</li>
            <li>Anti-plagiarism checks will compare against these reference questions</li>
        </ol>
    </div>
</body>
</html>
