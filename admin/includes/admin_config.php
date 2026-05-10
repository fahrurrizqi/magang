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
        // 'bulk_manager.php' => [
        //     'icon' => 'fa-database',
        //     'title' => 'Bulk Manager',
        //     'description' => 'Manage questions and files in bulk',
        //     'group' => 'content'
        // ],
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
        // 'ai_generator_structure.php' => [
        //     'icon' => 'fa-sitemap',
        //     'title' => 'AI Generator Structure',
        //     'description' => 'Generate structure questions with AI',
        //     'group' => 'ai'
        // ],
        // 'ai_generator_reading.php' => [
        //     'icon' => 'fa-magic',
        //     'title' => 'AI Generator Reading',
        //     'description' => 'Generate reading questions with AI',
        //     'group' => 'ai'
        // ],
        // 'ai_generator_listening.php' => [
        //     'icon' => 'fa-headphones-alt',
        //     'title' => 'AI Generator Listening',
        //     'description' => 'Generate listening questions with AI',
        //     'group' => 'ai'
        // ],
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
        'ai_api_settings.php' => [
            'icon' => 'fa-robot',
            'title' => 'AI Settings',
            'description' => 'Manage AI API keys and models',
            'group' => 'system'
        ],
        'certificate_config.php' => [
            'icon' => 'fa-certificate',
            'title' => 'Certificate Config',
            'description' => 'Customize certificate template',
            'group' => 'system'
        ],
        'manage_packages.php' => [
            'icon' => 'fa-box',
            'title' => 'Test Packages',
            'description' => 'Manage test packages and pricing',
            'group' => 'content'
        ],
        'payment_settings.php' => [
            'icon' => 'fa-credit-card',
            'title' => 'Payment Settings',
            'description' => 'Configure Tripay payment gateway',
            'group' => 'payment'
        ],
        'payments.php' => [
            'icon' => 'fa-receipt',
            'title' => 'Payment History',
            'description' => 'View payment transactions',
            'group' => 'payment'
        ],
        'verify_payments.php' => [
            'icon' => 'fa-clipboard-check',
            'title' => 'Verify Payments',
            'description' => 'Manually verify GoPay manual transfer payments',
            'group' => 'payment'
        ],
        'manage_vouchers.php' => [
            'icon' => 'fa-ticket-alt',
            'title' => 'Manage Vouchers',
            'description' => 'Generate and manage voucher codes for partners',
            'group' => 'payment'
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
        'payment' => [
            'title' => 'Payment',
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
        'settings.php',
        'ai_api_settings.php'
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
