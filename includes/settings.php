<?php
// Settings helper functions

// Function to get setting value
function getSiteSetting($key, $default = '') {
    global $conn;
    
    // Check if connection exists
    if (!isset($conn)) {
        require_once __DIR__ . '/config.php';
    }
    
    try {
        $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc()['setting_value'];
        }
    } catch (Exception $e) {
        // If table doesn't exist or other error, return default
        return $default;
    }
    
    return $default;
}

// Function to get website title
function getWebsiteTitle() {
    return getSiteSetting('website_title', 'TOEFL® ITP Practice');
}

// Function to get website logo
function getWebsiteLogo() {
    return getSiteSetting('website_logo', '');
}

// Function to get website favicon
function getWebsiteFavicon() {
    return getSiteSetting('website_favicon', '');
}

// Function to get logo HTML
function getLogoHTML($class = '', $alt = 'Logo') {
    $logo = getWebsiteLogo();
    if (!empty($logo) && file_exists(__DIR__ . '/../' . $logo)) {
        return '<img src="' . htmlspecialchars($logo) . '" alt="' . htmlspecialchars($alt) . '" class="' . htmlspecialchars($class) . '">';
    }
    return '';
}

// Function to get favicon HTML
function getFaviconHTML() {
    $favicon = getWebsiteFavicon();
    if (!empty($favicon) && file_exists(__DIR__ . '/../' . $favicon)) {
        $ext = pathinfo($favicon, PATHINFO_EXTENSION);
        $type = 'image/x-icon';
        
        if ($ext == 'png') $type = 'image/png';
        elseif ($ext == 'jpg' || $ext == 'jpeg') $type = 'image/jpeg';
        elseif ($ext == 'gif') $type = 'image/gif';
        
        return '<link rel="icon" type="' . $type . '" href="' . htmlspecialchars($favicon) . '">';
    }
    return '';
}

function getComplianceDisclaimerHTML() {
    $disclaimer = 'TOEFL® is a registered trademark of ETS. This website is not endorsed or approved by ETS. All test items are original simulations for educational purposes only and do not represent actual ETS test content.';
    return '<div class="text-center small" style="opacity:0.8">' . htmlspecialchars($disclaimer) . '</div>';
}

function getCurrentLanguage() {
    $hl = $_GET['hl'] ?? '';
    $hl = strtolower($hl);
    if ($hl !== 'id' && $hl !== 'en') {
        $hl = 'en';
    }
    return $hl;
}

function buildUrlWithLang($lang) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['hl'] = $lang;
    $qs = http_build_query($query);
    return $scheme . '://' . $host . $path . (!empty($qs) ? ('?' . $qs) : '');
}

function getHreflangTags() {
    $current = getCurrentLanguage();
    $alt = $current === 'en' ? 'id' : 'en';
    $enUrl = buildUrlWithLang('en');
    $idUrl = buildUrlWithLang('id');
    $out = [];
    $out[] = '<link rel="alternate" hreflang="en" href="' . htmlspecialchars($enUrl) . '">';
    $out[] = '<link rel="alternate" hreflang="id" href="' . htmlspecialchars($idUrl) . '">';
    $out[] = '<link rel="alternate" hreflang="x-default" href="' . htmlspecialchars($current === 'en' ? $enUrl : $idUrl) . '">';
    return implode("\n", $out);
}
// ============================================================
// Theme Color Configuration
// ============================================================

/**
 * Get all theme color settings from database with defaults.
 */
function getThemeColors() {
    $defaults = [
        'theme_primary'        => '#1e40af',
        'theme_primary_hover'  => '#1d4ed8',
        'theme_primary_light'  => '#3b82f6',
        'theme_primary_dark'   => '#0f172a',
        'theme_accent'         => '#ffac00',
        'theme_body_bg'        => '#f0f4ff',
        'theme_hero_start'     => '#0f172a',
        'theme_hero_end'       => '#1e40af',
        'theme_navbar_bg'      => 'rgba(255,255,255,0.97)',
        'theme_footer_bg'      => '#0f172a',
    ];

    $colors = [];
    foreach ($defaults as $key => $default) {
        $colors[$key] = getSiteSetting($key, $default);
    }
    return $colors;
}

/**
 * Generate a <style> tag that overrides CSS custom properties
 * for both tg-theme.css and maroon-theme.css variables.
 * Call this in <head> AFTER static CSS <link> tags.
 */
function getThemeCSS() {
    $c = getThemeColors();

    // Build rgba helpers for box-shadows, etc.
    $primaryRgb = hexToRgb($c['theme_primary']);
    $rgbStr = $primaryRgb ? "{$primaryRgb['r']},{$primaryRgb['g']},{$primaryRgb['b']}" : '30,64,175';

    $css = "<style id=\"dynamic-theme\">\n:root {\n";
    // tg-theme variables
    $css .= "  --tg-blue: {$c['theme_primary']};\n";
    $css .= "  --tg-blue-hover: {$c['theme_primary_hover']};\n";
    $css .= "  --tg-blue-light: {$c['theme_primary_light']};\n";
    $css .= "  --tg-dark: {$c['theme_primary_dark']};\n";
    $css .= "  --tg-bg: {$c['theme_body_bg']};\n";
    // maroon-theme variables
    $css .= "  --maroon-primary: {$c['theme_primary']};\n";
    $css .= "  --maroon-secondary: {$c['theme_primary_hover']};\n";
    $css .= "  --maroon-light: {$c['theme_primary_light']};\n";
    $css .= "  --maroon-dark: {$c['theme_primary_dark']};\n";
    $css .= "  --accent: {$c['theme_accent']};\n";
    // modern-theme variables
    $css .= "  --primary: {$c['theme_primary']};\n";
    $css .= "  --primary-dark: {$c['theme_primary_hover']};\n";
    $css .= "  --primary-light: {$c['theme_primary_light']};\n";
    // shared helpers
    $css .= "  --theme-primary-rgb: {$rgbStr};\n";
    $css .= "}\n</style>\n";

    return $css;
}

/**
 * Convert hex color to RGB array.
 */
function hexToRgb($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) !== 6) return null;
    return [
        'r' => hexdec(substr($hex, 0, 2)),
        'g' => hexdec(substr($hex, 2, 2)),
        'b' => hexdec(substr($hex, 4, 2)),
    ];
}
?>
