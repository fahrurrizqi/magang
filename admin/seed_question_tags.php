<?php
// admin/seed_question_tags.php
require_once '../includes/config.php';

// Check admin
// session_start();
// if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
//    die("Access denied. Admin only.");
// }

echo "<h1>Seeding Question Tags...</h1>";

// ==========================================
// 1. LISTENING TAGS
// ==========================================
// Standard TOEFL ITP Pattern:
// Part A (1-30): Short Dialogues
// - Types: Detailed Meaning, Inference, Idioms, Suggestions, Negative Expressions
// Part B (31-38): Long Conversations
// - Types: Main Idea, Detail, Inference
// Part C (39-50): Talks/Lectures
// - Types: Main Idea, Detail, Inference

$listening_types_part_a = ['Detail Question', 'Inference', 'Idiomatic Expression', 'Suggestion', 'Negative Statement', 'Passive Voice', 'Who/Where'];
$listening_types_part_bc = ['Main Idea', 'Detail Question', 'Inference', 'Speaker Purpose'];

// Get all listening questions
// Get all listening questions joined with audio to know the part
$stmt = $conn->prepare("
    SELECT sl.id_soal, al.tipe_part 
    FROM soal_listening sl 
    JOIN audio_listening al ON sl.id_audio = al.id_audio 
    WHERE sl.question_type IS NULL OR sl.question_type = ''
");
$stmt->execute();
$result = $stmt->get_result();

$count_l = 0;
while ($row = $result->fetch_assoc()) {
    $type = 'General Listening';

    // Assign random type based on Part
    if ($row['tipe_part'] == 'A') {
        $type = $listening_types_part_a[array_rand($listening_types_part_a)];
    } else {
        $type = $listening_types_part_bc[array_rand($listening_types_part_bc)];
    }

    $upd = $conn->prepare("UPDATE soal_listening SET question_type = ? WHERE id_soal = ?");
    $upd->bind_param("si", $type, $row['id_soal']);
    $upd->execute();
    $count_l++;
}

echo "<p>Updated $count_l Listening questions.</p>";


// ==========================================
// 2. READING TAGS
// ==========================================
// Standard Reading Types:
// Main Idea, Stated Detail, Unstated Detail, Inference, Vocabulary, Reference

$reading_types = ['Main Idea', 'Stated Detail', 'Unstated Detail', 'Inference', 'Vocabulary', 'Reference', 'Sentence Insertion'];

// Get all reading questions
$stmt = $conn->prepare("SELECT id_soal FROM soal_reading WHERE question_type IS NULL OR question_type = ''");
$stmt->execute();
$result = $stmt->get_result();

$count_r = 0;
while ($row = $result->fetch_assoc()) {
    $type = $reading_types[array_rand($reading_types)];

    $upd = $conn->prepare("UPDATE soal_reading SET question_type = ? WHERE id_soal = ?");
    $upd->bind_param("si", $type, $row['id_soal']);
    $upd->execute();
    $count_r++;
}

echo "<p>Updated $count_r Reading questions.</p>";

echo "<h3>Refining Structure...</h3>";
// Structure usually has 'part' A or B already, but make sure `question_type` is mapped if needed or stick to 'part'.
// The current system uses 'part' for structure analysis, which is fine.

echo "<p>Done! <a href='../index.php'>Back to Home</a></p>";
?>