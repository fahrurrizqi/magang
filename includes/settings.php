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
    return getSiteSetting('website_title', 'TOEFL ITP System');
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
?>