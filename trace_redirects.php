<?php
// trace_redirects.php
$cookie_file = __DIR__ . "/cookie.txt";
@unlink($cookie_file);

// 1. Login
$ch = curl_init("http://localhost/2026/itp/login.php");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'username' => 'arris',
    'password' => 'password',
    'login' => '1'
]));
$response = curl_exec($ch);
curl_close($ch);

// 2. Access Test Page (the one that loops)
$url = "http://localhost/2026/itp/user/test.php?section=listening&q=1&type=exam&package=sim-1";
$redirects = 0;

echo "Tracing: $url\n";

while ($redirects < 10) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_file);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_file);
    curl_setopt($ch, CURLOPT_HEADER, true); // We want headers
    curl_setopt($ch, CURLOPT_NOBODY, true); // No body needed to just get headers
    // Don't auto-follow redirects, we want to see them
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "STATUS: $status\n";
    if ($status == 301 || $status == 302 || $status == 303 || $status == 307 || $status == 308) {
        // Extract Location header
        if (preg_match('/^Location:\s*(.*)$/mi', $response, $matches)) {
            $prev_url = $url;
            $url = trim($matches[1]);
            if (!preg_match('/^http/', $url)) {
                // relative URL
                $url = "http://localhost/2026/itp/user/" . ltrim($url, '/');
            }
            echo "REDIRECT $redirects: $prev_url -> $url\n";
            $redirects++;
        } else {
            echo "NO LOCATION HEADER FOUND\n";
            break;
        }
    } else {
        echo "FINAL PAGE REACHED\n";
        break;
    }
}

if ($redirects >= 10) {
    echo "ERROR: Too many redirects (loop stopped at 10)\n";
}
