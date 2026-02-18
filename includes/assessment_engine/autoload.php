<?php
/**
 * Assessment Engine Autoloader
 * Handles automatic class loading for the assessment engine components
 * 
 * Usage: require_once 'includes/assessment_engine/autoload.php';
 */

spl_autoload_register(function ($class_name) {
    // Define the base directory for assessment engine classes
    $base_dir = __DIR__ . '/';
    
    // Map class names to file names
    $class_map = [
        'AssessmentEngine' => 'AssessmentEngine.php',
        'TemplateGenerator' => 'TemplateGenerator.php',
        'PassageGenerator' => 'PassageGenerator.php',
        'GrammarGenerator' => 'GrammarGenerator.php',
        'MinimalModificationProtocol' => 'MinimalModificationProtocol.php',
        'ValidationEngine' => 'ValidationEngine.php',
        'QualityAssessor' => 'QualityAssessor.php'
    ];
    
    // Check if the class is in our map
    if (isset($class_map[$class_name])) {
        $file = $base_dir . $class_map[$class_name];
        if (file_exists($file)) {
            require_once $file;
            return true;
        }
    }
    
    // Try to find the class file by convention
    $file = $base_dir . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
        return true;
    }
    
    return false;
});

/**
 * Helper function to get global database connection
 * Uses the existing $conn from config.php
 */
function getAssessmentEngineDB() {
    global $conn;
    return $conn;
}

/**
 * Helper function to include required files for Assessment Engine
 */
function loadAssessmentEngineDependencies() {
    // Load config if not already loaded
    if (!isset($GLOBALS['conn'])) {
        require_once __DIR__ . '/../config.php';
    }
    
    // Load AI helper if available
    if (file_exists(__DIR__ . '/../ai_helper.php')) {
        require_once __DIR__ . '/../ai_helper.php';
    }
}
