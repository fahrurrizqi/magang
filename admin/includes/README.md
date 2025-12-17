# Admin Includes Documentation

## Overview
Folder ini berisi komponen-komponen yang dapat digunakan kembali untuk admin panel.

## File Structure

```
admin/includes/
├── admin_sidebar.php     # Main sidebar component
├── admin_config.php      # Navigation and configuration
└── README.md            # This documentation
```

## Files Description

### 1. admin_sidebar.php
**Purpose**: Main sidebar component yang dapat digunakan di semua halaman admin.

**Features**:
- Responsive design dengan mobile menu
- Grouped navigation items
- User profile section
- Accessibility support
- Permission-based navigation
- Auto-scroll to active item

**Usage**:
```php
<?php include 'includes/admin_sidebar.php'; ?>
```

### 2. admin_config.php
**Purpose**: Central configuration untuk admin panel.

**Functions**:
- `getAdminNavigation()` - Returns navigation items array
- `getAdminNavGroups()` - Returns navigation groups configuration
- `getGroupedNavigation()` - Returns grouped navigation items
- `hasAdminPermission($page, $role)` - Check user permissions
- `getCurrentPageInfo()` - Get current page information
- `getAdminConfig()` - Get admin panel configuration

**Navigation Structure**:
```php
[
    'page.php' => [
        'icon' => 'fa-icon-name',
        'title' => 'Page Title',
        'description' => 'Page description for tooltips',
        'group' => 'group_name'
    ]
]
```

**Groups**:
- `main` - Dashboard
- `content` - Content management pages
- `ai` - AI tools and generators
- `analytics` - Reports and analytics
- `system` - System settings and user management

## Adding New Navigation Items

### Step 1: Add to admin_config.php
```php
// In getAdminNavigation() function
'new_page.php' => [
    'icon' => 'fa-new-icon',
    'title' => 'New Page',
    'description' => 'Description of the new page',
    'group' => 'content' // or appropriate group
]
```

### Step 2: Create the page file
Create `new_page.php` in the admin folder with proper structure.

### Step 3: Include sidebar
```php
// In your new page
<div class="row g-0">
    <?php include 'sidebar.php'; ?>
    <div class="col-md-9 col-lg-10 admin-content">
        <!-- Your content here -->
    </div>
</div>
```

## Adding New Groups

### Step 1: Add to getAdminNavGroups()
```php
'new_group' => [
    'title' => 'New Group Title',
    'order' => 6 // Set appropriate order
]
```

### Step 2: Update navigation items
Set the `group` property of navigation items to your new group name.

## Permission System

The sidebar supports role-based permissions:

```php
// Check if user has permission for a page
if (hasAdminPermission('users.php', $user_role)) {
    // Show navigation item
}
```

**Default Restrictions**:
- `users.php` - Admin only
- `settings.php` - Admin only  
- `ai_api_settings.php` - Admin only

## Customization

### Styling
The sidebar includes its own CSS. To customize:

1. Modify the `<style>` section in `admin_sidebar.php`
2. Or add custom CSS to your page after including the sidebar

### Configuration
Modify `getAdminConfig()` in `admin_config.php`:

```php
return [
    'sidebar_width' => '280px',
    'mobile_breakpoint' => '1200px',
    'enable_tooltips' => true,
    'enable_animations' => true,
    'show_group_titles' => true,
    'auto_collapse_mobile' => true,
    'debug_mode' => false
];
```

## Mobile Responsiveness

The sidebar automatically:
- Collapses on screens < 1200px
- Shows mobile menu toggle button
- Provides overlay for mobile menu
- Auto-closes when navigation item is clicked
- Supports swipe gestures (via CSS)

## Accessibility Features

- ARIA labels and roles
- Keyboard navigation support
- Screen reader friendly
- Focus management
- High contrast support

## JavaScript Functions

### Available Functions:
- `toggleMobileMenu()` - Toggle mobile menu
- `closeMobileMenu()` - Close mobile menu
- `scrollToActiveNav()` - Scroll to active navigation item

### Events:
- Auto-close on window resize
- Escape key to close mobile menu
- Click outside to close mobile menu

## Debugging

Enable debug mode in configuration:
```php
'debug_mode' => true
```

This will enable console logging for:
- Navigation initialization
- Link clicks
- Mobile menu actions
- Permission checks

## Best Practices

1. **Consistent Structure**: Always use the same HTML structure for admin pages
2. **Permission Checks**: Always check permissions before showing sensitive navigation items
3. **Responsive Design**: Test on different screen sizes
4. **Accessibility**: Ensure proper ARIA labels and keyboard navigation
5. **Performance**: Keep navigation items to a reasonable number

## Troubleshooting

### Common Issues:

1. **Links not clickable**:
   - Check z-index in CSS
   - Ensure proper HTML structure
   - Verify JavaScript initialization

2. **Mobile menu not working**:
   - Check JavaScript console for errors
   - Verify mobile breakpoint settings
   - Ensure proper CSS classes

3. **Navigation items not showing**:
   - Check user permissions
   - Verify file exists
   - Check navigation configuration

4. **Styling issues**:
   - Check CSS conflicts
   - Verify Bootstrap version compatibility
   - Check responsive breakpoints

## Migration from Old Sidebar

The new sidebar is backward compatible. Existing pages using:
```php
<?php include 'sidebar.php'; ?>
```

Will automatically use the new modular sidebar without any changes needed.

## Future Enhancements

Planned features:
- Dynamic navigation based on user permissions
- Breadcrumb integration
- Search functionality in navigation
- Collapsible groups
- Custom themes support