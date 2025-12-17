<?php
// Shared demo data for consistent scores across result.php and export_pdf.php

function getDemoTestData($user_id, $test_session) {
    // Fixed demo scores for consistency
    $listening_correct = 35;
    $structure_correct = 28;
    $reading_correct = 42;
    
    // Calculate TOEFL scores using standard formula
    $listening_score = round(31 + (($listening_correct / 48) * 37));
    $structure_score = round(31 + (($structure_correct / 40) * 37));
    $reading_score = round(31 + (($reading_correct / 50) * 37));
    $total_score = round(($listening_score + $structure_score + $reading_score) * 10 / 3);
    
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

function getScoreLevel($score) {
    if ($score >= 600) return ['Excellent', 'success', 'University level proficiency'];
    if ($score >= 550) return ['Good', 'primary', 'Advanced proficiency'];
    if ($score >= 500) return ['Fair', 'warning', 'Intermediate proficiency'];
    if ($score >= 450) return ['Limited', 'info', 'Basic proficiency'];
    return ['Weak', 'danger', 'Elementary proficiency'];
}
?>