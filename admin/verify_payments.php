<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';

$website_title = getWebsiteTitle();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$messageType = '';

// Handle verification action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify') {
    $ref = $_POST['reference'] ?? '';
    $note = trim($_POST['note'] ?? 'Verifikasi manual oleh admin');
    if (!empty($ref)) {
        $ok = TripayHelper::verifyPaymentByReference($conn, $ref, 'PAID', $note);
        if ($ok) {
            $message = 'Pembayaran berhasil diverifikasi. User sekarang bisa mengakses paket.';
            $messageType = 'success';
        } else {
            $message = 'Gagal memverifikasi pembayaran.';
            $messageType = 'danger';
        }
    }
}

// Get pending manual payments
$pendingStmt = $conn->prepare("
    SELECT p.*, u.full_name, u.username, u.email, u.phone, pkg.name as package_name
    FROM payments p
    JOIN users u ON p.user_id = u.id_user
    LEFT JOIN test_packages pkg ON p.package_id = pkg.id
    WHERE p.method = 'GOPAY_MANUAL' AND p.status = 'UNPAID'
    ORDER BY p.created_at DESC
");
$pendingStmt->execute();
$pending = $pendingStmt->get_result();

// Get verified manual payments (last 50)
$verifiedStmt = $conn->prepare("
    SELECT p.*, u.full_name, u.username, u.email, pkg.name as package_name
    FROM payments p
    JOIN users u ON p.user_id = u.id_user
    LEFT JOIN test_packages pkg ON p.package_id = pkg.id
    WHERE p.method = 'GOPAY_MANUAL' AND p.status = 'PAID'
    ORDER BY p.paid_at DESC
    LIMIT 50
");
$verifiedStmt->execute();
$verified = $verifiedStmt->get_result();

// Count stats
$statsPending = $pending->num_rows;
$statsTotal = 0;
try {
    $s = $conn->query("SELECT COUNT(*) as c FROM payments WHERE method = 'GOPAY_MANUAL'");
    if ($s) $statsTotal = (int)$s->fetch_assoc()['c'];
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - <?php echo htmlspecialchars($website_title); ?> Admin</title>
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
        .table-custom { width: 100%; border-collapse: separate; border-spacing: 0; }
        .table-custom th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 0.75rem 1rem; border-bottom: 1px solid #e2e8f0; }
        .table-custom td { padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #334155; font-size: 0.85rem; }
        .table-custom tr:hover td { background-color: #f8fafc; }
        .status-badge { padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.72rem; font-weight: 600; }
        .status-unpaid { background-color: #fef3c7; color: #d97706; }
        .status-paid { background-color: #dcfce7; color: #16a34a; }
        .btn-verify { background: linear-gradient(135deg, #22c55e, #16a34a); color: #fff; border: none; border-radius: 8px; padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 600; transition: all 0.2s; }
        .btn-verify:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(22,163,74,0.25); color: #fff; }
        .pay-code { font-family: 'Courier New', monospace; font-weight: 700; background: #f0f9ff; padding: 0.15rem 0.4rem; border-radius: 4px; color: #0e7490; font-size: 0.85rem; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: #94a3b8; }
        .empty-state i { font-size: 2.5rem; margin-bottom: 1rem; color: #cbd5e1; }
        .user-info { display: flex; align-items: center; gap: 0.5rem; }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; flex-shrink: 0; }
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
                            <i class="fas fa-clipboard-check me-2" style="color: #2563eb;"></i>Verifikasi Pembayaran Manual
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Kelola pembayaran GoPay Transfer Manual</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.78rem;">
                            <i class="fas fa-clock me-1 text-warning"></i><?php echo $statsPending; ?> Menunggu
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size:0.78rem;">
                            <i class="fas fa-receipt me-1 text-primary"></i><?php echo $statsTotal; ?> Total
                        </span>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas <?php echo $messageType == 'danger' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> fs-4 me-3"></i>
                        <div><?php echo htmlspecialchars($message); ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Pending Verifications -->
                <div class="content-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-hourglass-half me-2 text-warning"></i>Menunggu Verifikasi</h6>
                        <?php if ($statsPending > 0): ?>
                        <span class="badge bg-warning-subtle text-warning"><?php echo $statsPending; ?> pending</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($pending->num_rows === 0): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p class="fw-semibold mb-1" style="color: #16a34a;">Semua pembayaran sudah terverifikasi!</p>
                            <p class="small mb-0">Tidak ada pembayaran manual yang menunggu verifikasi saat ini.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>User</th>
                                        <th>Paket</th>
                                        <th>Nominal</th>
                                        <th>Ref</th>
                                        <th>Batas Waktu</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $pending->fetch_assoc()): 
                                        $initials = strtoupper(substr($row['full_name'] ?? 'U', 0, 1));
                                        $isExpired = strtotime($row['expired_time']) < time();
                                    ?>
                                    <tr>
                                        <td class="small text-muted"><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar"><?php echo $initials; ?></div>
                                                <div>
                                                    <div class="fw-semibold small"><?php echo htmlspecialchars($row['full_name'] ?? 'Unknown'); ?></div>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($row['username'] ?? ''); ?></small>
                                                    <?php if ($row['phone']): ?>
                                                    <div class="small text-muted"><i class="fas fa-phone me-1" style="font-size:0.6rem;"></i><?php echo htmlspecialchars($row['phone']); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['package_name'] ?? $row['package_id']); ?></td>
                                        <td class="fw-bold">Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?></td>
                                        <td><span class="pay-code"><?php echo htmlspecialchars($row['reference']); ?></span></td>
                                        <td>
                                            <?php if ($isExpired): ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Kadaluarsa</span>
                                            <?php else: ?>
                                                <span class="small text-muted"><?php echo date('d M Y H:i', strtotime($row['expired_time'])); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if (!$isExpired): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi pembayaran dari <?php echo htmlspecialchars($row['full_name'] ?? 'user'); ?> sebesar Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?>?')">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="reference" value="<?php echo htmlspecialchars($row['reference']); ?>">
                                                <input type="hidden" name="note" value="Verifikasi manual admin">
                                                <button type="submit" class="btn-verify"><i class="fas fa-check me-1"></i>Konfirmasi</button>
                                            </form>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Expired</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Verified History -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0"><i class="fas fa-history me-2 text-success"></i>Riwayat Verifikasi</h6>
                    </div>
                    
                    <?php if ($verified->num_rows === 0): ?>
                        <div class="empty-state">
                            <i class="fas fa-receipt"></i>
                            <p class="fw-semibold mb-1">Belum ada riwayat</p>
                            <p class="small mb-0">Pembayaran manual yang sudah diverifikasi akan muncul di sini.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Diverifikasi</th>
                                        <th>User</th>
                                        <th>Paket</th>
                                        <th>Nominal</th>
                                        <th>Ref</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $verified->fetch_assoc()): 
                                        $initials = strtoupper(substr($row['full_name'] ?? 'U', 0, 1));
                                    ?>
                                    <tr>
                                        <td class="small text-muted"><?php echo date('d M Y H:i', strtotime($row['paid_at'])); ?></td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar"><?php echo $initials; ?></div>
                                                <div>
                                                    <div class="fw-semibold small"><?php echo htmlspecialchars($row['full_name'] ?? 'Unknown'); ?></div>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($row['username'] ?? ''); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['package_name'] ?? $row['package_id']); ?></td>
                                        <td class="fw-bold">Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?></td>
                                        <td><span class="pay-code"><?php echo htmlspecialchars($row['reference']); ?></span></td>
                                        <td><span class="status-badge status-paid"><i class="fas fa-check-circle me-1"></i>TERVERIFIKASI</span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
