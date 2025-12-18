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
?>