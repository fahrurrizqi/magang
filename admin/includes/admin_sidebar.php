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
<div class="col-md-2 admin-sidebar p-0" id="adminSidebar">
    <div class="d-flex flex-column h-100">
        <!-- Header Section -->
        <div class="sidebar-header p-4 border-bottom border-dark-subtle">
            <div class="d-flex align-items-center gap-3">
                <div class="logo-container rounded-3 d-flex align-items-center justify-content-center"
                    style="width: 40px; height: 40px; background: rgba(255,255,255,0.1); color: #fff;">
                    <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                        <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo" class="sidebar-logo">
                    <?php else: ?>
                        <i class="fas fa-shield-alt fa-lg"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold text-white"><?php echo htmlspecialchars($website_title); ?></h6>
                    <small class="text-white-50" style="font-size: 0.75rem;">Admin Panel</small>
                </div>
            </div>
        </div>

        <!-- Navigation Section -->
        <div class="sidebar-nav flex-grow-1 p-3">
            <nav class="nav flex-column gap-1" role="navigation">
                <?php foreach ($grouped_nav as $group_key => $group): ?>
                    <?php if ($group_key !== 'main' && $admin_config['show_group_titles']): ?>
                        <div class="nav-group-title mt-3 mb-2 px-3">
                            <small class="text-uppercase fw-bold text-white-50"
                                style="font-size: 0.7rem; letter-spacing: 1px;"><?php echo $group['title']; ?></small>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($group['items'] as $url => $item): ?>
                        <?php if (hasAdminPermission($url, $user_role)): ?>
                            <a class="nav-link <?php echo ($current_page == $url) ? 'active' : ''; ?>" href="<?php echo $url; ?>"
                                title="<?php echo htmlspecialchars($item['description']); ?>">
                                <i class="fas <?php echo $item['icon']; ?> nav-icon"></i>
                                <span class="nav-text"><?php echo $item['title']; ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if ($group_key !== 'system' && count($grouped_nav) > 1): ?>
                        <div class="my-2 border-top border-dark-subtle mx-3 opacity-25"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- Footer Section -->
        <div class="sidebar-footer p-3 border-top border-dark-subtle bg-dark-subtle">
            <div class="d-flex align-items-center gap-3 mb-3 px-2">
                <div class="bg-white border rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 36px; height: 36px; color: #0f172a;">
                    <span class="fw-bold small">
                        <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'AD', 0, 2)); ?>
                    </span>
                </div>
                <div class="overflow-hidden">
                    <div class="text-white fw-bold small text-truncate">
                        <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?>
                    </div>
                    <div class="text-white-50 small" style="font-size: 0.7rem;">Administrator</div>
                </div>
            </div>
            <a href="logout.php"
                class="btn btn-outline-light w-100 btn-sm d-flex align-items-center justify-content-center gap-2 hover-danger">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</div>

<style>
    /* Modern Admin Sidebar Styles - Dark Theme */
    .admin-sidebar {
        background: #0f172a; /* Slate 900 */
        border-right: 1px solid #1e293b;
        transition: transform 0.3s ease;
        color: #94a3b8;
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: 100;
        overflow-y: auto;
        height: 100vh;
    }

    .border-dark-subtle {
        border-color: #1e293b !important;
    }

    .bg-dark-subtle {
        background-color: #1e293b !important;
    }

    .nav-link {
        color: #94a3b8; /* Slate 400 */
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-weight: 500;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        transition: all 0.2s;
        border: 1px solid transparent;
    }

    .nav-link:hover {
        background-color: #1e293b;
        color: #ffffff;
    }

    .nav-link.active {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); /* Blue gradient active */
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }

    .nav-icon {
        width: 20px;
        text-align: center;
        margin-right: 0.75rem;
        opacity: 0.8;
    }
    
    .nav-link.active .nav-icon {
        opacity: 1;
    }

    .sidebar-logo {
        width: 24px;
        height: 24px;
        object-fit: contain;
    }

    /* Hover Danger Effect for Logout */
    .hover-danger:hover {
        background-color: #ef4444;
        border-color: #ef4444;
        color: white;
    }

    /* Mobile Responsiveness */
    .mobile-menu-toggle {
        display: none;
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1050;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #2563eb;
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        border: none;
        align-items: center;
        justify-content: center;
    }

    .mobile-menu-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1040;
        opacity: 0;
        transition: opacity 0.3s;
    }

    @media (max-width: 768px) {
        .admin-sidebar {
            transform: translateX(-100%);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 280px;
            z-index: 1045;
        }

        .admin-sidebar.show {
            transform: translateX(0);
        }

        .mobile-menu-toggle {
            display: flex;
        }

        .mobile-menu-overlay.show {
            display: block;
            opacity: 1;
        }
    }
</style>

<script>
    function toggleMobileMenu() {
        document.getElementById('adminSidebar').classList.toggle('show');
        document.querySelector('.mobile-menu-overlay').classList.toggle('show');
    }

    function closeMobileMenu() {
        document.getElementById('adminSidebar').classList.remove('show');
        document.querySelector('.mobile-menu-overlay').classList.remove('show');
    }

    // Auto-active based on current page if not set
    document.addEventListener('DOMContentLoaded', () => {
        const links = document.querySelectorAll('.nav-link');
        const currentPath = window.location.pathname.split('/').pop();
        links.forEach(link => {
            // Check if href matches current path 
            // Also handle index.php appearing as directory root
            const href = link.getAttribute('href');
            if (href === currentPath || (currentPath === '' && href === 'index.php') || (currentPath === 'index.php' && href === './')) {
                link.classList.add('active');
            }
        });
    });
</script>