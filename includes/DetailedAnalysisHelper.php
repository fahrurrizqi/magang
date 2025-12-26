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

    // Generate comprehensive recommendations
    $analysis['recommendations'] = generateComprehensiveRecommendations($all_weaknesses);

    // Generate detailed study syllabus (8-12 weeks)
    $analysis['study_syllabus'] = generateDetailedSyllabus($all_weaknesses, $result['total_score']);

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
function generateDetailedSyllabus($weaknesses, $total_score)
{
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

        // Week 1-2: Foundation and assessment
        if ($week <= 2) {
            $week_plan['theme'] = ($week == 1) ? 'Foundation & Assessment' : 'Building Core Skills';
            $week_plan['daily_activities'] = [
                'Day 1' => 'Complete diagnostic test for weakest section. Review basic TOEFL format.',
                'Day 2' => 'Study grammar fundamentals: tenses, subject-verb agreement, articles.',
                'Day 3' => 'Listening practice: 20 questions focusing on main idea identification.',
                'Day 4' => 'Reading practice: Vocabulary building (50 new words) and skimming techniques.',
                'Day 5' => 'Structure practice: 30 sentence completion exercises.',
                'Day 6' => 'Mixed practice: 10 questions each section. Review errors.',
                'Day 7' => 'Rest day or light review of the week\'s materials.'
            ];
            $week_plan['goals'] = ['Understand TOEFL format', 'Identify specific weakness patterns', 'Build foundational skills'];
        }
        // Week 3-6: Targeted weakness training
        elseif ($week <= 6) {
            $focus_index = ($week - 3) % 3;
            $sections = ['Listening', 'Structure', 'Reading'];
            $focus_section = $sections[$focus_index];

            $week_plan['theme'] = "Intensive $focus_section Training";

            // Focus on weaknesses in this section
            $section_weaknesses = $grouped[$focus_section];
            $weakness_type = 'General';

            if (!empty($section_weaknesses)) {
                $primary_weakness = $section_weaknesses[0];
                $weakness_type = $primary_weakness['type'];
                $week_plan['daily_activities'] = generateWeeklyActivities($focus_section, $weakness_type);
            } else {
                $week_plan['daily_activities'] = generateWeeklyActivities($focus_section, 'General');
            }

            $week_plan['goals'] = [
                "Master {$weakness_type} questions",
                'Increase accuracy by 10-15%',
                'Reduce response time per question'
            ];
        }
        // Week 7-8 (or up to 12): Integration and practice
        else {
            $week_plan['theme'] = 'Full-Length Practice & Integration';
            $week_plan['daily_activities'] = [
                'Day 1' => 'Full-length practice test (all sections). Time yourself strictly.',
                'Day 2' => 'Detailed review of practice test errors. Identify remaining weaknesses.',
                'Day 3' => 'Focused practice on 2-3 remaining weak areas (30-40 questions).',
                'Day 4' => 'Speed drills: Complete each section 10% faster than allocated time.',
                'Day 5' => 'Review all notes and strategies. Create summary cheat sheet.',
                'Day 6' => 'Light practice: 20 questions mixed sections. Boost confidence.',
                'Day 7' => 'Rest and mental preparation. Review test-taking strategies.'
            ];
            $week_plan['goals'] = ['Complete full-length tests', 'Improve time management', 'Consolidate all skills'];
        }

        // Add practice test recommendation
        if ($week % 2 == 0) {
            $week_plan['practice_tests'][] = 'Complete one section practice test (50-60 min)';
        }
        if ($week == 4 || $week == 8) {
            $week_plan['practice_tests'][] = 'Complete full-length TOEFL ITP practice exam';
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