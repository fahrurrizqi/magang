<?php
/**
 * Reference Question Helper
 * 
 * Helper class for managing reference questions from PDF
 * Used by AI Generator to get example questions for generation
 */

require_once __DIR__ . '/config.php';

class ReferenceQuestionHelper
{
    /**
     * Get reference questions by section and part
     * 
     * @param string $section listening, structure, or reading
     * @param string $part a, b, c, structure, or written_expression
     * @param int $limit Number of questions to retrieve
     * @param string $testSource Optional filter by test source
     * @return array Array of reference questions
     */
    public static function getQuestions($section, $part, $limit = 5, $testSource = null)
    {
        global $conn;
        
        $sql = "SELECT * FROM reference_questions WHERE section = ? AND part = ?";
        $params = [$section, $part];
        $types = "ss";
        
        if ($testSource) {
            $sql .= " AND test_source = ?";
            $params[] = $testSource;
            $types .= "s";
        }
        
        $sql .= " ORDER BY RAND() LIMIT ?";
        $params[] = $limit;
        $types .= "i";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $questions = [];
        while ($row = $result->fetch_assoc()) {
            $row['options'] = json_decode($row['options'], true);
            $questions[] = $row;
        }
        
        return $questions;
    }
    
    /**
     * Get a single reference question by ID
     * 
     * @param int $id Question ID
     * @return array|null Question data or null
     */
    public static function getById($id)
    {
        global $conn;
        
        $stmt = $conn->prepare("SELECT * FROM reference_questions WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $row['options'] = json_decode($row['options'], true);
            return $row;
        }
        
        return null;
    }
    
    /**
     * Add a new reference question
     * 
     * @param array $data Question data
     * @return int|false Insert ID or false on failure
     */
    public static function add($data)
    {
        global $conn;
        
        $optionsJson = json_encode($data['options'] ?? []);
        
        $sql = "INSERT INTO reference_questions 
                (test_source, section, part, question_number, question_text, options, 
                 correct_answer, passage_text, audio_script, difficulty_level, skill_taxonomy, explanation)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssissssssss",
            $data['test_source'],
            $data['section'],
            $data['part'],
            $data['question_number'],
            $data['question_text'],
            $optionsJson,
            $data['correct_answer'],
            $data['passage_text'],
            $data['audio_script'],
            $data['difficulty_level'],
            $data['skill_taxonomy'],
            $data['explanation']
        );
        
        if ($stmt->execute()) {
            return $conn->insert_id;
        }
        
        return false;
    }
    
    /**
     * Update a reference question
     * 
     * @param int $id Question ID
     * @param array $data Updated data
     * @return bool Success or failure
     */
    public static function update($id, $data)
    {
        global $conn;
        
        $optionsJson = json_encode($data['options'] ?? []);
        
        $sql = "UPDATE reference_questions SET
                test_source = ?, section = ?, part = ?, question_number = ?,
                question_text = ?, options = ?, correct_answer = ?,
                passage_text = ?, audio_script = ?, difficulty_level = ?,
                skill_taxonomy = ?, explanation = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssissssssssi",
            $data['test_source'],
            $data['section'],
            $data['part'],
            $data['question_number'],
            $data['question_text'],
            $optionsJson,
            $data['correct_answer'],
            $data['passage_text'],
            $data['audio_script'],
            $data['difficulty_level'],
            $data['skill_taxonomy'],
            $data['explanation'],
            $id
        );
        
        return $stmt->execute();
    }
    
    /**
     * Delete a reference question
     * 
     * @param int $id Question ID
     * @return bool Success or failure
     */
    public static function delete($id)
    {
        global $conn;
        
        $stmt = $conn->prepare("DELETE FROM reference_questions WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }
    
    /**
     * Get count of reference questions
     * 
     * @param string $section Optional section filter
     * @param string $part Optional part filter
     * @return int Count
     */
    public static function getCount($section = null, $part = null)
    {
        global $conn;
        
        $sql = "SELECT COUNT(*) as cnt FROM reference_questions WHERE 1=1";
        
        if ($section) {
            $sql .= " AND section = '$section'";
        }
        if ($part) {
            $sql .= " AND part = '$part'";
        }
        
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();
        
        return (int)$row['cnt'];
    }
    
    /**
     * Format reference questions for AI prompt
     * 
     * @param array $questions Array of questions
     * @return string Formatted text for AI prompt
     */
    public static function formatForPrompt($questions)
    {
        $output = "";
        $num = 1;
        
        foreach ($questions as $q) {
            $output .= "\n--- EXAMPLE $num ---\n";
            
            // Add context if available
            if (!empty($q['passage_text'])) {
                $output .= "Passage Context: " . substr($q['passage_text'], 0, 200) . "...\n";
            }
            
            if (!empty($q['audio_script'])) {
                $output .= "Audio Script: " . substr($q['audio_script'], 0, 200) . "...\n";
            }
            
            // Add question
            $output .= "Question: " . $q['question_text'] . "\n";
            
            // Add options
            if (!empty($q['options']) && is_array($q['options'])) {
                foreach ($q['options'] as $letter => $text) {
                    $output .= "($letter) $text\n";
                }
            }
            
            // Add correct answer
            $output .= "Correct Answer: (" . $q['correct_answer'] . ")\n";
            
            // Add skill taxonomy if available
            if (!empty($q['skill_taxonomy'])) {
                $output .= "Skill Tested: " . $q['skill_taxonomy'] . "\n";
            }
            
            $output .= "--- END EXAMPLE $num ---\n";
            $num++;
        }
        
        return $output;
    }
    
    /**
     * Get statistics about reference questions
     * 
     * @return array Statistics
     */
    public static function getStats()
    {
        global $conn;
        
        $stats = [
            'total' => 0,
            'by_section' => [],
            'by_test' => []
        ];
        
        // Total count
        $result = $conn->query("SELECT COUNT(*) as cnt FROM reference_questions");
        $stats['total'] = (int)$result->fetch_assoc()['cnt'];
        
        // By section
        $result = $conn->query("SELECT section, COUNT(*) as cnt FROM reference_questions GROUP BY section");
        while ($row = $result->fetch_assoc()) {
            $stats['by_section'][$row['section']] = (int)$row['cnt'];
        }
        
        // By test source
        $result = $conn->query("SELECT test_source, COUNT(*) as cnt FROM reference_questions GROUP BY test_source");
        while ($row = $result->fetch_assoc()) {
            $stats['by_test'][$row['test_source']] = (int)$row['cnt'];
        }
        
        return $stats;
    }
    
    /**
     * Bulk insert questions
     * 
     * @param array $questions Array of question data
     * @return array Results with success count and errors
     */
    public static function bulkInsert($questions)
    {
        $results = [
            'success' => 0,
            'errors' => []
        ];
        
        foreach ($questions as $index => $q) {
            $result = self::add($q);
            if ($result) {
                $results['success']++;
            } else {
                $results['errors'][] = "Question $index: Failed to insert";
            }
        }
        
        return $results;
    }
}
