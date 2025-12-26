<?php
// includes/AnalysisHelper.php
require_once __DIR__ . '/skill_taxonomy.php';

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

    // 4. Generate recommendations with AI (Indonesian) or Adaptive Difficulty (English)
    // Try AI first
    if ($total_score > 0 && !empty($analysis['weaknesses'])) {
        $ai_recs = getAIRecommendations($user_id, $test_session, $analysis['weaknesses'], $total_score);

        if ($ai_recs && !empty($ai_recs)) {
            // Success! Use AI recommendations
            $analysis['recommendations'] = $ai_recs;
        } else {
            // Fall back to static adaptive recommendations
            foreach ($analysis['weaknesses'] as $weakness) {
                $analysis['recommendations'][] = getAdaptiveRecommendation($weakness['section'], $weakness['type'], $total_score);
            }
        }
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

    // CRITICAL FIX: Get authoritative percentage from test_results first
    // This prevents showing 0% for sections that weren't attempted (e.g., trial mode)
    try {
        $result_col_map = [
            'listening' => 'listening_correct',
            'structure' => 'structure_correct',
            'reading' => 'reading_correct'
        ];

        $col_name = $result_col_map[$section] ?? null;
        if ($col_name) {
            $stmt = $conn->prepare("SELECT {$col_name} FROM test_results WHERE test_session = ? AND id_user = ?");
            $stmt->bind_param("si", $test_session, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                $correct_count = $row[$col_name];
                // Calculate percentage based on total questions for this section
                $section_totals = ['listening' => 50, 'structure' => 40, 'reading' => 50];
                $total = $section_totals[$section] ?? $total_questions_in_section;

                if ($total > 0) {
                    $data['percentage_correct'] = round(($correct_count / $total) * 100, 1);
                }
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching section percentage: " . $e->getMessage());
    }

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
        HAVING COUNT(*) > 0 AND type IS NOT NULL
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
                $type = ($type == 'A') ? 'Sentence Completion' : 'Error Recognition';
            } elseif ($section == 'listening' || $section == 'reading') {
                $type = getSkillLabel($section, $type);
            } else {
                $type = ucfirst(str_replace('_', ' ', $type));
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

        // If we couldn't get percentage from test_results, calculate from attempts
        // But only if there were actual attempts
        if ($data['percentage_correct'] == 0 && $total_attempts_section > 0) {
            $data['percentage_correct'] = round(($total_correct_section / $total_attempts_section) * 100, 1);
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

    // Standard Recommendations (Full Micro-Skills Taxonomy)
    $tips = [
        'Listening' => [
            'Main Idea' => 'Focus on the first line of the conversation. The main topic is usually established immediately.',
            'main_idea' => 'Focus on the first line of the conversation. The main topic is usually established immediately.',
            'Detail Question' => 'Take notes on specific names, numbers, and places while listening.',
            'detail_question' => 'Take notes on specific names, numbers, and places while listening.',
            'Inference' => 'Listen for tone and emphasis. The answer is not stated directly but implied.',
            'inference' => 'Listen for tone and emphasis. The answer is not stated directly but implied.',
            'Speaker Purpose' => 'Listen for keywords like "to explain", "to demonstrate", "to argue that..."',
            'speaker_purpose' => 'Listen for keywords like "to explain", "to demonstrate", "to argue that..."',
            'Speaker Attitude' => 'Pay attention to tone, stress patterns, and word choice to identify the speaker\'s feelings.',
            'speaker_attitude' => 'Pay attention to tone, stress patterns, and word choice to identify the speaker\'s feelings.',
            'Function' => 'Understand WHY the speaker said something, not just WHAT they said.',
            'function' => 'Understand WHY the speaker said something, not just WHAT they said.',
            'Connection' => 'Listen for transition words: however, therefore, in addition, on the other hand.',
            'connection' => 'Listen for transition words: however, therefore, in addition, on the other hand.',
            'Idiomatic Expression' => 'Learn common idioms and practice recognizing non-literal meanings.',
            'idiomatic_expression' => 'Learn common idioms and practice recognizing non-literal meanings.',
            'Negative Statement' => 'Watch out for "not", "hardly", "rarely", "neither". Double negatives are common.',
            'negative_statement' => 'Watch out for "not", "hardly", "rarely", "neither". Double negatives are common.'
        ],
        'Structure' => [
            'Sentence Completion' => 'Review subject-verb agreement and clause markers (because, although, etc.).',
            'Error Recognition' => 'Check for parallel structure, word form (adjective vs adverb), and correct preposition usage.',
            'Sentence completion' => 'Review subject-verb agreement and clause markers (because, although, etc.).',
            'Error recognition' => 'Check for parallel structure, word form (adjective vs adverb), and correct preposition usage.',
        ],
        'Reading' => [
            'Main Idea' => 'Read the first sentence of each paragraph. The topic sentence usually holds the key.',
            'main_idea' => 'Read the first sentence of each paragraph. The topic sentence usually holds the key.',
            'Stated Detail' => 'Scan the text for keywords from the question before reading the options.',
            'stated_detail' => 'Scan the text for keywords from the question before reading the options.',
            'Negative Fact (EXCEPT/NOT)' => 'For EXCEPT questions, eliminate options that ARE mentioned in the passage.',
            'negative_fact' => 'For EXCEPT questions, eliminate options that ARE mentioned in the passage.',
            'Inference' => 'Look for evidence in the text to support your conclusion; avoid assumptions outside the text.',
            'inference' => 'Look for evidence in the text to support your conclusion; avoid assumptions outside the text.',
            'Vocabulary in Context' => 'Use context clues in the sentence to guess the meaning of unknown words.',
            'vocabulary_context' => 'Use context clues in the sentence to guess the meaning of unknown words.',
            'Vocabulary' => 'Use context clues in the sentence to guess the meaning of unknown words.',
            'Reference' => 'Identify the pronoun (it, they, this) and look at the immediately preceding noun.',
            'reference' => 'Identify the pronoun (it, they, this) and look at the immediately preceding noun.',
            'Sentence Insertion' => 'Look for pronoun references and logical flow markers to find where the sentence fits.',
            'sentence_insertion' => 'Look for pronoun references and logical flow markers to find where the sentence fits.',
            'Rhetorical Purpose' => 'Ask yourself: Why did the author include this example, fact, or quote?',
            'rhetorical_purpose' => 'Ask yourself: Why did the author include this example, fact, or quote?',
            'Factual Information' => 'Verify each option against the passage. The answer is stated, not inferred.',
            'factual_information' => 'Verify each option against the passage. The answer is stated, not inferred.',
            'Detail' => 'Scan the text for keywords from the question before reading the options.'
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
 * Generate AI-powered personalized recommendations (Indonesian)
 * Falls back to static tips if AI fails
 */
function getAIRecommendations($user_id, $test_session, $weaknesses, $total_score)
{
    // Require ai_helper
    require_once __DIR__ . '/ai_helper.php';

    try {
        $config = getActiveAIProvider();
        if (!$config) {
            error_log("AI Provider not configured, using static tips");
            return null; // Fall back to static
        }

        // Build prompt
        $weakness_list = "";
        foreach ($weaknesses as $w) {
            $weakness_list .= "- {$w['section']}: {$w['type']} ({$w['incorrect_count']} kesalahan)\n";
        }

        $level = getScoreLevel($total_score);
        $level_name = $level[0] ?? 'Intermediate';

        $prompt = <<<PROMPT
Anda adalah tutor TOEFL ITP yang berpengalaman. Siswa baru saja menyelesaikan tes dengan hasil berikut:

**Skor Total**: {$total_score}/677 (Level: {$level_name})

**Area Kelemahan**:
{$weakness_list}

Tugas Anda:
1. Berikan 3-5 saran belajar yang SPESIFIK dan ACTIONABLE dalam Bahasa Indonesia
2. Fokus pada area kelemahan yang disebutkan di atas
3. Gunakan bahasa yang mendukung tapi jujur
4. Setiap saran harus bisa dilakukan HARI INI oleh siswa
5. Berikan tips praktis, bukan teori umum

Format output:
Kembalikan dalam format JSON array seperti ini:
[
  {
    "type": "Listening: Short Conversation",
    "tip": "Dengarkan podcast bahasa Inggris 15 menit setiap hari. Fokus pada percakapan pendek antara 2 orang."
  }
]

PENTING: Kembalikan HANYA JSON array, tanpa penjelasan tambahan.
PROMPT;

        $response = callAI($prompt, $config, 1500);

        // Parse JSON response
        $json_start = strpos($response, '[');
        $json_end = strrpos($response, ']');

        if ($json_start === false || $json_end === false) {
            error_log("AI response doesn't contain JSON array");
            return null;
        }

        $json_str = substr($response, $json_start, $json_end - $json_start + 1);
        $parsed = json_decode($json_str, true);

        if (!$parsed || !is_array($parsed)) {
            error_log("Failed to parse AI recommendations");
            return null;
        }

        // Validate structure
        $validated = [];
        foreach ($parsed as $rec) {
            if (isset($rec['type']) && isset($rec['tip'])) {
                $validated[] = $rec;
            }
        }

        if (empty($validated)) {
            return null;
        }

        return $validated;

    } catch (Exception $e) {
        error_log("AI Recommendation Error: " . $e->getMessage());
        return null; // Fall back to static
    }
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