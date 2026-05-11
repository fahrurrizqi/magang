<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../includes/check_blocked.php';

$website_title = getWebsiteTitle();
$reference = $_GET['ref'] ?? '';

if (empty($reference)) {
    header("Location: packages.php");
    exit();
}

$payment = TripayHelper::getPaymentByReference($conn, $reference);
if (!$payment || (int)$payment['user_id'] !== (int)$_SESSION['user_id']) {
    header("Location: packages.php");
    exit();
}

// JSON status check endpoint (for AJAX polling)
if (isset($_GET['check']) && $_GET['check'] === '1') {
    header('Content-Type: application/json');
    echo json_encode(['status' => $payment['status'] ?? 'UNKNOWN']);
    exit();
}

// Get package info
$package = null;
try {
    $stmt = $conn->prepare("SELECT name, description FROM test_packages WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("s", $payment['package_id']);
        $stmt->execute();
        $package = $stmt->get_result()->fetch_assoc();
    }
} catch (Exception $e) {}

$isExpired = strtotime($payment['expired_time']) < time();
$isPaid = $payment['status'] === 'PAID';
$instructions = !empty($payment['instructions']) ? json_decode($payment['instructions'], true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background: #f1f5f9; font-family: 'Inter', sans-serif; }
        .status-wrapper { max-width: 640px; margin: 0 auto; padding: 2rem 1rem; }
        .status-card { background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 1.5rem; }
        .status-badge { font-size: 0.85rem; font-weight: 700; padding: 0.4rem 1rem; border-radius: 8px; letter-spacing: 0.04em; }
        .status-paid { background: #dcfce7; color: #16a34a; }
        .status-unpaid { background: #fef3c7; color: #d97706; }
        .status-expired { background: #f1f5f9; color: #64748b; }
        .status-failed { background: #fee2e2; color: #dc2626; }
        .detail-row { display: flex; justify-content: space-between; padding: 0.6rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        .detail-row:last-child { border-bottom: none; }
        .pay-code-box { background: #eff6ff; border: 2px dashed #93c5fd; border-radius: 12px; padding: 1.5rem; text-align: center; margin: 1rem 0; }
        .pay-code { font-size: 1.4rem; font-weight: 800; letter-spacing: 2px; color: #1e40af; font-family: 'Fira Code', monospace; }
        .countdown { font-size: 1.1rem; font-weight: 700; color: #dc2626; }
        .instruction-step { padding: 0.5rem 0; font-size: 0.85rem; line-height: 1.6; }
        .pulse { animation: pulse 2s ease-in-out infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
</head>
<body class="tg-body">
    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="../index.php">
                <i class="fas fa-graduation-cap"></i>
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

    <div class="status-wrapper" style="margin-top: 3rem;">

        <?php if ($isPaid): ?>
            <!-- PAID STATUS -->
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; background: #dcfce7; border-radius: 50%;">
                    <i class="fas fa-check-circle fa-3x" style="color: #16a34a;"></i>
                </div>
                <h4 class="fw-bold text-success">Pembayaran Berhasil!</h4>
                <?php if ((int)$payment['total_amount'] === 0): ?>
                    <p class="text-muted">Selamat! Anda mendapatkan akses gratis dengan voucher.</p>
                <?php else: ?>
                    <p class="text-muted">Terima kasih, pembayaran Anda telah dikonfirmasi.</p>
                <?php endif; ?>
            </div>
            <div class="status-card">
                <div class="detail-row">
                    <span class="text-muted">Paket</span>
                    <span class="fw-semibold"><?php echo htmlspecialchars($package['name'] ?? $payment['package_id']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="text-muted">Total Bayar</span>
                    <?php if ((int)$payment['total_amount'] === 0): ?>
                        <span class="fw-bold" style="color: #16a34a;"><i class="fas fa-gift me-1"></i>GRATIS</span>
                    <?php else: ?>
                        <span class="fw-bold text-primary">Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?></span>
                    <?php endif; ?>
                </div>
                <div class="detail-row">
                    <span class="text-muted">Metode</span>
                    <span><?php echo htmlspecialchars($payment['method_name'] ?? $payment['method']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="text-muted">Dibayar</span>
                    <span><?php echo date('d M Y H:i', strtotime($payment['paid_at'])); ?></span>
                </div>
            </div>
            <a href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($payment['package_id']); ?>" class="btn btn-primary w-100 py-3 fw-bold">
                <i class="fas fa-play me-2"></i>Mulai Simulasi TOEFL ITP
            </a>

        <?php elseif ($isExpired || $payment['status'] === 'EXPIRED'): ?>
            <!-- EXPIRED STATUS -->
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; background: #f1f5f9; border-radius: 50%;">
                    <i class="fas fa-clock fa-3x" style="color: #64748b;"></i>
                </div>
                <h4 class="fw-bold text-muted">Pembayaran Kadaluarsa</h4>
                <p class="text-muted">Waktu pembayaran telah habis. Silakan buat transaksi baru.</p>
            </div>
            <a href="checkout.php?package=<?php echo urlencode($payment['package_id']); ?>" class="btn btn-primary w-100 py-3 fw-bold">
                <i class="fas fa-redo me-2"></i>Buat Pembayaran Baru
            </a>

        <?php else: ?>
            <!-- UNPAID STATUS - WAITING FOR PAYMENT -->
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center mb-3 pulse" style="width: 80px; height: 80px; background: #fef3c7; border-radius: 50%;">
                    <i class="fas fa-hourglass-half fa-3x" style="color: #d97706;"></i>
                </div>
                <h4 class="fw-bold" style="color: #92400e;">Menunggu Pembayaran</h4>
                <p class="text-muted">Selesaikan pembayaran sebelum batas waktu berakhir</p>
            </div>

            <!-- Countdown -->
            <div class="status-card text-center">
                <small class="text-muted d-block mb-1">Batas waktu pembayaran</small>
                <div class="countdown" id="countdown"></div>
            </div>

            <!-- Manual GoPay Transfer -->
            <?php if ($payment['method'] === 'GOPAY_MANUAL'): ?>
                <div class="status-card text-center">
                    <h6 class="fw-bold mb-3"><i class="fas fa-wallet me-2" style="color: #00aed6;"></i>Transfer GoPay Manual</h6>
                    <div class="pay-code-box" style="background: linear-gradient(135deg, #ecfeff, #cffafe); border-color: #22d3ee;">
                        <small class="text-muted d-block mb-1">Kirim ke Nomor GoPay</small>
                        <div class="pay-code" id="payCode" style="color: #0e7490; font-size: 1.5rem;"><?php echo htmlspecialchars($payment['pay_code']); ?></div>
                        <div class="fw-bold mt-2" style="color: #155e75; font-size: 1rem;">a.n. Leonardus Bayu</div>
                        <button class="btn btn-sm btn-outline-info mt-2" onclick="copyCode()">
                            <i class="fas fa-copy me-1"></i>Salin Nomor
                        </button>
                    </div>
                    <div class="detail-row mt-3">
                        <span class="text-muted">Nominal Transfer</span>
                        <span class="fw-bold text-primary fs-5">Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div class="alert alert-info rounded-3 d-flex align-items-start gap-2">
                    <i class="fas fa-info-circle mt-1"></i>
                    <div class="small">
                        Setelah transfer, silakan kirimkan <strong>bukti screenshot</strong> ke admin untuk verifikasi pembayaran manual. Status akan diupdate oleh admin dalam waktu 1x24 jam.
                    </div>
                </div>
            <?php endif; ?>

            <!-- Pay Code -->
            <?php if (!empty($payment['pay_code']) && $payment['method'] !== 'GOPAY_MANUAL'): ?>
                <div class="status-card">
                    <h6 class="fw-bold text-center mb-3"><?php echo htmlspecialchars($payment['method_name'] ?? $payment['method']); ?></h6>
                    <div class="pay-code-box">
                        <small class="text-muted d-block mb-1">Kode Pembayaran / Nomor VA</small>
                        <div class="pay-code" id="payCode"><?php echo htmlspecialchars($payment['pay_code']); ?></div>
                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="copyCode()">
                            <i class="fas fa-copy me-1"></i>Salin
                        </button>
                    </div>
                    <div class="detail-row">
                        <span class="text-muted">Total Bayar</span>
                        <span class="fw-bold text-primary fs-5">Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- QR Code -->
            <?php if (!empty($payment['qr_url'])): ?>
                <div class="status-card text-center">
                    <h6 class="fw-bold mb-3">Scan QR Code</h6>
                    <img src="<?php echo htmlspecialchars($payment['qr_url']); ?>" alt="QR Code" style="max-width: 200px; border-radius: 12px;">
                    <div class="mt-2">
                        <span class="fw-bold text-primary fs-5">Rp <?php echo number_format($payment['total_amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Instructions -->
            <?php if (!empty($instructions)): ?>
                <div class="status-card">
                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Cara Pembayaran</h6>
                    <?php foreach ($instructions as $group): ?>
                        <div class="mb-3">
                            <div class="fw-semibold small mb-2"><?php echo htmlspecialchars($group['title'] ?? ''); ?></div>
                            <?php if (!empty($group['steps'])): ?>
                                <ol class="mb-0">
                                    <?php foreach ($group['steps'] as $step): ?>
                                        <li class="instruction-step"><?php echo $step; ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Checkout URL fallback -->
            <?php if (!empty($payment['checkout_url'])): ?>
                <a href="<?php echo htmlspecialchars($payment['checkout_url']); ?>" target="_blank" class="btn btn-outline-primary w-100 mb-3 py-2">
                    <i class="fas fa-external-link-alt me-2"></i>Buka Halaman Pembayaran Tripay
                </a>
            <?php endif; ?>

            <div class="text-center mt-3">
                <small class="text-muted"><i class="fas fa-sync-alt me-1"></i>Halaman ini akan otomatis update saat pembayaran dikonfirmasi</small>
            </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="packages.php" class="text-muted text-decoration-none small">
                <i class="fas fa-arrow-left me-1"></i>Kembali ke Paket
            </a>
        </div>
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

        function copyCode() {
            const code = document.getElementById('payCode').textContent;
            navigator.clipboard.writeText(code).then(() => {
                const btn = event.target.closest('button');
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin!';
                setTimeout(() => btn.innerHTML = '<i class="fas fa-copy me-1"></i>Salin', 2000);
            });
        }

        <?php if (!$isPaid && !$isExpired && $payment['status'] === 'UNPAID'): ?>
        // Countdown
        const expiredTime = <?php echo strtotime($payment['expired_time']); ?> * 1000;
        function updateCountdown() {
            const now = Date.now();
            const diff = expiredTime - now;
            if (diff <= 0) {
                document.getElementById('countdown').textContent = 'Waktu habis!';
                location.reload();
                return;
            }
            const hours = Math.floor(diff / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const secs = Math.floor((diff % 60000) / 1000);
            document.getElementById('countdown').textContent = 
                String(hours).padStart(2, '0') + ':' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        }
        updateCountdown();
        setInterval(updateCountdown, 1000);

        // Auto-check status every 10 seconds
        setInterval(() => {
            fetch('<?php echo "payment_status.php?ref=" . urlencode($reference) . "&check=1"; ?>')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'PAID' || data.status === 'EXPIRED') location.reload();
                })
                .catch(() => {});
        }, 10000);
        <?php endif; ?>
    </script>
</body>
</html>


