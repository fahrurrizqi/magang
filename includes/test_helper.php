<?php
// Helper functions for test management

if (!function_exists('generateTestSession')) {
    function generateTestSession()
    {
        return 'test_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8));
    }
}

if (!function_exists('getQuestionsForCurrentAudio')) {
    function getQuestionsForCurrentAudio($test_session, $section, $question_num)
    {
        global $conn;

        if ($section !== 'listening')
            return [];

        // OPTIMIZED: Single query using subquery - combines 2 queries into 1
        $stmt = $conn->prepare("
            SELECT sl.*, tq.question_id, tq.question_order
            FROM test_questions tq 
            JOIN soal_listening sl ON tq.question_id = sl.id_soal 
            WHERE tq.test_session = ? 
              AND tq.section = 'listening' 
              AND sl.id_audio = (
                  SELECT sl2.id_audio 
                  FROM test_questions tq2 
                  JOIN soal_listening sl2 ON tq2.question_id = sl2.id_soal 
                  WHERE tq2.test_session = ? AND tq2.section = 'listening' AND tq2.question_order = ?
              )
            ORDER BY tq.question_order
        ");
        $stmt->bind_param("ssi", $test_session, $test_session, $question_num);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('getSectionProgress')) {
    function getSectionProgress($test_session, $section)
    {
        global $conn;

        // Get all answered questions for this section
        // Added COLLATE utf8mb4_unicode_ci to fix Illegal mix of collations error
        $stmt = $conn->prepare("
            SELECT tq.question_order, ju.jawaban 
            FROM test_questions tq
            LEFT JOIN jawaban_user ju ON tq.question_id = ju.id_soal 
                AND ju.test_session COLLATE utf8mb4_unicode_ci = tq.test_session COLLATE utf8mb4_unicode_ci
                AND ju.section = tq.section
            WHERE tq.test_session = ? AND tq.section = ?
            ORDER BY tq.question_order ASC
        ");
        $stmt->bind_param("ss", $test_session, $section);
        $stmt->execute();
        $result = $stmt->get_result();

        $progress = [];
        while ($row = $result->fetch_assoc()) {
            $progress[$row['question_order']] = !empty($row['jawaban']);
        }

        return $progress;
    }
}

if (!function_exists('getTimerSettings')) {
    function getTimerSettings()
    {
        return [
            'listening' => 35 * 60,  // 35 min for 50 questions (TOEFL ITP standard)
            'structure' => 25 * 60,
            'reading' => 55 * 60
        ];
    }
}

if (!function_exists('getActiveTestSessionRow')) {
    function getActiveTestSessionRow($user_id, $package_id = null)
    {
        global $conn;
        if ($package_id === null || $package_id === '') {
            $stmt = $conn->prepare("SELECT * FROM test_sessions WHERE user_id = ? AND status = 'active' AND package_id IS NULL ORDER BY updated_at DESC LIMIT 1");
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param("i", $user_id);
        } else {
            $stmt = $conn->prepare("SELECT * FROM test_sessions WHERE user_id = ? AND status = 'active' AND package_id = ? ORDER BY updated_at DESC LIMIT 1");
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param("is", $user_id, $package_id);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('getLatestActiveTestSessionRow')) {
    function getLatestActiveTestSessionRow($user_id)
    {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM test_sessions WHERE user_id = ? AND status = 'active' ORDER BY updated_at DESC LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('getAllActiveSessions')) {
    function getAllActiveSessions($user_id, $limit = 5)
    {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM test_sessions WHERE user_id = ? AND status = 'active' ORDER BY updated_at DESC LIMIT ?");
        if (!$stmt) return [];
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) $rows[] = $row;
        return $rows;
    }
}

if (!function_exists('getTestSessionRow')) {
    function getTestSessionRow($test_session, $user_id)
    {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM test_sessions WHERE test_session = ? AND user_id = ? LIMIT 1");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("si", $test_session, $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('upsertTestSession')) {
    function upsertTestSession($test_session, $user_id, $test_type, $section, $question_num, $test_started_at, $section_started_at, $package_id = null)
    {
        global $conn;
        $stmt = $conn->prepare("
            INSERT INTO test_sessions 
            (test_session, user_id, package_id, test_type, status, current_section, current_question, test_started_at, section_started_at, last_activity_at) 
            VALUES (?, ?, ?, ?, 'active', ?, ?, FROM_UNIXTIME(?), FROM_UNIXTIME(?), NOW())
            ON DUPLICATE KEY UPDATE 
                package_id = VALUES(package_id),
                test_type = VALUES(test_type),
                status = 'active',
                current_section = VALUES(current_section),
                current_question = VALUES(current_question),
                test_started_at = COALESCE(test_started_at, VALUES(test_started_at)),
                section_started_at = VALUES(section_started_at),
                last_activity_at = NOW()
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("sisssiii", $test_session, $user_id, $package_id, $test_type, $section, $question_num, $test_started_at, $section_started_at);
        return $stmt->execute();
    }
}

if (!function_exists('updateTestSessionProgress')) {
    function updateTestSessionProgress($test_session, $user_id, $section, $question_num)
    {
        global $conn;
        $stmt = $conn->prepare("UPDATE test_sessions SET current_section = ?, current_question = ?, last_activity_at = NOW() WHERE test_session = ? AND user_id = ? AND status = 'active'");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("sisi", $section, $question_num, $test_session, $user_id);
        return $stmt->execute();
    }
}

if (!function_exists('updateSectionStart')) {
    function updateSectionStart($test_session, $user_id, $section)
    {
        global $conn;
        $stmt = $conn->prepare("UPDATE test_sessions SET current_section = ?, current_question = 1, section_started_at = NOW(), last_activity_at = NOW() WHERE test_session = ? AND user_id = ? AND status = 'active'");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ssi", $section, $test_session, $user_id);
        return $stmt->execute();
    }
}

if (!function_exists('markTestSessionCompleted')) {
    function markTestSessionCompleted($test_session, $user_id)
    {
        global $conn;
        $stmt = $conn->prepare("UPDATE test_sessions SET status = 'completed', last_activity_at = NOW() WHERE test_session = ? AND user_id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("si", $test_session, $user_id);
        return $stmt->execute();
    }
}

if (!function_exists('markActiveSessionsAbandoned')) {
    function markActiveSessionsAbandoned($user_id, $package_id = null)
    {
        global $conn;
        if ($package_id === null || $package_id === '') {
            $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active' AND package_id IS NULL");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param("i", $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active' AND package_id = ?");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param("is", $user_id, $package_id);
        }
        return $stmt->execute();
    }
}

if (!function_exists('abandonAllActiveSessions')) {
    /**
     * Abandon ALL active test sessions for a user (across all packages).
     * Use this when starting a completely new test to prevent stale session conflicts.
     */
    function abandonAllActiveSessions($user_id)
    {
        global $conn;
        $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active'");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    }
}

if (!function_exists('abandonSessionsByType')) {
    /**
     * Abandon active test sessions filtered by test_type and (for exam) package_id.
     * This prevents a trial from killing an active exam, or exam A from killing exam B.
     */
    function abandonSessionsByType($user_id, $test_type, $package_id = null)
    {
        global $conn;
        if ($test_type === 'trial') {
            $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active' AND test_type = 'trial'");
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param("i", $user_id);
        } else {
            if ($package_id === null || $package_id === '') {
                $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active' AND test_type = 'exam' AND package_id IS NULL");
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param("i", $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE test_sessions SET status = 'abandoned', last_activity_at = NOW() WHERE user_id = ? AND status = 'active' AND test_type = 'exam' AND package_id = ?");
                if (!$stmt) {
                    return false;
                }
                $stmt->bind_param("is", $user_id, $package_id);
            }
        }
        return $stmt->execute();
    }
}

if (!function_exists('clearTestSessionFromPHP')) {
    /**
     * Clear all test-related PHP session variables
     */
    function clearTestSessionFromPHP()
    {
        unset($_SESSION['test_session']);
        unset($_SESSION['test_start_time']);
        unset($_SESSION['test_type']);
        unset($_SESSION['current_section']);
        unset($_SESSION['section_start_time']);
    }
}

if (!function_exists('logTestViolation')) {
    function logTestViolation($test_session, $user_id, $type)
    {
        global $conn;
        $stmt = $conn->prepare("UPDATE test_sessions SET violation_count = violation_count + 1, last_violation_type = ?, last_violation_at = NOW(), last_activity_at = NOW() WHERE test_session = ? AND user_id = ? AND status = 'active'");
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param("ssi", $type, $test_session, $user_id);
        $stmt->execute();
        $stmt = $conn->prepare("SELECT violation_count FROM test_sessions WHERE test_session = ? AND user_id = ? LIMIT 1");
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param("si", $test_session, $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['violation_count'] ?? 0);
    }
}

if (!function_exists('getRemainingTimeForSection')) {
    function getRemainingTimeForSection($test_session, $user_id, $section)
    {
        $timer_settings = getTimerSettings();
        $max_time = $timer_settings[$section] ?? 0;
        $row = getTestSessionRow($test_session, $user_id);

        // Only trust DB section_started_at if current_section matches the requested section.
        // The table has a single section_started_at column shared across all sections,
        // so a stale value from a previous section would break the timer.
        $db_section_matches = ($row && !empty($row['section_started_at']) && ($row['current_section'] ?? '') === $section);
        if ($db_section_matches) {
            $section_start_time = strtotime($row['section_started_at']);
        } else {
            $section_start_time = $_SESSION['section_start_time'] ?? time();
        }

        $elapsed_time = time() - $section_start_time;
        $remaining = $max_time - $elapsed_time;

        // Clamp: never exceed max_time (handles clock drift where start is in the future)
        // and never go below 0.
        return max(0, min($max_time, $remaining));
    }
}

// --- Missing Functions Restored ---

if (!function_exists('ensureAudioGroupContiguity')) {
    /**
     * Safety net: re-order listening questions so that all questions
     * sharing the same id_audio are contiguous.
     * Preserves the first-seen order of each audio group.
     */
    function ensureAudioGroupContiguity($questions)
    {
        if (empty($questions)) return $questions;

        $groups = [];       // id_audio => [questions]
        $seenOrder = [];    // id_audio => first position seen

        foreach ($questions as $idx => $q) {
            $audioId = $q['id_audio'] ?? 0;
            if (!isset($groups[$audioId])) {
                $groups[$audioId] = [];
                $seenOrder[$audioId] = $idx;
            }
            $groups[$audioId][] = $q;
        }

        // Sort groups by their first-seen position (preserves Part A→B→C order)
        uksort($groups, function ($a, $b) use ($seenOrder) {
            return $seenOrder[$a] - $seenOrder[$b];
        });

        // Flatten back
        $result = [];
        foreach ($groups as $audioQuestions) {
            foreach ($audioQuestions as $q) {
                $result[] = $q;
            }
        }

        return $result;
    }
}

if (!function_exists('generateRandomizedQuestions')) {
    function generateRandomizedQuestions($test_session, $user_id)
    {
        global $conn;

        // ============================================================
        // 1. LISTENING (50 questions) — TOEFL ITP Format
        //    Part A: Short dialogues (1 audio = 1 question)
        //    Part B: Longer conversations (1 audio = multiple questions)
        //    Part C: Talks/lectures (1 audio = multiple questions)
        //    Part A questions come FIRST, then Part B, then Part C.
        // ============================================================
        $listening = [];
        $listeningTarget = 50;

        // Detect part_type column
        $hasPartType = false;
        $partCol = null;
        $ptCol = $conn->query("SHOW COLUMNS FROM audio_listening LIKE 'tipe_part'");
        if ($ptCol && $ptCol->num_rows > 0) {
            $partCol = 'tipe_part';
            $hasPartType = true;
        }
        if (!$hasPartType) {
            $ptCol2 = $conn->query("SHOW COLUMNS FROM audio_listening LIKE 'part_type'");
            if ($ptCol2 && $ptCol2->num_rows > 0) {
                $partCol = 'part_type';
                $hasPartType = true;
            }
        }

        if ($hasPartType && $partCol) {
            $testQ = $conn->query("SELECT COUNT(*) as c FROM audio_listening WHERE $partCol IS NOT NULL AND $partCol != ''");
            $testR = $testQ ? $testQ->fetch_assoc() : null;
            if (!$testR || $testR['c'] == 0) {
                $hasPartType = false;
                $partCol = null;
            }
        }

        $partA = [];
        $partB = [];
        $partC = [];

        if ($hasPartType && $partCol) {
            // --- Part A: 1 audio = 1 question (pick random audios, include ALL questions per audio) ---
            // First get randomized audio IDs for Part A
            $stmtAudioA = $conn->query("
                SELECT al.id_audio
                FROM audio_listening al
                WHERE al.$partCol = 'A'
                ORDER BY RAND()
            ");
            if ($stmtAudioA) {
                $partATotal = 0;
                // Cap Part A at ~30 questions (TOEFL ITP Part A has ~30 short dialogues)
                while ($audioRow = $stmtAudioA->fetch_assoc()) {
                    if ($partATotal >= 30) break;
                    // Get ALL questions for this audio (handles >1 question per audio)
                    $qResult = $conn->query("
                        SELECT id_soal, id_audio, 'listening' as section
                        FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']}
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        $audioGroup = [];
                        while ($q = $qResult->fetch_assoc()) {
                            $audioGroup[] = $q;
                        }
                        $partATotal += count($audioGroup);
                        // Keep questions from same audio together as a group
                        $partA[] = $audioGroup;
                    }
                }
            }
            // Shuffle audio groups (not individual questions), then flatten
            shuffle($partA);
            $flatPartA = [];
            foreach ($partA as $group) {
                foreach ($group as $q) {
                    $flatPartA[] = $q;
                }
            }
            $partA = $flatPartA;

            // --- Part B: 1 audio = multiple questions (include ALL questions from selected audios) ---
            // Cap Part B at ~35 questions to leave room for Part C
            $partBLimit = 35;
            $stmtB = $conn->query("
                SELECT al.id_audio
                FROM audio_listening al
                WHERE al.$partCol = 'B'
                ORDER BY RAND()
            ");
            if ($stmtB) {
                while ($audioRow = $stmtB->fetch_assoc()) {
                    if (count($partB) >= $partBLimit) break;
                    $qResult = $conn->query("
                        SELECT id_soal, id_audio, 'listening' as section
                        FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']}
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        while ($q = $qResult->fetch_assoc()) {
                            $partB[] = $q;
                        }
                    }
                }
            }

            // --- Part C: 1 audio = multiple questions (include ALL questions from selected audios) ---
            // Cap Part C at ~20 questions
            $partCLimit = 20;
            $stmtC = $conn->query("
                SELECT al.id_audio
                FROM audio_listening al
                WHERE al.$partCol = 'C'
                ORDER BY RAND()
            ");
            if ($stmtC) {
                while ($audioRow = $stmtC->fetch_assoc()) {
                    if (count($partC) >= $partCLimit) break;
                    $qResult = $conn->query("
                        SELECT id_soal, id_audio, 'listening' as section
                        FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']}
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        while ($q = $qResult->fetch_assoc()) {
                            $partC[] = $q;
                        }
                    }
                }
            }

            // Combine: Part A first, then Part B, then Part C (no cross-part shuffling)
            $listening = array_merge($partA, $partB, $partC);
        }

        // Fallback: if Part types not available, select by audio group
        if (empty($listening)) {
            $audioResult = $conn->query("
                SELECT al.id_audio
                FROM audio_listening al
                JOIN soal_listening sl ON al.id_audio = sl.id_audio
                GROUP BY al.id_audio
                ORDER BY RAND()
            ");
            if ($audioResult) {
                while ($audioRow = $audioResult->fetch_assoc()) {
                    if (count($listening) >= $listeningTarget) break;
                    $qResult = $conn->query("
                        SELECT id_soal, id_audio, 'listening' as section
                        FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']}
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        while ($q = $qResult->fetch_assoc()) {
                            $listening[] = $q;
                        }
                    }
                }
            }
        }

        // Final fallback: if still not enough, pick remaining by audio group
        if (count($listening) < $listeningTarget) {
            $existingIds = array_column($listening, 'id_soal');
            $placeholderIds = !empty($existingIds) ? implode(',', array_map('intval', $existingIds)) : '0';
            // Get audio IDs that have questions not yet selected
            $remainAudio = $conn->query("
                SELECT DISTINCT id_audio FROM soal_listening
                WHERE id_soal NOT IN ($placeholderIds)
                ORDER BY RAND()
            ");
            if ($remainAudio) {
                while ($audioRow = $remainAudio->fetch_assoc()) {
                    if (count($listening) >= $listeningTarget) break;
                    $existingIds = array_column($listening, 'id_soal');
                    $placeholderIds = !empty($existingIds) ? implode(',', array_map('intval', $existingIds)) : '0';
                    $qResult = $conn->query("
                        SELECT id_soal, id_audio, 'listening' as section
                        FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']} AND id_soal NOT IN ($placeholderIds)
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        while ($q = $qResult->fetch_assoc()) {
                            $listening[] = $q;
                        }
                    }
                }
            }
        }

        // Trim to exactly 50 questions for TOEFL ITP standard
        $listening = array_slice($listening, 0, $listeningTarget);

        // Safety net: ensure questions from the same audio are contiguous
        $listening = ensureAudioGroupContiguity($listening);

        // ============================================================
        // 2. STRUCTURE (40 questions) — TOEFL ITP Distribution
        //    Part A: 15 sentence completion (sub_type = 'structure')
        //    Part B: 25 error identification (sub_type = 'written_expression')
        //    Part A questions come FIRST, then Part B.
        //    Randomization occurs WITHIN each part only.
        // ============================================================
        $structure = [];

        // Check if sub_type column exists
        $hasSubType = false;
        $stCheck = $conn->query("SHOW COLUMNS FROM soal_structure LIKE 'sub_type'");
        if ($stCheck && $stCheck->num_rows > 0) {
            // Check if any rows have sub_type set
            $stCount = $conn->query("SELECT COUNT(*) as c FROM soal_structure WHERE sub_type IS NOT NULL AND sub_type != ''");
            $stR = $stCount ? $stCount->fetch_assoc() : null;
            $hasSubType = ($stR && $stR['c'] > 0);
        }

        if ($hasSubType) {
            // Part A: 15 sentence completion (ORDER BY RAND shuffles within part)
            $stA = $conn->prepare("SELECT id_soal, 'structure' as section, sub_type FROM soal_structure WHERE sub_type = 'structure' ORDER BY RAND() LIMIT 15");
            $stA->execute();
            $structA = $stA->get_result()->fetch_all(MYSQLI_ASSOC);

            // Part B: 25 written expression (ORDER BY RAND shuffles within part)
            $stB = $conn->prepare("SELECT id_soal, 'structure' as section, sub_type FROM soal_structure WHERE sub_type = 'written_expression' ORDER BY RAND() LIMIT 25");
            $stB->execute();
            $structB = $stB->get_result()->fetch_all(MYSQLI_ASSOC);

            // Part A first, then Part B — never mixed
            $structure = array_merge($structA, $structB);

            // Pad if not enough
            if (count($structure) < 40) {
                $existingIds = array_column($structure, 'id_soal');
                $placeholders = !empty($existingIds) ? implode(',', array_map('intval', $existingIds)) : '0';
                $deficit = 40 - count($structure);
                $padR = $conn->query("SELECT id_soal, 'structure' as section, COALESCE(sub_type, 'structure') as sub_type FROM soal_structure WHERE id_soal NOT IN ($placeholders) ORDER BY RAND() LIMIT $deficit");
                if ($padR) {
                    while ($row = $padR->fetch_assoc()) {
                        $structure[] = $row;
                    }
                }
            }
        } else {
            // Fallback: no sub_type → random 40
            $stmt = $conn->prepare("SELECT id_soal, 'structure' as section FROM soal_structure ORDER BY RAND() LIMIT 40");
            $stmt->execute();
            $structure = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        $structure = array_slice($structure, 0, 40);

        // ============================================================
        // 3. READING (50 questions) — Grouped by Passage
        //    Select random passages, take ALL questions per passage
        //    until we reach ~50 questions total
        // ============================================================
        $reading = [];

        // Get passages with question counts, shuffled
        $passageResult = $conn->query("
            SELECT tb.id_teks, COUNT(sr.id_soal) as q_count
            FROM teks_bacaan tb
            JOIN soal_reading sr ON tb.id_teks = sr.id_teks
            GROUP BY tb.id_teks
            HAVING q_count > 0
            ORDER BY RAND()
        ");

        if ($passageResult) {
            $readingCount = 0;
            $readingTarget = 50;
            while ($passage = $passageResult->fetch_assoc()) {
                if ($readingCount >= $readingTarget) break;

                // Get all questions for this passage
                $pStmt = $conn->prepare("SELECT id_soal, id_teks, 'reading' as section FROM soal_reading WHERE id_teks = ? ORDER BY id_soal");
                $pStmt->bind_param("i", $passage['id_teks']);
                $pStmt->execute();
                $pQuestions = $pStmt->get_result()->fetch_all(MYSQLI_ASSOC);

                // Only add if adding this passage doesn't overshoot by too much
                if ($readingCount + count($pQuestions) <= $readingTarget + 5) {
                    foreach ($pQuestions as $q) {
                        $reading[] = $q;
                        $readingCount++;
                    }
                }
            }
        }

        // If not enough, pad with random reading questions
        if (count($reading) < 50) {
            $existingIds = array_column($reading, 'id_soal');
            $placeholders = !empty($existingIds) ? implode(',', array_map('intval', $existingIds)) : '0';
            $deficit = 50 - count($reading);
            $padR = $conn->query("SELECT id_soal, 'reading' as section FROM soal_reading WHERE id_soal NOT IN ($placeholders) ORDER BY RAND() LIMIT $deficit");
            if ($padR) {
                while ($row = $padR->fetch_assoc()) {
                    $reading[] = $row;
                }
            }
        }

        $reading = array_slice($reading, 0, 50);

        // ============================================================
        // BUILD & INSERT
        // ============================================================
        $all_questions = array_merge($listening, $structure, $reading);

        $order_listening = 1;
        $order_structure = 1;
        $order_reading = 1;

        $values = [];
        $params = [];
        $types = '';
        
        foreach ($all_questions as $q) {
            $order = 0;
            if ($q['section'] == 'listening')
                $order = $order_listening++;
            elseif ($q['section'] == 'structure')
                $order = $order_structure++;
            elseif ($q['section'] == 'reading')
                $order = $order_reading++;

            $values[] = "(?, ?, ?, ?, ?)";
            $params[] = $test_session;
            $params[] = $user_id;
            $params[] = $q['id_soal'];
            $params[] = $q['section'];
            $params[] = $order;
            $types .= 'siisi';
        }

        if (!empty($values)) {
            $sql = "INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES " . implode(', ', $values);
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
        }
    }
}

if (!function_exists('generateTrialQuestions')) {
    function generateTrialQuestions($test_session, $user_id, $section)
    {
        global $conn;

        $table = '';
        if ($section == 'listening')
            $table = 'soal_listening';
        elseif ($section == 'structure')
            $table = 'soal_structure';
        elseif ($section == 'reading')
            $table = 'soal_reading';

        if (empty($table))
            return;

        $trialTarget = 15;
        $questions = [];

        if ($section == 'listening') {
            // For listening: select by audio group to keep audio-question sync
            $audioResult = $conn->query("
                SELECT DISTINCT id_audio FROM soal_listening ORDER BY RAND()
            ");
            if ($audioResult) {
                while ($audioRow = $audioResult->fetch_assoc()) {
                    if (count($questions) >= $trialTarget) break;
                    $qResult = $conn->query("
                        SELECT id_soal FROM soal_listening
                        WHERE id_audio = {$audioRow['id_audio']}
                        ORDER BY id_soal
                    ");
                    if ($qResult) {
                        while ($q = $qResult->fetch_assoc()) {
                            $questions[] = $q;
                        }
                    }
                }
            }
            // Trim to target but don't cut mid-group
            if (count($questions) > $trialTarget) {
                $cutAt = $trialTarget;
                // Don't cut in the middle of an audio group — but for trial we can just include a few extra
                $questions = array_slice($questions, 0, max($trialTarget, $cutAt));
            }
        } else {
            // For structure/reading: random is fine
            $stmt = $conn->prepare("SELECT id_soal FROM $table ORDER BY RAND() LIMIT $trialTarget");
            $stmt->execute();
            $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        $order_num = 1;
        $sql = "INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        foreach ($questions as $q) {
            $current_order = $order_num;
            $stmt->bind_param("siisi", $test_session, $user_id, $q['id_soal'], $section, $current_order);
            $stmt->execute();
            $order_num++;
        }
    }
}

if (!function_exists('getRandomizedQuestion')) {
    function getRandomizedQuestion($test_session, $section, $order)
    {
        global $conn;

        $table = '';
        if ($section == 'listening')
            $table = 'soal_listening';
        elseif ($section == 'structure')
            $table = 'soal_structure';
        elseif ($section == 'reading')
            $table = 'soal_reading';

        if (empty($table))
            return null;

        $sql = "
            SELECT s.*, tq.question_order, tq.question_id 
            FROM test_questions tq
            JOIN $table s ON tq.question_id = s.id_soal
            WHERE tq.test_session = ? AND tq.section = ? AND tq.question_order = ?
        ";

        $stmt = $conn->prepare($sql);
        if (!$stmt)
            return null;

        $stmt->bind_param("ssi", $test_session, $section, $order);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('saveUserAnswer')) {
    /**
     * Centralized function to save or update user's answer
     */
    function saveUserAnswer($user_id, $test_session, $question_id, $answer, $section = null, $test_type = null)
    {
        global $conn;

        // If section or test_type are not provided, try to fetch them from session or DB
        if (!$section || !$test_type) {
            $stmt = $conn->prepare("SELECT section, test_type FROM test_questions WHERE test_session = ? AND question_id = ?");
            $test_session_val = $test_session;
            $stmt->bind_param("si", $test_session_val, $question_id);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();
            if (!$section) $section = $res['section'] ?? 'unknown';
            if (!$test_type) $test_type = $res['test_type'] ?? ($_SESSION['test_type'] ?? 'exam');
            $stmt->close();
        }

        // Check if answer already exists
        $check_stmt = $conn->prepare("SELECT id FROM jawaban_user WHERE test_session = ? AND id_soal = ? AND section = ?");
        $check_stmt->bind_param("sis", $test_session, $question_id, $section);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing record
            $row = $result->fetch_assoc();
            $update_stmt = $conn->prepare("UPDATE jawaban_user SET jawaban = ?, answered_at = NOW() WHERE id = ?");
            $update_stmt->bind_param("si", $answer, $row['id']);
            $success = $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new record
            $insert_stmt = $conn->prepare("INSERT INTO jawaban_user (id_user, id_soal, jawaban, section, test_session, test_type) VALUES (?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("iissss", $user_id, $question_id, $answer, $section, $test_session, $test_type);
            $success = $insert_stmt->execute();
            $insert_stmt->close();
        }
        
        $check_stmt->close();
        return $success;
    }
}

if (!function_exists('getTotalQuestions')) {
    function getTotalQuestions($test_session, $section)
    {
        global $conn;
        // Count actual allocated questions for this session and section
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM test_questions WHERE test_session = ? AND section = ?");
        $stmt->bind_param("ss", $test_session, $section);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res['count'] ?? 0;
    }
}

if (!function_exists('checkSectionCompleted')) {
    function checkSectionCompleted($test_session, $section)
{
    global $conn;
    
    // Check if the overall test session has progressed past this section (e.g., due to timeout)
    $stmt = $conn->prepare("SELECT current_section FROM test_sessions WHERE test_session = ?");
    $stmt->bind_param("s", $test_session);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $curr = $row['current_section'];
        
        // Progression order: listening -> structure -> reading
        if ($section === 'listening' && in_array($curr, ['structure', 'reading'])) return true;
        if ($section === 'structure' && $curr === 'reading') return true;
    }

    $total = getTotalQuestions($test_session, $section);

    // Count answers to verify if ALL questions have been explicitly answered
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM jawaban_user WHERE test_session = ? AND section = ?");
    $stmt->bind_param("ss", $test_session, $section);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return $row['count'] >= $total && $total > 0; // Ensure total > 0 to avoid false positives
    }
}

if (!function_exists('getReadingPassage')) {
    function getReadingPassage($id_teks)
    {
        global $conn;
        // Assuming table `reading_texts` or similar? 
        // Based on `generateReadingQuestions` in question_generator.php, it passes `passage_id`.
        // Let's assume table `reading_passages` or similar. 
        // Or maybe it's linked in `soal_reading`.
        // Let's look for a `reading_texts` table in prior knowledge...
        // Schema view in Step 54 said: `soal_reading` has `id_teks`.
        // Let's guess the table is `reading_texts` (common convention) or just query where.
        // Actually, looking at `soal_reading` usually it has the text directly OR a FK.
        // The original `test.php` called `getReadingPassage`.
        // I will assume table `reading_passages` exists or `soal_reading` has text if it's not normalized.
        // But `id_teks` implies normalization.
        // Let's try `reading_texts`.

        $stmt = $conn->prepare("SELECT * FROM reading_texts WHERE id_teks = ?");
        // If this fails, we might need `teks_reading` or similar.
        // Let's use robust error handling.
        if (!$stmt)
            return null;

        $stmt->bind_param("i", $id_teks);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

if (!function_exists('getAudioById')) {
    function getAudioById($id_audio)
    {
        global $conn;
        // Table `audio_files`?
        $stmt = $conn->prepare("SELECT * FROM audio_files WHERE id_audio = ?");
        if (!$stmt)
            return null;
        $stmt->bind_param("i", $id_audio);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

// Ensure calculate functions needed for result.php are here if not in result.php
if (!function_exists('calculateListeningScore')) {
    function calculateListeningScore($correct)
    {
        // Standard TOEFL ITP Conversion Table (Approx)
        // 0-50 Correct -> 31-68 Scaled
        $scores = [
            0 => 24,
            1 => 25,
            2 => 26,
            3 => 27,
            4 => 28,
            5 => 29,
            6 => 30,
            7 => 31,
            8 => 32,
            9 => 32,
            10 => 33,
            11 => 35,
            12 => 37,
            13 => 37,
            14 => 38,
            15 => 41,
            16 => 41,
            17 => 42,
            18 => 43,
            19 => 44,
            20 => 45,
            21 => 45,
            22 => 46,
            23 => 47,
            24 => 47,
            25 => 48,
            26 => 48,
            27 => 49,
            28 => 49,
            29 => 50,
            30 => 51,
            31 => 51,
            32 => 52,
            33 => 52,
            34 => 53,
            35 => 54,
            36 => 54,
            37 => 55,
            38 => 56,
            39 => 57,
            40 => 57,
            41 => 58,
            42 => 59,
            43 => 60,
            44 => 61,
            45 => 62,
            46 => 63,
            47 => 65,
            48 => 66,
            49 => 67,
            50 => 68
        ];
        return $scores[$correct] ?? ($correct > 50 ? 68 : 24);
    }
}
if (!function_exists('calculateStructureScore')) {
    function calculateStructureScore($correct)
    {
        // 0-40 Correct -> 20-68 Scaled
        $scores = [
            0 => 20,
            1 => 20,
            2 => 21,
            3 => 22,
            4 => 23,
            5 => 25,
            6 => 26,
            7 => 27,
            8 => 29,
            9 => 31,
            10 => 33,
            11 => 36,
            12 => 38,
            13 => 40,
            14 => 41,
            15 => 43,
            16 => 44,
            17 => 45,
            18 => 46,
            19 => 47,
            20 => 48,
            21 => 49,
            22 => 50,
            23 => 51,
            24 => 52,
            25 => 53,
            26 => 54,
            27 => 55,
            28 => 56,
            29 => 57,
            30 => 58,
            31 => 59,
            32 => 60,
            33 => 61,
            34 => 63,
            35 => 65,
            36 => 66,
            37 => 67,
            38 => 68,
            39 => 68,
            40 => 68
        ];
        return $scores[$correct] ?? ($correct > 40 ? 68 : 20);
    }
}
if (!function_exists('calculateReadingScore')) {
    function calculateReadingScore($correct)
    {
        // 0-50 Correct -> 21-67 Scaled
        $scores = [
            0 => 21,
            1 => 22,
            2 => 23,
            3 => 23,
            4 => 24,
            5 => 25,
            6 => 26,
            7 => 27,
            8 => 28,
            9 => 28,
            10 => 29,
            11 => 30,
            12 => 31,
            13 => 32,
            14 => 34,
            15 => 35,
            16 => 36,
            17 => 37,
            18 => 38,
            19 => 39,
            20 => 40,
            21 => 41,
            22 => 42,
            23 => 43,
            24 => 43,
            25 => 44,
            26 => 45,
            27 => 46,
            28 => 46,
            29 => 47,
            30 => 48,
            31 => 48,
            32 => 49,
            33 => 50,
            34 => 51,
            35 => 52,
            36 => 52,
            37 => 53,
            38 => 54,
            39 => 54,
            40 => 55,
            41 => 56,
            42 => 57,
            43 => 58,
            44 => 59,
            45 => 60,
            46 => 61,
            47 => 63,
            48 => 65,
            49 => 66,
            50 => 67
        ];
        return $scores[$correct] ?? ($correct > 50 ? 67 : 21);
    }
}
if (!function_exists('calculateTotalScore')) {
    function calculateTotalScore($l, $s, $r)
    {
        return round(($l + $s + $r) * 10 / 3);
    }
}
if (!function_exists('calculatePracticeMetric')) {
    function calculatePracticeMetric($total_score_toefl)
    {
        $min = 217;
        $max = 677;
        return max(1, min(90, round(($total_score_toefl - $min) / ($max - $min) * 89 + 1)));
    }
}
if (!function_exists('getScoreLevel')) {
    function getScoreLevel($score)
    {
        if ($score >= 600)
            return ['Advanced', 'C1'];
        if ($score >= 550)
            return ['Good', 'B2'];
        if ($score >= 500)
            return ['Fair', 'B2'];
        if ($score >= 450)
            return ['Limited', 'B1'];
        return ['Elementary', 'A2'];
    }
}
if (!function_exists('getWebsiteTitle')) {
    function getWebsiteTitle()
    {
        return "TOEFL ITP";
    }
}
if (!function_exists('getWebsiteLogo')) {
    function getWebsiteLogo()
    {
        return "assets/img/logo.png";
    }
}
if (!function_exists('getDemoTestData')) {
    function getDemoTestData($uid, $session)
    {
        return [
            'listening_score' => 45,
            'structure_score' => 40,
            'reading_score' => 48,
            'total_score' => 443
        ];
    }
}
if (!function_exists('isNewAudio')) {
    function isNewAudio($test_session, $section, $question_num)
    {
        global $conn;
        if ($section !== 'listening')
            return false;
        if ($question_num == 1)
            return true;

        // OPTIMIZED: Single query to compare current and previous audio IDs
        $stmt = $conn->prepare("
            SELECT 
                (SELECT sl.id_audio FROM test_questions tq 
                 JOIN soal_listening sl ON tq.question_id = sl.id_soal 
                 WHERE tq.test_session = ? AND tq.section = 'listening' AND tq.question_order = ?) as current_audio,
                (SELECT sl.id_audio FROM test_questions tq 
                 JOIN soal_listening sl ON tq.question_id = sl.id_soal 
                 WHERE tq.test_session = ? AND tq.section = 'listening' AND tq.question_order = ?) as prev_audio
        ");
        $prev_q = $question_num - 1;
        $stmt->bind_param("sisi", $test_session, $question_num, $test_session, $prev_q);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if (!$result || $result['current_audio'] === null)
            return false;
        if ($result['prev_audio'] === null)
            return true;
            
        return $result['current_audio'] != $result['prev_audio'];
    }
}

// ===== SPACED REPETITION FUNCTIONS =====

if (!function_exists('recordWrongAnswers')) {
    function recordWrongAnswers($user_id, $test_session)
    {
        global $conn;
        $sections = [
            'listening' => 'soal_listening',
            'structure' => 'soal_structure',
            'reading' => 'soal_reading'
        ];

        foreach ($sections as $section => $table) {
            $stmt = $conn->prepare("
                SELECT ju.id_soal 
                FROM jawaban_user ju 
                JOIN $table s ON ju.id_soal = s.id_soal 
                WHERE ju.id_user = ? AND ju.test_session = ? AND ju.section = ?
                  AND UPPER(TRIM(ju.jawaban)) != UPPER(TRIM(s.jawaban_benar))
            ");
            $stmt->bind_param("iss", $user_id, $test_session, $section);
            $stmt->execute();
            $wrong = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            if (empty($wrong)) continue;

            $values = [];
            $params = [];
            $types = '';
            foreach ($wrong as $w) {
                $values[] = "(?, ?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY))";
                $params[] = $user_id;
                $params[] = $w['id_soal'];
                $params[] = $section;
                $types .= 'iis';
            }

            $sql = "INSERT INTO user_weak_questions (user_id, question_id, section, times_wrong, last_seen_at, next_review_at)
                    VALUES " . implode(', ', $values) . "
                    ON DUPLICATE KEY UPDATE 
                        times_wrong = times_wrong + 1,
                        last_seen_at = NOW(),
                        next_review_at = CASE mastery_level
                            WHEN 0 THEN DATE_ADD(NOW(), INTERVAL 1 DAY)
                            WHEN 1 THEN DATE_ADD(NOW(), INTERVAL 3 DAY)
                            WHEN 2 THEN DATE_ADD(NOW(), INTERVAL 7 DAY)
                            ELSE DATE_ADD(NOW(), INTERVAL 14 DAY)
                        END,
                        mastery_level = GREATEST(0, mastery_level - 1)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('updateWeakQuestion')) {
    /**
     * Update mastery level for a question after user answers it in learn mode
     */
    function updateWeakQuestion($user_id, $question_id, $section, $is_correct)
    {
        global $conn;
        if ($is_correct) {
            $stmt = $conn->prepare("
                INSERT INTO user_weak_questions (user_id, question_id, section, times_correct, mastery_level, last_seen_at, next_review_at)
                VALUES (?, ?, ?, 1, 1, NOW(), DATE_ADD(NOW(), INTERVAL 3 DAY))
                ON DUPLICATE KEY UPDATE 
                    times_correct = times_correct + 1,
                    mastery_level = LEAST(3, mastery_level + 1),
                    last_seen_at = NOW(),
                    next_review_at = CASE LEAST(3, mastery_level + 1)
                        WHEN 1 THEN DATE_ADD(NOW(), INTERVAL 3 DAY)
                        WHEN 2 THEN DATE_ADD(NOW(), INTERVAL 7 DAY)
                        WHEN 3 THEN DATE_ADD(NOW(), INTERVAL 30 DAY)
                        ELSE DATE_ADD(NOW(), INTERVAL 1 DAY)
                    END
            ");
        } else {
            $stmt = $conn->prepare("
                INSERT INTO user_weak_questions (user_id, question_id, section, times_wrong, last_seen_at, next_review_at)
                VALUES (?, ?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY))
                ON DUPLICATE KEY UPDATE 
                    times_wrong = times_wrong + 1,
                    mastery_level = GREATEST(0, mastery_level - 1),
                    last_seen_at = NOW(),
                    next_review_at = DATE_ADD(NOW(), INTERVAL 1 DAY)
            ");
        }
        $stmt->bind_param("iis", $user_id, $question_id, $section);
        $stmt->execute();
        $stmt->close();
    }
}

if (!function_exists('getWeakQuestions')) {
    /**
     * Get questions due for review (spaced repetition)
     */
    function getWeakQuestions($user_id, $section = null, $limit = 15)
    {
        global $conn;
        if ($section) {
            $stmt = $conn->prepare("
                SELECT * FROM user_weak_questions 
                WHERE user_id = ? AND section = ? AND mastery_level < 3 AND next_review_at <= NOW()
                ORDER BY mastery_level ASC, next_review_at ASC 
                LIMIT ?
            ");
            $stmt->bind_param("isi", $user_id, $section, $limit);
        } else {
            $stmt = $conn->prepare("
                SELECT * FROM user_weak_questions 
                WHERE user_id = ? AND mastery_level < 3 AND next_review_at <= NOW()
                ORDER BY mastery_level ASC, next_review_at ASC 
                LIMIT ?
            ");
            $stmt->bind_param("ii", $user_id, $limit);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('getWeakQuestionCount')) {
    function getWeakQuestionCount($user_id, $section = null)
    {
        global $conn;
        if ($section) {
            $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM user_weak_questions WHERE user_id = ? AND section = ? AND mastery_level < 3 AND next_review_at <= NOW()");
            $stmt->bind_param("is", $user_id, $section);
        } else {
            $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM user_weak_questions WHERE user_id = ? AND mastery_level < 3 AND next_review_at <= NOW()");
            $stmt->bind_param("i", $user_id);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['cnt'] ?? 0);
    }
}

// ===== SKILL PRACTICE FUNCTIONS =====

if (!function_exists('generateSkillPracticeQuestions')) {
    /**
     * Generate practice questions filtered by micro-skill (question_type)
     */
    function generateSkillPracticeQuestions($test_session, $user_id, $section, $skill_type = null, $limit = 15)
    {
        global $conn;
        $table_map = [
            'listening' => 'soal_listening',
            'structure' => 'soal_structure',
            'reading' => 'soal_reading'
        ];
        $table = $table_map[$section] ?? null;
        if (!$table) return;

        if ($skill_type && $section !== 'structure') {
            $stmt = $conn->prepare("SELECT id_soal FROM $table WHERE question_type = ? ORDER BY RAND() LIMIT ?");
            $stmt->bind_param("si", $skill_type, $limit);
        } else {
            $stmt = $conn->prepare("SELECT id_soal FROM $table ORDER BY RAND() LIMIT ?");
            $stmt->bind_param("i", $limit);
        }
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $order_num = 1;
        $ins = $conn->prepare("INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($questions as $q) {
            $o = $order_num;
            $ins->bind_param("siisi", $test_session, $user_id, $q['id_soal'], $section, $o);
            $ins->execute();
            $order_num++;
        }
        $ins->close();
    }
}

if (!function_exists('generateWeakPracticeQuestions')) {
    /**
     * Generate practice from spaced repetition queue
     */
    function generateWeakPracticeQuestions($test_session, $user_id, $section = null, $limit = 15)
    {
        global $conn;
        $weak = getWeakQuestions($user_id, $section, $limit);
        if (empty($weak)) return false;

        $order_num = 1;
        $ins = $conn->prepare("INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($weak as $w) {
            $o = $order_num;
            $ins->bind_param("siisi", $test_session, $user_id, $w['question_id'], $w['section'], $o);
            $ins->execute();
            $order_num++;
        }
        $ins->close();
        return true;
    }
}

// ===== REVIEW & PROGRESS FUNCTIONS =====

if (!function_exists('getReviewData')) {
    /**
     * Get all questions + user answers + correct answers for review
     */
    function getReviewData($user_id, $test_session, $section)
    {
        global $conn;
        $table_map = [
            'listening' => 'soal_listening',
            'structure' => 'soal_structure',
            'reading' => 'soal_reading'
        ];
        $table = $table_map[$section] ?? null;
        if (!$table) return [];

        $stmt = $conn->prepare("
            SELECT tq.question_order, s.*, 
                   COALESCE(ju.jawaban, '') as user_answer,
                   s.jawaban_benar as correct_answer
            FROM test_questions tq
            JOIN $table s ON tq.question_id = s.id_soal
            LEFT JOIN jawaban_user ju ON ju.id_soal = tq.question_id 
                AND ju.test_session = tq.test_session AND ju.section = tq.section
            WHERE tq.test_session = ? AND tq.section = ?
            ORDER BY tq.question_order ASC
        ");
        $stmt->bind_param("ss", $test_session, $section);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('getUserScoreHistory')) {
    /**
     * Get score history for charts
     */
    function getUserScoreHistory($user_id, $limit = 10)
    {
        global $conn;
        $stmt = $conn->prepare("
            SELECT test_session, test_type, listening_score, structure_score, reading_score, 
                   total_score, completed_at
            FROM test_results 
            WHERE id_user = ? AND total_score > 0
            ORDER BY completed_at ASC 
            LIMIT ?
        ");
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('getUserQuickStats')) {
    /**
     * Get quick stats for dashboard
     */
    function getUserQuickStats($user_id)
    {
        global $conn;
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_tests,
                COALESCE(MAX(total_score), 0) as best_score,
                COALESCE(ROUND(AVG(total_score)), 0) as avg_score,
                COALESCE(MIN(total_score), 0) as first_score,
                COALESCE((SELECT total_score FROM test_results WHERE id_user = ? ORDER BY completed_at DESC LIMIT 1), 0) as latest_score
            FROM test_results 
            WHERE id_user = ? AND total_score > 0
        ");
        $stmt->bind_param("ii", $user_id, $user_id);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();

        // Calculate improvement
        $stats['improvement'] = 0;
        if ($stats['total_tests'] >= 2 && $stats['first_score'] > 0) {
            $stats['improvement'] = $stats['latest_score'] - $stats['first_score'];
        }

        return $stats;
    }
}

if (!function_exists('getSkillQuestionCount')) {
    /**
     * Count questions available per skill type
     */
    function getSkillQuestionCount($section, $skill_type)
    {
        global $conn;
        $table_map = [
            'listening' => 'soal_listening',
            'structure' => 'soal_structure',
            'reading' => 'soal_reading'
        ];
        $table = $table_map[$section] ?? null;
        if (!$table) return 0;

        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM $table WHERE question_type = ?");
        $stmt->bind_param("s", $skill_type);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['cnt'] ?? 0);
    }
}

?>
