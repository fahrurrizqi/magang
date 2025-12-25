<?php
// includes/AnalysisHelper.php

/**
 * Generates a detailed weakness analysis for a given test session
 * Synchronized with DetailedAnalysisHelper logic for consistency.
 */
function getWeaknessAnalysis($user_id, $test_session, $total_score = 0)
{
    global $conn;

    $analysis = [
        'weaknesses' => [],
        'recommendations' => [],
        'section_status' => [] // New: Explicit status for each section
    ];

    // 1. Analyze All Sections (Unified Logic)
    // We use the same query logic as DetailedAnalysisHelper but simplified for Basic view
    $sections = ['listening', 'structure', 'reading'];
    $all_weaknesses = [];

    foreach ($sections as $section) {
        $table = 'soal_' . $section;
        $group_col = ($section == 'structure') ? 'part' : 'question_type';
        $total_qs = ($section == 'listening') ? 50 : (($section == 'structure') ? 40 : 50);

        $section_data = analyzeSectionUnified($user_id, $test_session, $section, $table, $group_col, $total_qs);

        // Store section overview
        $analysis['section_status'][$section] = [
            'percentage_correct' => $section_data['percentage_correct'],
            'top_weakness' => $section_data['top_weakness'] ?? null
        ];

        // Collect all weaknesses for global ranking
        foreach ($section_data['weaknesses'] as $w) {
            $all_weaknesses[] = $w;
        }
    }

    // 2. Sort by Severity (Percentage Wrong) to prioritize biggest issues
    // DetailedAnalysis logic uses percentage_wrong, so we stick to that.
    usort($all_weaknesses, function ($a, $b) {
        return $b['percentage_wrong'] <=> $a['percentage_wrong'];
    });

    // 3. Take Top 5 for detailed "Areas for Improvement"
    $analysis['weaknesses'] = array_slice($all_weaknesses, 0, 5);

    // 4. Generate recommendations with Adaptive Difficulty
    foreach ($analysis['weaknesses'] as $weakness) {
        $analysis['recommendations'][] = getAdaptiveRecommendation($weakness['section'], $weakness['type'], $total_score);
    }

    return $analysis;
}

/**
 * Unified analysis function (Logic matches DetailedAnalysisHelper)
 */
function analyzeSectionUnified($user_id, $test_session, $section, $table, $group_col, $total_questions_in_section)
{
    global $conn;

    $data = [
        'percentage_correct' => 0,
        'weaknesses' => [],
        'top_weakness' => null
    ];

    // Get breakdown by type
    $sql = "
        SELECT 
            s.$group_col as type,
            COUNT(*) as total,
            SUM(CASE WHEN TRIM(UPPER(ju.jawaban)) = TRIM(UPPER(s.jawaban_benar)) THEN 1 ELSE 0 END) as correct,
            SUM(CASE WHEN TRIM(UPPER(ju.jawaban)) != TRIM(UPPER(s.jawaban_benar)) THEN 1 ELSE 0 END) as incorrect
        FROM jawaban_user ju
        JOIN $table s ON ju.id_soal = s.id_soal
        WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?
        GROUP BY s.$group_col
        ORDER BY incorrect DESC
    ";

    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt)
            return $data;
        $stmt->bind_param("iss", $user_id, $test_session, $section);
        $stmt->execute();
        $result = $stmt->get_result();

        $total_correct_section = 0;
        $total_attempts_section = 0;

        while ($row = $result->fetch_assoc()) {
            $type = $row['type'];
            if (empty($type)) {
                $type = 'General ' . ucfirst($section);
            }

            if ($section == 'structure') {
                $type = ($type == 'A') ? 'Sentence Completion' : (($type == 'B') ? 'Error Recognition' : $type);
            }

            $percentage_wrong = ($row['total'] > 0) ? round(($row['incorrect'] / $row['total']) * 100, 1) : 0;

            // Only consider it a "weakness" if they got some wrong
            if ($row['incorrect'] > 0) {
                $w = [
                    'section' => ucfirst($section),
                    'type' => ucfirst($type),
                    'incorrect_count' => $row['incorrect'],
                    'total' => $row['total'],
                    'percentage_wrong' => $percentage_wrong
                ];
                $data['weaknesses'][] = $w;
            }

            $total_correct_section += $row['correct'];
            $total_attempts_section += $row['total'];
        }

        // Calculate Section Percentage (based on mapped questions, roughly)
        // Or we can rely on result table, but recalculating here ensures sync.
        // Let's use the attempts we found.
        if ($total_attempts_section > 0) {
            $data['percentage_correct'] = round(($total_correct_section / $total_attempts_section) * 100, 1);
        }

        // Special Case: If score is 0 or very low, but no weaknesses captured (shouldn't happen with above fix, but safety net)
        if (empty($data['weaknesses']) && $data['percentage_correct'] < 50 && $total_attempts_section > 0) {
            $data['weaknesses'][] = [
                'section' => ucfirst($section),
                'type' => 'General Practice',
                'incorrect_count' => $total_attempts_section - $total_correct_section,
                'total' => $total_attempts_section,
                'percentage_wrong' => 100 - $data['percentage_correct']
            ];
        }

        // Limit top weakness for "At a glance"
        if (!empty($data['weaknesses'])) {
            // Sort local weaknesses by count or percentage? 
            // DetailedAnalysis uses percentage, but often raw count is more impactful for "biggest area".
            // Let's stick to count for "Primary Weakness" to fix most points.
            usort($data['weaknesses'], function ($a, $b) {
                return $b['incorrect_count'] <=> $a['incorrect_count'];
            });
            $data['top_weakness'] = $data['weaknesses'][0]['type'];
        } elseif ($data['percentage_correct'] < 50) {
            $data['top_weakness'] = 'General Practice';
        }

    } catch (Exception $e) {
        // fail silently
    }

    return $data;
}

/**
 * Returns adaptive study tips based on score
 */
function getAdaptiveRecommendation($section, $type, $total_score)
{
    // Adaptive Logic:
    // < 350: Elementary. Needs fundamental tips.
    // > 350: Regular tips.

    if ($total_score > 0 && $total_score < 350) {
        return getFundamentalRecommendation($section);
    }

    // Standard Recommendations (Subset of DetailedAnalysisHelper)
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

    $section_key = $section;
    $type_key = $type;

    // Fuzzy match
    foreach ($tips[$section_key] as $key => $tip) {
        if (stripos($type_key, $key) !== false) {
            return [
                'type' => "$section: $type_key",
                'tip' => $tip
            ];
        }
    }

    return [
        'type' => "$section: $type_key",
        'tip' => 'Review general strategies for this section.'
    ];
}

/**
 * Fundamental recommendations for low scores (<350)
 * These replace specific technical advice with "Survival Skills"
 */
function getFundamentalRecommendation($section)
{
    $fund_tips = [
        'Listening' => [
            'type' => 'Listening: Basic Skills',
            'tip' => 'Don\'t panic if you miss a word. Focus on catching just the main verb (action) and the noun (person/thing).'
        ],
        'Structure' => [
            'type' => 'Structure: Fundamentals',
            'tip' => 'Start with the basics: Every sentence needs a Subject and a Verb. Find those first before looking for errors.'
        ],
        'Reading' => [
            'type' => 'Reading: Vocabulary',
            'tip' => 'Focus on building your vocabulary. Try to learn the 100 most common academic words.'
        ]
    ];
    return $fund_tips[$section] ?? ['type' => $section, 'tip' => 'Practice the basics.'];
}
?>