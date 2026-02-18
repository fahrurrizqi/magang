<?php
/**
 * ReferenceQuestionHelper
 *
 * Provides a stable interface for fetching and formatting reference questions
 * used for few-shot prompting in QuestionFactoryHelper.
 */

require_once __DIR__ . '/config.php';

class ReferenceQuestionHelper
{
    /**
     * Fetch reference questions.
     *
     * @param string $section structure|reading|listening
     * @param string $part a|b|c|structure|written_expression
     * @param int $limit
     * @param array $filters (optional) ['test_source' => 'practice_test_a']
     * @return array
     */
    public static function getQuestions($section, $part, $limit = 10, $filters = [])
    {
        global $conn;

        $section = trim((string)$section);
        $part = trim((string)$part);
        $limit = (int)$limit;
        if ($limit < 1) {
            $limit = 1;
        }
        if ($limit > 200) {
            $limit = 200;
        }

        $sql = "SELECT id, test_source, section, part, question_number, question_text, options, correct_answer, passage_text, audio_script, difficulty_level, skill_taxonomy, explanation\n"
            . "FROM reference_questions\n"
            . "WHERE section = ? AND part = ?";

        $params = [$section, $part];
        $types = 'ss';

        if (!empty($filters['test_source'])) {
            $sql .= " AND test_source = ?";
            $params[] = (string)$filters['test_source'];
            $types .= 's';
        }

        $sql .= " ORDER BY RAND() LIMIT ?";
        $params[] = $limit;
        $types .= 'i';

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare reference question query');
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $row['options'] = $row['options'] ? json_decode($row['options'], true) : null;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Format reference questions as compact JSON for few-shot prompting.
     */
    public static function formatForPrompt($questions)
    {
        $out = [];
        foreach ((array)$questions as $q) {
            $out[] = [
                'section' => $q['section'] ?? null,
                'part' => $q['part'] ?? null,
                'question_text' => $q['question_text'] ?? null,
                'options' => $q['options'] ?? null,
                'correct_answer' => $q['correct_answer'] ?? null,
                'passage_text' => $q['passage_text'] ?? null,
                'audio_script' => $q['audio_script'] ?? null,
            ];
        }

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Stats for admin dashboard.
     */
    public static function getStats()
    {
        global $conn;

        $stats = [
            'total' => 0,
            'by_section' => [],
            'by_section_part' => [],
        ];

        $res = $conn->query("SELECT COUNT(*) AS cnt FROM reference_questions");
        if ($res) {
            $stats['total'] = (int)($res->fetch_assoc()['cnt'] ?? 0);
        }

        $res = $conn->query("SELECT section, COUNT(*) AS cnt FROM reference_questions GROUP BY section");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $stats['by_section'][$row['section']] = (int)$row['cnt'];
            }
        }

        $res = $conn->query("SELECT section, part, COUNT(*) AS cnt FROM reference_questions GROUP BY section, part");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $key = $row['section'] . '/' . $row['part'];
                $stats['by_section_part'][$key] = (int)$row['cnt'];
            }
        }

        return $stats;
    }
}
