<?php
// Test PDF Generation using Dompdf
require_once 'includes/settings.php';
require_once 'includes/PdfHelper.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PDF Generation Test (Dompdf)</h2>";

if (file_exists('vendor/autoload.php')) {
    echo "<p style='color: green;'>✅ Vendor autoload found</p>";
} else {
    echo "<p style='color: red;'>❌ Vendor autoload NOT found (Composer install failed?)</p>";
}

if (class_exists('Dompdf\Dompdf')) {
    echo "<p style='color: green;'>✅ Dompdf class found</p>";
} else {
    echo "<p style='color: red;'>❌ Dompdf class NOT found</p>";
    $output = shell_exec('composer show');
    echo "<pre>Composer packages:\n$output</pre>";
}

echo "<p>Generating PDF...</p>";

$html = '
    <html>
    <head>
        <style>
            body { font-family: sans-serif; }
            h1 { color: #2859bd; }
            p { font-size: 14px; }
            .box { border: 1px solid #ccc; padding: 10px; background: #f9f9f9; }
        </style>
    </head>
    <body>
        <h1>Test PDF Generation</h1>
        <p>If you can read this, Dompdf is working correctly on Railway!</p>
        <div class="box">
            <p><strong>Environment:</strong> Railway</p>
            <p><strong>Library:</strong> Dompdf (replaced mPDF)</p>
            <p><strong>GD Extension:</strong> Not required</p>
        </div>
    </body>
    </html>
';

try {
    attemptPdfGeneration($html, 'test-dompdf.pdf', 'P');
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ PDF Generation Error: " . $e->getMessage() . "</p>";
}
