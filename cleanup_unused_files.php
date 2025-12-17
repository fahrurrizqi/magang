<?php
/**
 * Cleanup Unused Files Script
 * This script will identify and remove unused files from the project
 */

echo "=== TOEFL Project Cleanup Script ===\n\n";

// Define files to be removed
$files_to_remove = [
    // Root level files
    'generate_dummy_questions.php',
    'generate_dummy_audio.php', 
    'alter_tables_add_difficulty.php',
    'newest.zip',
    'uploadnew.zip',
    
    // Admin files
    'admin/test_sidebar.html',
    'admin/sidebar_backup.php',
    'admin/update_structure_table.php',
    
    // User files
    'user/test.php', // This is a duplicate/old version
    
    // Documentation files (optional - keep if needed for reference)
    'ADMIN_DESIGN_IMPROVEMENTS.md',
    'ADMIN_DYNAMIC_SETTINGS_UPDATE.md', 
    'ADMIN_SIDEBAR_REFACTOR.md',
    'CLEANUP_SUMMARY.md',
    'MANAGE_STRUCTURE_ENHANCEMENT.md',
    'MAROON_THEME_COMPLETE.md',
    'MAROON_THEME_SUMMARY.md',
    'MINIMALIST_DESIGN_SUMMARY.md',
    'SIDEBAR_BUG_FIX.md',
    'UPLOAD_FIX_SUMMARY.md'
];

// Define directories to check for empty state
$dirs_to_check = [
    'logs',
    '.qodo'
];

$removed_files = [];
$failed_removals = [];
$total_size_freed = 0;

echo "Scanning for files to remove...\n\n";

foreach ($files_to_remove as $file) {
    $full_path = __DIR__ . '/' . $file;
    
    if (file_exists($full_path)) {
        $file_size = filesize($full_path);
        
        echo "Found: $file (" . formatBytes($file_size) . ")\n";
        
        // Ask for confirmation for important files
        $important_files = ['user/test.php'];
        if (in_array($file, $important_files)) {
            echo "  WARNING: This file might be important. Remove? (y/N): ";
            $handle = fopen("php://stdin", "r");
            $line = fgets($handle);
            fclose($handle);
            
            if (trim(strtolower($line)) !== 'y') {
                echo "  Skipped.\n";
                continue;
            }
        }
        
        if (unlink($full_path)) {
            $removed_files[] = $file;
            $total_size_freed += $file_size;
            echo "  ✓ Removed\n";
        } else {
            $failed_removals[] = $file;
            echo "  ✗ Failed to remove\n";
        }
    } else {
        echo "Not found: $file (already removed or doesn't exist)\n";
    }
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "CLEANUP SUMMARY\n";
echo str_repeat("=", 50) . "\n";

echo "Files removed: " . count($removed_files) . "\n";
echo "Failed removals: " . count($failed_removals) . "\n";
echo "Total space freed: " . formatBytes($total_size_freed) . "\n\n";

if (!empty($removed_files)) {
    echo "Successfully removed:\n";
    foreach ($removed_files as $file) {
        echo "  - $file\n";
    }
    echo "\n";
}

if (!empty($failed_removals)) {
    echo "Failed to remove:\n";
    foreach ($failed_removals as $file) {
        echo "  - $file\n";
    }
    echo "\n";
}

// Check for empty directories
echo "Checking for empty directories...\n";
foreach ($dirs_to_check as $dir) {
    $full_dir_path = __DIR__ . '/' . $dir;
    if (is_dir($full_dir_path)) {
        $files = scandir($full_dir_path);
        $files = array_diff($files, ['.', '..']);
        
        if (empty($files)) {
            echo "Empty directory found: $dir\n";
            echo "  Remove empty directory? (y/N): ";
            $handle = fopen("php://stdin", "r");
            $line = fgets($handle);
            fclose($handle);
            
            if (trim(strtolower($line)) === 'y') {
                if (rmdir($full_dir_path)) {
                    echo "  ✓ Directory removed\n";
                } else {
                    echo "  ✗ Failed to remove directory\n";
                }
            } else {
                echo "  Skipped\n";
            }
        } else {
            echo "Directory not empty: $dir (" . count($files) . " items)\n";
        }
    }
}

// Check for unused uploaded files
echo "\nChecking for unused uploaded files...\n";
checkUnusedUploads();

// Generate cleanup report
generateCleanupReport($removed_files, $failed_removals, $total_size_freed);

echo "\nCleanup completed!\n";
echo "A detailed report has been saved to CLEANUP_REPORT.md\n";

function formatBytes($size, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $base = log($size, 1024);
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $units[floor($base)];
}

function checkUnusedUploads() {
    global $conn;
    
    // Check if database connection is available
    if (!isset($conn)) {
        require_once 'includes/config.php';
    }
    
    $upload_dirs = ['uploads/audio', 'uploads/settings'];
    
    foreach ($upload_dirs as $dir) {
        $full_dir = __DIR__ . '/' . $dir;
        if (!is_dir($full_dir)) continue;
        
        echo "Checking $dir...\n";
        
        $files = glob($full_dir . '/*');
        foreach ($files as $file) {
            $filename = basename($file);
            $is_used = false;
            
            if ($dir === 'uploads/audio') {
                // Check if audio file is referenced in database
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM audio_listening WHERE file_path LIKE ?");
                $search_pattern = "%$filename%";
                $stmt->bind_param("s", $search_pattern);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                $is_used = $result['count'] > 0;
            } elseif ($dir === 'uploads/settings') {
                // Check if settings file is referenced
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM site_settings WHERE setting_value LIKE ?");
                $search_pattern = "%$filename%";
                $stmt->bind_param("s", $search_pattern);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_assoc();
                $is_used = $result['count'] > 0;
            }
            
            if (!$is_used) {
                echo "  Unused file found: $filename\n";
                echo "    Remove? (y/N): ";
                $handle = fopen("php://stdin", "r");
                $line = fgets($handle);
                fclose($handle);
                
                if (trim(strtolower($line)) === 'y') {
                    if (unlink($file)) {
                        echo "    ✓ Removed\n";
                    } else {
                        echo "    ✗ Failed to remove\n";
                    }
                } else {
                    echo "    Skipped\n";
                }
            }
        }
    }
}

function generateCleanupReport($removed_files, $failed_removals, $total_size_freed) {
    $report = "# Project Cleanup Report\n\n";
    $report .= "Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    
    $report .= "## Summary\n\n";
    $report .= "- **Files removed**: " . count($removed_files) . "\n";
    $report .= "- **Failed removals**: " . count($failed_removals) . "\n";
    $report .= "- **Total space freed**: " . formatBytes($total_size_freed) . "\n\n";
    
    if (!empty($removed_files)) {
        $report .= "## Successfully Removed Files\n\n";
        foreach ($removed_files as $file) {
            $report .= "- `$file`\n";
        }
        $report .= "\n";
    }
    
    if (!empty($failed_removals)) {
        $report .= "## Failed Removals\n\n";
        foreach ($failed_removals as $file) {
            $report .= "- `$file`\n";
        }
        $report .= "\n";
    }
    
    $report .= "## File Categories Cleaned\n\n";
    $report .= "### Development/Testing Files\n";
    $report .= "- Dummy data generators\n";
    $report .= "- Test files and backups\n";
    $report .= "- Database migration scripts\n\n";
    
    $report .= "### Archive Files\n";
    $report .= "- ZIP archives (newest.zip, uploadnew.zip)\n";
    $report .= "- Backup files\n\n";
    
    $report .= "### Documentation Files\n";
    $report .= "- Development documentation\n";
    $report .= "- Change logs and summaries\n";
    $report .= "- Design documentation\n\n";
    
    $report .= "## Recommendations\n\n";
    $report .= "1. **Regular Cleanup**: Run this cleanup script periodically\n";
    $report .= "2. **Backup Important Files**: Always backup before cleanup\n";
    $report .= "3. **Version Control**: Use git to track important changes\n";
    $report .= "4. **Documentation**: Keep only essential documentation\n\n";
    
    $report .= "## Next Steps\n\n";
    $report .= "- [ ] Review remaining files for further cleanup opportunities\n";
    $report .= "- [ ] Optimize database for unused records\n";
    $report .= "- [ ] Check for unused CSS/JS files\n";
    $report .= "- [ ] Compress remaining assets\n";
    
    file_put_contents(__DIR__ . '/CLEANUP_REPORT.md', $report);
}
?>