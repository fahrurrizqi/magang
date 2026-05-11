<?php
/**
 * Tripay Payment Gateway Helper
 * Handles all Tripay API interactions (Closed Payment)
 * 
 * API Docs: https://tripay.co.id/developer
 */

require_once __DIR__ . '/config.php';
if (!function_exists('getSiteSetting')) {
    require_once __DIR__ . '/settings.php';
}

class TripayHelper
{
    private $apiKey;
    private $privateKey;
    private $merchantCode;
    private $sandboxMode;
    private $baseUrl;

    public function __construct()
    {
        $this->apiKey = getSiteSetting('tripay_api_key', '');
        $this->privateKey = getSiteSetting('tripay_private_key', '');
        $this->merchantCode = getSiteSetting('tripay_merchant_code', '');
        $this->sandboxMode = getSiteSetting('tripay_sandbox_mode', '1') === '1';

        $this->baseUrl = $this->sandboxMode
            ? 'https://tripay.co.id/api-sandbox'
            : 'https://tripay.co.id/api';
    }

    /**
     * Check if Tripay is configured
     */
    public function isConfigured()
    {
        // Allow dummy mode testing
        if (empty($this->apiKey) || $this->apiKey === 'dummy') {
            return true;
        }
        return !empty($this->apiKey) && !empty($this->privateKey) && !empty($this->merchantCode);
    }

    /**
     * Get available payment channels
     */
    public function getPaymentChannels()
    {
        // DUMMY DATA FOR TESTING WITHOUT REAL API KEY
        if (empty($this->apiKey) || $this->apiKey === 'dummy') {
            return [
                [
                    'group' => 'Virtual Account',
                    'code' => 'BRIVA',
                    'name' => 'BRI Virtual Account',
                    'type' => 'direct',
                    'fee_merchant' => [
                        'flat' => 4500,
                        'percent' => '0.00'
                    ],
                    'fee_customer' => [
                        'flat' => 0,
                        'percent' => '0.00'
                    ],
                    'total_fee' => [
                        'flat' => 4500,
                        'percent' => '0.00'
                    ],
                    'active' => true,
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/815b3c3c13dc8617887e47a255acc448.png'
                ],
                [
                    'group' => 'E-Wallet',
                    'code' => 'OVO',
                    'name' => 'OVO',
                    'type' => 'redirect',
                    'fee_merchant' => [
                        'flat' => 0,
                        'percent' => '3.00'
                    ],
                    'fee_customer' => [
                        'flat' => 0,
                        'percent' => '0.00'
                    ],
                    'total_fee' => [
                        'flat' => 0,
                        'percent' => '3.00'
                    ],
                    'active' => true,
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/47bead8c7438102a78fc440a344d9fbf.png'
                ],
                [
                    'group' => 'Convenience Store',
                    'code' => 'ALFAMART',
                    'name' => 'Alfamart',
                    'type' => 'direct',
                    'fee_merchant' => [
                        'flat' => 5000,
                        'percent' => '0.00'
                    ],
                    'fee_customer' => [
                        'flat' => 0,
                        'percent' => '0.00'
                    ],
                    'total_fee' => [
                        'flat' => 5000,
                        'percent' => '0.00'
                    ],
                    'active' => true,
                    'icon_url' => 'https://tripay.co.id/images/payment-channel/3cfb061c47ea41a2ceb873aaccbca1c3.png'
                ]
            ];
        }

        $url = $this->baseUrl . '/merchant/payment-channel';

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
        ];

        $response = $this->makeRequest('GET', $url, null, $headers);

        if ($response && $response['success']) {
            return $response['data'];
        }

        return [];
    }

    /**
     * Create a closed payment transaction
     */
    public function createTransaction($params)
    {
        $merchantRef = $params['merchant_ref'];
        $amount = $params['amount'];
        $method = $params['method'];

        // DUMMY DATA FOR TESTING WITHOUT REAL API KEY
        if (empty($this->apiKey) || $this->apiKey === 'dummy') {
            $fee = 4500;
            return [
                'success' => true,
                'message' => 'Dummy transaction created successfully',
                'data' => [
                    'reference' => 'DUMMY-' . strtoupper(substr(md5(time()), 0, 10)),
                    'merchant_ref' => $merchantRef,
                    'payment_selection_type' => 'static',
                    'payment_method' => $method,
                    'payment_name' => $method,
                    'customer_name' => $params['customer_name'] ?? 'Dummy Customer',
                    'customer_email' => $params['customer_email'] ?? 'dummy@example.com',
                    'customer_phone' => $params['customer_phone'] ?? '081234567890',
                    'callback_url' => $params['callback_url'] ?? $this->getCallbackUrl(),
                    'return_url' => $params['return_url'] ?? '',
                    'amount' => $amount,
                    'fee_merchant' => $fee,
                    'fee_customer' => 0,
                    'total_fee' => $fee,
                    'amount_received' => $amount,
                    'pay_code' => '8800' . rand(10000000, 99999999),
                    'pay_url' => null,
                    'checkout_url' => 'https://tripay.co.id/checkout/DUMMY',
                    'status' => 'UNPAID',
                    'expired_time' => time() + (24 * 60 * 60),
                    'instructions' => [
                        [
                            'title' => 'Cara Pembayaran Dummy',
                            'steps' => [
                                'Ini adalah mode dummy testing.',
                                'Tidak perlu membayar sungguhan.',
                                'Simulasi pembayaran akan berhasil dari sisi UI (tapi tidak mengubah DB via callback otomatis kecuali diubah manual)'
                            ]
                        ]
                    ]
                ]
            ];
        }

        // Generate signature
        $signature = hash_hmac('sha256', $this->merchantCode . $merchantRef . $amount, $this->privateKey);

        $data = [
            'method' => $method,
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'customer_name' => $params['customer_name'] ?? 'Customer',
            'customer_email' => $params['customer_email'] ?? '',
            'customer_phone' => $params['customer_phone'] ?? '',
            'order_items' => $params['order_items'] ?? [
                [
                    'name' => $params['item_name'] ?? 'TOEFL ITP Package',
                    'price' => $amount,
                    'quantity' => 1,
                ]
            ],
            'callback_url' => $params['callback_url'] ?? $this->getCallbackUrl(),
            'return_url' => $params['return_url'] ?? '',
            'expired_time' => $params['expired_time'] ?? (time() + (24 * 60 * 60)), // 24 hours
            'signature' => $signature,
        ];

        $url = $this->baseUrl . '/transaction/create';
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
        ];

        $response = $this->makeRequest('POST', $url, json_encode($data), $headers);

        return $response;
    }

    /**
     * Get transaction detail
     */
    public function getTransactionDetail($reference)
    {
        $url = $this->baseUrl . '/transaction/detail?' . http_build_query(['reference' => $reference]);

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
        ];

        $response = $this->makeRequest('GET', $url, null, $headers);

        return $response;
    }

    /**
     * Verify callback signature from Tripay
     */
    public function verifyCallbackSignature($jsonBody)
    {
        $data = json_decode($jsonBody, true);
        if (!$data) return false;

        $callbackSignature = $_SERVER['HTTP_X_CALLBACK_SIGNATURE'] ?? '';
        $expectedSignature = hash_hmac('sha256', $jsonBody, $this->privateKey);

        return hash_equals($expectedSignature, $callbackSignature);
    }

    /**
     * Generate unique merchant reference
     */
    public static function generateMerchantRef()
    {
        return 'ITP-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    }

    /**
     * Get callback URL based on current server
     */
    private function getCallbackUrl()
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = dirname(dirname($_SERVER['SCRIPT_NAME']));
        return $scheme . '://' . $host . rtrim($basePath, '/') . '/api/tripay_callback.php';
    }

    /**
     * Make HTTP request using cURL
     */
    private function makeRequest($method, $url, $body = null, $headers = [])
    {
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FAILONERROR => false,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("Tripay cURL error: $error");
            return ['success' => false, 'message' => 'Connection error: ' . $error];
        }

        $decoded = json_decode($response, true);
        if ($decoded === null) {
            error_log("Tripay invalid JSON response: $response");
            return ['success' => false, 'message' => 'Invalid response from Tripay'];
        }

        return $decoded;
    }

    /**
     * Save payment to database
     */
    public static function savePayment($conn, $data, &$errorOut = null)
    {
        $paidAt = ($data['status'] === 'PAID') ? date('Y-m-d H:i:s') : null;

        $sql = "INSERT INTO payments (user_id, package_id, reference, tripay_reference, method, method_name, amount, fee, total_amount, status, pay_url, checkout_url, pay_code, qr_url, instructions, expired_time, voucher_code, paid_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $errorOut = 'Prepare failed: ' . $conn->error;
            error_log('savePayment prepare error: ' . $conn->error);
            return false;
        }

        $userId        = $data['user_id'];
        $packageId     = $data['package_id'];
        $reference     = $data['reference'];
        $tripayRef     = $data['tripay_reference'];
        $method        = $data['method'];
        $methodName    = $data['method_name'];
        $amount        = $data['amount'];
        $fee           = $data['fee'];
        $totalAmount   = $data['total_amount'];
        $status        = $data['status'];
        $payUrl        = $data['pay_url']        ?? '';
        $checkoutUrl   = $data['checkout_url']   ?? '';
        $payCode       = $data['pay_code']       ?? '';
        $qrUrl         = $data['qr_url']         ?? '';
        $instructions  = $data['instructions']   ?? '';
        $expiredTime   = $data['expired_time'];
        $voucherCode   = $data['voucher_code']   ?? '';

        $stmt->bind_param(
            "isssssiiisssssssss",
            $userId,
            $packageId,
            $reference,
            $tripayRef,
            $method,
            $methodName,
            $amount,
            $fee,
            $totalAmount,
            $status,
            $payUrl,
            $checkoutUrl,
            $payCode,
            $qrUrl,
            $instructions,
            $expiredTime,
            $voucherCode,
            $paidAt
        );

        if (!$stmt->execute()) {
            $errorOut = 'Execute failed: ' . $stmt->error;
            error_log('savePayment execute error: ' . $stmt->error);
            return false;
        }

        $errorOut = null;
        return true;
    }

    /**
     * Update payment status from callback
     */
    public static function updatePaymentStatus($conn, $tripayReference, $status, $callbackData = null)
    {
        $paidAt = ($status === 'PAID') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE payments SET status = ?, paid_at = ?, callback_data = ? WHERE tripay_reference = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;

        $callbackData = $callbackData ?? '';
        $stmt->bind_param("ssss", $status, $paidAt, $callbackData, $tripayReference);

        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    /**
     * Manually verify a payment by reference (for manual transfers like GoPay)
     */
    public static function verifyPaymentByReference($conn, $reference, $status, $note = null)
    {
        $paidAt = ($status === 'PAID') ? date('Y-m-d H:i:s') : null;

        $sql = "UPDATE payments SET status = ?, paid_at = ?, callback_data = ? WHERE reference = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;

        $noteJson = $note ? json_encode(['manual_verification' => true, 'note' => $note, 'verified_at' => date('Y-m-d H:i:s')]) : '';
        $stmt->bind_param("ssss", $status, $paidAt, $noteJson, $reference);

        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    /**
     * Check if user has paid for a package
     */
    public static function hasUserPaid($conn, $userId, $packageId)
    {
        $stmt = $conn->prepare("SELECT id FROM payments WHERE user_id = ? AND package_id = ? AND status = 'PAID' LIMIT 1");
        if (!$stmt) return false;

        $stmt->bind_param("is", $userId, $packageId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->num_rows > 0;
    }

    /**
     * Get user's payment for a package
     */
    public static function getUserPayment($conn, $userId, $packageId)
    {
        $stmt = $conn->prepare("SELECT * FROM payments WHERE user_id = ? AND package_id = ? ORDER BY created_at DESC LIMIT 1");
        if (!$stmt) return null;

        $stmt->bind_param("is", $userId, $packageId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }

    /**
     * Get payment by reference
     */
    public static function getPaymentByReference($conn, $reference)
    {
        $stmt = $conn->prepare("SELECT * FROM payments WHERE reference = ? LIMIT 1");
        if (!$stmt) return null;

        $stmt->bind_param("s", $reference);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->fetch_assoc();
    }

    /**
     * Get package price (returns 0 if free)
     */
    public static function getPackagePrice($conn, $packageId)
    {
        try {
            $stmt = $conn->prepare("SELECT price FROM test_packages WHERE id = ?");
            if (!$stmt) return 0;

            $stmt->bind_param("s", $packageId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                return (int)$row['price'];
            }
        } catch (Exception $e) {
            // Column might not exist yet
        }

        return 0;
    }
}
