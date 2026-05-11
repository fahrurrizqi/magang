<?php
/**
 * Tripay Callback Handler
 * 
 * This endpoint receives payment notifications from Tripay.
 * Register this URL in your Tripay merchant dashboard.
 * URL: https://yourdomain.com/api/tripay_callback.php
 */

// No session needed for callbacks
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/TripayHelper.php';
require_once __DIR__ . '/../includes/VoucherHelper.php';

// Set JSON response
header('Content-Type: application/json');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Read raw body
$jsonBody = file_get_contents('php://input');

if (empty($jsonBody)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Empty request body']);
    exit;
}

// Parse callback data early (needed for both Edubot and regular)
$callbackData = json_decode($jsonBody, true);
if (!$callbackData) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

// Always verify callback signature FIRST before any processing
$tripay = new TripayHelper();
if (!$tripay->verifyCallbackSignature($jsonBody)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    error_log('Tripay callback: Invalid signature');
    exit;
}

// === FORWARD EDUBOT TRANSACTIONS TO CLOUDFLARE WORKER ===
// EduBot merchant_ref format: EDU-{userId}-{days}-{timestamp}
if (isset($callbackData['merchant_ref']) && str_starts_with($callbackData['merchant_ref'], 'EDU-')) {
    $workerUrl = 'https://edubot-api.edubot-leonardus.workers.dev/api/payment/tripay/callback';

    $ch = curl_init($workerUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Callback-Signature: ' . ($_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? ''),
        'X-Callback-Event: ' . ($_SERVER['HTTP_X_CALLBACK_EVENT'] ?? ''),
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $workerResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    error_log("EduBot callback forwarded: ref={$callbackData['merchant_ref']}, worker_status=$httpCode");

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Forwarded to EduBot worker']);
    exit;
}
// === END EDUBOT FORWARD ===

// Extract payment info for ITP transactions
$tripayReference = $callbackData['reference'] ?? '';
$merchantRef = $callbackData['merchant_ref'] ?? '';
$status = strtoupper($callbackData['status'] ?? '');

// Validate required fields
if (empty($tripayReference) || empty($status)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Map Tripay status to our status
$validStatuses = ['PAID', 'EXPIRED', 'FAILED', 'REFUND'];
if (!in_array($status, $validStatuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status: ' . $status]);
    exit;
}

// Log the callback
error_log("Tripay callback received: ref=$tripayReference, merchant_ref=$merchantRef, status=$status");

// Update payment status in database
$updated = TripayHelper::updatePaymentStatus($conn, $tripayReference, $status, $jsonBody);

// Rollback voucher if payment expired or failed
if ($updated && in_array($status, ['EXPIRED', 'FAILED', 'REFUND'])) {
    // Find the voucher_code associated with this payment
    $vStmt = $conn->prepare("SELECT voucher_code FROM payments WHERE tripay_reference = ? AND voucher_code IS NOT NULL LIMIT 1");
    if ($vStmt) {
        $vStmt->bind_param("s", $tripayReference);
        $vStmt->execute();
        $vResult = $vStmt->get_result()->fetch_assoc();
        if ($vResult && !empty($vResult['voucher_code'])) {
            $rollbackOk = VoucherHelper::rollbackVoucher($conn, $vResult['voucher_code']);
            error_log("Tripay callback: Voucher rollback for code={$vResult['voucher_code']} result=" . ($rollbackOk ? 'success' : 'skipped'));
        }
    }
}

if ($updated) {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Payment status updated']);
    error_log("Tripay callback: Payment $tripayReference updated to $status");
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update payment status']);
    error_log("Tripay callback: Failed to update payment $tripayReference");
}
