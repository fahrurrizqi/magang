<?php
// Test scoring calculations
require_once __DIR__ . '/includes/test_helper.php';

echo "<h2>TOEFL ITP Scoring Test</h2>";

// Demo data from demo_data.php
$listening_correct = 35;
$structure_correct = 28;
$reading_correct = 42;

echo "<h3>Demo Correct Answers:</h3>";
echo "Listening: $listening_correct / 50<br>";
echo "Structure: $structure_correct / 40<br>";
echo "Reading: $reading_correct / 50<br><br>";

// Calculate TOEFL scores using standard lookup tables
$listening_score = calculateListeningScore($listening_correct);
$structure_score = calculateStructureScore($structure_correct);
$reading_score = calculateReadingScore($reading_correct);
$total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);

echo "<h3>Calculated Section Scores (31-68 scale):</h3>";
echo "Listening: $listening_score<br>";
echo "Structure: $structure_score<br>";
echo "Reading: $reading_score<br><br>";

echo "<h3>Total Score Calculation:</h3>";
echo "Formula: (L + S + R) × 10 ÷ 3<br>";
echo "($listening_score + $structure_score + $reading_score) × 10 ÷ 3 = $total_score<br><br>";

// Verify percentages
$listening_percentage = ($listening_correct / 50) * 100;
$structure_percentage = ($structure_correct / 40) * 100;
$reading_percentage = ($reading_correct / 50) * 100;

echo "<h3>Accuracy Percentages:</h3>";
echo "Listening: " . round($listening_percentage, 1) . "%<br>";
echo "Structure: " . round($structure_percentage, 1) . "%<br>";
echo "Reading: " . round($reading_percentage, 1) . "%<br><br>";

// Score level
function getScoreLevel($score) {
    if ($score >= 600) return ['Advanced', 'success', 'Advanced proficiency'];
    if ($score >= 550) return ['Good', 'primary', 'Upper-intermediate proficiency'];
    if ($score >= 500) return ['Fair', 'warning', 'Intermediate proficiency'];
    if ($score >= 450) return ['Limited', 'info', 'Basic proficiency'];
    return ['Elementary', 'danger', 'Elementary proficiency'];
}

$level = getScoreLevel($total_score);
echo "<h3>Proficiency Level:</h3>";
echo "Score: $total_score = {$level[0]} ({$level[2]})<br><br>";

// Test different score scenarios
echo "<h3>Score Range Tests:</h3>";
$test_scores = [677, 600, 550, 500, 450, 310];
foreach ($test_scores as $test_score) {
    $test_level = getScoreLevel($test_score);
    echo "Score $test_score: {$test_level[0]} - {$test_level[2]}<br>";
}

echo "<br><h3>TOEFL ITP Score Scale Verification:</h3>";
echo "Section scores: 31-68 (range of 37 points)<br>";
echo "Total score: 310-677 (theoretical range)<br>";
echo "Maximum total: (68 + 68 + 68) × 10 ÷ 3 = " . round((68 + 68 + 68) * 10 / 3) . "<br>";
echo "Minimum total: (31 + 31 + 31) × 10 ÷ 3 = " . round((31 + 31 + 31) * 10 / 3) . "<br>";
?>