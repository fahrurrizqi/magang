<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting debug...<br>";

try {
    session_start();
    echo "Session started<br>";
    
    require_once '../includes/config.php';
    echo "Config loaded<br>";
    
    require_once '../includes/settings.php';
    echo "Settings loaded<br>";
    
    require_once '../includes/test_helper.php';
    echo "Test helper loaded<br>";
    
    // Check if user is logged in and is student
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
        echo "User not logged in or not student<br>";
        header("Location: ../login.php");
        exit();
    }
    
    echo "User check passed<br>";
    
    // Test website settings
    $website_title = getWebsiteTitle();
    $website_logo = getWebsiteLogo();
    echo "Website settings loaded: " . $website_title . "<br>";
    
    // Simple test data
    $test_type = $_GET['type'] ?? 'exam';
    $listening_correct = 35;
    $structure_correct = 28;
    $reading_correct = 42;
    
    echo "Test data set<br>";
    
    // Simple score calculation using standard lookup tables
    $listening_score = calculateListeningScore($listening_correct);
    $structure_score = calculateStructureScore($structure_correct);
    $reading_score = calculateReadingScore($reading_correct);
    $total_score = calculateTotalScore($listening_score, $structure_score, $reading_score);
    
    echo "Scores calculated: L=$listening_score, S=$structure_score, R=$reading_score, Total=$total_score<br>";
    
    function getScoreLevel($score) {
        if ($score >= 600) return ['Excellent', 'success', 'University level proficiency'];
        if ($score >= 550) return ['Good', 'primary', 'Advanced proficiency'];
        if ($score >= 500) return ['Fair', 'warning', 'Intermediate proficiency'];
        if ($score >= 450) return ['Limited', 'info', 'Basic proficiency'];
        return ['Weak', 'danger', 'Elementary proficiency'];
    }
    
    $level = getScoreLevel($total_score);
    echo "Level calculated: " . $level[0] . "<br>";
    
    echo "All calculations successful!<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
}

echo "Debug completed.";
?>