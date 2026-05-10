<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

$website_title = getWebsiteTitle();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// Build query
$where = "1=1";
$params = [];
$types = '';

if (!empty($statusFilter)) {
    $where .= " AND p.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if (!empty($search)) {
    $where .= " AND (p.reference LIKE ? OR p.tripay_reference LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $types .= 'ssss';
}

// Count total
$totalPayments = 0;
try {
    $countSql = "SELECT COUNT(*) as total FROM payments p LEFT JOIN users u ON p.user_id = u.id_user WHERE $where";
    $stmt = $conn->prepare($countSql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $totalPayments = $stmt->get_result()->fetch_assoc()['total'];
} catch (Exception $e) {}

$totalPages = max(1, ceil($totalPayments / $perPage));

// Fetch payments
$payments = [];
try {
    $sql = "SELECT p.*, u.full_name, u.username FROM payments p LEFT JOIN users u ON p.user_id = u.id_user WHERE $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $fetchParams = array_merge($params, [$perPage, $offset]);
    $fetchTypes = $types . 'ii';
    $stmt = $conn->prepare($sql);
    if (!empty($fetchParams)) {
        $stmt->bind_param($fetchTypes, ...$fetchParams);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $payments[] = $row;
} catch (Exception $e) {}

// Stats
$stats = ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'expired' => 0, 'revenue' => 0];
try {
    $statsRes = $conn->query("SELECT status, COUNT(*) as cnt, SUM(total_amount) as amt FROM payments GROUP BY status");
    if ($statsRes) {
        while ($row = $statsRes->fetch_assoc()) {
            $stats['total'] += $row['cnt'];
            $s = strtolower($row['status']);
            if (isset($stats[$s])) $stats[$s] = $row['cnt'];
            if ($row['status'] === 'PAID') $stats['revenue'] = $row['amt'];
        }
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - <?php echo htmlspecialchars($website_title); ?></title>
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
        .stat-card { background: white; border-radius: 14px; border: 1px solid #e2e8f0; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.15s; }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
        .badge-status { font-size: 0.7rem; font-weight: 700; padding: 0.3rem 0.6rem; border-radius: 6px; letter-spacing: 0.04em; }
        .badge-paid { background: #dcfce7; color: #16a34a; }
        .badge-unpaid { background: #fef3c7; color: #d97706; }
        .badge-expired { background: #f1f5f9; color: #64748b; }
        .badge-failed { background: #fee2e2; color: #dc2626; }
        .badge-refund { background: #e0e7ff; color: #4f46e5; }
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
                            <i class="fas fa-receipt me-2" style="color: #64748b;"></i>Payment History
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">View and manage all payment transactions</p>
                    </div>
                    <a href="payment_settings.php" class="btn btn-outline-primary rounded-pill px-3">
                        <i class="fas fa-cog me-2"></i>Payment Settings
                    </a>
                </div>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon" style="background: #eff6ff; color: #2563eb;"><i class="fas fa-receipt"></i></div>
                                <div>
                                    <div class="text-muted small">Total</div>
                                    <div class="fw-bold fs-5"><?php echo number_format($stats['total']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon" style="background: #dcfce7; color: #16a34a;"><i class="fas fa-check-circle"></i></div>
                                <div>
                                    <div class="text-muted small">Paid</div>
                                    <div class="fw-bold fs-5"><?php echo number_format($stats['paid']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon" style="background: #fef3c7; color: #d97706;"><i class="fas fa-clock"></i></div>
                                <div>
                                    <div class="text-muted small">Unpaid</div>
                                    <div class="fw-bold fs-5"><?php echo number_format($stats['unpaid']); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon" style="background: #f0fdf4; color: #16a34a;"><i class="fas fa-money-bill-wave"></i></div>
                                <div>
                                    <div class="text-muted small">Revenue</div>
                                    <div class="fw-bold fs-6">Rp <?php echo number_format($stats['revenue'], 0, ',', '.'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="content-card">
                    <form class="row g-3 align-items-end mb-4" method="GET">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Search</label>
                            <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Reference, name...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <?php foreach (['UNPAID','PAID','EXPIRED','FAILED','REFUND'] as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i>Filter</button>
                        </div>
                    </form>

                    <?php if (empty($payments)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                            <p>No payment records found.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr class="text-muted small text-uppercase">
                                        <th style="font-size: 0.72rem;">Reference</th>
                                        <th style="font-size: 0.72rem;">User</th>
                                        <th style="font-size: 0.72rem;">Method</th>
                                        <th style="font-size: 0.72rem;">Amount</th>
                                        <th style="font-size: 0.72rem;">Status</th>
                                        <th style="font-size: 0.72rem;">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $p): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold small"><?php echo htmlspecialchars($p['reference']); ?></div>
                                                <?php if ($p['tripay_reference']): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($p['tripay_reference']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="small fw-semibold"><?php echo htmlspecialchars($p['full_name'] ?? 'Unknown'); ?></div>
                                                <small class="text-muted">@<?php echo htmlspecialchars($p['username'] ?? ''); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($p['method']); ?></span>
                                            </td>
                                            <td class="fw-semibold small">
                                                <?php if ((int)$p['total_amount'] === 0): ?>
                                                    <span class="text-success"><i class="fas fa-gift me-1"></i>GRATIS</span>
                                                <?php else: ?>
                                                    Rp <?php echo number_format($p['total_amount'], 0, ',', '.'); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'PAID' => 'badge-paid', 'UNPAID' => 'badge-unpaid',
                                                    'EXPIRED' => 'badge-expired', 'FAILED' => 'badge-failed',
                                                    'REFUND' => 'badge-refund'
                                                ];
                                                $cls = $statusClass[$p['status']] ?? 'badge-expired';
                                                ?>
                                                <span class="badge-status <?php echo $cls; ?>"><?php echo $p['status']; ?></span>
                                            </td>
                                            <td class="small text-muted"><?php echo date('d M Y H:i', strtotime($p['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <nav class="mt-4">
                                <ul class="pagination justify-content-center mb-0">
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($statusFilter); ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
