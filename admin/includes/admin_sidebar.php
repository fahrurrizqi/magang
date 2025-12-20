<?php
/**
 * Admin Sidebar Component
 * Reusable sidebar for all admin pages
 */

// Include required files
if (!function_exists('getWebsiteTitle')) {
    require_once '../includes/settings.php';
}

// Include admin configuration
require_once 'admin_config.php';

// Active page detection
$current_page = basename($_SERVER['PHP_SELF']);

// Get website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get navigation configuration
$grouped_nav = getGroupedNavigation();
$admin_config = getAdminConfig();
$current_page_info = getCurrentPageInfo();

// Check user permissions
$user_role = $_SESSION['role'] ?? '';
?>

<!-- Mobile Menu Toggle -->
<button class="mobile-menu-toggle btn" onclick="toggleMobileMenu()" aria-label="Toggle mobile menu">
    <i class="fas fa-bars"></i>
</button>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" onclick="closeMobileMenu()"></div>

<!-- Admin Sidebar -->
<div class="col-md-3 col-lg-2 admin-sidebar p-0" id="adminSidebar">
    <div class="d-flex flex-column h-100">
        <!-- Header Section -->
        <div class="sidebar-header p-3">
            <div class="text-center mb-3">
                <div
                    class="logo-container bg-white rounded d-inline-flex align-items-center justify-content-center mb-2">
                    <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                        <img src="../<?php echo htmlspecialchars($website_logo); ?>"
                            alt="<?php echo htmlspecialchars($website_title); ?> Logo" class="sidebar-logo">
                    <?php else: ?>
                        <i class="fas fa-shield-alt sidebar-logo-icon"></i>
                    <?php endif; ?>
                </div>
                <h6 class="text-white mb-1 sidebar-title"><?php echo htmlspecialchars($website_title); ?></h6>
                <small class="text-white-50 sidebar-subtitle">Admin Panel</small>
            </div>
        </div>

        <!-- Navigation Section -->
        <div class="sidebar-nav flex-grow-1 px-3">
            <nav class="nav flex-column" role="navigation" aria-label="Admin navigation">
                <?php foreach ($grouped_nav as $group_key => $group): ?>
                    <?php if ($group_key !== 'main' && $admin_config['show_group_titles']): ?>
                        <div class="nav-group-title">
                            <small class="text-white-50"><?php echo $group['title']; ?></small>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($group['items'] as $url => $item): ?>
                        <?php if (hasAdminPermission($url, $user_role)): ?>
                            <a class="nav-link <?php echo ($current_page == $url) ? 'active' : ''; ?>" href="<?php echo $url; ?>"
                                title="<?php echo htmlspecialchars($item['description']); ?>" data-page="<?php echo $url; ?>">
                                <i class="fas <?php echo $item['icon']; ?> nav-icon"></i>
                                <span class="nav-text"><?php echo $item['title']; ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if ($group_key !== 'system' && count($grouped_nav) > 1): ?>
                        <div class="nav-divider"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- Footer Section -->
        <div class="sidebar-footer p-3 mt-auto">
            <div class="user-info text-center mb-2">
                <div class="user-card rounded p-2 mb-2">
                    <div class="d-flex align-items-center justify-content-center">
                        <div class="user-avatar bg-white rounded d-flex align-items-center justify-content-center me-2">
                            <span class="user-initials">
                                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 2)); ?>
                            </span>
                        </div>
                        <div class="user-details text-start">
                            <div class="user-name text-white small">
                                <?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                            <div class="user-role">Administrator</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-logout w-100" title="Logout from admin panel">
                <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
        </div>
    </div>
</div>

<!-- Sidebar Styles -->
<style>
    /* Admin Sidebar Specific Styles */
    .admin-sidebar {
        background: #2859bd;
        color: white;
        min-height: 100vh;
        border-right: 1px solid var(--border-gray);
        position: relative;
        z-index: 1000;
        height: 100vh;
        overflow-y: auto;
    }

    /* Header */
    .sidebar-header .logo-container {
        width: 40px;
        height: 40px;
    }

    .sidebar-logo {
        width: 24px;
        height: 24px;
        object-fit: contain;
    }

    .sidebar-logo-icon {
        color: #2859bd;
        font-size: 1.25rem;
    }

    .sidebar-title {
        font-size: 1rem;
        font-weight: 500;
        margin: 0;
    }

    .sidebar-subtitle {
        font-size: 0.75rem;
    }

    /* Navigation */
    .sidebar-nav {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
    }

    .sidebar-nav::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-nav::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 2px;
    }

    .nav-group-title {
        margin: 1rem 0 0.5rem 0;
        padding: 0 0.5rem;
    }

    .nav-group-title small {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 500;
    }

    .nav-link {
        position: relative;
        z-index: 1001;
        display: flex;
        align-items: center;
        text-decoration: none;
        color: rgba(255, 255, 255, 0.9);
        padding: 0.75rem 1rem;
        border-radius: 4px;
        margin: 0.125rem 0.5rem;
        transition: all 0.2s ease;
        font-weight: 400;
        font-size: 0.875rem;
        pointer-events: auto;
        cursor: pointer;
    }

    .nav-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        text-decoration: none;
        transform: translateX(2px);
    }

    .nav-link.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
        border-left: 3px solid white;
    }

    .nav-icon {
        width: 16px;
        text-align: center;
        margin-right: 0.75rem;
        flex-shrink: 0;
    }

    .nav-text {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nav-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 0.5rem 1rem;
    }

    /* Footer */
    .sidebar-footer .user-card {
        background: rgba(255, 255, 255, 0.1);
    }

    .user-avatar {
        width: 24px;
        height: 24px;
    }

    .user-initials {
        color: #2859bd;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .user-name {
        font-size: 0.8rem;
        line-height: 1.2;
    }

    .user-role {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.7rem;
        line-height: 1;
    }

    .btn-logout {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 4px;
        padding: 0.5rem;
        font-size: 0.875rem;
        transition: all 0.2s ease;
    }

    .btn-logout:hover {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border-color: rgba(255, 255, 255, 0.3);
    }

    /* Mobile Responsive */
    @media (max-width: 1200px) {
        .admin-sidebar {
            position: fixed;
            left: -100%;
            top: 0;
            z-index: 1050;
            transition: left 0.3s ease;
            width: 280px;
            height: 100vh;
            overflow-y: auto;
        }

        .admin-sidebar.show {
            left: 0;
        }
    }

    @media (max-width: 768px) {
        .admin-sidebar {
            width: 260px;
        }

        .nav-text {
            font-size: 0.8rem;
        }

        .sidebar-title {
            font-size: 0.9rem;
        }
    }
</style>

<!-- Sidebar JavaScript -->
<script>
    /**
     * Mobile menu functionality
     */
    function toggleMobileMenu() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.querySelector('.mobile-menu-overlay');

        if (sidebar && overlay) {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');

            // Update aria attributes for accessibility
            const isOpen = sidebar.classList.contains('show');
            sidebar.setAttribute('aria-hidden', !isOpen);
        }
    }

    function closeMobileMenu() {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.querySelector('.mobile-menu-overlay');

        if (sidebar && overlay) {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            sidebar.setAttribute('aria-hidden', 'true');
        }
    }

    /**
     * Initialize sidebar functionality
     */
    document.addEventListener('DOMContentLoaded', function () {
        // Ensure all nav links are clickable and accessible
        const navLinks = document.querySelectorAll('.admin-sidebar .nav-link');
        console.log(`Admin Sidebar: Found ${navLinks.length} navigation links`);

        navLinks.forEach((link, index) => {
            // Add click handler for mobile menu close
            link.addEventListener('click', function (e) {
                const linkText = link.querySelector('.nav-text')?.textContent || 'Unknown';
                console.log(`Admin Sidebar: Clicked "${linkText}"`);

                // Close mobile menu if open on mobile
                if (window.innerWidth < 1200) {
                    setTimeout(closeMobileMenu, 100);
                }
            });

            // Ensure proper accessibility
            link.setAttribute('role', 'menuitem');

            // Ensure link is clickable
            link.style.pointerEvents = 'auto';
            link.style.cursor = 'pointer';
            link.style.position = 'relative';
            link.style.zIndex = '1002';
        });

        // Close mobile menu on window resize if screen becomes large
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1200) {
                closeMobileMenu();
            }
        });

        // Handle escape key to close mobile menu
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && window.innerWidth < 1200) {
                closeMobileMenu();
            }
        });

        // Set initial aria-hidden state
        const sidebar = document.getElementById('adminSidebar');
        if (sidebar && window.innerWidth < 1200) {
            sidebar.setAttribute('aria-hidden', 'true');
        }

        // Debug logging
        console.log('Admin Sidebar: Initialized successfully');
        console.log('Admin Sidebar: Current page:', '<?php echo $current_page; ?>');
    });

    /**
     * Add smooth scrolling for long navigation lists
     */
    function scrollToActiveNav() {
        const activeLink = document.querySelector('.admin-sidebar .nav-link.active');
        if (activeLink) {
            activeLink.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest'
            });
        }
    }

    // Scroll to active navigation item on load
    window.addEventListener('load', function () {
        setTimeout(scrollToActiveNav, 500);
    });
</script>