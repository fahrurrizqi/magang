<?php
// Shared demo data for consistent scores across result.php and export_pdf.php
// ALL functions guard with function_exists so test_helper.php's correct lookup tables win

if (!function_exists('getDemoTestData')) {
function getDemoTestData($user_id, $test_session)
{
    $listening_correct = 35;
    $structure_correct = 28;
    $reading_correct = 42;

    require_once __DIR__ . '/../includes/test_helper.php';

    $listening_score = calculateListeningScore($listening_correct);
    $structure_score = calculateStructureScore($structure_correct);
    $reading_score = calculateReadingScore($reading_correct);
    $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

    return [
        'listening_correct' => $listening_correct,
        'structure_correct' => $structure_correct,
        'reading_correct' => $reading_correct,
        'listening_score' => $listening_score,
        'structure_score' => $structure_score,
        'reading_score' => $reading_score,
        'total_score' => $total_score,
        'test_session' => $test_session,
        'completed_at' => date('Y-m-d H:i:s'),
        'test_type' => 'exam'
    ];
}
}

if (!function_exists('getScoreLevel')) {
function getScoreLevel($score)
{
    if ($score >= 600) return ['Advanced', 'success', 'Advanced proficiency'];
    if ($score >= 550) return ['Good', 'primary', 'Upper-intermediate proficiency'];
    if ($score >= 500) return ['Fair', 'warning', 'Intermediate proficiency'];
    if ($score >= 450) return ['Limited', 'info', 'Basic proficiency'];
    return ['Elementary', 'danger', 'Elementary proficiency'];
}
}

// Legacy scoring functions — kept ONLY for backward compatibility.
// test_helper.php has the correct TOEFL ITP lookup tables that take priority.
if (!function_exists('calculateListeningScore')) {
function calculateListeningScore($correct_answers) {
    // Fallback: use test_helper if available, otherwise approximate
    return round(31 + (($correct_answers / 50) * 37));
}
}
if (!function_exists('calculateStructureScore')) {
function calculateStructureScore($correct_answers) {
    return round(31 + (($correct_answers / 40) * 37));
}
}
if (!function_exists('calculateReadingScore')) {
function calculateReadingScore($correct_answers) {
    return round(31 + (($correct_answers / 50) * 37));
}
}
if (!function_exists('calculateTotalScore')) {
function calculateTotalScore($listening_score, $structure_score, $reading_score) {
    return round(($listening_score + $structure_score + $reading_score) * 10 / 3);
}
}
?>