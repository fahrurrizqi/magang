<?php
// includes/AnalysisHelper.php

/**
 * Generates a detailed weakness analysis for a given test session
 */
function getWeaknessAnalysis($user_id, $test_session)
{
    global $conn;

    $analysis = [
        'weaknesses' => [],
        'recommendations' => []
    ];

    // 1. Analyze Listening
    // Group by question_type if available, otherwise by Part (A, B, C)
    // Since soal_listening has question_type, let's try to use it.
    // Also include Part logic as fallback or primary high-level grouping.

    $listening_weaknesses = analyzeSection($user_id, $test_session, 'listening', 'soal_listening', 'question_type');
    $structure_weaknesses = analyzeSection($user_id, $test_session, 'structure', 'soal_structure', 'part', true); // true for structure mapping
    $reading_weaknesses = analyzeSection($user_id, $test_session, 'reading', 'soal_reading', 'question_type');

    // Merge all weaknesses
    $all_weaknesses = array_merge(
        formatWeaknesses('Listening', $listening_weaknesses),
        formatWeaknesses('Structure', $structure_weaknesses),
        formatWeaknesses('Reading', $reading_weaknesses)
    );

    // Sort by incorrect count (descending) to prioritize biggest weaknesses
    usort($all_weaknesses, function ($a, $b) {
        return $b['incorrect_count'] - $a['incorrect_count'];
    });

    // Take top 3-5 weaknesses
    $analysis['weaknesses'] = array_slice($all_weaknesses, 0, 5);

    // Generate recommendations based on top weaknesses
    foreach ($analysis['weaknesses'] as $weakness) {
        $analysis['recommendations'][] = getRecommendation($weakness['section'], $weakness['type']);
    }

    return $analysis;
}

/**
 * Core analysis function for a section
 */
function analyzeSection($user_id, $test_session, $section, $table, $group_col, $is_structure = false)
{
    global $conn;

    // We want to count INCORRECT answers for each type
    // We also need the total attempts for that type to calculate percentage if needed

    $sql = "
        SELECT 
            s.$group_col as type,
            COUNT(*) as total_attempts,
            SUM(CASE WHEN TRIM(UPPER(ju.jawaban)) != TRIM(UPPER(s.jawaban_benar)) THEN 1 ELSE 0 END) as incorrect_count
        FROM jawaban_user ju
        JOIN $table s ON ju.id_soal = s.id_soal
        WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?
        GROUP BY s.$group_col
        HAVING incorrect_count > 0
        ORDER BY incorrect_count DESC
    ";

    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return []; // Column likely missing
        }
        $stmt->bind_param("iss", $user_id, $test_session, $section);
        $stmt->execute();
        $result = $stmt->get_result();
    } catch (Exception $e) {
        return []; // Return empty on error
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $type = $row['type'];
        if (empty($type))
            continue;

        // For structure, map 'A' and 'B' to readable names
        if ($is_structure) {
            $type = ($type == 'A') ? 'Sentence Completion' : 'Error Recognition';
        }

        $data[] = [
            'type' => $type,
            'incorrect_count' => $row['incorrect_count'],
            'total_attempts' => $row['total_attempts']
        ];
    }

    return $data;
}

function formatWeaknesses($section_name, $data)
{
    $formatted = [];
    foreach ($data as $item) {
        $formatted[] = [
            'section' => $section_name,
            'type' => ucfirst($item['type']),
            'incorrect_count' => $item['incorrect_count'],
            'total' => $item['total_attempts']
        ];
    }
    return $formatted;
}

/**
 * Returns specific study tips based on weakness type
 */
function getRecommendation($section, $type)
{
    $tips = [
        'Listening' => [
            'Main Idea' => 'Focus on the first line of the conversation. The main topic is usually established immediately.',
            'Detail' => 'Take notes on specific names, numbers, and places while listening.',
            'Inference' => 'Listen for tone and emphasis. The answer is not stated directly but implied.',
            'Negative' => 'Watch out for "not", "un-", or "dis-" prefixes. Double negatives are common triggers.'
        ],
        'Structure' => [
            'Sentence Completion' => 'Review subject-verb agreement and clause markers (because, although, etc.).',
            'Error Recognition' => 'Check for parallel structure, word form (adjective vs adverb), and correct preposition usage.',
            'Sentence completion' => 'Review subject-verb agreement and clause markers (because, although, etc.).',
            'Error recognition' => 'Check for parallel structure, word form (adjective vs adverb), and correct preposition usage.',
        ],
        'Reading' => [
            'Main Idea' => 'Read the first sentence of each paragraph. The topic sentence usually holds the key.',
            'Vocabulary' => 'Use context clues in the sentence to guess the meaning of unknown words.',
            'Detail' => 'Scan the text for keywords from the question before reading the options.',
            'Inference' => 'Look for evidence in the text to support your conclusion; avoid assumptions outside the text.',
            'Reference' => 'Identify the pronoun (it, they, this) and look at the immediately preceding noun.'
        ]
    ];

    // Normalize keys
    $section_key = $section;
    $type_key = $type;

    // Fuzzy match or default
    foreach ($tips[$section_key] as $key => $tip) {
        if (stripos($type_key, $key) !== false) {
            return [
                'type' => "$section: $type_key",
                'tip' => $tip
            ];
        }
    }

    // Default tips if specific type not found
    $defaults = [
        'Listening' => 'Practice listening to academic lectures and fast-paced conversations.',
        'Structure' => 'Review a grammar workbook, focusing on standard written English rules.',
        'Reading' => 'Increase your reading speed by skimming for main ideas first.'
    ];

    return [
        'type' => "$section: $type_key",
        'tip' => $defaults[$section_key] ?? 'Review general strategies for this section.'
    ];
}
?>