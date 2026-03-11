<?php
/**
 * Theme Loader
 * Include this file in <head> AFTER static CSS <link> tags.
 * It outputs a <style> block that overrides CSS custom properties
 * based on theme colors stored in the site_settings table.
 *
 * Usage in any PHP page:
 *   <?php include __DIR__ . '/theme_loader.php'; ?>
 *   or from user/ or admin/ directories:
 *   <?php include __DIR__ . '/../includes/theme_loader.php'; ?>
 */

// Ensure settings.php is loaded (it loads config.php too)
if (!function_exists('getThemeCSS')) {
    require_once __DIR__ . '/settings.php';
}

// Output the dynamic CSS custom property overrides
echo getThemeCSS();
?>
