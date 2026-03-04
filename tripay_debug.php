<?php
/**
 * Temporary diagnostic script to debug Tripay status check
 * Access via browser: http://localhost/2026/itp/tripay_debug.php
 * DELETE THIS FILE AFTER DEBUGGING
 */
session_start();
require_once 'includes/config.php';
require_once 'includes/TripayHelper.php';

echo "<h2>Tripay Debug - Payment Status Check</h2>";
echo "<pre>";

// 1. Check what's in the payments table
$result = $conn->query("SELECT id, reference, tripay_reference, status, checkout_url FROM payments ORDER BY created_at DESC LIMIT 10");
echo "=== Payments in Database ===\n";
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}\n";
    echo "  reference (merchant): {$row['reference']}\n";
    echo "  tripay_reference:     {$row['tripay_reference']}\n";
    echo "  status:               {$row['status']}\n";
    echo "  checkout_url:         {$row['checkout_url']}\n";
    echo "---\n";
}

// 2. Try Tripay API for each UNPAID transaction
$tripayHelper = new TripayHelper();
$unpaid = $conn->query("SELECT id, reference, tripay_reference, status FROM payments WHERE status = 'UNPAID' LIMIT 5");
echo "\n=== Tripay API Check for UNPAID ===\n";
while ($row = $unpaid->fetch_assoc()) {
    echo "\nPayment ID: {$row['id']}\n";
    echo "  Checking with tripay_reference: '{$row['tripay_reference']}'\n";
    
    if (!empty($row['tripay_reference'])) {
        $detail = $tripayHelper->getTransactionDetail($row['tripay_reference']);
        echo "  API Response type: " . gettype($detail) . "\n";
        echo "  API Response:\n";
        echo "  " . json_encode($detail, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "  tripay_reference is EMPTY!\n";
        // Try with reference instead
        echo "  Trying with reference (merchant): '{$row['reference']}'\n";
        $detail = $tripayHelper->getTransactionDetail($row['reference']);
        echo "  API Response type: " . gettype($detail) . "\n";
        echo "  API Response:\n";
        echo "  " . json_encode($detail, JSON_PRETTY_PRINT) . "\n";
    }
}

echo "</pre>";
