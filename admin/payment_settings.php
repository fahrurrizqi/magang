<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';

$website_title = getWebsiteTitle();

// Check admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Ensure payments table exists (includes voucher_code for tracking)
$conn->query("CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_id VARCHAR(100) NOT NULL,
    reference VARCHAR(100) UNIQUE NOT NULL,
    tripay_reference VARCHAR(100) DEFAULT NULL,
    method VARCHAR(50) NOT NULL,
    method_name VARCHAR(100) DEFAULT NULL,
    amount INT NOT NULL DEFAULT 0,
    fee INT NOT NULL DEFAULT 0,
    total_amount INT NOT NULL DEFAULT 0,
    status ENUM('UNPAID','PAID','EXPIRED','FAILED','REFUND') NOT NULL DEFAULT 'UNPAID',
    pay_url TEXT DEFAULT NULL,
    checkout_url TEXT DEFAULT NULL,
    pay_code VARCHAR(255) DEFAULT NULL,
    qr_url TEXT DEFAULT NULL,
    instructions TEXT DEFAULT NULL,
    expired_time DATETIME DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    callback_data TEXT DEFAULT NULL,
    voucher_code VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_package_id (package_id),
    INDEX idx_status (status),
    INDEX idx_reference (reference),
    INDEX idx_tripay_reference (tripay_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Helper to save setting
function savePaymentSetting($key, $value) {
    global $conn;
    $conn->query("CREATE TABLE IF NOT EXISTS site_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->bind_param("ss", $key, $value);
    return $stmt->execute();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_tripay_config') {
            $keys = ['tripay_api_key', 'tripay_private_key', 'tripay_merchant_code'];
            foreach ($keys as $k) {
                $val = trim($_POST[$k] ?? '');
                savePaymentSetting($k, $val);
            }
            $sandbox = isset($_POST['tripay_sandbox_mode']) ? '1' : '0';
            savePaymentSetting('tripay_sandbox_mode', $sandbox);
            $success = 'Tripay configuration saved successfully!';
        } elseif ($_POST['action'] === 'save_package_price') {
            $pkg_id = $_POST['package_id'] ?? '';
            $price = (int)($_POST['price'] ?? 0);
            if (!empty($pkg_id)) {
                // Add price column if needed
                $conn->query("ALTER TABLE test_packages ADD COLUMN IF NOT EXISTS price INT NOT NULL DEFAULT 0 AFTER tags");
                $stmt = $conn->prepare("UPDATE test_packages SET price = ? WHERE id = ?");
                $stmt->bind_param("is", $price, $pkg_id);
                if ($stmt->execute()) {
                    $success = 'Package price updated!';
                } else {
                    $error = 'Failed to update price.';
                }
            }
        } elseif ($_POST['action'] === 'test_connection') {
            $tripay = new TripayHelper();
            if (!$tripay->isConfigured()) {
                $error = 'Please save your Tripay API credentials first.';
            } else {
                $channels = $tripay->getPaymentChannels();
                if (!empty($channels)) {
                    $success = 'Connection successful! Found ' . count($channels) . ' payment channels.';
                } else {
                    $error = 'Connection failed. Please check your API credentials.';
                }
            }
        }
    }
}

// Get current settings
$tripay_api_key = getSiteSetting('tripay_api_key', '');
$tripay_private_key = getSiteSetting('tripay_private_key', '');
$tripay_merchant_code = getSiteSetting('tripay_merchant_code', '');
$tripay_sandbox_mode = getSiteSetting('tripay_sandbox_mode', '1');

// Get packages for price management
$packages = [];
try {
    $res = $conn->query("SELECT id, name, description, price FROM test_packages WHERE status = 'active' ORDER BY id");
    if ($res) {
        while ($row = $res->fetch_assoc()) $packages[] = $row;
    }
} catch (Exception $e) {
    // table or column might not exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Settings - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 16.66667%; padding: 2rem; min-height: 100vh; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; } }
        .content-card { background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 2rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .section-title { font-size: 1rem; font-weight: 700; color: #1e293b; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.5rem; }
        .section-title .icon-box { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem; flex-shrink: 0; }
        .api-key-input { font-family: 'Fira Code', 'Courier New', monospace; font-size: 0.85rem; letter-spacing: 0.5px; }
        .sandbox-badge { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; font-weight: 700; padding: 0.25rem 0.6rem; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.04em; background: #fef3c7; color: #d97706; }
        .production-badge { background: #dcfce7; color: #16a34a; }
        .price-input { max-width: 160px; }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>

            <div class="col-md-10 offset-md-2 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">
                            <i class="fas fa-credit-card me-2" style="color: #64748b;"></i>Payment Settings
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Configure Tripay payment gateway for your TOEFL ITP packages</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="payments.php" class="btn btn-outline-primary rounded-pill px-3">
                            <i class="fas fa-list me-2"></i>Payment History
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary rounded-pill px-3">
                            <i class="fas fa-arrow-left me-2"></i>Dashboard
                        </a>
                    </div>
                </div>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4">
                        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <!-- API Credentials -->
                        <div class="content-card">
                            <div class="section-title">
                                <span class="icon-box" style="background: #eff6ff; color: #2563eb;">
                                    <i class="fas fa-key"></i>
                                </span>
                                Tripay API Credentials
                                <span class="ms-auto <?php echo $tripay_sandbox_mode === '1' ? 'sandbox-badge' : 'sandbox-badge production-badge'; ?>">
                                    <i class="fas fa-<?php echo $tripay_sandbox_mode === '1' ? 'flask' : 'shield-alt'; ?>"></i>
                                    <?php echo $tripay_sandbox_mode === '1' ? 'Sandbox' : 'Production'; ?>
                                </span>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="action" value="save_tripay_config">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">API Key</label>
                                    <input type="text" class="form-control api-key-input" name="tripay_api_key" 
                                        value="<?php echo htmlspecialchars($tripay_api_key); ?>" 
                                        placeholder="DEV-xxxxxxxxxxxxx">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Private Key</label>
                                    <input type="password" class="form-control api-key-input" name="tripay_private_key" 
                                        value="<?php echo htmlspecialchars($tripay_private_key); ?>" 
                                        placeholder="xxxxx-xxxxx-xxxxx">
                                    <small class="text-muted">Used for signature generation and callback verification</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Merchant Code</label>
                                    <input type="text" class="form-control api-key-input" name="tripay_merchant_code" 
                                        value="<?php echo htmlspecialchars($tripay_merchant_code); ?>" 
                                        placeholder="T12345">
                                </div>

                                <div class="mb-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="sandboxMode" name="tripay_sandbox_mode" 
                                            <?php echo $tripay_sandbox_mode === '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold small" for="sandboxMode">
                                            Sandbox Mode (for testing)
                                        </label>
                                    </div>
                                    <small class="text-muted">Enable sandbox mode to use Tripay's test environment</small>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="fas fa-save me-2"></i>Save Configuration
                                    </button>
                                </div>
                            </form>

                            <hr class="my-4">

                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="test_connection">
                                <button type="submit" class="btn btn-outline-success px-4">
                                    <i class="fas fa-plug me-2"></i>Test Connection
                                </button>
                            </form>
                        </div>

                        <!-- Package Pricing -->
                        <div class="content-card">
                            <div class="section-title">
                                <span class="icon-box" style="background: #faf5ff; color: #7c3aed;">
                                    <i class="fas fa-tags"></i>
                                </span>
                                Package Pricing
                            </div>

                            <?php if (empty($packages)): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-box-open fa-2x mb-2 opacity-25"></i>
                                    <p class="mb-0">No active packages found. Create packages first.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr class="text-muted small text-uppercase">
                                                <th style="font-size: 0.75rem;">Package</th>
                                                <th style="font-size: 0.75rem; width: 180px;">Price (Rp)</th>
                                                <th style="font-size: 0.75rem; width: 100px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($packages as $pkg): ?>
                                                <tr>
                                                    <td>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($pkg['name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($pkg['description'] ?? ''); ?></small>
                                                    </td>
                                                    <td>
                                                        <form method="POST" class="d-flex gap-2 align-items-center">
                                                            <input type="hidden" name="action" value="save_package_price">
                                                            <input type="hidden" name="package_id" value="<?php echo htmlspecialchars($pkg['id']); ?>">
                                                            <input type="number" class="form-control form-control-sm price-input" name="price" 
                                                                value="<?php echo (int)($pkg['price'] ?? 0); ?>" min="0" step="1000">
                                                    </td>
                                                    <td>
                                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-save"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <small class="text-muted mt-2 d-block">
                                    <i class="fas fa-info-circle me-1"></i>Set price to <strong>0</strong> for free packages.
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <!-- Callback URL Info -->
                        <div class="content-card">
                            <div class="section-title">
                                <span class="icon-box" style="background: #dcfce7; color: #16a34a;">
                                    <i class="fas fa-link"></i>
                                </span>
                                Callback URL
                            </div>
                            <p class="text-muted small">Register this URL in your Tripay merchant dashboard for payment notifications:</p>
                            <?php
                            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                            $basePath = dirname(dirname($_SERVER['SCRIPT_NAME']));
                            $callbackUrl = $scheme . '://' . $host . rtrim($basePath, '/') . '/api/tripay_callback.php';
                            ?>
                            <div class="bg-light rounded-3 p-3 mb-3" style="word-break: break-all;">
                                <code id="callbackUrl" class="text-dark small"><?php echo htmlspecialchars($callbackUrl); ?></code>
                            </div>
                            <button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('callbackUrl').textContent); this.innerHTML='<i class=\'fas fa-check me-1\'></i>Copied!'; setTimeout(()=>this.innerHTML='<i class=\'fas fa-copy me-1\'></i>Copy URL', 2000);">
                                <i class="fas fa-copy me-1"></i>Copy URL
                            </button>
                        </div>

                        <!-- Setup Guide -->
                        <div class="content-card">
                            <div class="section-title">
                                <span class="icon-box" style="background: #fef3c7; color: #d97706;">
                                    <i class="fas fa-book"></i>
                                </span>
                                Setup Guide
                            </div>
                            <ol class="small text-muted" style="line-height: 2;">
                                <li>Login ke <a href="https://tripay.co.id" target="_blank">Tripay Dashboard</a></li>
                                <li>Buka menu <strong>Merchant → Opsi → Edit</strong></li>
                                <li>Copy <strong>API Key</strong>, <strong>Private Key</strong>, dan <strong>Merchant Code</strong></li>
                                <li>Paste di form sebelah kiri</li>
                                <li>Daftarkan <strong>Callback URL</strong> di atas ke dashboard Tripay</li>
                                <li>Aktifkan <strong>Sandbox Mode</strong> untuk testing</li>
                                <li>Klik <strong>Test Connection</strong> untuk verifikasi</li>
                                <li>Set harga paket yang diinginkan</li>
                            </ol>
                        </div>

                        <!-- Status -->
                        <div class="content-card">
                            <div class="section-title">
                                <span class="icon-box" style="background: #f1f5f9; color: #475569;">
                                    <i class="fas fa-clipboard-list"></i>
                                </span>
                                Current Status
                            </div>
                            <table class="table table-sm mb-0">
                                <tr>
                                    <td class="text-muted small border-0">API Key</td>
                                    <td class="border-0">
                                        <?php if (!empty($tripay_api_key)): ?>
                                            <span class="badge bg-success-subtle text-success"><i class="fas fa-check-circle me-1"></i>Set</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary"><i class="fas fa-minus-circle me-1"></i>Not set</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted small">Private Key</td>
                                    <td>
                                        <?php if (!empty($tripay_private_key)): ?>
                                            <span class="badge bg-success-subtle text-success"><i class="fas fa-check-circle me-1"></i>Set</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary"><i class="fas fa-minus-circle me-1"></i>Not set</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted small">Merchant Code</td>
                                    <td>
                                        <?php if (!empty($tripay_merchant_code)): ?>
                                            <span class="badge bg-success-subtle text-success"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($tripay_merchant_code); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary"><i class="fas fa-minus-circle me-1"></i>Not set</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted small">Mode</td>
                                    <td>
                                        <span class="badge <?php echo $tripay_sandbox_mode === '1' ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success'; ?>">
                                            <?php echo $tripay_sandbox_mode === '1' ? 'Sandbox' : 'Production'; ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setTimeout(() => {
            document.querySelectorAll('.alert-dismissible, .alert').forEach(a => {
                const btn = a.querySelector('.btn-close');
                if (btn) btn.click();
            });
        }, 5000);
    </script>
</body>
</html>
