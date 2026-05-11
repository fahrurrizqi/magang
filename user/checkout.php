<?php
session_start();
// Prevent browser caching of checkout page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/VoucherHelper.php';

// AJAX: Validate voucher code
if (isset($_GET['ajax']) && $_GET['ajax'] === 'validate_voucher') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['valid' => false, 'message' => 'Not logged in']);
        exit();
    }
    $vCode = $_GET['code'] ?? '';
    $vPkg = $_GET['package'] ?? '';
    $result = VoucherHelper::validateVoucher($conn, $vCode, $vPkg);
    echo json_encode([
        'valid' => $result['valid'],
        'message' => $result['message'],
        'discount_price' => $result['discount_price'] ?? 0
    ]);
    exit();
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../includes/check_blocked.php';

$website_title = getWebsiteTitle();
$error = '';

// Get package
$packageId = $_GET['package'] ?? '';
if (empty($packageId)) {
    header("Location: packages.php");
    exit();
}

// Get package info
$package = null;
try {
    $stmt = $conn->prepare("SELECT id, name, description, price FROM test_packages WHERE id = ? AND status = 'active'");
    if ($stmt) {
        $stmt->bind_param("s", $packageId);
        $stmt->execute();
        $package = $stmt->get_result()->fetch_assoc();
    }
} catch (Exception $e) {}

if (!$package || (int)($package['price'] ?? 0) <= 0) {
    header("Location: packages.php");
    exit();
}

$profileStmt = $conn->prepare("SELECT email, phone FROM users WHERE id_user = ?");
$profileStmt->bind_param("i", $_SESSION['user_id']);
$profileStmt->execute();
$profileData = $profileStmt->get_result()->fetch_assoc();

if (empty($profileData['email'])) {
    $_SESSION['checkout_warning'] = 'Lengkapi email Anda terlebih dahulu sebelum melakukan pembayaran.';
    header("Location: profile.php");
    exit();
}

// Check if already paid
if (TripayHelper::hasUserPaid($conn, $_SESSION['user_id'], $packageId)) {
    header("Location: test.php?section=listening&start=1&type=exam&package=" . urlencode($packageId));
    exit();
}

// Check for existing unpaid transaction
$existingPayment = TripayHelper::getUserPayment($conn, $_SESSION['user_id'], $packageId);
if ($existingPayment && $existingPayment['status'] === 'UNPAID' && strtotime($existingPayment['expired_time']) > time()) {
    header("Location: payment_status.php?ref=" . urlencode($existingPayment['reference']));
    exit();
}

$tripay = new TripayHelper();
$tripayConfigError = !$tripay->isConfigured();

// Get channels
$channels = [];
$tripayChannelsLoaded = false;
if (!$tripayConfigError) {
    $channels = $tripay->getPaymentChannels();
    if (!empty($channels)) {
        $tripayChannelsLoaded = true;
    }
}

// Always add manual GoPay as permanent alternative
$channels[] = [
    'group'       => 'Transfer Manual',
    'code'        => 'GOPAY_MANUAL',
    'name'        => 'GoPay (Transfer Manual)',
    'type'        => 'manual',
    'fee_merchant'=> ['flat' => 0, 'percent' => '0.00'],
    'fee_customer'=> ['flat' => 0, 'percent' => '0.00'],
    'total_fee'   => ['flat' => 0, 'percent' => '0.00'],
    'active'      => true,
    'icon_url'    => ''
];

// Show error only if absolutely no channels at all
if (empty($channels)) {
    $error = 'Unable to load payment methods. Please try again.';
}

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $method = $_POST['method'] ?? '';
    $voucherCode = trim($_POST['voucher_code'] ?? '');
    if (empty($method)) {
        $error = 'Please select a payment method.';
    } else {
        $merchantRef = TripayHelper::generateMerchantRef();
        $amount = (int)$package['price'];

        // Apply voucher if provided
        $appliedVoucher = null;
        $voucherApplied = false;
        if (!empty($voucherCode)) {
            $vResult = VoucherHelper::applyVoucher($conn, $voucherCode, $_SESSION['user_id'], $packageId);
            if ($vResult['valid']) {
                $amount = (int)$vResult['discount_price'];
                $appliedVoucher = $vResult['voucher'];
                $voucherApplied = true;
            } else {
                $error = $vResult['message'];
            }
        }

        if (!empty($error)) {
            // Voucher invalid, don't proceed
        } elseif ($amount <= 0) {
            // ===== FREE CHECKOUT (100% voucher discount) =====
            $paymentData = [
                'user_id'          => $_SESSION['user_id'],
                'package_id'       => $packageId,
                'reference'        => $merchantRef,
                'tripay_reference' => '',
                'method'           => 'FREE_VOUCHER',
                'method_name'      => 'Gratis (Voucher 100%)',
                'amount'           => 0,
                'fee'              => 0,
                'total_amount'     => 0,
                'status'           => 'PAID',
                'pay_url'          => '',
                'checkout_url'     => '',
                'pay_code'         => '',
                'qr_url'           => '',
                'instructions'     => '',
                'expired_time'     => date('Y-m-d H:i:s', time() + 86400),
                'voucher_code'     => $voucherCode ?: null,
            ];

            $saveError = '';
            if (TripayHelper::savePayment($conn, $paymentData, $saveError)) {
                header("Location: payment_status.php?ref=" . urlencode($merchantRef));
                exit();
            } else {
                if ($voucherApplied) VoucherHelper::rollbackVoucher($conn, $voucherCode);
                $error = 'Failed to save free payment: ' . htmlspecialchars($saveError ?: 'Unknown DB error');
            }
        } elseif ($method === 'GOPAY_MANUAL') {
            // ===== MANUAL GOPAY PAYMENT (skip Tripay API) =====
            $instructions = json_encode([
                [
                    'title' => 'Panduan Transfer GoPay Manual',
                    'steps' => [
                        'Buka aplikasi GoPay / Gojek di ponsel Anda.',
                        'Pilih menu "Kirim" atau "Transfer".',
                        'Masukkan nomor tujuan: +62 856-4359-7072',
                        'Pastikan atas nama: Leonardus Bayu',
                        'Masukkan nominal transfer: Rp ' . number_format($amount, 0, ',', '.'),
                        'Selesaikan transfer dan simpan bukti screenshot.',
                        'Kirimkan bukti screenshot ke admin untuk verifikasi manual.'
                    ]
                ]
            ]);

            $paymentData = [
                'user_id'          => $_SESSION['user_id'],
                'package_id'       => $packageId,
                'reference'        => $merchantRef,
                'tripay_reference' => '',
                'method'           => 'GOPAY_MANUAL',
                'method_name'      => 'GoPay (Transfer Manual)',
                'amount'           => $amount,
                'fee'              => 0,
                'total_amount'     => $amount,
                'status'           => 'UNPAID',
                'pay_url'          => '',
                'checkout_url'     => '',
                'pay_code'         => '+62 856-4359-7072',
                'qr_url'           => '',
                'instructions'     => $instructions,
                'expired_time'     => date('Y-m-d H:i:s', time() + 86400),
                'voucher_code'     => $voucherCode ?: null,
            ];

            $saveError = '';
            if (TripayHelper::savePayment($conn, $paymentData, $saveError)) {
                header("Location: payment_status.php?ref=" . urlencode($merchantRef));
                exit();
            } else {
                if ($voucherApplied) VoucherHelper::rollbackVoucher($conn, $voucherCode);
                $error = 'Failed to save manual payment: ' . htmlspecialchars($saveError ?: 'Unknown DB error');
            }
        } else {
            // ===== TRIPAY PAYMENT GATEWAY FLOW =====
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = dirname($_SERVER['SCRIPT_NAME']);

        // Fetch user email and phone from database
        $userEmail = '';
        $userPhone = '';
        try {
            $uStmt = $conn->prepare("SELECT email, phone FROM users WHERE id_user = ?");
            if ($uStmt) {
                $uStmt->bind_param("i", $_SESSION['user_id']);
                $uStmt->execute();
                $uRes = $uStmt->get_result()->fetch_assoc();
                if ($uRes) {
                    $userEmail = !empty($uRes['email']) ? $uRes['email'] : '';
                    $userPhone = !empty($uRes['phone']) ? $uRes['phone'] : '';
                }
            }
        } catch (Exception $e) {}
        // Fallback if user has no email/phone
        if (empty($userEmail)) $userEmail = ($_SESSION['username'] ?? 'user') . '@example.com';
        if (empty($userPhone)) $userPhone = '08000000000';

        $result = $tripay->createTransaction([
            'method' => $method,
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'customer_name' => $_SESSION['full_name'] ?? 'Student',
            'customer_email' => $userEmail,
            'customer_phone' => $userPhone,
            'item_name' => $package['name'] . ' - TOEFL ITP',
            'return_url' => $scheme . '://' . $host . $basePath . '/payment_status.php?ref=' . urlencode($merchantRef),
        ]);

        if ($result && ($result['success'] ?? false)) {
            $txData = $result['data'];

            $instructions = '';
            if (isset($txData['instructions'])) {
                $instructions = json_encode($txData['instructions']);
            }

            $paymentData = [
                'user_id' => $_SESSION['user_id'],
                'package_id' => $packageId,
                'reference' => $merchantRef,
                'tripay_reference' => $txData['reference'] ?? '',
                'method' => $method,
                'method_name' => $txData['payment_name'] ?? $method,
                'amount' => $amount,
                'fee' => (int)($txData['total_fee'] ?? 0),
                'total_amount' => (int)($txData['amount'] ?? $amount),
                'status' => 'UNPAID',
                'pay_url' => $txData['pay_url'] ?? '',
                'checkout_url' => $txData['checkout_url'] ?? '',
                'pay_code' => $txData['pay_code'] ?? '',
                'qr_url' => $txData['qr_url'] ?? '',
                'instructions' => $instructions,
                'expired_time' => date('Y-m-d H:i:s', $txData['expired_time'] ?? (time() + 86400)),
                'voucher_code' => $voucherCode ?: null,
            ];

            $saveError = '';
            if (TripayHelper::savePayment($conn, $paymentData, $saveError)) {
                header("Location: payment_status.php?ref=" . urlencode($merchantRef));
                exit();
            } else {
                if ($voucherApplied) VoucherHelper::rollbackVoucher($conn, $voucherCode);
                $error = 'Failed to save payment: ' . htmlspecialchars($saveError ?: 'Unknown DB error');
            }
        } else {
            if ($voucherApplied) VoucherHelper::rollbackVoucher($conn, $voucherCode);
            $error = 'Failed to create transaction: ' . ($result['message'] ?? 'Unknown error');
        }
        } // end voucher else
    }
}

// Group channels by type
$groupedChannels = [];
foreach ($channels as $ch) {
    if (!($ch['active'] ?? false)) continue;
    $group = $ch['group'] ?? 'Other';
    $groupedChannels[$group][] = $ch;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background: #f1f5f9; font-family: 'Inter', sans-serif; }
        .checkout-wrapper { max-width: 900px; margin: 0 auto; padding: 2rem 1rem; }
        .checkout-card { background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .channel-option { border: 2px solid #e2e8f0; border-radius: 12px; padding: 1rem; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 1rem; }
        .channel-option:hover { border-color: #93c5fd; background: #eff6ff; }
        .channel-option.selected { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .channel-option img { height: 28px; object-fit: contain; max-width: 80px; }
        .channel-fee { font-size: 0.78rem; color: #64748b; }
        .group-title { font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.08em; margin: 1.5rem 0 0.75rem; }
        .group-title:first-child { margin-top: 0; }
        .summary-row { display: flex; justify-content: space-between; padding: 0.5rem 0; font-size: 0.9rem; }
        .summary-row.total { border-top: 2px solid #e2e8f0; padding-top: 0.75rem; margin-top: 0.5rem; font-weight: 700; font-size: 1.1rem; color: #1e293b; }
    </style>
</head>
<body class="tg-body">
    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>
            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="my_packages.php"><i class="fas fa-layer-group" style="margin-right:4px"></i> My Packages</a></li>
                <li class="divider"></li>
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Buy Packages</a></li>
                <li class="divider"></li>
                <li><a href="transactions.php"><i class="fas fa-receipt" style="margin-right:4px"></i> Transactions</a></li>
                <li class="divider"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="checkout-wrapper" style="margin-top: 3rem;">
        <h4 class="fw-bold mb-4"><i class="fas fa-shopping-cart me-2 text-primary"></i>Checkout</h4>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger rounded-3"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm">
            <div class="row g-4">
                <!-- Payment Methods -->
                <div class="col-lg-7">
                    <div class="checkout-card">
                        <h6 class="fw-bold mb-3"><i class="fas fa-wallet me-2 text-primary"></i>Pilih Metode Pembayaran</h6>

                        <div class="alert alert-info border-0 rounded-3 d-flex align-items-start gap-2 mb-3" style="background: #f0f9ff; border: 1px solid #bae6fd !important;">
                            <i class="fas fa-info-circle mt-1" style="color: #0284c7;"></i>
                            <div class="small" style="color: #0c4a6e;">
                                Jika pembayaran via Tripay gagal, silakan gunakan <strong>GoPay Transfer Manual</strong> sebagai alternatif. Admin akan verifikasi dalam waktu 1x24 jam.
                            </div>
                        </div>

                        <?php foreach ($groupedChannels as $groupName => $chs): ?>
                            <div class="group-title"><?php echo htmlspecialchars($groupName); ?></div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($chs as $ch): ?>
                                    <?php
                                    $fee = '';
                                    if (isset($ch['fee_merchant'])) {
                                        $flatFee = (int)($ch['fee_merchant']['flat'] ?? 0);
                                        $percentFee = (float)($ch['fee_merchant']['percent'] ?? 0);
                                        $parts = [];
                                        if ($flatFee > 0) $parts[] = 'Rp ' . number_format($flatFee, 0, ',', '.');
                                        if ($percentFee > 0) $parts[] = $percentFee . '%';
                                        $fee = implode(' + ', $parts);
                                    }
                                    ?>
                                    <label class="channel-option" onclick="selectChannel(this, '<?php echo htmlspecialchars($ch['code']); ?>')">
                                        <input type="radio" name="method" value="<?php echo htmlspecialchars($ch['code']); ?>" class="d-none">
                                        <?php if ($ch['code'] === 'GOPAY_MANUAL'): ?>
                                            <div style="width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,#00aed6,#0089a8);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                                <i class="fas fa-wallet" style="color:#fff;font-size:1.1rem;"></i>
                                            </div>
                                        <?php elseif (!empty($ch['icon_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($ch['icon_url']); ?>" alt="<?php echo htmlspecialchars($ch['name']); ?>">
                                        <?php endif; ?>
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold small"><?php echo htmlspecialchars($ch['name']); ?></div>
                                            <?php if ($fee): ?>
                                                <div class="channel-fee">Fee: <?php echo $fee; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="col-lg-5">
                    <div class="checkout-card" style="position: sticky; top: 1rem;">
                        <h6 class="fw-bold mb-3"><i class="fas fa-file-invoice me-2 text-primary"></i>Ringkasan Pesanan</h6>
                        
                        <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="fw-bold"><?php echo htmlspecialchars($package['name']); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($package['description'] ?? ''); ?></small>
                        </div>

                        <!-- Voucher Code Input - Premium Design -->
                        <div class="mb-3 p-3 rounded-3" style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f0f9ff 100%); border: 2px dashed #86efac; position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -15px; right: -15px; width: 60px; height: 60px; background: rgba(34,197,94,0.08); border-radius: 50%;"></div>
                            <div style="position: absolute; bottom: -10px; left: -10px; width: 40px; height: 40px; background: rgba(59,130,246,0.06); border-radius: 50%;"></div>
                            
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: linear-gradient(135deg, #22c55e, #16a34a); border-radius: 8px;">
                                    <i class="fas fa-ticket-alt text-white" style="font-size: 0.7rem;"></i>
                                </div>
                                <span class="fw-bold" style="font-size: 0.85rem; color: #166534;">Punya Kode Voucher?</span>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <div class="flex-grow-1 position-relative">
                                    <i class="fas fa-tag position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.8rem;"></i>
                                    <input type="text" class="form-control" name="voucher_code" id="voucherCode" 
                                        placeholder="Masukkan kode voucher" 
                                        style="text-transform: uppercase; padding-left: 2.2rem; border-radius: 10px; border: 1.5px solid #d1d5db; font-weight: 600; letter-spacing: 0.05em; font-size: 12px; height: 44px; transition: all 0.2s;"
                                        onfocus="this.style.borderColor='#22c55e'; this.style.boxShadow='0 0 0 3px rgba(34,197,94,0.1)'"
                                        onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='none'">
                                </div>
                                <button type="button" class="btn px-3 fw-bold" id="btnValidateVoucher" onclick="validateVoucher()"
                                    style="background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 10px; font-size: 0.82rem; white-space: nowrap; height: 44px; transition: all 0.2s; box-shadow: 0 2px 6px rgba(34,197,94,0.3);"
                                    onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 4px 12px rgba(34,197,94,0.4)'"
                                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 6px rgba(34,197,94,0.3)'">
                                    <i class="fas fa-check-circle me-1"></i>Cek
                                </button>
                            </div>
                            
                            <div id="voucherFeedback" style="display:none; margin-top: 0.6rem; padding: 0.5rem 0.75rem; border-radius: 8px; font-size: 0.8rem; transition: all 0.3s;"></div>
                        </div>

                        <div class="summary-row">
                            <span class="text-muted">Harga Paket</span>
                            <span id="originalPrice">Rp <?php echo number_format($package['price'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="summary-row" id="discountRow" style="display:none;">
                            <span class="text-muted">Diskon Voucher</span>
                            <span class="fw-bold" id="discountAmount" style="color: #16a34a;">-Rp 0</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Pembayaran</span>
                            <span class="text-primary" id="totalPrice">Rp <?php echo number_format($package['price'], 0, ',', '.'); ?></span>
                        </div>

                        <!-- Savings badge (shown when voucher applied) -->
                        <div id="savingsBadge" style="display:none; margin-top: 0.5rem;">
                            <div class="d-flex align-items-center gap-2 p-2 rounded-2" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                <i class="fas fa-piggy-bank" style="color: #16a34a;"></i>
                                <span class="fw-semibold" style="font-size: 0.8rem; color: #166534;">Anda hemat <span id="savingsAmount">Rp 0</span> dengan voucher!</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-4 py-3 fw-bold" id="payBtn" disabled>
                            <i class="fas fa-lock me-2"></i>Bayar Sekarang
                        </button>
                        <p class="text-center text-muted small mt-2 mb-0">
                            <i class="fas fa-shield-alt me-1"></i>Pembayaran aman via Tripay
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer" style="margin-top: 3rem;">
        <div class="container">
            <div class="tg-footer-grid">
                <div class="tg-footer-col">
                    <h6>Quick Links</h6>
                    <a href="../index.php">Home</a>
                    <a href="index.php">Dashboard</a>
                    <a href="packages.php">Packages</a>
                </div>
                <div class="tg-footer-col">
                    <h6>My Account</h6>
                    <a href="my_packages.php">My Packages</a>
                    <a href="transactions.php">My Transactions</a>
                    <a href="profile.php">Profile Settings</a>
                </div>
            </div>
            <div class="tg-footer-copyright">
                <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        function selectChannel(el, code) {
            document.querySelectorAll('.channel-option').forEach(o => o.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input[type=radio]').checked = true;
            document.getElementById('payBtn').disabled = false;
        }

        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const selected = document.querySelector('input[name=method]:checked');
            if (!selected) {
                e.preventDefault();
                alert('Pilih metode pembayaran terlebih dahulu');
                return;
            }
            document.getElementById('payBtn').disabled = true;
            document.getElementById('payBtn').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
        });

        // Voucher validation
        const originalPrice = <?php echo (int)$package['price']; ?>;
        function validateVoucher() {
            const code = document.getElementById('voucherCode').value.trim();
            const feedback = document.getElementById('voucherFeedback');
            const discountRow = document.getElementById('discountRow');
            const discountAmount = document.getElementById('discountAmount');
            const totalPrice = document.getElementById('totalPrice');
            const savingsBadge = document.getElementById('savingsBadge');
            const savingsAmount = document.getElementById('savingsAmount');

            if (!code) {
                feedback.style.display = 'block';
                feedback.style.background = '#fef2f2';
                feedback.style.color = '#dc2626';
                feedback.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i>Masukkan kode voucher terlebih dahulu.';
                return;
            }

            feedback.style.display = 'block';
            feedback.style.background = '#f8fafc';
            feedback.style.color = '#64748b';
            feedback.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Memvalidasi kode voucher...';

            // Disable button during validation
            const btn = document.getElementById('btnValidateVoucher');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('checkout.php?ajax=validate_voucher&code=' + encodeURIComponent(code) + '&package=<?php echo urlencode($packageId); ?>')
                .then(r => r.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle me-1"></i>Cek';

                    if (data.valid) {
                        feedback.style.background = '#f0fdf4';
                        feedback.style.color = '#166534';
                        feedback.innerHTML = '<i class="fas fa-check-circle me-1"></i>' + data.message;
                        const discount = originalPrice - data.discount_price;
                        discountRow.style.display = 'flex';
                        discountAmount.textContent = '-Rp ' + discount.toLocaleString('id-ID');
                        if (data.discount_price === 0) {
                            totalPrice.innerHTML = '<span style="color:#16a34a;"><i class="fas fa-gift me-1"></i>GRATIS</span>';
                            document.getElementById('payBtn').innerHTML = '<i class="fas fa-gift me-2"></i>Klaim Akses Gratis';
                            document.getElementById('payBtn').disabled = false;
                            if (!document.querySelector('input[name=method]:checked')) {
                                const firstRadio = document.querySelector('input[name=method]');
                                if (firstRadio) {
                                    firstRadio.checked = true;
                                    firstRadio.closest('.channel-option').classList.add('selected');
                                }
                            }
                        } else {
                            totalPrice.textContent = 'Rp ' + data.discount_price.toLocaleString('id-ID');
                            document.getElementById('payBtn').innerHTML = '<i class="fas fa-lock me-2"></i>Bayar Sekarang';
                        }
                        // Show savings badge
                        savingsBadge.style.display = 'block';
                        savingsAmount.textContent = 'Rp ' + discount.toLocaleString('id-ID');
                    } else {
                        feedback.style.background = '#fef2f2';
                        feedback.style.color = '#dc2626';
                        feedback.innerHTML = '<i class="fas fa-times-circle me-1"></i>' + data.message;
                        discountRow.style.display = 'none';
                        totalPrice.textContent = 'Rp ' + originalPrice.toLocaleString('id-ID');
                        savingsBadge.style.display = 'none';
                        document.getElementById('payBtn').innerHTML = '<i class="fas fa-lock me-2"></i>Bayar Sekarang';
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle me-1"></i>Cek';
                    feedback.style.background = '#fef2f2';
                    feedback.style.color = '#dc2626';
                    feedback.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Gagal memvalidasi voucher.';
                });
        }
    </script>
</body>
</html>
