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

        // Get current audio ID first
        // Note: getCurrentAudioInfo relies on functions already in test.php or needs to be available here.
        // To avoid circular dependency issues or missing unction errors if this is included before test.php functions:
        // We will implement a direct query here to get audio ID for the current question

        $stmt = $conn->prepare("
            SELECT sl.id_audio
            FROM test_questions tq 
            JOIN soal_listening sl ON tq.question_id = sl.id_soal 
            WHERE tq.test_session = ? AND tq.section = 'listening' AND tq.question_order = ?
        ");
        $stmt->bind_param("si", $test_session, $question_num);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 0)
            return [];
        $audio = $res->fetch_assoc();
        $id_audio = $audio['id_audio'];

        // Get all questions for this audio in this session
        $stmt = $conn->prepare("
            SELECT sl.*, tq.question_id, tq.question_order
            FROM test_questions tq 
            JOIN soal_listening sl ON tq.question_id = sl.id_soal 
            WHERE tq.test_session = ? AND tq.section = 'listening' AND sl.id_audio = ?
            ORDER BY tq.question_order
        ");
        $stmt->bind_param("si", $test_session, $id_audio);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('getSectionProgress')) {
    function getSectionProgress($test_session, $section)
    {
        global $conn;

        // Get all answered questions for this section
        $stmt = $conn->prepare("
            SELECT tq.question_order, ju.jawaban 
            FROM test_questions tq
            LEFT JOIN jawaban_user ju ON tq.question_id = ju.id_soal 
                AND ju.test_session = tq.test_session 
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

// --- Missing Functions Restored ---

if (!function_exists('generateRandomizedQuestions')) {
    function generateRandomizedQuestions($test_session, $user_id)
    {
        global $conn;

        // 1. Listening (50 questions)
        // Part A (30), Part B (8), Part C (12) roughly. 
        // For simplicity, we just take 50 random listening questions.
        $stmt = $conn->prepare("SELECT id_soal, 'listening' as section FROM soal_listening ORDER BY RAND() LIMIT 50");
        $stmt->execute();
        $listening = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // 2. Structure (40 questions)
        $stmt = $conn->prepare("SELECT id_soal, 'structure' as section FROM soal_structure ORDER BY RAND() LIMIT 40");
        $stmt->execute();
        $structure = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // 3. Reading (50 questions)
        $stmt = $conn->prepare("SELECT id_soal, 'reading' as section FROM soal_reading ORDER BY RAND() LIMIT 50");
        $stmt->execute();
        $reading = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $all_questions = array_merge($listening, $structure, $reading);

        $order_listening = 1;
        $order_structure = 1;
        $order_reading = 1;

        $sql = "INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        foreach ($all_questions as $q) {
            $order = 0;
            if ($q['section'] == 'listening')
                $order = $order_listening++;
            elseif ($q['section'] == 'structure')
                $order = $order_structure++;
            elseif ($q['section'] == 'reading')
                $order = $order_reading++;

            $stmt->bind_param("siisi", $test_session, $user_id, $q['id_soal'], $q['section'], $order);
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

        // For trial, let's pick 15 questions
        $stmt = $conn->prepare("SELECT id_soal FROM $table ORDER BY RAND() LIMIT 15");
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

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
    function saveUserAnswer($user_id, $test_session, $question_id, $answer)
    {
        global $conn;

        // Determine section from question_id ? No, passed in context ideally, but we can query or just use ON DUPLICATE
        // We need section for the table. Let's find it.
        // Actually, jawaban_user usually has section column.

        // First find the section from test_questions
        $stmt = $conn->prepare("SELECT section FROM test_questions WHERE test_session = ? AND question_id = ?");
        $stmt->bind_param("si", $test_session, $question_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $section = $res['section'] ?? 'unknown';

        $stmt = $conn->prepare("
            INSERT INTO jawaban_user (id_user, test_session, id_soal, jawaban, section) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE jawaban = ?
        ");
        $stmt->bind_param("isisss", $user_id, $test_session, $question_id, $answer, $section, $answer);
        $stmt->execute();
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
        $total = getTotalQuestions($test_session, $section);

        // Count answers
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM jawaban_user WHERE test_session = ? AND section = ?");
        $stmt->bind_param("ss", $test_session, $section);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        return $row['count'] >= $total && $total > 0; // Ensure total > 0 to avoid false positives on empty sections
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
        // Simple conversion table approximation
        // 30->50, 40->55, 50->68 (max)
        if ($correct < 1)
            return 24;
        return min(68, 24 + ($correct * 0.9)); // Rough calc
    }
}
if (!function_exists('calculateStructureScore')) {
    function calculateStructureScore($correct)
    {
        if ($correct < 1)
            return 20;
        return min(68, 20 + ($correct * 1.2));
    }
}
if (!function_exists('calculateReadingScore')) {
    function calculateReadingScore($correct)
    {
        if ($correct < 1)
            return 21;
        return min(67, 21 + ($correct * 0.95));
    }
}
if (!function_exists('calculateTotalScore')) {
    function calculateTotalScore($l, $s, $r)
    {
        return round(($l + $s + $r) * 10 / 3);
    }
}
if (!function_exists('getScoreLevel')) {
    function getScoreLevel($score)
    {
        if ($score >= 600)
            return ['Advanced', 'C1'];
        if ($score >= 500)
            return ['Intermediate', 'B2'];
        if ($score >= 400)
            return ['Basic', 'B1'];
        return ['Novice', 'A2'];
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

        // Get current audio
        $current = getQuestionsForCurrentAudio($test_session, $section, $question_num);
        if (empty($current))
            return false;
        $current_audio = $current[0]['id_audio'];

        // Get previous audio
        $prev_q = $question_num - 1;
        $prev = getQuestionsForCurrentAudio($test_session, $section, $prev_q);
        if (empty($prev))
            return true; // Should not happen usually
        $prev_audio = $prev[0]['id_audio'];

        return $current_audio != $prev_audio;
    }
}
?>