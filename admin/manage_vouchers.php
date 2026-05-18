<?php
session_start();
require_once '../includes/config.php';
require_once 'includes/admin_config.php';
require_once '../includes/settings.php';
require_once '../includes/VoucherHelper.php';

// Check Authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$message = '';
$messageType = '';

// Ensure tables exist
VoucherHelper::ensureTablesExist($conn);

// Get all active packages for voucher generation (NEW per-package system)
$allPackages = VoucherHelper::getAvailablePackagesForVoucher($conn);
$hasAvailablePackages = !empty($allPackages);

// Fallback: legacy category-based prices (for old batches display only)
$packagePrices = VoucherHelper::getAllPackagePrices($conn);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        $result = VoucherHelper::generateBatch($conn, [
            'batch_name' => trim($_POST['batch_name'] ?? ''),
            'tier' => $_POST['tier'] ?? 'min10',
            'package_id' => $_POST['package_id'] ?? null,
            'package_type' => $_POST['package_type'] ?? 'full',
            'quantity' => (int)($_POST['quantity'] ?? 10),
            'discount_price' => (int)($_POST['discount_price'] ?? 0),
            'validity_days' => (int)($_POST['validity_days'] ?? 30),
            'created_by' => $_SESSION['user_id']
        ]);

        if ($result['success']) {
            $message = $result['message'] . " (Harga per voucher: Rp " . number_format($result['discount_price'], 0, ',', '.') . ")";
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'danger';
        }
    } elseif ($action === 'deactivate_batch') {
        $batchId = (int)$_POST['batch_id'];
        $conn->query("UPDATE voucher_batches SET status = 'inactive' WHERE id = $batchId");
        $conn->query("UPDATE vouchers SET status = 'expired' WHERE batch_id = $batchId AND status = 'available'");
        $message = "Batch berhasil dinonaktifkan.";
        $messageType = 'success';
    } elseif ($action === 'delete_batch') {
        $batchId = (int)$_POST['batch_id'];
        // Delete vouchers first (or rely on CASCADE), then batch
        $conn->query("DELETE FROM vouchers WHERE batch_id = $batchId");
        $conn->query("DELETE FROM voucher_batches WHERE id = $batchId");
        $message = "Batch dan semua voucher di dalamnya berhasil dihapus permanen.";
        $messageType = 'success';
    }
}

// Fetch all batches
$batches = VoucherHelper::getAllBatches($conn);

// Fetch vouchers for detail view
$detailBatchId = (int)($_GET['batch'] ?? 0);
$detailVouchers = [];
$detailBatch = null;
if ($detailBatchId > 0) {
    $detailVouchers = VoucherHelper::getBatchVouchers($conn, $detailBatchId);
    foreach ($batches as $b) {
        if ((int)$b['id'] === $detailBatchId) {
            $detailBatch = $b;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vouchers - <?php echo htmlspecialchars($website_title); ?> Admin</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 16.66667%; padding: 2rem; min-height: 100vh; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; } }
        .content-card { background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 2rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .tier-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; text-align: center; transition: all 0.2s; cursor: pointer; }
        .tier-card:hover { border-color: #93c5fd; background: #eff6ff; }
        .tier-card.selected { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .tier-card h6 { font-weight: 700; margin-bottom: 0.25rem; }
        .tier-card .price { font-size: 0.85rem; color: #64748b; }
        .tier-card .min-qty { font-size: 0.72rem; color: #94a3b8; margin-top: 0.25rem; }
        .table-custom { width: 100%; border-collapse: separate; border-spacing: 0; }
        .table-custom th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 0.75rem 1rem; border-bottom: 1px solid #e2e8f0; }
        .table-custom td { padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #334155; font-size: 0.85rem; }
        .table-custom tr:hover td { background-color: #f8fafc; }
        .status-badge { padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.72rem; font-weight: 600; }
        .status-active { background-color: #dcfce7; color: #16a34a; }
        .status-inactive { background-color: #fef2f2; color: #dc2626; }
        .status-available { background-color: #dcfce7; color: #16a34a; }
        .status-used { background-color: #dbeafe; color: #2563eb; }
        .status-expired { background-color: #f1f5f9; color: #94a3b8; }
        .voucher-code { font-family: 'Courier New', monospace; font-weight: 700; font-size: 0.9rem; color: #0f172a; background: #f8fafc; padding: 0.15rem 0.4rem; border-radius: 4px; }
        .pricing-table td { padding: 0.5rem 0.75rem; font-size: 0.82rem; }
        .pricing-table th { font-size: 0.72rem; padding: 0.5rem 0.75rem; }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-10 offset-md-2 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">
                            <i class="fas fa-ticket-alt me-2" style="color: #16a34a;"></i>Manage Vouchers
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Generate dan kelola kode voucher untuk mitra</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <?php
                            $totalAvailable = 0;
                            $totalUsed = 0;
                            foreach ($batches as $b) {
                                $totalAvailable += (int)($b['available_count'] ?? 0);
                                $totalUsed += (int)($b['used_count'] ?? 0);
                            }
                        ?>
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.78rem;">
                            <i class="fas fa-layer-group me-1 text-primary"></i><?php echo count($batches); ?> Batch
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.78rem;">
                            <i class="fas fa-ticket-alt me-1 text-success"></i><?php echo $totalAvailable; ?> Tersedia
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.78rem;">
                            <i class="fas fa-check-circle me-1 text-info"></i><?php echo $totalUsed; ?> Terpakai
                        </span>
                        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#generateModal">
                            <i class="fas fa-plus me-2"></i>Generate Voucher
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $messageType == 'danger' ? 'alert-danger' : 'alert-success'; ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas <?php echo $messageType == 'danger' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> fs-4 me-3"></i>
                        <div><?php echo htmlspecialchars($message); ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Pricing Reference (Dynamic from DB) -->
                <div class="content-card mb-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Referensi Harga (dari Database)</h6>
                    <?php if (!$hasAvailablePackages): ?>
                        <div class="alert alert-warning small mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>Belum ada paket dengan harga > 0 di database. Silakan atur harga paket di <a href="manage_packages.php"><strong>Manage Packages</strong></a> terlebih dahulu.
                        </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm pricing-table mb-0">
                            <thead>
                                <tr>
                                    <th>Paket</th>
                                    <th>Harga Normal</th>
                                    <th class="text-secondary">Retail (1)</th>
                                    <th class="text-success">Mitra (10)</th>
                                    <th class="text-primary">Bundling 50</th>
                                    <th class="text-warning">Bundling 75+</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allPackages as $pkg): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($pkg['name']); ?></td>
                                    <td>Rp <?php echo number_format($pkg['price'], 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format(VoucherHelper::getSuggestedPrice((int)$pkg['price'], 'retail'), 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format(VoucherHelper::getSuggestedPrice((int)$pkg['price'], 'min10'), 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format(VoucherHelper::getSuggestedPrice((int)$pkg['price'], 'bundling50'), 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format(VoucherHelper::getSuggestedPrice((int)$pkg['price'], 'bundling75'), 0, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted d-block mt-2"><i class="fas fa-info-circle me-1"></i>Harga di atas adalah <strong>saran otomatis</strong> berdasarkan harga paket di database. Anda bisa mengubah harga saat generate voucher.</small>
                    <?php endif; ?>
                </div>

                <?php if ($detailBatch): ?>
                <!-- Detail View -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold mb-1">
                                <i class="fas fa-list me-2"></i><?php echo htmlspecialchars($detailBatch['batch_name']); ?>
                            </h6>
                            <span class="status-badge status-<?php echo $detailBatch['status']; ?>">
                                <?php echo strtoupper($detailBatch['status']); ?>
                            </span>
                            <span class="badge bg-secondary ms-1"><?php echo VoucherHelper::getTierLabel($detailBatch['tier']); ?></span>
                            <?php if (!empty($detailBatch['package_id'])): ?>
                            <span class="badge bg-primary ms-1"><?php echo htmlspecialchars($detailBatch['package_id']); ?></span>
                            <?php else: ?>
                            <span class="badge bg-info ms-1"><?php echo VoucherHelper::getPackageTypeLabel($detailBatch['package_type']); ?></span>
                            <?php endif; ?>
                            <span class="badge bg-success ms-1">Rp <?php echo number_format($detailBatch['discount_price'], 0, ',', '.'); ?> /voucher</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success btn-sm rounded-pill" onclick="exportToCSV()">
                            <i class="fas fa-file-csv me-1"></i>Export CSV
                        </button>
                        <button class="btn btn-info btn-sm rounded-pill" onclick="copyAllCodes(this)">
                            <i class="fab fa-whatsapp me-1"></i>Copy untuk WA
                        </button>
                        <button class="btn btn-outline-secondary btn-sm rounded-pill" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                        <a href="manage_vouchers.php" class="btn btn-outline-secondary btn-sm rounded-pill">
                            <i class="fas fa-arrow-left me-1"></i>Kembali
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table-custom" id="voucherTable">
                        <thead><tr><th>Kode</th><th>Status</th><th>Digunakan Oleh</th><th>Tanggal Pakai</th></tr></thead>
                        <tbody>
                            <?php foreach ($detailVouchers as $v): ?>
                            <tr data-code="<?php echo htmlspecialchars($v['code']); ?>">
                                <td><span class="voucher-code"><?php echo htmlspecialchars($v['code']); ?></span></td>
                                <td><span class="status-badge status-<?php echo $v['status']; ?>"><?php echo strtoupper($v['status']); ?></span></td>
                                <td><?php echo $v['used_by_name'] ? htmlspecialchars($v['used_by_name']) . ' (' . htmlspecialchars($v['used_by_username']) . ')' : '-'; ?></td>
                                <td><?php echo $v['used_at'] ? date('d M Y H:i', strtotime($v['used_at'])) : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
                <?php else: ?>
                <!-- Batch List -->
                <div class="content-card p-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Batch</th>
                                    <th>Tier</th>
                                    <th>Tipe Paket</th>
                                    <th>Harga/Voucher</th>
                                    <th>Voucher</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th class="text-end px-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($batches)): ?>
                                    <tr><td colspan="8" class="text-center py-5 text-muted">Belum ada batch voucher. Klik "Generate Voucher" untuk membuat.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($batches as $b): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($b['batch_name']); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo VoucherHelper::getTierLabel($b['tier']); ?></span></td>
                                        <td>
                                    <?php if (!empty($b['package_id'])): ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($b['package_id']); ?></span>
                                    <?php else: ?>
                                        <?php echo VoucherHelper::getPackageTypeLabel($b['package_type']); ?>
                                    <?php endif; ?>
                                </td>
                                        <td class="fw-bold text-primary">Rp <?php echo number_format($b['discount_price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="text-success fw-bold"><?php echo $b['available_count']; ?></span>
                                            <span class="text-muted">/<?php echo $b['total_vouchers']; ?></span>
                                            <?php if ($b['used_count'] > 0): ?>
                                                <small class="text-muted">(<?php echo $b['used_count']; ?> terpakai)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="status-badge status-<?php echo $b['status']; ?>"><?php echo strtoupper($b['status']); ?></span></td>
                                        <td class="small text-muted"><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                                        <td class="text-end px-4">
                                            <a href="manage_vouchers.php?batch=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-primary me-1 rounded-2" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($b['status'] === 'active'): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Nonaktifkan batch ini? Semua voucher yang belum terpakai akan diexpire.')">
                                                <input type="hidden" name="action" value="deactivate_batch">
                                                <input type="hidden" name="batch_id" value="<?php echo $b['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning me-1 rounded-2" title="Nonaktifkan"><i class="fas fa-ban"></i></button>
                                            </form>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('HAPUS PERMANEN batch ini beserta semua voucher di dalamnya? Tindakan ini tidak bisa dibatalkan!')">
                                                <input type="hidden" name="action" value="delete_batch">
                                                <input type="hidden" name="batch_id" value="<?php echo $b['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus Permanen"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Generate Modal -->
    <div class="modal fade" id="generateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-magic me-2"></i>Generate Voucher Batch</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="generate">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Batch</label>
                            <input type="text" class="form-control" name="batch_name" placeholder="Contoh: Mitra Kampus A - Maret 2026" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tier Harga</label>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <div class="tier-card selected" onclick="selectTier(this, 'min10')">
                                        <input type="radio" name="tier" value="min10" class="d-none" checked>
                                        <h6>Mitra</h6>
                                        <div class="price">Min. 10 voucher</div>
                                        <div class="min-qty">~75% harga normal</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="tier-card" onclick="selectTier(this, 'bundling50')">
                                        <input type="radio" name="tier" value="bundling50" class="d-none">
                                        <h6>Bundling 50</h6>
                                        <div class="price">Min. 50 voucher</div>
                                        <div class="min-qty">~62.5% harga normal</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="tier-card" onclick="selectTier(this, 'bundling75')">
                                        <input type="radio" name="tier" value="bundling75" class="d-none">
                                        <h6>Bundling 75+</h6>
                                        <div class="price">Min. 75 voucher</div>
                                        <div class="min-qty">50% harga normal</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="tier-card" onclick="selectTier(this, 'retail')">
                                        <input type="radio" name="tier" value="retail" class="d-none">
                                        <h6>Retail</h6>
                                        <div class="price">Min. 1 voucher</div>
                                        <div class="min-qty">Harga normal</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Paket Tujuan</label>
                                <select class="form-select" name="package_id" id="packageId" onchange="updateSuggestedPrice()">
                                    <?php foreach ($allPackages as $pkg): ?>
                                    <option value="<?php echo htmlspecialchars($pkg['id']); ?>" data-price="<?php echo (int)$pkg['price']; ?>"><?php echo htmlspecialchars($pkg['name']); ?> (Rp <?php echo number_format($pkg['price'], 0, ',', '.'); ?>)</option>
                                    <?php endforeach; ?>
                                    <?php if (empty($allPackages)): ?>
                                    <option value="" disabled selected>Tidak ada paket dengan harga > 0</option>
                                    <?php endif; ?>
                                </select>
                                <input type="hidden" name="package_type" value="full">
                                <?php if ($hasAvailablePackages): ?>
                                <small class="text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i>Voucher ini hanya berlaku untuk paket yang dipilih.</small>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Jumlah Voucher</label>
                                <input type="number" class="form-control" name="quantity" id="voucherQty" value="10" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Masa Berlaku (hari)</label>
                                <input type="number" class="form-control" name="validity_days" value="30" min="1">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Harga per Voucher (Rp)</label>
                            <input type="number" class="form-control" name="discount_price" id="discountPriceInput" value="" min="0" placeholder="Kosongkan untuk harga saran, isi 0 untuk gratis">
                            <small class="text-muted" id="suggestedPriceHint">
                                <i class="fas fa-lightbulb me-1 text-warning"></i>Saran: <strong id="suggestedAmount">-</strong>
                                <a href="#" onclick="applySuggestedPrice(); return false;" class="ms-2 text-primary"><i class="fas fa-check me-1"></i>Gunakan saran</a>
                            </small>
                            <small class="text-muted d-block mt-1"><i class="fas fa-info-circle me-1 text-info"></i>Isi <strong>0</strong> untuk voucher gratis (100% diskon). Kosongkan untuk pakai harga saran otomatis.</small>
                        </div>

                        <div class="alert alert-info small mb-0">
                            <i class="fas fa-calculator me-1"></i>
                            Harga normal: <strong id="normalPriceDisplay">-</strong> →
                            Harga voucher: <strong id="voucherPriceDisplay">-</strong>
                            (<span id="discountPercentDisplay">-</span> diskon)
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-magic me-2"></i>Generate Voucher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dynamic prices from DB (per-package)
        const dbPrices = {
            <?php foreach ($allPackages as $pkg): ?>
            '<?php echo addslashes($pkg['id']); ?>': <?php echo (int)$pkg['price']; ?>,
            <?php endforeach; ?>
        };

        // Discount ratios per tier
        const tierRatios = { retail: 1.0, min10: 0.75, bundling50: 0.625, bundling75: 0.50 };
        const minQty = { retail: 1, min10: 10, bundling50: 50, bundling75: 75 };
        let currentTier = 'min10';
        let currentSuggested = 0;

        function selectTier(el, tier) {
            document.querySelectorAll('.tier-card').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input[type=radio]').checked = true;
            currentTier = tier;
            document.getElementById('voucherQty').min = minQty[tier];
            if (parseInt(document.getElementById('voucherQty').value) < minQty[tier]) {
                document.getElementById('voucherQty').value = minQty[tier];
            }
            updateSuggestedPrice();
        }

        function getNormalPrice() {
            const sel = document.getElementById('packageId');
            const opt = sel.options[sel.selectedIndex];
            return parseInt(opt?.dataset?.price || dbPrices[sel.value] || 0);
        }

        function updateSuggestedPrice() {
            const normalPrice = getNormalPrice();
            const suggested = Math.round(normalPrice * tierRatios[currentTier]);
            currentSuggested = suggested;

            document.getElementById('suggestedAmount').textContent = 'Rp ' + suggested.toLocaleString('id-ID');
            document.getElementById('normalPriceDisplay').textContent = 'Rp ' + normalPrice.toLocaleString('id-ID');

            updateDiscountDisplay();
        }

        function applySuggestedPrice() {
            document.getElementById('discountPriceInput').value = currentSuggested;
            updateDiscountDisplay();
        }

        function updateDiscountDisplay() {
            const normalPrice = getNormalPrice();
            const inputVal = document.getElementById('discountPriceInput').value;

            if (inputVal === '') {
                // Empty = auto-calculate (show suggested as preview)
                const suggested = Math.round(normalPrice * tierRatios[currentTier]);
                document.getElementById('voucherPriceDisplay').innerHTML = '<span class="text-muted">Rp ' + suggested.toLocaleString('id-ID') + ' (saran)</span>';
                if (normalPrice > 0) {
                    const pct = Math.round((1 - suggested / normalPrice) * 100);
                    document.getElementById('discountPercentDisplay').textContent = pct + '% (saran)';
                } else {
                    document.getElementById('discountPercentDisplay').textContent = '-';
                }
                return;
            }

            const voucherPrice = parseInt(inputVal) || 0;
            document.getElementById('voucherPriceDisplay').textContent = 'Rp ' + voucherPrice.toLocaleString('id-ID');

            if (normalPrice > 0 && voucherPrice >= 0) {
                const pct = Math.round((1 - voucherPrice / normalPrice) * 100);
                document.getElementById('discountPercentDisplay').textContent = pct + '%';
            } else {
                document.getElementById('discountPercentDisplay').textContent = '-';
            }
        }

        document.getElementById('discountPriceInput').addEventListener('input', updateDiscountDisplay);

        // Initialize
        updateSuggestedPrice();

        // ===== EXPORT & SHARE FUNCTIONS =====
        function exportToCSV() {
            const batchName = <?php echo json_encode($detailBatch['batch_name'] ?? 'vouchers'); ?>;
            const rows = document.querySelectorAll('#voucherTable tbody tr');
            let csv = '\uFEFF'; // BOM for Excel
            csv += 'Kode,Status,Digunakan Oleh,Tanggal Pakai\n';

            rows.forEach(row => {
                const code = row.querySelector('td:nth-child(1)').textContent.trim();
                const status = row.querySelector('td:nth-child(2)').textContent.trim();
                const user = row.querySelector('td:nth-child(3)').textContent.trim();
                const date = row.querySelector('td:nth-child(4)').textContent.trim();
                csv += `"${code}","${status}","${user}","${date}"\n`;
            });

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = batchName.replace(/\s+/g, '_') + '_vouchers.csv';
            link.click();
        }

        function copyAllCodes(btn) {
            const packageName = <?php echo json_encode($detailBatch['package_id'] ?? $detailBatch['package_type'] ?? 'Paket'); ?>;
            const price = <?php echo json_encode('Rp ' . number_format($detailBatch['discount_price'] ?? 0, 0, ',', '.')); ?>;
            const siteUrl = <?php echo json_encode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'test.osee.co.id')); ?>;
            const rows = document.querySelectorAll('#voucherTable tbody tr');
            let availableCodes = [];

            rows.forEach(row => {
                const code = row.querySelector('td:nth-child(1)').textContent.trim();
                const status = row.querySelector('td:nth-child(2)').textContent.trim();
                if (status === 'AVAILABLE') {
                    availableCodes.push(code);
                }
            });

            if (availableCodes.length === 0) {
                alert('Tidak ada voucher yang tersedia (available) di batch ini.');
                return;
            }

            const messages = availableCodes.map(code => {
                return `Selamat! Gunakan kode voucher di bawah ini untuk mendapatkan akses Paket: *${packageName}*.\n\n` +
                       `Kode Voucher Anda:\n*${code}*\n\n` +
                       `Langkah-Langkah Penggunaan:\n` +
                       `1. Akses Situs: Buka browser dan kunjungi laman ${siteUrl}/.\n` +
                       `2. Registrasi: Jika belum memiliki akun, klik "Register", lengkapi data diri Anda, lalu klik "Create Account".\n` +
                       `3. Pilih Paket: Masuk ke menu "Packages" dan cari paket bernama "${packageName}".\n` +
                       `4. Checkout: Klik ikon keranjang hijau bertuliskan "Beli Sekarang".\n` +
                       `5. Klaim Voucher: Masukkan kode voucher di atas pada kolom yang tersedia, lalu klik "Cek". Pastikan total harga otomatis berubah menjadi ${price}.\n` +
                       `7. Selesaikan Pesanan: Pilih metode pembayaran "Gopay (transfer manual)". Klik "Bayar Sekarang".\n` +
                       `8. Simulasi Anda telah aktif dan siap digunakan!\n\n` +
                       `Note:\n` +
                       `Satu kode voucher hanya berlaku untuk 1x pemakaian.\n` +
                       `Pastikan penulisan kode voucher sudah sesuai (perhatikan huruf kapital dan angka).\n\n` +
                       `Selamat berlatih dan semoga sukses!`;
            });

            const text = messages.join('\n\n━━━━━━━━━━━━━━━━━━\n\n');

            // Robust copy with multiple fallbacks
            function doCopy() {
                const originalHTML = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin!';
                btn.classList.remove('btn-info');
                btn.classList.add('btn-success');
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-info');
                }, 2000);
            }

            // Try navigator.clipboard first
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(doCopy).catch(() => {
                    // Fallback: execCommand
                    fallbackCopy(text);
                });
            } else {
                fallbackCopy(text);
            }

            function fallbackCopy(textToCopy) {
                const textarea = document.createElement('textarea');
                textarea.value = textToCopy;
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                textarea.style.top = '0';
                document.body.appendChild(textarea);
                textarea.focus();
                textarea.select();
                try {
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textarea);
                    if (successful) {
                        doCopy();
                    } else {
                        alert('Gagal menyalin. Coba copy manual.');
                    }
                } catch (err) {
                    document.body.removeChild(textarea);
                    alert('Gagal menyalin. Coba copy manual.');
                }
            }
        }
    </script>

    <style>
        @media print {
            .main-content { margin-left: 0 !important; padding: 1rem !important; }
            .admin-sidebar, .mobile-menu-toggle, .btn { display: none !important; }
            .content-card { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
            body { background: white !important; }
        }
    </style>
</body>
</html>
