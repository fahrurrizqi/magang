<?php
// includes/DetailedAnalysisHelper.php
// Comprehensive analysis functions for admin-only detailed reports

/**
 * Get comprehensive detailed analysis for admin download
 * This extends the basic getWeaknessAnalysis() with much more detail
 */
function getDetailedAnalysis($user_id, $test_session)
{
    global $conn;

    $analysis = [
        'student_info' => [],
        'overall_performance' => [],
        'section_breakdown' => [],
        'detailed_weaknesses' => [],
        'strength_areas' => [],
        'recommendations' => [],
        'study_syllabus' => []
    ];

    // Get student info
    $stmt = $conn->prepare("
        SELECT u.full_name, u.username, tr.* 
        FROM test_results tr
        JOIN users u ON tr.id_user = u.id_user
        WHERE tr.test_session = ? AND tr.id_user = ?
    ");
    $stmt->bind_param("si", $test_session, $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if (!$result) {
        return null;
    }

    $analysis['student_info'] = [
        'name' => $result['full_name'],
        'username' => $result['username'],
        'email' => $result['email'] ?? 'N/A',
        'test_date' => date('F j, Y g:i A', strtotime($result['completed_at'])),
        'duration' => gmdate('H:i:s', $result['duration_seconds'] ?? 0)
    ];

    // Overall performance
    $analysis['overall_performance'] = [
        'total_score' => $result['total_score'],
        'listening_score' => $result['listening_score'],
        'structure_score' => $result['structure_score'],
        'reading_score' => $result['reading_score'],
        'listening_correct' => $result['listening_correct'],
        'structure_correct' => $result['structure_correct'],
        'reading_correct' => $result['reading_correct'],
        'listening_percentage' => round(($result['listening_correct'] / 48) * 100, 1),
        'structure_percentage' => round(($result['structure_correct'] / 40) * 100, 1),
        'reading_percentage' => round(($result['reading_correct'] / 50) * 100, 1),
        'level' => getScoreLevel($result['total_score'])
    ];

    // Section breakdown with detailed analysis
    $analysis['section_breakdown']['listening'] = getDetailedSectionAnalysis($user_id, $test_session, 'listening', 'soal_listening', 'question_type', 48);
    $analysis['section_breakdown']['structure'] = getDetailedSectionAnalysis($user_id, $test_session, 'structure', 'soal_structure', 'part', 40, true);
    $analysis['section_breakdown']['reading'] = getDetailedSectionAnalysis($user_id, $test_session, 'reading', 'soal_reading', 'question_type', 50);

    // Detailed weaknesses (all types with at least 1 error)
    $all_weaknesses = [];
    foreach ($analysis['section_breakdown'] as $section => $data) {
        foreach ($data['type_breakdown'] as $type_data) {
            if ($type_data['incorrect'] > 0) {
                $all_weaknesses[] = [
                    'section' => ucfirst($section),
                    'type' => $type_data['type'],
                    'incorrect' => $type_data['incorrect'],
                    'total' => $type_data['total'],
                    'percentage_wrong' => $type_data['percentage_wrong'],
                    'severity' => getSeverityLevel($type_data['percentage_wrong'])
                ];
            }
        }
    }

    // Sort by severity
    usort($all_weaknesses, function ($a, $b) {
        return $b['percentage_wrong'] <=> $a['percentage_wrong'];
    });

    $analysis['detailed_weaknesses'] = $all_weaknesses;

    // Strength areas (types with 80%+ accuracy)
    $strengths = [];
    foreach ($analysis['section_breakdown'] as $section => $data) {
        foreach ($data['type_breakdown'] as $type_data) {
            if ($type_data['percentage_correct'] >= 80) {
                $strengths[] = [
                    'section' => ucfirst($section),
                    'type' => $type_data['type'],
                    'correct' => $type_data['correct'],
                    'total' => $type_data['total'],
                    'percentage_correct' => $type_data['percentage_correct']
                ];
            }
        }
    }
    $analysis['strength_areas'] = $strengths;

    // Quick Wins (Top 1 weakness per section)
    $quick_wins = [];
    $section_order = ['listening', 'structure', 'reading'];

    foreach ($section_order as $sec) {
        $sec_weaknesses = $analysis['section_breakdown'][$sec]['type_breakdown'] ?? [];

        // Filter only those with incorrect answers
        $sec_weaknesses = array_filter($sec_weaknesses, function ($w) {
            return $w['incorrect'] > 0;
        });

        if (!empty($sec_weaknesses)) {
            // Sort by incorrect count (impact)
            usort($sec_weaknesses, function ($a, $b) {
                return $b['incorrect'] <=> $a['incorrect'];
            });

            $top = $sec_weaknesses[0];
            $quick_wins[] = [
                'section' => ucfirst($sec),
                'focus' => $top['type'],
                'impact' => "Fixing this improves score by approx. " . round(($top['incorrect'] / $top['total']) * 10) . " points", // Rough estimate
                'severity' => getSeverityLevel($top['percentage_wrong'])
            ];
        } else {
            // Optional: Add a "strength" win? No, user asked for Focus Areas.
        }
    }
    $analysis['quick_wins'] = $quick_wins;

    // Generate comprehensive recommendations
    $analysis['recommendations'] = generateComprehensiveRecommendations($all_weaknesses);

    // Generate detailed study syllabus (8-12 weeks)
    $analysis['study_syllabus'] = generateDetailedSyllabus($all_weaknesses, $analysis['overall_performance']);

    return $analysis;
}

/**
 * Get detailed analysis for a specific section
 */
function getDetailedSectionAnalysis($user_id, $test_session, $section, $table, $group_col, $total_questions, $is_structure = false)
{
    global $conn;

    $data = [
        'section_name' => ucfirst($section),
        'total_questions' => $total_questions,
        'type_breakdown' => []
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
        if (!$stmt) {
            return $data;
        }
        $stmt->bind_param("iss", $user_id, $test_session, $section);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $type = $row['type'];
            if (empty($type))
                continue;

            // For structure, map 'A' and 'B' to readable names
            if ($is_structure) {
                $type = ($type == 'A') ? 'Sentence Completion' : 'Error Recognition';
            }

            $percentage_correct = ($row['total'] > 0) ? round(($row['correct'] / $row['total']) * 100, 1) : 0;
            $percentage_wrong = ($row['total'] > 0) ? round(($row['incorrect'] / $row['total']) * 100, 1) : 0;

            $data['type_breakdown'][] = [
                'type' => ucfirst($type),
                'total' => $row['total'],
                'correct' => $row['correct'],
                'incorrect' => $row['incorrect'],
                'percentage_correct' => $percentage_correct,
                'percentage_wrong' => $percentage_wrong
            ];
        }
    } catch (Exception $e) {
        // Return empty on error
    }

    return $data;
}

/**
 * Helper to safely get value from array or return default
 */
function safe_get($array, $key, $default = null)
{
    return isset($array[$key]) ? $array[$key] : $default;
}

/**
 * Determine severity level based on percentage wrong
 */
function getSeverityLevel($percentage_wrong)
{
    if ($percentage_wrong >= 70)
        return 'Critical';
    if ($percentage_wrong >= 50)
        return 'High';
    if ($percentage_wrong >= 30)
        return 'Moderate';
    return 'Low';
}

/**
 * Generate comprehensive recommendations based on weaknesses
 */
function generateComprehensiveRecommendations($weaknesses)
{
    $recommendations = [];

    // Recommendation library mapped to question types
    $rec_library = [
        'Listening' => [
            'Main Idea' => [
                'focus' => 'Listen for topic sentences and key phrases that introduce the main subject',
                'strategy' => 'Focus on the first 10-15 seconds of the conversation or lecture',
                'practice' => 'Practice with TED Talks, noting the main idea within the first minute',
                'tip' => 'Main ideas are usually stated explicitly at the beginning or end'
            ],
            'Detail' => [
                'focus' => 'Pay attention to specific information like names, dates, numbers, and locations',
                'strategy' => 'Take brief notes using abbreviations for key details',
                'practice' => 'Listen to news podcasts and note down who, what, when, where',
                'tip' => 'Details often come after transition words like "specifically", "for example"'
            ],
            'Inference' => [
                'focus' => 'Listen for speaker tone, emphasis, and implied meanings',
                'strategy' => 'Consider what is suggested rather than directly stated',
                'practice' => 'Watch interviews and identify implied emotions or opinions',
                'tip' => 'Pay attention to stress, intonation, and rhetorical questions'
            ],
            'Negative' => [
                'focus' => 'Watch for negative words: not, never, hardly, rarely, seldom',
                'strategy' => 'Underline or note negative prefixes (un-, in-, dis-, im-)',
                'practice' => 'Practice with questions containing double negatives',
                'tip' => 'Read options carefully; one negative word changes the entire meaning'
            ]
        ],
        'Structure' => [
            'Sentence Completion' => [
                'focus' => 'Identify the subject and verb to understand sentence structure',
                'strategy' => 'Look for clause markers (because, although, if, when)',
                'practice' => 'Complete 20-30 sentence completion exercises daily',
                'tip' => 'Eliminate options that create subject-verb disagreement'
            ],
            'Error Recognition' => [
                'focus' => 'Check for common errors: subject-verb agreement, word form, prepositions',
                'strategy' => 'Scan for parallel structure issues and incorrect verb tenses',
                'practice' => 'Review grammar rules for articles, comparatives, and conditionals',
                'tip' => 'Read each underlined portion in the context of the whole sentence'
            ]
        ],
        'Reading' => [
            'Main Idea' => [
                'focus' => 'Read the first and last sentences of each paragraph',
                'strategy' => 'Identify the topic sentence (usually first or second sentence)',
                'practice' => 'Skim academic articles and write one-sentence summaries per paragraph',
                'tip' => 'The main idea is what the entire passage is about, not just one detail'
            ],
            'Vocabulary' => [
                'focus' => 'Use context clues in surrounding sentences',
                'strategy' => 'Look for synonyms, antonyms, or definitions in the same paragraph',
                'practice' => 'Build academic vocabulary with flashcards (500+ TOEFL words)',
                'tip' => 'Eliminate obviously wrong options first, then use context'
            ],
            'Detail' => [
                'focus' => 'Scan for keywords from the question in the passage',
                'strategy' => 'Use line numbers or references to locate information quickly',
                'practice' => 'Practice scanning techniques with timed exercises',
                'tip' => 'The answer is usually a paraphrase, not an exact copy'
            ],
            'Inference' => [
                'focus' => 'Look for evidence that supports logical conclusions',
                'strategy' => 'Avoid assumptions not supported by the text',
                'practice' => 'Practice inference questions and justify your answers with text evidence',
                'tip' => 'The correct answer must be provable from information in the passage'
            ],
            'Reference' => [
                'focus' => 'Identify pronouns (it, they, this, these, that) and their antecedents',
                'strategy' => 'Look at the immediately preceding nouns',
                'practice' => 'Highlight pronouns and draw arrows to their referents',
                'tip' => 'The referent is usually in the same sentence or the previous sentence'
            ]
        ]
    ];

    foreach ($weaknesses as $weakness) {
        $section = $weakness['section'];
        $type = $weakness['type'];

        // Try to find specific recommendation
        $rec = null;
        if (isset($rec_library[$section])) {
            foreach ($rec_library[$section] as $key => $value) {
                if (stripos($type, $key) !== false) {
                    $rec = $value;
                    break;
                }
            }
        }

        // If no specific recommendation found, use general one
        if (!$rec) {
            $rec = [
                'focus' => "Review the fundamentals of $type questions",
                'strategy' => "Practice regularly with authentic TOEFL materials",
                'practice' => "Complete 20-30 practice questions daily",
                'tip' => "Analyze your mistakes to identify patterns"
            ];
        }

        $recommendations[] = [
            'section' => $section,
            'type' => $type,
            'severity' => $weakness['severity'],
            'details' => $rec
        ];
    }

    return $recommendations;
}

/**
 * Generate detailed 8-12 week study syllabus based on weaknesses
 */
function generateDetailedSyllabus($weaknesses, $performance_data)
{
    // Extract scores
    $total_score = $performance_data['total_score'];
    $scores = [
        'Listening' => $performance_data['listening_score'],
        'Structure' => $performance_data['structure_score'],
        'Reading' => $performance_data['reading_score']
    ];

    // Determine weakest skill
    $min_score = min($scores);
    $weakest_skills = array_keys($scores, $min_score);
    $primary_weakness_area = $weakest_skills[0]; // e.g. 'Listening'

    // Determine study duration based on score
    $weeks = 8;
    if ($total_score < 450)
        $weeks = 12;
    elseif ($total_score < 500)
        $weeks = 10;

    $syllabus = [];

    // Group weaknesses by section
    $grouped = [
        'Listening' => [],
        'Structure' => [],
        'Reading' => []
    ];

    foreach ($weaknesses as $w) {
        $grouped[$w['section']][] = $w;
    }

    // Create weekly plan
    for ($week = 1; $week <= $weeks; $week++) {
        $week_plan = [
            'week_number' => $week,
            'theme' => '',
            'daily_activities' => [],
            'practice_tests' => [],
            'goals' => []
        ];

        // Weeks 1-2: Emergency Phase (Focus on Weakest Skill)
        if ($week <= 2) {
            $week_plan['theme'] = "Emergency Focus: $primary_weakness_area Foundation";

            // Generate tailored activities for the weakest skill
            $w_type = !empty($grouped[$primary_weakness_area]) ? $grouped[$primary_weakness_area][0]['type'] : 'General';
            $focused_acts = generateWeeklyActivities($primary_weakness_area, $w_type);

            // Adjust to be 80% focus
            $week_plan['daily_activities'] = [
                'Day 1' => "Diagnostic: exact identification of $primary_weakness_area issues.",
                'Day 2' => $focused_acts['Day 1'] ?? "Focus on $primary_weakness_area basics.",
                'Day 3' => $focused_acts['Day 2'] ?? "Practice $primary_weakness_area questions.",
                'Day 4' => $focused_acts['Day 3'] ?? "intensive $primary_weakness_area drills.",
                'Day 5' => "Cross-training: Light practice on other two sections (20 mins).",
                'Day 6' => "Review errors from Day 2-4. Create personal error log.",
                'Day 7' => "Rest and motivation."
            ];

            $week_plan['goals'] = [
                "Stop the bleeding in $primary_weakness_area",
                "Understand fundamental rules of $primary_weakness_area",
                "Complete at least 50 practice questions"
            ];
        }
        // Weeks 3-4: Secondary Weakness & Integration
        elseif ($week <= 4) {
            // Find second weakest or rotate
            $remaining = array_diff(['Listening', 'Structure', 'Reading'], [$primary_weakness_area]);
            $secondary = array_values($remaining)[($week % 2)]; // Toggle between others

            $week_plan['theme'] = "Skill Building: $secondary and Integration";
            $week_plan['daily_activities'] = generateWeeklyActivities($secondary, 'General');

            // Add maintenance for primary weakness
            $week_plan['daily_activities']['Day 5'] = "Maintenance: 30 mins of $primary_weakness_area practice.";

            $week_plan['goals'] = ["Improve competence in $secondary", "Maintain gains in $primary_weakness_area"];
        }
        // Weeks 5+: Balanced Rotation
        else {
            $cycle = ($week - 5) % 3;
            $focus_section = ['Listening', 'Structure', 'Reading'][$cycle];
            $week_plan['theme'] = "Advanced Module: $focus_section";

            $w_type = !empty($grouped[$focus_section]) ? $grouped[$focus_section][0]['type'] : 'General';
            $week_plan['daily_activities'] = generateWeeklyActivities($focus_section, $w_type);

            $week_plan['goals'] = ["Master advanced $focus_section questions", "time management optimization"];
        }

        // Add practice test recommendation
        if ($week % 2 == 0) {
            $week_plan['practice_tests'][] = 'Complete one section practice test (50-60 min)';
        }
        if ($week == 4 || $week == 8 || $week == 12) {
            $week_plan['practice_tests'][] = 'Complete Full-Length TOEFL ITP Practice Exam';
        }

        $syllabus[] = $week_plan;
    }

    return $syllabus;
}

/**
 * Generate daily activities for a specific section and weakness type
 */
function generateWeeklyActivities($section, $weakness_type)
{
    $activities = [];

    if ($section == 'Listening') {
        $activities = [
            'Day 1' => "Study $weakness_type question types. Learn identification strategies (30 min).",
            'Day 2' => "Practice 15-20 $weakness_type questions. Take detailed notes.",
            'Day 3' => "Listen to academic lectures (TED, Coursera) and identify $weakness_type (45 min).",
            'Day 4' => "Dictation practice: Listen and write down 3-5 short conversations.",
            'Day 5' => "Speed practice: 25 listening questions in 20 minutes. Review errors.",
            'Day 6' => "Mixed listening practice: 30 questions all types. Focus on $weakness_type.",
            'Day 7' => "Review the week. Listen to 2 podcasts for general comprehension."
        ];
    } elseif ($section == 'Structure') {
        $activities = [
            'Day 1' => "Study grammar rules related to $weakness_type (verb tenses, clauses, etc.).",
            'Day 2' => "Complete 40 $weakness_type practice questions. Review each error.",
            'Day 3' => "Error correction exercises: Find and fix 20-30 grammatical errors.",
            'Day 4' => "Sentence transformation practice: Rewrite 15-20 sentences maintaining meaning.",
            'Day 5' => "Timed practice: 40 structure questions in 25 minutes.",
            'Day 6' => "Mixed structure practice focusing on weak areas identified this week.",
            'Day 7' => "Create personal grammar error log. Review common mistakes."
        ];
    } else { // Reading
        $activities = [
            'Day 1' => "Learn strategies for $weakness_type questions. Practice with 2-3 passages.",
            'Day 2' => "Vocabulary building: Learn 50 new academic words. Use in sentences.",
            'Day 3' => "Read 3-4 academic passages. Practice $weakness_type questions (20-25 Qs).",
            'Day 4' => "Skimming and scanning drills: 5 passages, find key information in 2 min each.",
            'Day 5' => "Timed practice: 2 full passages (13-14 questions each) in 25 minutes.",
            'Day 6' => "Mixed reading practice: 3 passages, all question types, focus on $weakness_type.",
            'Day 7' => "Read one long academic article (non-TOEFL). Summarize main ideas."
        ];
    }

    return $activities;
}
?>