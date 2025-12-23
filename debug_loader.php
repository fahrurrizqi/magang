<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Loading config...<br>";
require_once 'includes/config.php';
echo "Loading settings...<br>";
require_once 'includes/settings.php';
echo "Loading test_helper...<br>";
require_once 'includes/test_helper.php';
echo "Loading DetailedAnalysisHelper...<br>";
require_once 'includes/DetailedAnalysisHelper.php';

echo "All files loaded successfully.<br>";

if (function_exists('getDetailedAnalysis')) {
    echo "Function getDetailedAnalysis exists.<br>";
} else {
    echo "Function getDetailedAnalysis MISSING.<br>";
}

echo "Done.";
