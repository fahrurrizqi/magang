<?php
/**
 * Admin Configuration
 * Central configuration for admin panel
 */

// Admin navigation configuration
function getAdminNavigation()
{
    return [
        'index.php' => [
            'icon' => 'fa-tachometer-alt',
            'title' => 'Dashboard',
            'description' => 'Overview and statistics',
            'group' => 'main'
        ],
        'manage_listening.php' => [
            'icon' => 'fa-headphones',
            'title' => 'Listening',
            'description' => 'Manage listening questions',
            'group' => 'content'
        ],
        'manage_structure.php' => [
            'icon' => 'fa-spell-check',
            'title' => 'Structure',
            'description' => 'Manage structure questions',
            'group' => 'content'
        ],
        'manage_reading.php' => [
            'icon' => 'fa-book-open',
            'title' => 'Reading',
            'description' => 'Manage reading questions',
            'group' => 'content'
        ],
        'bulk_question_import.php' => [
            'icon' => 'fa-file-upload',
            'title' => 'Bulk Import',
            'description' => 'Import questions from text',
            'group' => 'content'
        ],
        'bulk_manager.php' => [
            'icon' => 'fa-database',
            'title' => 'Bulk Manager',
            'description' => 'Manage questions and files in bulk',
            'group' => 'content'
        ],
        'questions_factory.php' => [
            'icon' => 'fa-flask',
            'title' => 'Questions Factory',
            'description' => 'AI-powered question generation pipeline',
            'group' => 'ai'
        ],
        'questions_factory_setup.php' => [
            'icon' => 'fa-wrench',
            'title' => 'Questions Factory Setup',
            'description' => 'Run required migrations and seed reference examples',
            'group' => 'ai'
        ],
        'ai_generator_structure.php' => [
            'icon' => 'fa-sitemap',
            'title' => 'AI Generator Structure',
            'description' => 'Generate structure questions with AI',
            'group' => 'ai'
        ],
        'ai_generator_reading.php' => [
            'icon' => 'fa-magic',
            'title' => 'AI Generator Reading',
            'description' => 'Generate reading questions with AI',
            'group' => 'ai'
        ],
        'ai_generator_listening.php' => [
            'icon' => 'fa-headphones-alt',
            'title' => 'AI Generator Listening',
            'description' => 'Generate listening questions with AI',
            'group' => 'ai'
        ],
        'test_results.php' => [
            'icon' => 'fa-chart-line',
            'title' => 'Test Results',
            'description' => 'View and analyze test results',
            'group' => 'analytics'
        ],
        'users.php' => [
            'icon' => 'fa-users',
            'title' => 'Users',
            'description' => 'Manage system users',
            'group' => 'system'
        ],
        'settings.php' => [
            'icon' => 'fa-cog',
            'title' => 'Settings',
            'description' => 'System configuration',
            'group' => 'system'
        ],
        'certificate_config.php' => [
            'icon' => 'fa-certificate',
            'title' => 'Certificate Config',
            'description' => 'Customize certificate template',
            'group' => 'system'
        ],
        'ai_api_settings.php' => [
            'icon' => 'fa-robot',
            'title' => 'AI API Settings',
            'description' => 'Configure AI providers',
            'group' => 'system'
        ],
        // Assessment Engine Navigation
        'assessment_engine.php' => [
            'icon' => 'fa-cogs',
            'title' => 'Assessment Engine',
            'description' => 'Unified Assessment Engine Dashboard',
            'group' => 'assessment'
        ],
        'assessment_generator.php' => [
            'icon' => 'fa-magic',
            'title' => 'Generate Questions',
            'description' => 'Generate questions using various methods',
            'group' => 'assessment'
        ],
        'assessment_validation.php' => [
            'icon' => 'fa-check-circle',
            'title' => 'Validation Queue',
            'description' => 'Review and validate generated questions',
            'group' => 'assessment'
        ],
        'assessment_quality.php' => [
            'icon' => 'fa-chart-bar',
            'title' => 'Quality Dashboard',
            'description' => 'View quality metrics and insights',
            'group' => 'assessment'
        ],
        'assessment_templates.php' => [
            'icon' => 'fa-file-alt',
            'title' => 'Templates',
            'description' => 'Manage question templates',
            'group' => 'assessment'
        ],
        'assessment_grammar.php' => [
            'icon' => 'fa-spell-check',
            'title' => 'Grammar Rules',
            'description' => 'Manage grammar rules',
            'group' => 'assessment'
        ],
    ];
}

// Navigation groups configuration
function getAdminNavGroups()
{
    return [
        'main' => [
            'title' => 'Main',
            'order' => 1
        ],
        'content' => [
            'title' => 'Content Management',
            'order' => 2
        ],
        'ai' => [
            'title' => 'AI Tools',
            'order' => 3
        ],
        'assessment' => [
            'title' => 'Assessment Engine',
            'order' => 4
        ],
        'analytics' => [
            'title' => 'Analytics',
            'order' => 5
        ],
        'system' => [
            'title' => 'System',
            'order' => 6
        ]
    ];
}

// Get grouped navigation items
function getGroupedNavigation()
{
    $nav_items = getAdminNavigation();
    $nav_groups = getAdminNavGroups();
    $grouped = [];

    // Initialize groups
    foreach ($nav_groups as $group_key => $group_info) {
        $grouped[$group_key] = [
            'title' => $group_info['title'],
            'order' => $group_info['order'],
            'items' => []
        ];
    }

    // Group navigation items
    foreach ($nav_items as $url => $item) {
        $group = $item['group'] ?? 'main';
        if (isset($grouped[$group])) {
            $grouped[$group]['items'][$url] = $item;
        }
    }

    // Sort groups by order
    uasort($grouped, function ($a, $b) {
        return $a['order'] <=> $b['order'];
    });

    return $grouped;
}

// Check if user has permission for specific page
function hasAdminPermission($page, $user_role = null)
{
    if ($user_role === null) {
        $user_role = $_SESSION['role'] ?? '';
    }

    // Admin has access to all pages
    if ($user_role === 'admin') {
        return true;
    }

    // Define restricted pages for non-admin users
    $restricted_pages = [
        'users.php',
        'settings.php'
    ];

    return !in_array($page, $restricted_pages);
}

// Get current page info
function getCurrentPageInfo()
{
    $current_page = basename($_SERVER['PHP_SELF']);
    $nav_items = getAdminNavigation();

    return $nav_items[$current_page] ?? [
        'icon' => 'fa-file',
        'title' => 'Unknown Page',
        'description' => 'Page information not available',
        'group' => 'main'
    ];
}

// Admin panel configuration
function getAdminConfig()
{
    return [
        'sidebar_width' => '280px',
        'mobile_breakpoint' => '1200px',
        'enable_tooltips' => true,
        'enable_animations' => true,
        'show_group_titles' => true,
        'auto_collapse_mobile' => true,
        'debug_mode' => false
    ];
}
?>
