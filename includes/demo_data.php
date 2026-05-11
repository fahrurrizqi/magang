<?php
// Shared demo data for consistent scores across result.php and export_pdf.php

function getDemoTestData($user_id, $test_session)
{
    // Fixed demo scores for consistency
    $listening_correct = 35;
    $structure_correct = 28;
    $reading_correct = 42;

    require_once __DIR__ . '/../includes/test_helper.php';

    // Calculate TOEFL scores using standard lookup tables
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

function getScoreLevel($score)
{
    if ($score >= 600)
        return ['Excellent', 'success', 'University level proficiency'];
    if ($score >= 550)
        return ['Good', 'primary', 'Advanced proficiency'];
    if ($score >= 500)
        return ['Fair', 'warning', 'Intermediate proficiency'];
    if ($score >= 450)
        return ['Limited', 'info', 'Basic proficiency'];
    return ['Weak', 'danger', 'Elementary proficiency'];
}

// TOEFL PBT Scoring Functions
// Each section is scored from 31-68 based on correct answers

function calculateListeningScore($correct_answers)
{
    // Listening: 48 questions total
    // Formula: 31 + (correct/48) * 37
    return round(31 + (($correct_answers / 48) * 37));
}

function calculateStructureScore($correct_answers)
{
    // Structure: 40 questions total
    // Formula: 31 + (correct/40) * 37
    return round(31 + (($correct_answers / 40) * 37));
}

function calculateReadingScore($correct_answers)
{
    // Reading: 50 questions total
    // Formula: 31 + (correct/50) * 37
    return round(31 + (($correct_answers / 50) * 37));
}

function calculateTotalScore($listening_score, $structure_score, $reading_score)
{
    // Total score formula: (Listening + Structure + Reading) * 10 / 3
    // Range: 310-677
    return round(($listening_score + $structure_score + $reading_score) * 10 / 3);
}
?>