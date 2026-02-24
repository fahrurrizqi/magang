<?php
require_once 'includes/config.php';
require_once 'includes/settings.php';
require_once 'includes/TripayHelper.php';

$tripay = new TripayHelper();
echo "Configured: " . ($tripay->isConfigured() ? "Yes" : "No") . "\n";
echo "Base URL: " . (getenv('TRIPAY_ENVIRONMENT') === 'production' ? 'Production' : 'Sandbox') . "\n";

$channels = $tripay->getPaymentChannels();

if (empty($channels)) {
    echo "Channels empty. Let's do a raw test...\n";
    $apiKey = getSiteSetting('tripay_api_key');
    $baseUrl = 'https://tripay.co.id/api';
        
    $url = $baseUrl . '/merchant/payment-channel';
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey]
    ]);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    echo "Raw Response: " . $response . "\n";
    echo "CURL Error: " . $error . "\n";
} else {
    echo "Successfully loaded " . count($channels) . " channels.\n";
}
